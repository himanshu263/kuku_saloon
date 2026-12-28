<?php
// ═══════════════════════════════════════════════════════════════
//  KUKU Saloon — Database Configuration
//  Edit DB_NAME, DB_USER, DB_PASS to match your XAMPP setup
// ═══════════════════════════════════════════════════════════════

// Production-safe error handling (log errors, never leak stack traces to browser)
if (PHP_SAPI !== 'cli') {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

// Environment Detection
$httpHost = $_SERVER['HTTP_HOST'] ?? '';
$isLocal = PHP_SAPI === 'cli'
    || $httpHost === 'localhost'
    || $httpHost === '127.0.0.1'
    || str_starts_with($httpHost, 'localhost:')
    || str_starts_with($httpHost, '127.0.0.1:');

if ($isLocal) {
    define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
    define('DB_NAME', getenv('DB_NAME') ?: 'kuku_saloon');
    define('DB_USER', getenv('DB_USER') ?: 'root');
    define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
} else {
    define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
    define('DB_NAME', getenv('DB_NAME') ?: 'kuku_saloon');
    define('DB_USER', getenv('DB_USER') ?: 'root');
    define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
}
define('DB_CHARSET', 'utf8mb4');

// Face recognition (face-api.js CDN models)
define('FACE_API_CDN', 'https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js');
define('MODELS_CDN', 'https://raw.githubusercontent.com/justadudewhohacks/face-api.js/master/weights');
define('FACE_MATCH_THRESHOLD', 0.5);

// App settings
define('APP_NAME', 'KUKU Saloon'); // fallback only — actual branding comes from appName()
define('APP_VERSION', '2.0.0');
define('APP_TZ', 'Asia/Kolkata');

// Auto-detect base path from the project root (this file's parent directory),
// not the calling script's directory — otherwise includes from subfolders like
// admin/ or api/auth/ would compute the wrong base. Works on any subfolder
// (XAMPP) or root deploy (Hostinger).
// Override manually if needed: define('APP_BASE', '/');
if (!defined('APP_BASE')) {
    $docRoot = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
    $projectRoot = str_replace('\\', '/', dirname(__DIR__));
    if ($docRoot && str_starts_with($projectRoot, $docRoot)) {
        define('APP_BASE', rtrim(substr($projectRoot, strlen($docRoot)), '/') . '/');
    } else {
        define('APP_BASE', '/');
    }
}

date_default_timezone_set(APP_TZ);

// ── PDO Singleton ────────────────────────────────────────────────
function getDB(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET time_zone = '+05:30'");
    }
    return $pdo;
}

// ── Session helper ───────────────────────────────────────────────
function requireLogin(string $role = ''): array
{
    if (session_status() === PHP_SESSION_NONE) {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') === '443');
        session_set_cookie_params(['lifetime' => 0, 'path' => APP_BASE, 'secure' => $isHttps, 'httponly' => true, 'samesite' => 'Lax']);
        session_start();
    }
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . APP_BASE . 'login.php');
        exit;
    }
    if ($role) {
        $cur = $_SESSION['user_role'] ?? '';
        $allowed = ($cur === 'superadmin')
            || ($cur === $role)
            || ($cur === 'owner' && $role !== 'superadmin');
        if (!$allowed) {
            http_response_code(403);
            die(json_encode(['success' => false, 'error' => 'Access denied']));
        }
    }
    return $_SESSION;
}

function isSuperAdmin(mixed $ctx = null): bool
{
    $role = is_array($ctx) ? ($ctx['user_role'] ?? $ctx['ROLE'] ?? '') : (is_string($ctx) ? $ctx : ($_SESSION['user_role'] ?? ''));
    return $role === 'superadmin';
}

function isAdminOrAbove(mixed $ctx = null): bool
{
    $role = is_array($ctx) ? ($ctx['user_role'] ?? $ctx['ROLE'] ?? '') : (is_string($ctx) ? $ctx : ($_SESSION['user_role'] ?? ''));
    return in_array($role, ['superadmin', 'owner'], true);
}

