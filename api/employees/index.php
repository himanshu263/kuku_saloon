<?php
// /api/employees/index.php
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';

try {
    ob_start();
    $session = requireLogin();
    $pdo     = getDB();
    $method  = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $id      = (int)($_GET['emp_id'] ?? 0);
    $search  = '%' . trim($_GET['q'] ?? '') . '%';
    $outletId = (int)($_GET['outlet_id'] ?? 0);
    $role    = $_GET['role'] ?? '';
    $date    = $_GET['date'] ?? date('Y-m-d');
    $status  = $_GET['status'] ?? 'active'; // active | inactive | all

    if ($id) {
        $e = $pdo->prepare("SELECT e.*, GROUP_CONCAT(eo.OUTLET_ID) AS outlet_ids,
            GROUP_CONCAT(o.OUTLET_NAME SEPARATOR ', ') AS outlet_names
            FROM employees e
            LEFT JOIN employee_outlets eo ON e.EMP_ID = eo.EMP_ID
            LEFT JOIN outlets o ON eo.OUTLET_ID = o.OUTLET_ID
            WHERE e.EMP_ID=? GROUP BY e.EMP_ID");
        $e->execute([$id]);
        $emp = $e->fetch();
        if ($emp) {
            $emp['outlet_ids'] = $emp['outlet_ids'] ? array_map('intval', explode(',', $emp['outlet_ids'])) : [];
            $emp['has_face'] = (!empty($emp['FACE_DESCRIPTOR'])) ? 1 : 0;
            unset($emp['FACE_DESCRIPTOR']);
        }
        jsonOut(['success' => true, 'employee' => $emp]);
    }

    $params = [$date, $date];
    $outletJoin = '';
    if ($outletId || (!isAdminOrAbove($session) && $session['outlet_id'])) {
        $oid = $outletId ?: $session['outlet_id'];
        $outletJoin = " JOIN employee_outlets eo2 ON e.EMP_ID=eo2.EMP_ID AND eo2.OUTLET_ID=? ";
        $params[] = (int)$oid;

        // Staff linked to multiple branches may be pinned to a specific
        // outlet on a given day via Staff Roster. If today has a roster
        // entry for them, only include them here when it matches this
        // outlet (or exclude if it marks them off); no entry = unrestricted.
        // Skipped for the roster management screen itself (ignore_roster=1)
        // — it needs to see every linked employee regardless of today's
        // schedule state, since that's what it's there to edit.
        if (empty($_GET['ignore_roster'])) {
            $dayOfWeek = (int) date('w', strtotime($date));
            $outletJoin .= " AND NOT EXISTS (
                SELECT 1 FROM staff_roster sr
                WHERE sr.EMP_ID = e.EMP_ID AND sr.TYPE='weekly' AND sr.OFF_DAY=$dayOfWeek
                  AND (sr.OUTLET_ID IS NULL OR sr.OUTLET_ID <> ?)
            ) ";
            $params[] = (int)$oid;
        }
    }
    $params = array_merge($params, [$search, $search, $search]);
    
    $statusFilter = '';
    if ($status === 'active')   $statusFilter = ' AND e.IS_ACTIVE=1';
    elseif ($status === 'inactive') $statusFilter = ' AND e.IS_ACTIVE=0';

    $roleFilter = '';
    if ($role) {
        if ($role === 'therapist') {
            // Include stylists and beauticians in the bookings view
            $roleFilter = " AND e.ROLE IN ('therapist', 'stylist', 'beautician', 'barber', 'hairdresser') ";
        } else {
            $roleFilter = " AND e.ROLE=? ";
            $params[] = $role;
        }
    }

    $stmt = $pdo->prepare("
        SELECT e.EMP_ID, e.EMP_CODE, e.EMP_NAME, e.MOBILE, e.EMAIL, e.GENDER,
               e.DESIGNATION, e.ROLE, e.IS_ACTIVE, e.JOINING_DATE,
               e.BASIC_SALARY, e.FACE_IMAGE, e.UPDATED_AT,
               CASE WHEN e.FACE_DESCRIPTOR IS NOT NULL AND e.FACE_DESCRIPTOR <> '' THEN 1 ELSE 0 END AS has_face,
               GROUP_CONCAT(DISTINCT o.OUTLET_NAME SEPARATOR ', ') AS outlet_names,
               GROUP_CONCAT(DISTINCT eo.OUTLET_ID) AS outlet_ids,
               (SELECT a.STATUS FROM attendance a WHERE a.EMP_CODE=e.EMP_CODE AND a.ATTEND_DATE=? LIMIT 1) AS today_status,
               COALESCE(
                   (SELECT a.IN_TIME FROM attendance a WHERE a.EMP_CODE=e.EMP_CODE AND a.ATTEND_DATE=? LIMIT 1),
                   s.START_TIME,
                   '09:00:00'
               ) AS in_time,
               (SELECT COUNT(*) FROM bookings b WHERE b.THERAPIST_ID=e.EMP_ID AND b.BOOKING_DATE=CURDATE() AND b.STATUS='completed') AS services_today
        FROM employees e
        $outletJoin
        LEFT JOIN employee_outlets eo ON e.EMP_ID=eo.EMP_ID
        LEFT JOIN outlets o ON eo.OUTLET_ID=o.OUTLET_ID
        LEFT JOIN shifts s ON e.SHIFT_ID=s.SHIFT_ID
        WHERE (e.EMP_NAME LIKE ? OR e.EMP_CODE LIKE ? OR e.MOBILE LIKE ?) $roleFilter $statusFilter
        GROUP BY e.EMP_ID
        ORDER BY e.IS_ACTIVE DESC, in_time ASC, e.EMP_NAME ASC
    ");
    $stmt->execute($params);
    $employees = $stmt->fetchAll();
    foreach ($employees as &$emp) {
        $emp['outlet_ids'] = $emp['outlet_ids'] ? array_map('intval', explode(',', $emp['outlet_ids'])) : [];
    }
    unset($emp);
    ob_clean();
    jsonOut(['success' => true, 'employees' => $employees]);
}

elseif ($method === 'POST') {
    $in  = json_decode(file_get_contents('php://input'), true) ?? [];
    $empId = (int)($in['emp_id'] ?? 0);

    // Password-only reset (from the "Reset Password" modal) must never touch
    // the rest of the employee's profile — it used to run through the same
    // full-field UPDATE below, wiping name/code/mobile/salary/etc. to blank
    // because those fields simply aren't present in this request's payload.
    if ($empId && !empty($in['password']) && !isset($in['emp_name'])) {
        $codeStmt = $pdo->prepare("SELECT EMP_CODE FROM employees WHERE EMP_ID=?");
        $codeStmt->execute([$empId]);
        $empCode = $codeStmt->fetchColumn();
        if (!$empCode) jsonOut(['success' => false, 'error' => 'Employee not found'], 404);

        $hash = password_hash($in['password'], PASSWORD_BCRYPT, ['cost' => 12]);
        $pdo->prepare("INSERT INTO employee_login (EMP_CODE,PASSWORD_HASH) VALUES (?,?) ON DUPLICATE KEY UPDATE PASSWORD_HASH=?")
            ->execute([$empCode, $hash, $hash]);

        auditLog($pdo, $session, 'emp_password_reset', 'employees', $empId);
        ob_clean();
        jsonOut(['success' => true, 'emp_id' => $empId, 'message' => 'Password updated']);
    }

    // Dedicated Face Enrollment / Removal (does not overwrite profile fields)
    if (in_array($in['action'] ?? '', ['enroll_face', 'remove_face'], true)) {
        $userRole = $session['user_role'] ?? '';
        if (!isAdminOrAbove($session) && $userRole !== 'outlet_admin') {
            jsonOut(['success' => false, 'error' => 'Admin access required to manage staff faces'], 403);
        }
        if (!$empId) {
            jsonOut(['success' => false, 'error' => 'emp_id required'], 400);
        }
        $chk = $pdo->prepare("SELECT EMP_ID, EMP_NAME FROM employees WHERE EMP_ID=?");
        $chk->execute([$empId]);
        $empRow = $chk->fetch();
        if (!$empRow) {
            jsonOut(['success' => false, 'error' => 'Employee not found'], 404);
        }
        if (!isAdminOrAbove($session) && !empty($session['outlet_id'])) {
            $oc = $pdo->prepare("SELECT 1 FROM employee_outlets WHERE EMP_ID=? AND OUTLET_ID=? LIMIT 1");
            $oc->execute([$empId, (int)$session['outlet_id']]);
            if (!$oc->fetchColumn()) {
                jsonOut(['success' => false, 'error' => 'Access denied for this outlet'], 403);
            }
        }

        if ($in['action'] === 'remove_face') {
            $pdo->prepare("UPDATE employees SET FACE_DESCRIPTOR=NULL, UPDATED_AT=NOW() WHERE EMP_ID=?")->execute([$empId]);
            auditLog($pdo, $session, 'emp_face_remove', 'employees', $empId);
            ob_clean();
            jsonOut(['success' => true, 'emp_id' => $empId, 'message' => 'Face data removed for ' . $empRow['EMP_NAME']]);
        }

        $rawDesc = $in['face_descriptor'] ?? null;
        $desc = is_array($rawDesc) ? $rawDesc : json_decode((string)$rawDesc, true);
        if (!is_array($desc) || count($desc) !== 128) {
            jsonOut(['success' => false, 'error' => 'Invalid face descriptor (expected 128 values)'], 400);
        }
        $cleanDesc = [];
        foreach ($desc as $v) {
            if (!is_numeric($v) || !is_finite((float)$v)) {
                jsonOut(['success' => false, 'error' => 'Face descriptor contains invalid numbers'], 400);
            }
            $cleanDesc[] = round((float)$v, 6);
        }

        $faceImage = null;
        if (!empty($in['face_image'])) {
            $imgStr = (string)$in['face_image'];
            if (strlen($imgStr) > 512000 || !preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,[A-Za-z0-9+\/=]+$/', $imgStr)) {
                jsonOut(['success' => false, 'error' => 'Invalid face snapshot image (max 500 KB JPEG/PNG/WEBP)'], 400);
            }
            $faceImage = $imgStr;
        }

        if ($faceImage !== null) {
            $pdo->prepare("UPDATE employees SET FACE_DESCRIPTOR=?, FACE_IMAGE=?, UPDATED_AT=NOW() WHERE EMP_ID=?")
                ->execute([json_encode($cleanDesc), $faceImage, $empId]);
        } else {
            $pdo->prepare("UPDATE employees SET FACE_DESCRIPTOR=?, UPDATED_AT=NOW() WHERE EMP_ID=?")
                ->execute([json_encode($cleanDesc), $empId]);
        }

        auditLog($pdo, $session, 'emp_face_enroll', 'employees', $empId);
        ob_clean();
        jsonOut(['success' => true, 'emp_id' => $empId, 'message' => 'Face enrolled successfully for ' . $empRow['EMP_NAME']]);
    }

    $pdo->beginTransaction();
    // try { // removed redundant try
        $fields = [
            'EMP_CODE'              => strtoupper(trim($in['emp_code'] ?? '')),
            'EMP_NAME'              => $in['emp_name'] ?? '',
            'MOBILE'                => (trim((string)($in['mobile'] ?? '')) ?: null),
            'EMAIL'                 => (trim((string)($in['email'] ?? '')) ?: null),
            'GENDER'                => (trim((string)($in['gender'] ?? '')) ?: null),
            'DATE_OF_BIRTH'         => (trim((string)($in['birthday'] ?? '')) ?: null),
            'JOINING_DATE'          => (trim((string)($in['joining_date'] ?? '')) ?: null),
            'ADDRESS'               => (trim((string)($in['address'] ?? '')) ?: null),
            'DESIGNATION'           => $in['designation'] ?? null,
            'DEPARTMENT'            => $in['department'] ?? null,
            'ROLE'                  => $in['role'] ?? 'therapist',
            'EMERGENCY_CONTACT'     => $in['emergency_contact'] ?? null,
            'AADHAR_NUMBER'         => $in['aadhar_number'] ?? null,
            'PF_NUMBER'             => $in['pf_number'] ?? null,
            'ESI_NUMBER'            => $in['esi_number'] ?? null,
            'BANK_ACCOUNT'          => $in['bank_account'] ?? null,
            'BANK_NAME'             => $in['bank_name'] ?? null,
            'BANK_IFSC'             => $in['bank_ifsc'] ?? null,
            'BASIC_SALARY'          => (float)($in['basic_salary'] ?? 0),
            'HRA'                   => (float)($in['hra'] ?? 0),
            'DA'                    => (float)($in['da'] ?? 0),
            'OTHER_ALLOWANCES'      => (float)($in['other_allowances'] ?? 0),
            'PF_DEDUCTION'          => (float)($in['pf_deduction'] ?? 0),
            'ESI_DEDUCTION'         => (float)($in['esi_deduction'] ?? 0),
            'REQUIRED_MONTHLY_HOURS'=> (int)($in['required_monthly_hours'] ?? 225),
            'SHIFT_ID'              => $in['shift_id'] ?? null,
            'IS_ACTIVE'             => (int)($in['is_active'] ?? 1),
            'ALLOW_MULTIPLE'        => (int)($in['allow_multiple'] ?? 0),
            'COMMISSION_TYPE'       => $in['commission_type'] ?? 'percentage',
            'COMMISSION_VALUE'      => (float)($in['commission_value'] ?? 0),
        ];
        if (!empty($in['face_descriptor'])) $fields['FACE_DESCRIPTOR'] = $in['face_descriptor'];
        if (!empty($in['face_image']))      $fields['FACE_IMAGE']       = $in['face_image'];

        if ($empId) {
            $sets = implode(', ', array_map(fn($k) => "$k=?", array_keys($fields)));
            $pdo->prepare("UPDATE employees SET $sets, UPDATED_AT=NOW() WHERE EMP_ID=?")
                ->execute([...array_values($fields), $empId]);
        } else {
            $cols   = implode(', ', array_keys($fields));
            $placeholders = implode(', ', array_fill(0, count($fields), '?'));
            $pdo->prepare("INSERT INTO employees ($cols) VALUES ($placeholders)")
                ->execute(array_values($fields));
            $empId = $pdo->lastInsertId();
        }

        // Outlet assignments
        if (isset($in['outlet_ids']) && is_array($in['outlet_ids'])) {
            $pdo->prepare("DELETE FROM employee_outlets WHERE EMP_ID=?")->execute([$empId]);
            foreach ($in['outlet_ids'] as $i => $oid) {
                $pdo->prepare("INSERT INTO employee_outlets (EMP_ID,OUTLET_ID,IS_PRIMARY) VALUES (?,?,?)")
                    ->execute([$empId, (int)$oid, $i === 0 ? 1 : 0]);
            }
        }

        // Create/update employee login
        if (!empty($in['password'])) {
            $hash = password_hash($in['password'], PASSWORD_BCRYPT, ['cost' => 12]);
            $pdo->prepare("INSERT INTO employee_login (EMP_CODE,PASSWORD_HASH) VALUES (?,?) ON DUPLICATE KEY UPDATE PASSWORD_HASH=?")
                ->execute([$fields['EMP_CODE'], $hash, $hash]);
        }

        $pdo->commit();
        auditLog($pdo, $session, $empId ? 'emp_update' : 'emp_create', 'employees', $empId);
        ob_clean();
        jsonOut(['success' => true, 'emp_id' => $empId, 'message' => 'Employee saved successfully']);
}

elseif ($method === 'DELETE') {
    $in    = json_decode(file_get_contents('php://input'), true) ?? [];
    $empId = (int)($in['emp_id'] ?? 0);
    $activate = isset($in['is_active']) ? (int)$in['is_active'] : 0;
    if (!$empId) jsonOut(['success' => false, 'error' => 'emp_id required'], 400);
    $pdo->prepare("UPDATE employees SET IS_ACTIVE=?, UPDATED_AT=NOW() WHERE EMP_ID=?")->execute([$activate, $empId]);
    ob_clean();
    jsonOut(['success' => true, 'message' => $activate ? 'Employee activated' : 'Employee deactivated']);
}

else { 
    ob_clean();
    jsonOut(['success' => false, 'error' => 'Method not allowed'], 405); 
}

} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    ob_clean();
    jsonOut(['success' => false, 'error' => $e->getMessage()]);
}
