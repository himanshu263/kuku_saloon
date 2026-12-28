<?php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';
$pdo = getDB();
$session = requireLogin();

$outletId = (int)($session['outlet_id'] ?? 0);
$outletWhere = $outletId ? " AND i.OUTLET_ID = $outletId " : "";

try {
    $sql = "SELECT 
                i.ITEM_ID,
                i.ITEM_CODE,
                i.BARCODE,
                i.ITEM_NAME,
                i.CATEGORY,
                i.OPENING_STOCK,
                i.MIN_STOCK_LEVEL,
                COALESCE((SELECT SUM(QTY) FROM stock_transactions WHERE PRODUCT_ID = i.ITEM_ID AND TRANS_TYPE = 'purchase'), 0) as total_purchase,
                COALESCE((SELECT SUM(QTY) FROM stock_transactions WHERE PRODUCT_ID = i.ITEM_ID AND TRANS_TYPE IN ('consumption', 'issue', 'adjustment') AND QTY > 0), 0) as total_issue,
                i.QUANTITY as current_stock
            FROM inventory_items i
            WHERE i.IS_ACTIVE = 1 $outletWhere
            ORDER BY i.ITEM_NAME ASC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $items = $stmt->fetchAll();

    jsonOut(['success' => true, 'items' => $items]);
} catch (Exception $e) {
    jsonOut(['success' => false, 'error' => $e->getMessage()]);
}
