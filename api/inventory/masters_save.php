<?php
// /api/inventory/masters_save.php
header('Content-Type: application/json');
require_once '../../config/database.php';
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['lifetime'=>0,'path'=>APP_BASE,'secure'=>false,'httponly'=>true,'samesite'=>'Lax']);
    session_start();
}
if (empty($_SESSION['user_id']) || !isAdminOrAbove($_SESSION)) {
    jsonOut(['success' => false, 'error' => 'Forbidden: Owner access required'], 403);
}
$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];

$in = json_decode(file_get_contents('php://input'), true) ?? [];
$type = $in['type'] ?? '';

try {
    if ($method === 'POST') {
        if ($type === 'hsn') {
            $stmt = $pdo->prepare("INSERT INTO inv_hsn (HSN_CODE, GST_RATE, DESCRIPTION) VALUES (?, ?, ?)");
            $stmt->execute([$in['code'], $in['gst'], $in['desc']]);
        } elseif ($type === 'brand') {
            $stmt = $pdo->prepare("INSERT INTO inv_brands (BRAND_NAME) VALUES (?)");
            $stmt->execute([$in['name']]);
        } elseif ($type === 'category') {
            $stmt = $pdo->prepare("INSERT INTO inv_categories (CAT_NAME) VALUES (?)");
            $stmt->execute([$in['name']]);
        }
    } elseif ($method === 'DELETE') {
        $id = $in['id'];
        if ($type === 'hsn') {
            $pdo->prepare("DELETE FROM inv_hsn WHERE HSN_CODE = ?")->execute([$id]);
        } elseif ($type === 'brand') {
            $pdo->prepare("DELETE FROM inv_brands WHERE BRAND_ID = ?")->execute([$id]);
        } elseif ($type === 'category') {
            $pdo->prepare("DELETE FROM inv_categories WHERE CAT_ID = ?")->execute([$id]);
        }
    }
    jsonOut(['success' => true]);
} catch (Exception $e) {
    jsonOut(['success' => false, 'error' => $e->getMessage()]);
}
