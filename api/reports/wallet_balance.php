<?php
// api/reports/wallet_balance.php — Package Wallet Balance Report, with masking
// view=summary (default): one row per active package — purchase date, total
//   package value, amount paid, and current balance.
// view=details: every bill that drew down a wallet, for audit/reconciliation.
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';

try {
    $session = requireLogin();
    $pdo     = getDB();

    $q    = '%' . ($_GET['q'] ?? '') . '%';
    $view = $_GET['view'] ?? 'summary';
    $from = $_GET['from'] ?? date('Y-m-01');
    $to   = $_GET['to']   ?? date('Y-m-d');

    addSecurityHeaders();
    $isAuthorized = (isAdminOrAbove($session));

    if ($isAuthorized) {
        auditLog($pdo, $session, 'export_full_wallet', 'report', 0, [], ['note' => 'Accessed full phone numbers in Wallet Balance Report']);
    }

    if ($view === 'details') {
        // Every package usage transaction — bill-by-bill draw-down history.
        $stmt = $pdo->prepare("
            SELECT c.CUST_CODE, c.FULL_NAME, c.MOBILE,
                   p.name AS package_name,
                   pt.used_amount, pt.created_at AS txn_date,
                   i.INVOICE_NUMBER, i.IS_CANCELLED,
                   cp.remaining_balance AS balance_now
            FROM package_transactions pt
            JOIN customer_packages cp ON pt.customer_package_id = cp.id
            JOIN customers c ON cp.customer_id = c.CUSTOMER_ID
            JOIN packages p ON cp.package_id = p.id
            LEFT JOIN invoices i ON pt.bill_id = i.INVOICE_ID
            WHERE pt.created_at BETWEEN ? AND ?
              AND (c.FULL_NAME LIKE ? OR c.MOBILE LIKE ? OR c.CUST_CODE LIKE ?)
            ORDER BY pt.created_at DESC
        ");
        $stmt->execute([$from . ' 00:00:00', $to . ' 23:59:59', $q, $q, $q]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $totalUsed = 0;
        foreach ($rows as &$r) {
            $totalUsed += (float)$r['used_amount'];
            $r['MOBILE'] = maskPhone($r['MOBILE'] ?? null, $isAuthorized);
        }

        ob_clean();
        jsonOut([
            'success' => true,
            'view' => 'details',
            'data' => $rows,
            'total_count' => count($rows),
            'total_used' => $totalUsed,
            'full_visible' => $isAuthorized
        ]);
    }

    // Summary — one row per active package with a remaining balance.
    $stmt = $pdo->prepare("
        SELECT c.CUST_CODE, c.FULL_NAME, c.MOBILE,
               p.name AS package_name,
               cp.created_at AS buy_date,
               p.wallet_value AS total_package,
               p.price AS payment,
               cp.remaining_balance AS balance,
               (SELECT MAX(i.CREATED_AT) FROM invoices i WHERE i.CUSTOMER_ID=c.CUSTOMER_ID) as last_txn
        FROM customers c
        JOIN customer_packages cp ON c.CUSTOMER_ID = cp.customer_id
        JOIN packages p ON cp.package_id = p.id
        WHERE cp.status = 'active' AND cp.remaining_balance > 0
          AND (c.FULL_NAME LIKE ? OR c.MOBILE LIKE ? OR c.CUST_CODE LIKE ?)
        ORDER BY cp.remaining_balance DESC
    ");
    $stmt->execute([$q, $q, $q]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $totalBalance = 0;
    foreach ($rows as &$r) {
        $totalBalance += (float)$r['balance'];
        $r['MOBILE'] = maskPhone($r['MOBILE'] ?? null, $isAuthorized);
    }

    ob_clean();
    jsonOut([
        'success' => true,
        'view' => 'summary',
        'data' => $rows,
        'total_count' => count($rows),
        'total_balance' => $totalBalance,
        'full_visible' => $isAuthorized
    ]);

} catch (Exception $e) {
    ob_clean();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
