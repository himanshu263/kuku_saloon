<?php
header('Content-Type: application/json');
require_once '../../config/database.php';
$session = requireLogin('owner');
$pdo = getDB();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $pdo->query("SELECT u.USER_ID, u.USERNAME, u.FULL_NAME, u.EMAIL, u.MOBILE, u.ROLE, u.OUTLET_ID, u.ALLOWED_MODULES, u.IS_ACTIVE, o.OUTLET_NAME 
                         FROM users u 
                         LEFT JOIN outlets o ON u.OUTLET_ID = o.OUTLET_ID
                         ORDER BY u.FULL_NAME ASC");
    $users = $stmt->fetchAll();
    jsonOut(['success' => true, 'users' => $users]);
} 
elseif ($method === 'POST') {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);

    $id = (int)($data['user_id'] ?? 0);
    $username = trim($data['username'] ?? '');
    $fullName = trim($data['full_name'] ?? '');
    $role = $data['role'] ?? 'employee';
    $allowedRoles = isSuperAdmin($session)
        ? ['superadmin', 'owner', 'outlet_admin', 'cashier', 'employee']
        : ['outlet_admin', 'cashier', 'employee'];
    if (!in_array($role, $allowedRoles, true)) {
        jsonOut(['success' => false, 'error' => 'Not permitted to assign this role'], 403);
    }
    $outletId = !empty($data['outlet_id']) ? (int)$data['outlet_id'] : null;
    $allowedModules = !empty($data['allowed_modules']) && is_array($data['allowed_modules'])
        ? json_encode(array_values(array_unique($data['allowed_modules'])))
        : null;
    $password = $data['password'] ?? '';
    $isActive = isset($data['is_active']) ? (int)$data['is_active'] : 1;

    if (!$username || !$fullName) {
        jsonOut(['success' => false, 'error' => 'Username and Full Name are required'], 400);
    }

    if ($id > 0 && !isSuperAdmin($session)) {
        $chk = $pdo->prepare("SELECT ROLE FROM users WHERE USER_ID=?");
        $chk->execute([$id]);
        $targetRole = $chk->fetchColumn();
        if (in_array($targetRole, ['superadmin', 'owner'], true)) {
            jsonOut(['success' => false, 'error' => 'Only Super Admin can modify Admin accounts'], 403);
        }
    }

    try {
        if ($id > 0) {
            // Update
            if (!empty($password)) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET USERNAME=?, FULL_NAME=?, ROLE=?, OUTLET_ID=?, ALLOWED_MODULES=?, IS_ACTIVE=?, PASSWORD_HASH=? WHERE USER_ID=?");
                $stmt->execute([$username, $fullName, $role, $outletId, $allowedModules, $isActive, $hash, $id]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET USERNAME=?, FULL_NAME=?, ROLE=?, OUTLET_ID=?, ALLOWED_MODULES=?, IS_ACTIVE=? WHERE USER_ID=?");
                $stmt->execute([$username, $fullName, $role, $outletId, $allowedModules, $isActive, $id]);
            }
        } else {
            // Insert
            if (empty($password)) {
                jsonOut(['success' => false, 'error' => 'Password is required for new users'], 400);
            }
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (USERNAME, FULL_NAME, ROLE, OUTLET_ID, ALLOWED_MODULES, IS_ACTIVE, PASSWORD_HASH) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$username, $fullName, $role, $outletId, $allowedModules, $isActive, $hash]);
        }
        jsonOut(['success' => true]);
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
            jsonOut(['success' => false, 'error' => 'Username already exists'], 400);
        }
        jsonOut(['success' => false, 'error' => 'Database error'], 500);
    }
}
