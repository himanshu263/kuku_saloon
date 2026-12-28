<?php
// /api/services/categories.php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';

$session = requireLogin();
$pdo     = getDB();
$method  = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $type = $_GET['type'] ?? '';
    $includeAll = !empty($_GET['include_all']);
    if (!$type && !$includeAll) {
        $bizType = $pdo->query("SELECT SETTING_VALUE FROM system_settings WHERE SETTING_KEY='business_type'")->fetchColumn() ?: 'both';
        if (in_array($bizType, ['salon', 'spa'], true)) {
            $type = $bizType;
        }
    }
    $where = $type ? " WHERE CAT_TYPE = ? " : "";
    $stmt = $pdo->prepare("SELECT * FROM service_categories $where ORDER BY CAT_NAME");
    $type ? $stmt->execute([$type]) : $stmt->execute();
    jsonOut(['success' => true, 'categories' => $stmt->fetchAll()]);
}

elseif ($method === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $id = (int)($in['cat_id'] ?? 0);
    $name = trim($in['cat_name'] ?? '');
    $type = $in['cat_type'] ?? 'spa';

    if (!$name) jsonOut(['success' => false, 'error' => 'Category name required'], 400);

    if ($id) {
        $pdo->prepare("UPDATE service_categories SET CAT_NAME=?, CAT_TYPE=? WHERE CAT_ID=?")->execute([$name, $type, $id]);
    } else {
        $pdo->prepare("INSERT INTO service_categories (CAT_NAME, CAT_TYPE) VALUES (?, ?)")->execute([$name, $type]);
        $id = $pdo->lastInsertId();
    }
    jsonOut(['success' => true, 'cat_id' => $id]);
}
?>
