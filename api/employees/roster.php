<?php
// /api/employees/roster.php — manage staff off days
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';

$session = requireLogin();
$pdo     = getDB();
$method  = $_SERVER['REQUEST_METHOD'];

// ─── GET — fetch roster ───────────────────────────────────────────
if ($method === 'GET') {
    $empId = (int)($_GET['emp_id'] ?? 0);
    $type  = $_GET['type'] ?? ''; // 'weekly' or 'leave'
    $date  = $_GET['date'] ?? ''; // YYYY-MM-DD

    $where = ["1=1"];
    $params = [];

    if ($empId) { $where[] = "EMP_ID = ?"; $params[] = $empId; }
    if ($type)  { $where[] = "TYPE = ?";   $params[] = $type; }
    
    if ($date) {
        $dayOfWeek = date('w', strtotime($date));
        $where[] = "((TYPE='weekly' AND OFF_DAY=?) OR (TYPE='leave' AND OFF_DATE=?))";
        $params[] = $dayOfWeek;
        $params[] = $date;
    }

    $sql = "SELECT * FROM staff_roster WHERE " . implode(' AND ', $where) . " ORDER BY OFF_DAY ASC, OFF_DATE ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $roster = $stmt->fetchAll();

    jsonOut(['success' => true, 'roster' => $roster]);
}

// ─── POST — save/toggle roster entry ─────────────────────────────
elseif ($method === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    
    $empId   = (int)($in['emp_id'] ?? 0);
    $type    = $in['type']   ?? 'weekly'; // 'weekly' or 'leave'
    $offDay  = isset($in['off_day']) ? (int)$in['off_day'] : null; // 0-6
    $offDate = $in['off_date'] ?? null; // YYYY-MM-DD
    $action  = $in['action']   ?? 'toggle'; // 'add', 'remove', 'toggle'

    if (!$empId) jsonOut(['success' => false, 'error' => 'Missing Employee ID'], 400);

    if ($type === 'weekly' && !is_numeric($offDay)) jsonOut(['success' => false, 'error' => 'Missing Off Day for weekly type'], 400);
    if ($type === 'leave' && !$offDate) jsonOut(['success' => false, 'error' => 'Missing Off Date for leave type'], 400);

    try {
        if ($action === 'toggle') {
            // Check if exists
            $checkSql = ($type === 'weekly') 
                ? "SELECT ROSTER_ID FROM staff_roster WHERE EMP_ID=? AND OFF_DAY=? AND TYPE='weekly'"
                : "SELECT ROSTER_ID FROM staff_roster WHERE EMP_ID=? AND OFF_DATE=? AND TYPE='leave'";
            $checkParams = ($type === 'weekly') ? [$empId, $offDay] : [$empId, $offDate];
            
            $stmt = $pdo->prepare($checkSql);
            $stmt->execute($checkParams);
            $existing = $stmt->fetchColumn();

            if ($existing) {
                $pdo->prepare("DELETE FROM staff_roster WHERE ROSTER_ID=?")->execute([$existing]);
                jsonOut(['success' => true, 'action' => 'removed']);
            } else {
                $insertSql = ($type === 'weekly')
                    ? "INSERT INTO staff_roster (EMP_ID, OFF_DAY, TYPE) VALUES (?, ?, 'weekly')"
                    : "INSERT INTO staff_roster (EMP_ID, OFF_DATE, TYPE) VALUES (?, ?, 'leave')";
                $pdo->prepare($insertSql)->execute($checkParams);
                jsonOut(['success' => true, 'action' => 'added']);
            }
        }

        // 'set' — for staff linked to multiple branches: pin a specific day
        // to one outlet, mark it off, or clear back to the default (works
        // wherever they're normally linked, unrestricted). One row per
        // employee+day either way, since a day can only be in one state.
        elseif ($action === 'set') {
            if ($type !== 'weekly') jsonOut(['success' => false, 'error' => 'Only weekly type supports set'], 400);
            $mode = $in['mode'] ?? 'default';

            $pdo->prepare("DELETE FROM staff_roster WHERE EMP_ID=? AND OFF_DAY=? AND TYPE='weekly'")
                ->execute([$empId, $offDay]);

            if ($mode === 'off') {
                $pdo->prepare("INSERT INTO staff_roster (EMP_ID, OFF_DAY, TYPE, OUTLET_ID) VALUES (?, ?, 'weekly', NULL)")
                    ->execute([$empId, $offDay]);
            } elseif ($mode === 'outlet') {
                $setOutletId = (int)($in['outlet_id'] ?? 0);
                if (!$setOutletId) jsonOut(['success' => false, 'error' => 'outlet_id required for outlet mode'], 400);
                $pdo->prepare("INSERT INTO staff_roster (EMP_ID, OFF_DAY, TYPE, OUTLET_ID) VALUES (?, ?, 'weekly', ?)")
                    ->execute([$empId, $offDay, $setOutletId]);
            }
            // mode === 'default' — row already cleared above, nothing more to do

            jsonOut(['success' => true, 'mode' => $mode]);
        }

        auditLog($pdo, $session, 'roster_update', 'staff_roster', $empId);
    } catch (Throwable $e) {
        jsonOut(['success' => false, 'error' => $e->getMessage()], 500);
    }
}

else { jsonOut(['success' => false, 'error' => 'Method not allowed'], 405); }
