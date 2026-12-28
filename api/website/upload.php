<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config/database.php';

$session = requireLogin('owner');
$pdo     = getDB();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonOut(['success' => false, 'error' => 'Method not allowed'], 405);
}

$type = preg_replace('/[^a-z_]/', '', $_POST['type'] ?? 'media');
if (!in_array($type, ['hero_bg', 'about_img', 'gallery_img', 'media'], true)) {
    $type = 'media';
}

if (empty($_FILES['file']['tmp_name']) || !is_uploaded_file($_FILES['file']['tmp_name'])) {
    jsonOut(['success' => false, 'error' => 'No image file uploaded'], 400);
}

if (($_FILES['file']['size'] ?? 0) > 5 * 1024 * 1024) {
    jsonOut(['success' => false, 'error' => 'Image must be under 5 MB'], 400);
}

$allowedMime = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime  = $finfo->file($_FILES['file']['tmp_name']);
if (!isset($allowedMime[$mime]) || @getimagesize($_FILES['file']['tmp_name']) === false) {
    jsonOut(['success' => false, 'error' => 'Only valid JPG, PNG, or WEBP images are allowed'], 400);
}

$ext = $allowedMime[$mime];
$targetDir = __DIR__ . '/../../assets/uploads/';
if (!is_dir($targetDir)) {
    mkdir($targetDir, 0755, true);
}

$fileName   = 'website_' . $type . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
$targetFile = $targetDir . $fileName;

if (!move_uploaded_file($_FILES['file']['tmp_name'], $targetFile)) {
    jsonOut(['success' => false, 'error' => 'Failed to save uploaded image'], 500);
}

$relPath = 'assets/uploads/' . $fileName;
auditLog($pdo, $session, 'website_cms_upload', 'website_cms', 0, [], ['type' => $type, 'path' => $relPath]);

jsonOut(['success' => true, 'path' => $relPath]);
