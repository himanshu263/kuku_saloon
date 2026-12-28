<?php
// /api/outlets/index.php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';

$session = requireLogin();
$pdo     = getDB();
$method  = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $id = (int)($_GET['outlet_id'] ?? 0);
    if ($id) {
        $o = $pdo->prepare("SELECT o.*,
            (SELECT COUNT(*) FROM rooms r WHERE r.OUTLET_ID=o.OUTLET_ID AND r.IS_ACTIVE=1) AS total_rooms,
            (SELECT COUNT(*) FROM employee_outlets eo WHERE eo.OUTLET_ID=o.OUTLET_ID) AS total_staff,
            (SELECT COALESCE(SUM(i.GRAND_TOTAL),0) FROM invoices i WHERE i.OUTLET_ID=o.OUTLET_ID AND DATE(i.INVOICE_DATE)=CURDATE()) AS revenue_today,
            (SELECT COUNT(*) FROM bookings b WHERE b.OUTLET_ID=o.OUTLET_ID AND b.BOOKING_DATE=CURDATE()) AS bookings_today
            FROM outlets o WHERE o.OUTLET_ID=?");
        $o->execute([$id]);
        jsonOut(['success' => true, 'outlet' => $o->fetch()]);
    }

    $stmt = $pdo->query("SELECT o.*,
        (SELECT COUNT(*) FROM rooms r WHERE r.OUTLET_ID=o.OUTLET_ID AND r.IS_ACTIVE=1) AS total_rooms,
        (SELECT COUNT(*) FROM employee_outlets eo WHERE eo.OUTLET_ID=o.OUTLET_ID) AS total_staff,
        (SELECT COALESCE(SUM(i.GRAND_TOTAL),0) FROM invoices i WHERE i.OUTLET_ID=o.OUTLET_ID AND YEAR(i.INVOICE_DATE)=YEAR(CURDATE()) AND MONTH(i.INVOICE_DATE)=MONTH(CURDATE())) AS revenue_month,
        (SELECT COUNT(*) FROM bookings b WHERE b.OUTLET_ID=o.OUTLET_ID AND b.BOOKING_DATE=CURDATE()) AS bookings_today
        FROM outlets o WHERE o.IS_ACTIVE=1 ORDER BY o.OUTLET_NAME");
    jsonOut(['success' => true, 'outlets' => $stmt->fetchAll()]);
}

elseif ($method === 'POST') {
    requireLogin('owner');
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $id = (int)($in['outlet_id'] ?? 0);
    $fields = [
        'OUTLET_CODE'   => strtoupper(trim($in['outlet_code'] ?? '')),
        'OUTLET_NAME'   => $in['outlet_name'] ?? '',
        'LOCATION'      => $in['location'] ?? null,
        'ADDRESS'       => $in['address'] ?? null,
        'CITY'          => $in['city'] ?? null,
        'STATE'         => $in['state'] ?? null,
        'PINCODE'       => $in['pincode'] ?? null,
        'GST_NUMBER'    => $in['gst_number'] ?? null,
        'CONTACT_PHONE' => $in['contact_phone'] ?? null,
        'CONTACT_EMAIL' => $in['contact_email'] ?? null,
        'WHATSAPP'      => $in['whatsapp'] ?? null,
        'IS_ACTIVE'     => (int)($in['is_active'] ?? 1),
    ];
    if ($id) {
        $sets = implode(', ', array_map(fn($k) => "$k=?", array_keys($fields)));
        $pdo->prepare("UPDATE outlets SET $sets WHERE OUTLET_ID=?")->execute([...array_values($fields), $id]);
    } else {
        $cols = implode(', ', array_keys($fields));
        $ph   = implode(', ', array_fill(0, count($fields), '?'));
        $pdo->prepare("INSERT INTO outlets ($cols) VALUES ($ph)")->execute(array_values($fields));
        $id = $pdo->lastInsertId();
    }
    jsonOut(['success' => true, 'outlet_id' => $id]);
}

else { jsonOut(['success' => false, 'error' => 'Method not allowed'], 405); }
