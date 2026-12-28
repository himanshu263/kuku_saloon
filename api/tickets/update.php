<?php
// POST /api/tickets/update.php
// Body: { ticket_id, status?, priority?, assigned_to? }
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';
$session = requireLogin();
$pdo     = getDB();

$in       = json_decode(file_get_contents('php://input'), true) ?? [];
$ticketId = (int)($in['ticket_id'] ?? 0);
if (!$ticketId) jsonOut(['success' => false, 'error' => 'Invalid request'], 400);

try {
    $t = $pdo->prepare("SELECT OUTLET_ID, STATUS FROM tickets WHERE TICKET_ID = ?");
    $t->execute([$ticketId]);
    $ticket = $t->fetch();
    if (!$ticket) jsonOut(['success' => false, 'error' => 'Ticket not found'], 404);

    if (!isAdminOrAbove($session) && $session['outlet_id'] && (int)$ticket['OUTLET_ID'] !== (int)$session['outlet_id']) {
        jsonOut(['success' => false, 'error' => 'Access denied'], 403);
    }

    $fields = []; $params = [];

    if (isset($in['status']) && in_array($in['status'], ['open', 'in_progress', 'resolved', 'closed'])) {
        $fields[] = 'STATUS = ?'; $params[] = $in['status'];
        $fields[] = 'RESOLVED_AT = ' . (in_array($in['status'], ['resolved', 'closed']) ? 'NOW()' : 'NULL');
    }
    if (isset($in['priority']) && in_array($in['priority'], ['low', 'medium', 'high', 'urgent'])) {
        $fields[] = 'PRIORITY = ?'; $params[] = $in['priority'];
    }
    if (array_key_exists('assigned_to', $in)) {
        $fields[] = 'ASSIGNED_TO = ?'; $params[] = (int)$in['assigned_to'] ?: null;
    }

    if (!$fields) jsonOut(['success' => false, 'error' => 'Nothing to update'], 400);

    $params[] = $ticketId;
    $pdo->prepare("UPDATE tickets SET " . implode(', ', $fields) . ", UPDATED_AT=NOW() WHERE TICKET_ID = ?")
        ->execute($params);

    auditLog($pdo, $session, 'ticket_update', 'tickets', $ticketId, ['status' => $ticket['STATUS']], $in);
    jsonOut(['success' => true]);
} catch (Exception $e) {
    jsonOut(['success' => false, 'error' => $e->getMessage()], 500);
}
