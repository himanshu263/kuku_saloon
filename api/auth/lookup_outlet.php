<?php
// GET /api/auth/lookup_outlet.php?username=
// Public, pre-auth lookup used by the login page to auto-display the outlet
// a username is already linked to in User Manager — no password required,
// so it must not return anything beyond the outlet name.
header('Content-Type: application/json');
require_once '../../config/database.php';

$username = trim($_GET['username'] ?? '');
if ($username === '') {
    jsonOut(['success' => true, 'outlet_name' => null]);
}

$pdo = getDB();
$stmt = $pdo->prepare("
    SELECT o.OUTLET_NAME
    FROM users u
    LEFT JOIN outlets o ON u.OUTLET_ID = o.OUTLET_ID
    WHERE (u.USERNAME = ? OR u.MOBILE = ?) AND u.IS_ACTIVE = 1
    LIMIT 1
");
$stmt->execute([$username, $username]);
$outletName = $stmt->fetchColumn();

if (!$outletName) {
    $eStmt = $pdo->prepare("
        SELECT o.OUTLET_NAME
        FROM employees e
        LEFT JOIN employee_outlets eo ON eo.EMP_ID = e.EMP_ID
        LEFT JOIN outlets o ON o.OUTLET_ID = eo.OUTLET_ID
        WHERE (e.EMP_CODE = ? OR e.MOBILE = ?) AND e.IS_ACTIVE = 1
        LIMIT 1
    ");
    $eStmt->execute([strtoupper($username), $username]);
    $outletName = $eStmt->fetchColumn();
}

jsonOut(['success' => true, 'outlet_name' => $outletName ?: null]);
