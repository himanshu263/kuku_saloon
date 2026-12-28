<?php
// /api/leave_requests/index.php — GET list | POST submit | PATCH approve/reject
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';

$session = requireLogin();
$pdo     = getDB();
$method  = $_SERVER['REQUEST_METHOD'];

// ─── GET — list leave requests ────────────────────────────────────
if ($method === 'GET') {
    $empCode = $_GET['emp_code'] ?? '';
    $status  = $_GET['status']   ?? '';
    $from    = $_GET['from']     ?? '';
    $to      = $_GET['to']       ?? '';
    $id      = (int)($_GET['leave_id'] ?? 0);

    $where  = ['1=1'];
    $params = [];

    if ($id)      { $where[] = 'lr.LEAVE_ID = ?';           $params[] = $id; }
    if ($empCode) { $where[] = 'lr.EMP_CODE = ?';           $params[] = $empCode; }
    if ($status)  { $where[] = 'lr.STATUS = ?';             $params[] = $status; }
    if ($from)    { $where[] = 'lr.FROM_DATE >= ?';         $params[] = $from; }
    if ($to)      { $where[] = 'lr.TO_DATE <= ?';           $params[] = $to; }

    // Non-owners only see their own outlet's employees
    if (!isAdminOrAbove($session) && $session['outlet_id']) {
        $where[]  = 'e.OUTLET_ID = ?';
        $params[] = $session['outlet_id'];
    }

    $sql = "SELECT lr.*, e.EMP_NAME, e.ROLE AS EMP_ROLE,
                   approver.FULL_NAME AS APPROVED_BY_NAME
            FROM   leave_requests lr
            JOIN   employees e ON lr.EMP_CODE = e.EMP_CODE
            LEFT JOIN users approver ON lr.APPROVED_BY = approver.USER_ID
            WHERE  " . implode(' AND ', $where) . "
            ORDER BY lr.CREATED_AT DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    jsonOut(['success' => true, 'leave_requests' => $stmt->fetchAll()]);
}

