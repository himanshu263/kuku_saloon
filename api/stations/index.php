<?php
// /api/stations/index.php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';

$session = requireLogin();
$pdo     = getDB();
$method  = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $outletId = (int)($_GET['outlet_id'] ?? $session['outlet_id'] ?? 0);
    if (!$outletId && !isAdminOrAbove($session)) {
        jsonOut(['success' => false, 'error' => 'Outlet ID required'], 400);
    }
    if (!$outletId) jsonOut(['success' => true, 'stations' => []]);

    $stmt = $pdo->prepare("SELECT * FROM salon_stations WHERE OUTLET_ID=? AND IS_ACTIVE=1 ORDER BY DISPLAY_ORDER, STATION_CODE");
    $stmt->execute([$outletId]);
    jsonOut(['success' => true, 'stations' => $stmt->fetchAll()]);
}

elseif ($method === 'POST') {
    try {
        $in = json_decode(file_get_contents('php://input'), true) ?? [];
        $id = (int)($in['station_id'] ?? 0);
        $oid = (int)($in['outlet_id'] ?? $session['outlet_id'] ?? 0);

        if (!$oid) jsonOut(['success' => false, 'error' => 'Please select an outlet from the sidebar first'], 400);

        $fields = [
            'OUTLET_ID'    => $oid,
            'STATION_CODE' => strtoupper(trim($in['station_code'] ?? '')),
            'STATION_NAME' => $in['station_name'] ?? '',
            'STATION_TYPE' => $in['station_type'] ?? 'hair',
            'LIVE_STATUS'  => $in['live_status'] ?? 'free',
            'DISPLAY_ORDER'=> (int)($in['display_order'] ?? 0),
            'IS_ACTIVE'    => (int)($in['is_active'] ?? 1),
        ];

        if ($id) {
            $sets = implode(', ', array_map(fn($k) => "$k=?", array_keys($fields)));
            $pdo->prepare("UPDATE salon_stations SET $sets WHERE STATION_ID=?")->execute([...array_values($fields), $id]);
        } else {
            $cols = implode(', ', array_keys($fields));
            $ph   = implode(', ', array_fill(0, count($fields), '?'));
            $pdo->prepare("INSERT INTO salon_stations ($cols) VALUES ($ph)")->execute(array_values($fields));
            $id = $pdo->lastInsertId();
        }
        jsonOut(['success' => true, 'station_id' => $id]);
    } catch (Throwable $e) {
        jsonOut(['success' => false, 'error' => $e->getMessage()], 500);
    }
}

elseif ($method === 'DELETE') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $id = (int)($in['station_id'] ?? 0);
    $pdo->prepare("UPDATE salon_stations SET IS_ACTIVE=0 WHERE STATION_ID=?")->execute([$id]);
    jsonOut(['success' => true]);
}
?>
