<?php $pageTitle = 'Room Management'; include dirname(__DIR__, 2) . '/admin/_header.php'; ?>

<div class="stat-grid">
  <div class="stat-card"><div class="stat-icon si-green"><i class="fas fa-door-open"></i></div><div><div class="stat-label">Free</div><div class="stat-value" id="s-free">—</div></div></div>
  <div class="stat-card"><div class="stat-icon si-red"><i class="fas fa-bed"></i></div><div><div class="stat-label">Occupied</div><div class="stat-value" id="s-occ">—</div></div></div>
  <div class="stat-card"><div class="stat-icon si-gold"><i class="fas fa-broom"></i></div><div><div class="stat-label">Cleaning</div><div class="stat-value" id="s-clean">—</div></div></div>
  <div class="stat-card"><div class="stat-icon si-teal"><i class="fas fa-layer-group"></i></div><div><div class="stat-label">Total Rooms</div><div class="stat-value" id="s-total">—</div></div></div>
</div>

<div id="room-cards" class="room-grid" style="margin-bottom:16px"></div>

<div class="card">
  <div class="card-header">
    <span class="card-title"><i class="fas fa-list" style="color:var(--primary)"></i> Room List</span>
    <div style="display:flex; gap:8px; flex-wrap:wrap">
      <button class="btn btn-outline btn-sm" onclick="load()"><i class="fas fa-sync"></i> Refresh</button>
      <button class="btn btn-primary btn-sm" onclick="openAdd()"><i class="fas fa-plus"></i> Add Room</button>
    </div>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Room</th><th>Type</th><th>Outlet</th><th>Status</th><th>Current Guest</th><th>Therapist</th><th>Change Status</th><th>Actions</th></tr></thead>
      <tbody id="tbody"></tbody>
    </table>
  </div>
</div>

<script>
const STATUS_ICONS = { free:'fa-door-open', occupied:'fa-bed', cleaning:'fa-broom', maintenance:'fa-wrench' };
const STATUS_COLORS = { free:'var(--green)', occupied:'var(--red)', cleaning:'var(--amber)', maintenance:'var(--muted)' };
let outlets = [];

async function loadOutlets() {
  const d = await apiCall('/api/outlets/index.php');
  if (d.success) outlets = d.outlets || [];
}

async function load() {
  const today = new Date().toISOString().split('T')[0];
  const d = await apiCall('/api/rooms/index.php?date=' + today);
  if (!d.success) return;
  const rooms = d.rooms || [];

  const counts = { free: 0, occupied: 0, cleaning: 0, maintenance: 0 };
  rooms.forEach(r => counts[r.LIVE_STATUS] = (counts[r.LIVE_STATUS] || 0) + 1);
  document.getElementById('s-free').textContent  = counts.free;
  document.getElementById('s-occ').textContent   = counts.occupied;
  document.getElementById('s-clean').textContent = counts.cleaning;
  document.getElementById('s-total').textContent = rooms.length;

  document.getElementById('room-cards').innerHTML = rooms.map(r => {
    const st = r.LIVE_STATUS || 'free';
    const bCls = st === 'free' ? 'bg-green' : st === 'occupied' ? 'bg-red' : st === 'cleaning' ? 'bg-amber' : 'bg-muted';
    return `
    <div class="room-card">
      <div class="status-dot dot-${st}"></div>
      <div style="width:40px; height:40px; margin:0 auto 8px; border-radius:11px; background:var(--surface2); display:flex; align-items:center; justify-content:center; color:${STATUS_COLORS[st] || 'var(--muted)'}; font-size:17px">
        <i class="fas ${STATUS_ICONS[st] || 'fa-door-open'}"></i>
      </div>
      <div style="font-weight:700; font-size:13.5px; margin-bottom:2px">${r.ROOM_NAME}</div>
      <div style="font-size:11px; color:var(--muted); margin-bottom:8px; text-transform:capitalize">${r.ROOM_TYPE} · ${r.OUTLET_NAME}</div>
      <span class="badge ${bCls}" style="width:100%; justify-content:center">
        ${st}${r.current_guest ? ' — ' + r.current_guest : ''}
      </span>
    </div>`;
  }).join('') || '<div class="card" style="grid-column:1/-1"><div class="card-body empty-state">No rooms added yet.</div></div>';

  document.getElementById('tbody').innerHTML = rooms.map(r => `<tr>
    <td><strong>${r.ROOM_NAME}</strong></td>
    <td><span class="badge bg-teal">${r.ROOM_TYPE}</span></td>
    <td>${r.OUTLET_NAME}</td>
    <td>${statusBadge(r.LIVE_STATUS)}</td>
    <td>${r.current_guest || '—'}</td>
    <td style="color:var(--teal)">${r.current_therapist || '—'}</td>
    <td>
      <select class="form-control" style="width:130px; padding:5px 8px; font-size:12px" onchange="changeStatus(${r.ROOM_ID},this.value)">
        <option value="free"        ${r.LIVE_STATUS==='free'?'selected':''}>Free</option>
        <option value="occupied"    ${r.LIVE_STATUS==='occupied'?'selected':''}>Occupied</option>
        <option value="cleaning"    ${r.LIVE_STATUS==='cleaning'?'selected':''}>Cleaning</option>
        <option value="maintenance" ${r.LIVE_STATUS==='maintenance'?'selected':''}>Maintenance</option>
      </select>
    </td>
    <td><div style="display:flex; gap:5px">
      <button class="btn btn-outline btn-xs" title="Edit" onclick="openEdit(${r.ROOM_ID},'${String(r.ROOM_NAME).replace(/'/g,"\\'")}','${r.ROOM_TYPE}','${r.IS_ACTIVE}')"><i class="fas fa-edit"></i></button>
      <button class="btn btn-danger btn-xs" title="Delete" onclick="delRoom(${r.ROOM_ID})"><i class="fas fa-trash"></i></button>
    </div></td>
  </tr>`).join('');
}

