<?php
// POST /api/settings/upload_logo.php (multipart form, field name "logo")
// Saves the app-wide brand logo shown on the login page and admin sidebar.
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';
$session = requireLogin('owner');
$pdo     = getDB();

try {
    if (empty($_FILES['logo']['tmp_name']) || !is_uploaded_file($_FILES['logo']['tmp_name'])) {
        jsonOut(['success' => false, 'error' => 'No file uploaded'], 400);
    }
    if (($_FILES['logo']['size'] ?? 0) > 2 * 1024 * 1024) {
        jsonOut(['success' => false, 'error' => 'Logo must be under 2 MB'], 400);
    }

    $allowedMime = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($_FILES['logo']['tmp_name']);
    if (!isset($allowedMime[$mime]) || @getimagesize($_FILES['logo']['tmp_name']) === false) {
        jsonOut(['success' => false, 'error' => 'Only valid PNG, JPG, or WEBP images are allowed'], 400);
    }
    $ext = $allowedMime[$mime];

    $targetDir = "../../assets/uploads/";
    if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);

    $fileName = "company_logo_" . bin2hex(random_bytes(6)) . "." . $ext;
    $targetFile = $targetDir . $fileName;

    if (!move_uploaded_file($_FILES['logo']['tmp_name'], $targetFile)) {
        jsonOut(['success' => false, 'error' => 'Failed to save file'], 500);
    }

    $logoPath = "/assets/uploads/" . $fileName;
    $pdo->prepare("INSERT INTO system_settings (SETTING_KEY, SETTING_VALUE) VALUES ('company_logo', ?) ON DUPLICATE KEY UPDATE SETTING_VALUE=VALUES(SETTING_VALUE)")
        ->execute([$logoPath]);

    auditLog($pdo, $session, 'settings_update', 'system_settings');
    jsonOut(['success' => true, 'logo_path' => $logoPath]);
} catch (Throwable $e) {
    jsonOut(['success' => false, 'error' => 'Upload failed'], 500);
}
