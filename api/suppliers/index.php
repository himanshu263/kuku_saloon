<?php
// /api/suppliers/index.php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';

$session = requireLogin();
$pdo     = getDB();
$method  = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $id     = (int)($_GET['id'] ?? 0);
    $search = '%' . trim($_GET['q'] ?? '') . '%';

    $outletFilter = (!isAdminOrAbove($session) && $session['outlet_id'])
        ? " AND (s.OUTLET_ID = " . (int)$session['outlet_id'] . " OR s.OUTLET_ID IS NULL) " : '';

    if ($id) {
        $s = $pdo->prepare("SELECT s.*, o.OUTLET_NAME FROM suppliers s LEFT JOIN outlets o ON s.OUTLET_ID=o.OUTLET_ID WHERE s.SUPPLIER_ID=?");
        $s->execute([$id]);
        $supplier = $s->fetch();
        if (!$supplier) jsonOut(['success' => false, 'error' => 'Not found'], 404);

        $recent = $pdo->prepare("SELECT PURCHASE_ID, PURCHASE_NUMBER, PURCHASE_DATE, GRAND_TOTAL, PAYMENT_STATUS FROM purchases WHERE SUPPLIER_ID=? ORDER BY PURCHASE_DATE DESC LIMIT 10");
        $recent->execute([$id]);
        $supplier['recent_purchases'] = $recent->fetchAll();

        jsonOut(['success' => true, 'supplier' => $supplier]);
    }

    $stmt = $pdo->prepare("
        SELECT s.*,
            (SELECT COUNT(*) FROM purchases p WHERE p.SUPPLIER_ID = s.SUPPLIER_ID) AS purchase_count,
            (SELECT COALESCE(SUM(BALANCE_DUE),0) FROM purchases p WHERE p.SUPPLIER_ID = s.SUPPLIER_ID) AS balance_due
        FROM suppliers s
        WHERE s.IS_ACTIVE=1 AND (s.SUPPLIER_NAME LIKE ? OR s.PHONE LIKE ? OR s.SUPPLIER_CODE LIKE ?) $outletFilter
        ORDER BY s.SUPPLIER_NAME
    ");
    $stmt->execute([$search, $search, $search]);
    jsonOut(['success' => true, 'suppliers' => $stmt->fetchAll()]);
}

elseif ($method === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $supplierId = (int)($in['supplier_id'] ?? 0);
    $name = trim($in['supplier_name'] ?? '');
    if (!$name) jsonOut(['success' => false, 'error' => 'Supplier name is required'], 400);

    try {
        if ($supplierId) {
            $pdo->prepare("UPDATE suppliers SET SUPPLIER_NAME=?, CONTACT_PERSON=?, PHONE=?, EMAIL=?, ADDRESS=?, GST_NUMBER=? WHERE SUPPLIER_ID=?")
                ->execute([$name, $in['contact_person'] ?? null, $in['phone'] ?? null, $in['email'] ?? null, $in['address'] ?? null, $in['gst_number'] ?? null, $supplierId]);
            auditLog($pdo, $session, 'supplier_update', 'suppliers', $supplierId);
            jsonOut(['success' => true, 'supplier_id' => $supplierId, 'message' => 'Supplier updated']);
        } else {
            $last = (int)$pdo->query("SELECT MAX(CAST(SUBSTRING(SUPPLIER_CODE,2) AS UNSIGNED)) FROM suppliers WHERE SUPPLIER_CODE LIKE 'S%'")->fetchColumn();
            $code = 'S' . str_pad($last + 1, 4, '0', STR_PAD_LEFT);

            $pdo->prepare("INSERT INTO suppliers (SUPPLIER_CODE, SUPPLIER_NAME, CONTACT_PERSON, PHONE, EMAIL, ADDRESS, GST_NUMBER, OUTLET_ID) VALUES (?,?,?,?,?,?,?,?)")
                ->execute([$code, $name, $in['contact_person'] ?? null, $in['phone'] ?? null, $in['email'] ?? null, $in['address'] ?? null, $in['gst_number'] ?? null, $session['outlet_id'] ?? null]);
            $newId = $pdo->lastInsertId();
            auditLog($pdo, $session, 'supplier_create', 'suppliers', $newId);
            jsonOut(['success' => true, 'supplier_id' => $newId, 'supplier_code' => $code, 'message' => 'Supplier added']);
        }
    } catch (Throwable $e) {
        jsonOut(['success' => false, 'error' => $e->getMessage()], 500);
    }
}

elseif ($method === 'DELETE') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $id = (int)($in['supplier_id'] ?? 0);
    if (!$id) jsonOut(['success' => false, 'error' => 'supplier_id required'], 400);
    $pdo->prepare("UPDATE suppliers SET IS_ACTIVE=0 WHERE SUPPLIER_ID=?")->execute([$id]);
    jsonOut(['success' => true, 'message' => 'Supplier deactivated']);
}

else { jsonOut(['success' => false, 'error' => 'Method not allowed'], 405); }
