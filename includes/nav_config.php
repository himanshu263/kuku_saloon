<?php
/**
 * includes/nav_config.php
 * Centralized navigation structure, icons, and module visibility logic.
 */

function getNavItems(): array
{
    return [
        // Overview
        ['id' => 'index', 'label' => 'Dashboard', 'roles' => ['owner', 'outlet_admin', 'cashier'], 'color' => '#3b82f6'],

        // Core Operations
        ['id' => 'billing',      'label' => 'POS & Billing',     'roles' => ['owner', 'outlet_admin', 'cashier'], 'section_before' => 'Core Operations', 'color' => '#d97706'],
        ['id' => 'bookings',     'label' => 'Bookings',          'roles' => ['owner', 'outlet_admin', 'cashier'], 'color' => '#10b981'],
        ['id' => 'booking_only', 'label' => 'Booking View Only', 'roles' => ['owner', 'outlet_admin', 'cashier'], 'color' => '#059669'],
        ['id' => 'customers',    'label' => 'Customers',         'roles' => ['owner', 'outlet_admin', 'cashier'], 'color' => '#8b5cf6'],
        ['id' => 'services',     'label' => 'Services Menu',     'roles' => ['owner', 'outlet_admin', 'cashier'], 'color' => '#06b6d4'],

        // Floor & Packages
        ['id' => 'salon_stations', 'label' => 'Chairs / Stations', 'roles' => ['owner', 'outlet_admin', 'cashier'], 'section_before' => 'Floor & Packages', 'type' => 'salon', 'color' => '#14b8a6'],
        ['id' => 'rooms',          'label' => 'Spa Rooms',         'roles' => ['owner', 'outlet_admin', 'cashier'], 'type' => 'spa', 'color' => '#0d9488'],
        ['id' => 'packages',       'label' => 'Packages',          'roles' => ['owner', 'outlet_admin', 'cashier'], 'color' => '#ec4899'],
        ['id' => 'vouchers',       'label' => 'Vouchers',          'roles' => ['owner', 'outlet_admin', 'cashier'], 'color' => '#f59e0b'],

        // Staff & Attendance
        ['id' => 'employees',      'label' => 'Employees',        'roles' => ['owner', 'outlet_admin'], 'section_before' => 'Staff & Attendance', 'color' => '#6366f1'],
        ['id' => 'attendance',     'label' => 'Attendance',       'roles' => ['owner', 'outlet_admin', 'cashier'], 'color' => '#dc2626'],
        ['id' => 'staff_roster',   'label' => 'Staff Roster',     'roles' => ['owner', 'outlet_admin'], 'color' => '#4f46e5'],
        ['id' => 'shifts',         'label' => 'Shift Management', 'roles' => ['owner', 'outlet_admin'], 'color' => '#0ea5e9'],
        ['id' => 'leave_requests', 'label' => 'Leave Requests',   'roles' => ['owner', 'outlet_admin'], 'color' => '#ef4444'],

        // Inventory & Finance
        ['id' => 'stock',             'label' => 'Inventory',         'roles' => ['owner', 'outlet_admin'], 'section_before' => 'Inventory & Finance', 'color' => '#b45309'],
        ['id' => 'inventory_masters', 'label' => 'Inventory Masters', 'roles' => ['owner'], 'color' => '#92400e'],
        ['id' => 'purchases',         'label' => 'Purchases',         'roles' => ['owner', 'outlet_admin'], 'color' => '#a16207'],
        ['id' => 'suppliers',         'label' => 'Suppliers',         'roles' => ['owner', 'outlet_admin'], 'color' => '#78716c'],
        ['id' => 'expenses',          'label' => 'Expense Manager',   'roles' => ['owner', 'outlet_admin'], 'color' => '#e11d48'],

        // Reports & GST
        ['id' => 'reports',                'label' => 'Reports Suite (All)',    'roles' => ['owner', 'outlet_admin'], 'section_before' => 'Reports & GST', 'color' => '#1e40af'],
        ['id' => 'sales_reports',          'label' => 'Detailed Sales Reports', 'roles' => ['owner', 'outlet_admin'], 'color' => '#3b82f6'],
        ['id' => 'employee_reports',       'label' => 'Employee Sales Report',  'roles' => ['owner', 'outlet_admin'], 'color' => '#0891b2'],
        ['id' => 'advanced_reports',       'label' => 'Insights Dashboard',     'roles' => ['owner', 'outlet_admin'], 'color' => '#2563eb'],
        ['id' => 'tax_breakup_report',     'label' => 'Tax Breakup Report',     'roles' => ['owner', 'outlet_admin'], 'color' => '#0d9488'],
        ['id' => 'hsn_report',             'label' => 'HSN-wise Summary',       'roles' => ['owner', 'outlet_admin'], 'color' => '#0369a1'],
        ['id' => 'composition_gst_report', 'label' => 'Composition GST Report', 'roles' => ['owner', 'outlet_admin'], 'color' => '#059669'],
        ['id' => 'rate_change_report',     'label' => 'Rate Change Report',     'roles' => ['owner'], 'color' => '#b91c1c'],
        ['id' => 'customer_ledger',        'label' => 'Customer Ledger',        'roles' => ['owner', 'outlet_admin'], 'color' => '#4338ca'],
        ['id' => 'stock_dashboard',        'label' => 'Stock Analytics',        'roles' => ['owner', 'outlet_admin'], 'color' => '#1e3a8a'],
        ['id' => 'package_reports',        'label' => 'Package Tracking',       'roles' => ['owner', 'outlet_admin'], 'color' => '#c026d3'],

        // Care & Marketing
        ['id' => 'tickets',             'label' => 'Support Tickets',  'roles' => ['superadmin', 'owner', 'outlet_admin'], 'section_before' => 'Care & Marketing', 'color' => '#e11d48'],
        ['id' => 'feedback_reports',    'label' => 'Service Feedback', 'roles' => ['superadmin', 'owner', 'outlet_admin'], 'color' => '#f59e0b'],
        ['id' => 'marketing_dashboard', 'label' => 'Marketing Hub',    'roles' => ['superadmin', 'owner', 'outlet_admin'], 'color' => '#7c3aed'],
        ['id' => 'website_cms',         'label' => 'Website CMS',      'roles' => ['superadmin', 'owner'], 'color' => '#b8860b'],

        // Client Admin Settings
        ['id' => 'users',            'label' => 'User & Role Manager', 'roles' => ['superadmin', 'owner'], 'section_before' => 'Admin & Setup', 'color' => '#374151'],
        ['id' => 'outlets',          'label' => 'Manage Branches',     'roles' => ['superadmin', 'owner'], 'color' => '#374151'],
        ['id' => 'company_settings', 'label' => 'Salon Profile',       'roles' => ['superadmin', 'owner'], 'color' => '#4b5563'],
        ['id' => 'import_data',      'label' => 'Excel Import',        'roles' => ['superadmin', 'owner'], 'color' => '#0f766e'],

        // Super Admin Only (Business Setup & Module Control)
        ['id' => 'superadmin',     'label' => 'Super Admin Hub',  'roles' => ['superadmin'], 'section_before' => 'Super Admin', 'color' => '#b8860b'],
        ['id' => 'module_manager', 'label' => 'Modules & Modes',  'roles' => ['superadmin'], 'color' => '#b8860b'],
        ['id' => 'settings',       'label' => 'System Config',    'roles' => ['superadmin'], 'color' => '#1f2937'],
        ['id' => 'audit_log',      'label' => 'Audit Log',        'roles' => ['superadmin'], 'color' => '#111827'],
    ];
}

