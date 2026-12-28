<?php
// POST /api/billing/hold_bill.php
// Parks the current billing-screen cart so it can be resumed later, from
// any terminal at the outlet — e.g. a guest steps out mid-bill and staff
// need to serve someone else in the meantime.
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';
$session = requireLogin();
$pdo     = getDB();

$data = json_decode(file_get_contents('php://input'), true) ?: [];

$outletId   = (int)($data['outlet_id'] ?? 0);
$customerId = !empty($data['customer_id']) ? (int)$data['customer_id'] : null;
$custName   = $data['customer_name'] ?? null;
$itemCount  = (int)($data['item_count'] ?? 0);
$totalAmt   = (float)($data['total_amount'] ?? 0);
$payload    = $data['payload'] ?? null;

if (!$outletId)  jsonOut(['success' => false, 'error' => 'Missing outlet'], 400);
if (!$itemCount || !$payload || empty($payload['lines'])) {
    jsonOut(['success' => false, 'error' => 'Nothing to hold — add items first'], 400);
}

if (!isAdminOrAbove($session) && $session['outlet_id'] && (int)$session['outlet_id'] !== $outletId) {
    jsonOut(['success' => false, 'error' => 'Access denied'], 403);
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO held_bills (OUTLET_ID, CUSTOMER_ID, CUSTOMER_NAME, PAYLOAD, ITEM_COUNT, TOTAL_AMOUNT, CREATED_BY)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $outletId, $customerId, $custName,
        json_encode($payload, JSON_UNESCAPED_UNICODE),
        $itemCount, $totalAmt, $session['user_id'],
    ]);

    jsonOut(['success' => true, 'hold_id' => $pdo->lastInsertId()]);
} catch (Exception $e) {
    jsonOut(['success' => false, 'error' => $e->getMessage()]);
}
