<?php
// api/staff/appointments.php
header('Content-Type: application/json');
require_once '../../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['lifetime'=>0,'path'=>APP_BASE,'secure'=>false,'httponly'=>true,'samesite'=>'Lax']);
    session_start();
}

if (empty($_SESSION['staff_id'])) {
    jsonOut(['success' => false, 'error' => 'Unauthorized'], 401);
}

$pdo = getDB();
$empId = $_SESSION['staff_id'];
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $date = $_GET['date'] ?? date('Y-m-d');
    
    $stmt = $pdo->prepare("
        SELECT b.*, c.FULL_NAME, c.MOBILE, 
               GROUP_CONCAT(s.SERVICE_NAME SEPARATOR ', ') as SERVICE_NAME
        FROM bookings b
        JOIN booking_items bi ON b.BOOKING_ID = bi.BOOKING_ID
        JOIN customers c ON b.CUSTOMER_ID = c.CUSTOMER_ID
        LEFT JOIN services s ON bi.SERVICE_ID = s.SERVICE_ID
        WHERE bi.THERAPIST_ID = ? AND b.BOOKING_DATE = ?
        GROUP BY b.BOOKING_ID
        ORDER BY b.START_TIME ASC
    ");
    $stmt->execute([$empId, $date]);
    $appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Find next upcoming appointment today
    $nextApt = null;
    $now = date('H:i:s');
    if ($date === date('Y-m-d')) {
        foreach ($appointments as $apt) {
            if (in_array($apt['STATUS'], ['pending', 'confirmed', 'waiting', 'checked_in']) && $apt['START_TIME'] >= $now) {
                $nextApt = $apt;
                break;
            }
        }
    }
    
    jsonOut([
        'success' => true,
        'appointments' => $appointments,
        'next_appointment' => $nextApt
    ]);
}
elseif ($method === 'PATCH') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $bookingId = $in['booking_id'] ?? 0;
    $status = $in['status'] ?? '';
    
    $validStatuses = ['ongoing', 'completed', 'cancelled'];
    if (!in_array($status, $validStatuses)) {
        jsonOut(['success' => false, 'error' => 'Invalid status']);
    }
    
    // Ensure the booking belongs to this employee
    $chk = $pdo->prepare("SELECT b.BOOKING_ID FROM bookings b JOIN booking_items bi ON b.BOOKING_ID = bi.BOOKING_ID WHERE b.BOOKING_ID = ? AND bi.THERAPIST_ID = ?");
    $chk->execute([$bookingId, $empId]);
    if (!$chk->fetch()) {
        jsonOut(['success' => false, 'error' => 'Booking not found or not assigned to you'], 403);
    }
    
    $pdo->prepare("UPDATE bookings SET STATUS = ? WHERE BOOKING_ID = ?")->execute([$status, $bookingId]);
    
    jsonOut(['success' => true, 'message' => 'Status updated']);
}
else {
    jsonOut(['success' => false, 'error' => 'Method not allowed'], 405);
}
