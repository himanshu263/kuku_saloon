<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/website_cms_helper.php';
$pdo = getDB();

$companyName = appName($pdo);
$cms = getWebsiteCmsConfig($pdo, $companyName);

// Load non-secret display settings only
$settings = [];
$sStmt = $pdo->query("SELECT SETTING_KEY, SETTING_VALUE FROM system_settings WHERE SETTING_KEY IN ('business_type','business_preset','enabled_modules','currency_symbol','login_background_image','company_logo')");
foreach ($sStmt->fetchAll() as $row) {
    $settings[$row['SETTING_KEY']] = $row['SETTING_VALUE'];
}
$currency = $settings['currency_symbol'] ?? '₹';
$businessType = $settings['business_type'] ?? 'both';
$enabledRaw = json_decode($settings['enabled_modules'] ?? '"all"', true);
$allModsOn = ($enabledRaw === 'all' || !is_array($enabledRaw));
$enabledMods = is_array($enabledRaw) ? $enabledRaw : [];
$isModOn = fn(string $id): bool => $allModsOn || in_array($id, $enabledMods, true);

// Background & logo paths (relative to APP_BASE)
$heroBg = APP_BASE . 'assets/images/login-bg.png';
if (!empty($cms['hero']['bg_image'])) {
    $heroBg = APP_BASE . ltrim($cms['hero']['bg_image'], '/');
} elseif (!empty($settings['login_background_image'])) {
    $heroBg = APP_BASE . ltrim($settings['login_background_image'], '/');
}
$logoSrc = !empty($settings['company_logo']) ? APP_BASE . ltrim($settings['company_logo'], '/') : '';

$cmsTheme   = $cms['theme'] ?? [];
$cmsBrand   = $cms['branding'] ?? [];
$cmsHero    = $cms['hero'] ?? [];
$cmsAbout   = $cms['about'] ?? [];
$cmsTitles  = $cms['section_titles'] ?? [];
$cmsEnabled = $cms['sections_enabled'] ?? [];
$cmsOrder   = $cms['sections_order'] ?? ['about','services','packages','gallery','testimonials','portals','branches','faq','modules','logins'];
$cmsSocial  = $cms['social'] ?? [];
$cmsSeo     = $cms['seo'] ?? [];

$primaryColor = $cmsTheme['primary_color'] ?? '#b8860b';
$goldColor    = $cmsTheme['gold_color'] ?? '#d4af37';
$bgLight      = $cmsTheme['bg_light'] ?? '#f7f5f0';
$surfaceLight = $cmsTheme['surface_light'] ?? '#ffffff';
$bgDark       = $cmsTheme['bg_dark'] ?? '#0c0e13';
$surfaceDark  = $cmsTheme['surface_dark'] ?? '#151821';
$defaultMode  = ($cmsTheme['default_mode'] ?? 'light') === 'dark' ? 'dark' : 'light';
$allowToggle  = ($cmsTheme['allow_theme_toggle'] ?? true) !== false;
$headingFont  = $cmsTheme['heading_font'] ?? 'Cormorant Garamond';
$bodyFont     = $cmsTheme['body_font'] ?? 'Plus Jakarta Sans';
$isPreview    = !empty($_GET['cms_preview']);
$googleFontsQ = urlencode($headingFont) . ':wght@600;700&family=' . urlencode($bodyFont) . ':wght@400;500;600;700;800';

// Live outlets
$outlets = $pdo->query("SELECT OUTLET_ID, OUTLET_CODE, OUTLET_NAME, LOCATION, ADDRESS, CITY, CONTACT_PHONE, CONTACT_EMAIL, WHATSAPP, OPENING_TIME, CLOSING_TIME FROM outlets WHERE IS_ACTIVE = 1 ORDER BY OUTLET_ID")->fetchAll();

// Live categories & services (respect business_type if set to salon/spa)
$catSql = "SELECT CAT_ID, CAT_NAME, CAT_TYPE FROM service_categories WHERE IS_ACTIVE = 1";
$catParams = [];
if ($businessType === 'salon' || $businessType === 'spa') {
    $catSql .= " AND CAT_TYPE = ?";
    $catParams[] = $businessType;
}
$catSql .= " ORDER BY CAT_NAME";
$catStmt = $pdo->prepare($catSql);
$catStmt->execute($catParams);
$categories = $catStmt->fetchAll();

$svcSql = "SELECT s.SERVICE_ID, s.CAT_ID, s.SERVICE_NAME, s.DESCRIPTION, s.DURATION_MINS, s.PRICE, s.GENDER_FOR, c.CAT_NAME, c.CAT_TYPE
           FROM services s
           JOIN service_categories c ON c.CAT_ID = s.CAT_ID
           WHERE s.IS_ACTIVE = 1 AND c.IS_ACTIVE = 1";
$svcParams = [];
if ($businessType === 'salon' || $businessType === 'spa') {
    $svcSql .= " AND c.CAT_TYPE = ?";
    $svcParams[] = $businessType;
}
$svcSql .= " ORDER BY c.CAT_NAME, s.SERVICE_NAME";
$svcStmt = $pdo->prepare($svcSql);
$svcStmt->execute($svcParams);
$services = $svcStmt->fetchAll();

// Live active packages
$packages = [];
try {
    $packages = $pdo->query("SELECT id, name, type, price, wallet_value, validity_days, discount_percent FROM packages WHERE is_active = 1 ORDER BY price ASC LIMIT 8")->fetchAll();
} catch (Throwable $e) {
    $packages = [];
}

// ERP Modules Catalog for showcase
$moduleGroups = [
    [
        'title' => 'Core Operations',
        'icon' => 'fa-cash-register',
        'desc' => 'Fast billing, smart booking management & customer profiles.',
        'items' => [
            ['id' => 'billing', 'name' => 'Unified POS & Billing'],
            ['id' => 'bookings', 'name' => 'Bookings (Table & Calendar)'],
            ['id' => 'booking_only', 'name' => 'Booking View Only'],
            ['id' => 'customers', 'name' => 'Customers & Loyalty'],
            ['id' => 'services', 'name' => 'Services & Categories'],
        ],
    ],
    [
        'title' => 'Floor & Packages',
        'icon' => 'fa-spa',
        'desc' => 'Manage chairs, therapy rooms, prepaid wallets & gift vouchers.',
        'items' => [
            ['id' => 'salon_stations', 'name' => 'Salon Chairs & Stations'],
            ['id' => 'rooms', 'name' => 'Spa Rooms & Suites'],
            ['id' => 'packages', 'name' => 'Packages & Wallets'],
            ['id' => 'vouchers', 'name' => 'Gift Vouchers'],
        ],
    ],
    [
        'title' => 'HR & Attendance',
        'icon' => 'fa-user-clock',
        'desc' => 'Integrated HR console with mobile ID/PIN & face scan attendance.',
        'items' => [
            ['id' => 'employees', 'name' => 'Staff Directory'],
            ['id' => 'attendance', 'name' => 'HR Attendance & Face Check-In'],
            ['id' => 'shifts', 'name' => 'Shifts Management'],
            ['id' => 'staff_roster', 'name' => 'Staff Roster'],
            ['id' => 'leave_requests', 'name' => 'Leave Requests'],
        ],
    ],
    [
        'title' => 'Inventory & Finance',
        'icon' => 'fa-boxes-stacked',
        'desc' => 'Track retail & backbar stock, suppliers, POs & daily expenses.',
        'items' => [
            ['id' => 'stock', 'name' => 'Stock & Consumption'],
            ['id' => 'inventory_masters', 'name' => 'Inventory Masters'],
            ['id' => 'purchases', 'name' => 'Purchase Orders'],
            ['id' => 'suppliers', 'name' => 'Suppliers'],
            ['id' => 'expenses', 'name' => 'Expense Tracker'],
        ],
    ],
    [
        'title' => 'Reports & GST',
        'icon' => 'fa-chart-line',
        'desc' => 'Sales analytics, staff performance & GST-ready export sheets.',
        'items' => [
            ['id' => 'reports', 'name' => 'Reports Suite'],
            ['id' => 'sales_reports', 'name' => 'Detailed Sales'],
            ['id' => 'employee_reports', 'name' => 'Employee Sales'],
            ['id' => 'tax_breakup_report', 'name' => 'GST Tax Breakup'],
            ['id' => 'hsn_report', 'name' => 'HSN GSTR-1 Summary'],
        ],
    ],
    [
        'title' => 'Care & Administration',
        'icon' => 'fa-shield-halved',
        'desc' => 'Ticketing, feedback analytics, bulk CSV import & role control.',
        'items' => [
            ['id' => 'tickets', 'name' => 'Support Tickets'],
            ['id' => 'feedback_reports', 'name' => 'Feedback Analytics'],
            ['id' => 'import_data', 'name' => 'Excel / CSV Import'],
            ['id' => 'outlets', 'name' => 'Multi-Outlet Control'],
            ['id' => 'users', 'name' => 'Users & Role Access'],
        ],
    ],
];

