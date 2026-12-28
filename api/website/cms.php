<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/website_cms_helper.php';

$session = requireLogin('owner');
$pdo     = getDB();
$companyName = appName($pdo);

try {
    ensureWebsiteCmsTable($pdo);

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $config  = getWebsiteCmsConfig($pdo, $companyName);
        $presets = getWebsiteCmsPresets();
        jsonOut(['success' => true, 'config' => $config, 'presets' => $presets]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonOut(['success' => false, 'error' => 'Method not allowed'], 405);
    }

    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $action = $in['action'] ?? 'save';

    if ($action === 'reset') {
        $pdo->prepare("DELETE FROM website_cms WHERE config_key = 'main'")->execute();
        auditLog($pdo, $session, 'website_cms_reset', 'website_cms');
        $defaults = getDefaultWebsiteCmsConfig($companyName);
        jsonOut(['success' => true, 'message' => 'Website CMS reset to defaults', 'config' => $defaults]);
    }

    $incoming = $in['config'] ?? null;
    if (!is_array($incoming)) {
        jsonOut(['success' => false, 'error' => 'Invalid configuration payload'], 400);
    }

    // Sanitize colors
    $sanitizeHex = static function (mixed $val, string $fallback): string {
        $v = trim((string)$val);
        return preg_match('/^#[0-9a-fA-F]{3,8}$/', $v) ? $v : $fallback;
    };

    $defaults = getDefaultWebsiteCmsConfig($companyName);
    $merged   = mergeWebsiteCmsRecursive($defaults, $incoming);

    $merged['theme']['primary_color'] = $sanitizeHex($merged['theme']['primary_color'] ?? '', $defaults['theme']['primary_color']);
    $merged['theme']['gold_color']    = $sanitizeHex($merged['theme']['gold_color'] ?? '', $defaults['theme']['gold_color']);
    $merged['theme']['bg_light']      = $sanitizeHex($merged['theme']['bg_light'] ?? '', $defaults['theme']['bg_light']);
    $merged['theme']['surface_light'] = $sanitizeHex($merged['theme']['surface_light'] ?? '', $defaults['theme']['surface_light']);
    $merged['theme']['bg_dark']       = $sanitizeHex($merged['theme']['bg_dark'] ?? '', $defaults['theme']['bg_dark']);
    $merged['theme']['surface_dark']  = $sanitizeHex($merged['theme']['surface_dark'] ?? '', $defaults['theme']['surface_dark']);

    if (!in_array($merged['theme']['default_mode'] ?? '', ['light', 'dark'], true)) {
        $merged['theme']['default_mode'] = 'light';
    }

    // Strip any closing style tags or script tags from custom CSS
    if (!empty($merged['seo']['custom_css'])) {
        $css = (string)$merged['seo']['custom_css'];
        $css = str_ireplace(['</style', '<script', '</script'], '', $css);
        $merged['seo']['custom_css'] = $css;
    }

    $json = json_encode($merged, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $userId = (int)($session['user_id'] ?? 0) ?: null;

    $stmt = $pdo->prepare("
        INSERT INTO website_cms (config_key, config_json, updated_by)
        VALUES ('main', ?, ?)
        ON DUPLICATE KEY UPDATE config_json = VALUES(config_json), updated_by = VALUES(updated_by)
    ");
    $stmt->execute([$json, $userId]);

    auditLog($pdo, $session, 'website_cms_save', 'website_cms', 1, [], ['preset' => $merged['theme']['preset'] ?? 'custom']);

    jsonOut(['success' => true, 'message' => 'Website design saved and published!', 'config' => $merged]);
} catch (Throwable $e) {
    jsonOut(['success' => false, 'error' => 'Failed to process Website CMS request: ' . $e->getMessage()], 500);
}
