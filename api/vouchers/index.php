<?php
// /api/vouchers/index.php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';

$session = requireLogin();
$pdo     = getDB();
$method  = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $pdo->query("SELECT * FROM schemes ORDER BY IS_ACTIVE DESC, SCHEME_NAME ASC");
    jsonOut(['success' => true, 'vouchers' => $stmt->fetchAll()]);
}

elseif ($method === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $id = (int)($in['scheme_id'] ?? 0);
    
    if ($id) {
        $pdo->prepare("UPDATE schemes SET SCHEME_NAME=?, SCHEME_TYPE=?, DISCOUNT_VALUE=?, DISCOUNT_PCT=?, MIN_PURCHASE=?, VALID_FROM=?, VALID_TO=?, APPLICABLE_ON=?, IS_ACTIVE=? WHERE SCHEME_ID=?")
            ->execute([$in['scheme_name'], $in['scheme_type'], $in['discount_value'], $in['discount_pct'], $in['min_purchase'], $in['valid_from'], $in['valid_to'], $in['applicable_on'], $in['is_active'], $id]);
        jsonOut(['success' => true, 'message' => 'Voucher updated']);
    } else {
        $pdo->prepare("INSERT INTO schemes (SCHEME_NAME, SCHEME_TYPE, DISCOUNT_VALUE, DISCOUNT_PCT, MIN_PURCHASE, VALID_FROM, VALID_TO, APPLICABLE_ON, IS_ACTIVE) VALUES (?,?,?,?,?,?,?,?,1)")
            ->execute([$in['scheme_name'], $in['scheme_type'], $in['discount_value'], $in['discount_pct'], $in['min_purchase'], $in['valid_from'], $in['valid_to'], $in['applicable_on']]);
        jsonOut(['success' => true, 'message' => 'Voucher created', 'scheme_id' => $pdo->lastInsertId()]);
    }
}

elseif ($method === 'DELETE') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $pdo->prepare("UPDATE schemes SET IS_ACTIVE=0 WHERE SCHEME_ID=?")->execute([(int)$in['scheme_id']]);
    jsonOut(['success' => true, 'message' => 'Voucher deactivated']);
}
?>
