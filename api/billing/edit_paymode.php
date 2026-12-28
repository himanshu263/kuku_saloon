<?php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';

$session = requireLogin('owner');
$pdo = getDB();

$data    = json_decode(file_get_contents('php://input'), true);
$invId   = (int)($data['invoice_id'] ?? 0);
$payMode = trim($data['payment_mode'] ?? '');

$allowed = ['cash','upi','card','split','package','credit','discount_card'];
if (!$invId || !in_array($payMode, $allowed)) {
    jsonOut(['success' => false, 'error' => 'Invalid request'], 400);
}

try {
    $inv = $pdo->prepare("SELECT GRAND_TOTAL FROM invoices WHERE INVOICE_ID = ?");
    $inv->execute([$invId]);
    $invoice = $inv->fetch();
    if (!$invoice) jsonOut(['success' => false, 'error' => 'Invoice not found'], 404);

    $grandTotal  = (float)$invoice['GRAND_TOTAL'];
    $splitDetail = null;

    if ($payMode === 'split' && !empty($data['split_payments'])) {
        $amountPaid = (float)($data['amount_paid'] ?? 0);
        $balanceDue = max(0, round($grandTotal - $amountPaid, 2));
        $payStatus  = $balanceDue > 0.01 ? 'partial' : 'paid';
        $splitDetail = json_encode($data['split_payments']);

        $pdo->prepare("UPDATE invoices SET PAYMENT_MODE=?, AMOUNT_PAID=?, BALANCE_DUE=?, PAYMENT_STATUS=?, APPROVAL_CODE=? WHERE INVOICE_ID=?")
            ->execute([$payMode, $amountPaid, $balanceDue, $payStatus, $splitDetail, $invId]);
    } else {
        // Single mode — mark fully paid (except credit stays unpaid)
        $payStatus  = ($payMode === 'credit') ? 'unpaid' : 'paid';
        $amountPaid = ($payMode === 'credit') ? 0 : $grandTotal;
        $balanceDue = ($payMode === 'credit') ? $grandTotal : 0;

        $pdo->prepare("UPDATE invoices SET PAYMENT_MODE=?, PAYMENT_STATUS=?, AMOUNT_PAID=?, BALANCE_DUE=? WHERE INVOICE_ID=?")
            ->execute([$payMode, $payStatus, $amountPaid, $balanceDue, $invId]);
    }

    auditLog($pdo, $session, 'invoice_edit_paymode', 'invoices', $invId);
    jsonOut(['success' => true]);
} catch (Exception $e) {
    jsonOut(['success' => false, 'error' => $e->getMessage()], 500);
}
