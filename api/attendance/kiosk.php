<?php
/**
 * /api/attendance/kiosk.php
 * Dedicated Standalone Attendance Kiosk API (Face Match or EMP_CODE + Password)
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../config/database.php';
addSecurityHeaders();

$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $outletId = (int)($_GET['outlet_id'] ?? 0);
    $outlets = $pdo->query("SELECT OUTLET_ID, OUTLET_NAME, OUTLET_CODE FROM outlets WHERE IS_ACTIVE=1 ORDER BY OUTLET_ID")->fetchAll();

    $sql = "
        SELECT a.EMP_CODE, e.EMP_NAME, e.DESIGNATION, a.IN_TIME, a.OUT_TIME, a.STATUS, a.LAST_ACTION, a.FACE_MATCH_PCT, o.OUTLET_NAME
        FROM attendance a
        JOIN employees e ON a.EMP_CODE = e.EMP_CODE
        LEFT JOIN outlets o ON a.OUTLET_ID = o.OUTLET_ID
        WHERE a.ATTEND_DATE = CURDATE()
    ";
    $params = [];
    if ($outletId > 0) {
        $sql .= " AND a.OUTLET_ID = ?";
        $params[] = $outletId;
    }
    $sql .= " ORDER BY COALESCE(a.OUT_TIME, a.IN_TIME) DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $today = $stmt->fetchAll();

    jsonOut(['success' => true, 'outlets' => $outlets, 'today' => $today]);
}

if ($method === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $rawAction = $in['action'] ?? 'in';
    $isMatchOnly = ($rawAction === 'match_only');
    $action = $rawAction === 'out' ? 'out' : 'in';
    $outletId = (int)($in['outlet_id'] ?? 1);
    $empCode = $isMatchOnly ? '' : strtoupper(trim($in['emp_code'] ?? ''));
    $password = (string)($in['password'] ?? '');
    $matchPct = 0.0;

    // Mode 1: Face Recognition Descriptor
    if (!$empCode && !empty($in['face_descriptor'])) {
        $descriptorIn = is_array($in['face_descriptor']) ? $in['face_descriptor'] : json_decode((string)$in['face_descriptor'], true);
        if (!is_array($descriptorIn) || count($descriptorIn) !== 128) {
            jsonOut(['success' => false, 'error' => 'Invalid face descriptor payload.'], 400);
        }

        $allEmps = $pdo->query("SELECT EMP_CODE, FACE_DESCRIPTOR FROM employees WHERE IS_ACTIVE=1 AND FACE_DESCRIPTOR IS NOT NULL")->fetchAll();
        $bestMatch = null;
        $bestDist = PHP_FLOAT_MAX;
        $threshold = (float)($pdo->query("SELECT SETTING_VALUE FROM system_settings WHERE SETTING_KEY='face_match_threshold'")->fetchColumn() ?: 0.5);

        foreach ($allEmps as $emp) {
            $stored = json_decode($emp['FACE_DESCRIPTOR'], true);
            if (!is_array($stored) || count($stored) !== 128) continue;
            $dist = 0.0;
            for ($i = 0; $i < 128; $i++) {
                $diff = (float)$descriptorIn[$i] - (float)$stored[$i];
                $dist += $diff * $diff;
            }
            $dist = sqrt($dist);
            if ($dist < $bestDist) {
                $bestDist = $dist;
                $bestMatch = $emp['EMP_CODE'];
            }
        }

        if (!$bestMatch || $bestDist > $threshold) {
            jsonOut(['success' => false, 'error' => 'Face not recognized. Please use Employee ID & Password.'], 401);
        }
        $empCode = $bestMatch;
        $matchPct = round(max(0, (1 - $bestDist) * 100), 1);
    } else {
        // Mode 2: Employee Code (or Mobile Number) + Password verification
        if (!$empCode || !$password) {
            jsonOut(['success' => false, 'error' => 'Employee Code / Mobile and Password are required.'], 400);
        }
        $loginStmt = $pdo->prepare("SELECT PASSWORD_HASH, STATUS, LOCKED_UNTIL, LOGIN_ATTEMPTS, EMP_CODE FROM employee_login WHERE EMP_CODE = ?");
        $loginStmt->execute([$empCode]);
        $login = $loginStmt->fetch();

        if (!$login) {
            // Fallback: lookup by employee mobile number
            $mStmt = $pdo->prepare("
                SELECT el.PASSWORD_HASH, el.STATUS, el.LOCKED_UNTIL, el.LOGIN_ATTEMPTS, el.EMP_CODE
                FROM employees e
                JOIN employee_login el ON el.EMP_CODE = e.EMP_CODE
                WHERE e.MOBILE = ? AND e.IS_ACTIVE = 1
                LIMIT 1
            ");
            $mStmt->execute([preg_replace('/[^0-9]/', '', $empCode)]);
            $login = $mStmt->fetch();
        }

        if (!$login || $login['STATUS'] !== 'active') {
            jsonOut(['success' => false, 'error' => 'Invalid or inactive employee login.'], 401);
        }
        $empCode = $login['EMP_CODE'];
        if (!empty($login['LOCKED_UNTIL']) && strtotime($login['LOCKED_UNTIL']) > time()) {
            jsonOut(['success' => false, 'error' => 'Account temporarily locked. Try again later.'], 429);
        }
        if (!password_verify($password, $login['PASSWORD_HASH'])) {
            $attempts = (int)$login['LOGIN_ATTEMPTS'] + 1;
            $lockedUntil = $attempts >= 5 ? date('Y-m-d H:i:s', strtotime('+15 minutes')) : null;
            $pdo->prepare("UPDATE employee_login SET LOGIN_ATTEMPTS = ?, LOCKED_UNTIL = ? WHERE EMP_CODE = ?")->execute([$attempts, $lockedUntil, $empCode]);
            jsonOut(['success' => false, 'error' => 'Incorrect password.'], 401);
        }
        $pdo->prepare("UPDATE employee_login SET LOGIN_ATTEMPTS = 0, LOCKED_UNTIL = NULL, LAST_LOGIN = NOW() WHERE EMP_CODE = ?")->execute([$empCode]);
    }

    $empStmt = $pdo->prepare("SELECT EMP_ID, EMP_NAME, DESIGNATION, SHIFT_ID FROM employees WHERE EMP_CODE = ? AND IS_ACTIVE = 1");
    $empStmt->execute([$empCode]);
    $emp = $empStmt->fetch();
    if (!$emp) {
        jsonOut(['success' => false, 'error' => 'Active employee not found.'], 404);
    }

    $today = date('Y-m-d');
    $nowTime = date('H:i:s');
    $existingStmt = $pdo->prepare("SELECT * FROM attendance WHERE EMP_CODE = ? AND ATTEND_DATE = ?");
    $existingStmt->execute([$empCode, $today]);
    $existing = $existingStmt->fetch();

    if ($isMatchOnly) {
        jsonOut([
            'success' => true,
            'emp_code' => $empCode,
            'emp_name' => $emp['EMP_NAME'],
            'designation' => $emp['DESIGNATION'] ?? '',
            'match_pct' => $matchPct,
            'is_checked_in' => ($existing && $existing['LAST_ACTION'] === 'in'),
            'in_time' => $existing['IN_TIME'] ?? null,
            'out_time' => $existing['OUT_TIME'] ?? null,
        ]);
    }

    if ($action === 'in') {
        if ($existing && $existing['LAST_ACTION'] === 'in') {
            jsonOut(['success' => false, 'error' => $emp['EMP_NAME'] . ' is already checked in today at ' . substr($existing['IN_TIME'], 0, 5)], 409);
        }
        $status = (date('H:i') > '09:20') ? 'late' : 'present';
        if (!$existing) {
            $pdo->prepare("INSERT INTO attendance (EMP_CODE, OUTLET_ID, ATTEND_DATE, IN_TIME, STATUS, LAST_ACTION, FACE_MATCH_PCT) VALUES (?, ?, ?, ?, ?, 'in', ?)")
                ->execute([$empCode, $outletId, $today, $nowTime, $status, $matchPct ?: null]);
            $attendId = (int)$pdo->lastInsertId();
        } else {
            $attendId = (int)$existing['ATTEND_ID'];
            $pdo->prepare("UPDATE attendance SET LAST_ACTION = 'in', OUTLET_ID = ? WHERE ATTEND_ID = ?")
                ->execute([$outletId, $attendId]);
        }
        $pdo->prepare("INSERT INTO attendance_logs (ATTEND_ID, LOG_TYPE, LOG_TIME, FACE_MATCH_PCT) VALUES (?, 'in', NOW(), ?)")
            ->execute([$attendId, $matchPct ?: null]);

        jsonOut(['success' => true, 'message' => "Checked IN: {$emp['EMP_NAME']} (" . date('h:i A') . ")", 'status' => $status]);
    } else {
        if (!$existing || $existing['LAST_ACTION'] !== 'in') {
            jsonOut(['success' => false, 'error' => $emp['EMP_NAME'] . ' is not currently checked in.'], 409);
        }
        $attendId = (int)$existing['ATTEND_ID'];
        $inTs = strtotime($today . ' ' . $existing['IN_TIME']);
        $mins = max(0, (int)round((time() - $inTs) / 60));
        $pdo->prepare("UPDATE attendance SET OUT_TIME = ?, TOTAL_MINUTES = ?, LAST_ACTION = 'out' WHERE ATTEND_ID = ?")
            ->execute([$nowTime, $mins, $attendId]);
        $pdo->prepare("INSERT INTO attendance_logs (ATTEND_ID, LOG_TYPE, LOG_TIME, FACE_MATCH_PCT) VALUES (?, 'out', NOW(), ?)")
            ->execute([$attendId, $matchPct ?: null]);

        jsonOut(['success' => true, 'message' => "Checked OUT: {$emp['EMP_NAME']} (" . round($mins / 60, 1) . " hrs)"]);
    }
}

jsonOut(['success' => false, 'error' => 'Method not allowed'], 405);
