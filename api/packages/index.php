<?php
// /api/packages/index.php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';

$session = requireLogin();
$pdo     = getDB();
$method  = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $id = (int)($_GET['id'] ?? 0);
    $type = $_GET['type'] ?? '';

    if ($id) {
        $stmt = $pdo->prepare("SELECT p.* FROM packages p WHERE p.id = ?");
        $stmt->execute([$id]);
        $pkg = $stmt->fetch();
        if ($pkg) {
            $stmtItems = $pdo->prepare("SELECT pi.*, s.SERVICE_NAME as item_name 
                                        FROM package_items pi 
                                        LEFT JOIN services s ON pi.item_id = s.SERVICE_ID 
                                        WHERE pi.package_id = ?");
            $stmtItems->execute([$id]);
            $pkg['items'] = $stmtItems->fetchAll();
        }
        jsonOut(['success' => true, 'package' => $pkg]);
    }

    $where = $type ? " WHERE type = ? " : "";
    $params = $type ? [$type] : [];
    
    $stmt = $pdo->prepare("SELECT * FROM packages $where ORDER BY created_at DESC");
    $stmt->execute($params);
    jsonOut(['success' => true, 'packages' => $stmt->fetchAll()]);
}

elseif ($method === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $pdo->beginTransaction();
    try {
        $id = (int)($in['id'] ?? 0);
        $fields = [
            'name'             => $in['name'] ?? '',
            'type'             => $in['type'] ?? 'service',
            'price'            => (float)($in['price'] ?? 0),
            'wallet_value'     => (float)($in['wallet_value'] ?? 0),
            'validity_days'    => (int)($in['validity_days'] ?? 365),
            'discount_percent' => (float)($in['discount_percent'] ?? 0),
            'start_date'       => $in['start_date'] ?? null,
            'end_date'         => $in['end_date'] ?? null,
            'is_active'        => (int)($in['is_active'] ?? 1)
        ];

        if ($id) {
            $sets = implode(', ', array_map(fn($k) => "$k=?", array_keys($fields)));
            $pdo->prepare("UPDATE packages SET $sets WHERE id=?")
                ->execute([...array_values($fields), $id]);
        } else {
            $cols = implode(', ', array_keys($fields));
            $placeholders = implode(', ', array_fill(0, count($fields), '?'));
            $pdo->prepare("INSERT INTO packages ($cols) VALUES ($placeholders)")
                ->execute(array_values($fields));
            $id = $pdo->lastInsertId();
        }

        // Handle items (services/products)
        if (isset($in['items']) && is_array($in['items'])) {
            $pdo->prepare("DELETE FROM package_items WHERE package_id=?")->execute([$id]);
            foreach ($in['items'] as $item) {
                if (empty($item['item_id'])) continue;
                $pdo->prepare("INSERT INTO package_items (package_id, item_type, item_id, quantity) VALUES (?,?,?,?)")
                    ->execute([$id, $item['item_type'] ?? 'service', $item['item_id'], (int)($item['quantity'] ?? 1)]);
            }
        }

        $pdo->commit();
        auditLog($pdo, $session, $id ? 'package_update' : 'package_create', 'packages', $id);
        jsonOut(['success' => true, 'id' => $id, 'message' => 'Package saved successfully']);
    } catch (Throwable $e) {
        $pdo->rollBack();
        jsonOut(['success' => false, 'error' => $e->getMessage()], 500);
    }
}

elseif ($method === 'DELETE') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $id = (int)($in['id'] ?? 0);
    if (!$id) jsonOut(['success' => false, 'error' => 'id required'], 400);
    $pdo->prepare("UPDATE packages SET is_active=0 WHERE id=?")->execute([$id]);
    jsonOut(['success' => true, 'message' => 'Package deactivated']);
}

else { jsonOut(['success' => false, 'error' => 'Method not allowed'], 405); }