// ─── POST — submit leave request ─────────────────────────────────
elseif ($method === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];

    $empCode   = trim($in['emp_code']    ?? '');
    $leaveType = trim($in['leave_type']  ?? '');
    $fromDate  = trim($in['from_date']   ?? '');
    $toDate    = trim($in['to_date']     ?? '');
    $reason    = trim($in['reason']      ?? '');

    if (!$empCode || !$leaveType || !$fromDate || !$toDate) {
        jsonOut(['success' => false, 'error' => 'emp_code, leave_type, from_date and to_date are required'], 400);
    }

    $validTypes = ['casual', 'sick', 'earned', 'unpaid'];
    if (!in_array($leaveType, $validTypes)) {
        jsonOut(['success' => false, 'error' => 'Invalid leave_type'], 400);
    }

    $from = new DateTime($fromDate);
    $to   = new DateTime($toDate);
    if ($to < $from) jsonOut(['success' => false, 'error' => 'to_date must be on or after from_date'], 400);

    $totalDays = (int)$from->diff($to)->days + 1;

    // Check for overlapping pending/approved leave
    $overlap = $pdo->prepare("
        SELECT COUNT(*) FROM leave_requests
        WHERE EMP_CODE = ? AND STATUS IN ('pending','approved')
        AND FROM_DATE <= ? AND TO_DATE >= ?
    ");
    $overlap->execute([$empCode, $toDate, $fromDate]);
    if ($overlap->fetchColumn() > 0) {
        jsonOut(['success' => false, 'error' => 'Employee already has a leave request covering these dates'], 409);
    }

    $stmt = $pdo->prepare("
        INSERT INTO leave_requests (EMP_CODE, LEAVE_TYPE, FROM_DATE, TO_DATE, TOTAL_DAYS, REASON, STATUS)
        VALUES (?, ?, ?, ?, ?, ?, 'pending')
    ");
    $stmt->execute([$empCode, $leaveType, $fromDate, $toDate, $totalDays, $reason]);
    $id = $pdo->lastInsertId();

    auditLog($pdo, $session, 'leave_submit', 'leave_requests', $id);
    jsonOut(['success' => true, 'leave_id' => $id, 'total_days' => $totalDays, 'message' => 'Leave request submitted']);
}

// ─── PATCH — approve or reject ────────────────────────────────────
elseif ($method === 'PATCH') {
    $in      = json_decode(file_get_contents('php://input'), true) ?? [];
    $id      = (int)($in['leave_id'] ?? 0);
    $action  = $in['action'] ?? ''; // 'approve' or 'reject'

    if (!$id || !in_array($action, ['approve', 'reject'])) {
        jsonOut(['success' => false, 'error' => 'leave_id and action (approve|reject) required'], 400);
    }

    $newStatus = $action === 'approve' ? 'approved' : 'rejected';

    // Fetch the leave request
    $lr = $pdo->prepare("SELECT * FROM leave_requests WHERE LEAVE_ID = ?");
    $lr->execute([$id]);
    $leave = $lr->fetch();
    if (!$leave) jsonOut(['success' => false, 'error' => 'Leave request not found'], 404);
    if ($leave['STATUS'] !== 'pending') jsonOut(['success' => false, 'error' => 'Only pending requests can be actioned'], 409);

    $pdo->prepare("
        UPDATE leave_requests
        SET STATUS = ?, APPROVED_BY = ?, APPROVED_AT = NOW()
        WHERE LEAVE_ID = ?
    ")->execute([$newStatus, $session['user_id'], $id]);

    // If approved, also create leave entries in staff_roster
    if ($newStatus === 'approved') {
        $empStmt = $pdo->prepare("SELECT EMP_ID FROM employees WHERE EMP_CODE = ?");
        $empStmt->execute([$leave['EMP_CODE']]);
        $empId = $empStmt->fetchColumn();

        if ($empId) {
            $insert = $pdo->prepare("
                INSERT IGNORE INTO staff_roster (EMP_ID, OFF_DATE, TYPE)
                VALUES (?, ?, 'leave')
            ");
            $cur = new DateTime($leave['FROM_DATE']);
            $end = new DateTime($leave['TO_DATE']);
            while ($cur <= $end) {
                $insert->execute([$empId, $cur->format('Y-m-d')]);
                $cur->modify('+1 day');
            }
        }
    }

    auditLog($pdo, $session, 'leave_' . $action, 'leave_requests', $id);
    jsonOut(['success' => true, 'message' => 'Leave request ' . $newStatus]);
}

// ─── DELETE — cancel/delete leave request ────────────────────────
elseif ($method === 'DELETE') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $id = (int)($in['leave_id'] ?? $_GET['leave_id'] ?? 0);
    if (!$id) jsonOut(['success' => false, 'error' => 'leave_id required'], 400);

    $lr = $pdo->prepare("SELECT * FROM leave_requests WHERE LEAVE_ID = ?");
    $lr->execute([$id]);
    $leave = $lr->fetch();
    if (!$leave) jsonOut(['success' => false, 'error' => 'Not found'], 404);

    // Remove linked staff_roster leave entries if it was approved
    if ($leave['STATUS'] === 'approved') {
        $empStmt = $pdo->prepare("SELECT EMP_ID FROM employees WHERE EMP_CODE = ?");
        $empStmt->execute([$leave['EMP_CODE']]);
        $empId = $empStmt->fetchColumn();
        if ($empId) {
            $pdo->prepare("
                DELETE FROM staff_roster
                WHERE EMP_ID = ? AND TYPE = 'leave' AND OFF_DATE BETWEEN ? AND ?
            ")->execute([$empId, $leave['FROM_DATE'], $leave['TO_DATE']]);
        }
    }

    $pdo->prepare("DELETE FROM leave_requests WHERE LEAVE_ID = ?")->execute([$id]);
    auditLog($pdo, $session, 'leave_delete', 'leave_requests', $id);
    jsonOut(['success' => true, 'message' => 'Leave request deleted']);
}

else { jsonOut(['success' => false, 'error' => 'Method not allowed'], 405); }
