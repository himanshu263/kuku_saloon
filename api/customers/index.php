<?php
// /api/customers/index.php
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';

try {
    ob_start();
    $session = requireLogin();
    $pdo     = getDB();
    $method  = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $id     = (int)($_GET['id'] ?? 0);
    $search = '%' . trim($_GET['q'] ?? '') . '%';
    $page   = max(1, (int)($_GET['page'] ?? 1));
    $limit  = (int)($_GET['limit'] ?? 50);
    $offset = ($page - 1) * $limit;

    addSecurityHeaders();
    $isAuthorized = (isAdminOrAbove($session));

    if ($id) {
        // Single customer with history
        $c = $pdo->prepare("SELECT c.*, o.OUTLET_NAME, e.EMP_NAME AS pref_therapist
            FROM customers c
            LEFT JOIN outlets   o ON c.OUTLET_ID   = o.OUTLET_ID
            LEFT JOIN employees e ON c.PREFERRED_THERAPIST_ID = e.EMP_ID
            WHERE c.CUSTOMER_ID=?");
        $c->execute([$id]);
        $cust = $c->fetch(PDO::FETCH_ASSOC);
        if (!$cust) jsonOut(['success' => false, 'error' => 'Not found'], 404);

        $cust['MOBILE'] = maskPhone($cust['MOBILE'], $isAuthorized);

        // Recent bookings
        $hist = $pdo->prepare("SELECT b.BOOKING_DATE, b.START_TIME, s.SERVICE_NAME, b.STATUS, i.GRAND_TOTAL
            FROM bookings b
            JOIN services s ON b.SERVICE_ID=s.SERVICE_ID
            LEFT JOIN invoices i ON i.CUSTOMER_ID=b.CUSTOMER_ID AND DATE(i.INVOICE_DATE)=b.BOOKING_DATE
            WHERE b.CUSTOMER_ID=? ORDER BY b.BOOKING_DATE DESC LIMIT 20");
        $hist->execute([$id]);
        $cust['history'] = $hist->fetchAll(PDO::FETCH_ASSOC);

        // Active packages
        $pkgs = $pdo->prepare("SELECT cp.*, pm.name FROM customer_packages cp JOIN packages pm ON cp.package_id=pm.id WHERE cp.customer_id=? AND cp.status='active'");
        $pkgs->execute([$id]);
        $cust['packages'] = $pkgs->fetchAll(PDO::FETCH_ASSOC);

        jsonOut(['success' => true, 'customer' => $cust]);
    }

    // List
    $outletFilter = (!isAdminOrAbove($session) && $session['outlet_id'])
        ? " AND (c.OUTLET_ID = " . (int)$session['outlet_id'] . " OR c.OUTLET_ID IS NULL) " : '';

    $total = $pdo->prepare("SELECT COUNT(*) FROM customers c WHERE (c.FULL_NAME LIKE ? OR c.MOBILE LIKE ? OR c.CUST_CODE LIKE ?) $outletFilter");
    $total->execute([$search,$search,$search]);

    $stmt = $pdo->prepare("
        SELECT c.CUSTOMER_ID, c.CUST_CODE, c.FULL_NAME, c.MOBILE, c.EMAIL, c.GENDER,
               c.TOTAL_VISITS, c.TOTAL_SPENT, c.THERAPIST_GENDER_PREF, c.IS_ACTIVE,
               c.CREATED_AT,
               (SELECT pm.name FROM customer_packages cp JOIN packages pm ON cp.package_id=pm.id
                WHERE cp.customer_id=c.CUSTOMER_ID AND cp.status='active' LIMIT 1) AS active_pkg,
               (SELECT pm.wallet_value FROM customer_packages cp JOIN packages pm ON cp.package_id=pm.id
                WHERE cp.customer_id=c.CUSTOMER_ID AND cp.status='active' LIMIT 1) AS pkg_value,
               (SELECT cp.remaining_balance FROM customer_packages cp
                WHERE cp.customer_id=c.CUSTOMER_ID AND cp.status='active' LIMIT 1) AS pkg_balance,
               (SELECT b.BOOKING_DATE FROM bookings b WHERE b.CUSTOMER_ID=c.CUSTOMER_ID
                ORDER BY b.BOOKING_DATE DESC LIMIT 1) AS last_visit
        FROM customers c
        WHERE (c.FULL_NAME LIKE ? OR c.MOBILE LIKE ? OR c.CUST_CODE LIKE ?) $outletFilter
        ORDER BY c.TOTAL_VISITS DESC
        LIMIT $limit OFFSET $offset
    ");
    $stmt->execute([$search,$search,$search]);
    $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach($customers as &$r) {
        $r['MOBILE'] = maskPhone($r['MOBILE'], $isAuthorized);
    }

    ob_clean();
    jsonOut(['success' => true, 'customers' => $customers, 'total' => (int)$total->fetchColumn(), 'page' => $page]);
}

elseif ($method === 'POST') {
    $in   = json_decode(file_get_contents('php://input'), true) ?? [];
    $pdo->beginTransaction();
    try {
        $custId = (int)($in['customer_id'] ?? 0);
        $fullName = trim((string)($in['full_name'] ?? ''));
        $mobile   = preg_replace('/[^0-9]/', '', (string)($in['mobile'] ?? ''));
        if ($fullName === '' || strlen($mobile) < 10) {
            $pdo->rollBack();
            ob_clean();
            jsonOut(['success' => false, 'error' => 'Full name and valid 10-digit mobile are required'], 400);
        }
        $mobile = substr($mobile, -10);

        $email       = trim((string)($in['email'] ?? '')) ?: null;
        $rawGender   = strtolower(trim((string)($in['gender'] ?? '')));
        $gender      = in_array($rawGender, ['female', 'male', 'other'], true) ? $rawGender : null;
        $dob         = trim((string)($in['date_of_birth'] ?? '')) ?: null;
        $anniversary = trim((string)($in['anniversary'] ?? '')) ?: null;
        $address     = trim((string)($in['address'] ?? '')) ?: null;
        $rawTpref    = strtolower(trim((string)($in['therapist_gender_pref'] ?? 'any')));
        $tpref       = in_array($rawTpref, ['any', 'female', 'male'], true) ? $rawTpref : 'any';
        $prefTher    = !empty($in['preferred_therapist_id']) ? (int)$in['preferred_therapist_id'] : null;
        $notes       = trim((string)($in['notes'] ?? '')) ?: null;

        if ($custId) {
            // Update
            $pdo->prepare("UPDATE customers SET FULL_NAME=?,MOBILE=?,EMAIL=?,GENDER=?,DATE_OF_BIRTH=?,
                ANNIVERSARY=?,ADDRESS=?,THERAPIST_GENDER_PREF=?,PREFERRED_THERAPIST_ID=?,NOTES=?,UPDATED_AT=NOW()
                WHERE CUSTOMER_ID=?")->execute([
                $fullName, $mobile, $email, $gender,
                $dob, $anniversary, $address,
                $tpref, $prefTher, $notes, $custId
            ]);
            $pdo->commit();
            ob_clean();
            jsonOut(['success' => true, 'customer_id' => $custId, 'message' => 'Customer updated']);
        } else {
            // Generate code
            $last = (int)$pdo->query("SELECT MAX(CAST(SUBSTRING(CUST_CODE,2) AS UNSIGNED)) FROM customers WHERE CUST_CODE LIKE 'C%'")->fetchColumn();
            $code = 'C' . str_pad($last + 1, 4, '0', STR_PAD_LEFT);

            $pdo->prepare("INSERT INTO customers (OUTLET_ID,CUST_CODE,FULL_NAME,MOBILE,EMAIL,GENDER,
                DATE_OF_BIRTH,ANNIVERSARY,ADDRESS,THERAPIST_GENDER_PREF,PREFERRED_THERAPIST_ID,NOTES)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?)")->execute([
                $session['outlet_id'] ?? null, $code,
                $fullName, $mobile, $email, $gender,
                $dob, $anniversary, $address,
                $tpref, $prefTher, $notes
            ]);
            $newId = $pdo->lastInsertId();
            $pdo->commit();
            auditLog($pdo, $session, 'customer_create', 'customers', $newId);
            ob_clean();
            jsonOut(['success' => true, 'customer_id' => $newId, 'cust_code' => $code, 'message' => 'Customer created']);
        }
    } catch (Throwable $e) {
        $pdo->rollBack();
        ob_clean();
        jsonOut(['success' => false, 'error' => $e->getMessage()], 500);
    }
}

elseif ($method === 'DELETE') {
    $in  = json_decode(file_get_contents('php://input'), true) ?? [];
    $id  = (int)($in['customer_id'] ?? 0);
    if (!$id) jsonOut(['success' => false, 'error' => 'customer_id required'], 400);
    // Soft delete
    $pdo->prepare("UPDATE customers SET IS_ACTIVE=0 WHERE CUSTOMER_ID=?")->execute([$id]);
    ob_clean();
    jsonOut(['success' => true, 'message' => 'Customer deactivated']);
}

else { jsonOut(['success' => false, 'error' => 'Method not allowed'], 405); }

} catch (Exception $e) {
    ob_clean();
    jsonOut(['success' => false, 'error' => $e->getMessage()]);
}
