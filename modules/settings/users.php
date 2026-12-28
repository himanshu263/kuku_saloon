<?php $pageTitle = 'User & Role Manager'; include dirname(__DIR__, 2) . '/admin/_header.php'; ?>

<div class="page-header">
  <div>
    <h1 class="page-title-text">User & Role Manager</h1>
    <p class="page-subtitle">Create simple accounts for barbers, cashiers, branch managers, or super admins.</p>
  </div>
  <div style="display:flex; gap:10px">
    <a href="module_manager.php" class="btn btn-outline btn-sm"><i class="fas fa-sliders"></i> Modules & Modes</a>
    <button class="btn btn-primary btn-sm" onclick="openAdd()"><i class="fas fa-user-plus"></i> Add User</button>
  </div>
</div>

<div class="grid-4" style="margin-bottom:22px">
  <div class="stat-card">
    <div class="stat-icon si-gold"><i class="fas fa-crown"></i></div>
    <div><div class="stat-label">Super Admin</div><div style="font-size:12px; color:var(--muted)">Full ERP + Modules On/Off</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon si-blue"><i class="fas fa-building"></i></div>
    <div><div class="stat-label">Branch Manager</div><div style="font-size:12px; color:var(--muted)">POS, Bookings, Staff & Reports</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon si-green"><i class="fas fa-cash-register"></i></div>
    <div><div class="stat-label">Front Desk / Cashier</div><div style="font-size:12px; color:var(--muted)">Simple POS, Bookings & Clients</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon si-purple"><i class="fas fa-scissors"></i></div>
    <div><div class="stat-label">Staff / Barber</div><div style="font-size:12px; color:var(--muted)">Staff App & Attendance Kiosk</div></div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <span class="card-title"><i class="fas fa-users-gear" style="color:var(--primary)"></i> All Accounts</span>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Username</th><th>Full Name</th><th>Role</th><th>Assigned Branch</th><th>Module Access</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody id="tbody"></tbody>
    </table>
  </div>
</div>

<script>
const ROLE_LABELS = {
  superadmin: ['Super Admin', 'bg-red'],
  owner: ['Client Admin', 'bg-gold'],
  outlet_admin: ['Branch Manager', 'bg-blue'],
  cashier: ['Cashier / Front Desk', 'bg-green'],
  employee: ['Staff / Barber', 'bg-purple']
};

const ASSIGNABLE_MODULES = [
  { id: 'index', label: 'Dashboard' },
  { id: 'salon_pos', label: 'Salon POS' },
  { id: 'billing', label: 'Unified Billing' },
  { id: 'bookings', label: 'Bookings' },
  { id: 'customers', label: 'Customers' },
  { id: 'services', label: 'Services' },
  { id: 'salon_stations', label: 'Chairs / Stations' },
  { id: 'rooms', label: 'Spa Rooms' },
  { id: 'packages', label: 'Packages' },
  { id: 'vouchers', label: 'Vouchers' },
  { id: 'employees', label: 'Employees' },
  { id: 'attendance', label: 'Attendance' },
  { id: 'stock', label: 'Inventory' },
  { id: 'expenses', label: 'Expenses' },
  { id: 'sales_reports', label: 'Sales Reports' },
  { id: 'reports', label: 'Reports Suite' }
];

let outlets = [];

async function init() {
  const oRes = await apiCall('/api/outlets/index.php');
  if (oRes.success) outlets = oRes.outlets;
  load();
}

async function load() {
  const d = await apiCall('/api/users/index.php');
  if (!d.success) return;
  document.getElementById('tbody').innerHTML = d.users.map(u => {
    const [rLabel, rCls] = ROLE_LABELS[u.ROLE] || [u.ROLE, 'bg-muted'];
    let customMods = null;
    try { customMods = u.ALLOWED_MODULES ? JSON.parse(u.ALLOWED_MODULES) : null; } catch(e) {}
    const modBadge = Array.isArray(customMods)
      ? `<span class="badge bg-amber">${customMods.length} Custom Modules</span>`
      : `<span class="badge bg-muted">Role Default</span>`;
    return `<tr>
      <td><strong>${u.USERNAME}</strong></td>
      <td>${u.FULL_NAME}</td>
      <td><span class="badge ${rCls}">${rLabel}</span></td>
      <td>${u.OUTLET_ID ? u.OUTLET_NAME : 'All Branches'}</td>
      <td>${modBadge}</td>
      <td>${statusBadge(u.IS_ACTIVE == 1 ? 'active' : 'inactive')}</td>
      <td>
        <button class="btn btn-outline btn-xs" onclick='openEdit(${JSON.stringify(u).replace(/'/g, "&#39;")})'><i class="fas fa-edit"></i> Edit</button>
      </td>
    </tr>`;
  }).join('');
}

