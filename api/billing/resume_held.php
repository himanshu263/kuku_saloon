<?php
// POST /api/billing/resume_held.php  { hold_id }
// Hands back the stored cart payload for a held bill and marks it resumed.
// Marking (not deleting) keeps a trail of what was held/when for audit —
// same reasoning as invoices.IS_CANCELLED never actually deleting a row.
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';
$session = requireLogin();
$pdo     = getDB();

$data   = json_decode(file_get_contents('php://input'), true) ?: [];
$holdId = (int)($data['hold_id'] ?? 0);
if (!$holdId) jsonOut(['success' => false, 'error' => 'Missing hold_id'], 400);

try {
    $stmt = $pdo->prepare("SELECT * FROM held_bills WHERE HOLD_ID = ?");
    $stmt->execute([$holdId]);
    $hold = $stmt->fetch();

    if (!$hold) jsonOut(['success' => false, 'error' => 'Held bill not found'], 404);
    if ($hold['STATUS'] !== 'held') jsonOut(['success' => false, 'error' => 'This bill was already ' . $hold['STATUS']], 409);
    if (!isAdminOrAbove($session) && $session['outlet_id'] && (int)$session['outlet_id'] !== (int)$hold['OUTLET_ID']) {
        jsonOut(['success' => false, 'error' => 'Access denied'], 403);
    }

    $upd = $pdo->prepare("UPDATE held_bills SET STATUS = 'resumed', RESUMED_AT = NOW() WHERE HOLD_ID = ?");
    $upd->execute([$holdId]);

    jsonOut(['success' => true, 'payload' => json_decode($hold['PAYLOAD'], true)]);
} catch (Exception $e) {
    jsonOut(['success' => false, 'error' => $e->getMessage()]);
}
