<?php
// GET /api/tickets/index.php?ticket_id=  OR  ?status=&priority=&outlet_id=
// Admin/staff — list tickets or fetch one with its full reply thread.
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';
$session = requireLogin();
$pdo     = getDB();

$outletScope = (!isAdminOrAbove($session) && $session['outlet_id'])
    ? (int)$session['outlet_id'] : null;

$ticketId = (int)($_GET['ticket_id'] ?? 0);

try {
    if ($ticketId) {
        $stmt = $pdo->prepare("
            SELECT t.*, c.FULL_NAME AS customer_name, c.MOBILE, o.OUTLET_NAME, u.FULL_NAME AS assigned_name
            FROM tickets t
            JOIN customers c ON t.CUSTOMER_ID = c.CUSTOMER_ID
            LEFT JOIN outlets o ON t.OUTLET_ID = o.OUTLET_ID
            LEFT JOIN users u ON t.ASSIGNED_TO = u.USER_ID
            WHERE t.TICKET_ID = ?
        ");
        $stmt->execute([$ticketId]);
        $ticket = $stmt->fetch();
        if (!$ticket) jsonOut(['success' => false, 'error' => 'Ticket not found'], 404);
        if ($outletScope && (int)$ticket['OUTLET_ID'] !== $outletScope) {
            jsonOut(['success' => false, 'error' => 'Access denied'], 403);
        }

        $replies = $pdo->prepare("
            SELECT r.REPLY_ID, r.AUTHOR_TYPE, r.MESSAGE, r.CREATED_AT, u.FULL_NAME AS staff_name
            FROM ticket_replies r
            LEFT JOIN users u ON r.AUTHOR_USER_ID = u.USER_ID
            WHERE r.TICKET_ID = ?
            ORDER BY r.CREATED_AT ASC
        ");
        $replies->execute([$ticketId]);
        $ticket['replies'] = $replies->fetchAll();

        jsonOut(['success' => true, 'ticket' => $ticket]);
    }

    $where  = ['1=1'];
    $params = [];

    if ($outletScope) { $where[] = 't.OUTLET_ID = ?'; $params[] = $outletScope; }
    elseif (!empty($_GET['outlet_id'])) { $where[] = 't.OUTLET_ID = ?'; $params[] = (int)$_GET['outlet_id']; }

    if (!empty($_GET['status']))   { $where[] = 't.STATUS = ?';   $params[] = $_GET['status']; }
    if (!empty($_GET['priority'])) { $where[] = 't.PRIORITY = ?'; $params[] = $_GET['priority']; }

    $stmt = $pdo->prepare("
        SELECT t.TICKET_ID, t.TICKET_NUMBER, t.SUBJECT, t.PRIORITY, t.STATUS, t.CREATED_AT, t.UPDATED_AT,
               c.FULL_NAME AS customer_name, c.MOBILE, o.OUTLET_NAME, u.FULL_NAME AS assigned_name,
               (SELECT COUNT(*) FROM ticket_replies r WHERE r.TICKET_ID = t.TICKET_ID) AS reply_count
        FROM tickets t
        JOIN customers c ON t.CUSTOMER_ID = c.CUSTOMER_ID
        LEFT JOIN outlets o ON t.OUTLET_ID = o.OUTLET_ID
        LEFT JOIN users u ON t.ASSIGNED_TO = u.USER_ID
        WHERE " . implode(' AND ', $where) . "
        ORDER BY FIELD(t.STATUS,'open','in_progress','resolved','closed'), t.CREATED_AT DESC
        LIMIT 500
    ");
    $stmt->execute($params);
    jsonOut(['success' => true, 'tickets' => $stmt->fetchAll()]);
} catch (Exception $e) {
    jsonOut(['success' => false, 'error' => $e->getMessage()], 500);
}
