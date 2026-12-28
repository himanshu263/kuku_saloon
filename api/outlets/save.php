<?php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';
$session = requireLogin('owner');
$pdo     = getDB();

try {
    $oid = (int)($_POST['outlet_id'] ?? 0);
    if (!$oid) jsonOut(['success' => false, 'error' => 'Invalid Outlet ID'], 400);

    // Handle Logo Upload (strict image MIME + size validation)
    $logoPath = null;
    if (!empty($_FILES['logo']['tmp_name']) && is_uploaded_file($_FILES['logo']['tmp_name'])) {
        if (($_FILES['logo']['size'] ?? 0) > 2 * 1024 * 1024) {
            jsonOut(['success' => false, 'error' => 'Logo must be under 2 MB'], 400);
        }
        $allowedMime = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($_FILES['logo']['tmp_name']);
        if (!isset($allowedMime[$mime]) || @getimagesize($_FILES['logo']['tmp_name']) === false) {
            jsonOut(['success' => false, 'error' => 'Only valid PNG, JPG, or WEBP images are allowed'], 400);
        }
        $targetDir = "../../assets/uploads/";
        if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);

        $fileName = "logo_" . bin2hex(random_bytes(6)) . "." . $allowedMime[$mime];
        $targetFile = $targetDir . $fileName;

        if (move_uploaded_file($_FILES['logo']['tmp_name'], $targetFile)) {
            $logoPath = "/assets/uploads/" . $fileName;
        }
    }

    // Prepare update query
    $gstScheme = ($_POST['gst_scheme'] ?? '') === 'composition' ? 'composition' : 'regular';
    $fields = [
        'OUTLET_NAME'    => $_POST['outlet_name'] ?? '',
        'ADDRESS'        => $_POST['address'] ?? '',
        'CITY'           => $_POST['city'] ?? '',
        'GST_NUMBER'     => $_POST['gst_number'] ?? '',
        'GST_SCHEME'     => $gstScheme,
        'CONTACT_PHONE'  => $_POST['contact_phone'] ?? '',
        'CONTACT_EMAIL'  => $_POST['contact_email'] ?? '',
        'WHATSAPP'       => $_POST['whatsapp'] ?? '',
        'OPENING_TIME'   => $_POST['opening_time'] ?? '09:00',
        'CLOSING_TIME'   => $_POST['closing_time'] ?? '21:00',
        'INVOICE_HEADER' => $_POST['invoice_header'] ?? '',
        'INVOICE_FOOTER' => $_POST['invoice_footer'] ?? ''
    ];

    if ($logoPath) {
        $fields['LOGO_PATH'] = $logoPath;
    }

    $updateParts = [];
    $params = [];
    foreach ($fields as $col => $val) {
        $updateParts[] = "`$col` = ?";
        $params[] = $val;
    }
    $params[] = $oid;

    $sql = "UPDATE outlets SET " . implode(', ', $updateParts) . " WHERE OUTLET_ID = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    // Owner PIN is a global (not per-outlet) setting saved from this same form
    if (isset($_POST['owner_pin'])) {
        $pdo->prepare("INSERT INTO system_settings (SETTING_KEY, SETTING_VALUE) VALUES ('owner_pin', ?) ON DUPLICATE KEY UPDATE SETTING_VALUE=VALUES(SETTING_VALUE)")
            ->execute([$_POST['owner_pin']]);
    }
    
    // Update company_profile as well if it exists
    $pdo->prepare("UPDATE company_profile SET salon_name = ?, address = ?, gst_number = ?, phone = ?, email = ?, opening_time = ?, closing_time = ? WHERE profile_id = (SELECT profile_id FROM (SELECT profile_id FROM company_profile LIMIT 1) as x)")
        ->execute([
            $_POST['outlet_name'], $_POST['address'], $_POST['gst_number'], 
            $_POST['contact_phone'], $_POST['contact_email'], 
            $_POST['opening_time'], $_POST['closing_time']
        ]);

    auditLog($pdo, $session, 'outlet_update', 'outlets', $oid);
    
    jsonOut(['success' => true, 'message' => 'Settings updated successfully']);
} catch (Exception $e) {
    jsonOut(['success' => false, 'error' => $e->getMessage()], 500);
}
