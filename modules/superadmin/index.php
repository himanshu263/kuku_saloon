<?php
$pageTitle = 'Super Admin Control Hub';
include dirname(__DIR__, 2) . '/admin/_header.php';

if (!isSuperAdmin($_SESSION)) {
    echo '<div class="card"><div class="card-body empty-state"><i class="fas fa-shield-halved"></i><h3>Super Admin Access Only</h3><p>Business setup, module controls, and platform settings are restricted to the Super Admin.</p><div style="margin-top:16px"><a href="index.php" class="btn btn-primary btn-sm">Back to Dashboard</a></div></div></div>';
    include dirname(__DIR__, 2) . '/admin/_footer.php';
    exit;
}

$presetKey = $pdo->query("SELECT SETTING_VALUE FROM system_settings WHERE SETTING_KEY='business_preset'")->fetchColumn() ?: 'enterprise';
$bizType   = $pdo->query("SELECT SETTING_VALUE FROM system_settings WHERE SETTING_KEY='business_type'")->fetchColumn() ?: 'both';
$rawMods   = $pdo->query("SELECT SETTING_VALUE FROM system_settings WHERE SETTING_KEY='enabled_modules'")->fetchColumn();
$modList   = $rawMods ? json_decode($rawMods, true) : 'all';
$modCount  = ($modList === 'all' || !is_array($modList)) ? 'All' : count($modList);

