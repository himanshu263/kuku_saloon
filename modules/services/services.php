<?php $pageTitle = 'Service Menu'; include dirname(__DIR__, 2) . '/admin/_header.php'; ?>

<style>
.cat-container { display: flex; gap: 30px; height: calc(100vh - 180px); }
.cat-sidebar { 
    width: 240px; background: var(--surface); border: 1px solid var(--border); 
    border-radius: var(--radius); padding: 15px; overflow-y: auto; flex-shrink: 0;
}
.cat-link { 
    padding: 12px 15px; border-radius: 12px; cursor: pointer; transition: 0.2s; 
    display: flex; align-items: center; justify-content: space-between; margin-bottom: 5px;
    font-size: 14px; font-weight: 600; color: var(--text);
}
.cat-link:hover { background: var(--surface2); color: var(--primary); }
.cat-link.active { background: var(--primary-light); color: var(--primary); border-left: 4px solid var(--primary); border-radius: 0 12px 12px 0; }
.cat-link .count { font-size: 11px; background: var(--surface2); padding: 2px 8px; border-radius: 20px; color: var(--muted); }
.cat-link.active .count { background: var(--primary); color: #fff; }

.svc-list { 
    flex: 1; overflow-y: auto; padding-right: 10px;
    display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 20px; align-content: start;
}
.svc-item { 
    background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); 
    padding: 20px; cursor: pointer; transition: 0.3s; box-shadow: var(--shadow);
    display: flex; flex-direction: column; justify-content: space-between;
}
.svc-item:hover { transform: translateY(-5px); box-shadow: var(--shadow-lg); border-color: var(--primary); }
.svc-info { display: flex; gap: 15px; margin-bottom: 15px; }
.svc-icon { 
    width: 45px; height: 45px; background: var(--surface2); border-radius: 12px; 
    display: flex; align-items: center; justify-content: center; font-size: 20px; 
}
.svc-name { font-weight: 800; font-size: 16px; color: var(--text); margin-bottom: 5px; }
.svc-meta { font-size: 12px; color: var(--muted); display: flex; align-items: center; gap: 10px; }
.svc-meta i { font-size: 11px; }

.svc-bottom { display: flex; align-items: flex-end; justify-content: space-between; border-top: 1px solid var(--surface2); pt: 15px; margin-top: 10px; padding-top: 15px; }
.svc-price { text-align: right; }
.svc-amt { font-size: 20px; font-weight: 800; color: var(--primary); }
.svc-dur { font-size: 11px; color: var(--muted); }
.svc-actions { display: flex; gap: 8px; }

@media (max-width: 900px) {
    .cat-container { flex-direction: column; height: auto; }
    .cat-sidebar { width: 100%; display: flex; overflow-x: auto; gap: 10px; height: auto; padding: 10px; }
    .cat-link { white-space: nowrap; margin-bottom: 0; }
}
</style>

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px">
    <div style="display:flex;align-items:center;gap:20px">
        <h2 style="font-family:'Playfair Display',serif;color:var(--primary)">✨ Service Menu</h2>
        <div style="display:flex;background:var(--surface2);padding:4px;border-radius:10px;gap:4px; border:1px solid var(--border)">
            <button class="btn btn-sm tab-btn active" id="tab-spa" onclick="setBizType('spa')" style="border-radius:8px">💆 Spa Services</button>
            <button class="btn btn-sm tab-btn" id="tab-salon" onclick="setBizType('salon')" style="border-radius:8px">💈 Salon Services</button>
        </div>
    </div>
    <div style="display:flex;gap:10px">
        <div style="position:relative">
            <i class="fas fa-search" style="position:absolute; left:12px; top:13px; color:var(--muted)"></i>
            <input class="form-control" id="q" placeholder="Search service..." style="width:280px; padding-left:35px" oninput="load()">
        </div>
        <button class="btn btn-outline" onclick="openCategories()"><i class="fas fa-tags"></i> Categories</button>
        <button class="btn btn-outline" onclick="openImport()"><i class="fas fa-file-excel"></i> Excel Import</button>
        <button class="btn btn-primary" onclick="openAdd()"><i class="fas fa-plus"></i> Add New Service</button>
    </div>
</div>

<div class="cat-container">
    <!-- Categories Sidebar -->
    <div class="cat-sidebar" id="cat-sidebar"></div>

    <!-- Services List -->
    <div class="svc-list" id="svc-list">
        <div style="text-align:center;padding:100px;color:var(--muted)">
            <i class="fas fa-spinner fa-spin fa-2x"></i><br><br>Loading services...
        </div>
    </div>
