<?php
// /api/shifts/index.php — GET list | POST create | PATCH update | DELETE
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';

$session = requireLogin();
$pdo     = getDB();
$method  = $_SERVER['REQUEST_METHOD'];

// ─── GET — list shifts ────────────────────────────────────────────
if ($method === 'GET') {
    $id = (int)($_GET['shift_id'] ?? 0);

    if ($id) {
        $stmt = $pdo->prepare("SELECT * FROM shifts WHERE SHIFT_ID = ?");
        $stmt->execute([$id]);
        $shift = $stmt->fetch();
        if (!$shift) jsonOut(['success' => false, 'error' => 'Shift not found'], 404);
        jsonOut(['success' => true, 'shift' => $shift]);
    }

    $active = isset($_GET['active']) ? (int)$_GET['active'] : null;
    $sql    = "SELECT * FROM shifts";
    $params = [];
    if ($active !== null) { $sql .= " WHERE IS_ACTIVE = ?"; $params[] = $active; }
    $sql .= " ORDER BY START_TIME ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    jsonOut(['success' => true, 'shifts' => $stmt->fetchAll()]);
}

// ─── POST — create shift ─────────────────────────────────────────
elseif ($method === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];

    $name  = trim($in['shift_name'] ?? '');
    $start = trim($in['start_time'] ?? '');
    $end   = trim($in['end_time']   ?? '');

    if (!$name || !$start || !$end) jsonOut(['success' => false, 'error' => 'shift_name, start_time and end_time are required'], 400);

    // Validate HH:MM format
    if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $start) || !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $end)) {
        jsonOut(['success' => false, 'error' => 'Invalid time format. Use HH:MM'], 400);
    }

    $stmt = $pdo->prepare("INSERT INTO shifts (SHIFT_NAME, START_TIME, END_TIME, IS_ACTIVE) VALUES (?, ?, ?, 1)");
    $stmt->execute([$name, $start, $end]);
    $id = $pdo->lastInsertId();

    auditLog($pdo, $session, 'shift_create', 'shifts', $id);
    jsonOut(['success' => true, 'shift_id' => $id, 'message' => 'Shift created']);
}

// ─── PATCH — update shift ────────────────────────────────────────
elseif ($method === 'PATCH') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $id = (int)($in['shift_id'] ?? 0);
    if (!$id) jsonOut(['success' => false, 'error' => 'shift_id required'], 400);

    $allowed = ['SHIFT_NAME' => 'shift_name', 'START_TIME' => 'start_time', 'END_TIME' => 'end_time', 'IS_ACTIVE' => 'is_active'];
    $sets    = [];
    $params  = [];

    foreach ($allowed as $col => $key) {
        if (array_key_exists($key, $in)) {
            $sets[]   = "$col = ?";
            $params[] = $in[$key];
        }
    }

    if (empty($sets)) jsonOut(['success' => false, 'error' => 'Nothing to update'], 400);

    $params[] = $id;
    $pdo->prepare("UPDATE shifts SET " . implode(', ', $sets) . " WHERE SHIFT_ID = ?")->execute($params);

    auditLog($pdo, $session, 'shift_update', 'shifts', $id);
    jsonOut(['success' => true, 'message' => 'Shift updated']);
}

// ─── DELETE — remove shift ───────────────────────────────────────
elseif ($method === 'DELETE') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $id = (int)($in['shift_id'] ?? $_GET['shift_id'] ?? 0);
    if (!$id) jsonOut(['success' => false, 'error' => 'shift_id required'], 400);

    // Check if any employee is using this shift
    $used = $pdo->prepare("SELECT COUNT(*) FROM employees WHERE SHIFT_ID = ? AND IS_ACTIVE = 1");
    $used->execute([$id]);
    if ($used->fetchColumn() > 0) {
        jsonOut(['success' => false, 'error' => 'Cannot delete — employees are assigned to this shift. Deactivate instead.'], 409);
    }

    $pdo->prepare("DELETE FROM shifts WHERE SHIFT_ID = ?")->execute([$id]);
    auditLog($pdo, $session, 'shift_delete', 'shifts', $id);
    jsonOut(['success' => true, 'message' => 'Shift deleted']);
}

else { jsonOut(['success' => false, 'error' => 'Method not allowed'], 405); }
