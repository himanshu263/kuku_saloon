<?php
// /api/rooms/index.php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';

$session = requireLogin();
$pdo     = getDB();
$method  = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $outletId = (int)($_GET['outlet_id'] ?? $session['outlet_id'] ?? 0);
    $date     = $_GET['date'] ?? date('Y-m-d');

    $where = 'r.IS_ACTIVE=1';
    $params = [];
    if ($outletId) { $where .= ' AND r.OUTLET_ID=?'; $params[] = $outletId; }

    $stmt = $pdo->prepare("
        SELECT r.*,
               o.OUTLET_NAME,
               (SELECT b.CUSTOMER_ID FROM bookings b WHERE b.ROOM_ID=r.ROOM_ID
                    AND b.BOOKING_DATE=? AND b.STATUS='ongoing' LIMIT 1) AS current_booking_cust,
               (SELECT c.FULL_NAME FROM bookings b JOIN customers c ON b.CUSTOMER_ID=c.CUSTOMER_ID
                    WHERE b.ROOM_ID=r.ROOM_ID AND b.BOOKING_DATE=? AND b.STATUS='ongoing' LIMIT 1) AS current_guest,
               (SELECT e.EMP_NAME FROM bookings b JOIN employees e ON b.THERAPIST_ID=e.EMP_ID
                    WHERE b.ROOM_ID=r.ROOM_ID AND b.BOOKING_DATE=? AND b.STATUS='ongoing' LIMIT 1) AS current_therapist,
               (SELECT b.START_TIME FROM bookings b WHERE b.ROOM_ID=r.ROOM_ID
                    AND b.BOOKING_DATE=? AND b.STATUS='ongoing' LIMIT 1) AS session_start,
               (SELECT b.END_TIME FROM bookings b WHERE b.ROOM_ID=r.ROOM_ID
                    AND b.BOOKING_DATE=? AND b.STATUS='ongoing' LIMIT 1) AS session_end
        FROM rooms r
        JOIN outlets o ON r.OUTLET_ID=o.OUTLET_ID
        WHERE $where
        ORDER BY r.OUTLET_ID, r.DISPLAY_ORDER
    ");
    $stmt->execute(array_merge([$date, $date, $date, $date, $date], $params));
    jsonOut(['success' => true, 'rooms' => $stmt->fetchAll()]);
}

elseif ($method === 'PATCH') {
    $in     = json_decode(file_get_contents('php://input'), true) ?? [];
    $roomId = (int)($in['room_id'] ?? 0);
    $status = $in['status'] ?? '';
    $allowed = ['free','occupied','cleaning','maintenance'];
    if (!$roomId || !in_array($status, $allowed))
        jsonOut(['success' => false, 'error' => 'Invalid room_id or status'], 400);
    $pdo->prepare("UPDATE rooms SET LIVE_STATUS=? WHERE ROOM_ID=?")->execute([$status, $roomId]);
    jsonOut(['success' => true, 'message' => "Room status updated to $status"]);
}

elseif ($method === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $roomId = (int)($in['room_id'] ?? 0);
    $fields = [
        'OUTLET_ID'     => (int)($in['outlet_id'] ?? $session['outlet_id'] ?? 0),
        'ROOM_CODE'     => strtoupper(trim($in['room_code'] ?? '')),
        'ROOM_NAME'     => $in['room_name'] ?? '',
        'ROOM_TYPE'     => $in['room_type'] ?? 'standard',
        'CAPACITY'      => (int)($in['capacity'] ?? 1),
        'DISPLAY_ORDER' => (int)($in['display_order'] ?? 0),
        'IS_ACTIVE'     => (int)($in['is_active'] ?? 1),
        'NOTES'         => $in['notes'] ?? null,
    ];
    if ($roomId) {
        $sets = implode(', ', array_map(fn($k) => "$k=?", array_keys($fields)));
        $pdo->prepare("UPDATE rooms SET $sets WHERE ROOM_ID=?")->execute([...array_values($fields), $roomId]);
    } else {
        $cols = implode(', ', array_keys($fields));
        $ph   = implode(', ', array_fill(0, count($fields), '?'));
        $pdo->prepare("INSERT INTO rooms ($cols) VALUES ($ph)")->execute(array_values($fields));
        $roomId = $pdo->lastInsertId();
    }
    jsonOut(['success' => true, 'room_id' => $roomId]);
}

elseif ($method === 'DELETE') {
    $in     = json_decode(file_get_contents('php://input'), true) ?? [];
    $roomId = (int)($in['room_id'] ?? 0);
    $pdo->prepare("UPDATE rooms SET IS_ACTIVE=0 WHERE ROOM_ID=?")->execute([$roomId]);
    jsonOut(['success' => true]);
}

else { jsonOut(['success' => false, 'error' => 'Method not allowed'], 405); }