</div>

<script>
let currentBizType = 'spa';
let currentCatId = 'all';
let allServices = [];
let categories = [];

async function init() {
    await loadCategories();
    await load();
}

async function loadCategories() {
    const d = await apiCall('/api/services/categories.php?include_all=1');
    if (d.success) categories = d.categories;
}

async function load() {
    const q = document.getElementById('q').value;
    const d = await apiCall(`/api/services/index.php?q=${encodeURIComponent(q)}&type=${currentBizType}${currentBizType ? '' : '&include_all=1'}`);
    if (d.success) {
        allServices = d.services;
        render();
    }
}

function setBizType(t) {
    currentBizType = t;
    currentCatId = 'all';
    document.getElementById('tab-spa').classList.toggle('active', t === 'spa');
    document.getElementById('tab-salon').classList.toggle('active', t === 'salon');
    load();
}

function setCategory(id) {
    currentCatId = id;
    render();
}

function render() {
    renderSidebar();
    renderServices();
}

function renderSidebar() {
    const sidebar = document.getElementById('cat-sidebar');
    const filteredCats = categories.filter(c => c.CAT_TYPE === currentBizType);
    
    let html = `<div class="cat-link ${currentCatId === 'all' ? 'active' : ''}" onclick="setCategory('all')">
        <span>All Services</span>
        <span class="count">${allServices.length}</span>
    </div>`;
    
    filteredCats.forEach(c => {
        const count = allServices.filter(s => s.CAT_ID == c.CAT_ID).length;
        html += `<div class="cat-link ${currentCatId == c.CAT_ID ? 'active' : ''}" onclick="setCategory(${c.CAT_ID})">
            <span>${c.CAT_NAME}</span>
            <span class="count">${count}</span>
        </div>`;
    });
    
    sidebar.innerHTML = html;
}

function renderServices() {
    const list = document.getElementById('svc-list');
    const filtered = currentCatId === 'all' 
        ? allServices 
        : allServices.filter(s => s.CAT_ID == currentCatId);

    if (!filtered.length) {
        list.innerHTML = '<div style="text-align:center;padding:100px;color:var(--muted)">No services found in this category</div>';
        return;
    }

    list.innerHTML = filtered.map(s => `
        <div class="svc-item" onclick="openEdit(${JSON.stringify(s).replace(/"/g, '&quot;')})">
            <div class="svc-info">
                <div class="svc-icon">${currentBizType === 'spa' ? '💆' : '💈'}</div>
                <div style="flex:1">
                    <div class="svc-name">${s.SERVICE_NAME}</div>
                    <div class="svc-meta">
                        <span><i class="far fa-clock"></i> ${s.DURATION_MINS}m</span>
                        <span><i class="fas fa-venus-mars"></i> ${s.GENDER_FOR}</span>
                        ${s.IS_ACTIVE == 0 ? '<span class="badge bg-red">Inactive</span>' : ''}
                        ${s.IS_DISCOUNTABLE == 0 ? '<span class="badge bg-amber" title="No discounts allowed on this item"><i class="fas fa-ban"></i> No Discount</span>' : ''}
                    </div>
                </div>
            </div>
            <div class="svc-bottom">
                <div class="svc-actions">
                    <button class="btn btn-icon btn-sm" title="Link Inventory" style="background:var(--surface2); width:32px; height:32px" onclick="event.stopPropagation();openLinking(${s.SERVICE_ID},'${s.SERVICE_NAME.replace(/'/g, "\\'")}')">
                        <i class="fas fa-link" style="font-size:12px"></i>
                    </button>
                    <button class="btn btn-icon btn-sm btn-red" title="Delete" style="width:32px; height:32px" onclick="event.stopPropagation();del(${s.SERVICE_ID})">
                        <i class="fas fa-trash" style="font-size:12px"></i>
                    </button>
                </div>
                <div class="svc-price">
                    <div class="svc-amt">₹${parseFloat(s.PRICE).toLocaleString()}</div>
                    <div class="svc-dur">${s.GST_RATE}% GST</div>
                </div>
            </div>
        </div>
    `).join('');
}