$activeModCount = 0;
foreach ($moduleGroups as $g) {
    foreach ($g['items'] as $it) {
        if ($isModOn($it['id'])) $activeModCount++;
    }
}

$esc = fn($v): string => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title><?= $esc($cmsSeo['meta_title'] ?: ($companyName . ' — Luxury Salon, Spa & Smart ERP')) ?></title>
  <meta name="description" content="<?= $esc($cmsSeo['meta_description'] ?: ('Explore ' . $companyName . ' services, packages, online appointment booking, and branches.')) ?>">
  <meta name="theme-color" id="meta-theme-color" content="<?= $esc($defaultMode === 'dark' ? $bgDark : $bgLight) ?>">
  <script>
    (function () {
      var defMode = <?= json_encode($defaultMode) ?>;
      var allowToggle = <?= $allowToggle ? 'true' : 'false' ?>;
      var isPreview = <?= $isPreview ? 'true' : 'false' ?>;
      var stored = localStorage.getItem('theme');
      var t = (allowToggle && !isPreview && (stored === 'dark' || stored === 'light')) ? stored : defMode;
      document.documentElement.setAttribute('data-theme', t);
    })();
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=<?= $googleFontsQ ?>&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    :root {
      --primary: <?= $esc($primaryColor) ?>;
      --primary-hover: <?= $esc($primaryColor) ?>;
      --accent: <?= $esc($primaryColor) ?>;
      --gold: <?= $esc($goldColor) ?>;
      --grad: linear-gradient(135deg, <?= $esc($goldColor) ?> 0%, <?= $esc($primaryColor) ?> 100%);
      --bg: <?= $esc($bgLight) ?>;
      --surface: <?= $esc($surfaceLight) ?>;
      --surface2: #f1ede4;
      --nav-bg: rgba(255, 255, 255, 0.90);
      --text: #18181b;
      --muted: #6b7280;
      --border: #e5dfd3;
      --shadow: 0 10px 30px rgba(24, 24, 27, 0.06);
      --shadow-lg: 0 20px 50px rgba(24, 24, 27, 0.10);
      --green-bg: rgba(22, 163, 74, 0.12);
      --green-text: #15803d;
      --muted-bg: rgba(107, 114, 128, 0.12);
      --hero-overlay: linear-gradient(135deg, rgba(16, 17, 22, 0.84) 0%, rgba(16, 17, 22, 0.62) 60%, rgba(184, 134, 11, 0.35) 100%);
      --font-heading: '<?= $esc($headingFont) ?>', serif;
      --font-body: '<?= $esc($bodyFont) ?>', -apple-system, sans-serif;
    }
    [data-theme="dark"] {
      --accent: <?= $esc($goldColor) ?>;
      --bg: <?= $esc($bgDark) ?>;
      --surface: <?= $esc($surfaceDark) ?>;
      --surface2: #1c202b;
      --nav-bg: rgba(21, 24, 33, 0.90);
      --text: #f3f4f6;
      --muted: #9ca3af;
      --border: #262b38;
      --shadow: 0 12px 32px rgba(0, 0, 0, 0.35);
      --shadow-lg: 0 24px 60px rgba(0, 0, 0, 0.50);
      --green-bg: rgba(22, 163, 74, 0.18);
      --green-text: #4ade80;
      --muted-bg: rgba(156, 163, 175, 0.16);
      --hero-overlay: linear-gradient(135deg, rgba(8, 10, 15, 0.88) 0%, rgba(12, 14, 19, 0.72) 60%, rgba(184, 134, 11, 0.28) 100%);
    }

    * { box-sizing: border-box; margin: 0; padding: 0; }
    html { scroll-behavior: smooth; }
    body {
      font-family: var(--font-body);
      background: var(--bg);
      color: var(--text);
      line-height: 1.55;
      transition: background-color .2s ease, color .2s ease;
    }
    h1, h2, .brand-name { font-family: var(--font-heading); }
    a { color: inherit; }
    .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }

    /* Navbar */
    .navbar {
      position: sticky; top: 0; z-index: 60;
      background: var(--nav-bg);
      backdrop-filter: blur(12px);
      border-bottom: 1px solid var(--border);
    }
    .nav-inner {
      height: 66px; display: flex; align-items: center; justify-content: space-between; gap: 16px;
    }
    .brand { display: flex; align-items: center; gap: 10px; text-decoration: none; flex-shrink: 0; }
    .brand-mark {
      width: 38px; height: 38px; border-radius: 11px; background: var(--grad);
      color: #fff; display: flex; align-items: center; justify-content: center;
      overflow: hidden; font-size: 16px; box-shadow: 0 4px 14px rgba(184, 134, 11, 0.28);
    }
    .brand-mark img { width: 100%; height: 100%; object-fit: cover; }
    .brand-name { font-family: 'Cormorant Garamond', serif; font-size: 23px; font-weight: 700; line-height: 1; }
    .brand-tag { font-size: 9px; letter-spacing: 1.6px; text-transform: uppercase; color: var(--accent); font-weight: 700; display: block; margin-top: 2px; }

    .nav-links { display: flex; align-items: center; gap: 22px; }
    .nav-links a {
      text-decoration: none; font-size: 13.5px; font-weight: 600; color: var(--muted);
      transition: color .15s;
    }
    .nav-links a:hover { color: var(--accent); }

    .nav-actions { display: flex; align-items: center; gap: 8px; }
    .btn {
      display: inline-flex; align-items: center; justify-content: center; gap: 7px;
      padding: 10px 18px; border-radius: 10px; font-family: inherit; font-size: 13.5px;
      font-weight: 700; text-decoration: none; border: 1px solid transparent;
      cursor: pointer; transition: transform .15s, box-shadow .2s, background-color .18s;
      white-space: nowrap;
    }
    .btn:active { transform: scale(.98); }
    .btn-gold { background: var(--grad); color: #fff; box-shadow: 0 6px 18px rgba(184, 134, 11, 0.26); }
    .btn-gold:hover { box-shadow: 0 10px 24px rgba(184, 134, 11, 0.36); }
    .btn-outline { background: var(--surface); color: var(--text); border-color: var(--border); }
    .btn-outline:hover { border-color: var(--accent); color: var(--accent); }
    .btn-ghost-light { background: rgba(255,255,255,0.12); color: #fff; border-color: rgba(255,255,255,0.28); backdrop-filter: blur(6px); }
    .btn-ghost-light:hover { background: rgba(255,255,255,0.22); }
    .btn-sm { padding: 7px 13px; font-size: 12.5px; border-radius: 8px; }
    .icon-btn {
      width: 36px; height: 36px; padding: 0; border-radius: 10px;
      border: 1px solid var(--border); background: var(--surface); color: var(--accent);
      display: inline-flex; align-items: center; justify-content: center; cursor: pointer;
    }
    .mob-menu-btn { display: none; }
    .mob-drawer {
      display: none; background: var(--surface); border-top: 1px solid var(--border);
      padding: 12px 20px 18px; flex-direction: column; gap: 10px;
    }
    .mob-drawer.open { display: flex; }
    .mob-drawer a { text-decoration: none; font-size: 14px; font-weight: 600; padding: 6px 0; color: var(--text); }

    /* Hero */
    .hero {
      position: relative;
      background-image: var(--hero-overlay), url('<?= $esc($heroBg) ?>');
      background-size: cover; background-position: center;
      color: #fff;
      padding: 84px 0 68px;
      overflow: hidden;
    }
    .hero-grid { display: grid; grid-template-columns: 1.25fr 0.75fr; gap: 40px; align-items: center; }
    .hero-badge {
      display: inline-flex; align-items: center; gap: 8px;
      padding: 6px 14px; border-radius: 999px;
      background: rgba(212, 175, 55, 0.20); border: 1px solid rgba(212, 175, 55, 0.48);
      color: #f6e095; font-size: 11.5px; font-weight: 700; letter-spacing: .8px; text-transform: uppercase;
      margin-bottom: 18px;
    }
    .hero h1 {
      font-family: 'Cormorant Garamond', serif;
      font-size: clamp(38px, 5vw, 60px); line-height: 1.05; font-weight: 700;
      margin-bottom: 16px; letter-spacing: -0.5px;
    }
    .hero h1 span { color: #e8c766; }
    .hero-lead { font-size: 16px; color: rgba(255,255,255,0.84); max-width: 580px; margin-bottom: 28px; }
    .hero-ctas { display: flex; flex-wrap: wrap; gap: 12px; }
    .hero-stats {
      background: rgba(15, 18, 25, 0.56); backdrop-filter: blur(12px);
      border: 1px solid rgba(255,255,255,0.18); border-radius: 20px;
      padding: 24px; display: grid; grid-template-columns: 1fr 1fr; gap: 18px;
    }
    .hstat { padding: 12px; border-radius: 12px; background: rgba(255,255,255,0.06); }
    .hstat strong { display: block; font-size: 28px; font-weight: 800; color: #f2d379; line-height: 1.1; }
    .hstat span { font-size: 11.5px; color: rgba(255,255,255,0.78); font-weight: 600; }

    /* Sections */
    .section { padding: 68px 0; }
    .section-alt { background: var(--surface2); border-top: 1px solid var(--border); border-bottom: 1px solid var(--border); }
    .sec-head { text-align: center; max-width: 680px; margin: 0 auto 36px; }
    .sec-eyebrow {
      display: inline-block; font-size: 11px; font-weight: 800; letter-spacing: 1.6px;
      text-transform: uppercase; color: var(--accent); margin-bottom: 8px;
    }
    .sec-head h2 {
      font-family: 'Cormorant Garamond', serif; font-size: clamp(30px, 3.6vw, 42px);
      font-weight: 700; line-height: 1.1; margin-bottom: 10px;
    }
    .sec-head p { font-size: 14.5px; color: var(--muted); }

    /* Cards & Grids */
    .grid-4 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px; }
    .grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 18px; }
    .grid-2 { display: grid; grid-template-columns: repeat(2, 1fr); gap: 18px; }

    .card {
      background: var(--surface); border: 1px solid var(--border); border-radius: 16px;
      padding: 22px; box-shadow: var(--shadow);
      display: flex; flex-direction: column; gap: 10px;
      transition: transform .18s ease, border-color .18s ease, box-shadow .18s ease;
    }
    .card:hover { transform: translateY(-3px); border-color: rgba(184, 134, 11, 0.45); box-shadow: var(--shadow-lg); }
    .card-icon {
      width: 44px; height: 44px; border-radius: 12px;
      background: rgba(184, 134, 11, 0.12); color: var(--accent);
      display: flex; align-items: center; justify-content: center; font-size: 18px;
    }
    .card h3 { font-size: 16.5px; font-weight: 700; line-height: 1.25; }
    .card p { font-size: 13px; color: var(--muted); flex: 1; }
    .card-foot { margin-top: 6px; padding-top: 12px; border-top: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; gap: 10px; }

    /* Filter Pills */
    .filter-pills { display: flex; flex-wrap: wrap; justify-content: center; gap: 8px; margin-bottom: 28px; }
    .pill {
      padding: 8px 16px; border-radius: 999px; border: 1px solid var(--border);
      background: var(--surface); color: var(--muted); font-family: inherit;
      font-size: 13px; font-weight: 600; cursor: pointer; transition: all .15s;
    }
    .pill:hover { border-color: var(--accent); color: var(--accent); }
    .pill.active { background: var(--grad); color: #fff; border-color: transparent; }

    /* Service cards */
    .svc-cat {
      font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .6px;
      color: var(--accent); background: rgba(184, 134, 11, 0.10);
      padding: 3px 9px; border-radius: 999px; display: inline-block; width: fit-content;
    }
    .svc-price { font-size: 20px; font-weight: 800; color: var(--text); }
    .svc-meta { font-size: 12px; color: var(--muted); display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }

    /* Package cards */
    .pkg-card { position: relative; overflow: hidden; }
    .pkg-price { font-size: 26px; font-weight: 800; color: var(--accent); }
    .pkg-tag {
      font-size: 10px; font-weight: 800; letter-spacing: .8px; text-transform: uppercase;
      padding: 3px 8px; border-radius: 999px; background: var(--green-bg); color: var(--green-text); width: fit-content;
    }

    /* Module Cards */
    .mod-list { list-style: none; display: flex; flex-direction: column; gap: 7px; margin-top: 4px; }
    .mod-list li {
      display: flex; align-items: center; justify-content: space-between; gap: 8px;
      font-size: 13px; padding: 6px 10px; border-radius: 8px; background: var(--surface2);
    }
    .mod-badge {
      font-size: 10px; font-weight: 700; padding: 2px 7px; border-radius: 999px;
      text-transform: uppercase; flex-shrink: 0;
    }
    .mod-on { background: var(--green-bg); color: var(--green-text); }
    .mod-off { background: var(--muted-bg); color: var(--muted); }

    /* Login Portals */
    .login-card .role-tag {
      font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .7px;
      color: var(--accent);
    }
    .login-meta {
      font-size: 12px; background: var(--surface2); border-radius: 10px;
      padding: 10px 12px; display: flex; flex-direction: column; gap: 4px; color: var(--muted);
    }
    .login-meta strong { color: var(--text); }
    .login-note {
      margin-top: 22px; padding: 14px 18px; border-radius: 12px;
      background: var(--surface); border: 1px dashed var(--border);
      font-size: 13px; color: var(--muted); text-align: center;
    }

    /* Footer */
    .footer {
      background: #0e1015; color: #d1d5db; padding: 52px 0 28px;
      border-top: 1px solid #232734;
    }
    .footer-grid { display: grid; grid-template-columns: 1.4fr 1fr 1fr 1fr; gap: 28px; margin-bottom: 34px; }
    .footer h4 { font-size: 13px; text-transform: uppercase; letter-spacing: 1px; color: #e8c766; margin-bottom: 12px; }
    .footer ul { list-style: none; display: flex; flex-direction: column; gap: 8px; }
    .footer ul a { text-decoration: none; font-size: 13px; color: #9ca3af; transition: color .15s; }
    .footer ul a:hover { color: #fff; }
    .footer-bottom {
      padding-top: 20px; border-top: 1px solid #232734;
      display: flex; align-items: center; justify-content: space-between; gap: 12px;
      font-size: 12px; color: #9ca3af; flex-wrap: wrap;
    }

    @media (max-width: 1024px) {
      .grid-4 { grid-template-columns: repeat(2, 1fr); }
      .grid-3 { grid-template-columns: repeat(2, 1fr); }
      .hero-grid { grid-template-columns: 1fr; }
      .footer-grid { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 780px) {
      .nav-links, .nav-hide-mob { display: none; }
      .mob-menu-btn { display: inline-flex; }
      .hero { padding: 58px 0 46px; }
      .section { padding: 48px 0; }
      .grid-4, .grid-3, .grid-2, .footer-grid, .about-grid { grid-template-columns: 1fr; }
    }

    /* CMS Extra Sections */
    .about-grid { display: grid; grid-template-columns: 1.1fr 0.9fr; gap: 36px; align-items: center; }
    .about-img-wrap { border-radius: 20px; overflow: hidden; border: 1px solid var(--border); box-shadow: var(--shadow-lg); background: var(--surface2); }
    .about-img-wrap img { width: 100%; height: 360px; object-fit: cover; display: block; }
    .about-highlights { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; margin-top: 22px; }
    @media (max-width: 780px) { .about-highlights { grid-template-columns: 1fr; } }
    .gallery-photo { position: relative; border-radius: 16px; overflow: hidden; border: 1px solid var(--border); background: var(--surface); box-shadow: var(--shadow); }
    .gallery-photo img { width: 100%; height: 240px; object-fit: cover; display: block; transition: transform .35s ease; }
    .gallery-photo:hover img { transform: scale(1.04); }
    .gallery-cap { padding: 12px 14px; display: flex; align-items: center; justify-content: space-between; gap: 8px; }
    .stars { color: #f59e0b; font-size: 13px; letter-spacing: 2px; }
    .faq-list { max-width: 820px; margin: 0 auto; display: flex; flex-direction: column; gap: 12px; }
    .faq-item { border: 1px solid var(--border); border-radius: 14px; background: var(--surface); padding: 16px 20px; }
    .faq-item summary { font-weight: 700; font-size: 15px; cursor: pointer; list-style: none; display: flex; align-items: center; justify-content: space-between; gap: 12px; }
    .faq-item summary::-webkit-details-marker { display: none; }
    .faq-item p { margin-top: 10px; font-size: 13.5px; color: var(--muted); line-height: 1.6; }
    .social-row { display: flex; gap: 10px; margin-top: 14px; }
    .social-btn { width: 34px; height: 34px; border-radius: 9px; border: 1px solid #2b3040; display: inline-flex; align-items: center; justify-content: center; color: #d1d5db; text-decoration: none; transition: all .15s; }
    .social-btn:hover { background: var(--primary); border-color: var(--primary); color: #fff; }
    .wa-float { position: fixed; right: 20px; bottom: 84px; z-index: 55; width: 52px; height: 52px; border-radius: 50%; background: #25d366; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 26px; box-shadow: 0 8px 24px rgba(37,211,102,.35); text-decoration: none; transition: transform .15s; }
    .wa-float:hover { transform: scale(1.07); }
    <?= $cmsSeo['custom_css'] ?? '' ?>
  </style>
</head>
<body>
  <!-- Sticky Navbar -->
  <header class="navbar">
    <div class="container nav-inner">
      <a href="website.php" class="brand">
        <div class="brand-mark">
          <?php if ($logoSrc): ?>
            <img src="<?= $esc($logoSrc) ?>" alt="<?= $esc($companyName) ?>">
          <?php else: ?>
            <i class="fas fa-spa"></i>
          <?php endif; ?>
        </div>
        <div>
          <span class="brand-name"><?= $esc($companyName) ?></span>
          <span class="brand-tag"><?= $esc($cmsBrand['brand_tagline'] ?? 'Salon · Spa · ERP') ?></span>
        </div>
      </a>

      <?php
        $navMap = [
          'about'        => ['label' => 'About',       'href' => '#about'],
          'services'     => ['label' => 'Services',    'href' => '#services'],
          'packages'     => ['label' => 'Packages',    'href' => '#packages', 'cond' => !empty($packages)],
          'gallery'      => ['label' => 'Gallery',     'href' => '#gallery',  'cond' => !empty($cms['gallery']) || !empty($cmsEnabled['gallery'])],
          'testimonials' => ['label' => 'Reviews',     'href' => '#testimonials', 'cond' => !empty($cms['testimonials'])],
          'portals'      => ['label' => 'Portals',     'href' => '#portals'],
          'branches'     => ['label' => 'Branches',    'href' => '#branches', 'cond' => !empty($outlets)],
          'faq'          => ['label' => 'FAQ',         'href' => '#faq',      'cond' => !empty($cms['faqs'])],
          'modules'      => ['label' => 'Modules',     'href' => '#modules'],
          'logins'       => ['label' => 'Logins',      'href' => '#logins'],
        ];
        $activeNavs = [];
        foreach ($cmsOrder as $sk) {
            if (!empty($cmsEnabled[$sk]) && isset($navMap[$sk])) {
                if (isset($navMap[$sk]['cond']) && !$navMap[$sk]['cond']) continue;
                $activeNavs[] = $navMap[$sk];
            }
        }
      ?>
      <nav class="nav-links" aria-label="Main navigation">
        <?php foreach (array_slice($activeNavs, 0, 6) as $nv): ?>
          <a href="<?= $esc($nv['href']) ?>"><?= $esc($nv['label']) ?></a>
        <?php endforeach; ?>
      </nav>

      <div class="nav-actions">
        <?php if ($allowToggle): ?>
        <button type="button" class="icon-btn" id="theme-toggle" onclick="toggleTheme()" aria-label="Toggle light or dark mode" title="Light / Dark Mode">
          <i class="fas fa-moon" id="theme-icon"></i>
        </button>
        <?php endif; ?>
        <a href="<?= $esc($cmsHero['cta_primary_url'] ?? 'online_booking.php') ?>" class="btn btn-gold btn-sm nav-hide-mob"><i class="fas fa-calendar-check"></i> <?= $esc($cmsHero['cta_primary_text'] ?? 'Book Now') ?></a>
        <?php if (!empty($cmsEnabled['logins'])): ?>
          <a href="login.php" class="btn btn-outline btn-sm nav-hide-mob"><i class="fas fa-right-to-bracket"></i> Login</a>
        <?php endif; ?>
        <button type="button" class="icon-btn mob-menu-btn" onclick="document.getElementById('mob-drawer').classList.toggle('open')" aria-label="Open menu">
          <i class="fas fa-bars"></i>
        </button>
      </div>
    </div>
    <div class="mob-drawer" id="mob-drawer">
      <?php foreach ($activeNavs as $nv): ?>
        <a href="<?= $esc($nv['href']) ?>" onclick="closeDrawer()"><?= $esc($nv['label']) ?></a>
      <?php endforeach; ?>
      <div style="display:flex;gap:8px;margin-top:6px">
        <a href="<?= $esc($cmsHero['cta_primary_url'] ?? 'online_booking.php') ?>" class="btn btn-gold btn-sm" style="flex:1"><?= $esc($cmsHero['cta_primary_text'] ?? 'Book Now') ?></a>
        <?php if (!empty($cmsEnabled['logins'])): ?>
          <a href="login.php" class="btn btn-outline btn-sm" style="flex:1">Login</a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <!-- Hero -->
  <section class="hero">
    <div class="container hero-grid">
      <div>
        <?php if (!empty($cmsHero['badge_text'])): ?>
          <div class="hero-badge"><i class="fas fa-sparkles"></i> <?= $esc($cmsHero['badge_text']) ?></div>
        <?php endif; ?>
        <h1><?= $esc($cmsHero['headline_line1'] ?? 'Elevate Every Visit.') ?><br><span><?= $esc($cmsHero['headline_accent'] ?? 'Feel Your Best.') ?></span></h1>
        <p class="hero-lead"><?= $esc($cmsHero['lead_text'] ?? '') ?></p>
        <div class="hero-ctas">
          <?php if (!empty($cmsHero['cta_primary_text'])): ?>
            <a href="<?= $esc($cmsHero['cta_primary_url'] ?? 'online_booking.php') ?>" class="btn btn-gold"><i class="fas fa-calendar-plus"></i> <?= $esc($cmsHero['cta_primary_text']) ?></a>
          <?php endif; ?>
          <?php if (!empty($cmsHero['cta_sec_text'])): ?>
            <a href="<?= $esc($cmsHero['cta_sec_url'] ?? '#services') ?>" class="btn btn-ghost-light"><i class="fas fa-scissors"></i> <?= $esc($cmsHero['cta_sec_text']) ?></a>
          <?php endif; ?>
          <?php if (!empty($cmsEnabled['logins'])): ?>
            <a href="#logins" class="btn btn-ghost-light"><i class="fas fa-key"></i> Portal Logins</a>
          <?php endif; ?>
        </div>
      </div>

      <?php if (($cmsHero['show_stats'] ?? true) !== false): ?>
      <div class="hero-stats">
        <div class="hstat"><strong><?= count($services) ?>+</strong><span>Active Services</span></div>
        <div class="hstat"><strong><?= count($outlets) ?></strong><span>Studio Branches</span></div>
        <div class="hstat"><strong><?= $activeModCount ?></strong><span>Active ERP Modules</span></div>
        <div class="hstat"><strong>24/7</strong><span>Online Booking</span></div>
      </div>
      <?php endif; ?>
    </div>
  </section>

  <?php
  $secIndex = 0;
  $secAlt = static function () use (&$secIndex): string {
      return ($secIndex++ % 2 === 1) ? 'section-alt' : '';
  };
  foreach ($cmsOrder as $secKey):
      if (empty($cmsEnabled[$secKey]) && $secKey !== 'gallery') continue;
      if ($secKey === 'about'):
  ?>
  <!-- About Us -->
  <section class="section <?= $secAlt() ?>" id="about">
    <div class="container">
      <div class="about-grid">
        <div>
          <span class="sec-eyebrow"><?= $esc($cmsAbout['eyebrow'] ?? 'Our Story') ?></span>
          <h2 style="font-size:clamp(28px,3.5vw,40px);margin:10px 0 8px"><?= $esc($cmsAbout['title'] ?? ('Welcome to ' . $companyName)) ?></h2>
          <?php if (!empty($cmsAbout['subtitle'])): ?>
            <p style="font-weight:600;color:var(--accent);margin-bottom:12px"><?= $esc($cmsAbout['subtitle']) ?></p>
          <?php endif; ?>
          <p style="color:var(--muted);font-size:15px;line-height:1.7"><?= nl2br($esc($cmsAbout['description'] ?? '')) ?></p>
          <?php if (!empty($cmsAbout['highlights'])): ?>
            <div class="about-highlights">
              <?php foreach ($cmsAbout['highlights'] as $hl): ?>
                <div class="card" style="padding:16px">
                  <div class="card-icon" style="width:36px;height:36px;font-size:15px"><i class="fas <?= $esc($hl['icon'] ?? 'fa-star') ?>"></i></div>
                  <h3 style="font-size:14px"><?= $esc($hl['title'] ?? '') ?></h3>
                  <p style="font-size:12px"><?= $esc($hl['text'] ?? '') ?></p>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
        <div class="about-img-wrap">
          <?php $aboutImg = !empty($cmsAbout['image']) ? (APP_BASE . ltrim($cmsAbout['image'], '/')) : $heroBg; ?>
          <img src="<?= $esc($aboutImg) ?>" alt="<?= $esc($companyName) ?>">
        </div>
      </div>
    </div>
  </section>

  <?php elseif ($secKey === 'gallery' && !empty($cms['gallery'])): ?>
  <!-- Lookbook Gallery -->
  <section class="section <?= $secAlt() ?>" id="gallery">
    <div class="container">
      <div class="sec-head">
        <span class="sec-eyebrow"><?= $esc($cmsTitles['gallery_eyebrow'] ?? 'Lookbook') ?></span>
        <h2><?= $esc($cmsTitles['gallery_title'] ?? 'Inside Our Studio') ?></h2>
        <p><?= $esc($cmsTitles['gallery_subtitle'] ?? '') ?></p>
      </div>
      <div class="grid-3">
        <?php foreach ($cms['gallery'] as $gItem): ?>
          <div class="gallery-photo">
            <img src="<?= $esc(APP_BASE . ltrim($gItem['image'] ?? '', '/')) ?>" alt="<?= $esc($gItem['caption'] ?? 'Gallery') ?>">
            <div class="gallery-cap">
              <strong style="font-size:13.5px"><?= $esc($gItem['caption'] ?? '') ?></strong>
              <?php if (!empty($gItem['tag'])): ?>
                <span class="svc-cat"><?= $esc($gItem['tag']) ?></span>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <?php elseif ($secKey === 'testimonials' && !empty($cms['testimonials'])): ?>
  <!-- Testimonials -->
  <section class="section <?= $secAlt() ?>" id="testimonials">
    <div class="container">
      <div class="sec-head">
        <span class="sec-eyebrow"><?= $esc($cmsTitles['testimonials_eyebrow'] ?? 'Client Love') ?></span>
        <h2><?= $esc($cmsTitles['testimonials_title'] ?? 'What Our Guests Say') ?></h2>
        <p><?= $esc($cmsTitles['testimonials_subtitle'] ?? '') ?></p>
      </div>
      <div class="grid-3">
        <?php foreach ($cms['testimonials'] as $tm): $stars = max(1, min(5, (int)($tm['rating'] ?? 5))); ?>
          <div class="card">
            <div class="stars"><?= str_repeat('★', $stars) . str_repeat('☆', 5 - $stars) ?></div>
            <p style="font-size:14px;color:var(--text);font-style:italic">"<?= $esc($tm['quote'] ?? '') ?>"</p>
            <div class="card-foot">
              <div>
                <strong style="font-size:13.5px;display:block"><?= $esc($tm['name'] ?? '') ?></strong>
                <span style="font-size:11.5px;color:var(--muted)"><?= $esc($tm['role'] ?? 'Guest') ?></span>
              </div>
              <i class="fas fa-quote-right" style="color:var(--accent);opacity:.45;font-size:18px"></i>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <?php elseif ($secKey === 'faq' && !empty($cms['faqs'])): ?>
  <!-- FAQ -->
  <section class="section <?= $secAlt() ?>" id="faq">
    <div class="container">
      <div class="sec-head">
        <span class="sec-eyebrow"><?= $esc($cmsTitles['faq_eyebrow'] ?? 'Need Answers?') ?></span>
        <h2><?= $esc($cmsTitles['faq_title'] ?? 'Frequently Asked Questions') ?></h2>
        <p><?= $esc($cmsTitles['faq_subtitle'] ?? '') ?></p>
      </div>
      <div class="faq-list">
        <?php foreach ($cms['faqs'] as $fq): ?>
          <details class="faq-item">
            <summary>
              <span><?= $esc($fq['question'] ?? '') ?></span>
              <i class="fas fa-chevron-down" style="color:var(--accent);font-size:12px"></i>
            </summary>
            <p><?= nl2br($esc($fq['answer'] ?? '')) ?></p>
          </details>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <?php elseif ($secKey === 'portals'): ?>
  <!-- 1. Public Portals (No Login Required) -->
  <section class="section <?= $secAlt() ?>" id="portals">
    <div class="container">
      <div class="sec-head">
        <span class="sec-eyebrow">No Login Required</span>
        <h2>Customer Public Portals</h2>
        <p>Quick self-service links for guests — book your visit, check booking status, raise support tickets, or share feedback.</p>
      </div>
      <div class="grid-4">
        <div class="card">
          <div class="card-icon"><i class="fas fa-calendar-check"></i></div>
          <h3>Online Self-Booking</h3>
          <p>Pick your branch, services, preferred stylist, and slot — or check your existing appointment anytime.</p>
          <div class="card-foot">
            <span style="font-size:11px;color:var(--muted);font-weight:600">Guest Portal</span>
            <a href="online_booking.php" class="btn btn-gold btn-sm">Book Now <i class="fas fa-arrow-right"></i></a>
          </div>
        </div>
        <div class="card">
          <div class="card-icon"><i class="fas fa-headset"></i></div>
          <h3>Support Ticket Form</h3>
          <p>Need help with a booking, invoice, or package? Submit a ticket directly to our support team.</p>
          <div class="card-foot">
            <span style="font-size:11px;color:var(--muted);font-weight:600">Helpdesk</span>
            <a href="support/ticket.php" class="btn btn-outline btn-sm">Raise Ticket <i class="fas fa-arrow-right"></i></a>
          </div>
        </div>
        <div class="card">
          <div class="card-icon"><i class="fas fa-magnifying-glass"></i></div>
          <h3>Track Ticket</h3>
          <p>View live ticket status, team replies, and post follow-up comments using your ticket tracking link.</p>
          <div class="card-foot">
            <span style="font-size:11px;color:var(--muted);font-weight:600">Status Check</span>
            <a href="support/ticket_view.php" class="btn btn-outline btn-sm">Track Now <i class="fas fa-arrow-right"></i></a>
          </div>
        </div>
        <div class="card">
          <div class="card-icon"><i class="fas fa-star"></i></div>
          <h3>Customer Feedback</h3>
          <p>Rate your stylist, treatment quality, and share suggestions using the link sent on your bill.</p>
          <div class="card-foot">
            <span style="font-size:11px;color:var(--muted);font-weight:600">Reviews</span>
            <a href="feedback.php" class="btn btn-outline btn-sm">Give Feedback <i class="fas fa-arrow-right"></i></a>
          </div>
        </div>
      </div>
    </div>
  </section>

  <?php elseif ($secKey === 'services'): ?>
  <!-- 2. Live Services Menu -->
  <section class="section <?= $secAlt() ?>" id="services">
    <div class="container">
      <div class="sec-head">
        <span class="sec-eyebrow"><?= $esc($cmsTitles['services_eyebrow'] ?? 'Signature Menu') ?></span>
        <h2><?= $esc($cmsTitles['services_title'] ?? 'Our Services & Treatments') ?></h2>
        <p><?= $esc($cmsTitles['services_subtitle'] ?? 'Live service menu synced directly with our salon ERP — filter by category and book your slot instantly.') ?></p>
      </div>

      <div class="filter-pills" id="svc-filters">
        <button type="button" class="pill active" onclick="filterServices('all', this)">All Services (<?= count($services) ?>)</button>
        <?php foreach ($categories as $c): ?>
          <button type="button" class="pill" onclick="filterServices('<?= (int)$c['CAT_ID'] ?>', this)"><?= $esc($c['CAT_NAME']) ?></button>
        <?php endforeach; ?>
      </div>

      <?php if (!$services): ?>
        <div class="card" style="text-align:center;color:var(--muted)">No services available right now.</div>
      <?php else: ?>
        <div class="grid-3" id="svc-grid">
          <?php foreach ($services as $s): ?>
            <div class="card svc-card" data-cat="<?= (int)$s['CAT_ID'] ?>">
              <span class="svc-cat"><?= $esc($s['CAT_NAME']) ?></span>
              <h3><?= $esc($s['SERVICE_NAME']) ?></h3>
              <p><?= $esc($s['DESCRIPTION'] ?: 'Performed by our certified salon specialists with premium products.') ?></p>
              <div class="svc-meta">
                <span><i class="far fa-clock"></i> <?= (int)$s['DURATION_MINS'] ?> mins</span>
                <?php if (!empty($s['GENDER_FOR']) && $s['GENDER_FOR'] !== 'both'): ?>
                  <span><i class="fas fa-user"></i> <?= $esc(ucfirst($s['GENDER_FOR'])) ?></span>
                <?php else: ?>
                  <span><i class="fas fa-users"></i> Unisex</span>
                <?php endif; ?>
              </div>
              <div class="card-foot">
                <span class="svc-price"><?= $esc($currency) ?><?= number_format((float)$s['PRICE'], 0) ?></span>
                <a href="online_booking.php" class="btn btn-gold btn-sm">Book</a>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <?php elseif ($secKey === 'packages' && $packages): ?>
  <!-- 3. Packages & Memberships -->
  <section class="section <?= $secAlt() ?>" id="packages">
    <div class="container">
      <div class="sec-head">
        <span class="sec-eyebrow"><?= $esc($cmsTitles['packages_eyebrow'] ?? 'Value & Loyalty') ?></span>
        <h2><?= $esc($cmsTitles['packages_title'] ?? 'Packages & Prepaid Wallets') ?></h2>
        <p><?= $esc($cmsTitles['packages_subtitle'] ?? 'Save more on regular visits with flexible salon wallets and curated care packages.') ?></p>
      </div>
      <div class="grid-4">
        <?php foreach ($packages as $p): ?>
          <div class="card pkg-card">
            <span class="pkg-tag"><?= $esc($p['type'] ?: 'Package') ?></span>
            <h3><?= $esc($p['name']) ?></h3>
            <div class="pkg-price"><?= $esc($currency) ?><?= number_format((float)$p['price'], 0) ?></div>
            <p>
              <?php if ((float)$p['wallet_value'] > 0): ?>
                Get <strong><?= $esc($currency) ?><?= number_format((float)$p['wallet_value'], 0) ?></strong> wallet value
              <?php elseif ((float)$p['discount_percent'] > 0): ?>
                Save <strong><?= (float)$p['discount_percent'] ?>%</strong> on eligible services
              <?php else: ?>
                Curated salon & spa value bundle
              <?php endif; ?>
              <?php if ((int)$p['validity_days'] > 0): ?>
                · Valid <?= (int)$p['validity_days'] ?> days
              <?php endif; ?>
            </p>
            <div class="card-foot">
              <span style="font-size:11.5px;color:var(--muted)">Available at reception</span>
              <a href="online_booking.php" class="btn btn-outline btn-sm">Book Visit</a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <?php elseif ($secKey === 'modules'): ?>
  <!-- 4. All ERP Modules & Features -->
  <section class="section <?= $secAlt() ?>" id="modules">
    <div class="container">
      <div class="sec-head">
        <span class="sec-eyebrow">Modular Software Platform</span>
        <h2>Complete Salon ERP Modules</h2>
        <p>Turn modules On or Off anytime via Business Modes — showing live enabled status for this studio.</p>
      </div>
      <div class="grid-3">
        <?php foreach ($moduleGroups as $g): ?>
          <div class="card">
            <div style="display:flex;align-items:center;gap:12px">
              <div class="card-icon"><i class="fas <?= $esc($g['icon']) ?>"></i></div>
              <div>
                <h3><?= $esc($g['title']) ?></h3>
              </div>
            </div>
            <p style="flex:0"><?= $esc($g['desc']) ?></p>
            <ul class="mod-list">
              <?php foreach ($g['items'] as $it): $on = $isModOn($it['id']); ?>
                <li>
                  <span><?= $esc($it['name']) ?></span>
                  <span class="mod-badge <?= $on ? 'mod-on' : 'mod-off' ?>"><?= $on ? 'On' : 'Off' ?></span>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <?php elseif ($secKey === 'logins'): ?>
  <!-- 5. All Login Portals with Role Details -->
  <section class="section <?= $secAlt() ?>" id="logins">
    <div class="container">
      <div class="sec-head">
        <span class="sec-eyebrow">Team & Admin Access</span>
        <h2>All Login Portals & Roles</h2>
        <p>Choose the right workspace for your role — sign in using your Username, Mobile Number, Employee Code, or Face Scan.</p>
      </div>

      <div class="grid-3">
        <div class="card login-card">
          <div class="card-icon"><i class="fas fa-crown"></i></div>
          <span class="role-tag">Owner Tab · System Setup</span>
          <h3>Super Admin Console</h3>
          <p>Full business setup, Modules On/Off presets, global configuration, audit logs, and multi-outlet governance.</p>
          <div class="login-meta">
            <div><strong>Portal:</strong> Main ERP Login (Owner Tab)</div>
            <div><strong>Sign In With:</strong> Username or Mobile</div>
            <div><strong>Lands On:</strong> <code>admin/superadmin.php</code></div>
          </div>
          <div class="card-foot">
            <span style="font-size:11.5px;color:var(--muted)">Restricted Role</span>
            <a href="login.php" class="btn btn-gold btn-sm">Open Login <i class="fas fa-arrow-right"></i></a>
          </div>
        </div>

        <div class="card login-card">
          <div class="card-icon"><i class="fas fa-building-user"></i></div>
          <span class="role-tag">Owner Tab · Salon Owner</span>
          <h3>Client Admin / Owner</h3>
          <p>Complete day-to-day dashboard across all branches, billing, reports, GST summaries, staff, and inventory.</p>
          <div class="login-meta">
            <div><strong>Portal:</strong> Main ERP Login (Owner Tab)</div>
            <div><strong>Sign In With:</strong> Username or Mobile</div>
            <div><strong>Outlet Switch:</strong> All Outlets or Branch</div>
          </div>
          <div class="card-foot">
            <span style="font-size:11.5px;color:var(--muted)">All Branches</span>
            <a href="login.php" class="btn btn-gold btn-sm">Open Login <i class="fas fa-arrow-right"></i></a>
          </div>
        </div>

        <div class="card login-card">
          <div class="card-icon"><i class="fas fa-store"></i></div>
          <span class="role-tag">Admin Tab · Outlet Admin</span>
          <h3>Branch Manager Login</h3>
          <p>Branch-scoped POS billing, bookings, customers, staff roster, attendance oversight, and outlet sales reports.</p>
          <div class="login-meta">
            <div><strong>Portal:</strong> Main ERP Login (Admin Tab)</div>
            <div><strong>Sign In With:</strong> Username or Mobile</div>
            <div><strong>Scope:</strong> Assigned Branch Only</div>
          </div>
          <div class="card-foot">
            <span style="font-size:11.5px;color:var(--muted)">Branch Scoped</span>
            <a href="login.php" class="btn btn-outline btn-sm">Open Login <i class="fas fa-arrow-right"></i></a>
          </div>
        </div>

        <div class="card login-card">
          <div class="card-icon"><i class="fas fa-mobile-screen-button"></i></div>
          <span class="role-tag">Employee Self-Service</span>
          <h3>Staff Portal</h3>
          <p>Mobile-friendly app for stylists, beauticians & therapists to view assigned appointments, shifts & leaves.</p>
          <div class="login-meta">
            <div><strong>Portal:</strong> Staff App (<code>staff/login.php</code>)</div>
            <div><strong>Sign In With:</strong> Employee ID or Mobile</div>
            <div><strong>Also Works:</strong> ERP Login → Staff Tab</div>
          </div>
          <div class="card-foot">
            <span style="font-size:11.5px;color:var(--muted)">Mobile Ready</span>
            <a href="staff/login.php" class="btn btn-outline btn-sm">Staff Login <i class="fas fa-arrow-right"></i></a>
          </div>
        </div>

        <div class="card login-card">
          <div class="card-icon"><i class="fas fa-fingerprint"></i></div>
          <span class="role-tag">Mobile Kiosk · No Admin Login</span>
          <h3>Staff Attendance Kiosk</h3>
          <p>Clock in or out on phone or tablet with Employee ID, Mobile Number + password, or Face Scan plus today's board.</p>
          <div class="login-meta">
            <div><strong>URL:</strong> <code>attendance_kiosk.php</code></div>
            <div><strong>Methods:</strong> ID / Mobile / Face Scan</div>
            <div><strong>Theme:</strong> Light & Dark Mode</div>
          </div>
          <div class="card-foot">
            <span style="font-size:11.5px;color:var(--muted)">No Admin Login</span>
            <a href="attendance_kiosk.php" class="btn btn-outline btn-sm">Open Kiosk <i class="fas fa-arrow-right"></i></a>
          </div>
        </div>

        <div class="card login-card">
          <div class="card-icon"><i class="fas fa-face-smile"></i></div>
          <span class="role-tag">Camera Only · Mobile View</span>
          <h3>Face Attendance Mobile</h3>
          <p>Dedicated hands-free mobile camera view with instant face match verification and 1-tap Check In / Out.</p>
          <div class="login-meta">
            <div><strong>URL:</strong> <code>face_attendance.php</code></div>
            <div><strong>Camera:</strong> Front & Rear Flip</div>
            <div><strong>Mode:</strong> Light & Dark Mode</div>
          </div>
          <div class="card-foot">
            <span style="font-size:11.5px;color:var(--muted)">Touch Optimized</span>
            <a href="face_attendance.php" class="btn btn-outline btn-sm">Open Scanner <i class="fas fa-arrow-right"></i></a>
          </div>
        </div>
      </div>

      <div class="login-note">
        <i class="fas fa-shield-halved" style="color:var(--accent);margin-right:6px"></i>
        For security, passwords and owner PINs are never displayed on this public page. Local demo credentials are stored privately in <code>docs/ALL_LOGINS.txt</code> (blocked from web access).
      </div>
    </div>
  </section>

  <?php elseif ($secKey === 'branches' && $outlets): ?>
  <!-- 6. Branches -->
  <section class="section <?= $secAlt() ?>" id="branches">
    <div class="container">
      <div class="sec-head">
        <span class="sec-eyebrow"><?= $esc($cmsTitles['branches_eyebrow'] ?? 'Visit Us') ?></span>
        <h2><?= $esc($cmsTitles['branches_title'] ?? 'Our Studio Branches') ?></h2>
        <p><?= $esc($cmsTitles['branches_subtitle'] ?? 'Find our locations, opening hours, and direct contact details.') ?></p>
      </div>
      <div class="grid-<?= min(3, max(1, count($outlets))) ?>">
        <?php foreach ($outlets as $o):
          $waDigits = preg_replace('/[^0-9]/', '', (string)($o['WHATSAPP'] ?: $o['CONTACT_PHONE']));
        ?>
          <div class="card">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px">
              <div class="card-icon"><i class="fas fa-location-dot"></i></div>
              <span class="svc-cat"><?= $esc($o['OUTLET_CODE']) ?></span>
            </div>
            <h3><?= $esc($o['OUTLET_NAME']) ?></h3>
            <p><?= $esc(trim(($o['ADDRESS'] ?? '') . ' ' . ($o['CITY'] ?? '')) ?: ($o['LOCATION'] ?? 'Main Studio')) ?></p>
            <div class="login-meta">
              <div><i class="far fa-clock" style="color:var(--accent);width:16px"></i> <strong>Hours:</strong> <?= $esc(substr((string)($o['OPENING_TIME'] ?? '09:00'), 0, 5)) ?> – <?= $esc(substr((string)($o['CLOSING_TIME'] ?? '21:00'), 0, 5)) ?></div>
              <?php if (!empty($o['CONTACT_PHONE'])): ?>
                <div><i class="fas fa-phone" style="color:var(--accent);width:16px"></i> <strong>Call:</strong> <?= $esc($o['CONTACT_PHONE']) ?></div>
              <?php endif; ?>
              <?php if (!empty($o['CONTACT_EMAIL'])): ?>
                <div><i class="fas fa-envelope" style="color:var(--accent);width:16px"></i> <strong>Email:</strong> <?= $esc($o['CONTACT_EMAIL']) ?></div>
              <?php endif; ?>
            </div>
            <div class="card-foot">
              <?php if ($waDigits): ?>
                <a href="https://wa.me/<?= $esc($waDigits) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm"><i class="fab fa-whatsapp"></i> WhatsApp</a>
              <?php else: ?>
                <span></span>
              <?php endif; ?>
              <a href="online_booking.php" class="btn btn-gold btn-sm">Book Here</a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; endforeach; ?>

  <?php
    $waFloat = preg_replace('/[^0-9]/', '', (string)($cmsSocial['whatsapp_number'] ?? ''));
    if (!empty($cmsSocial['show_whatsapp_btn']) && $waFloat):
  ?>
    <a href="https://wa.me/<?= $esc($waFloat) ?>" target="_blank" rel="noopener" class="wa-float" title="Chat on WhatsApp" aria-label="Chat on WhatsApp">
      <i class="fab fa-whatsapp"></i>
    </a>
  <?php endif; ?>

  <!-- Footer -->
  <footer class="footer">
    <div class="container">
      <div class="footer-grid">
        <div>
          <div class="brand" style="margin-bottom:12px">
            <div class="brand-mark">
              <?php if ($logoSrc): ?>
                <img src="<?= $esc($logoSrc) ?>" alt="<?= $esc($companyName) ?>">
              <?php else: ?>
                <i class="fas fa-spa"></i>
              <?php endif; ?>
            </div>
            <div>
              <span class="brand-name" style="color:#fff"><?= $esc($companyName) ?></span>
              <span class="brand-tag" style="color:var(--gold)"><?= $esc($cmsBrand['brand_tagline'] ?? 'Salon · Spa · ERP') ?></span>
            </div>
          </div>
          <p style="font-size:13px;color:#9ca3af;max-width:300px">
            <?= $esc($cmsBrand['footer_about'] ?? 'Unified luxury salon experience and modular business ERP built for effortless bookings, POS billing, staff attendance, and GST reporting.') ?>
          </p>
          <?php if (!empty($cmsSocial['instagram']) || !empty($cmsSocial['facebook']) || !empty($cmsSocial['youtube']) || !empty($cmsSocial['maps_url'])): ?>
            <div class="social-row">
              <?php if (!empty($cmsSocial['instagram'])): ?><a href="<?= $esc($cmsSocial['instagram']) ?>" target="_blank" rel="noopener" class="social-btn" title="Instagram"><i class="fab fa-instagram"></i></a><?php endif; ?>
              <?php if (!empty($cmsSocial['facebook'])): ?><a href="<?= $esc($cmsSocial['facebook']) ?>" target="_blank" rel="noopener" class="social-btn" title="Facebook"><i class="fab fa-facebook-f"></i></a><?php endif; ?>
              <?php if (!empty($cmsSocial['youtube'])): ?><a href="<?= $esc($cmsSocial['youtube']) ?>" target="_blank" rel="noopener" class="social-btn" title="YouTube"><i class="fab fa-youtube"></i></a><?php endif; ?>
              <?php if (!empty($cmsSocial['maps_url'])): ?><a href="<?= $esc($cmsSocial['maps_url']) ?>" target="_blank" rel="noopener" class="social-btn" title="Google Maps"><i class="fas fa-location-dot"></i></a><?php endif; ?>
            </div>
          <?php endif; ?>
        </div>
        <div>
          <h4>Public Portals</h4>
          <ul>
            <li><a href="online_booking.php">Online Self-Booking</a></li>
            <li><a href="support/ticket.php">Support Ticket Form</a></li>
            <li><a href="support/ticket_view.php">Track Ticket</a></li>
            <li><a href="feedback.php">Customer Feedback</a></li>
          </ul>
        </div>
        <div>
          <h4>Staff & Attendance</h4>
          <ul>
            <li><a href="staff/login.php">Staff Portal Login</a></li>
            <li><a href="attendance_kiosk.php">Attendance Kiosk (ID / Mobile)</a></li>
            <li><a href="face_attendance.php">Face Attendance (Mobile)</a></li>
          </ul>
        </div>
        <div>
          <h4>Management</h4>
          <ul>
            <li><a href="login.php">Super Admin / Owner Login</a></li>
            <li><a href="login.php">Branch Manager Login</a></li>
            <li><a href="#modules">ERP Modules Overview</a></li>
            <li><a href="#services">Services Menu</a></li>
          </ul>
        </div>
      </div>
      <div class="footer-bottom">
        <span><?= $esc($cmsBrand['copyright_text'] ?: ('© ' . date('Y') . ' ' . $companyName . '. All rights reserved.')) ?></span>
        <span>Powered by <?= $esc($companyName) ?></span>
      </div>
    </div>
  </footer>

  <script>
    function applyTheme(theme) {
      const dark = theme === 'dark';
      document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light');
      const icon = document.getElementById('theme-icon');
      const btn = document.getElementById('theme-toggle');
      const meta = document.getElementById('meta-theme-color');
      if (icon) icon.className = dark ? 'fas fa-sun' : 'fas fa-moon';
      if (btn) btn.title = dark ? 'Switch to Light Mode' : 'Switch to Dark Mode';
      if (meta) meta.setAttribute('content', dark ? '#0c0e13' : '#f7f5f0');
    }
    function toggleTheme() {
      const next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      localStorage.setItem('theme', next);
      applyTheme(next);
    }
    applyTheme(document.documentElement.getAttribute('data-theme') || 'light');

    function closeDrawer() {
      document.getElementById('mob-drawer').classList.remove('open');
    }

    function filterServices(catId, btn) {
      document.querySelectorAll('#svc-filters .pill').forEach(p => p.classList.remove('active'));
      btn.classList.add('active');
      document.querySelectorAll('#svc-grid .svc-card').forEach(card => {
        card.style.display = (catId === 'all' || card.dataset.cat === String(catId)) ? 'flex' : 'none';
      });
    }
  </script>
  <link rel="stylesheet" href="<?= APP_BASE ?>kuku_ai/widget.css">
  <script>window.KUKU_AI_CONFIG = { mode: 'public', apiBase: '<?= APP_BASE ?>', brand: <?= json_encode($companyName) ?> };</script>
  <script src="<?= APP_BASE ?>kuku_ai/widget.js"></script>
</body>
</html>
