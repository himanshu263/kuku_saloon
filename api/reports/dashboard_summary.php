<?php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';
$pdo = getDB();
$session = requireLogin();

$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to'] ?? date('Y-m-d');
$empId = (int)($_GET['emp_id'] ?? 0);

try {
    // 1. Overall Totals
    // Employee filter uses an EXISTS-style subquery rather than joining
    // invoice_items into the main FROM: joining fanned out one row per
    // line item (multiplying SUM(GRAND_TOTAL) on multi-item invoices) and
    // collided with invoice_items' own DISCOUNT_AMT column (ambiguous
    // column SQL error), which silently broke the whole summary whenever
    // an employee was selected.
    $params = [$from . ' 00:00:00', $to . ' 23:59:59'];
    $empFilter = "";
    if ($empId) {
        $empFilter = " AND i.INVOICE_ID IN (
                    SELECT ii.INVOICE_ID FROM invoice_items ii
                    JOIN service_employee_map sem ON ii.ITEM_ID = sem.ITEM_ID
                    WHERE sem.EMPLOYEE_ID = ?
                 ) ";
        $params[] = $empId;
    }

    $sqlTotal = "SELECT 
                    COALESCE(SUM(GRAND_TOTAL), 0) as total_revenue,
                    COALESCE(SUM(SUBTOTAL), 0) as total_subtotal,
                    COALESCE(SUM(DISCOUNT_AMT), 0) as total_discount,
                    COALESCE(SUM(TOTAL_TAX), 0) as total_tax
                 FROM invoices i 
                 WHERE i.CREATED_AT BETWEEN ? AND ? AND i.IS_CANCELLED = 0
                 $empFilter";
    
    $stmt = $pdo->prepare($sqlTotal);
    $stmt->execute($params);
    $totals = $stmt->fetch();

    // 2. Service vs Product Split
    $splitSql = "SELECT 
                    ii.ITEM_TYPE,
                    SUM(ii.TOTAL_AMT) as amount
                 FROM invoice_items ii
                 JOIN invoices i ON ii.INVOICE_ID = i.INVOICE_ID
                 WHERE i.CREATED_AT BETWEEN ? AND ? AND i.IS_CANCELLED = 0
                 GROUP BY ii.ITEM_TYPE";
    $stmtSplit = $pdo->prepare($splitSql);
    $stmtSplit->execute([$from . ' 00:00:00', $to . ' 23:59:59']);
    $split = $stmtSplit->fetchAll(PDO::FETCH_KEY_PAIR);

    // 3. Employee Productivity
    // The date range lived in the LEFT JOIN's ON clause, which only
    // nulled out invoice columns for out-of-range rows without removing
    // them — sem.ALLOCATED_AMOUNT still summed an employee's all-time
    // revenue no matter what dates were picked (and cancelled invoices
    // were never excluded either). Pre-aggregating in a date + cancel-
    // filtered subquery, then LEFT JOINing that onto employees, keeps
    // every active employee listed (zero-revenue ones included) while
    // actually respecting the filter.
    $prodSql = "SELECT 
                    e.EMP_ID, e.EMP_NAME, e.ROLE, e.BASIC_SALARY,
                    COALESCE(x.total_services, 0) as total_services,
                    COALESCE(x.revenue_generated, 0) as revenue_generated
                FROM employees e
                LEFT JOIN (
                    SELECT sem.EMPLOYEE_ID,
                           COUNT(DISTINCT sem.INVOICE_ID) as total_services,
                           SUM(sem.ALLOCATED_AMOUNT - sem.ALLOCATED_DISCOUNT) as revenue_generated
                    FROM service_employee_map sem
                    JOIN invoices i ON sem.INVOICE_ID = i.INVOICE_ID
                    WHERE i.CREATED_AT BETWEEN ? AND ? AND i.IS_CANCELLED = 0
                    GROUP BY sem.EMPLOYEE_ID
                ) x ON e.EMP_ID = x.EMPLOYEE_ID
                WHERE e.IS_ACTIVE = 1";
    $stmtProd = $pdo->prepare($prodSql);
    $stmtProd->execute([$from . ' 00:00:00', $to . ' 23:59:59']);
    $productivity = $stmtProd->fetchAll();

    jsonOut([
        'success' => true,
        'summary' => $totals,
        'contribution' => $split,
        'productivity' => $productivity
    ]);

} catch (Exception $e) {
    jsonOut(['success' => false, 'error' => $e->getMessage()]);
}
