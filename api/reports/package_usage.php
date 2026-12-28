<?php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';
$pdo = getDB();
$session = requireLogin();

$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to'] ?? date('Y-m-d');

try {
    $sql = "SELECT 
                pt.*, 
                c.FULL_NAME, 
                c.MOBILE, 
                p.name AS PACKAGE_NAME, 
                p.wallet_value AS ORIGINAL_AMOUNT,
                i.INVOICE_NUMBER,
                cp.remaining_balance
            FROM package_transactions pt
            JOIN customer_packages cp ON pt.customer_package_id = cp.id
            JOIN customers c ON cp.customer_id = c.CUSTOMER_ID
            JOIN packages p ON cp.package_id = p.id
            LEFT JOIN invoices i ON pt.bill_id = i.INVOICE_ID
            WHERE pt.created_at BETWEEN ? AND ?
            ORDER BY pt.created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$from . ' 00:00:00', $to . ' 23:59:59']);
    $data = $stmt->fetchAll();

    jsonOut(['success' => true, 'data' => $data]);
} catch (Exception $e) {
    jsonOut(['success' => false, 'error' => $e->getMessage()]);
}
