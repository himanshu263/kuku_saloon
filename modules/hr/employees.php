<?php $pageTitle = 'Team Members'; include dirname(__DIR__, 2) . '/admin/_header.php'; ?>

<div style="margin-bottom:25px">
    <div class="stats-grid" id="emp-stats" style="display:grid; grid-template-columns:repeat(4,1fr); gap:20px">
      <div class="stat-card" style="border-left:4px solid var(--primary)">
        <div class="stat-label">Total Staff</div>
        <div class="stat-value" id="s-total" style="color:var(--primary)">—</div>
      </div>
      <div class="stat-card" style="border-left:4px solid var(--green)">
        <div class="stat-label">Present Today</div>
        <div class="stat-value" id="s-present" style="color:var(--green)">—</div>
      </div>
      <div class="stat-card" style="border-left:4px solid var(--red)">
        <div class="stat-label">Absent</div>
        <div class="stat-value" id="s-absent" style="color:var(--red)">—</div>
      </div>
      <div class="stat-card" style="border-left:4px solid var(--amber)">
        <div class="stat-label">Late Arrival</div>
        <div class="stat-value" id="s-late" style="color:var(--amber)">—</div>
      </div>
    </div>
</div>

<div class="card">
  <div class="card-header" style="padding:15px 20px">
    <div style="display:flex;align-items:center;gap:15px;flex:1">
        <span class="card-title" style="margin:0">👥 Team Management</span>
        <input class="form-control" id="q" placeholder="Search name or code..." style="max-width:250px" oninput="load()">
        <select class="form-control" id="r-filter" style="width:140px" onchange="load()">
          <option value="">All Roles</option>
          <option value="therapist">Therapist</option>
          <option value="receptionist">Receptionist</option>
          <option value="manager">Manager</option>
        </select>
        <div class="emp-view-toggle">
            <div class="evt-btn active" id="btn-active" onclick="setStatus('active')">Active</div>
            <div class="evt-btn" id="btn-inactive" onclick="setStatus('inactive')">Inactive</div>
            <div class="evt-btn" id="btn-all" onclick="setStatus('all')">All</div>
        </div>
    </div>
    <div style="display:flex;align-items:center;gap:12px">
        <div class="emp-view-toggle">
            <div class="evt-btn active" id="btn-grid" onclick="setView('grid')"><i class="fas fa-th-large"></i></div>
            <div class="evt-btn" id="btn-table" onclick="setView('table')"><i class="fas fa-list"></i></div>
        </div>
        <a href="<?= APP_BASE ?>face_attendance.php" target="_blank" class="btn btn-outline btn-sm" title="Open mobile face attendance scanner">
          <i class="fas fa-face-smile"></i> Face Scanner
        </a>
        <button class="btn btn-primary" onclick="openAdd()"><i class="fas fa-plus"></i> Add Member</button>
    </div>
  </div>

  <div id="grid-view" class="card-body" style="background:var(--bg);padding:20px">
    <div class="emp-grid" id="emp-grid"></div>
  </div>

  <div id="table-view" class="table-wrap" style="display:none">
    <table>
      <thead><tr><th>Code</th><th>Name</th><th>Role</th><th>Outlet(s)</th><th>Mobile</th><th>Face ID</th><th>Status</th><th>Last Updated</th><th>Actions</th></tr></thead>
      <tbody id="tbody"></tbody>
    </table>
  </div>
</div>

<script>
let currentView = 'grid';
let currentStatus = 'active';
let employees = [];
let outlets = [];

async function loadOutlets() {
    const d = await apiCall('/api/outlets/index.php');
    if (d.success) outlets = d.outlets||[];
}

function highlightStatus() {
    const active = document.getElementById('m-active')?.checked;
    const la = document.getElementById('lbl-active');
    const li = document.getElementById('lbl-inactive');
    if (la) la.style.borderColor = active ? '#16a34a' : 'var(--border)';
    if (li) li.style.borderColor = !active ? '#dc2626' : 'var(--border)';
}

function fmtDt(dt) {
    if (!dt) return '—';
    const d = new Date(dt);
    const now = new Date();
    const diff = Math.floor((now - d) / 60000);
    if (diff < 1)   return 'just now';
    if (diff < 60)  return diff + 'm ago';
    if (diff < 1440) return Math.floor(diff/60) + 'h ago';
    return d.toLocaleDateString('en-IN', {day:'2-digit', month:'short'}) + ' ' + d.toLocaleTimeString('en-IN', {hour:'2-digit', minute:'2-digit', hour12:true});
}

