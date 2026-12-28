<?php
// POST /api/purchases/settle.php
// Body: { purchase_id, amount } — records a payment to the supplier against
// an outstanding purchase, topping up AMOUNT_PAID and re-deriving balance/status.
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';
$session = requireLogin();
$pdo     = getDB();

$in         = json_decode(file_get_contents('php://input'), true) ?? [];
$purchaseId = (int)($in['purchase_id'] ?? 0);
$amount     = (float)($in['amount'] ?? 0);

if (!$purchaseId || $amount <= 0) jsonOut(['success' => false, 'error' => 'Invalid request'], 400);

try {
    $stmt = $pdo->prepare("SELECT GRAND_TOTAL, AMOUNT_PAID, OUTLET_ID FROM purchases WHERE PURCHASE_ID = ?");
    $stmt->execute([$purchaseId]);
    $purchase = $stmt->fetch();
    if (!$purchase) jsonOut(['success' => false, 'error' => 'Purchase not found'], 404);

    if (!isAdminOrAbove($session) && $session['outlet_id'] && (int)$purchase['OUTLET_ID'] !== (int)$session['outlet_id']) {
        jsonOut(['success' => false, 'error' => 'Access denied'], 403);
    }

    $newPaid    = min((float)$purchase['GRAND_TOTAL'], (float)$purchase['AMOUNT_PAID'] + $amount);
    $balanceDue = max(0, round((float)$purchase['GRAND_TOTAL'] - $newPaid, 2));
    $status     = $balanceDue <= 0.01 ? 'paid' : 'partial';

    $pdo->prepare("UPDATE purchases SET AMOUNT_PAID=?, BALANCE_DUE=?, PAYMENT_STATUS=? WHERE PURCHASE_ID=?")
        ->execute([$newPaid, $balanceDue, $status, $purchaseId]);

    auditLog($pdo, $session, 'purchase_settle', 'purchases', $purchaseId, [], ['amount_paid' => $newPaid]);
    jsonOut(['success' => true, 'amount_paid' => $newPaid, 'balance_due' => $balanceDue, 'status' => $status]);
} catch (Exception $e) {
    jsonOut(['success' => false, 'error' => $e->getMessage()], 500);
}