function formHTML(s={}) {
  const cats = categories.filter(c => c.CAT_TYPE === (s.CAT_TYPE || currentBizType));
  const catOptions = cats.map(c => `<option value="${c.CAT_ID}" ${s.CAT_ID==c.CAT_ID?'selected':''}>${c.CAT_NAME}</option>`).join('');

  return `
    <div class="form-grid-2" style="padding:0">
      <div class="form-group"><label class="form-label">Service Code *</label><input class="form-control" id="m-code" value="${s.SERVICE_CODE||''}"></div>
      <div class="form-group"><label class="form-label">Service Name *</label><input class="form-control" id="m-name" value="${s.SERVICE_NAME||''}"></div>
      <div class="form-group">
        <label class="form-label">Category *</label>
        <select class="form-control" id="m-cat">${catOptions}</select>
      </div>
      <div class="form-group"><label class="form-label">Duration (mins)</label><input class="form-control" id="m-dur" type="number" value="${s.DURATION_MINS||60}"></div>
      <div class="form-group"><label class="form-label">Price (₹) *</label><input class="form-control" id="m-price" type="number" value="${s.PRICE||0}"></div>
      <div class="form-group"><label class="form-label">GST Rate %</label><input class="form-control" id="m-gst" type="number" value="${s.GST_RATE||5}"></div>
      <div class="form-group"><label class="form-label">HSN Code</label><input class="form-control" id="m-hsn" value="${s.HSN_CODE||'999721'}"></div>
      <div class="form-group"><label class="form-label">Gender For</label><select class="form-control" id="m-gender"><option value="both" ${s.GENDER_FOR==='both'?'selected':''}>Both</option><option value="female" ${s.GENDER_FOR==='female'?'selected':''}>Female Only</option><option value="male" ${s.GENDER_FOR==='male'?'selected':''}>Male Only</option></select></div>
      <div class="form-group"><label class="form-label">Status</label><select class="form-control" id="m-active"><option value="1" ${s.IS_ACTIVE!=0?'selected':''}>Active</option><option value="0" ${s.IS_ACTIVE==0?'selected':''}>Inactive</option></select></div>
      <div class="form-group" style="display:flex; align-items:center; gap:10px; padding-top:25px">
        <input type="checkbox" id="m-disc" ${s.IS_DISCOUNTABLE!=0?'checked':''} style="width:20px; height:20px; cursor:pointer">
        <label class="form-label" for="m-disc" style="margin:0; cursor:pointer">Discount Applicable</label>
      </div>
    </div>
    <div class="form-group"><label class="form-label">Description</label><textarea class="form-control" id="m-desc" rows="2">${s.DESCRIPTION||''}</textarea></div>`;
}

function openAdd() {
  showModal(`
    <div class="modal-header"><h3 class="modal-title">Add Service</h3><button class="modal-close" onclick="closeModal()">✕</button></div>
    <div style="padding:22px;overflow-y:auto;max-height:65vh">${formHTML()}</div>
    <div class="modal-footer"><button class="btn btn-outline" onclick="closeModal()">Cancel</button><button class="btn btn-primary" onclick="save()"><i class="fas fa-check"></i> Save Service</button></div>`);
}

function openEdit(s) {
  showModal(`
    <div class="modal-header"><h3 class="modal-title">Edit Service</h3><button class="modal-close" onclick="closeModal()">✕</button></div>
    <input type="hidden" id="m-id" value="${s.SERVICE_ID}">
    <div style="padding:22px;overflow-y:auto;max-height:65vh">${formHTML(s)}</div>
    <div class="modal-footer"><button class="btn btn-outline" onclick="closeModal()">Cancel</button><button class="btn btn-primary" onclick="save()"><i class="fas fa-check"></i> Update</button></div>`);
}

async function save() {
  const payload = {
    service_id:    parseInt(document.getElementById('m-id')?.value)||0,
    cat_id:        parseInt(document.getElementById('m-cat').value),
    service_code:  document.getElementById('m-code').value.trim(),
    service_name:  document.getElementById('m-name').value.trim(),
    duration_mins: parseInt(document.getElementById('m-dur').value),
    price:         parseFloat(document.getElementById('m-price').value),
    gst_rate:      parseFloat(document.getElementById('m-gst').value),
    hsn_code:      document.getElementById('m-hsn').value.trim(),
    gender_for:    document.getElementById('m-gender').value,
    description:   document.getElementById('m-desc').value.trim(),
    is_active:     parseInt(document.getElementById('m-active').value),
    is_discountable: document.getElementById('m-disc').checked ? 1 : 0
  };
  const d = await apiCall('/api/services/index.php','POST', payload);
  if (d.success) { toast('Service saved','success'); closeModal(); load(); }
  else toast(d.error,'error');
}

