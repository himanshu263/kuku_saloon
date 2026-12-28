<?php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';

$session = requireLogin();
$pdo = getDB();

$data = json_decode(file_get_contents('php://input'), true);
$bookingId = $data['booking_id'] ?? null;
$action = $data['action'] ?? 'none';

if (!$bookingId || !in_array($action, ['none', 'called_confirmed', 'called_delayed', 'called_cancelled', 'no_response'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid parameters']);
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE bookings SET LATE_ACTION = ?, UPDATED_AT = NOW() WHERE BOOKING_ID = ?");
    $stmt->execute([$action, $bookingId]);
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
