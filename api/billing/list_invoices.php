<?php
header('Content-Type: application/json');
require_once '../../config/database.php';
$session = requireLogin();
$pdo = getDB();

$date = $_GET['date'] ?? date('Y-m-d');
$params = [$date];
$outletClause = '';
if (!isAdminOrAbove($session) && !empty($session['outlet_id'])) {
    $outletClause = ' AND i.OUTLET_ID = ?';
    $params[] = (int)$session['outlet_id'];
}

$sql = "SELECT i.*, c.FULL_NAME, c.MOBILE
        FROM invoices i
        JOIN customers c ON i.CUSTOMER_ID = c.CUSTOMER_ID
        WHERE i.INVOICE_DATE = ? $outletClause
        ORDER BY i.CREATED_AT DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$invoices = $stmt->fetchAll();

jsonOut(['success' => true, 'invoices' => $invoices]);
