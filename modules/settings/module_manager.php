<?php
$pageTitle = 'Modules & Business Mode';
include dirname(__DIR__, 2) . '/admin/_header.php';
if (!isSuperAdmin($_SESSION)) {
    echo '<div class="card"><div class="card-body empty-state"><i class="fas fa-lock"></i><h3>Super Admin Access Required</h3><p>Only the Super Admin can turn client modules on or off.</p></div></div>';
    include dirname(__DIR__, 2) . '/admin/_footer.php';
    exit;
}
?>

<div class="page-header">
  <div>
    <h1 class="page-title-text">Modules & Business Mode</h1>
    <p class="page-subtitle">Choose a simple preset for your shop or turn individual modules on and off anytime.</p>
  </div>
  <div style="display:flex; gap:10px; align-items:center">
    <span class="badge bg-gold" id="active-count-badge">Loading...</span>
    <button class="btn btn-primary btn-sm" onclick="saveModules()"><i class="fas fa-save"></i> Save Changes</button>
  </div>
</div>

<!-- ONE-CLICK PRESETS -->
<div class="card">
  <div class="card-header">
    <span class="card-title"><i class="fas fa-wand-magic-sparkles" style="color:var(--primary)"></i> Quick Business Presets (One-Click Setup)</span>
    <span style="font-size:12px; color:var(--muted)">Pick what matches your salon — you can customize individual switches below.</span>
  </div>
  <div class="card-body">
    <div class="grid-3" id="presets-grid"></div>
  </div>
</div>

<!-- INDIVIDUAL MODULE TOGGLES -->
<div class="card">
  <div class="card-header">
    <span class="card-title"><i class="fas fa-sliders" style="color:var(--primary)"></i> Individual Module Switches</span>
    <div style="display:flex; gap:8px">
      <button class="btn btn-outline btn-xs" onclick="toggleAll(true)">Enable All</button>
      <button class="btn btn-outline btn-xs" onclick="toggleAll(false)">Minimal (Barber Only)</button>
    </div>
  </div>
  <div class="card-body" id="modules-container"></div>
</div>

<style>
.preset-card {
  border: 1.5px solid var(--border);
  border-radius: 14px;
  padding: 18px;
  background: var(--surface);
  cursor: pointer;
  transition: all .2s var(--transition);
  display: flex;
  flex-direction: column;
  gap: 8px;
}
.preset-card:hover { border-color: var(--primary); transform: translateY(-2px); box-shadow: var(--shadow); }
.preset-card.active { border-color: var(--primary); background: var(--primary-light); box-shadow: var(--shadow); }
.preset-icon { font-size: 22px; color: var(--primary); }
.preset-title { font-weight: 700; font-size: 14.5px; color: var(--text); }
.preset-desc { font-size: 12.5px; color: var(--muted); line-height: 1.45; }

.mod-group-title {
  font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px;
  color: var(--primary); margin: 18px 0 10px; padding-bottom: 6px; border-bottom: 1px solid var(--border);
}
.mod-group-title:first-child { margin-top: 0; }
.mod-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 12px; margin-bottom: 10px; }
.mod-tile {
  display: flex; align-items: center; justify-content: space-between; gap: 12px;
  padding: 12px 14px; border-radius: 12px; border: 1px solid var(--border); background: var(--surface2);
}
.mod-info { display: flex; flex-direction: column; }
.mod-name { font-weight: 600; font-size: 13.5px; color: var(--text); }
.mod-sub { font-size: 11.5px; color: var(--muted); }

.switch { position: relative; display: inline-block; width: 44px; height: 24px; flex-shrink: 0; }
.switch input { opacity: 0; width: 0; height: 0; }
.slider {
  position: absolute; cursor: pointer; inset: 0; background: var(--border);
  border-radius: 999px; transition: .2s;
}
.slider::before {
  content: ''; position: absolute; height: 18px; width: 18px; left: 3px; bottom: 3px;
  background: #fff; border-radius: 50%; transition: .2s; box-shadow: 0 1px 3px rgba(0,0,0,.25);
}
.switch input:checked + .slider { background: var(--primary); }
.switch input:checked + .slider::before { transform: translateX(20px); }
</style>

