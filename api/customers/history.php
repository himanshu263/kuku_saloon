<?php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';
$pdo = getDB();
$session = requireLogin();

$cid = (int)($_GET['customer_id'] ?? 0);
if (!$cid) jsonOut(['success' => false, 'error' => 'Customer ID required']);

try {
    $sql = "SELECT 
                i.INVOICE_NUMBER,
                i.CREATED_AT,
                ii.SERVICE_NAME,
                ii.TOTAL_AMT as line_total,
                ii.DISCOUNT_AMT as line_discount,
                GROUP_CONCAT(e.EMP_NAME SEPARATOR ', ') as staff_names
            FROM invoices i
            JOIN invoice_items ii ON i.INVOICE_ID = ii.INVOICE_ID
            LEFT JOIN service_employee_map sem ON ii.ITEM_ID = sem.ITEM_ID
            LEFT JOIN employees e ON sem.EMPLOYEE_ID = e.EMP_ID
            WHERE i.CUSTOMER_ID = ?
            GROUP BY ii.ITEM_ID
            ORDER BY i.CREATED_AT DESC 
            LIMIT 50";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$cid]);
    $history = $stmt->fetchAll();

    jsonOut(['success' => true, 'history' => $history]);
} catch (Exception $e) {
    jsonOut(['success' => false, 'error' => $e->getMessage()]);
}
