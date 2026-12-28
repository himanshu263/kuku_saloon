<?php
// /api/inventory/consumption.php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';

$session = requireLogin();
$pdo     = getDB();
$method  = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $serviceId = (int)($_GET['service_id'] ?? 0);
    if (!$serviceId) jsonOut(['success' => false, 'error' => 'Service ID required'], 400);

    $stmt = $pdo->prepare("
        SELECT sc.*, ii.PRODUCT_NAME, ii.UOM 
        FROM service_consumption sc
        JOIN inventory_items ii ON sc.PRODUCT_ID = ii.PRODUCT_ID
        WHERE sc.SERVICE_ID=?
    ");
    $stmt->execute([$serviceId]);
    jsonOut(['success' => true, 'consumption' => $stmt->fetchAll()]);
}

elseif ($method === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $serviceId = (int)($in['service_id'] ?? 0);
    $productId = (int)($in['product_id'] ?? 0);
    $qty       = (float)($in['qty_consumed'] ?? 0);

    if (!$serviceId || !$productId) jsonOut(['success' => false, 'error' => 'IDs required'], 400);

    $pdo->prepare("INSERT INTO service_consumption (SERVICE_ID, PRODUCT_ID, QTY_CONSUMED) 
        VALUES (?,?,?) ON DUPLICATE KEY UPDATE QTY_CONSUMED=?")
        ->execute([$serviceId, $productId, $qty, $qty]);
    
    jsonOut(['success' => true]);
}

elseif ($method === 'DELETE') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $consumeId = (int)($in['consume_id'] ?? 0);
    $pdo->prepare("DELETE FROM service_consumption WHERE CONSUME_ID=?")->execute([$consumeId]);
    jsonOut(['success' => true]);
}
?>