<script>
const MODULE_GROUPS = [
  {
    title: 'Core POS & Bookings',
    items: [
      { id: 'billing', label: 'POS & Billing', sub: 'Classic & Category POS, GST, split pay & hold bills' },
      { id: 'bookings', label: 'Bookings & Calendar', sub: 'Schedule & manage appointments' },
      { id: 'booking_only', label: 'Booking View Only', sub: 'Read-only appointment board' },
      { id: 'customers', label: 'Customers', sub: 'Client profiles & visit history' },
      { id: 'services', label: 'Services Menu', sub: 'Haircut, beard, facial, spa pricing' },
    ]
  },
  {
    title: 'Floor, Rooms & Packages',
    items: [
      { id: 'salon_stations', label: 'Chairs / Stations', sub: 'Barber chairs & styling stations' },
      { id: 'rooms', label: 'Spa Rooms', sub: 'Treatment & wellness rooms' },
      { id: 'packages', label: 'Packages & Wallets', sub: 'Prepaid wallets & memberships' },
      { id: 'vouchers', label: 'Vouchers & Discounts', sub: 'Promo codes & gift vouchers' },
    ]
  },
  {
    title: 'Staff & Attendance',
    items: [
      { id: 'employees', label: 'Employees', sub: 'Stylists, barbers & staff profiles' },
      { id: 'attendance', label: 'Attendance & Face Scan', sub: 'Daily check-in & kiosk logs' },
      { id: 'shifts', label: 'Shift Management', sub: 'Morning / evening shift timings' },
      { id: 'staff_roster', label: 'Staff Roster', sub: 'Weekly off & duty schedule' },
      { id: 'leave_requests', label: 'Leave Requests', sub: 'Approve or reject staff leave' },
    ]
  },
  {
    title: 'Inventory, Purchases & Expenses',
    items: [
      { id: 'stock', label: 'Inventory / Stock', sub: 'Shampoo, color & retail products' },
      { id: 'inventory_masters', label: 'Inventory Masters', sub: 'Brands, categories & HSN codes' },
      { id: 'purchases', label: 'Purchases (PO)', sub: 'Vendor purchase bills' },
      { id: 'suppliers', label: 'Suppliers', sub: 'Vendor directory & dues' },
      { id: 'expenses', label: 'Expense Manager', sub: 'Rent, tea, electricity & bills' },
    ]
  },
  {
    title: 'Reports & GST Compliance',
    items: [
      { id: 'sales_reports', label: 'Detailed Sales Reports', sub: 'Daily & monthly sales breakdown' },
      { id: 'employee_reports', label: 'Employee Sales Report', sub: 'Staff revenue & commissions' },
      { id: 'reports', label: 'Reports Suite (All)', sub: 'Combined analytics overview' },
      { id: 'advanced_reports', label: 'Insights Dashboard', sub: 'Trends & performance KPIs' },
      { id: 'tax_breakup_report', label: 'Tax Breakup Report', sub: 'CGST / SGST breakup' },
      { id: 'hsn_report', label: 'HSN-wise Summary', sub: 'HSN tax summary for filing' },
      { id: 'composition_gst_report', label: 'Composition GST Report', sub: 'For composition scheme outlets' },
      { id: 'rate_change_report', label: 'Rate Change Report', sub: 'Edited invoice rate tracking' },
      { id: 'customer_ledger', label: 'Customer Ledger', sub: 'Customer dues & wallet balance' },
      { id: 'stock_dashboard', label: 'Stock Analytics', sub: 'Stock valuation & alerts' },
      { id: 'package_reports', label: 'Package Tracking', sub: 'Active & expired wallets' },
    ]
  },
  {
    title: 'Customer Care & Marketing',
    items: [
      { id: 'tickets', label: 'Support Tickets', sub: 'Client requests & complaints' },
      { id: 'feedback_reports', label: 'Service Feedback', sub: 'Star ratings & reviews' },
      { id: 'marketing_dashboard', label: 'Marketing Hub', sub: 'Birthday & follow-up campaigns' },
      { id: 'import_data', label: 'Excel Import', sub: 'Bulk upload services & stock' },
      { id: 'audit_log', label: 'Audit Log', sub: 'Security & edit history' },
    ]
  }
];

