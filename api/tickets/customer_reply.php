<?php
// POST /api/tickets/customer_reply.php
// Public, unauthenticated — customer adds a follow-up message via their
// token link. Body: { token, message }
header('Content-Type: application/json');
require_once '../../config/database.php';
$pdo = getDB();

$in      = json_decode(file_get_contents('php://input'), true) ?? [];
$token   = trim($in['token'] ?? '');
$message = trim($in['message'] ?? '');

if (!$token || !$message) jsonOut(['success' => false, 'error' => 'Message is required'], 400);

try {
    $ticket = $pdo->prepare("SELECT TICKET_ID, STATUS FROM tickets WHERE TOKEN = ?");
    $ticket->execute([$token]);
    $ticket = $ticket->fetch();
    if (!$ticket) jsonOut(['success' => false, 'error' => 'Ticket not found'], 404);

    $pdo->prepare("INSERT INTO ticket_replies (TICKET_ID, AUTHOR_TYPE, MESSAGE) VALUES (?, 'customer', ?)")
        ->execute([$ticket['TICKET_ID'], $message]);

    // A customer following up on a resolved/closed ticket reopens it.
    if (in_array($ticket['STATUS'], ['resolved', 'closed'])) {
        $pdo->prepare("UPDATE tickets SET STATUS='open', UPDATED_AT=NOW() WHERE TICKET_ID=?")->execute([$ticket['TICKET_ID']]);
    } else {
        $pdo->prepare("UPDATE tickets SET UPDATED_AT=NOW() WHERE TICKET_ID=?")->execute([$ticket['TICKET_ID']]);
    }

    jsonOut(['success' => true]);
} catch (Exception $e) {
    jsonOut(['success' => false, 'error' => 'Server error'], 500);
}
