<?php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';
$pdo = getDB();
$session = requireLogin();

$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to'] ?? date('Y-m-d');
$empId = (int)($_GET['emp_id'] ?? 0);
$type  = $_GET['type'] ?? ''; // service / product

try {
    $where = " i.CREATED_AT BETWEEN ? AND ? ";
    $params = [$from . ' 00:00:00', $to . ' 23:59:59'];

    if ($empId) {
        $where .= " AND sem.EMPLOYEE_ID = ? ";
        $params[] = $empId;
    }
    if ($type) {
        $where .= " AND ii.ITEM_TYPE = ? ";
        $params[] = $type;
    }

    $sql = "SELECT 
                i.CREATED_AT as date,
                i.INVOICE_NUMBER as bill_no,
                c.FULL_NAME as customer,
                ii.ITEM_TYPE as type,
                ii.SERVICE_NAME as item_name,
                ii.QTY as qty,
                ii.TAXABLE_AMT as amount,
                (SELECT COALESCE(SUM(sem.ALLOCATED_DISCOUNT), 0) FROM service_employee_map sem WHERE sem.ITEM_ID = ii.ITEM_ID) as discount,
                ii.TOTAL_AMT as net
            FROM invoice_items ii
            JOIN invoices i ON ii.INVOICE_ID = i.INVOICE_ID
            JOIN customers c ON i.CUSTOMER_ID = c.CUSTOMER_ID
            LEFT JOIN service_employee_map sem ON ii.ITEM_ID = sem.ITEM_ID
            WHERE $where
            ORDER BY i.CREATED_AT DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $data = $stmt->fetchAll();

    jsonOut(['success' => true, 'data' => $data]);

} catch (Exception $e) {
    jsonOut(['success' => false, 'error' => $e->getMessage()]);
}