function getNavIcons(): array
{
    return [
        'superadmin'             => 'fas fa-crown',
        'index'                  => 'fas fa-chart-line',
        'bookings'               => 'fas fa-calendar-check',
        'booking_only'           => 'fas fa-calendar-day',
        'vouchers'               => 'fas fa-ticket',
        'customers'              => 'fas fa-user-group',
        'tickets'                => 'fas fa-headset',
        'employees'              => 'fas fa-user-tie',
        'packages'               => 'fas fa-gift',
        'rooms'                  => 'fas fa-door-open',
        'services'               => 'fas fa-wand-magic-sparkles',
        'billing'                => 'fas fa-file-invoice-dollar',
        'salon_stations'         => 'fas fa-chair',
        'stock'                  => 'fas fa-boxes-stacked',
        'inventory_masters'      => 'fas fa-tags',
        'purchases'              => 'fas fa-receipt',
        'suppliers'              => 'fas fa-truck',
        'staff_roster'           => 'fas fa-calendar-week',
        'shifts'                 => 'fas fa-clock',
        'leave_requests'         => 'fas fa-calendar-xmark',
        'attendance'             => 'fas fa-fingerprint',
        'expenses'               => 'fas fa-wallet',
        'reports'                => 'fas fa-chart-pie',
        'advanced_reports'       => 'fas fa-chart-area',
        'sales_reports'          => 'fas fa-file-invoice',
        'employee_reports'       => 'fas fa-user-check',
        'rate_change_report'     => 'fas fa-tags',
        'composition_gst_report' => 'fas fa-file-lines',
        'tax_breakup_report'     => 'fas fa-calculator',
        'hsn_report'             => 'fas fa-barcode',
        'customer_ledger'        => 'fas fa-address-book',
        'stock_dashboard'        => 'fas fa-box-open',
        'marketing_dashboard'    => 'fas fa-bullhorn',
        'package_reports'        => 'fas fa-ticket',
        'feedback_reports'       => 'fas fa-star',
        'website_cms'            => 'fas fa-palette',
        'module_manager'         => 'fas fa-cubes',
        'company_settings'       => 'fas fa-building',
        'import_data'            => 'fas fa-file-import',
        'outlets'                => 'fas fa-map-location-dot',
        'users'                  => 'fas fa-user-shield',
        'settings'               => 'fas fa-sliders',
        'audit_log'              => 'fas fa-shield-halved',
    ];
}

function isModuleVisible(array $item, string $role, mixed $globalEnabled, mixed $userCustomMods, array $alwaysOpen): bool
{
    // Super Admin always sees and accesses every module
    if ($role === 'superadmin') {
        return true;
    }
    if (!in_array($role, $item['roles'], true)) {
        return false;
    }
    $id = $item['id'];
    if ($role === 'owner' && in_array($id, ['index', 'users', 'outlets', 'company_settings', 'website_cms'], true)) {
        return true;
    }
    if (is_array($globalEnabled) && !in_array($id, $globalEnabled, true) && !in_array($id, $alwaysOpen, true)) {
        return false;
    }
    if (is_array($userCustomMods) && !in_array($id, $userCustomMods, true) && $id !== 'index') {
        return false;
    }
    return true;
}
