<?php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';
$session = requireLogin('superadmin');
$pdo     = getDB();
$in      = json_decode(file_get_contents('php://input'), true) ?? [];
if (empty($in)) jsonOut(['success' => false, 'error' => 'No data'], 400);

try {
    // Ensure a profile exists in company_profile table
    $stmt = $pdo->query("SELECT profile_id FROM company_profile LIMIT 1");
    $profile = $stmt->fetch();

    if (!$profile) {
        $pdo->exec("INSERT INTO company_profile (salon_name) VALUES ('New Salon')");
        $profileId = $pdo->lastInsertId();
    } else {
        $profileId = $profile['profile_id'];
    }

    // Map the incoming data to the new company_profile table
    $mapping = [
        'company_name'    => 'salon_name',
        'currency_symbol'  => 'currency',
        'opening_time'     => 'opening_time',
        'closing_time'     => 'closing_time',
        'gst_number'      => 'gst_number',
        'phone'           => 'phone',
        'email'           => 'email',
        'address'         => 'address'
    ];

    // Update structured company_profile
    $updateFields = [];
    $params = [];
    foreach ($in as $key => $value) {
        if (isset($mapping[$key]) && $mapping[$key] !== null) {
            $updateFields[] = "`{$mapping[$key]}` = ?";
            $params[] = $value;
        }
    }

    if (!empty($updateFields)) {
        $sql = "UPDATE company_profile SET " . implode(', ', $updateFields) . " WHERE profile_id = ?";
        $params[] = $profileId;
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
    }

    // Legacy support: Save everything to system_settings to avoid breaking other pages
    $stmt_legacy = $pdo->prepare("INSERT INTO system_settings (SETTING_KEY, SETTING_VALUE) VALUES (?,?) ON DUPLICATE KEY UPDATE SETTING_VALUE=VALUES(SETTING_VALUE)");
    foreach ($in as $key => $val) {
        $stmt_legacy->execute([preg_replace('/[^a-z0-9_]/', '', $key), $val]);
    }

    auditLog($pdo, $session, 'settings_update', 'company_profile');
    jsonOut(['success' => true, 'message' => 'Company settings updated successfully']);
} catch (Exception $e) {
    jsonOut(['success' => false, 'error' => $e->getMessage()], 500);
}
