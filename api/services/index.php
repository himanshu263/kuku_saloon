<?php
// /api/services/index.php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';

$session = requireLogin();
$pdo     = getDB();
$method  = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $search = '%' . trim($_GET['q'] ?? '') . '%';
    $gender = $_GET['gender'] ?? '';
    $type   = $_GET['type'] ?? '';
    $includeAll = !empty($_GET['include_all']);
    if (!$type && !$includeAll) {
        $bizType = $pdo->query("SELECT SETTING_VALUE FROM system_settings WHERE SETTING_KEY='business_type'")->fetchColumn() ?: 'both';
        if (in_array($bizType, ['salon', 'spa'], true)) {
            $type = $bizType;
        }
    }
    $gFilter = $gender ? " AND s.GENDER_FOR IN ('both', ?) " : '';
    $tFilter = $type ? " AND sc.CAT_TYPE = ? " : '';

    $stmt = $pdo->prepare("
        SELECT s.*, sc.CAT_NAME, sc.CAT_TYPE
        FROM services s
        LEFT JOIN service_categories sc ON s.CAT_ID=sc.CAT_ID
        WHERE s.IS_ACTIVE=1 AND (s.SERVICE_NAME LIKE ? OR s.SERVICE_CODE LIKE ?) $gFilter $tFilter
        ORDER BY sc.CAT_NAME, s.SERVICE_NAME
    ");
    $p = [$search, $search];
    if ($gender) $p[] = $gender;
    if ($type)   $p[] = $type;
    $stmt->execute($p);
    jsonOut(['success' => true, 'services' => $stmt->fetchAll()]);
}

elseif ($method === 'POST') {
    $in  = json_decode(file_get_contents('php://input'), true) ?? [];
    $id  = (int)($in['service_id'] ?? 0);
    $fields = [
        'CAT_ID'        => (int)($in['cat_id'] ?? 0) ?: null,
        'SERVICE_CODE'  => strtoupper(trim($in['service_code'] ?? '')),
        'SERVICE_NAME'  => $in['service_name'] ?? '',
        'DESCRIPTION'   => $in['description'] ?? null,
        'DURATION_MINS' => (int)($in['duration_mins'] ?? 60),
        'PRICE'         => (float)($in['price'] ?? 0),
        'GST_RATE'      => (float)($in['gst_rate'] ?? 5),
        'HSN_CODE'      => $in['hsn_code'] ?? '999721',
        'GENDER_FOR'    => $in['gender_for'] ?? 'both',
        'IS_DISCOUNTABLE' => isset($in['is_discountable']) ? (int)$in['is_discountable'] : 1,
        'IS_ACTIVE'     => (int)($in['is_active'] ?? 1),
    ];
    if ($id) {
        $sets = implode(', ', array_map(fn($k) => "$k=?", array_keys($fields)));
        $pdo->prepare("UPDATE services SET $sets WHERE SERVICE_ID=?")->execute([...array_values($fields), $id]);
    } else {
        $cols = implode(', ', array_keys($fields));
        $ph   = implode(', ', array_fill(0, count($fields), '?'));
        $pdo->prepare("INSERT INTO services ($cols) VALUES ($ph)")->execute(array_values($fields));
        $id = $pdo->lastInsertId();
    }
    jsonOut(['success' => true, 'service_id' => $id]);
}

elseif ($method === 'DELETE') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $id = (int)($in['service_id'] ?? 0);
    $pdo->prepare("UPDATE services SET IS_ACTIVE=0 WHERE SERVICE_ID=?")->execute([$id]);
    jsonOut(['success' => true]);
}

else { jsonOut(['success' => false, 'error' => 'Method not allowed'], 405); }
