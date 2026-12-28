<?php
// /api/attendance/index.php  — face-based attendance mark + reports
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';

$pdo    = getDB();
$method = $_SERVER['REQUEST_METHOD'];

// ── GET — list attendance ─────────────────────────────────────────
if ($method === 'GET') {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['user_id']) && empty($_SESSION['ess_emp_code'])) {
        jsonOut(['success' => false, 'error' => 'Unauthorized'], 401);
    }

    $date   = $_GET['date']   ?? date('Y-m-d');
    $from   = $_GET['from']   ?? $date;
    $to     = $_GET['to']     ?? $date;
    $empCode = $_GET['emp_code'] ?? '';
    $isAdm   = isAdminOrAbove($_SESSION);
    if (!$isAdm && !empty($_SESSION['outlet_id'])) {
        $outletId = (int)$_SESSION['outlet_id'];
    } elseif (isset($_GET['outlet_id']) && $_GET['outlet_id'] !== '') {
        $outletId = (int)$_GET['outlet_id'];
    } else {
        $outletId = (int)($_SESSION['outlet_id'] ?? 0);
    }

    $where   = ['a.ATTEND_DATE BETWEEN ? AND ?'];
    $params  = [$from, $to];

    if ($empCode)  { $where[] = 'a.EMP_CODE=?'; $params[] = $empCode; }
    if ($outletId > 0) {
        $where[] = 'a.OUTLET_ID=?';
        $params[] = $outletId;
    }

    $stmt = $pdo->prepare("
        SELECT a.*, e.EMP_NAME, e.EMP_CODE, e.ROLE, e.FACE_IMAGE,
               o.OUTLET_NAME,
               ROUND(a.TOTAL_MINUTES/60, 1) AS hours_worked
        FROM attendance a
        JOIN employees e ON a.EMP_CODE=e.EMP_CODE
        LEFT JOIN outlets o ON a.OUTLET_ID=o.OUTLET_ID
        WHERE " . implode(' AND ', $where) . "
        ORDER BY a.ATTEND_DATE DESC, a.IN_TIME ASC
    ");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    // Remove large face images from list view
    foreach ($rows as &$r) { unset($r['IN_FACE_IMG'], $r['OUT_FACE_IMG']); }

    // Summary (respects active outlet filter)
    $sumWhere  = 'ATTEND_DATE=CURDATE()';
    $sumParams = [];
    if ($outletId > 0) {
        $sumWhere .= ' AND OUTLET_ID=?';
        $sumParams[] = $outletId;
    }
    $today = $pdo->prepare("
        SELECT
          SUM(STATUS='present') AS present,
          SUM(STATUS='absent') AS absent,
          SUM(STATUS='late') AS late,
          SUM(STATUS='half_day') AS half_day,
          SUM(OUT_TIME IS NOT NULL) AS checked_out
        FROM attendance WHERE $sumWhere
    ");
    $today->execute($sumParams);
    $summary = $today->fetch();

    jsonOut(['success' => true, 'attendance' => $rows, 'summary' => $summary]);
}

// ── POST — mark attendance (face recognition) ─────────────────────
elseif ($method === 'POST') {
    if (empty($_SESSION['user_id']) && empty($_SESSION['ess_emp_code'])) {
        jsonOut(['success' => false, 'error' => 'Unauthorized'], 401);
    }
    $in      = json_decode(file_get_contents('php://input'), true) ?? [];
    $action  = $in['action']   ?? 'in';    // 'in' or 'out'
    $empCode = strtoupper(trim($in['emp_code'] ?? ''));
    $outletId = (int)($in['outlet_id'] ?? 0) ?: null;
    $matchPct = (float)($in['face_match_pct'] ?? 0);
    $faceImg  = $in['face_snapshot'] ?? null;

    // If face descriptor passed, do server-side verification
    if (!$empCode && !empty($in['face_descriptor'])) {
        // Find employee by face
        $descriptorIn = json_decode($in['face_descriptor'], true);
        if (!is_array($descriptorIn) || count($descriptorIn) !== 128) {
            jsonOut(['success' => false, 'error' => 'Invalid face descriptor'], 400);
        }

        $allEmps = $pdo->query("SELECT EMP_CODE, FACE_DESCRIPTOR FROM employees WHERE IS_ACTIVE=1 AND FACE_DESCRIPTOR IS NOT NULL")->fetchAll();
        $bestMatch = null;
        $bestDist  = PHP_FLOAT_MAX;
        $threshold = (float)$pdo->query("SELECT SETTING_VALUE FROM system_settings WHERE SETTING_KEY='face_match_threshold'")->fetchColumn();

        foreach ($allEmps as $emp) {
            $stored = json_decode($emp['FACE_DESCRIPTOR'], true);
            if (!is_array($stored) || count($stored) !== 128) continue;
            // Euclidean distance
            $dist = 0;
            foreach ($descriptorIn as $i => $v) $dist += ($v - $stored[$i]) ** 2;
            $dist = sqrt($dist);
            if ($dist < $bestDist) { $bestDist = $dist; $bestMatch = $emp['EMP_CODE']; }
        }

        if ($bestDist > $threshold || !$bestMatch) {
            jsonOut(['success' => false, 'error' => 'Face not recognized. Please try again or mark manually.', 'distance' => $bestDist]);
        }

        $empCode  = $bestMatch;
        $matchPct = round((1 - $bestDist) * 100, 1);
    }

    if (!$empCode) jsonOut(['success' => false, 'error' => 'emp_code or face_descriptor required'], 400);

    // Verify employee exists
    $emp = $pdo->prepare("SELECT * FROM employees WHERE EMP_CODE=? AND IS_ACTIVE=1");
    $emp->execute([$empCode]);
    $emp = $emp->fetch();
    if (!$emp) jsonOut(['success' => false, 'error' => 'Employee not found or inactive'], 404);

    if ($action === 'match_only') {
        jsonOut([
            'success'        => true,
            'emp_code'       => $empCode,
            'emp_name'       => $emp['EMP_NAME'],
            'face_match_pct' => $matchPct,
        ]);
    }

    // Lock non-admins to their assigned outlet; fallback to session outlet or first active branch
    if (!isAdminOrAbove($_SESSION) && !empty($_SESSION['outlet_id'])) {
        $outletId = (int)$_SESSION['outlet_id'];
    } elseif (!$outletId) {
        $outletId = (int)($_SESSION['outlet_id'] ?? 0) ?: null;
    }

    $now  = date('H:i:s');
    $today = date('Y-m-d');

    // Check shift for late detection
    $shiftIn = null;
    if ($emp['SHIFT_ID']) {
        $shift = $pdo->query("SELECT START_TIME FROM shifts WHERE SHIFT_ID=" . (int)$emp['SHIFT_ID'])->fetch();
        $shiftIn = $shift ? $shift['START_TIME'] : null;
    }

    // Get existing attendance record
    $exist = $pdo->prepare("SELECT * FROM attendance WHERE EMP_CODE=? AND ATTEND_DATE=?");
    $exist->execute([$empCode, $today]);
    $rec   = $exist->fetch();

    $pdo->beginTransaction();
    try {
        if ($action === 'in') {
            if ($rec && !$emp['ALLOW_MULTIPLE'] && $rec['IN_TIME']) {
                $pdo->rollBack();
                jsonOut(['success' => false, 'error' => 'Already checked in today. Checkout first.']);
            }

            $late = false;
            $lateMins = 0;
            if ($shiftIn) {
                $lateMins = (strtotime("today $now") - strtotime("today $shiftIn")) / 60;
                $threshold = (int)$pdo->query("SELECT SETTING_VALUE FROM system_settings WHERE SETTING_KEY='late_threshold_mins'")->fetchColumn();
                $late = $lateMins > $threshold;
            }

            if (!$rec) {
                $pdo->prepare("INSERT INTO attendance (EMP_CODE,OUTLET_ID,ATTEND_DATE,IN_TIME,STATUS,LAST_ACTION,FACE_MATCH_PCT,IN_FACE_IMG)
                    VALUES (?,?,?,?,?,?,?,?)")->execute([
                    $empCode, $outletId, $today, $now,
                    $late ? 'late' : 'present', 'in', $matchPct ?: null, $faceImg
                ]);
                $attendId = $pdo->lastInsertId();
            } else {
                // Multiple check-in allowed
                $attendId = $rec['ATTEND_ID'];
                $pdo->prepare("UPDATE attendance SET IN_TIME=?, STATUS=?, LAST_ACTION='in', FACE_MATCH_PCT=? WHERE ATTEND_ID=?")
                    ->execute([$now, $late ? 'late' : 'present', $matchPct ?: null, $attendId]);
            }

            $pdo->prepare("INSERT INTO attendance_logs (ATTEND_ID,LOG_TYPE,FACE_MATCH_PCT,FACE_SNAPSHOT) VALUES (?,?,?,?)")
                ->execute([$attendId, 'in', $matchPct ?: null, $faceImg]);

        } else { // out
            if (!$rec) { $pdo->rollBack(); jsonOut(['success' => false, 'error' => 'No check-in found for today']); }

            $inMinutes  = (strtotime($now) - strtotime($rec['IN_TIME'])) / 60;
            $totalMins  = (int)$rec['TOTAL_MINUTES'] + max(0, (int)$inMinutes);

            $pdo->prepare("UPDATE attendance SET OUT_TIME=?, TOTAL_MINUTES=?, LAST_ACTION='out', OUT_FACE_IMG=? WHERE ATTEND_ID=?")
                ->execute([$now, $totalMins, $faceImg, $rec['ATTEND_ID']]);

            $pdo->prepare("INSERT INTO attendance_logs (ATTEND_ID,LOG_TYPE,FACE_MATCH_PCT,FACE_SNAPSHOT) VALUES (?,?,?,?)")
                ->execute([$rec['ATTEND_ID'], 'out', $matchPct ?: null, $faceImg]);
        }

        $pdo->commit();
        jsonOut([
            'success'       => true,
            'action'        => $action,
            'emp_code'      => $empCode,
            'emp_name'      => $emp['EMP_NAME'],
            'time'          => date('h:i A'),
            'face_match_pct'=> $matchPct,
            'message'       => $emp['EMP_NAME'] . ' checked ' . strtoupper($action) . ' at ' . date('h:i A')
        ]);
    } catch (Throwable $e) {
        $pdo->rollBack();
        jsonOut(['success' => false, 'error' => $e->getMessage()], 500);
    }
}

else { jsonOut(['success' => false, 'error' => 'Method not allowed'], 405); }
