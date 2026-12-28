<?php
// admin/_header.php — Clean Sidebar & Topbar Shell
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/nav_config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['lifetime' => 0, 'path' => APP_BASE, 'secure' => false, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
if (empty($_SESSION['user_id'])) {
    header('Location: ' . APP_BASE . 'login.php');
    exit;
}

$pdo = getDB();
$role        = $_SESSION['user_role'];
$outletId    = $_SESSION['outlet_id'] ?? null;
$fullName    = $_SESSION['full_name'] ?? 'User';
$initials    = implode('', array_map(fn($w) => strtoupper($w[0]), array_slice(explode(' ', trim($fullName)), 0, 2)));
$currentFile = basename($_SERVER['PHP_SELF'], '.php');
$bizType     = $pdo->query("SELECT SETTING_VALUE FROM system_settings WHERE SETTING_KEY='business_type'")->fetchColumn() ?: 'both';
$companyName = appName($pdo);
$companyLogo = $pdo->query("SELECT SETTING_VALUE FROM system_settings WHERE SETTING_KEY='company_logo'")->fetchColumn();
$outletCount = (int)$pdo->query("SELECT COUNT(*) FROM outlets WHERE IS_ACTIVE=1")->fetchColumn();
$singleOutletId = ($outletCount === 1) ? $pdo->query("SELECT OUTLET_ID FROM outlets WHERE IS_ACTIVE=1 LIMIT 1")->fetchColumn() : null;

$activeOutletId  = $_SESSION['outlet_id'] ?: $singleOutletId;
$activeGstScheme = 'regular';
if ($activeOutletId) {
    $gsStmt = $pdo->prepare("SELECT GST_SCHEME FROM outlets WHERE OUTLET_ID=?");
    $gsStmt->execute([$activeOutletId]);
    $activeGstScheme = $gsStmt->fetchColumn() ?: 'regular';
}

$navItems       = getNavItems();
$iconMap        = getNavIcons();
$rawGlobalMods  = $pdo->query("SELECT SETTING_VALUE FROM system_settings WHERE SETTING_KEY='enabled_modules'")->fetchColumn();
$globalEnabled  = $rawGlobalMods ? json_decode($rawGlobalMods, true) : 'all';
$userCustomMods = $_SESSION['allowed_modules'] ?? null;
$alwaysOpen     = ['index', 'superadmin', 'module_manager', 'users', 'settings', 'company_settings', 'outlets', 'website_cms'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<title><?= htmlspecialchars($companyName) ?> — <?= ucfirst(str_replace('_', ' ', $currentFile)) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<link rel="stylesheet" href="<?= APP_BASE ?>assets/admin.css?v=<?= time() ?>">
<script>
    window.APP_BASE = <?= json_encode(APP_BASE) ?>;
    window.CURRENT_ROLE = <?= json_encode($role) ?>;
    window.IS_SUPER_ADMIN = <?= isSuperAdmin($role) ? 'true' : 'false' ?>;
    window.IS_ADMIN_OR_ABOVE = <?= isAdminOrAbove($role) ? 'true' : 'false' ?>;
    window.USER = {
        role: <?= json_encode($role) ?>,
        outlet_id: <?= $_SESSION['outlet_id'] ?: ($singleOutletId ?: 'null') ?>
    };
    window.OUTLET_COUNT = <?= $outletCount ?>;
    window.APP_NAME = <?= json_encode($companyName) ?>;
    window.APP_LOGO = <?= json_encode($companyLogo ?: '') ?>;
</script>
<script src="<?= APP_BASE ?>assets/js/admin.js?v=<?= time() ?>"></script>
</head>
<body>
<div class="shell">

<div class="sidebar-overlay" id="sidebar-overlay" onclick="closeSidebar()"></div>

<!-- SIDEBAR -->
<aside class="sidebar" id="sidebar">
  <div class="sb-header">
    <a href="index.php" class="sb-logo">
      <div class="sb-logo-icon">
        <?php if ($companyLogo): ?>
          <img src="<?= htmlspecialchars($companyLogo) ?>" alt="Logo" style="width:100%; height:100%; object-fit:contain; border-radius:inherit">
        <?php else: ?>
          <i class="fas fa-spa"></i>
        <?php endif; ?>
      </div>
      <div class="sb-logo-text">
        <div class="sb-logo-name"><?= htmlspecialchars($companyName) ?></div>
        <div class="sb-logo-sub">KUKU Saloon ERP</div>
      </div>
    </a>
  </div>

  <div class="sb-search-wrap">
    <div class="sb-search">
      <i class="fas fa-search"></i>
      <input type="text" id="sb-search-input" placeholder="Quick find module..." oninput="filterSidebarNav(this.value)" autocomplete="off">
      <kbd>⌘K</kbd>
    </div>
    <div style="display:grid; grid-template-columns:repeat(2,1fr); gap:6px; margin-top:10px">
      <a href="billing.php" class="btn btn-outline btn-xs" style="justify-content:center; padding:7px 9px; gap:6px" title="POS & Billing"><i class="fas fa-cash-register" style="color:var(--primary)"></i> <span>POS & Bill</span></a>
      <a href="<?= APP_BASE ?>attendance_kiosk.php" target="_blank" class="btn btn-outline btn-xs" style="justify-content:center; padding:7px 9px; gap:6px" title="Mobile Attendance Kiosk"><i class="fas fa-fingerprint" style="color:var(--teal)"></i> <span>Kiosk</span></a>
    </div>
  </div>

  <nav class="sb-nav">
    <?php
      $visibleNav = [];
      $pendingSection = null;
      foreach ($navItems as $item) {
          if (isset($item['section_before'])) {
              $pendingSection = $item['section_before'];
          }
          if (isset($item['type']) && $bizType !== 'both' && $item['type'] !== $bizType) {
              continue;
          }
          if (!isModuleVisible($item, $role, $globalEnabled, $userCustomMods, $alwaysOpen)) {
              continue;
          }
          if ($pendingSection !== null) {
              $item['_section'] = $pendingSection;
              $pendingSection = null;
          }
          $visibleNav[] = $item;
      }

      $inGroup = false;
      foreach ($visibleNav as $item):
          if (isset($item['_section'])):
              if ($inGroup) echo '</div>';
              $inGroup = true;
    ?>
      <div class="nav-section" data-sec="<?= htmlspecialchars($item['_section']) ?>" onclick="toggleNavSection(this)">
        <span><?= htmlspecialchars($item['_section']) ?></span>
        <i class="fas fa-chevron-down sec-chevron"></i>
      </div>
      <div class="nav-group">
    <?php endif;
          $iconClass = $iconMap[$item['id']] ?? 'fas fa-circle';
    ?>
      <a href="<?= $item['id'] ?>.php" class="nav-item <?= $currentFile === $item['id'] ? 'active' : '' ?>">
        <i class="<?= $iconClass ?>" style="color: <?= $item['color'] ?? 'inherit' ?>; opacity: 1"></i>
        <span><?= htmlspecialchars($item['label']) ?></span>
      </a>
    <?php endforeach; if ($inGroup) echo '</div>'; ?>
  </nav>

  <div class="sb-footer">
    <button class="btn btn-outline btn-sm" style="flex:1; justify-content:center" onclick="toggleTheme()">
      <i class="fas fa-moon" id="theme-icon"></i> <span id="theme-text">Dark Mode</span>
    </button>
  </div>
</aside>

<!-- MAIN -->
<div class="main-wrap">
  <header class="topbar">
    <button class="topbar-toggle" onclick="toggleSidebar()" title="Toggle Menu">
      <i class="fas fa-bars-staggered"></i>
    </button>

    <div class="topbar-title" id="page-title"><?= htmlspecialchars($pageTitle ?? ucfirst(str_replace('_', ' ', $currentFile))) ?></div>

    <?php if ($outletCount > 1): ?>
    <div class="topbar-outlet-pill">
      <i class="fas fa-store"></i>
      <?php if (isAdminOrAbove($role)): ?>
        <select onchange="switchOutlet(this.value)" title="Switch Active Outlet">
          <option value="0" <?= empty($_SESSION['outlet_id']) ? 'selected' : '' ?>>All Outlets</option>
          <?php
          $activeOid = $_SESSION['outlet_id'] ?? 0;
          $allOutlets = $pdo->query("SELECT OUTLET_ID, OUTLET_NAME FROM outlets WHERE IS_ACTIVE=1 ORDER BY OUTLET_ID")->fetchAll();
          foreach ($allOutlets as $ao) {
              $sel = ($ao['OUTLET_ID'] == $activeOid) ? 'selected' : '';
              echo "<option value='{$ao['OUTLET_ID']}' $sel>" . htmlspecialchars($ao['OUTLET_NAME']) . "</option>";
          }
          ?>
        </select>
        <script>
          function switchOutlet(id) {
            apiCall('/api/auth/switch_outlet.php', 'POST', { outlet_id: parseInt(id, 10) || 0 }).then(d => {
              if (d.success) window.location.reload();
              else toast(d.error || 'Could not switch outlet', 'error');
            });
          }
        </script>
      <?php else: ?>
        <?php
        $myOid = (int)($_SESSION['outlet_id'] ?? $singleOutletId);
        $myOname = $pdo->prepare("SELECT OUTLET_NAME FROM outlets WHERE OUTLET_ID=?");
        $myOname->execute([$myOid]);
        ?>
        <span style="font-weight:600; font-size:13px; color:var(--text)"><?= htmlspecialchars($myOname->fetchColumn() ?: 'Branch') ?></span>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="topbar-right">
      <span class="topbar-date"><i class="far fa-clock" style="margin-right:6px; opacity:0.6"></i><?= date('d M, h:i A') ?></span>

      <a href="<?= APP_BASE ?>website.php" target="_blank" rel="noopener" class="btn btn-outline btn-sm" style="padding:6px 11px; gap:6px; white-space:nowrap; height:32px; font-size:12px" title="Open Frontend Website">
        <i class="fas fa-globe" style="color:var(--primary)"></i>
        <span class="tb-hide-mobile">Website</span>
      </a>

      <div class="topbar-icon-btn" title="Colour Theme" onclick="openThemeModal()">
        <i class="fas fa-palette" style="color:var(--primary)"></i>
      </div>

      <div class="topbar-icon-btn tb-hide-mobile" title="Fullscreen" onclick="toggleFullScreen()">
        <i class="fas fa-expand-alt" id="fs-icon"></i>
      </div>

      <div class="topbar-icon-btn tb-hide-mobile" title="Mute/Unmute Notifications" onclick="toggleMute()">
        <i class="fas fa-volume-up" id="mute-icon"></i>
      </div>

      <div class="topbar-icon-btn" title="Notifications" onclick="toggleNotifs()">
        <i class="far fa-bell"></i>
        <span class="notif-dot"></span>
      </div>

      <div class="notif-panel" id="notif-panel">
        <div class="notif-header">
          <h4>Notifications</h4>
          <button class="modal-close" onclick="toggleNotifs()">&times;</button>
        </div>
        <div class="notif-list" id="notif-list"></div>
      </div>

      <div class="topbar-divider"></div>

      <div class="topbar-user" onclick="window.location.href='<?= isSuperAdmin($role) ? 'superadmin.php' : 'company_settings.php' ?>'">
        <div class="topbar-avatar"><?= htmlspecialchars($initials) ?></div>
        <div class="topbar-user-info">
          <div class="topbar-user-name"><?= htmlspecialchars($fullName) ?></div>
          <div class="topbar-user-role"><?= htmlspecialchars($role === 'owner' ? 'Client Admin' : ucfirst(str_replace('_', ' ', $role))) ?></div>
        </div>
      </div>

      <a href="<?= APP_BASE ?>api/auth/logout.php" class="topbar-icon-btn topbar-logout" title="Logout" onclick="return confirm('Are you sure you want to logout?')">
        <i class="fas fa-power-off"></i>
      </a>
    </div>
  </header>

  <div class="page-content">
<?php
// Guard direct URL access to disabled or restricted modules
$currentItem = null;
foreach ($navItems as $ni) {
    if ($ni['id'] === $currentFile) { $currentItem = $ni; break; }
}
if ($currentItem && !isModuleVisible($currentItem, $role, $globalEnabled, $userCustomMods, $alwaysOpen)) {
    echo '<div class="card"><div class="card-body empty-state"><i class="fas fa-power-off"></i><h3>Module Turned Off or Restricted</h3><p>This module is currently disabled in Business Mode settings or not assigned to your role.</p><div style="margin-top:16px"><a href="index.php" class="btn btn-outline btn-sm">Back to Dashboard</a>'
       . (isSuperAdmin($role) ? ' <a href="module_manager.php" class="btn btn-primary btn-sm">Open Modules & Modes</a>' : '')
       . '</div></div></div>';
    include '_footer.php';
    exit;
}
?>