function setStatus(s) {
    currentStatus = s;
    ['active','inactive','all'].forEach(x => document.getElementById('btn-'+x).classList.toggle('active', x===s));
    load();
}

async function load() {
  const q = document.getElementById('q').value;
  const r = document.getElementById('r-filter').value;
  const d = await apiCall('/api/employees/index.php?q='+encodeURIComponent(q)+'&role='+r+'&status='+currentStatus);
  if (!d.success) return;
  employees = d.employees||[];
  
  // Stats
  const total   = employees.filter(e=>e.IS_ACTIVE==1).length;
  const present = employees.filter(e=>e.today_status==='present'||e.today_status==='late').length;
  const absent  = employees.filter(e=>!e.today_status && e.IS_ACTIVE==1).length;
  const late    = employees.filter(e=>e.today_status==='late').length;
  document.getElementById('s-total').textContent   = total;
  document.getElementById('s-present').textContent = present;
  document.getElementById('s-absent').textContent  = absent;
  document.getElementById('s-late').textContent    = late;

  render();
}

function setView(v) {
    currentView = v;
    document.getElementById('grid-view').style.display = v === 'grid' ? 'block' : 'none';
    document.getElementById('table-view').style.display = v === 'table' ? 'block' : 'none';
    document.getElementById('btn-grid').classList.toggle('active', v === 'grid');
    document.getElementById('btn-table').classList.toggle('active', v === 'table');
    render();
}

function render() {
    if (currentView === 'grid') renderGrid();
    else renderTable();
}

function renderGrid() {
    const grid = document.getElementById('emp-grid');
    if (!employees.length) {
        grid.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:100px;color:var(--muted)">' +
                         '<i class="fas fa-users-slash" style="font-size:48px;display:block;margin-bottom:15px;opacity:0.3"></i>' +
                         'No team members found</div>';
        return;
    }
    grid.innerHTML = employees.map(e => {
        const initials = (e.EMP_NAME || '??').trim().split(/\s+/).map(n => n[0]).join('').toUpperCase().slice(0, 2);
        const statusClass = e.today_status ? 'online' : 'offline';
        const statusLabel = e.today_status ? (e.today_status === 'late' ? 'Late' : 'Present') : 'Offline';
        const avatarColor = `hsl(${(e.EMP_ID * 137) % 360}, 60%, 50%)`;
        
        return `
        <div class="emp-card" onclick="openEdit(${e.EMP_ID})">
            <div class="ec-header">
                ${e.FACE_IMAGE 
                    ? `<img src="${e.FACE_IMAGE}" class="ec-avatar" style="object-fit:cover">` 
                    : `<div class="ec-avatar" style="background:${avatarColor}">${initials}</div>`
                }
                <div style="flex:1;overflow:hidden">
                    <div class="ec-name" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${e.EMP_NAME}</div>
                    <div class="ec-role">${e.ROLE} • ${e.EMP_CODE}</div>
                </div>
            </div>
            <div class="ec-stats">
                <div class="ec-stat-box">
                    <div class="ec-stat-val">${e.services_today||0}</div>
                    <div class="ec-stat-lbl">Services</div>
                </div>
                <div class="ec-stat-box">
                    <div class="ec-stat-val">${e.in_time ? e.in_time.slice(0,5) : '—'}</div>
                    <div class="ec-stat-lbl">In Time</div>
                </div>
            </div>
            <div class="ec-footer">
                <div style="display:flex;flex-direction:column;gap:3px">
                    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap">
                        <div class="ec-status ${statusClass}">${statusLabel}</div>
                        ${e.has_face == 1
                            ? '<span class="badge" style="background:rgba(22,163,74,.14);color:#15803d;font-size:10px;padding:3px 8px;border-radius:20px;font-weight:700"><i class="fas fa-face-smile"></i> Face Ready</span>'
                            : '<span class="badge" style="background:rgba(217,119,6,.12);color:#b45309;font-size:10px;padding:3px 8px;border-radius:20px;font-weight:700"><i class="fas fa-camera"></i> No Face</span>'}
                        ${e.IS_ACTIVE==0 ? '<span class="badge" style="background:rgba(239,68,68,.12);color:#dc2626;font-size:10px;padding:3px 8px;border-radius:20px;font-weight:700">Inactive</span>' : ''}
                    </div>
                    ${e.UPDATED_AT ? `<div style="font-size:10px;color:var(--muted)">Updated: ${fmtDt(e.UPDATED_AT)}</div>` : ''}
                </div>
                <div style="display:flex;gap:6px">
                    <button class="btn btn-icon btn-sm" style="background:rgba(184,134,11,.12);color:var(--primary)" onclick="event.stopPropagation();openFaceEnroll(${e.EMP_ID},'${e.EMP_CODE}','${(e.EMP_NAME||'').replace(/'/g,"\\'")}',${e.has_face==1?1:0})" title="Enroll / Update Face"><i class="fas fa-camera"></i></button>
                    <button class="btn btn-icon btn-sm" style="background:var(--surface2)" onclick="event.stopPropagation();resetPass(${e.EMP_ID},'${e.EMP_CODE}')" title="Reset Password"><i class="fas fa-key"></i></button>
                    ${e.IS_ACTIVE==1
                        ? `<button class="btn btn-icon btn-sm btn-red" onclick="event.stopPropagation();toggleActive(${e.EMP_ID},0)" title="Deactivate"><i class="fas fa-user-slash"></i></button>`
                        : `<button class="btn btn-icon btn-sm" style="background:rgba(34,197,94,.15);color:#16a34a" onclick="event.stopPropagation();toggleActive(${e.EMP_ID},1)" title="Activate"><i class="fas fa-user-check"></i></button>`
                    }
                </div>
            </div>
        </div>`;
    }).join('');
}

