<?php $pageTitle = 'Expense Management'; include dirname(__DIR__, 2) . '/admin/_header.php'; ?>

<div class="card" style="margin-bottom:20px">
    <div class="card-header">
        <div style="display:flex; gap:15px; align-items:center; flex:1">
            <span class="card-title">💸 Expenses</span>
            <div style="display:flex; gap:8px; align-items:center">
                <input type="date" id="f-from" class="form-control" value="<?= date('Y-m-d') ?>" style="width:140px">
                <input type="date" id="f-to" class="form-control" value="<?= date('Y-m-d') ?>" style="width:140px">
                <select id="f-cat" class="form-control" style="width:180px">
                    <option value="">All Categories</option>
                </select>
            </div>
        </div>
        <div style="display:flex; gap:10px">
            <button class="btn btn-primary" onclick="openAdd()"><i class="fas fa-plus"></i> Add Expense</button>
            <div style="display:flex; gap:5px; background:var(--surface2); padding:4px; border-radius:10px">
                <button class="btn btn-sm btn-outline" onclick="exportExcel()" style="border:none; background:none"><i class="fas fa-file-excel"></i> Excel</button>
                <button class="btn btn-sm btn-outline" onclick="exportPDF()" style="border:none; background:none"><i class="fas fa-file-pdf"></i> PDF</button>
            </div>
            <button class="btn btn-outline" onclick="load()"><i class="fas fa-sync"></i></button>
        </div>
    </div>
</div>

<div style="display:grid; grid-template-columns: 2fr 1fr; gap:20px">
    <div class="card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Category</th>
                        <th>Description</th>
                        <th>Mode</th>
                        <th style="text-align:right">Amount</th>
                        <th style="text-align:center">Actions</th>
                    </tr>
                </thead>
                <tbody id="tbody"></tbody>
            </table>
        </div>
    </div>
    <div>
        <div class="card" style="margin-bottom:20px; background:var(--primary); color:#fff">
            <div class="card-body" style="text-align:center; padding:30px">
                <div style="font-size:12px; text-transform:uppercase; opacity:0.8; margin-bottom:10px">Total Expenses</div>
                <div style="font-size:32px; font-weight:800" id="total-val">₹0.00</div>
            </div>
        </div>
        <div class="card">
            <div class="card-header"><span class="card-title">📂 Categories Summary</span></div>
            <div class="card-body">
                <div id="cat-summary"></div>
            </div>
        </div>
    </div>
</div>

<script>
let categories = [];

async function load() {
    const from = document.getElementById('f-from').value;
    const to = document.getElementById('f-to').value;
    const catId = document.getElementById('f-cat').value;

    const d = await apiCall(`/api/expenses/index.php?from=${from}&to=${to}&category_id=${catId}`);
    if (!d.success) return;

    categories = d.categories;
    const sel = document.getElementById('f-cat');
    const curCat = sel.value;
    sel.innerHTML = '<option value="">All Categories</option>' + categories.map(c => `<option value="${c.ID}" ${c.ID==curCat?'selected':''}>${c.NAME}</option>`).join('');

    let total = 0;
    const catMap = {};

    document.getElementById('tbody').innerHTML = d.expenses.map(e => {
        total += parseFloat(e.AMOUNT);
        catMap[e.CATEGORY_NAME] = (catMap[e.CATEGORY_NAME] || 0) + parseFloat(e.AMOUNT);

        return `
            <tr>
                <td style="font-size:12px">${new Date(e.EXPENSE_DATE).toLocaleDateString()}</td>
                <td><span class="badge bg-blue">${e.CATEGORY_NAME}</span></td>
                <td style="font-size:13px">${e.DESCRIPTION || '—'}</td>
                <td>${statusBadge(e.PAYMENT_MODE)}</td>
                <td style="text-align:right; font-weight:800; color:var(--red)">₹${parseFloat(e.AMOUNT).toLocaleString('en-IN', {minimumFractionDigits:2})}</td>
                <td style="text-align:center">
                    <div style="display:flex; gap:5px; justify-content:center">
                        <button class="btn btn-icon btn-sm" onclick="openEdit(${JSON.stringify(e).replace(/"/g, '&quot;')})"><i class="fas fa-edit"></i></button>
                        <button class="btn btn-icon btn-sm btn-red" onclick="del(${e.ID})"><i class="fas fa-trash"></i></button>
                    </div>
                </td>
            </tr>
        `;
    }).join('');

    document.getElementById('total-val').textContent = money(total);

    // Categories Summary
    document.getElementById('cat-summary').innerHTML = Object.entries(catMap).map(([name, val]) => `
        <div style="display:flex; justify-content:space-between; padding:10px 0; border-bottom:1px solid var(--surface2)">
            <span style="font-weight:600">${name}</span>
            <span style="font-weight:700">${money(val)}</span>
        </div>
    `).join('') || '<div style="text-align:center; color:var(--muted); padding:20px">No data</div>';
}

