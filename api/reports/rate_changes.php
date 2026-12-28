<?php
// GET /api/reports/rate_changes.php?from=&to=&outlet_id=
// Lists every billed line item where the rate was overridden at checkout
// away from the service's normal price — so the owner can see exactly how
// much staff are changing prices by, and who did it.
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';
$session = requireLogin();
$pdo     = getDB();

$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-d');

$outletWhere = '';
$params = [$from . ' 00:00:00', $to . ' 23:59:59'];
if (!isAdminOrAbove($session) && $session['outlet_id']) {
    $outletWhere = " AND i.OUTLET_ID = ? ";
    $params[] = $session['outlet_id'];
} elseif (!empty($_GET['outlet_id'])) {
    $outletWhere = " AND i.OUTLET_ID = ? ";
    $params[] = (int)$_GET['outlet_id'];
}

try {
    $stmt = $pdo->prepare("
        SELECT i.INVOICE_ID, i.INVOICE_NUMBER, i.CREATED_AT, i.IS_CANCELLED,
               c.FULL_NAME AS customer_name,
               u.FULL_NAME AS billed_by,
               o.OUTLET_NAME,
               ii.SERVICE_NAME, ii.QTY, ii.ORIGINAL_RATE, ii.UNIT_PRICE,
               (ii.ORIGINAL_RATE - ii.UNIT_PRICE) AS rate_diff,
               ((ii.ORIGINAL_RATE - ii.UNIT_PRICE) * ii.QTY) AS total_impact
        FROM invoice_items ii
        JOIN invoices i ON ii.INVOICE_ID = i.INVOICE_ID
        JOIN customers c ON i.CUSTOMER_ID = c.CUSTOMER_ID
        JOIN outlets o ON i.OUTLET_ID = o.OUTLET_ID
        LEFT JOIN users u ON i.CREATED_BY = u.USER_ID
        WHERE ii.ORIGINAL_RATE IS NOT NULL
          AND i.CREATED_AT BETWEEN ? AND ?
          $outletWhere
        ORDER BY i.CREATED_AT DESC
    ");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    // Cancelled bills stay visible in the list for audit purposes, but don't
    // count toward the impact total since no revenue was actually realized.
    $totalImpact = 0;
    foreach ($rows as $r) {
        if (!$r['IS_CANCELLED']) $totalImpact += (float)$r['total_impact'];
    }

    jsonOut(['success' => true, 'data' => $rows, 'total_impact' => $totalImpact]);
} catch (Exception $e) {
    jsonOut(['success' => false, 'error' => $e->getMessage()]);
}