const PRESET_ICONS = {
  barber_only: 'fa-scissors',
  salon_staff: 'fa-users-gear',
  salon_retail: 'fa-boxes-stacked',
  salon_spa: 'fa-spa',
  franchise: 'fa-building-columns',
  enterprise: 'fa-layer-group'
};

let currentPreset = 'enterprise';
let enabledSet = new Set();
let allModuleIds = MODULE_GROUPS.flatMap(g => g.items.map(i => i.id));
let presetsData = {};

async function loadConfig() {
  const d = await apiCall('/api/settings/modules.php');
  if (!d.success) return toast(d.error || 'Failed to load modules', 'error');
  currentPreset = d.preset || 'enterprise';
  presetsData = d.presets || {};
  if (d.enabled_modules === 'all' || !Array.isArray(d.enabled_modules)) {
    enabledSet = new Set(allModuleIds);
  } else {
    enabledSet = new Set(d.enabled_modules);
  }
  renderPresets();
  renderModules();
  updateBadge();
}

function renderPresets() {
  document.getElementById('presets-grid').innerHTML = Object.entries(presetsData).map(([key, p]) => {
    const cnt = p.modules === 'all' ? `${allModuleIds.length} modules` : `${p.modules.length} modules`;
    return `
      <div class="preset-card ${currentPreset === key ? 'active' : ''}" onclick="applyPreset('${key}')">
        <div style="display:flex; align-items:center; justify-content:space-between">
          <div class="preset-icon"><i class="fas ${PRESET_ICONS[key] || 'fa-sliders'}"></i></div>
          <span class="badge ${currentPreset === key ? 'bg-gold' : 'bg-muted'}">${cnt}</span>
        </div>
        <div class="preset-title">${p.label}</div>
        <div class="preset-desc">${p.desc}</div>
      </div>
    `;
  }).join('');
}

function renderModules() {
  document.getElementById('modules-container').innerHTML = MODULE_GROUPS.map(g => `
    <div class="mod-group-title">${g.title}</div>
    <div class="mod-grid">
      ${g.items.map(m => {
        const isOn = enabledSet.has(m.id);
        return `
          <div class="mod-tile">
            <div class="mod-info">
              <a href="${m.id}.php" style="text-decoration:none; color:inherit" class="mod-name">${m.label} ${isOn ? '<i class="fas fa-arrow-up-right-from-square" style="font-size:10px; color:var(--primary); margin-left:4px"></i>' : ''}</a>
              <span class="mod-sub">${m.sub}</span>
            </div>
            <label class="switch">
              <input type="checkbox" ${isOn ? 'checked' : ''} onchange="onToggle('${m.id}', this.checked)">
              <span class="slider"></span>
            </label>
          </div>
        `;
      }).join('')}
    </div>
  `).join('');
}

function applyPreset(key) {
  currentPreset = key;
  const p = presetsData[key];
  if (p.modules === 'all') {
    enabledSet = new Set(allModuleIds);
  } else {
    enabledSet = new Set(p.modules);
  }
  renderPresets();
  renderModules();
  updateBadge();
  saveModules();
}

function onToggle(id, checked) {
  currentPreset = 'custom';
  if (checked) enabledSet.add(id);
  else enabledSet.delete(id);
  renderPresets();
  updateBadge();
}

function toggleAll(allOn) {
  if (allOn) {
    applyPreset('enterprise');
  } else {
    applyPreset('barber_only');
  }
}

function updateBadge() {
  const count = enabledSet.size;
  const total = allModuleIds.length;
  document.getElementById('active-count-badge').textContent = `${count} / ${total} Modules Active`;
}

async function saveModules() {
  const payload = {
    preset: currentPreset,
    enabled_modules: (currentPreset === 'enterprise' || enabledSet.size === allModuleIds.length)
      ? 'all'
      : Array.from(enabledSet)
  };
  const d = await apiCall('/api/settings/modules.php', 'POST', payload);
  if (d.success) {
    toast('Modules updated! Refreshing sidebar...', 'success');
    setTimeout(() => window.location.reload(), 650);
  } else {
    toast(d.error || 'Save failed', 'error');
  }
}

loadConfig();
</script>

<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
