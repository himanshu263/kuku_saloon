<?php
// GET /api/services/template.php — Download sample CSV template
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';
requireLogin();

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="services_import_template.csv"');
header('Cache-Control: no-cache');

$out = fopen('php://output', 'w');
fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM for Excel

fputcsv($out, [
    'category_name',   // Required. Will be created if not exists.
    'category_type',   // spa or salon
    'service_name',    // Required
    'price',           // Required. e.g. 1500
    'duration_mins',   // e.g. 60
    'gst_rate',        // e.g. 5
    'gender_for',      // both / male / female
    'description',     // Optional
    'hsn_code',        // Optional. Default 999721
    'is_discountable', // 1 = yes, 0 = no
]);

// Sample rows
$samples = [
    ['Facial', 'spa', 'Classic Facial', '1200', '60', '5', 'female', 'Deep cleansing facial', '999721', '1'],
    ['Facial', 'spa', 'Gold Facial',    '2000', '75', '5', 'both',   'Luxury gold facial',    '999721', '1'],
    ['Hair',   'salon', 'Hair Cut',     '300',  '30', '5', 'male',   '',                      '999721', '1'],
    ['Hair',   'salon', 'Hair Colour',  '1500', '90', '5', 'female', 'Global colour',         '999721', '0'],
    ['Body',   'spa',   'Swedish Massage', '2500', '90', '5', 'both', 'Full body relaxation', '999721', '1'],
];

foreach ($samples as $row) {
    fputcsv($out, $row);
}

fclose($out);
