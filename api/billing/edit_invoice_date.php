<?php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';

$session = requireLogin('owner');
$pdo = getDB();

$data        = json_decode(file_get_contents('php://input'), true);
$invId       = (int)($data['invoice_id'] ?? 0);
$invoiceDate = trim($data['invoice_date'] ?? '');

$today = date('Y-m-d');
if (!$invId || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $invoiceDate) || $invoiceDate > $today) {
    jsonOut(['success' => false, 'error' => 'Invalid request — bill date cannot be in the future'], 400);
}

try {
    $inv = $pdo->prepare("SELECT INVOICE_ID, INVOICE_NUMBER, INVOICE_DATE FROM invoices WHERE INVOICE_ID = ?");
    $inv->execute([$invId]);
    $invoice = $inv->fetch();
    if (!$invoice) jsonOut(['success' => false, 'error' => 'Invoice not found'], 404);

    $pdo->prepare("UPDATE invoices SET INVOICE_DATE = ? WHERE INVOICE_ID = ?")
        ->execute([$invoiceDate, $invId]);

    auditLog($pdo, $session, 'invoice_edit_date', 'invoices', $invId,
        ['invoice_number' => $invoice['INVOICE_NUMBER'], 'invoice_date' => $invoice['INVOICE_DATE']],
        ['invoice_number' => $invoice['INVOICE_NUMBER'], 'invoice_date' => $invoiceDate]
    );
    jsonOut(['success' => true]);
} catch (Exception $e) {
    jsonOut(['success' => false, 'error' => $e->getMessage()], 500);
}
