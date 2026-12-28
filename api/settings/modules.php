<?php
/**
 * /api/settings/modules.php
 * Super Admin (owner) endpoint to get/update business presets & enabled modules.
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../config/database.php';
$session = requireLogin('superadmin');
$pdo = getDB();

$method = $_SERVER['REQUEST_METHOD'];

$presets = [
    'barber_only' => [
        'label' => '1. Barber / Solo Chair',
        'business_type' => 'salon',
        'desc'  => 'Simple everyday setup: POS & Billing, Appointments, Customers, Services, Chairs & Daily Sales.',
        'modules' => ['index', 'billing', 'bookings', 'customers', 'services', 'salon_stations', 'sales_reports']
    ],
    'salon_staff' => [
        'label' => '2. Salon + Staff & Attendance',
        'business_type' => 'salon',
        'desc'  => 'Salon POS & Bookings plus Staff profiles, Attendance Kiosk, Shifts, Roster, Expenses & Staff Sales.',
        'modules' => ['index', 'billing', 'bookings', 'customers', 'services', 'salon_stations', 'employees', 'attendance', 'shifts', 'staff_roster', 'expenses', 'sales_reports', 'employee_reports']
    ],
    'salon_retail' => [
        'label' => '3. Salon + Inventory & Retail',
        'business_type' => 'salon',
        'desc'  => 'Salon POS & Bookings plus Retail Product Stock, Purchases, Suppliers, Stock Analytics & GST Reports.',
        'modules' => ['index', 'billing', 'bookings', 'customers', 'services', 'salon_stations', 'stock', 'inventory_masters', 'purchases', 'suppliers', 'expenses', 'sales_reports', 'stock_dashboard', 'tax_breakup_report', 'hsn_report']
    ],
    'salon_spa' => [
        'label' => '4. Salon + Spa + Packages',
        'business_type' => 'both',
        'desc'  => 'Full Salon & Spa with Treatment Rooms, Packages, Vouchers, Staff, Attendance, Expenses & Reports.',
        'modules' => ['index', 'billing', 'bookings', 'booking_only', 'customers', 'services', 'rooms', 'salon_stations', 'packages', 'vouchers', 'employees', 'attendance', 'shifts', 'staff_roster', 'leave_requests', 'expenses', 'reports', 'sales_reports', 'package_reports', 'employee_reports']
    ],
    'franchise' => [
        'label' => '5. Multi-Branch Franchise',
        'business_type' => 'both',
        'desc'  => 'Complete multi-outlet operations: POS, Floor, Staff, Stock, GST/HSN Compliance, Ledger & Feedback.',
        'modules' => ['index', 'billing', 'bookings', 'booking_only', 'customers', 'services', 'rooms', 'salon_stations', 'packages', 'vouchers', 'employees', 'attendance', 'shifts', 'staff_roster', 'leave_requests', 'stock', 'inventory_masters', 'purchases', 'suppliers', 'expenses', 'reports', 'advanced_reports', 'sales_reports', 'employee_reports', 'tax_breakup_report', 'hsn_report', 'composition_gst_report', 'customer_ledger', 'stock_dashboard', 'package_reports', 'feedback_reports']
    ],
    'enterprise' => [
        'label' => '6. Full Enterprise ERP',
        'business_type' => 'both',
        'desc'  => 'All modules enabled: Marketing Hub, Support Tickets, Excel Import, Rate Changes & Audit Log.',
        'modules' => 'all'
    ]
];

if ($method === 'GET') {
    $preset = $pdo->query("SELECT SETTING_VALUE FROM system_settings WHERE SETTING_KEY='business_preset'")->fetchColumn() ?: 'enterprise';
    $bizType = $pdo->query("SELECT SETTING_VALUE FROM system_settings WHERE SETTING_KEY='business_type'")->fetchColumn() ?: 'both';
    $rawMods = $pdo->query("SELECT SETTING_VALUE FROM system_settings WHERE SETTING_KEY='enabled_modules'")->fetchColumn();
    $enabled = $rawMods ? json_decode($rawMods, true) : 'all';

    jsonOut([
        'success' => true,
        'preset' => $preset,
        'business_type' => $bizType,
        'enabled_modules' => $enabled,
        'presets' => $presets
    ]);
}

if ($method === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $preset = $in['preset'] ?? 'custom';
    $modules = $in['enabled_modules'] ?? 'all';
    $bizType = $in['business_type'] ?? null;

    if ($preset !== 'custom' && isset($presets[$preset])) {
        $modules = $presets[$preset]['modules'];
        $bizType = $presets[$preset]['business_type'];
    }

    if (is_array($modules)) {
        // Always keep dashboard + owner admin essentials accessible
        $modules = array_values(array_unique(array_merge(['index'], $modules)));
        $val = json_encode($modules);
        // Derive business_type automatically for custom combinations
        if (!$bizType || !in_array($bizType, ['salon', 'spa', 'both'], true)) {
            $hasRooms = in_array('rooms', $modules, true);
            $hasChairs = in_array('salon_stations', $modules, true);
            $bizType = ($hasRooms && !$hasChairs) ? 'spa' : (($hasChairs && !$hasRooms) ? 'salon' : 'both');
        }
    } else {
        $val = json_encode('all');
        $bizType = $bizType ?: 'both';
    }

    $stmt = $pdo->prepare("INSERT INTO system_settings (SETTING_KEY, SETTING_VALUE) VALUES (?, ?) ON DUPLICATE KEY UPDATE SETTING_VALUE = VALUES(SETTING_VALUE)");
    $stmt->execute(['business_preset', $preset]);
    $stmt->execute(['enabled_modules', $val]);
    $stmt->execute(['business_type', $bizType]);

    auditLog($pdo, $session, 'modules_update', 'system_settings', 0, [], ['preset' => $preset, 'business_type' => $bizType, 'modules' => $modules]);

    jsonOut(['success' => true, 'preset' => $preset, 'business_type' => $bizType, 'enabled_modules' => $modules]);
}

jsonOut(['success' => false, 'error' => 'Method not allowed'], 405);
