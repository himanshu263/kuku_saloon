<?php
// POST /api/staff/auth.php
header('Content-Type: application/json');
require_once '../../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['lifetime'=>0,'path'=>APP_BASE,'secure'=>false,'httponly'=>true,'samesite'=>'Lax']);
    session_start();
}

$pdo = getDB();
$in = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $in['action'] ?? 'login';

if ($action === 'login') {
    $empCode = trim($in['emp_code'] ?? '');
    $password = $in['password'] ?? '';

    if (!$empCode || !$password) {
        jsonOut(['success' => false, 'error' => 'Employee Code and Password are required'], 400);
    }

    $stmt = $pdo->prepare("SELECT el.*, e.EMP_ID, e.EMP_NAME, e.ROLE, e.EMP_PHOTO 
                           FROM employee_login el 
                           JOIN employees e ON el.EMP_CODE = e.EMP_CODE 
                           WHERE el.EMP_CODE = ? LIMIT 1");
    $stmt->execute([$empCode]);
    $user = $stmt->fetch();

    if (!$user) {
        // Also check if they logged in with mobile number instead of emp_code
        $stmtMobile = $pdo->prepare("SELECT el.*, e.EMP_ID, e.EMP_NAME, e.ROLE, e.EMP_PHOTO 
                                     FROM employees e 
                                     JOIN employee_login el ON e.EMP_CODE = el.EMP_CODE 
                                     WHERE e.MOBILE = ? LIMIT 1");
        $stmtMobile->execute([$empCode]);
        $user = $stmtMobile->fetch();
    }

    if (!$user) {
        // Fallback: allow employee-role accounts created in `users` table (e.g. `staff`)
        $uStmt = $pdo->prepare("SELECT * FROM users WHERE (USERNAME = ? OR MOBILE = ?) AND ROLE = 'employee' AND IS_ACTIVE = 1 LIMIT 1");
        $uStmt->execute([$empCode, $empCode]);
        $uRow = $uStmt->fetch();
        if ($uRow && password_verify($password, $uRow['PASSWORD_HASH'])) {
            $_SESSION['staff_id']   = $uRow['USER_ID'];
            $_SESSION['staff_code'] = $uRow['USERNAME'];
            $_SESSION['staff_name'] = $uRow['FULL_NAME'];
            $_SESSION['user_id']    = $uRow['USER_ID'];
            $_SESSION['user_role']  = 'employee';
            $_SESSION['outlet_id']  = $uRow['OUTLET_ID'];
            jsonOut(['success' => true]);
        }
        jsonOut(['success' => false, 'error' => 'Invalid Employee ID/Mobile or Password'], 401);
    }

    if ($user['STATUS'] === 'locked') {
        if (strtotime($user['LOCKED_UNTIL']) > time()) {
            jsonOut(['success' => false, 'error' => 'Account is temporarily locked. Try again later.'], 401);
        } else {
            // Unlock
            $pdo->prepare("UPDATE employee_login SET STATUS='active', LOGIN_ATTEMPTS=0, LOCKED_UNTIL=NULL WHERE EMP_CODE=?")->execute([$user['EMP_CODE']]);
            $user['STATUS'] = 'active';
        }
    }
    
    if ($user['STATUS'] !== 'active') {
        jsonOut(['success' => false, 'error' => 'Account is inactive. Contact admin.'], 401);
    }

    if (password_verify($password, $user['PASSWORD_HASH'])) {
        $_SESSION['staff_id'] = $user['EMP_ID'];
        $_SESSION['staff_code'] = $user['EMP_CODE'];
        $_SESSION['staff_name'] = $user['EMP_NAME'];
        $_SESSION['staff_role'] = $user['ROLE'];
        
        $pdo->prepare("UPDATE employee_login SET LAST_LOGIN=NOW(), LOGIN_ATTEMPTS=0 WHERE EMP_CODE=?")->execute([$user['EMP_CODE']]);
        
        jsonOut(['success' => true]);
    } else {
        $attempts = $user['LOGIN_ATTEMPTS'] + 1;
        if ($attempts >= 5) {
            $pdo->prepare("UPDATE employee_login SET LOGIN_ATTEMPTS=?, STATUS='locked', LOCKED_UNTIL=DATE_ADD(NOW(), INTERVAL 15 MINUTE) WHERE EMP_CODE=?")->execute([$attempts, $user['EMP_CODE']]);
            jsonOut(['success' => false, 'error' => 'Too many failed attempts. Account locked for 15 minutes.'], 401);
        } else {
            $pdo->prepare("UPDATE employee_login SET LOGIN_ATTEMPTS=? WHERE EMP_CODE=?")->execute([$attempts, $user['EMP_CODE']]);
            jsonOut(['success' => false, 'error' => 'Invalid Password'], 401);
        }
    }
}
elseif ($action === 'logout') {
    session_destroy();
    jsonOut(['success' => true]);
}
elseif ($action === 'me') {
    if (empty($_SESSION['staff_id'])) {
        jsonOut(['success' => false, 'error' => 'Not authenticated'], 401);
    }
    jsonOut([
        'success' => true, 
        'user' => [
            'emp_id' => $_SESSION['staff_id'],
            'emp_code' => $_SESSION['staff_code'],
            'emp_name' => $_SESSION['staff_name'],
            'role' => $_SESSION['staff_role']
        ]
    ]);
}
else {
    jsonOut(['success' => false, 'error' => 'Invalid action'], 400);
}
