<?php
// GET /api/tickets/lookup_customer.php?mobile=
// Public, unauthenticated — used by the customer-facing ticket form to check
// whether a mobile number is already a known customer. Exact match only (no
// LIKE/partial search) so this can never be used to browse the customer list.
header('Content-Type: application/json');
require_once '../../config/database.php';
$pdo = getDB();

$mobile = preg_replace('/[^0-9]/', '', $_GET['mobile'] ?? '');
if (strlen($mobile) < 10) {
    jsonOut(['success' => false, 'error' => 'Enter a valid mobile number'], 400);
}
$mobile = substr($mobile, -10);

try {
    $stmt = $pdo->prepare("SELECT CUSTOMER_ID, FULL_NAME, OUTLET_ID FROM customers WHERE MOBILE LIKE ? LIMIT 1");
    $stmt->execute(['%' . $mobile]);
    $cust = $stmt->fetch();

    if ($cust) {
        jsonOut(['success' => true, 'found' => true, 'customer_id' => $cust['CUSTOMER_ID'], 'full_name' => $cust['FULL_NAME'], 'outlet_id' => $cust['OUTLET_ID']]);
    }
    jsonOut(['success' => true, 'found' => false]);
} catch (Exception $e) {
    jsonOut(['success' => false, 'error' => 'Server error'], 500);
}
