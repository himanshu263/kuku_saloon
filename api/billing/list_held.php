<?php
// GET /api/billing/list_held.php?outlet_id=
// Lists currently-held (not yet resumed/discarded) bills for one outlet —
// visible to any staff at that outlet, not just whoever held it, since any
// cashier should be able to resume a parked sale when the guest returns.
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';
$session = requireLogin();
$pdo     = getDB();

$outletId = (int)($_GET['outlet_id'] ?? $session['outlet_id'] ?? 0);
if (!isAdminOrAbove($session) && $session['outlet_id']) {
    $outletId = (int)$session['outlet_id'];
}

if (!$outletId) jsonOut(['success' => true, 'rows' => []]);

try {
    $stmt = $pdo->prepare("
        SELECT h.HOLD_ID, h.CUSTOMER_ID, h.CUSTOMER_NAME, h.ITEM_COUNT, h.TOTAL_AMOUNT,
               h.CREATED_AT, u.FULL_NAME AS created_by_name
        FROM held_bills h
        LEFT JOIN users u ON h.CREATED_BY = u.USER_ID
        WHERE h.OUTLET_ID = ? AND h.STATUS = 'held'
        ORDER BY h.CREATED_AT DESC
    ");
    $stmt->execute([$outletId]);
    jsonOut(['success' => true, 'rows' => $stmt->fetchAll()]);
} catch (Exception $e) {
    jsonOut(['success' => false, 'error' => $e->getMessage()]);
}
