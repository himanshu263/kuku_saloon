<?php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';
$pdo = getDB();
$session = requireLogin();

$itemId = (int)($_GET['item_id'] ?? 0);
if (!$itemId) jsonOut(['success' => false, 'error' => 'Item ID required']);

try {
    // Get item details
    $stmt = $pdo->prepare("SELECT * FROM inventory_items WHERE ITEM_ID = ?");
    $stmt->execute([$itemId]);
    $item = $stmt->fetch();
    if (!$item) jsonOut(['success' => false, 'error' => 'Item not found']);

    // Get transactions
    $stmt = $pdo->prepare("SELECT * FROM stock_transactions WHERE PRODUCT_ID = ? ORDER BY CREATED_AT ASC");
    $stmt->execute([$itemId]);
    $transactions = $stmt->fetchAll();

    $ledger = [];
    $runningBal = (float)$item['OPENING_STOCK'];

    foreach ($transactions as $tx) {
        $qty = (float)$tx['QTY'];
        $isIn = in_array($tx['TRANS_TYPE'], ['purchase', 'return']);
        $qtyIn = $isIn ? $qty : 0;
        $qtyOut = !$isIn ? $qty : 0;

        $runningBal += $qtyIn;
        $runningBal -= $qtyOut;

        $ledger[] = array_merge($tx, [
            'qty_in' => $qtyIn,
            'qty_out' => $qtyOut,
            'balance_after' => $runningBal
        ]);
    }

    // Reverse for display (latest first)
    $ledger = array_reverse($ledger);

    jsonOut(['success' => true, 'item' => $item, 'ledger' => $ledger]);
} catch (Exception $e) {
    jsonOut(['success' => false, 'error' => $e->getMessage()]);
}
