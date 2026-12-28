<?php $pageTitle = 'Inventory & Retail'; include dirname(__DIR__, 2) . '/admin/_header.php'; ?>

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px">
    <div style="display:flex;align-items:center;gap:20px">
        <h2 style="font-family:'Playfair Display',serif;color:var(--primary)">Inventory Management</h2>
        <div style="display:flex;background:var(--surface2);padding:4px;border-radius:10px;gap:4px">
            <button class="btn btn-sm tab-btn active" id="tab-master" onclick="setView('master')">📦 All Items</button>
            <button class="btn btn-sm tab-btn" id="tab-retail" onclick="setView('retail')">🛒 Retail Products</button>
            <button class="btn btn-sm tab-btn" id="tab-issue" onclick="setView('issue')">📤 Goods Issue</button>
        </div>
    </div>
    <div style="display:flex;gap:10px">
        <input class="form-control" id="q" placeholder="Search item..." style="width:250px" oninput="load()">
        <button class="btn btn-outline" onclick="openMasters()"><i class="fas fa-tags"></i> Masters</button>
        <button class="btn btn-primary" onclick="openAdd()"><i class="fas fa-plus"></i> Add Item</button>
    </div>
</div>

<div id="master-view">
    <div class="table-wrap">
        <table style="width:100%">
            <thead>
                <tr>
                    <th>Item Details</th>
                    <th>Category</th>
                    <th>Stock</th>
                    <th>Cost</th>
                    <th>Selling (MRP)</th>
                    <th>Type</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="stock-tbody">
                <tr><td colspan="7" style="text-align:center;padding:100px;color:var(--muted)"><i class="fas fa-spinner fa-spin"></i> Loading...</td></tr>
            </tbody>
        </table>
    </div>
</div>

<div id="issue-view" style="display:none">
    <div class="card" style="max-width:600px; margin:0 auto; padding:25px">
        <h3 style="margin-top:0; color:var(--primary)">📤 Issue Goods for Salon Use</h3>
        <p style="color:var(--muted); font-size:13px; margin-bottom:20px">Use this form to record consumables issued to your stylists or for general salon use.</p>
        
        <div class="form-group">
            <label class="form-label">Scan Barcode / Search Item</label>
            <div style="display:flex; gap:10px">
                <input class="form-control" id="gi-barcode" placeholder="Scan barcode here..." onkeypress="if(event.key==='Enter')scanGI(this.value)">
                <select class="form-control" id="gi-item" onchange="updateGIStock()" style="flex:1">
                    <option value="">Choose item...</option>
                </select>
            </div>
            <div id="gi-stock-note" style="font-size:11px; color:var(--muted); margin-top:5px"></div>
        </div>
        
        <div class="form-grid-2">
            <div class="form-group">
                <label class="form-label">Quantity to Issue</label>
                <input class="form-control" type="number" id="gi-qty" placeholder="0.00">
            </div>
            <div class="form-group">
                <label class="form-label">Issued To / Reference</label>
                <input class="form-control" id="gi-ref" placeholder="Stylist name or Dept…">
            </div>
        </div>
        
        <div style="margin-top:20px">
            <button class="btn btn-primary" style="width:100%; justify-content:center" onclick="processIssue()">
                <i class="fas fa-paper-plane"></i> Record Goods Issue
            </button>
        </div>
    </div>
</div>

<script>
let currentView = 'master';
let items = [];
let brands = [], cats = [], hsns = [];

function openMasters() {
    window.location.href = 'inventory_masters.php';
}

async function load() {
    const q = document.getElementById('q').value;
    const d = await apiCall(`/api/inventory/index.php?q=${encodeURIComponent(q)}`);
    if (d.success) {
        items = d.items || [];
        render();
        updateIssueDropdown();
    }
}

async function loadMasters() {
    const [b, c, h] = await Promise.all([
        apiCall('/api/inventory/masters.php?type=brands'),
        apiCall('/api/inventory/masters.php?type=categories'),
        apiCall('/api/inventory/masters.php?type=hsn')
    ]);
    if (b.success) brands = b.data;
    if (c.success) cats = c.data;
    if (h.success) hsns = h.data;
}

function setView(v) {
    currentView = v;
    document.getElementById('tab-master').classList.toggle('active', v === 'master');
    document.getElementById('tab-retail').classList.toggle('active', v === 'retail');
    document.getElementById('tab-issue').classList.toggle('active', v === 'issue');
    
    document.getElementById('master-view').style.display = v === 'issue' ? 'none' : 'block';
    document.getElementById('issue-view').style.display = v === 'issue' ? 'block' : 'none';
    render();
}

function updateIssueDropdown() {
    const sel = document.getElementById('gi-item');
    if (!sel) return;
    const currentVal = sel.value;
    sel.innerHTML = '<option value="">Choose item...</option>' + 
        items.map(i => `<option value="${i.ITEM_ID}" data-stock="${i.QUANTITY}" data-uom="${i.UOM}">${i.ITEM_NAME} (${parseFloat(i.QUANTITY)} ${i.UOM})</option>`).join('');
    sel.value = currentVal;
}

