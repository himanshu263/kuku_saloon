<?php
// POST /api/tickets/staff_reply.php
// Body: { ticket_id, message }
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';
$session = requireLogin();
$pdo     = getDB();

$in       = json_decode(file_get_contents('php://input'), true) ?? [];
$ticketId = (int)($in['ticket_id'] ?? 0);
$message  = trim($in['message'] ?? '');

if (!$ticketId || !$message) jsonOut(['success' => false, 'error' => 'Message is required'], 400);

try {
    $t = $pdo->prepare("SELECT OUTLET_ID, STATUS FROM tickets WHERE TICKET_ID = ?");
    $t->execute([$ticketId]);
    $ticket = $t->fetch();
    if (!$ticket) jsonOut(['success' => false, 'error' => 'Ticket not found'], 404);

    if (!isAdminOrAbove($session) && $session['outlet_id'] && (int)$ticket['OUTLET_ID'] !== (int)$session['outlet_id']) {
        jsonOut(['success' => false, 'error' => 'Access denied'], 403);
    }

    $pdo->prepare("INSERT INTO ticket_replies (TICKET_ID, AUTHOR_TYPE, AUTHOR_USER_ID, MESSAGE) VALUES (?, 'staff', ?, ?)")
        ->execute([$ticketId, $session['user_id'], $message]);

    // First staff touch on a fresh ticket moves it out of "open" automatically.
    if ($ticket['STATUS'] === 'open') {
        $pdo->prepare("UPDATE tickets SET STATUS='in_progress', UPDATED_AT=NOW() WHERE TICKET_ID=?")->execute([$ticketId]);
    } else {
        $pdo->prepare("UPDATE tickets SET UPDATED_AT=NOW() WHERE TICKET_ID=?")->execute([$ticketId]);
    }

    jsonOut(['success' => true]);
} catch (Exception $e) {
    jsonOut(['success' => false, 'error' => $e->getMessage()], 500);
}
