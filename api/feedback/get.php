<?php
// GET /api/feedback/get.php?t=TOKEN  OR  ?q=MOBILE_OR_INVOICE  (public, no login)
header('Content-Type: application/json');
require_once '../../config/database.php';
$pdo = getDB();

$token = trim($_GET['t'] ?? '');
$q     = trim($_GET['q'] ?? '');

if (!$token && $q !== '') {
    // Lookup latest feedback token by exact invoice number or 10-digit mobile
    $digits = preg_replace('/[^0-9]/', '', $q);
    $found = null;
    if (strlen($digits) >= 10) {
        $mob = substr($digits, -10);
        $lk = $pdo->prepare("
            SELECT f.TOKEN FROM feedback f
            JOIN customers c ON f.CUSTOMER_ID = c.CUSTOMER_ID
            WHERE c.MOBILE = ? AND f.INVOICE_ID IS NOT NULL
            ORDER BY (f.SUBMITTED_AT IS NULL) DESC, f.FEEDBACK_ID DESC LIMIT 1
        ");
        $lk->execute([$mob]);
        $found = $lk->fetchColumn();
    }
    if (!$found) {
        $lk2 = $pdo->prepare("
            SELECT f.TOKEN FROM feedback f
            JOIN invoices i ON f.INVOICE_ID = i.INVOICE_ID
            WHERE UPPER(i.INVOICE_NUMBER) = UPPER(?)
            ORDER BY f.FEEDBACK_ID DESC LIMIT 1
        ");
        $lk2->execute([$q]);
        $found = $lk2->fetchColumn();
    }
    if (!$found) {
        jsonOut(['success' => false, 'error' => 'No bill found for that Mobile or Invoice #. You can still use General Feedback!'], 404);
    }
    $token = (string)$found;
}

if (!$token) jsonOut(['success' => false, 'error' => 'Missing token'], 400);

$stmt = $pdo->prepare("
    SELECT f.FEEDBACK_ID, f.SERVICE_NAME, f.RATING, f.COMMENTS, f.SUBMITTED_AT,
           e.EMP_NAME AS therapist_name, o.OUTLET_NAME, i.INVOICE_NUMBER
    FROM feedback f
    LEFT JOIN employees e ON f.THERAPIST_ID = e.EMP_ID
    LEFT JOIN outlets   o ON f.OUTLET_ID    = o.OUTLET_ID
    JOIN invoices i ON f.INVOICE_ID = i.INVOICE_ID
    WHERE f.TOKEN = ?
    ORDER BY f.FEEDBACK_ID ASC
");
$stmt->execute([$token]);
$rows = $stmt->fetchAll();

if (!$rows) jsonOut(['success' => false, 'error' => 'Feedback link not found'], 404);

jsonOut([
    'success'   => true,
    'token'     => $token,
    'outlet'    => $rows[0]['OUTLET_NAME'],
    'invoice'   => $rows[0]['INVOICE_NUMBER'],
    'submitted' => !empty($rows[0]['SUBMITTED_AT']),
    'items'     => array_map(fn($r) => [
        'feedback_id'     => $r['FEEDBACK_ID'],
        'service_name'    => $r['SERVICE_NAME'],
        'therapist_name'  => $r['therapist_name'] ?: 'Staff',
        'rating'          => $r['RATING'],
        'comments'        => $r['COMMENTS'],
    ], $rows)
]);