function updateGIStock() {
    const sel = document.getElementById('gi-item');
    const opt = sel.options[sel.selectedIndex];
    document.getElementById('gi-stock-note').textContent = opt.value ? `Available Stock: ${opt.dataset.stock} ${opt.dataset.uom}` : '';
}

function scanGI(barcode) {
    if (!barcode) return;
    const item = items.find(i => i.BARCODE === barcode || i.ITEM_CODE === barcode);
    if (item) {
        document.getElementById('gi-item').value = item.ITEM_ID;
        updateGIStock();
        document.getElementById('gi-barcode').value = '';
        document.getElementById('gi-qty').focus();
        toast(`Selected: ${item.ITEM_NAME}`, 'success');
    } else {
        toast('Item not found', 'error');
        document.getElementById('gi-barcode').select();
    }
}

async function processIssue() {
    const id = document.getElementById('gi-item').value;
    const qty = parseFloat(document.getElementById('gi-qty').value);
    const ref = document.getElementById('gi-ref').value.trim();
    
    if (!id || !qty || qty <= 0) return toast('Select item and enter valid quantity', 'error');
    
    const d = await apiCall('/api/inventory/issue.php', 'POST', { item_id: id, qty: qty, reference: ref });
    if (d.success) {
        toast('Goods issued successfully', 'success');
        document.getElementById('gi-qty').value = '';
        document.getElementById('gi-ref').value = '';
        load();
    } else {
        toast(d.error, 'error');
    }
}

function render() {
    const tbody = document.getElementById('stock-tbody');
    let filtered = items;
    if (currentView === 'retail') filtered = items.filter(i => i.IS_RETAIL == 1);
    
    if (!filtered.length) {
        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:50px;color:var(--muted)">No items found</td></tr>';
        return;
    }

    tbody.innerHTML = filtered.map(i => `
        <tr>
            <td>
                <div style="font-weight:700">${i.ITEM_NAME}</div>
                <div style="font-size:11px;color:var(--muted)">
                    Code: ${i.ITEM_CODE} | EAN: <span style="color:var(--primary); font-weight:700">${i.BARCODE || '—'}</span>
                </div>
                <div style="font-size:10px;color:var(--muted)">Brand: ${i.BRAND || 'No Brand'}</div>
            </td>
            <td>${i.CATEGORY || '-'}</td>
            <td>
                <span style="font-weight:700; color:${parseFloat(i.QUANTITY) <= parseFloat(i.MIN_STOCK_LEVEL) ? 'var(--red)' : 'inherit'}">${parseFloat(i.QUANTITY)}</span>
                <small style="color:var(--muted)">${i.UOM}</small>
            </td>
            <td>₹${parseFloat(i.UNIT_COST).toFixed(2)}</td>
            <td>
                <div style="font-weight:700; color:var(--primary)">₹${parseFloat(i.SELLING_PRICE).toFixed(2)}</div>
                <div style="font-size:10px; color:var(--muted)">MRP: ₹${parseFloat(i.MRP).toFixed(2)}</div>
            </td>
            <td>
                ${i.IS_RETAIL == 1 ? '<span class="badge bg-teal">Retail</span>' : '<span class="badge bg-muted">Internal</span>'}
                ${i.IS_DISCOUNTABLE == 0 ? '<span class="badge bg-amber" title="Non-Discountable"><i class="fas fa-ban"></i> No Disc</span>' : ''}
            </td>
            <td>
                <button class="btn btn-outline btn-sm" onclick="openEdit(${JSON.stringify(i).replace(/"/g, '&quot;')})"><i class="fas fa-edit"></i></button>
            </td>
        </tr>
    `).join('');
}

