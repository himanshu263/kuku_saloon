<?php
// POST /api/auth/login.php
// Supports login by: Username, Mobile Number, OR Employee Code (EMP001...)
header('Content-Type: application/json');
require_once '../../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') === '443');
    session_set_cookie_params(['lifetime' => 0, 'path' => APP_BASE, 'secure' => $isHttps, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

$in       = json_decode(file_get_contents('php://input'), true) ?? [];
$identity = trim($in['username'] ?? $in['mobile'] ?? $in['emp_code'] ?? '');
$password = (string)($in['password'] ?? '');

if (!$identity || !$password) {
    jsonOut(['success' => false, 'error' => 'Username / Mobile / Emp ID and password are required'], 400);
}

// ── Brute-force protection (max 5 attempts per IP per 15 min; bypassed on loopback) ──
$ip          = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$isLocalReq  = in_array($ip, ['127.0.0.1', '::1'], true);
$throttleKey = 'login_fail_' . md5($ip);
$attempts    = $_SESSION[$throttleKey . '_count'] ?? 0;
$lastFail    = $_SESSION[$throttleKey . '_time']  ?? 0;
$lockWindow  = 900;
$maxAttempts = 5;

if ($isLocalReq) {
    unset($_SESSION[$throttleKey . '_count'], $_SESSION[$throttleKey . '_time']);
    $attempts = 0;
} elseif ($attempts >= $maxAttempts && (time() - $lastFail) < $lockWindow) {
    $wait = $lockWindow - (time() - $lastFail);
    jsonOut(['success' => false, 'error' => 'Too many failed attempts. Try again in ' . ceil($wait / 60) . ' minute(s).'], 429);
}
if ((time() - $lastFail) >= $lockWindow) {
    $attempts = 0;
}

try {
    $pdo = getDB();

    // 1. Check main `users` table by USERNAME or MOBILE
    $stmt = $pdo->prepare("SELECT * FROM users WHERE (USERNAME = ? OR MOBILE = ?) LIMIT 1");
    $stmt->execute([$identity, $identity]);
    $user = $stmt->fetch();

    if ($user && $user['IS_ACTIVE'] && password_verify($password, $user['PASSWORD_HASH'])) {
        unset($_SESSION[$throttleKey . '_count'], $_SESSION[$throttleKey . '_time']);
        $pdo->prepare("UPDATE users SET LAST_LOGIN=NOW() WHERE USER_ID=?")->execute([$user['USER_ID']]);

        session_regenerate_id(true);
        $selectedOutletId = null;
        if (isAdminOrAbove($user)) {
            $reqOutlet = (int)($in['outlet_id'] ?? 0);
            if ($reqOutlet > 0) {
                $oCheck = $pdo->prepare("SELECT OUTLET_ID FROM outlets WHERE OUTLET_ID = ? AND IS_ACTIVE = 1 LIMIT 1");
                $oCheck->execute([$reqOutlet]);
                $selectedOutletId = $oCheck->fetchColumn() ?: null;
            }
        } else {
            $selectedOutletId = $user['OUTLET_ID'];
        }

        $_SESSION['user_id']         = $user['USER_ID'];
        $_SESSION['username']        = $user['USERNAME'];
        $_SESSION['full_name']       = $user['FULL_NAME'];
        $_SESSION['user_role']       = $user['ROLE'];
        $_SESSION['outlet_id']       = $selectedOutletId;
        $_SESSION['allowed_modules'] = !empty($user['ALLOWED_MODULES']) ? json_decode($user['ALLOWED_MODULES'], true) : null;

        // Also populate staff session keys when an `employee` role user logs in
        if ($user['ROLE'] === 'employee') {
            $_SESSION['staff_id']   = $user['USER_ID'];
            $_SESSION['staff_code'] = $user['USERNAME'];
            $_SESSION['staff_name'] = $user['FULL_NAME'];
        }

        $outletName = 'All Outlets';
        if ($selectedOutletId) {
            $oStmt = $pdo->prepare("SELECT OUTLET_NAME FROM outlets WHERE OUTLET_ID = ?");
            $oStmt->execute([(int)$selectedOutletId]);
            $outletName = $oStmt->fetchColumn() ?: 'Unknown';
        }

        jsonOut([
            'success' => true,
            'user'    => [
                'id'          => $user['USER_ID'],
                'username'    => $user['USERNAME'],
                'full_name'   => $user['FULL_NAME'],
                'role'        => $user['ROLE'],
                'outlet_id'   => $selectedOutletId,
                'outlet_name' => $outletName,
            ],
        ]);
    }

    // 2. Fallback: Check `employee_login` by EMP_CODE or employees.MOBILE
    $eStmt = $pdo->prepare("
        SELECT el.*, e.EMP_ID, e.EMP_NAME, e.MOBILE,
               (SELECT eo.OUTLET_ID FROM employee_outlets eo WHERE eo.EMP_ID = e.EMP_ID LIMIT 1) AS OUTLET_ID
        FROM employee_login el
        JOIN employees e ON el.EMP_CODE = e.EMP_CODE
        WHERE (el.EMP_CODE = ? OR e.MOBILE = ?) AND e.IS_ACTIVE = 1
        LIMIT 1
    ");
    $eStmt->execute([strtoupper($identity), $identity]);
    $emp = $eStmt->fetch();

    if ($emp && $emp['STATUS'] === 'active' && password_verify($password, $emp['PASSWORD_HASH'])) {
        unset($_SESSION[$throttleKey . '_count'], $_SESSION[$throttleKey . '_time']);
        $pdo->prepare("UPDATE employee_login SET LAST_LOGIN=NOW(), LOGIN_ATTEMPTS=0, LOCKED_UNTIL=NULL WHERE EMP_CODE=?")
            ->execute([$emp['EMP_CODE']]);

        session_regenerate_id(true);
        $_SESSION['staff_id']   = $emp['EMP_ID'];
        $_SESSION['staff_code'] = $emp['EMP_CODE'];
        $_SESSION['staff_name'] = $emp['EMP_NAME'];
        $_SESSION['user_role']  = 'employee';
        $_SESSION['outlet_id']  = $emp['OUTLET_ID'];

        jsonOut([
            'success' => true,
            'user'    => [
                'id'          => $emp['EMP_ID'],
                'username'    => $emp['EMP_CODE'],
                'full_name'   => $emp['EMP_NAME'],
                'role'        => 'employee',
                'outlet_id'   => $emp['OUTLET_ID'],
                'outlet_name' => 'Staff Portal',
            ],
        ]);
    }

    // Failed login
    if (!$isLocalReq) {
        $_SESSION[$throttleKey . '_count'] = $attempts + 1;
        $_SESSION[$throttleKey . '_time']  = time();
        $remaining = $maxAttempts - ($attempts + 1);
        $msg = $remaining > 0
            ? "Invalid credentials. {$remaining} attempt(s) remaining."
            : 'Too many failed attempts. Try again in 15 minute(s).';
    } else {
        $msg = 'Invalid credentials. Please check your username/mobile and password.';
    }
    jsonOut(['success' => false, 'error' => $msg], 401);
} catch (Throwable $e) {
    jsonOut(['success' => false, 'error' => 'Login error'], 500);
}
