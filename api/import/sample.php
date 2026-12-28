<?php
/**
 * GET /api/import/sample.php?type=customers|inventory|staff|services|suppliers
 * Downloads a ready-to-use Excel-friendly UTF-8 CSV template with sample rows.
 */
require_once __DIR__ . '/../../config/database.php';
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['lifetime' => 0, 'path' => APP_BASE, 'secure' => false, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
requireLogin();

$type = strtolower(trim($_GET['type'] ?? 'customers'));
$allowed = ['customers', 'inventory', 'staff', 'services', 'suppliers'];
if (!in_array($type, $allowed, true)) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Invalid sample type']);
    exit;
}

$file = __DIR__ . '/../../assets/samples/sample_' . $type . '.csv';
if (!file_exists($file)) {
    http_response_code(404);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Sample template not found']);
    exit;
}

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="kuku_saloon_sample_' . $type . '.csv"');
header('Cache-Control: no-store, no-cache, must-revalidate');
// UTF-8 BOM so Microsoft Excel detects Unicode (₹, Hindi, etc.) cleanly
echo "\xEF\xBB\xBF";
readfile($file);
exit;
