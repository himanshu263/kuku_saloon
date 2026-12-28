<?php
// GET /api/reports/audit_log.php?from=&to=&action=&user_id=
// Owner-only trail of sensitive edits (bill date/items/paymode changes,
// cancellations, settings, etc.) — who did what, when, and the before/after.
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';
$session = requireLogin('superadmin');
$pdo     = getDB();

$from   = $_GET['from'] ?? date('Y-m-01');
$to     = $_GET['to']   ?? date('Y-m-d');
$action = trim($_GET['action'] ?? '');
$userId = (int)($_GET['user_id'] ?? 0);

$where  = ['al.CREATED_AT BETWEEN ? AND ?'];
$params = [$from . ' 00:00:00', $to . ' 23:59:59'];

if ($action) { $where[] = 'al.ACTION = ?'; $params[] = $action; }
if ($userId) { $where[] = 'al.USER_ID = ?'; $params[] = $userId; }

try {
    $stmt = $pdo->prepare("
        SELECT al.*, u.FULL_NAME AS user_name, u.USERNAME AS username
        FROM audit_log al
        LEFT JOIN users u ON al.USER_ID = u.USER_ID
        WHERE " . implode(' AND ', $where) . "
        ORDER BY al.CREATED_AT DESC
        LIMIT 500
    ");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $actions = $pdo->query("SELECT DISTINCT ACTION FROM audit_log ORDER BY ACTION")->fetchAll(PDO::FETCH_COLUMN);
    $users   = $pdo->query("SELECT USER_ID, FULL_NAME FROM users ORDER BY FULL_NAME")->fetchAll();

    jsonOut(['success' => true, 'data' => $rows, 'actions' => $actions, 'users' => $users]);
} catch (Exception $e) {
    jsonOut(['success' => false, 'error' => $e->getMessage()]);
}
