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

    $customerId = (int)($_GET['customer_id'] ?? 0);
    $from = $_GET['from'] ?? date('Y-m-d', strtotime('-30 days'));
    $to   = $_GET['to'] ?? date('Y-m-d');

    if (!$customerId) {
        ob_clean();
        jsonOut(['success' => false, 'error' => 'Select a customer']);
    }
    // Get Customer Info
    $cust = $pdo->prepare("SELECT FULL_NAME, MOBILE FROM customers WHERE CUSTOMER_ID = ?");
    $cust->execute([$customerId]);
    $customerInfo = $cust->fetch();

    // 1. Get Invoices (Debits - Services consumed)
    $stmt1 = $pdo->prepare("SELECT i.CREATED_AT as dt, i.INVOICE_NUMBER as ref, 'Invoice' as type, 0 as cr, i.GRAND_TOTAL as dr 
                            FROM invoices i 
                            WHERE i.CUSTOMER_ID = ? AND DATE(i.CREATED_AT) BETWEEN ? AND ?");
    $stmt1->execute([$customerId, $from, $to]);
    $invoices = $stmt1->fetchAll();

    // 2. Get Payments (Credits - Money paid)
    // Assuming GRAND_TOTAL is what they paid. 
    // If you have a separate payments table, use that.
    // For this system, every invoice is a payment record too.
    $stmt2 = $pdo->prepare("SELECT i.CREATED_AT as dt, i.INVOICE_NUMBER as ref, CONCAT('Payment (', i.PAYMENT_MODE, ')') as type, i.GRAND_TOTAL as cr, 0 as dr 
                            FROM invoices i 
                            WHERE i.CUSTOMER_ID = ? AND DATE(i.CREATED_AT) BETWEEN ? AND ? AND i.PAYMENT_STATUS='paid'");
    $stmt2->execute([$customerId, $from, $to]);
    $payments = $stmt2->fetchAll();

    // 3. Get Package Purchases (Credits - Money paid into system)
    $stmt3 = $pdo->prepare("SELECT cp.CREATED_AT as dt, p.name as ref, 'Package Purchase' as type, p.price as cr, 0 as dr 
                            FROM customer_packages cp 
                            JOIN packages p ON cp.PACKAGE_ID = p.id
                            WHERE cp.CUSTOMER_ID = ? AND DATE(cp.CREATED_AT) BETWEEN ? AND ?");
    $stmt3->execute([$customerId, $from, $to]);
    $packagePurchases = $stmt3->fetchAll();

    // Combine and Sort
    $ledger = array_merge($invoices, $payments, $packagePurchases);
    usort($ledger, fn($a, $b) => strtotime($a['dt']) - strtotime($b['dt']));

    // Calculate Opening Balance (Everything before $from)
    // Balance = Total Credits - Total Debits
    $stmtOpCr = $pdo->prepare("
        SELECT (SELECT COALESCE(SUM(GRAND_TOTAL),0) FROM invoices WHERE CUSTOMER_ID=? AND DATE(CREATED_AT) < ? AND PAYMENT_STATUS='paid') +
               (SELECT COALESCE(SUM(p.price),0) FROM customer_packages cp JOIN packages p ON cp.PACKAGE_ID = p.id WHERE cp.CUSTOMER_ID=? AND DATE(cp.CREATED_AT) < ?) as total_cr
    ");
    $stmtOpCr->execute([$customerId, $from, $customerId, $from]);
    $opCr = $stmtOpCr->fetchColumn();

    $stmtOpDr = $pdo->prepare("SELECT COALESCE(SUM(GRAND_TOTAL),0) FROM invoices WHERE CUSTOMER_ID=? AND DATE(CREATED_AT) < ?");
    $stmtOpDr->execute([$customerId, $from]);
    $opDr = $stmtOpDr->fetchColumn();

    $openingBalance = $opCr - $opDr;

    ob_clean();
    jsonOut([
        'success' => true, 
        'ledger' => $ledger, 
        'opening_balance' => (float)$openingBalance,
        'customer' => $customerInfo
    ]);

} catch (Exception $e) {
    ob_clean();
    jsonOut(['success' => false, 'error' => $e->getMessage()]);
}
