<?php
$pageTitle = 'Purchases';
include dirname(__DIR__, 2) . '/admin/_header.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
$pdo = getDB();

$outlets = $pdo->query("SELECT OUTLET_ID, OUTLET_NAME FROM outlets WHERE IS_ACTIVE=1")->fetchAll();
$showOutletPicker = (isAdminOrAbove($role) && $outletCount > 1);
$purchaseActiveOutletId = $outletId ?: ($outlets[0]['OUTLET_ID'] ?? null);
?>

<div class="card" style="margin-bottom:16px">
    <div class="card-header"><span class="card-title">🧾 New Purchase Entry</span></div>
    <div class="card-body">
        <div class="form-grid-2" style="display:grid; grid-template-columns:<?= $showOutletPicker ? '1fr 1fr' : '1fr' ?>; gap:15px; margin-bottom:20px">
            <div class="form-group">
                <label class="form-label">Supplier *</label>
                <div style="display:flex; gap:10px; position:relative">
                    <div style="flex:1; position:relative">
                        <input class="form-control" id="p-supplier-q" placeholder="Search supplier name or phone…" oninput="pSearchSupplier(this.value)" autocomplete="off">
                        <div id="p-supplier-dd" class="results-dropdown"></div>
                    </div>
                    <button class="btn btn-primary" onclick="pQuickAddSupplier()"><i class="fas fa-plus"></i></button>
                </div>
                <input type="hidden" id="p-supplier-id">
            </div>
            <?php if ($showOutletPicker): ?>
            <div class="form-group">
                <label class="form-label">Receiving Branch</label>
                <select class="form-control" id="p-outlet">
                    <?php foreach ($outlets as $o):
                        $sel = ($o['OUTLET_ID'] == $purchaseActiveOutletId) ? 'selected' : ''; ?>
                        <option value="<?= $o['OUTLET_ID'] ?>" <?= $sel ?>><?= htmlspecialchars($o['OUTLET_NAME']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php else: ?>
            <input type="hidden" id="p-outlet" value="<?= (int)$purchaseActiveOutletId ?>">
            <?php endif; ?>
        </div>

        <div class="form-grid-2" style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:15px; margin-bottom:20px">
            <div class="form-group">
                <label class="form-label">Purchase Date</label>
                <input class="form-control" id="p-date" type="date">
            </div>
            <div class="form-group">
                <label class="form-label">Supplier Invoice / Bill No.</label>
                <input class="form-control" id="p-invoice-ref" placeholder="Optional">
            </div>
            <div class="form-group">
                <label class="form-label">Notes</label>
                <input class="form-control" id="p-notes" placeholder="Optional">
            </div>
        </div>

        <div class="form-group" style="position:relative; margin-bottom:15px">
            <label class="form-label">Search Item to Add</label>
            <input class="form-control" id="p-item-q" placeholder="Item name, code, or scan barcode…" oninput="pSearchItems(this.value)" autocomplete="off">
            <div id="p-item-dd" class="results-dropdown"></div>
        </div>

        <div class="table-wrap" style="margin-bottom:15px">
            <table>
                <thead>
                    <tr>
                        <th>Item</th>
                        <th style="width:90px">Qty</th>
                        <th style="width:110px">Unit Cost</th>
                        <th style="width:80px">GST%</th>
                        <th style="width:110px">Total</th>
                        <th style="width:40px"></th>
                    </tr>
                </thead>
                <tbody id="p-lines">
                    <tr id="p-empty"><td colspan="6" style="text-align:center; padding:30px; color:var(--muted)">No items added yet. Search above to add stock.</td></tr>
                </tbody>
            </table>
        </div>

        <div style="display:flex; justify-content:flex-end">
            <div style="width:320px; display:flex; flex-direction:column; gap:8px">
                <div style="display:flex; justify-content:space-between; font-size:14px"><span style="color:var(--muted)">Subtotal</span><span id="p-subtotal">₹0.00</span></div>
                <div style="display:flex; justify-content:space-between; font-size:14px"><span style="color:var(--muted)">GST (CGST+SGST)</span><span id="p-gst">₹0.00</span></div>
                <div style="display:flex; justify-content:space-between; font-size:20px; font-weight:800; border-top:2px dashed var(--border); padding-top:10px; color:var(--primary)"><span>Grand Total</span><span id="p-grand">₹0.00</span></div>
                <div class="form-group" style="margin-top:8px">
                    <label class="form-label">Amount Paid Now</label>
                    <input class="form-control" id="p-amount-paid" type="number" value="0">
                </div>
                <button class="btn btn-primary" style="width:100%; padding:14px" onclick="pSave()"><i class="fas fa-save"></i> Save Purchase &amp; Update Stock</button>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <span class="card-title">📋 Recent Purchases</span>
        <div style="display:flex; gap:10px">
            <select class="form-control" id="p-filter-status">
                <option value="">All Statuses</option>
                <option value="paid">Paid</option>
                <option value="partial">Partial</option>
                <option value="unpaid">Unpaid</option>
            </select>
            <button class="btn btn-outline" onclick="pLoadList()"><i class="fas fa-sync"></i></button>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>PO #</th>
                    <th>Date</th>
                    <th>Supplier</th>
                    <th>Branch</th>
                    <th>Items</th>
                    <th>Total</th>
                    <th>Balance</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody id="p-list-tbody"></tbody>
        </table>
    </div>
</div>

<script>
let pLines = [], pSupplierSelected = false;

document.addEventListener('DOMContentLoaded', () => {
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('p-date').value = today;
    document.getElementById('p-date').max = today;
    pLoadList();
});

// ── Supplier search ──────────────────────────────────
let pSupplierTimer;
function pSearchSupplier(q) {
    clearTimeout(pSupplierTimer);
    pSupplierSelected = false;
    document.getElementById('p-supplier-id').value = '';
    const dd = document.getElementById('p-supplier-dd');
    if (q.length < 2) { dd.style.display = 'none'; return; }
    pSupplierTimer = setTimeout(async () => {
        const d = await apiCall('/api/suppliers/index.php?q=' + encodeURIComponent(q));
        if (!d.success || !d.suppliers.length) { dd.style.display = 'none'; return; }
        dd.style.display = 'block';
        dd.innerHTML = d.suppliers.map(s => `
            <div class="dropdown-item" onmousedown="pPickSupplier(${s.SUPPLIER_ID}, '${s.SUPPLIER_NAME.replace(/'/g, "\\'")}')">
                <strong>${s.SUPPLIER_NAME}</strong> ${s.PHONE ? '— ' + s.PHONE : ''}
            </div>
        `).join('');
    }, 300);
}

function pPickSupplier(id, name) {
    pSupplierSelected = true;
    document.getElementById('p-supplier-id').value = id;
    document.getElementById('p-supplier-q').value = name;
    document.getElementById('p-supplier-dd').style.display = 'none';
}

function pQuickAddSupplier() {
    const typed = document.getElementById('p-supplier-q').value.trim();
    showModal(`
        <div class="modal-header">
            <h3 class="modal-title">Quick Add Supplier</h3>
            <button class="modal-close" onclick="closeModal()">✕</button>
        </div>
        <div class="form-grid-2" style="padding:20px">
            <div class="form-group" style="grid-column:span 2"><label class="form-label">Supplier Name *</label><input class="form-control" id="p-qa-name" value="${typed}"></div>
            <div class="form-group"><label class="form-label">Phone</label><input class="form-control" id="p-qa-phone"></div>
            <div class="form-group"><label class="form-label">GSTIN</label><input class="form-control" id="p-qa-gst"></div>
            <button class="btn btn-primary" style="grid-column:span 2" onclick="pSaveQuickSupplier()"><i class="fas fa-save"></i> Add &amp; Continue</button>
        </div>
    `);
}

async function pSaveQuickSupplier() {
    const supplier_name = document.getElementById('p-qa-name').value.trim();
    if (!supplier_name) return toast('Supplier name is required', 'error');
    const d = await apiCall('/api/suppliers/index.php', 'POST', {
        supplier_name,
        phone: document.getElementById('p-qa-phone').value.trim(),
        gst_number: document.getElementById('p-qa-gst').value.trim()
    });
    if (!d.success) return toast(d.error || 'Failed to add supplier', 'error');
    closeModal();
    pPickSupplier(d.supplier_id, supplier_name);
}

// ── Item search ──────────────────────────────────────
let pItemTimer;
function pSearchItems(q) {
    clearTimeout(pItemTimer);
    const dd = document.getElementById('p-item-dd');
    if (q.length < 2) { dd.style.display = 'none'; return; }
    pItemTimer = setTimeout(async () => {
        const d = await apiCall('/api/purchases/search_items.php?q=' + encodeURIComponent(q));
        if (!d.success || !d.items.length) { dd.style.display = 'none'; return; }
        dd.style.display = 'block';
        dd.innerHTML = d.items.map(it => `
            <div class="dropdown-item" onmousedown='pAddLine(${JSON.stringify(it)})'>
                <div style="display:flex; justify-content:space-between">
                    <div><strong>${it.name}</strong> <span style="font-size:11px; color:var(--muted)">(${it.code || 'no code'})</span></div>
                    <div style="font-size:12px; color:var(--muted)">Stock: ${it.stock}</div>
                </div>
                <div style="font-size:11px; color:var(--muted)">Last cost ₹${it.unit_cost.toFixed(2)} · GST ${it.gst_rate}%</div>
            </div>
        `).join('');
    }, 300);
}

function pAddLine(it) {
    const existing = pLines.find(l => l.item_id === it.id);
    if (existing) { existing.qty++; }
    else {
        pLines.push({ item_id: it.id, name: it.name, hsn: it.hsn, qty: 1, unit_cost: it.unit_cost, gst_rate: it.gst_rate });
    }
    document.getElementById('p-item-q').value = '';
    document.getElementById('p-item-dd').style.display = 'none';
    pRenderLines();
}

function pRenderLines() {
    const tbody = document.getElementById('p-lines');
    if (!pLines.length) {
        tbody.innerHTML = '<tr id="p-empty"><td colspan="6" style="text-align:center; padding:30px; color:var(--muted)">No items added yet. Search above to add stock.</td></tr>';
        pRecalc();
        return;
    }
    tbody.innerHTML = pLines.map((l, i) => {
        const total = (l.qty * l.unit_cost) * (1 + l.gst_rate / 100);
        return `
            <tr>
                <td>${l.name}</td>
                <td><input type="number" min="0.01" step="0.01" class="form-control" value="${l.qty}" style="padding:6px" onchange="pUpdateLine(${i}, 'qty', this.value)"></td>
                <td><input type="number" min="0" step="0.01" class="form-control" value="${l.unit_cost}" style="padding:6px" onchange="pUpdateLine(${i}, 'unit_cost', this.value)"></td>
                <td><input type="number" min="0" step="0.01" class="form-control" value="${l.gst_rate}" style="padding:6px" onchange="pUpdateLine(${i}, 'gst_rate', this.value)"></td>
                <td style="font-weight:700">₹${total.toFixed(2)}</td>
                <td><button class="btn btn-sm btn-icon" style="background:#fee2e2; color:#dc2626" onclick="pRemoveLine(${i})"><i class="fas fa-trash"></i></button></td>
            </tr>
        `;
    }).join('');
    pRecalc();
}

function pUpdateLine(i, field, val) { pLines[i][field] = Math.max(0, parseFloat(val) || 0); pRenderLines(); }
function pRemoveLine(i) { pLines.splice(i, 1); pRenderLines(); }

function pRecalc() {
    let subtotal = 0, gst = 0;
    pLines.forEach(l => {
        const taxable = l.qty * l.unit_cost;
        subtotal += taxable;
        gst += taxable * l.gst_rate / 100;
    });
    document.getElementById('p-subtotal').textContent = '₹' + subtotal.toLocaleString('en-IN', {minimumFractionDigits:2});
    document.getElementById('p-gst').textContent = '₹' + gst.toLocaleString('en-IN', {minimumFractionDigits:2});
    document.getElementById('p-grand').textContent = '₹' + (subtotal + gst).toLocaleString('en-IN', {minimumFractionDigits:2});
}

async function pSave() {
    if (!pSupplierSelected || !document.getElementById('p-supplier-id').value) return toast('Pick a supplier first', 'warning');
    if (!pLines.length) return toast('Add at least one item', 'warning');

    const payload = {
        supplier_id: document.getElementById('p-supplier-id').value,
        outlet_id: document.getElementById('p-outlet').value,
        purchase_date: document.getElementById('p-date').value,
        invoice_ref: document.getElementById('p-invoice-ref').value.trim(),
        notes: document.getElementById('p-notes').value.trim(),
        amount_paid: parseFloat(document.getElementById('p-amount-paid').value) || 0,
        items: pLines
    };

    const d = await apiCall('/api/purchases/index.php', 'POST', payload);
    if (d.success) {
        toast(`Purchase ${d.purchase_number} saved — stock updated`, 'success');
        pLines = [];
        document.getElementById('p-supplier-q').value = '';
        document.getElementById('p-supplier-id').value = '';
        pSupplierSelected = false;
        document.getElementById('p-invoice-ref').value = '';
        document.getElementById('p-notes').value = '';
        document.getElementById('p-amount-paid').value = 0;
        pRenderLines();
        pLoadList();
    } else {
        toast(d.error || 'Failed to save purchase', 'error');
    }
}

// ── Recent purchases list ────────────────────────────
async function pLoadList() {
    const status = document.getElementById('p-filter-status').value;
    const d = await apiCall(`/api/purchases/index.php?status=${status}`);
    if (!d.success) return toast(d.error || 'Failed to load purchases', 'error');

    if (!d.purchases.length) {
        document.getElementById('p-list-tbody').innerHTML = '<tr><td colspan="9" style="text-align:center; padding:30px; color:var(--muted)">No purchases recorded yet.</td></tr>';
        return;
    }

    const statusColor = { paid: '#16a34a', partial: '#d97706', unpaid: '#dc2626' };
    document.getElementById('p-list-tbody').innerHTML = d.purchases.map(p => `
        <tr>
            <td style="font-weight:700; color:var(--primary)">${p.PURCHASE_NUMBER}</td>
            <td style="font-size:12px">${new Date(p.PURCHASE_DATE).toLocaleDateString('en-IN', {day:'2-digit', month:'short', year:'numeric'})}</td>
            <td>${p.SUPPLIER_NAME}</td>
            <td style="font-size:12px; color:var(--muted)">${p.OUTLET_NAME}</td>
            <td style="text-align:center">${p.item_count}</td>
            <td style="text-align:right; font-weight:700">₹${parseFloat(p.GRAND_TOTAL).toLocaleString('en-IN', {minimumFractionDigits:2})}</td>
            <td style="text-align:right; color:${parseFloat(p.BALANCE_DUE) > 0 ? 'var(--red)' : 'var(--muted)'}">₹${parseFloat(p.BALANCE_DUE).toLocaleString('en-IN', {minimumFractionDigits:2})}</td>
            <td><span class="tk-badge" style="background:${statusColor[p.PAYMENT_STATUS]}22; color:${statusColor[p.PAYMENT_STATUS]}; padding:3px 9px; border-radius:6px; font-size:11px; font-weight:700; text-transform:uppercase">${p.PAYMENT_STATUS}</span></td>
            <td>${parseFloat(p.BALANCE_DUE) > 0 ? `<button class="btn btn-sm btn-outline" onclick="pSettle(${p.PURCHASE_ID}, ${p.BALANCE_DUE})">Pay</button>` : ''}</td>
        </tr>
    `).join('');
}

function pSettle(purchaseId, balanceDue) {
    showModal(`
        <div class="modal-header">
            <h3 class="modal-title">Record Payment to Supplier</h3>
            <button class="modal-close" onclick="closeModal()">✕</button>
        </div>
        <div style="padding:20px">
            <div style="font-size:12px; color:var(--muted); margin-bottom:14px">Outstanding balance: <strong>₹${parseFloat(balanceDue).toLocaleString('en-IN', {minimumFractionDigits:2})}</strong></div>
            <div class="form-group">
                <label class="form-label">Amount Paying Now</label>
                <input class="form-control" id="p-settle-amt" type="number" value="${balanceDue}">
            </div>
            <button class="btn btn-primary" style="width:100%" onclick="pDoSettle(${purchaseId})"><i class="fas fa-check"></i> Record Payment</button>
        </div>
    `);
}

async function pDoSettle(purchaseId) {
    const amount = parseFloat(document.getElementById('p-settle-amt').value) || 0;
    if (amount <= 0) return toast('Enter a valid amount', 'warning');
    const d = await apiCall('/api/purchases/settle.php', 'POST', { purchase_id: purchaseId, amount });
    if (d.success) { toast('Payment recorded', 'success'); closeModal(); pLoadList(); }
    else toast(d.error || 'Failed to record payment', 'error');
}
</script>

<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
