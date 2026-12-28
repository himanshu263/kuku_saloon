<?php
header('Content-Type: application/json');
require_once '../../config/database.php';
requireLogin();
$pdo = getDB();

try {
    $keys = $_GET['keys'] ?? '';
    if (!$keys) jsonOut(['success' => false, 'error' => 'No keys provided'], 400);

    // Explicit allowlist — never expose secret keys (owner_pin, smtp_pass, API keys, tokens)
    $allowedKeys = [
        'company_name', 'company_logo', 'login_background_image',
        'currency_symbol', 'tax_mode', 'gst_cgst_rate', 'gst_sgst_rate', 'default_hsn',
        'business_type', 'business_preset', 'enabled_modules',
        'invoice_prefix', 'booking_ref_prefix', 'booking_advance_days',
        'late_threshold_mins', 'loyalty_points_per_100', 'face_match_threshold',
        'whatsapp_enabled', 'whatsapp_api_link', 'print_enabled', 'default_print_format',
    ];

    $requested = array_values(array_unique(array_filter(array_map('trim', explode(',', $keys)))));
    $keyList   = array_values(array_intersect($requested, $allowedKeys));
    if (!$keyList) {
        jsonOut(['success' => true, 'settings' => []]);
    }

    $ph = implode(',', array_fill(0, count($keyList), '?'));
    $stmt = $pdo->prepare("SELECT SETTING_KEY, SETTING_VALUE FROM system_settings WHERE SETTING_KEY IN ($ph)");
    $stmt->execute($keyList);
    $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    jsonOut(['success' => true, 'settings' => $settings]);
} catch (Throwable $e) {
    jsonOut(['success' => false, 'error' => 'Failed to load settings'], 500);
}