function openAdd() {
    showModal(`
        <div class="modal-header"><h3 class="modal-title">Record Expense</h3><button class="modal-close" onclick="closeModal()">✕</button></div>
        <div style="padding:22px;overflow-y:auto;max-height:65vh">
            <div class="form-group">
                <label class="form-label">Category *</label>
                <select class="form-control" id="m-cat">${categories.map(c => `<option value="${c.ID}">${c.NAME}</option>`).join('')}</select>
            </div>
            <div class="form-grid-2" style="padding:0;margin-top:15px">
                <div class="form-group"><label class="form-label">Amount (₹) *</label><input type="number" class="form-control" id="m-amt" step="0.01"></div>
                <div class="form-group"><label class="form-label">Date *</label><input type="date" class="form-control" id="m-date" value="${new Date().toISOString().split('T')[0]}"></div>
            </div>
            <div class="form-group" style="margin-top:15px">
                <label class="form-label">Payment Mode</label>
                <select class="form-control" id="m-mode">
                    <option value="cash">Cash</option>
                    <option value="upi">UPI</option>
                    <option value="card">Card</option>
                    <option value="bank_transfer">Bank Transfer</option>
                </select>
            </div>
            <div class="form-group" style="margin-top:15px">
                <label class="form-label">Description</label>
                <textarea class="form-control" id="m-desc" rows="3"></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal()">Cancel</button>
            <button class="btn btn-primary" onclick="save()"><i class="fas fa-check"></i> Save Expense</button>
        </div>
    `);
}

function openEdit(e) {
    openAdd();
    document.querySelector('.modal-title').textContent = 'Edit Expense';
    document.getElementById('m-cat').value = e.CATEGORY_ID;
    document.getElementById('m-amt').value = e.AMOUNT;
    document.getElementById('m-date').value = e.EXPENSE_DATE;
    document.getElementById('m-mode').value = e.PAYMENT_MODE;
    document.getElementById('m-desc').value = e.DESCRIPTION;
    
    const btn = document.querySelector('.modal-footer .btn-primary');
    btn.onclick = () => save(e.ID);
    btn.textContent = 'Update Expense';
}

async function save(id = 0) {
    const payload = {
        id,
        category_id: document.getElementById('m-cat').value,
        amount: document.getElementById('m-amt').value,
        expense_date: document.getElementById('m-date').value,
        payment_mode: document.getElementById('m-mode').value,
        description: document.getElementById('m-desc').value
    };

    if (!payload.category_id || !payload.amount || !payload.expense_date) return toast('All fields required', 'error');

    const d = await apiCall('/api/expenses/index.php', 'POST', payload);
    if (d.success) { toast(d.message, 'success'); closeModal(); load(); }
    else toast(d.error, 'error');
}

async function del(id) {
    if (!confirm('Delete this expense?')) return;
    const d = await apiCall('/api/expenses/index.php', 'DELETE', {id});
    if (d.success) { toast(d.message, 'success'); load(); }
}

async function fetchLogoDataUri() {
    if (!window.APP_LOGO) return '';
    try {
        const res = await fetch(window.APP_LOGO);
        if (!res.ok) return '';
        const blob = await res.blob();
        return await new Promise(resolve => {
            const reader = new FileReader();
            reader.onloadend = () => resolve(reader.result);
            reader.onerror = () => resolve('');
            reader.readAsDataURL(blob);
        });
    } catch (e) { return ''; }
}

async function exportExcel() {
    let table = document.querySelector('.card table');
    let rows = Array.from(table.rows);
    const esc = s => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    let body = rows.map(row => {
        let cells = Array.from(row.cells).slice(0, -1); // Exclude actions column
        return '<tr>' + cells.map(cell => {
            const isHeader = cell.tagName === 'TH';
            const tag = isHeader ? 'th' : 'td';
            const style = isHeader
                ? "background:#8b5cf6;color:#ffffff;font-weight:bold;padding:6px 8px;border:1px solid #ffffff;text-align:left"
                : "padding:5px 8px;border:1px solid #dddddd";
            return `<${tag} style="${style}">${esc(cell.innerText)}</${tag}>`;
        }).join('') + '</tr>';
    }).join('');

    const logo = await fetchLogoDataUri();
    const from = document.getElementById('f-from').value;
    const to = document.getElementById('f-to').value;
    const brand = `<table style="border-collapse:collapse">
        <tr>${logo ? `<td rowspan="4" style="width:90px;border:none;padding:4px 8px"><img src="${logo}" style="max-width:80px;max-height:80px"></td>` : ''}<td style="border:none;padding:4px 8px;font-size:20px;font-weight:bold;color:#8b5cf6">${esc(window.APP_NAME || (document.querySelector('.sb-logo-name')||{}).textContent || '')}</td></tr>
        <tr><td style="border:none;padding:4px 8px;font-size:14px;font-weight:bold;color:#333333">Expenses Report</td></tr>
        <tr><td style="border:none;padding:4px 8px;font-size:11px;color:#666666">Period: ${esc(from)} to ${esc(to)}</td></tr>
        <tr><td style="border:none;padding:4px 8px;font-size:11px;color:#666666">Generated: ${esc(new Date().toLocaleString())}</td></tr>
        </table><br>`;

    let html = `<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40"><head><meta charset="UTF-8"></head><body>${brand}<table style="border-collapse:collapse">${body}</table></body></html>`;
    let blob = new Blob(['﻿' + html], { type: 'application/vnd.ms-excel;charset=utf-8;' });
    let link = document.createElement("a");
    link.href = URL.createObjectURL(blob);
    link.setAttribute("download", `${window.APP_NAME}_Expenses_${new Date().toISOString().split('T')[0]}.xls`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    toast('Excel export downloaded', 'success');
}

function exportPDF() {
    window.print();
}

load();
</script>

<style>
.badge { padding: 4px 8px; border-radius: 6px; font-size: 10px; font-weight: 700; text-transform: uppercase; }
.bg-blue { background: #dbeafe; color: #1e40af; }

@media print {
    .sidebar, .topbar, .card-header, .btn, .modal-close { display: none !important; }
    .main-wrap { margin: 0 !important; padding: 0 !important; }
    .page-content { padding: 0 !important; }
    .card { border: none !important; box-shadow: none !important; }
    body { background: #fff !important; }
}
</style>

<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
