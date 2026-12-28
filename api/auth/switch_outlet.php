<?php
header('Content-Type: application/json');
require_once '../../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['lifetime' => 0, 'path' => APP_BASE, 'secure' => false, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
$session = requireLogin();

if (!isAdminOrAbove($session)) {
    jsonOut(['success' => false, 'error' => 'Only Super Admin or Client Admin can switch branches'], 403);
}

$in = json_decode(file_get_contents('php://input'), true) ?? [];
$id = (int)($in['outlet_id'] ?? 0);

if ($id === 0) {
    $_SESSION['outlet_id'] = null;
    jsonOut(['success' => true, 'outlet_id' => null, 'outlet_name' => 'All Outlets']);
}

$pdo = getDB();
$stmt = $pdo->prepare("SELECT OUTLET_ID, OUTLET_NAME FROM outlets WHERE OUTLET_ID = ? AND IS_ACTIVE = 1 LIMIT 1");
$stmt->execute([$id]);
$outlet = $stmt->fetch();

if (!$outlet) {
    jsonOut(['success' => false, 'error' => 'Invalid or inactive Outlet ID'], 404);
}

$_SESSION['outlet_id'] = (int)$outlet['OUTLET_ID'];
jsonOut(['success' => true, 'outlet_id' => (int)$outlet['OUTLET_ID'], 'outlet_name' => $outlet['OUTLET_NAME']]);