function formHTML(i={}) {
  const brandOpts = brands.map(b => `<option value="${b.BRAND_NAME}" ${i.BRAND==b.BRAND_NAME?'selected':''}>${b.BRAND_NAME}</option>`).join('');
  const catOpts = cats.map(c => `<option value="${c.CAT_NAME}" ${i.CATEGORY==c.CAT_NAME?'selected':''}>${c.CAT_NAME}</option>`).join('');
  const hsnOpts = hsns.map(h => `<option value="${h.HSN_CODE}" ${i.HSN_CODE==h.HSN_CODE?'selected':''}>${h.HSN_CODE} (${h.GST_RATE}%)</option>`).join('');

  return `
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px">
      <div class="form-group"><label class="form-label">Item Code</label><input class="form-control" id="m-code" value="${i.ITEM_CODE||''}" placeholder="Auto-generated if empty"></div>
      <div class="form-group"><label class="form-label">Barcode (Scan now)</label><input class="form-control" id="m-barcode" value="${i.BARCODE||''}" placeholder="Scan product barcode"></div>
      <div class="form-group" style="grid-column: span 2"><label class="form-label">Item Name *</label><input class="form-control" id="m-name" value="${i.ITEM_NAME||''}"></div>
      <div class="form-group">
        <label class="form-label">Brand</label>
        <select class="form-control" id="m-brand"><option value="">Select Brand...</option>${brandOpts}</select>
      </div>
      <div class="form-group">
        <label class="form-label">Category</label>
        <select class="form-control" id="m-cat"><option value="">Select Category...</option>${catOpts}</select>
      </div>
      <div class="form-group"><label class="form-label">Opening Stock</label><input class="form-control" id="m-opening" type="number" value="${i.OPENING_STOCK||0}"></div>
      <div class="form-group"><label class="form-label">UOM</label><input class="form-control" id="m-uom" value="${i.UOM||'unit'}"></div>
      <div class="form-group"><label class="form-label">Min Stock Level</label><input class="form-control" id="m-min" type="number" value="${i.MIN_STOCK_LEVEL||0}"></div>
      <div class="form-group"><label class="form-label">Current Quantity</label><input class="form-control" id="m-qty" type="number" value="${i.QUANTITY||0}"></div>
      <div class="form-group"><label class="form-label">Unit Cost (₹)</label><input class="form-control" id="m-cost" type="number" value="${i.UNIT_COST||0}"></div>
      <div class="form-group"><label class="form-label">MRP (₹)</label><input class="form-control" id="m-mrp" type="number" value="${i.MRP||0}"></div>
      <div class="form-group"><label class="form-label">Selling Price (₹)</label><input class="form-control" id="m-sell" type="number" value="${i.SELLING_PRICE||0}"></div>
      <div class="form-group">
        <label class="form-label">HSN Master (Sets GST)</label>
        <select class="form-control" id="m-hsn" onchange="updateGSTFromHSN(this.value)">
            <option value="">Select HSN...</option>
            ${hsnOpts}
        </select>
      </div>
      <div class="form-group"><label class="form-label">GST Rate (%)</label><input class="form-control" id="m-gst" type="number" value="${i.GST_RATE||0}"></div>
      <div class="form-group" style="grid-column: span 2; display:flex; gap:20px; align-items:center">
        <label style="display:flex; align-items:center; gap:8px; cursor:pointer"><input type="checkbox" id="m-retail" ${i.IS_RETAIL == 1 ? 'checked' : ''} style="width:18px; height:18px"> Available for Retail Sale</label>
        <label style="display:flex; align-items:center; gap:8px; cursor:pointer"><input type="checkbox" id="m-disc" ${i.IS_DISCOUNTABLE != 0 ? 'checked' : ''} style="width:18px; height:18px"> Discount Applicable</label>
      </div>
    </div>`;
}

function updateGSTFromHSN(hsn) {
    const h = hsns.find(x => x.HSN_CODE == hsn);
    if (h) document.getElementById('m-gst').value = h.GST_RATE;
}

function openAdd() {
  showModal(`
    <div class="modal-header"><h3 class="modal-title">Add New Item</h3><button class="modal-close" onclick="closeModal()">✕</button></div>
    <div style="padding:22px;overflow-y:auto;max-height:65vh">${formHTML()}</div>
    <div class="modal-footer">
        <button class="btn btn-outline" onclick="closeModal()">Cancel</button>
        <button class="btn btn-primary" onclick="save()"><i class="fas fa-check"></i> Save Item</button>
    </div>`);
}

function openEdit(i) {
  showModal(`
    <div class="modal-header"><h3 class="modal-title">Edit Item</h3><button class="modal-close" onclick="closeModal()">✕</button></div>
    <input type="hidden" id="m-id" value="${i.ITEM_ID}">
    <div style="padding:22px;overflow-y:auto;max-height:65vh">${formHTML(i)}</div>
    <div class="modal-footer">
        <button class="btn btn-outline" onclick="closeModal()">Cancel</button>
        <button class="btn btn-primary" onclick="save()"><i class="fas fa-check"></i> Update Item</button>
    </div>`);
}

async function save() {
  const d = await apiCall('/api/inventory/index.php','POST',{
    item_id:       parseInt(document.getElementById('m-id')?.value)||0,
    item_code:     document.getElementById('m-code').value.trim(),
    barcode:       document.getElementById('m-barcode').value.trim(),
    item_name:     document.getElementById('m-name').value.trim(),
    brand:         document.getElementById('m-brand').value.trim(),
    category:      document.getElementById('m-cat').value.trim(),
    opening_stock: parseFloat(document.getElementById('m-opening').value),
    uom:           document.getElementById('m-uom').value.trim(),
    min_stock:     parseFloat(document.getElementById('m-min').value),
    quantity:      parseFloat(document.getElementById('m-qty').value),
    unit_cost:     parseFloat(document.getElementById('m-cost').value),
    mrp:           parseFloat(document.getElementById('m-mrp').value),
    selling_price: parseFloat(document.getElementById('m-sell').value),
    gst_rate:      parseFloat(document.getElementById('m-gst').value),
    hsn_code:      document.getElementById('m-hsn').value.trim(),
    is_retail:     document.getElementById('m-retail').checked ? 1 : 0,
    is_discountable: document.getElementById('m-disc').checked ? 1 : 0
  });
  if (d.success) { toast('Inventory updated','success'); closeModal(); load(); }
  else toast(d.error, 'error');
}

async function init() {
    await loadMasters();
    await load();
}
init();
</script>
<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
