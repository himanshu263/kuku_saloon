<?php
// GET /api/tickets/view.php?token=
// Public, unauthenticated — the customer's tracking link shows their own
// ticket + full thread. The token is the only credential; unguessable
// (16 random bytes) so this doesn't need a login.
header('Content-Type: application/json');
require_once '../../config/database.php';
$pdo = getDB();

$token = trim($_GET['token'] ?? '');
if (!$token)
    jsonOut(['success' => false, 'error' => 'Missing token'], 400);

try {
    $stmt = $pdo->prepare("
        SELECT t.*, c.FULL_NAME AS customer_name, o.OUTLET_NAME
        FROM tickets t
        JOIN customers c ON t.CUSTOMER_ID = c.CUSTOMER_ID
        LEFT JOIN outlets o ON t.OUTLET_ID = o.OUTLET_ID
        WHERE t.TOKEN = ?
    ");
    $stmt->execute([$token]);
    $ticket = $stmt->fetch();
    if (!$ticket)
        jsonOut(['success' => false, 'error' => 'Ticket not found'], 404);

    $replies = $pdo->prepare("
        SELECT r.REPLY_ID, r.AUTHOR_TYPE, r.MESSAGE, r.CREATED_AT, u.FULL_NAME AS staff_name
        FROM ticket_replies r
        LEFT JOIN users u ON r.AUTHOR_USER_ID = u.USER_ID
        WHERE r.TICKET_ID = ?
        ORDER BY r.CREATED_AT ASC
    ");
    $replies->execute([$ticket['TICKET_ID']]);
    $ticket['replies'] = $replies->fetchAll();

    jsonOut(['success' => true, 'ticket' => $ticket]);
} catch (Exception $e) {
    jsonOut(['success' => false, 'error' => 'Server error'], 500);
}
