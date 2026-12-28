<?php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';
$pdo = getDB();
$session = requireLogin();

$in = json_decode(file_get_contents('php://input'), true) ?? [];
$id = (int)($in['item_id'] ?? 0);
$qty = (float)($in['qty'] ?? 0);
$ref = $in['reference'] ?? 'Salon Use';

if (!$id || $qty <= 0) jsonOut(['success' => false, 'error' => 'Invalid data']);

try {
    $pdo->beginTransaction();

    // 1. Check stock
    $stmt = $pdo->prepare("SELECT QUANTITY, ITEM_NAME FROM inventory_items WHERE ITEM_ID = ? FOR UPDATE");
    $stmt->execute([$id]);
    $item = $stmt->fetch();
    
    if (!$item) throw new Exception("Item not found");
    if ($item['QUANTITY'] < $qty) throw new Exception("Insufficient stock. Available: " . (float)$item['QUANTITY']);

    // 2. Deduct stock
    $pdo->prepare("UPDATE inventory_items SET QUANTITY = QUANTITY - ? WHERE ITEM_ID = ?")->execute([$qty, $id]);

    // 3. Record transaction
    $pdo->prepare("INSERT INTO stock_transactions (PRODUCT_ID, TRANS_TYPE, QTY, REFERENCE, CREATED_BY) VALUES (?, 'issue', ?, ?, ?)")
        ->execute([$id, $qty, $ref, $session['user_id']]);

    $pdo->commit();
    jsonOut(['success' => true]);
} catch (Exception $e) {
    $pdo->rollBack();
    jsonOut(['success' => false, 'error' => $e->getMessage()]);
}