async function del(id) {
  if (!confirm('Deactivate this service?')) return;
  const d = await apiCall('/api/services/index.php','DELETE',{service_id:id});
  if (d.success) { toast('Service deactivated','success'); load(); }
}

async function openCategories() {
  await loadCategories();
  showModal(`
    <div class="modal-header"><h3 class="modal-title">Categories</h3><button class="modal-close" onclick="closeModal()">✕</button></div>
    <div style="padding:20px">
        <div style="margin-bottom:15px;display:flex;gap:10px">
            <input class="form-control" id="cat-new-name" placeholder="New category name…">
            <select class="form-control" id="cat-new-type" style="width:120px">
                <option value="spa">Spa</option>
                <option value="salon">Salon</option>
            </select>
            <button class="btn btn-primary" onclick="saveCat()">Add</button>
        </div>
        <div class="table-wrap" style="max-height:300px;overflow:auto">
            <table>
                <tbody>
                ${categories.map(c => `<tr>
                    <td>${c.CAT_NAME}</td>
                    <td><span class="badge ${c.CAT_TYPE==='salon'?'bg-amber':'bg-teal'}">${c.CAT_TYPE}</span></td>
                    <td style="text-align:right"><button class="btn btn-icon btn-sm" onclick="toast('Delete restricted','info')"><i class="fas fa-trash"></i></button></td>
                </tr>`).join('')}
                </tbody>
            </table>
        </div>
    </div>`);
}

async function saveCat() {
    const name = document.getElementById('cat-new-name').value;
    const type = document.getElementById('cat-new-type').value;
    if (!name) return toast('Name required','error');
    const d = await apiCall('/api/services/categories.php','POST',{ cat_name: name, cat_type: type });
    if (d.success) { toast('Category added','success'); init(); closeModal(); }
}

async function openLinking(id, name) {
    // Inventory linking logic... (similar to previous version but styled better)
    const [cRes, iRes] = await Promise.all([
        apiCall('/api/inventory/consumption.php?service_id='+id),
        apiCall('/api/inventory/index.php')
    ]);
    
    if (!cRes.success || !iRes.success) return;
    const items = iRes.items || [];
    const current = cRes.consumption || [];

    showModal(`
        <div class="modal-header"><h3 class="modal-title">Link Inventory — ${name}</h3><button class="modal-close" onclick="closeModal()">✕</button></div>
        <div style="padding:20px">
            <div style="display:flex;gap:10px;margin-bottom:20px">
                <select class="form-control" id="l-prod">
                    <option value="">Select Product...</option>
                    ${items.map(i => `<option value="${i.PRODUCT_ID}">${i.PRODUCT_NAME} (${i.UOM})</option>`).join('')}
                </select>
                <input class="form-control" type="number" id="l-qty" placeholder="Qty" style="width:80px">
                <button class="btn btn-primary" onclick="addLink(${id},'${name}')">Add</button>
            </div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Product</th><th>Usage</th><th></th></tr></thead>
                    <tbody>
                        ${current.map(c => `<tr><td>${c.PRODUCT_NAME}</td><td>${parseFloat(c.QTY_CONSUMED)} ${c.UOM}</td><td><button class="btn btn-icon btn-red btn-sm" onclick="delLink(${c.CONSUME_ID},${id},'${name}')"><i class="fas fa-trash"></i></button></td></tr>`).join('')}
                    </tbody>
                </table>
            </div>
        </div>`);
}

async function addLink(sid, name) {
    const pid = document.getElementById('l-prod').value;
    const qty = document.getElementById('l-qty').value;
    if (!pid || !qty) return toast('Fields required','error');
    const d = await apiCall('/api/inventory/consumption.php','POST',{service_id:sid,product_id:pid,qty_consumed:qty});
    if (d.success) openLinking(sid, name);
}

async function delLink(cid, sid, name) {
    const d = await apiCall('/api/inventory/consumption.php','DELETE',{consume_id:cid});
    if (d.success) openLinking(sid, name);
}

