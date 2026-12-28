<?php
header('Content-Type: application/json');
require_once '../../config/database.php';
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['lifetime'=>0,'path'=>APP_BASE,'secure'=>false,'httponly'=>true,'samesite'=>'Lax']);
    session_start();
}
if (empty($_SESSION['user_id'])) {
    jsonOut(['success' => false, 'error' => 'Unauthorized'], 401);
}
$pdo = getDB();

try {
    $q = trim($_GET['q'] ?? '');
    if (strlen($q) < 2) {
        jsonOut(['success' => true, 'items' => []]);
    }

    $items = [];
    $bizType = $pdo->query("SELECT SETTING_VALUE FROM system_settings WHERE SETTING_KEY='business_type'")->fetchColumn() ?: 'both';
    $rawMods = $pdo->query("SELECT SETTING_VALUE FROM system_settings WHERE SETTING_KEY='enabled_modules'")->fetchColumn();
    $enabledMods = $rawMods ? json_decode($rawMods, true) : 'all';
    $activeOid = (int)($_GET['outlet_id'] ?? ($_SESSION['outlet_id'] ?? 0));

    // Search Services (filtered by active business_type so no spa/salon mismatch)
    $sSql = "SELECT s.SERVICE_ID, s.SERVICE_NAME, s.PRICE, s.GST_RATE, s.HSN_CODE, s.IS_DISCOUNTABLE
             FROM services s
             LEFT JOIN service_categories sc ON s.CAT_ID = sc.CAT_ID
             WHERE (s.SERVICE_NAME LIKE ? OR s.SERVICE_ID = ?) AND s.IS_ACTIVE=1";
    $sParams = ["%$q%", $q];
    if (in_array($bizType, ['salon', 'spa'], true)) {
        $sSql .= " AND sc.CAT_TYPE = ?";
        $sParams[] = $bizType;
    }
    $sSql .= " LIMIT 10";
    $stmt = $pdo->prepare($sSql);
    $stmt->execute($sParams);
    while ($r = $stmt->fetch()) {
        $items[] = [
            'type' => 'service',
            'id'   => $r['SERVICE_ID'],
            'name' => $r['SERVICE_NAME'],
            'price'=> (float)$r['PRICE'],
            'gst'  => (float)$r['GST_RATE'],
            'hsn'  => $r['HSN_CODE'] ?: '999721',
            'is_discountable' => (int)$r['IS_DISCOUNTABLE']
        ];
    }

    // Search Inventory Items (Products) — only when stock module is enabled
    $stockEnabled = ($enabledMods === 'all' || !is_array($enabledMods) || in_array('stock', $enabledMods, true));
    if ($stockEnabled) {
        $pSql = "SELECT ITEM_ID, ITEM_NAME, SELLING_PRICE, GST_RATE, HSN_CODE, BARCODE, ITEM_CODE, IS_RETAIL, IS_DISCOUNTABLE
                 FROM inventory_items
                 WHERE (ITEM_NAME LIKE ? OR ITEM_CODE = ? OR BARCODE = ?) AND IS_ACTIVE=1 AND IS_RETAIL=1";
        $pParams = ["%$q%", $q, $q];
        if ($activeOid > 0) {
            $pSql .= " AND (OUTLET_ID = ? OR OUTLET_ID IS NULL)";
            $pParams[] = $activeOid;
        }
        $pSql .= " LIMIT 10";
        $stmt = $pdo->prepare($pSql);
        $stmt->execute($pParams);
        while ($r = $stmt->fetch()) {
            $items[] = [
                'type' => 'product',
                'id'   => $r['ITEM_ID'],
                'name' => $r['ITEM_NAME'],
                'price'=> (float)$r['SELLING_PRICE'],
                'gst'  => (float)$r['GST_RATE'],
                'hsn'  => $r['HSN_CODE'] ?: '3304',
                'is_retail' => (int)$r['IS_RETAIL'],
                'is_discountable' => (int)$r['IS_DISCOUNTABLE'],
                'is_barcode_match' => ($r['BARCODE'] === $q || $r['ITEM_CODE'] === $q)
            ];
        }
    }

    jsonOut(['success' => true, 'items' => $items, 'query' => $q]);
} catch (Throwable $e) {
    jsonOut(['success' => false, 'error' => $e->getMessage()], 500);
}
