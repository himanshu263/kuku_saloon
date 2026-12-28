<?php $pageTitle = 'Salon Stations'; include dirname(__DIR__, 2) . '/admin/_header.php'; ?>

<style>
.station-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(210px, 1fr));
    gap: 12px;
    padding: 4px 0;
}
.station-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 16px;
    position: relative;
    transition: all 0.2s var(--transition);
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    box-shadow: var(--shadow-xs);
}
.station-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-lg);
    border-color: var(--primary);
}
.station-icon-wrapper {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    background: var(--surface2);
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 10px 0 10px;
    font-size: 20px;
    transition: 0.2s;
}
.station-card:hover .station-icon-wrapper {
    background: var(--primary-light);
    color: var(--primary);
}
.status-indicator {
    position: absolute;
    top: 20px;
    right: 20px;
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.status-pulse {
    width: 8px;
    height: 8px;
    border-radius: 50%;
}
.pulse-free { background: var(--green); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.4); animation: pulse-green 2s infinite; }
.pulse-occupied { background: var(--red); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.4); animation: pulse-red 2s infinite; }

@keyframes pulse-green {
    0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
    70% { transform: scale(1); box-shadow: 0 0 0 10px rgba(16, 185, 129, 0); }
    100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
}
@keyframes pulse-red {
    0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7); }
    70% { transform: scale(1); box-shadow: 0 0 0 10px rgba(239, 68, 68, 0); }
    100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
}

.station-type-tag {
    font-size: 10px;
    font-weight: 800;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: 1px;
    background: var(--surface2);
    padding: 2px 10px;
    border-radius: 20px;
    margin-bottom: 8px;
}
</style>

<div class="card" style="background:transparent; border:none; box-shadow:none">
  <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:25px">
    <div>
        <h2 style="font-family:'Playfair Display',serif; color:var(--primary); margin:0; font-size:28px">Chair & Station Layout</h2>
        <p style="color:var(--muted); margin:5px 0 0">Real-time occupancy and status management.</p>
    </div>
    <button class="btn btn-primary" onclick="openAdd()"><i class="fas fa-plus"></i> Add New Station</button>
  </div>
  <div class="station-grid" id="station-grid"></div>
</div>

<script>
async function load() {
  const oid = window.USER.outlet_id || '';
  const d = await apiCall(`/api/stations/index.php?outlet_id=${oid}`);
  if (!d.success) return;
  document.getElementById('station-grid').innerHTML = d.stations.map(s => {
    const isFree = s.LIVE_STATUS === 'free';
    const statusCls = isFree ? 'pulse-free' : 'pulse-occupied';
    const btnCls = isFree ? 'btn-outline' : 'btn-primary';
    
    return `
    <div class="station-card">
      <div class="status-indicator" style="color:${isFree ? 'var(--green)' : 'var(--red)'}">
        <div class="status-pulse ${statusCls}"></div>
        ${s.LIVE_STATUS}
      </div>
      
      <div class="station-icon-wrapper">
        ${getIcon(s.STATION_TYPE)}
      </div>

      <div class="station-type-tag">${s.STATION_TYPE}</div>
      <div style="font-weight:800; font-size:18px; margin-bottom:4px; color:var(--primary)">${s.STATION_NAME}</div>
      <div style="color:var(--muted); font-size:12px; font-family:monospace; margin-bottom:20px">${s.STATION_CODE}</div>
      
      <div style="display:flex; gap:10px; width:100%; margin-top:auto">
        <button class="btn ${btnCls}" style="flex:1; justify-content:center; font-size:13px" 
                onclick="updateStatus(${s.STATION_ID},'${isFree ? 'occupied':'free'}')">
          ${isFree ? '<i class="fas fa-user-check"></i> Occupy' : '<i class="fas fa-undo"></i> Set Free'}
        </button>
        <button class="btn btn-outline" style="width:40px; justify-content:center" onclick='openEdit(${JSON.stringify(s)})'>
          <i class="fas fa-pen"></i>
        </button>
      </div>
    </div>
  `}).join('');
}

