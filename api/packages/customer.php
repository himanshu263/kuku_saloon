<?php
// /api/packages/customer.php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';

$session = requireLogin();
$pdo     = getDB();
$method  = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $customerId = (int)($_GET['customer_id'] ?? 0);
    if (!$customerId) jsonOut(['success' => false, 'error' => 'customer_id required'], 400);

    // Get active packages for customer
    $stmt = $pdo->prepare("
        SELECT cp.*, p.name as package_name, p.type as package_type, p.discount_percent
        FROM customer_packages cp
        JOIN packages p ON cp.package_id = p.id
        WHERE cp.customer_id = ? AND cp.status = 'active' AND cp.expiry_date >= CURDATE()
    ");
    $stmt->execute([$customerId]);
    jsonOut(['success' => true, 'packages' => $stmt->fetchAll()]);
}

elseif ($method === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $action = $in['action'] ?? 'assign';

    if ($action === 'assign') {
        $customerId = (int)($in['customer_id'] ?? 0);
        $packageId = (int)($in['package_id'] ?? 0);
        
        if (!$customerId || !$packageId) jsonOut(['success' => false, 'error' => 'customer_id and package_id required'], 400);

        $pdo->beginTransaction();
        try {
            // Get package details
            $stmt = $pdo->prepare("SELECT * FROM packages WHERE id = ? AND is_active = 1");
            $stmt->execute([$packageId]);
            $pkg = $stmt->fetch();
            if (!$pkg) throw new Exception("Package not found or inactive");

            // Calculate expiry
            $expiry = date('Y-m-d', strtotime("+{$pkg['validity_days']} days"));

            // Get session count if session type
            $sessions = 0;
            if ($pkg['type'] === 'session') {
                $stmtItems = $pdo->prepare("SELECT SUM(quantity) FROM package_items WHERE package_id = ?");
                $stmtItems->execute([$packageId]);
                $sessions = (int)$stmtItems->fetchColumn();
            }

            $stmt = $pdo->prepare("INSERT INTO customer_packages (customer_id, package_id, remaining_balance, remaining_sessions, expiry_date) VALUES (?,?,?,?,?)");
            $stmt->execute([$customerId, $packageId, $pkg['wallet_value'], $sessions, $expiry]);
            
            $pdo->commit();
            jsonOut(['success' => true, 'message' => 'Package assigned successfully']);
        } catch (Throwable $e) {
            $pdo->rollBack();
            jsonOut(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    elseif ($action === 'use') {
        $customerPackageId = (int)($in['customer_package_id'] ?? 0);
        $amount = (float)($in['amount'] ?? 0);
        $sessions = (int)($in['sessions'] ?? 0);
        $billId = (int)($in['bill_id'] ?? 0);

        if (!$customerPackageId) jsonOut(['success' => false, 'error' => 'customer_package_id required'], 400);

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT * FROM customer_packages WHERE id = ? FOR UPDATE");
            $stmt->execute([$customerPackageId]);
            $cp = $stmt->fetch();

            if (!$cp) throw new Exception("Customer package not found");
            if ($cp['status'] !== 'active') throw new Exception("Package is not active");
            if ($cp['expiry_date'] < date('Y-m-d')) throw new Exception("Package has expired");

            if ($amount > 0) {
                if ($cp['remaining_balance'] < $amount) throw new Exception("Insufficient wallet balance");
                $pdo->prepare("UPDATE customer_packages SET remaining_balance = remaining_balance - ? WHERE id = ?")
                    ->execute([$amount, $customerPackageId]);
            }

            if ($sessions > 0) {
                if ($cp['remaining_sessions'] < $sessions) throw new Exception("Insufficient sessions remaining");
                $pdo->prepare("UPDATE customer_packages SET remaining_sessions = remaining_sessions - ? WHERE id = ?")
                    ->execute([$sessions, $customerPackageId]);
            }

            // Log transaction
            $pdo->prepare("INSERT INTO package_transactions (customer_package_id, used_amount, used_sessions, bill_id) VALUES (?,?,?,?)")
                ->execute([$customerPackageId, $amount, $sessions, $billId]);

            // Auto-exhaust check
            $stmtCheck = $pdo->prepare("SELECT remaining_balance, remaining_sessions FROM customer_packages WHERE id = ?");
            $stmtCheck->execute([$customerPackageId]);
            $res = $stmtCheck->fetch();
            if ($res['remaining_balance'] <= 0 && $res['remaining_sessions'] <= 0) {
                $pdo->prepare("UPDATE customer_packages SET status = 'exhausted' WHERE id = ?")->execute([$customerPackageId]);
            }

            $pdo->commit();
            jsonOut(['success' => true, 'message' => 'Package used successfully']);
        } catch (Throwable $e) {
            $pdo->rollBack();
            jsonOut(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }
}
