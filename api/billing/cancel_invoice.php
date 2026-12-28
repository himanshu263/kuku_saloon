<?php
// POST /api/billing/cancel_invoice.php
// Body: { invoice_id, pin, reason? }
// Cancels a bill created earlier TODAY only, gated behind the owner PIN
// (Salon Profile > Security & Privacy). This fully reverses what the
// original bill did — product stock, customer totals, package balance —
// rather than just hiding it, so reports stay financially correct. The
// invoice row itself is kept (flagged, not deleted) for audit/GST trail.
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';
$session = requireLogin();
$pdo     = getDB();

$in = json_decode(file_get_contents('php://input'), true) ?? [];
$invoiceId = (int)($in['invoice_id'] ?? 0);
$pin       = (string)($in['pin'] ?? '');
$reason    = trim($in['reason'] ?? '');

if (!$invoiceId) jsonOut(['success' => false, 'error' => 'Invoice ID required'], 400);

if (!verifyOwnerPin($pdo, $pin, $session)) {
    jsonOut(['success' => false, 'error' => 'Invalid PIN'], 401);
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT * FROM invoices WHERE INVOICE_ID = ? FOR UPDATE");
    $stmt->execute([$invoiceId]);
    $inv = $stmt->fetch();

    if (!$inv) {
        $pdo->rollBack();
        jsonOut(['success' => false, 'error' => 'Invoice not found'], 404);
    }
    if ($inv['IS_CANCELLED']) {
        $pdo->rollBack();
        jsonOut(['success' => false, 'error' => 'This bill is already cancelled'], 400);
    }
    if (date('Y-m-d', strtotime($inv['CREATED_AT'])) !== date('Y-m-d')) {
        $pdo->rollBack();
        jsonOut(['success' => false, 'error' => 'Only bills created today can be cancelled'], 403);
    }

    // Restore product stock
    $items = $pdo->prepare("SELECT PRODUCT_ID, QTY FROM invoice_items WHERE INVOICE_ID=? AND ITEM_TYPE='product' AND PRODUCT_ID IS NOT NULL");
    $items->execute([$invoiceId]);
    foreach ($items->fetchAll() as $it) {
        $pdo->prepare("UPDATE inventory_items SET QUANTITY = QUANTITY + ? WHERE ITEM_ID = ?")
            ->execute([$it['QTY'], $it['PRODUCT_ID']]);
    }

    // Reverse customer totals (loyalty points recomputed with today's rate —
    // safe since cancellation is same-day only, so the rate can't have moved)
    $loyaltyRate = (float) $pdo->query("SELECT SETTING_VALUE FROM system_settings WHERE SETTING_KEY='loyalty_points_per_100'")->fetchColumn() ?: 1;
    $earnedPoints = floor(((float)$inv['GRAND_TOTAL'] / 100) * $loyaltyRate);
    $pdo->prepare("UPDATE customers SET
                    TOTAL_SPENT = GREATEST(TOTAL_SPENT - ?, 0),
                    TOTAL_VISITS = GREATEST(TOTAL_VISITS - 1, 0),
                    LOYALTY_POINTS = GREATEST(LOYALTY_POINTS - ?, 0),
                    UPDATED_AT = NOW()
                    WHERE CUSTOMER_ID = ?")
        ->execute([$inv['GRAND_TOTAL'], $earnedPoints, $inv['CUSTOMER_ID']]);

    // Restore any package balance consumed by this bill
    $pkgTx = $pdo->prepare("SELECT * FROM package_transactions WHERE bill_id = ?");
    $pkgTx->execute([$invoiceId]);
    foreach ($pkgTx->fetchAll() as $tx) {
        $pdo->prepare("UPDATE customer_packages SET remaining_balance = remaining_balance + ?, status = 'active' WHERE id = ?")
            ->execute([$tx['used_amount'], $tx['customer_package_id']]);
        $pdo->prepare("DELETE FROM package_transactions WHERE id = ?")->execute([$tx['id']]);
    }

    // Flag the invoice — kept for audit/GST trail, excluded from revenue reports
    $pdo->prepare("UPDATE invoices SET IS_CANCELLED=1, CANCELLED_AT=NOW(), CANCELLED_BY=?, CANCEL_REASON=? WHERE INVOICE_ID=?")
        ->execute([$session['user_id'], $reason ?: null, $invoiceId]);

    auditLog($pdo, $session, 'invoice_cancel', 'invoices', $invoiceId, ['grand_total' => $inv['GRAND_TOTAL']], ['reason' => $reason]);

    $pdo->commit();
    jsonOut(['success' => true, 'message' => 'Bill cancelled']);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    jsonOut(['success' => false, 'error' => $e->getMessage()], 500);
}
