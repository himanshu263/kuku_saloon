<?php
// api/settings/verify_pin.php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';

try {
    ob_start();
    $session = requireLogin();
    $pdo     = getDB();
    $in      = json_decode(file_get_contents('php://input'), true) ?? [];
    
    $pin = (string)($in['pin'] ?? '');
    if (!$pin) jsonOut(['success' => false, 'error' => 'PIN required'], 400);

    // Rate-limit PIN attempts (max 5 failed attempts per 15 min per session)
    $fails    = (int)($_SESSION['pin_fail_count'] ?? 0);
    $lastFail = (int)($_SESSION['pin_fail_time'] ?? 0);
    if ($fails >= 5 && (time() - $lastFail) < 900) {
        ob_clean();
        jsonOut(['success' => false, 'error' => 'Too many invalid PIN attempts. Try again later.'], 429);
    }
    if ((time() - $lastFail) >= 900) {
        $fails = 0;
    }

    if (verifyOwnerPin($pdo, $pin, $session)) {
        unset($_SESSION['pin_fail_count'], $_SESSION['pin_fail_time']);
        ob_clean();
        jsonOut(['success' => true, 'message' => 'PIN verified']);
    } else {
        $_SESSION['pin_fail_count'] = $fails + 1;
        $_SESSION['pin_fail_time']  = time();
        ob_clean();
        jsonOut(['success' => false, 'error' => 'Invalid PIN'], 401);
    }

} catch (Throwable $e) {
    ob_clean();
    jsonOut(['success' => false, 'error' => 'Verification failed'], 500);
}
