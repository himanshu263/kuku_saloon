<?php
// /api/purchases/search_items.php
// Retail/consumable item search for the purchase-entry screen. Unlike
// billing's search_items.php, this is NOT restricted to IS_RETAIL=1 — a
// purchase can restock any inventory item, retail or salon-use consumable.
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';
$session = requireLogin();
$pdo     = getDB();

$q = trim($_GET['q'] ?? '');
if (strlen($q) < 2) jsonOut(['success' => true, 'items' => []]);

$outletFilter = (!isAdminOrAbove($session) && $session['outlet_id'])
    ? " AND (OUTLET_ID = " . (int)$session['outlet_id'] . " OR OUTLET_ID IS NULL) " : '';

$stmt = $pdo->prepare("
    SELECT ITEM_ID, ITEM_NAME, ITEM_CODE, BARCODE, BRAND, CATEGORY, UOM,
           QUANTITY, UNIT_COST, SELLING_PRICE, GST_RATE, HSN_CODE, IS_RETAIL
    FROM inventory_items
    WHERE (ITEM_NAME LIKE ? OR ITEM_CODE = ? OR BARCODE = ?) AND IS_ACTIVE=1 $outletFilter
    LIMIT 15
");
$stmt->execute(["%$q%", $q, $q]);

$items = [];
while ($r = $stmt->fetch()) {
    $items[] = [
        'id'          => $r['ITEM_ID'],
        'name'        => $r['ITEM_NAME'],
        'code'        => $r['ITEM_CODE'],
        'brand'       => $r['BRAND'],
        'category'    => $r['CATEGORY'],
        'uom'         => $r['UOM'],
        'stock'       => (float)$r['QUANTITY'],
        'unit_cost'   => (float)$r['UNIT_COST'],
        'selling_price' => (float)$r['SELLING_PRICE'],
        'gst_rate'    => (float)$r['GST_RATE'],
        'hsn'         => $r['HSN_CODE'] ?: '',
        'is_retail'   => (int)$r['IS_RETAIL'],
        'is_barcode_match' => ($r['BARCODE'] === $q || $r['ITEM_CODE'] === $q)
    ];
}

jsonOut(['success' => true, 'items' => $items]);
