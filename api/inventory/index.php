<?php
// /api/inventory/index.php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';

$session = requireLogin();
$pdo     = getDB();
$method  = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $search = '%' . trim($_GET['q'] ?? '') . '%';
    $q = trim($_GET['q'] ?? '');
    $stmt = $pdo->prepare("SELECT * FROM inventory_items WHERE (ITEM_NAME LIKE ? OR ITEM_CODE = ? OR BARCODE = ?) AND IS_ACTIVE=1 ORDER BY ITEM_NAME");
    $stmt->execute([$search, $q, $q]);
    jsonOut(['success' => true, 'items' => $stmt->fetchAll()]);
}

elseif ($method === 'POST') {
    try {
        $in = json_decode(file_get_contents('php://input'), true) ?? [];
        $id = (int)($in['item_id'] ?? 0);
        $oid = (int)($in['outlet_id'] ?? $session['outlet_id'] ?? 1);
        $code = strtoupper(trim($in['item_code'] ?? ''));

        // Automate Item Code if empty
        if (!$id && !$code) {
            $lastId = $pdo->query("SELECT MAX(ITEM_ID) FROM inventory_items")->fetchColumn() ?: 0;
            $code = 'ITEM' . str_pad($lastId + 1, 3, '0', STR_PAD_LEFT);
        }

        $fields = [
            'OUTLET_ID'       => $oid,
            'ITEM_CODE'       => $code,
            'BARCODE'         => $in['barcode'] ?? null,
            'ITEM_NAME'       => $in['item_name'] ?? '',
            'BRAND'           => $in['brand'] ?? null,
            'CATEGORY'        => $in['category'] ?? null,
            'OPENING_STOCK'   => (float)($in['opening_stock'] ?? 0),
            'UOM'              => $in['uom'] ?? 'unit',
            'MIN_STOCK_LEVEL' => (float)($in['min_stock'] ?? 0),
            'QUANTITY'        => (float)($in['quantity'] ?? 0),
            'UNIT_COST'       => (float)($in['unit_cost'] ?? 0),
            'MRP'             => (float)($in['mrp'] ?? 0),
            'SELLING_PRICE'   => (float)($in['selling_price'] ?? 0),
            'GST_RATE'        => (float)($in['gst_rate'] ?? 0),
            'HSN_CODE'        => $in['hsn_code'] ?? '',
            'IS_RETAIL'       => (int)($in['is_retail'] ?? 0),
            'IS_DISCOUNTABLE' => isset($in['is_discountable']) ? (int)$in['is_discountable'] : 1
        ];

        if ($id) {
            $sets = implode(', ', array_map(fn($k) => "`$k`=?", array_keys($fields)));
            $pdo->prepare("UPDATE inventory_items SET $sets WHERE ITEM_ID=?")->execute([...array_values($fields), $id]);
        } else {
            $cols = implode(', ', array_map(fn($k) => "`$k`", array_keys($fields)));
            $ph   = implode(', ', array_fill(0, count($fields), '?'));
            $pdo->prepare("INSERT INTO inventory_items ($cols) VALUES ($ph)")->execute(array_values($fields));
            $id = $pdo->lastInsertId();
        }
        jsonOut(['success' => true, 'item_id' => $id]);
    } catch (Throwable $e) {
        jsonOut(['success' => false, 'error' => $e->getMessage()], 500);
    }
}