function renderTable() {
    const tbody = document.getElementById('tbody');
    tbody.innerHTML = employees.length
    ? employees.map(e => `<tr style="${e.IS_ACTIVE==0 ? 'opacity:0.6' : ''}">
        <td style="color:var(--muted);font-size:12px">${e.EMP_CODE}</td>
        <td><strong>${e.EMP_NAME}</strong></td>
        <td><span class="badge bg-teal">${e.ROLE}</span></td>
        <td style="font-size:12px">${e.outlet_names||'—'}</td>
        <td>${e.MOBILE||'—'}</td>
        <td>${e.has_face==1 ? '<span class="badge" style="background:rgba(22,163,74,.14);color:#15803d"><i class="fas fa-check-circle"></i> Enrolled</span>' : '<span class="badge" style="background:rgba(217,119,6,.12);color:#b45309">Not Set</span>'}</td>
        <td>${e.IS_ACTIVE==1 ? '<span class="badge" style="background:rgba(34,197,94,.12);color:#15803d">Active</span>' : '<span class="badge" style="background:rgba(239,68,68,.12);color:#dc2626">Inactive</span>'}</td>
        <td style="font-size:12px;color:var(--muted)">${fmtDt(e.UPDATED_AT)}</td>
        <td><div style="display:flex;gap:5px">
          <button class="btn btn-sm btn-icon" style="background:rgba(184,134,11,.12);color:var(--primary)" onclick="openFaceEnroll(${e.EMP_ID},'${e.EMP_CODE}','${(e.EMP_NAME||'').replace(/'/g,"\\'")}',${e.has_face==1?1:0})" title="Enroll Face"><i class="fas fa-camera"></i></button>
          <button class="btn btn-teal btn-sm btn-icon" onclick="openEdit(${e.EMP_ID})" title="Edit"><i class="fas fa-edit"></i></button>
          ${e.IS_ACTIVE==1
            ? `<button class="btn btn-red btn-sm btn-icon" onclick="toggleActive(${e.EMP_ID},0)" title="Deactivate"><i class="fas fa-user-slash"></i></button>`
            : `<button class="btn btn-sm btn-icon" style="background:rgba(34,197,94,.15);color:#16a34a" onclick="toggleActive(${e.EMP_ID},1)" title="Activate"><i class="fas fa-user-check"></i></button>`
          }
        </div></td>
      </tr>`).join('')
    : '<tr><td colspan="9" style="text-align:center;color:var(--muted);padding:24px">No team members found</td></tr>';
}