function formHTML(u = {}) {
  let outletOpts = `<option value="">-- All Branches (Global) --</option>`;
  outlets.forEach(o => {
    const sel = (u.OUTLET_ID == o.OUTLET_ID) ? 'selected' : '';
    outletOpts += `<option value="${o.OUTLET_ID}" ${sel}>${o.OUTLET_NAME}</option>`;
  });

  const roleOpts = `
    <option value="cashier" ${u.ROLE === 'cashier' ? 'selected' : ''}>Cashier / Front Desk (Simple POS & Bookings)</option>
    <option value="outlet_admin" ${u.ROLE === 'outlet_admin' ? 'selected' : ''}>Branch Manager (Full Branch Ops)</option>
    <option value="employee" ${u.ROLE === 'employee' ? 'selected' : ''}>Staff / Barber (Staff Portal Only)</option>
    ${window.IS_SUPER_ADMIN ? `
      <option value="owner" ${u.ROLE === 'owner' ? 'selected' : ''}>Client Admin / Owner (Salon Operations)</option>
      <option value="superadmin" ${u.ROLE === 'superadmin' ? 'selected' : ''}>Super Admin (Platform Setup & Module Control)</option>
    ` : ''}
  `;

  let customMods = null;
  try { customMods = u.ALLOWED_MODULES ? JSON.parse(u.ALLOWED_MODULES) : null; } catch(e) {}
  const isCustom = Array.isArray(customMods);

  return `
    <div class="grid-2">
      <div class="form-group"><label class="form-label">Username</label><input class="form-control" id="u-username" value="${u.USERNAME || ''}"></div>
      <div class="form-group"><label class="form-label">Full Name</label><input class="form-control" id="u-fullname" value="${u.FULL_NAME || ''}"></div>
      <div class="form-group"><label class="form-label">Role</label><select class="form-control" id="u-role">${roleOpts}</select></div>
      <div class="form-group"><label class="form-label">Assigned Branch</label><select class="form-control" id="u-outlet">${outletOpts}</select></div>
      <div class="form-group">
        <label class="form-label">${u.USER_ID ? 'New Password (optional)' : 'Password'}</label>
        <input type="password" class="form-control" id="u-password" placeholder="${u.USER_ID ? 'Leave blank to keep current' : 'Enter password'}">
      </div>
      <div class="form-group">
        <label class="form-label">Status</label>
        <select class="form-control" id="u-active">
          <option value="1" ${u.IS_ACTIVE !== 0 ? 'selected' : ''}>Active</option>
          <option value="0" ${u.IS_ACTIVE === 0 ? 'selected' : ''}>Inactive (Blocked)</option>
        </select>
      </div>
    </div>
    <div style="margin-top:8px; padding:14px; border:1px solid var(--border); border-radius:12px; background:var(--surface2)">
      <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:10px">
        <strong style="font-size:13px">Module Access Mode</strong>
        <select id="u-mod-mode" class="form-select" style="width:auto; padding:6px 10px; font-size:12px" onchange="document.getElementById('u-custom-mods').style.display = this.value==='custom' ? 'grid' : 'none'">
          <option value="default" ${!isCustom ? 'selected' : ''}>Use Role Default</option>
          <option value="custom" ${isCustom ? 'selected' : ''}>Custom Checkboxes</option>
        </select>
      </div>
      <div id="u-custom-mods" style="display:${isCustom ? 'grid' : 'none'}; grid-template-columns:repeat(2,1fr); gap:8px">
        ${ASSIGNABLE_MODULES.map(m => `
          <label style="display:flex; align-items:center; gap:8px; font-size:12.5px; cursor:pointer">
            <input type="checkbox" class="u-mod-chk" value="${m.id}" ${!isCustom || customMods.includes(m.id) ? 'checked' : ''}>
            <span>${m.label}</span>
          </label>
        `).join('')}
      </div>
    </div>`;
}

function openAdd() {
  showModal(`<div class="modal-header"><h3 class="modal-title">Add User</h3><button class="modal-close" onclick="closeModal()">✕</button></div>
    <div class="modal-body">${formHTML()}</div>
    <div class="modal-footer"><button class="btn btn-outline" onclick="closeModal()">Cancel</button><button class="btn btn-primary" onclick="save()"><i class="fas fa-check"></i> Save User</button></div>`);
}

function openEdit(u) {
  showModal(`<div class="modal-header"><h3 class="modal-title">Edit User</h3><button class="modal-close" onclick="closeModal()">✕</button></div>
    <input type="hidden" id="u-id" value="${u.USER_ID}">
    <div class="modal-body">${formHTML(u)}</div>
    <div class="modal-footer"><button class="btn btn-outline" onclick="closeModal()">Cancel</button><button class="btn btn-primary" onclick="save()"><i class="fas fa-check"></i> Update</button></div>`);
}

async function save() {
  const pwd = document.getElementById('u-password').value;
  const id = parseInt(document.getElementById('u-id')?.value) || 0;
  if (!id && !pwd) return toast('Password is required for new users', 'warning');

  const mode = document.getElementById('u-mod-mode').value;
  let allowedModules = null;
  if (mode === 'custom') {
    allowedModules = Array.from(document.querySelectorAll('.u-mod-chk:checked')).map(c => c.value);
    if (!allowedModules.includes('index')) allowedModules.unshift('index');
  }

  const d = await apiCall('/api/users/index.php', 'POST', {
    user_id: id,
    username: document.getElementById('u-username').value,
    full_name: document.getElementById('u-fullname').value,
    role: document.getElementById('u-role').value,
    outlet_id: document.getElementById('u-outlet').value,
    is_active: document.getElementById('u-active').value,
    allowed_modules: allowedModules,
    password: pwd
  });
  if (d.success) {
    toast('User saved successfully', 'success');
    closeModal();
    load();
  } else {
    toast(d.error || 'Error saving user', 'error');
  }
}

init();
</script>
<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