async function changeStatus(id, status) {
  const d = await apiCall('/api/rooms/index.php', 'PATCH', { room_id: id, status });
  if (d.success) { toast('Room status updated', 'success'); setTimeout(load, 400); }
  else toast(d.error, 'error');
}

function openAdd() {
  showModal(`
    <div class="modal-header"><h3 class="modal-title">Add Room</h3><button class="modal-close" onclick="closeModal()">✕</button></div>
    <div class="modal-body">
      <div class="grid-2">
        <div class="form-group"><label class="form-label">Room Code</label><input class="form-control" id="m-code" placeholder="e.g. RM-04"></div>
        <div class="form-group"><label class="form-label">Room Name</label><input class="form-control" id="m-name" placeholder="Room Name"></div>
        <div class="form-group"><label class="form-label">Type</label><select class="form-control" id="m-type"><option value="standard">Standard</option><option value="deluxe">Deluxe</option><option value="vip">VIP</option><option value="couple">Couple</option><option value="suite">Suite</option></select></div>
        <div class="form-group"><label class="form-label">Outlet</label><select class="form-control" id="m-outlet">${outlets.map(o => `<option value="${o.OUTLET_ID}">${o.OUTLET_NAME}</option>`).join('')}</select></div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline btn-sm" onclick="closeModal()">Cancel</button>
      <button class="btn btn-primary btn-sm" onclick="saveRoom()"><i class="fas fa-check"></i> Save Room</button>
    </div>`);
}

function openEdit(id, name, type) {
  showModal(`
    <div class="modal-header"><h3 class="modal-title">Edit Room</h3><button class="modal-close" onclick="closeModal()">✕</button></div>
    <input type="hidden" id="m-id" value="${id}">
    <div class="modal-body">
      <div class="grid-2">
        <div class="form-group"><label class="form-label">Room Name</label><input class="form-control" id="m-name" value="${name}"></div>
        <div class="form-group"><label class="form-label">Type</label><select class="form-control" id="m-type"><option value="standard" ${type==='standard'?'selected':''}>Standard</option><option value="deluxe" ${type==='deluxe'?'selected':''}>Deluxe</option><option value="vip" ${type==='vip'?'selected':''}>VIP</option><option value="couple" ${type==='couple'?'selected':''}>Couple</option><option value="suite" ${type==='suite'?'selected':''}>Suite</option></select></div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline btn-sm" onclick="closeModal()">Cancel</button>
      <button class="btn btn-primary btn-sm" onclick="saveRoom()"><i class="fas fa-check"></i> Update</button>
    </div>`);
}

async function saveRoom() {
  const d = await apiCall('/api/rooms/index.php', 'POST', {
    room_id:   parseInt(document.getElementById('m-id')?.value) || 0,
    room_code: document.getElementById('m-code')?.value || '',
    room_name: document.getElementById('m-name').value,
    room_type: document.getElementById('m-type').value,
    outlet_id: parseInt(document.getElementById('m-outlet')?.value) || 1,
    is_active: 1
  });
  if (d.success) { toast('Room saved', 'success'); closeModal(); load(); }
  else toast(d.error, 'error');
}

async function delRoom(id) {
  if (!confirm('Remove this room?')) return;
  const d = await apiCall('/api/rooms/index.php', 'DELETE', { room_id: id });
  if (d.success) { toast('Room removed', 'success'); load(); }
}

loadOutlets().then(load);
setInterval(load, 30000);
</script>
<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