// ── Auth helpers ─────────────────────────────────────────────────
function jsonOut(mixed $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function getOutletFilter(PDO $pdo, array $session): string
{
    if (isAdminOrAbove($session))
        return '';
    $oid = (int) $session['outlet_id'];
    return " AND OUTLET_ID = $oid ";
}

// The white-labelled product name, set once in Settings > Company Name and
// used for all app-wide branding (login page, sidebar, browser titles,
// notifications). Falls back to APP_NAME if never configured.
function appName(PDO $pdo): string
{
    static $name = null;
    if ($name === null) {
        $name = $pdo->query("SELECT SETTING_VALUE FROM system_settings WHERE SETTING_KEY='company_name'")->fetchColumn();
        if (!$name)
            $name = APP_NAME;
    }
    return $name;
}

// Financial year label, e.g. "25-26" for any date between 2025-04-01 and 2026-03-31.
function currentFYLabel(): string
{
    $y = (int) date('Y');
    $m = (int) date('n');
    [$start, $end] = $m >= 4 ? [$y, $y + 1] : [$y - 1, $y];
    return substr((string) $start, -2) . '-' . substr((string) $end, -2);
}

// Invoice number format: INV-{OUTLET_CODE}-{FY}-{SERIAL}, with SERIAL a
// per-outlet, per-financial-year running counter (resets each 1 April).
// Requires the `invoice_counters` table (see update_db.php) — not created
// here since DDL mid-transaction would force an implicit commit in MySQL.
function nextInvoiceNumber(PDO $pdo, int $outletId): string
{
    $fyLabel = currentFYLabel();

    $codeStmt = $pdo->prepare("SELECT OUTLET_CODE FROM outlets WHERE OUTLET_ID=?");
    $codeStmt->execute([$outletId]);
    $outletCode = $codeStmt->fetchColumn() ?: 'GEN';

    $prefix = $pdo->query("SELECT SETTING_VALUE FROM system_settings WHERE SETTING_KEY='invoice_prefix'")->fetchColumn() ?: 'INV';

    $inTx = $pdo->inTransaction();
    if (!$inTx)
        $pdo->beginTransaction();

    $pdo->prepare("INSERT IGNORE INTO invoice_counters (OUTLET_ID, FY_LABEL, LAST_NUMBER) VALUES (?, ?, 0)")
        ->execute([$outletId, $fyLabel]);

    $stmt = $pdo->prepare("SELECT LAST_NUMBER FROM invoice_counters WHERE OUTLET_ID=? AND FY_LABEL=? FOR UPDATE");
    $stmt->execute([$outletId, $fyLabel]);
    $counter = (int) $stmt->fetchColumn() + 1;

    $pdo->prepare("UPDATE invoice_counters SET LAST_NUMBER=? WHERE OUTLET_ID=? AND FY_LABEL=?")
        ->execute([$counter, $outletId, $fyLabel]);

    if (!$inTx)
        $pdo->commit();

    return "{$prefix}-{$outletCode}-{$fyLabel}-" . str_pad((string) $counter, 4, '0', STR_PAD_LEFT);
}

// Purchase order number format: PO-{OUTLET_CODE}-{FY}-{SERIAL}, a per-outlet,
// per-financial-year running counter. Requires `purchase_counters`.
function nextPurchaseNumber(PDO $pdo, int $outletId): string
{
    $fyLabel = currentFYLabel();

    $codeStmt = $pdo->prepare("SELECT OUTLET_CODE FROM outlets WHERE OUTLET_ID=?");
    $codeStmt->execute([$outletId]);
    $outletCode = $codeStmt->fetchColumn() ?: 'GEN';

    $inTx = $pdo->inTransaction();
    if (!$inTx)
        $pdo->beginTransaction();

    $pdo->prepare("INSERT IGNORE INTO purchase_counters (OUTLET_ID, FY_LABEL, LAST_NUMBER) VALUES (?, ?, 0)")
        ->execute([$outletId, $fyLabel]);

    $stmt = $pdo->prepare("SELECT LAST_NUMBER FROM purchase_counters WHERE OUTLET_ID=? AND FY_LABEL=? FOR UPDATE");
    $stmt->execute([$outletId, $fyLabel]);
    $counter = (int) $stmt->fetchColumn() + 1;

    $pdo->prepare("UPDATE purchase_counters SET LAST_NUMBER=? WHERE OUTLET_ID=? AND FY_LABEL=?")
        ->execute([$counter, $outletId, $fyLabel]);

    if (!$inTx)
        $pdo->commit();

    return "PO-{$outletCode}-{$fyLabel}-" . str_pad((string) $counter, 4, '0', STR_PAD_LEFT);
}

function nextBookingRef(PDO $pdo): string
{
    $inTx = $pdo->inTransaction();
    if (!$inTx)
        $pdo->beginTransaction();
    $counter = (int) $pdo->query("SELECT SETTING_VALUE FROM system_settings WHERE SETTING_KEY='booking_counter' FOR UPDATE")->fetchColumn();
    $counter++;
    $pdo->prepare("UPDATE system_settings SET SETTING_VALUE=? WHERE SETTING_KEY='booking_counter'")->execute([$counter]);
    $prefix = $pdo->query("SELECT SETTING_VALUE FROM system_settings WHERE SETTING_KEY='booking_ref_prefix'")->fetchColumn();
    if (!$inTx)
        $pdo->commit();
    return $prefix . date('Ymd') . str_pad($counter, 4, '0', STR_PAD_LEFT);
}

// Ticket number format: TKT-{FY}-{SERIAL}, a per-financial-year running
// counter (resets each 1 April). Requires `ticket_counters` (see update_db.php).
function nextTicketNumber(PDO $pdo): string
{
    $fyLabel = currentFYLabel();
    $inTx = $pdo->inTransaction();
    if (!$inTx)
        $pdo->beginTransaction();

    $pdo->prepare("INSERT IGNORE INTO ticket_counters (FY_LABEL, LAST_NUMBER) VALUES (?, 0)")
        ->execute([$fyLabel]);

    $stmt = $pdo->prepare("SELECT LAST_NUMBER FROM ticket_counters WHERE FY_LABEL=? FOR UPDATE");
    $stmt->execute([$fyLabel]);
    $counter = (int) $stmt->fetchColumn() + 1;

    $pdo->prepare("UPDATE ticket_counters SET LAST_NUMBER=? WHERE FY_LABEL=?")
        ->execute([$counter, $fyLabel]);

    if (!$inTx)
        $pdo->commit();

    return "TKT-{$fyLabel}-" . str_pad((string) $counter, 4, '0', STR_PAD_LEFT);
}

function auditLog(PDO $pdo, array $session, string $action, string $table = '', int $recordId = 0, array $old = [], array $new = []): void
{
    try {
        $pdo->prepare("INSERT INTO audit_log (USER_ID,ACTION,TABLE_NAME,RECORD_ID,OLD_DATA,NEW_DATA,IP_ADDRESS) VALUES (?,?,?,?,?,?,?)")
            ->execute([
                $session['user_id'] ?? null,
                $action,
                $table,
                $recordId ?: null,
                $old ? json_encode($old) : null,
                $new ? json_encode($new) : null,
                $_SERVER['REMOTE_ADDR'] ?? null
            ]);
    } catch (Throwable $e) {
    }
}

// ── ZERO-TRUST SECURITY MODULE ───────────────────────────────────

/**
 * Prevents browser and proxy caching of sensitive data
 */
function addSecurityHeaders(): void
{
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Cache-Control: post-check=0, pre-check=0', false);
    header('Pragma: no-cache');
    header('X-Content-Type-Options: nosniff');
}

/**
 * Centralized PIN verification with logging
 */
function verifyOwnerPin(PDO $pdo, ?string $pin, ?array $session = null): bool
{
    if (empty($pin))
        return false;

    $storedPin = $pdo->query("SELECT SETTING_VALUE FROM system_settings WHERE SETTING_KEY='owner_pin'")->fetchColumn();

    $isValid = ($storedPin !== false && $storedPin !== '' && hash_equals((string) $storedPin, (string) $pin));

    // Log attempt if session exists
    if ($session) {
        $action = $isValid ? 'pin_verify_success' : 'pin_verify_fail';
        $note = $isValid ? 'Valid PIN entered' : 'Invalid PIN attempted: ' . substr($pin, 0, 1) . '...';
        auditLog($pdo, $session, $action, 'system_settings', 0, [], ['note' => $note]);
    }

    return $isValid;
}

/**
 * Source-level masking helper
 */
function maskPhone(?string $phone, bool $isAuthorized): string
{
    if (empty($phone))
        return '—';
    if ($isAuthorized)
        return $phone;

    // Only last 4 digits visible
    $len = strlen($phone);
    if ($len <= 4)
        return str_repeat('X', $len);
    return str_repeat('X', $len - 4) . substr($phone, -4);
}

