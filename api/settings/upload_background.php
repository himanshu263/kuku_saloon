<?php
// POST /api/settings/upload_background.php (multipart/form-data, field name: background)
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';
$session = requireLogin('owner');
$pdo = getDB();

if (empty($_FILES['background']['tmp_name']) || !is_uploaded_file($_FILES['background']['tmp_name'])) {
    jsonOut(['success' => false, 'error' => 'No file uploaded'], 400);
}
if (($_FILES['background']['size'] ?? 0) > 5 * 1024 * 1024) {
    jsonOut(['success' => false, 'error' => 'Background image must be under 5 MB'], 400);
}

$allowedMime = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime  = $finfo->file($_FILES['background']['tmp_name']);
if (!isset($allowedMime[$mime]) || @getimagesize($_FILES['background']['tmp_name']) === false) {
    jsonOut(['success' => false, 'error' => 'Only valid JPG, PNG, or WEBP images are allowed'], 400);
}
$ext = $allowedMime[$mime];

$targetDir = "../../assets/uploads/";
if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);

$fileName = "login_bg_" . bin2hex(random_bytes(6)) . "." . $ext;
$targetFile = $targetDir . $fileName;

if (!move_uploaded_file($_FILES['background']['tmp_name'], $targetFile)) {
    jsonOut(['success' => false, 'error' => 'Failed to save uploaded file'], 500);
}

$path = "/assets/uploads/" . $fileName;

$pdo->prepare("INSERT INTO system_settings (SETTING_KEY, SETTING_VALUE) VALUES ('login_background_image', ?) ON DUPLICATE KEY UPDATE SETTING_VALUE = VALUES(SETTING_VALUE)")
    ->execute([$path]);

auditLog($pdo, $session, 'settings_update', 'system_settings', 0, [], ['login_background_image' => $path]);

jsonOut(['success' => true, 'path' => $path]);
