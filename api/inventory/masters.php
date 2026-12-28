<?php
// /api/inventory/masters.php
header('Content-Type: application/json');
require_once '../../config/database.php';
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['lifetime'=>0,'path'=>APP_BASE,'secure'=>false,'httponly'=>true,'samesite'=>'Lax']);
    session_start();
}
if (empty($_SESSION['user_id'])) {
    jsonOut(['success' => false, 'error' => 'Unauthorized'], 401);
}
$pdo = getDB();
$type = $_GET['type'] ?? '';

if ($type === 'hsn') {
    jsonOut(['success' => true, 'data' => $pdo->query("SELECT * FROM inv_hsn WHERE IS_ACTIVE=1")->fetchAll()]);
} elseif ($type === 'brands') {
    jsonOut(['success' => true, 'data' => $pdo->query("SELECT * FROM inv_brands WHERE IS_ACTIVE=1")->fetchAll()]);
} elseif ($type === 'categories') {
    jsonOut(['success' => true, 'data' => $pdo->query("SELECT * FROM inv_categories WHERE IS_ACTIVE=1")->fetchAll()]);
} else {
    jsonOut(['success' => false, 'error' => 'Invalid type']);
}
