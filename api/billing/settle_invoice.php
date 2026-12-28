<?php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';

$session = requireLogin('owner');
$pdo = getDB();

$data = json_decode(file_get_contents('php://input'), true);
$invoiceId = (int)($data['invoice_id'] ?? 0);
$payMode = $data['payment_mode'] ?? 'cash';

if (!$invoiceId) {
    jsonOut(['success' => false, 'error' => 'Invalid invoice'], 400);
}

try {
    $stmt = $pdo->prepare("SELECT GRAND_TOTAL, BALANCE_DUE FROM invoices WHERE INVOICE_ID = ?");
    $stmt->execute([$invoiceId]);
    $inv = $stmt->fetch();

    if (!$inv) throw new Exception("Invoice not found");

    $pdo->prepare("UPDATE invoices SET PAYMENT_STATUS = 'paid', PAYMENT_MODE = ?, BALANCE_DUE = 0, AMOUNT_PAID = GRAND_TOTAL WHERE INVOICE_ID = ?")
        ->execute([$payMode, $invoiceId]);

    auditLog($pdo, $session, 'invoice_settle', 'invoices', $invoiceId);
    jsonOut(['success' => true]);
} catch (Exception $e) {
    jsonOut(['success' => false, 'error' => $e->getMessage()], 500);
}