function getIcon(type) {
  const icons = { 
    hair: '<i class="fas fa-scissors"></i>', 
    skin: '<i class="fas fa-wand-magic-sparkles"></i>', 
    makeup: '<i class="fas fa-paint-brush"></i>', 
    pedicure: '<i class="fas fa-shoe-prints"></i>', 
    manicure: '<i class="fas fa-hand-sparkles"></i>', 
    general: '<i class="fas fa-chair"></i>' 
  };
  return icons[type] || '<i class="fas fa-chair"></i>';
}

function formHTML(s={}) {
  return `
    <div class="form-group"><label class="form-label">Station Code *</label><input class="form-control" id="m-code" value="${s.STATION_CODE||''}"></div>
    <div class="form-group"><label class="form-label">Station Name *</label><input class="form-control" id="m-name" value="${s.STATION_NAME||''}"></div>
    <div class="form-grid-2" style="padding:0">
      <div class="form-group"><label class="form-label">Type</label>
        <select class="form-control" id="m-type">
          <option value="hair" ${s.STATION_TYPE==='hair'?'selected':''}>Hair</option>
          <option value="skin" ${s.STATION_TYPE==='skin'?'selected':''}>Skin</option>
          <option value="makeup" ${s.STATION_TYPE==='makeup'?'selected':''}>Makeup</option>
          <option value="pedicure" ${s.STATION_TYPE==='pedicure'?'selected':''}>Pedicure</option>
          <option value="manicure" ${s.STATION_TYPE==='manicure'?'selected':''}>Manicure</option>
          <option value="general" ${s.STATION_TYPE==='general'?'selected':''}>General</option>
        </select>
      </div>
      <div class="form-group"><label class="form-label">Display Order</label><input class="form-control" id="m-order" type="number" value="${s.DISPLAY_ORDER||0}"></div>
    </div>`;
}

function openAdd() {
  if (!window.USER.outlet_id && window.IS_ADMIN_OR_ABOVE) {
    return toast('Please select a specific outlet from the sidebar first to add stations.', 'warning');
  }
  showModal(`
    <div class="modal-header"><h3 class="modal-title">Add Station</h3><button class="modal-close" onclick="closeModal()">✕</button></div>
    <div style="padding:22px;overflow-y:auto;max-height:65vh">${formHTML()}</div>
    <div class="modal-footer"><button class="btn btn-outline" onclick="closeModal()">Cancel</button><button class="btn btn-primary" onclick="save()"><i class="fas fa-check"></i> Save</button></div>`);
}

function openEdit(s) {
  showModal(`
    <div class="modal-header"><h3 class="modal-title">Edit Station</h3><button class="modal-close" onclick="closeModal()">✕</button></div>
    <input type="hidden" id="m-id" value="${s.STATION_ID}">
    <div style="padding:22px;overflow-y:auto;max-height:65vh">${formHTML(s)}</div>
    <div class="modal-footer">
      <button class="btn btn-red btn-sm" onclick="del(${s.STATION_ID})" style="margin-right:auto"><i class="fas fa-trash"></i> Delete</button>
      <button class="btn btn-outline" onclick="closeModal()">Cancel</button>
      <button class="btn btn-primary" onclick="save()"><i class="fas fa-check"></i> Update</button>
    </div>`);
}

async function save() {
  const d = await apiCall('/api/stations/index.php','POST',{
    station_id:   parseInt(document.getElementById('m-id')?.value)||0,
    outlet_id:    window.USER.outlet_id,
    station_code: document.getElementById('m-code').value.trim(),
    station_name: document.getElementById('m-name').value.trim(),
    station_type: document.getElementById('m-type').value,
    display_order:parseInt(document.getElementById('m-order').value)
  });
  if (d.success) { toast('Station saved','success'); closeModal(); load(); }
  else toast(d.error, 'error');
}

async function updateStatus(id, status) {
  const d = await apiCall('/api/stations/index.php','POST',{ station_id: id, live_status: status });
  if (d.success) load();
}

async function del(id) {
  if (!confirm('Remove this station?')) return;
  const d = await apiCall('/api/stations/index.php','DELETE',{ station_id: id });
  if (d.success) { closeModal(); load(); }
}

load();
</script>
<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