function formHTML(e={}) {
  const avatarColor = `hsl(${(e.EMP_ID * 137) % 360}, 60%, 50%)`;
  const initials = (e.EMP_NAME || '??').trim().split(/\s+/).map(n => n[0]).join('').toUpperCase().slice(0, 2);

  return `
    <div style="display:flex; flex-direction:column; align-items:center; gap:10px; margin-bottom:20px">
        <div id="photo-preview" onclick="document.getElementById('m-photo-input').click()" 
             style="width:90px; height:90px; border-radius:18px; background:${e.FACE_IMAGE ? `url(${e.FACE_IMAGE})` : avatarColor}; 
                    background-size:cover; background-position:center; cursor:pointer; 
                    display:flex; align-items:center; justify-content:center; color:#fff; font-size:28px; font-weight:800;
                    border:3px solid var(--border); box-shadow:var(--shadow-lg); overflow:hidden; position:relative">
            ${e.FACE_IMAGE ? '' : initials}
            <div style="position:absolute; inset:0; background:rgba(0,0,0,0.3); color:#fff; display:none; align-items:center; justify-content:center; border-radius:18px" id="photo-overlay">
                <i class="fas fa-camera"></i>
            </div>
        </div>
        ${e.EMP_ID ? `<button type="button" class="btn btn-outline btn-sm" onclick="openFaceEnroll(${e.EMP_ID},'${e.EMP_CODE}','${(e.EMP_NAME||'').replace(/'/g,"\\'")}',${e.has_face==1?1:0})"><i class="fas fa-face-smile" style="color:var(--primary)"></i> ${e.has_face==1?'Update Enrolled Face':'Enroll Face for Attendance'}</button>` : ''}
        <input type="file" id="m-photo-input" style="display:none" accept="image/*" onchange="previewPhoto(this)">
        <input type="hidden" id="m-photo-data" value="${e.FACE_IMAGE || ''}">
    </div>

    <div class="form-grid-2" style="padding:0">
      <div class="form-group"><label class="form-label">Employee Code *</label><input class="form-control" id="m-code" value="${e.EMP_CODE||''}"></div>
      <div class="form-group"><label class="form-label">Full Name *</label><input class="form-control" id="m-name" value="${e.EMP_NAME||''}"></div>
      <div class="form-group"><label class="form-label">Mobile</label><input class="form-control" id="m-mob" value="${e.MOBILE||''}"></div>
      <div class="form-group"><label class="form-label">Email</label><input class="form-control" id="m-email" value="${e.EMAIL||''}"></div>
      <div class="form-group"><label class="form-label">Gender</label><select class="form-control" id="m-gender"><option value="">—</option><option value="female" ${e.GENDER==='female'?'selected':''}>Female</option><option value="male" ${e.GENDER==='male'?'selected':''}>Male</option></select></div>
      <div class="form-group"><label class="form-label">Role</label>
        <select class="form-control" id="m-role">
          <option value="therapist" ${e.ROLE==='therapist'?'selected':''}>Therapist</option>
          <option value="receptionist" ${e.ROLE==='receptionist'?'selected':''}>Receptionist</option>
          <option value="manager" ${e.ROLE==='manager'?'selected':''}>Manager</option>
          <option value="stylist" ${e.ROLE==='stylist'?'selected':''}>Stylist</option>
          <option value="beautician" ${e.ROLE==='beautician'?'selected':''}>Beautician</option>
          <option value="assistant" ${e.ROLE==='assistant'?'selected':''}>Assistant</option>
        </select>
      </div>
      <div class="form-group"><label class="form-label">Designation</label><input class="form-control" id="m-desig" value="${e.DESIGNATION||''}"></div>
      <div class="form-group"><label class="form-label">Joining Date</label><input class="form-control" id="m-join" type="date" value="${e.JOINING_DATE||''}"></div>
      <div class="form-group"><label class="form-label">Basic Salary (₹)</label><input class="form-control" id="m-sal" type="number" value="${e.BASIC_SALARY||0}"></div>
      <div class="form-group"><label class="form-label">Outlet</label><select class="form-control" id="m-outlet">${outlets.map(o => `<option value="${o.OUTLET_ID}">${o.OUTLET_NAME}</option>`).join('')}</select></div>
    </div>
    ${e.EMP_ID ? `
    <div class="form-group" style="margin-top:4px">
      <label class="form-label">Status</label>
      <div style="display:flex;gap:10px">
        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;padding:10px 16px;border-radius:8px;border:2px solid var(--border);flex:1;transition:0.2s" id="lbl-active">
          <input type="radio" name="m-status" id="m-active" value="1" ${e.IS_ACTIVE==1?'checked':''} onchange="highlightStatus()">
          <span style="color:#15803d;font-weight:600"><i class="fas fa-user-check"></i> Active</span>
          <span style="font-size:11px;color:var(--muted);margin-left:4px">— appears in billing</span>
        </label>
        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;padding:10px 16px;border-radius:8px;border:2px solid var(--border);flex:1;transition:0.2s" id="lbl-inactive">
          <input type="radio" name="m-status" id="m-inactive" value="0" ${e.IS_ACTIVE==0?'checked':''} onchange="highlightStatus()">
          <span style="color:#dc2626;font-weight:600"><i class="fas fa-user-slash"></i> Inactive</span>
          <span style="font-size:11px;color:var(--muted);margin-left:4px">— hidden from billing</span>
        </label>
      </div>
    </div>` : ''}
    ${!e.EMP_ID?`<div class="form-group"><label class="form-label">Login Password</label><input class="form-control" id="m-pass" type="password" placeholder="Set initial password"></div>`:''}`;
}

function openAdd() {
  showModal(`
    <div class="modal-header"><h3 class="modal-title">Add Member</h3><button class="modal-close" onclick="closeModal()">✕</button></div>
    <div style="padding:22px;overflow-y:auto;max-height:65vh">${formHTML()}</div>
    <div class="modal-footer">
      <button class="btn btn-outline" onclick="closeModal()">Cancel</button>
      <button class="btn btn-primary" onclick="save()"><i class="fas fa-check"></i> Save Member</button>
    </div>`);
}

async function openEdit(id) {
  const d = await apiCall('/api/employees/index.php?emp_id='+id);
  if (!d.success||!d.employee) return;
  const e = d.employee;
  showModal(`
    <div class="modal-header"><h3 class="modal-title">Edit Member</h3><button class="modal-close" onclick="closeModal()">✕</button></div>
    <input type="hidden" id="m-id" value="${e.EMP_ID}">
    <div style="padding:22px;overflow-y:auto;max-height:65vh">${formHTML(e)}</div>
    <div class="modal-footer">
      <button class="btn btn-outline" onclick="closeModal()">Cancel</button>
      <button class="btn btn-primary" onclick="save()"><i class="fas fa-check"></i> Update</button>
    </div>`);
  if (e.outlet_ids?.length) document.getElementById('m-outlet').value = e.outlet_ids[0];
  highlightStatus();
}

async function save() {
  const payload = {
    emp_id:      parseInt(document.getElementById('m-id')?.value)||0,
    emp_code:    document.getElementById('m-code').value.trim(),
    emp_name:    document.getElementById('m-name').value.trim(),
    mobile:      document.getElementById('m-mob').value.trim(),
    email:       document.getElementById('m-email').value.trim(),
    gender:      document.getElementById('m-gender').value,
    role:        document.getElementById('m-role').value,
    designation: document.getElementById('m-desig').value.trim(),
    joining_date:document.getElementById('m-join').value,
    basic_salary:parseFloat(document.getElementById('m-sal').value)||0,
    outlet_ids:  [parseInt(document.getElementById('m-outlet').value)],
    is_active:   document.getElementById('m-active') ? (document.getElementById('m-active').checked ? 1 : 0) : 1
  };
  const pass = document.getElementById('m-pass');
  if (pass?.value) payload.password = pass.value;
  
  // Add Photo
  const photo = document.getElementById('m-photo-data').value;
  if (photo) payload.face_image = photo;

  if (!payload.emp_code||!payload.emp_name) { toast('Code and name required','error'); return; }
  const d = await apiCall('/api/employees/index.php','POST',payload);
  if (d.success) { toast(d.message,'success'); closeModal(); load(); }
  else toast(d.error,'error');
}

function resetPass(id, code) {
  showModal(`
    <div class="modal-header"><h3 class="modal-title">Reset Password — ${code}</h3><button class="modal-close" onclick="closeModal()">✕</button></div>
    <div style="padding:20px">
        <div class="form-group"><label class="form-label">New Password</label><input class="form-control" id="np" type="password"></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" onclick="closeModal()">Cancel</button>
      <button class="btn btn-primary" onclick="doReset(${id})">Reset</button>
    </div>`);
}

async function doReset(id) {
  const pass = document.getElementById('np').value;
  if (!pass) { toast('Enter password','error'); return; }
  const d = await apiCall('/api/employees/index.php','POST',{emp_id:id,password:pass});
  if (d.success) { toast('Password updated','success'); closeModal(); }
  else toast(d.error,'error');
}

async function toggleActive(id, activate) {
  const msg = activate ? 'Activate this member?' : 'Deactivate this member? They will no longer appear in billing.';
  if (!confirm(msg)) return;
  const d = await apiCall('/api/employees/index.php','DELETE',{emp_id:id, is_active: activate});
  if (d.success) { toast(activate ? 'Member activated' : 'Member deactivated','success'); load(); }
  else toast(d.error,'error');
}

function previewPhoto(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('photo-preview');
            preview.style.backgroundImage = `url(${e.target.result})`;
            preview.textContent = '';
            document.getElementById('m-photo-data').value = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    }
}

loadOutlets().then(load);

// ═══════════════════════════════════════════════════
//  ADMIN FACE ENROLLMENT (Live Camera or Photo Upload)
// ═══════════════════════════════════════════════════
const FACE_MODELS_URL = 'https://raw.githubusercontent.com/justadudewhohacks/face-api.js/master/weights';
let feModelsLoaded = false;
let feStream = null;
let feFacing = 'user';
let feDescriptor = null;
let feSnapshot = null;
let feTargetEmpId = 0;

function stopEnrollCam() {
    if (feStream) {
        feStream.getTracks().forEach(t => t.stop());
        feStream = null;
    }
}

function closeFaceModal() {
    stopEnrollCam();
    closeModal();
}

function feStatus(msg, type = '') {
    const el = document.getElementById('fe-status');
    if (!el) return;
    el.textContent = msg;
    el.style.background = type === 'ok' ? 'rgba(22,163,74,.14)' : type === 'err' ? 'rgba(220,38,38,.12)' : 'var(--surface2)';
    el.style.color = type === 'ok' ? '#15803d' : type === 'err' ? '#b91c1c' : 'var(--muted)';
}

async function feLoadModels() {
    if (feModelsLoaded) return true;
    feStatus('Loading face recognition models (first time takes a few seconds)...');
    await Promise.all([
        faceapi.nets.tinyFaceDetector.loadFromUri(FACE_MODELS_URL),
        faceapi.nets.faceLandmark68Net.loadFromUri(FACE_MODELS_URL),
        faceapi.nets.faceRecognitionNet.loadFromUri(FACE_MODELS_URL)
    ]);
    feModelsLoaded = true;
    return true;
}

function openFaceEnroll(empId, empCode, empName, hasFace) {
    stopEnrollCam();
    feTargetEmpId = empId;
    feDescriptor = null;
    feSnapshot = null;

    showModal(`
      <div class="modal-header">
        <h3 class="modal-title"><i class="fas fa-face-smile" style="color:var(--primary)"></i> Enroll Face — ${empName} (${empCode})</h3>
        <button class="modal-close" onclick="closeFaceModal()">✕</button>
      </div>
      <div style="padding:18px 20px;display:flex;flex-direction:column;gap:12px">
        <div style="display:flex;gap:6px;background:var(--surface2);padding:4px;border-radius:10px">
          <button type="button" class="btn btn-sm" id="fe-tab-cam" onclick="feSwitchTab('cam')" style="flex:1;justify-content:center;background:var(--primary);color:#fff;border-radius:7px">
            <i class="fas fa-video"></i> Live Camera
          </button>
          <button type="button" class="btn btn-sm" id="fe-tab-up" onclick="feSwitchTab('up')" style="flex:1;justify-content:center;background:transparent;color:var(--muted);border-radius:7px">
            <i class="fas fa-upload"></i> Upload Photo
          </button>
        </div>

        <div id="fe-cam-pane" style="text-align:center">
          <div id="fe-preview-box" style="width:100%;max-width:300px;aspect-ratio:4/3;margin:0 auto 10px;border-radius:16px;background:#10131a;border:2px dashed var(--border);display:flex;align-items:center;justify-content:center;overflow:hidden;position:relative;color:#cbd5e1">
            <span><i class="fas fa-camera" style="font-size:32px;display:block;margin-bottom:6px;opacity:.6"></i>Tap Start Camera</span>
          </div>
          <div style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap">
            <button type="button" class="btn btn-outline btn-sm" onclick="feStartCamera()"><i class="fas fa-video"></i> Start Camera</button>
            <button type="button" class="btn btn-outline btn-sm" id="fe-flip-btn" style="display:none" onclick="feFlipCamera()"><i class="fas fa-rotate"></i> Flip</button>
            <button type="button" class="btn btn-primary btn-sm" id="fe-cap-btn" disabled onclick="feCaptureCamera()"><i class="fas fa-circle-dot"></i> Capture Face</button>
          </div>
        </div>

        <div id="fe-up-pane" style="display:none;text-align:center">
          <div id="fe-up-preview" onclick="document.getElementById('fe-file').click()" style="width:100%;max-width:300px;aspect-ratio:4/3;margin:0 auto 10px;border-radius:16px;background:var(--surface2);border:2px dashed var(--border);display:flex;flex-direction:column;align-items:center;justify-content:center;cursor:pointer;overflow:hidden;color:var(--muted)">
            <i class="fas fa-cloud-upload-alt" style="font-size:34px;margin-bottom:8px;color:var(--primary)"></i>
            <span style="font-size:13px;font-weight:600">Tap to choose a clear front-facing photo</span>
            <span style="font-size:11px;margin-top:2px">JPG, PNG, or WEBP</span>
          </div>
          <input type="file" id="fe-file" accept="image/jpeg,image/png,image/webp" style="display:none" onchange="feHandleFile(this)">
        </div>

        <div id="fe-status" style="padding:10px 12px;border-radius:10px;background:var(--surface2);color:var(--muted);font-size:12.5px;font-weight:600;text-align:center">
          Use good lighting and look straight at the camera. One face only.
        </div>
      </div>
      <div class="modal-footer" style="justify-content:space-between;flex-wrap:wrap;gap:8px">
        <div>
          ${hasFace ? `<button type="button" class="btn btn-outline btn-sm" style="color:var(--red);border-color:rgba(220,38,38,.35)" onclick="feRemoveFace()"><i class="fas fa-trash"></i> Remove Face</button>` : ''}
        </div>
        <div style="display:flex;gap:8px">
          <button type="button" class="btn btn-outline" onclick="closeFaceModal()">Cancel</button>
          <button type="button" class="btn btn-primary" id="fe-save-btn" disabled onclick="feSaveFace()"><i class="fas fa-check"></i> Save Face</button>
        </div>
      </div>
    `);
}

function feSwitchTab(tab) {
    const isCam = tab === 'cam';
    if (!isCam) stopEnrollCam();
    document.getElementById('fe-cam-pane').style.display = isCam ? 'block' : 'none';
    document.getElementById('fe-up-pane').style.display  = isCam ? 'none'  : 'block';
    document.getElementById('fe-tab-cam').style.cssText = `flex:1;justify-content:center;border-radius:7px;background:${isCam?'var(--primary)':'transparent'};color:${isCam?'#fff':'var(--muted)'}`;
    document.getElementById('fe-tab-up').style.cssText  = `flex:1;justify-content:center;border-radius:7px;background:${!isCam?'var(--primary)':'transparent'};color:${!isCam?'#fff':'var(--muted)'}`;
    feDescriptor = null;
    feSnapshot = null;
    document.getElementById('fe-save-btn').disabled = true;
}

async function feStartCamera() {
    stopEnrollCam();
    feDescriptor = null;
    document.getElementById('fe-save-btn').disabled = true;
    try {
        await feLoadModels();
        feStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: feFacing, width: { ideal: 640 }, height: { ideal: 480 } }, audio: false });
        const box = document.getElementById('fe-preview-box');
        box.innerHTML = `<video id="fe-video" autoplay muted playsinline style="width:100%;height:100%;object-fit:cover;${feFacing==='user'?'transform:scaleX(-1)':''}"></video>`;
        document.getElementById('fe-video').srcObject = feStream;
        document.getElementById('fe-cap-btn').disabled = false;
        document.getElementById('fe-flip-btn').style.display = 'inline-flex';
        feStatus('Camera ready — look straight and tap Capture Face.');
    } catch (e) {
        feStatus('Camera error: ' + e.message, 'err');
    }
}

async function feFlipCamera() {
    feFacing = feFacing === 'user' ? 'environment' : 'user';
    await feStartCamera();
}

function feMakeThumb(sourceEl, w, h) {
    const canvas = document.createElement('canvas');
    const size = Math.min(w, h);
    canvas.width = 240;
    canvas.height = 240;
    const ctx = canvas.getContext('2d');
    const sx = (w - size) / 2;
    const sy = (h - size) / 2;
    ctx.drawImage(sourceEl, sx, sy, size, size, 0, 0, 240, 240);
    return canvas.toDataURL('image/jpeg', 0.8);
}

async function feCaptureCamera() {
    const video = document.getElementById('fe-video');
    if (!video || video.readyState < 2) return;
    feStatus('Analyzing face...');
    try {
        const det = await faceapi
            .detectSingleFace(video, new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.45 }))
            .withFaceLandmarks()
            .withFaceDescriptor();
        if (!det) {
            feStatus('No clear face detected — center your face with good light and retry.', 'err');
            return;
        }
        feDescriptor = Array.from(det.descriptor);
        feSnapshot = feMakeThumb(video, video.videoWidth, video.videoHeight);
        stopEnrollCam();
        document.getElementById('fe-preview-box').innerHTML = `<img src="${feSnapshot}" style="width:100%;height:100%;object-fit:cover">`;
        document.getElementById('fe-cap-btn').disabled = true;
        document.getElementById('fe-flip-btn').style.display = 'none';
        document.getElementById('fe-save-btn').disabled = false;
        feStatus('✅ Face detected clearly! Click Save Face to enroll.', 'ok');
    } catch (e) {
        feStatus('Detection failed: ' + e.message, 'err');
    }
}

async function feHandleFile(input) {
    const file = input.files?.[0];
    if (!file) return;
    feDescriptor = null;
    feSnapshot = null;
    document.getElementById('fe-save-btn').disabled = true;
    const url = URL.createObjectURL(file);
    const img = new Image();
    img.onload = async () => {
        document.getElementById('fe-up-preview').innerHTML = `<img src="${url}" style="width:100%;height:100%;object-fit:cover">`;
        try {
            await feLoadModels();
            feStatus('Detecting face in photo...');
            const det = await faceapi
                .detectSingleFace(img, new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.4 }))
                .withFaceLandmarks()
                .withFaceDescriptor();
            if (!det) {
                feStatus('No face found in photo — try a clear, front-facing photo.', 'err');
                URL.revokeObjectURL(url);
                return;
            }
            feDescriptor = Array.from(det.descriptor);
            feSnapshot = feMakeThumb(img, img.naturalWidth, img.naturalHeight);
            document.getElementById('fe-save-btn').disabled = false;
            feStatus('✅ Face extracted from photo! Click Save Face to enroll.', 'ok');
        } catch (e) {
            feStatus('Face detection error: ' + e.message, 'err');
        }
        URL.revokeObjectURL(url);
    };
    img.src = url;
}

async function feSaveFace() {
    if (!feTargetEmpId || !feDescriptor) return;
    const btn = document.getElementById('fe-save-btn');
    btn.disabled = true;
    const d = await apiCall('/api/employees/index.php', 'POST', {
        action: 'enroll_face',
        emp_id: feTargetEmpId,
        face_descriptor: feDescriptor,
        face_image: feSnapshot
    });
    if (d.success) {
        toast(d.message, 'success');
        closeFaceModal();
        load();
    } else {
        btn.disabled = false;
        feStatus(d.error || 'Failed to save face', 'err');
    }
}

async function feRemoveFace() {
    if (!confirm('Remove enrolled face data for this staff member? They can still clock in using ID/Mobile.')) return;
    const d = await apiCall('/api/employees/index.php', 'POST', {
        action: 'remove_face',
        emp_id: feTargetEmpId
    });
    if (d.success) {
        toast(d.message, 'success');
        closeFaceModal();
        load();
    } else {
        feStatus(d.error || 'Failed to remove face', 'err');
    }
}
</script>
<script src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script>

<style>
.emp-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 18px; }
.emp-card { background: var(--surface); border-radius: var(--radius); border: 1px solid var(--border); overflow: hidden; cursor: pointer; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); position: relative; }
.emp-card:hover { transform: translateY(-4px); box-shadow: var(--shadow-lg); border-color: var(--primary); }

.ec-header { padding: 18px; display: flex; align-items: center; gap: 14px; border-bottom: 1px solid var(--border); }
.ec-avatar { width: 52px; height: 52px; border-radius: 12px; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 18px; font-weight: 800; box-shadow: 0 3px 8px rgba(0,0,0,0.1); flex-shrink: 0; }
.ec-name { font-weight: 700; font-size: 15px; color: var(--text); margin-bottom: 2px; }
.ec-role { font-size: 11px; color: var(--muted); font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }

.ec-stats { padding: 14px 18px; display: grid; grid-template-columns: 1fr 1fr; gap: 14px; background: var(--surface2); }
.ec-stat-box { text-align: center; }
.ec-stat-val { font-weight: 800; font-size: 15px; color: var(--primary); }
.ec-stat-lbl { font-size: 10px; color: var(--muted); text-transform: uppercase; margin-top: 2px; }

.ec-footer { padding: 12px 18px; display: flex; align-items: center; justify-content: space-between; border-top: 1px solid var(--border); }
.ec-status { font-size: 11px; font-weight: 700; padding: 4px 10px; border-radius: 20px; display: flex; align-items: center; gap: 5px; }
.ec-status::before { content: ''; width: 6px; height: 6px; border-radius: 50%; }

.ec-status.online { background: rgba(34,197,94,.12); color: #15803d; }
.ec-status.online::before { background: #16a34a; }
.ec-status.offline { background: var(--surface2); color: var(--muted); }
.ec-status.offline::before { background: var(--muted); }

.evt-btn { padding: 8px 12px; border-radius: 8px; cursor: pointer; color: var(--muted); transition: 0.2s; }
.evt-btn.active { background: var(--grad); color: #fff; }
.emp-view-toggle { background: var(--surface2); padding: 3px; border-radius: 10px; display: flex; }
</style>
<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