$outlets = $pdo->query("
    SELECT o.OUTLET_ID, o.OUTLET_CODE, o.OUTLET_NAME, o.GST_SCHEME, o.IS_ACTIVE,
           (SELECT COUNT(*) FROM invoices i WHERE i.OUTLET_ID=o.OUTLET_ID AND i.IS_CANCELLED=0 AND i.INVOICE_DATE=CURDATE()) AS today_bills,
           (SELECT COALESCE(SUM(i.GRAND_TOTAL),0) FROM invoices i WHERE i.OUTLET_ID=o.OUTLET_ID AND i.IS_CANCELLED=0 AND i.INVOICE_DATE=CURDATE()) AS today_rev
    FROM outlets o ORDER BY o.OUTLET_ID
")->fetchAll();

$userStats = $pdo->query("SELECT ROLE, COUNT(*) AS cnt FROM users WHERE IS_ACTIVE=1 GROUP BY ROLE")->fetchAll(PDO::FETCH_KEY_PAIR);
$tableCount = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='" . DB_NAME . "'")->fetchColumn();
$presetLabels = [
    'barber_only' => 'Barber / Solo Chair',
    'salon_staff' => 'Salon + Staff & Attendance',
    'salon_retail' => 'Salon + Inventory & Retail',
    'salon_spa' => 'Salon + Spa + Packages',
    'franchise' => 'Multi-Branch Franchise',
    'enterprise' => 'Full Enterprise ERP',
    'custom' => 'Custom Setup',
];
?>

<div class="page-header">
  <div>
    <h1 class="page-title-text">Super Admin Control Hub</h1>
    <p class="page-subtitle">Configure business modes, enable/disable client modules, manage branches & control all user access.</p>
  </div>
  <div style="display:flex; gap:10px; flex-wrap:wrap">
    <a href="module_manager.php" class="btn btn-primary btn-sm"><i class="fas fa-cubes"></i> Modules & Modes</a>
    <a href="users.php" class="btn btn-outline btn-sm"><i class="fas fa-user-shield"></i> User & Role Access</a>
  </div>
</div>

<!-- LIVE PLATFORM KPIs -->
<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-icon si-gold"><i class="fas fa-layer-group"></i></div>
    <div>
      <div class="stat-label">Active Business Mode</div>
      <div class="stat-value" style="font-size:18px"><?= htmlspecialchars($presetLabels[$presetKey] ?? $presetKey) ?></div>
      <div style="font-size:11.5px; color:var(--muted)">Type: <strong><?= strtoupper(htmlspecialchars($bizType)) ?></strong></div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon si-primary"><i class="fas fa-toggle-on"></i></div>
    <div>
      <div class="stat-label">Enabled Client Modules</div>
      <div class="stat-value"><?= htmlspecialchars((string)$modCount) ?></div>
      <div style="font-size:11.5px; color:var(--muted)"><a href="module_manager.php" style="color:var(--primary); font-weight:600">Customize toggles →</a></div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon si-green"><i class="fas fa-store"></i></div>
    <div>
      <div class="stat-label">Active Branches</div>
      <div class="stat-value"><?= count(array_filter($outlets, fn($o) => (int)$o['IS_ACTIVE'] === 1)) ?> / <?= count($outlets) ?></div>
      <div style="font-size:11.5px; color:var(--muted)"><a href="outlets.php" style="color:var(--green); font-weight:600">Manage branches →</a></div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon si-blue"><i class="fas fa-users-gear"></i></div>
    <div>
      <div class="stat-label">Active Accounts</div>
      <div class="stat-value"><?= array_sum($userStats) ?></div>
      <div style="font-size:11.5px; color:var(--muted)">
        <?= (int)($userStats['owner'] ?? 0) ?> Client Admin · <?= (int)($userStats['outlet_admin'] ?? 0) ?> Mgr · <?= (int)($userStats['cashier'] ?? 0) ?> Cashier
      </div>
    </div>
  </div>
</div>

<!-- QUICK SETUP CONTROLS -->
<div class="card">
  <div class="card-header">
    <span class="card-title"><i class="fas fa-sliders" style="color:var(--primary)"></i> Business Setup & Access Controls</span>
  </div>
  <div class="card-body">
    <div class="grid-3">
      <a href="module_manager.php" class="sa-tile">
        <div class="sa-icon si-gold"><i class="fas fa-cubes"></i></div>
        <div><strong>Modules & Modes</strong><span>6 presets + individual On/Off switches for Client Admin.</span></div>
      </a>
      <a href="users.php" class="sa-tile">
        <div class="sa-icon si-blue"><i class="fas fa-user-shield"></i></div>
        <div><strong>User & Role Access</strong><span>Create Client Admins, Branch Managers & Cashiers + custom module checkboxes.</span></div>
      </a>
      <a href="outlets.php" class="sa-tile">
        <div class="sa-icon si-green"><i class="fas fa-map-location-dot"></i></div>
        <div><strong>Manage Branches</strong><span>Add outlets, GST schemes, addresses & branch invoice headers.</span></div>
      </a>
      <a href="company_settings.php" class="sa-tile">
        <div class="sa-icon si-purple"><i class="fas fa-building"></i></div>
        <div><strong>Salon Profile & Branding</strong><span>Business name, logo, GSTIN, invoice terms & branding.</span></div>
      </a>
      <a href="settings.php" class="sa-tile">
        <div class="sa-icon si-teal"><i class="fas fa-gears"></i></div>
        <div><strong>System Config</strong><span>Owner Security PIN, tax mode, WhatsApp, Email & face match threshold.</span></div>
      </a>
      <a href="audit_log.php" class="sa-tile">
        <div class="sa-icon si-red"><i class="fas fa-shield-halved"></i></div>
        <div><strong>Security & Audit Log</strong><span>Track every PIN attempt, rate change, invoice edit & module toggle.</span></div>
      </a>
    </div>
  </div>
</div>

<!-- OUTLETS SNAPSHOT + SYSTEM HEALTH -->
<div class="grid-2">
  <div class="card">
    <div class="card-header">
      <span class="card-title"><i class="fas fa-store" style="color:var(--primary)"></i> Branch Status (Today)</span>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Branch</th><th>GST</th><th>Bills</th><th>Revenue</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($outlets as $o): ?>
          <tr>
            <td><strong><?= htmlspecialchars($o['OUTLET_NAME']) ?></strong><br><span style="font-size:11px; color:var(--muted)"><?= htmlspecialchars($o['OUTLET_CODE']) ?></span></td>
            <td><span class="badge bg-blue"><?= htmlspecialchars(strtoupper($o['GST_SCHEME'])) ?></span></td>
            <td><?= (int)$o['today_bills'] ?></td>
            <td class="mono"><strong>₹<?= number_format((float)$o['today_rev'], 2) ?></strong></td>
            <td><span class="badge <?= $o['IS_ACTIVE'] ? 'bg-green' : 'bg-red' ?>"><?= $o['IS_ACTIVE'] ? 'Active' : 'Off' ?></span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <span class="card-title"><i class="fas fa-heart-pulse" style="color:var(--green)"></i> System Health & Security</span>
    </div>
    <div class="card-body" style="display:flex; flex-direction:column; gap:12px">
      <div class="sa-health-row"><span>Database Connected</span><span class="badge bg-green"><?= htmlspecialchars(DB_NAME) ?> · <?= $tableCount ?> Tables</span></div>
      <div class="sa-health-row"><span>PHP Runtime</span><span class="badge bg-blue">PHP <?= PHP_VERSION ?></span></div>
      <div class="sa-health-row"><span>Protected Directories</span><span class="badge bg-green">config / sql / modules / cron (403)</span></div>
      <div class="sa-health-row"><span>Error Disclosure</span><span class="badge bg-green">display_errors = Off</span></div>
      <div class="sa-health-row"><span>Attendance Kiosk</span><a href="<?= APP_BASE ?>attendance_kiosk.php" target="_blank" class="badge bg-gold">Launch Kiosk ↗</a></div>
    </div>
  </div>
</div>

<style>
.sa-tile {
  display: flex; align-items: flex-start; gap: 14px; padding: 16px;
  border: 1px solid var(--border); border-radius: 14px; background: var(--surface2);
  text-decoration: none; color: inherit; transition: all .2s var(--transition);
}
.sa-tile:hover { border-color: var(--primary); background: var(--primary-light); transform: translateY(-2px); box-shadow: var(--shadow); }
.sa-icon { width: 42px; height: 42px; border-radius: 11px; display: flex; align-items: center; justify-content: center; font-size: 17px; flex-shrink: 0; }
.sa-tile strong { display: block; font-size: 14px; color: var(--text); margin-bottom: 3px; }
.sa-tile span { display: block; font-size: 12px; color: var(--muted); line-height: 1.4; }
.sa-health-row { display: flex; align-items: center; justify-content: space-between; padding: 10px 12px; background: var(--surface2); border-radius: 10px; font-size: 13px; font-weight: 500; gap: 10px; flex-wrap: wrap; }
</style>

<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