function openImport() {
    showModal(`
        <div class="modal-header">
            <h3 class="modal-title"><i class="fas fa-file-excel" style="color:#1d6f42"></i> Excel / CSV Import</h3>
            <button class="modal-close" onclick="closeModal()">✕</button>
        </div>
        <div style="padding:24px">
            <div style="background:var(--surface2);border-radius:12px;padding:16px;margin-bottom:20px;font-size:13px;color:var(--text)">
                <b>How it works:</b>
                <ol style="margin:8px 0 0 16px; line-height:1.9">
                    <li>Download the template below and open in Excel.</li>
                    <li>Fill in your categories and services (one service per row).</li>
                    <li>Save as <b>CSV</b> or keep as <b>.xlsx</b> — both work.</li>
                    <li>Upload the file and click Import.</li>
                </ol>
                <div style="margin-top:10px">
                    <a href="<?= APP_BASE ?>api/services/template.php" target="_blank" class="btn btn-outline btn-sm" style="font-size:12px">
                        <i class="fas fa-download"></i> Download Sample Template
                    </a>
                </div>
            </div>

            <div style="border:2px dashed var(--border);border-radius:12px;padding:30px;text-align:center;cursor:pointer;transition:.2s"
                 id="drop-zone" onclick="document.getElementById('imp-file').click()"
                 ondragover="event.preventDefault();this.style.borderColor='var(--primary)'"
                 ondragleave="this.style.borderColor='var(--border)'"
                 ondrop="handleDrop(event)">
                <i class="fas fa-cloud-upload-alt" style="font-size:32px;color:var(--primary);margin-bottom:8px"></i>
                <div style="font-weight:700;color:var(--text)">Click to browse or drag &amp; drop</div>
                <div style="font-size:12px;color:var(--muted);margin-top:4px">CSV, XLSX supported</div>
                <input type="file" id="imp-file" accept=".csv,.xlsx,.xls" style="display:none" onchange="fileSelected(this)">
            </div>

            <div id="imp-file-name" style="margin-top:10px;font-size:13px;font-weight:600;color:var(--primary);display:none"></div>
            <div id="imp-result" style="margin-top:15px;display:none"></div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal()">Close</button>
            <button class="btn btn-primary" id="imp-btn" onclick="runImport()" disabled>
                <i class="fas fa-upload"></i> Import Services
            </button>
        </div>`);
}

function handleDrop(e) {
    e.preventDefault();
    document.getElementById('drop-zone').style.borderColor = 'var(--border)';
    const f = e.dataTransfer.files[0];
    if (f) {
        document.getElementById('imp-file').files;
        // Assign via DataTransfer
        const dt = new DataTransfer();
        dt.items.add(f);
        document.getElementById('imp-file').files = dt.files;
        fileSelected(document.getElementById('imp-file'));
    }
}

function fileSelected(input) {
    const f = input.files[0];
    if (!f) return;
    const nm = document.getElementById('imp-file-name');
    nm.style.display = 'block';
    nm.innerHTML = `<i class="fas fa-file"></i> ${f.name} (${(f.size/1024).toFixed(1)} KB)`;
    document.getElementById('imp-btn').disabled = false;
    document.getElementById('imp-result').style.display = 'none';
}

async function runImport() {
    const input = document.getElementById('imp-file');
    if (!input.files[0]) return;
    const btn = document.getElementById('imp-btn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Importing...';

    const form = new FormData();
    form.append('file', input.files[0]);

    try {
        const resp = await fetch(window.APP_BASE + 'api/services/import.php', {
            method: 'POST',
            body: form,
            credentials: 'same-origin'
        });
        const d = await resp.json();
        const res = document.getElementById('imp-result');
        res.style.display = 'block';
        if (d.success) {
            let html = `<div style="background:#f0fdf4;border:1.5px solid #22c55e;border-radius:10px;padding:14px">
                <div style="font-weight:700;color:#15803d;margin-bottom:6px"><i class="fas fa-check-circle"></i> ${d.message}</div>
                <div style="font-size:12px;color:#166534">${d.created} created &nbsp;·&nbsp; ${d.skipped} skipped</div>`;
            if (d.errors && d.errors.length) {
                html += `<ul style="margin:8px 0 0 16px;font-size:12px;color:#92400e">${d.errors.map(e => `<li>${e}</li>`).join('')}</ul>`;
            }
            html += `</div>`;
            res.innerHTML = html;
            init(); // Reload service list
        } else {
            res.innerHTML = `<div style="background:#fef2f2;border:1.5px solid #f87171;border-radius:10px;padding:14px;color:#dc2626;font-weight:600"><i class="fas fa-exclamation-circle"></i> ${d.error}</div>`;
        }
    } catch(err) {
        document.getElementById('imp-result').innerHTML = `<div style="color:var(--red)">Network error: ${err.message}</div>`;
    }
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-upload"></i> Import Services';
}

init();
</script>

<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
