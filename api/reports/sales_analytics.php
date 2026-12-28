<?php
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';

try {
    ob_start();
    $pdo = getDB();
    $session = requireLogin();

    $from = $_GET['from'] ?? date('Y-m-d');
    $to   = $_GET['to'] ?? date('Y-m-d');
    $type = $_GET['type'] ?? 'media'; // media, gstr1, gstr3b, hourly, billwise

    $data = [];
    $params = [$from . ' 00:00:00', $to . ' 23:59:59'];

    if ($type === 'media') {
        $sql = "SELECT DATE(CREATED_AT) as dt, PAYMENT_MODE, SUM(GRAND_TOTAL) as amount
                FROM invoices
                WHERE CREATED_AT BETWEEN ? AND ? AND IS_CANCELLED = 0
                GROUP BY DATE(CREATED_AT), PAYMENT_MODE
                ORDER BY dt DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $data = $stmt->fetchAll();
    } 
    
    elseif ($type === 'gstr1') {
        // HSN / Tax Split
        $sql = "SELECT HSN_CODE, GST_RATE, SUM(TAXABLE_AMT) as taxable, SUM(CGST_AMT) as cgst, SUM(SGST_AMT) as sgst, SUM(TOTAL_AMT) as total
                FROM invoice_items ii
                JOIN invoices i ON ii.INVOICE_ID = i.INVOICE_ID
                WHERE i.CREATED_AT BETWEEN ? AND ? AND i.IS_CANCELLED = 0 AND i.GST_SCHEME='regular'
                GROUP BY HSN_CODE, GST_RATE
                ORDER BY HSN_CODE ASC, GST_RATE ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $data = $stmt->fetchAll();
    }

    elseif ($type === 'billwise') {
        $sql = "SELECT i.INVOICE_NUMBER, i.CREATED_AT, c.FULL_NAME, i.PAYMENT_MODE, i.GRAND_TOTAL, i.IS_CANCELLED
                FROM invoices i
                JOIN customers c ON i.CUSTOMER_ID = c.CUSTOMER_ID
                WHERE i.CREATED_AT BETWEEN ? AND ?
                ORDER BY i.CREATED_AT ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $data = $stmt->fetchAll();
    }

    elseif ($type === 'hourly') {
        $sql = "SELECT HOUR(CREATED_AT) as hr, COUNT(*) as bills, SUM(GRAND_TOTAL) as amount
                FROM invoices
                WHERE CREATED_AT BETWEEN ? AND ? AND IS_CANCELLED = 0
                GROUP BY HOUR(CREATED_AT)
                ORDER BY hr ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $data = $stmt->fetchAll();
    }

    elseif ($type === 'day_summary') {
        // Sales by Mode
        $sqlSales = "SELECT PAYMENT_MODE, SUM(GRAND_TOTAL) as amount FROM invoices WHERE CREATED_AT BETWEEN ? AND ? AND IS_CANCELLED = 0 GROUP BY PAYMENT_MODE";
        $stmtS = $pdo->prepare($sqlSales);
        $stmtS->execute($params);
        $sales = $stmtS->fetchAll();

        // Expenses
        $sqlExp = "SELECT SUM(AMOUNT) as total FROM expenses WHERE EXPENSE_DATE = ?";
        $stmtE = $pdo->prepare($sqlExp);
        $stmtE->execute([substr($from, 0, 10)]);
        $exp = $stmtE->fetch();

        $data = [
            'sales' => $sales,
            'expenses' => $exp['total'] ?? 0
        ];
    }

    ob_clean();
    jsonOut(['success' => true, 'data' => $data]);

} catch (Exception $e) {
    ob_clean();
    jsonOut(['success' => false, 'error' => $e->getMessage()]);
}
