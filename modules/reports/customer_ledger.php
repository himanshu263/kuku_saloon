<?php $pageTitle = 'Customer Ledger'; include dirname(__DIR__, 2) . '/admin/_header.php'; ?>

<div class="card" style="margin-bottom:20px">
    <div class="card-header">
        <div style="display:flex; gap:15px; align-items:center; flex:1">
            <span class="card-title">📖 Customer Ledger</span>
            <div style="display:flex; gap:8px; align-items:center; flex:1">
                <div style="position:relative; flex:1">
                    <input type="text" id="cust-search" class="form-control" placeholder="Search Customer (Name/Mobile)..." oninput="searchCust(this.value)">
                    <div id="cust-results" class="results-dropdown"></div>
                    <input type="hidden" id="selected-cust-id">
                </div>
                <input type="date" id="f-from" class="form-control" value="<?= date('Y-m-d', strtotime('-30 days')) ?>" style="width:140px">
                <input type="date" id="f-to" class="form-control" value="<?= date('Y-m-d') ?>" style="width:140px">
                <button class="btn btn-primary" onclick="loadLedger()"><i class="fas fa-sync"></i> Get Ledger</button>
            </div>
        </div>
        <div style="display:flex; gap:10px">
            <button class="btn btn-outline" onclick="exportExcel()"><i class="fas fa-file-excel"></i> Excel</button>
            <button class="btn btn-outline" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
        </div>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table id="ledger-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Reference / Type</th>
                    <th style="text-align:right">Credit (Cr)</th>
                    <th style="text-align:right">Debit (Dr)</th>
                    <th style="text-align:right">Balance</th>
                </tr>
            </thead>
            <tbody id="tbody">
                <tr><td colspan="5" style="text-align:center; padding:50px; color:var(--muted)">Select a customer to view ledger</td></tr>
            </tbody>
        </table>
    </div>
</div>

<script>
let customers = [];

async function searchCust(q) {
    if (q.length < 2) { document.getElementById('cust-results').style.display = 'none'; return; }
    const d = await apiCall(`/api/customers/index.php?search=${q}`);
    if (d.success) {
        customers = d.customers;
        const res = document.getElementById('cust-results');
        res.innerHTML = d.customers.map(c => `
            <div class="dropdown-item" onclick="selectCust(${c.CUSTOMER_ID}, '${c.FULL_NAME}')">
                <strong>${c.FULL_NAME}</strong> <small>(${c.MOBILE})</small>
            </div>
        `).join('');
        res.style.display = 'block';
    }
}

function selectCust(id, name) {
    document.getElementById('selected-cust-id').value = id;
    document.getElementById('cust-search').value = name;
    document.getElementById('cust-results').style.display = 'none';
    loadLedger();
}

async function loadLedger() {
    const id = document.getElementById('selected-cust-id').value;
    const from = document.getElementById('f-from').value;
    const to = document.getElementById('f-to').value;
    if (!id) return toast('Select a customer first', 'warning');

    const d = await apiCall(`/api/reports/customer_ledger.php?customer_id=${id}&from=${from}&to=${to}`);
    if (!d.success) return toast(d.error, 'error');

    render(d);
}

function render(data) {
    const tbody = document.getElementById('tbody');
    let balance = data.opening_balance;

    let html = `
        <tr style="background:var(--primary-light)">
            <td colspan="5" style="padding:20px">
                <div style="font-size:12px; color:var(--muted); text-transform:uppercase">Statement For</div>
                <div style="font-size:18px; font-weight:800; color:var(--primary)">${data.customer.FULL_NAME} <span style="font-size:13px; font-weight:400; color:var(--text)">(${data.customer.MOBILE})</span></div>
            </td>
        </tr>
        <tr style="background:var(--surface2); font-weight:700">
            <td colspan="2">Opening Balance</td>
            <td colspan="2"></td>
            <td style="text-align:right">${money(balance)}</td>
        </tr>
    `;

    html += data.ledger.map(r => {
        balance += (parseFloat(r.cr) - parseFloat(r.dr));
        return `
            <tr>
                <td style="font-size:12px">${new Date(r.dt).toLocaleString([], {day:'2-digit', month:'short', hour:'2-digit', minute:'2-digit'})}</td>
                <td>
                    <div style="font-weight:700">${r.ref}</div>
                    <div style="font-size:10px; color:var(--muted)">${r.type}</div>
                </td>
                <td style="text-align:right; color:var(--green); font-weight:600">${r.cr > 0 ? money(r.cr) : '—'}</td>
                <td style="text-align:right; color:var(--red); font-weight:600">${r.dr > 0 ? money(r.dr) : '—'}</td>
                <td style="text-align:right; font-weight:800; background:var(--primary-light)">${money(balance)}</td>
            </tr>
        `;
    }).join('');

    tbody.innerHTML = html || '<tr><td colspan="5" style="text-align:center; padding:30px">No transactions found</td></tr>';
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
    let table = document.getElementById('ledger-table');
    let rows = Array.from(table.rows);
    const esc = s => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    let body = rows.map(row => '<tr>' + Array.from(row.cells).map(cell => {
        const isHeader = cell.tagName === 'TH';
        const tag = isHeader ? 'th' : 'td';
        const style = isHeader
            ? "background:#8b5cf6;color:#ffffff;font-weight:bold;padding:6px 8px;border:1px solid #ffffff;text-align:left"
            : "padding:5px 8px;border:1px solid #dddddd";
        return `<${tag} style="${style}">${esc(cell.innerText)}</${tag}>`;
    }).join('') + '</tr>').join('');

    const logo = await fetchLogoDataUri();
    const custName = document.getElementById('cust-search').value;
    const from = document.getElementById('f-from').value;
    const to = document.getElementById('f-to').value;
    const brand = `<table style="border-collapse:collapse">
        <tr>${logo ? `<td rowspan="4" style="width:90px;border:none;padding:4px 8px"><img src="${logo}" style="max-width:80px;max-height:80px"></td>` : ''}<td style="border:none;padding:4px 8px;font-size:20px;font-weight:bold;color:#8b5cf6">${esc(window.APP_NAME || (document.querySelector('.sb-logo-name')||{}).textContent || '')}</td></tr>
        <tr><td style="border:none;padding:4px 8px;font-size:14px;font-weight:bold;color:#333333">Customer Ledger Report</td></tr>
        <tr><td style="border:none;padding:4px 8px;font-size:11px;color:#666666">Customer: ${esc(custName)} &nbsp;|&nbsp; Period: ${esc(from)} to ${esc(to)}</td></tr>
        <tr><td style="border:none;padding:4px 8px;font-size:11px;color:#666666">Generated: ${esc(new Date().toLocaleString())}</td></tr>
        </table><br>`;

    let html = `<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40"><head><meta charset="UTF-8"></head><body>${brand}<table style="border-collapse:collapse">${body}</table></body></html>`;
    let blob = new Blob(['﻿' + html], { type: 'application/vnd.ms-excel;charset=utf-8;' });
    let link = document.createElement("a");
    link.href = URL.createObjectURL(blob);
    link.setAttribute("download", `Ledger_${document.getElementById('cust-search').value}_${new Date().toISOString().split('T')[0]}.xls`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}
</script>

<style>
.card-header { overflow: visible !important; }
.results-dropdown { 
    position: absolute; top: 100%; left: 0; 
    background: #fff; border: 1px solid var(--border); 
    border-radius: 12px; box-shadow: var(--shadow-lg); 
    width: 100%; z-index: 9999; display: none; 
    max-height: 250px; overflow-y: auto; 
}
.dropdown-item { padding: 10px 15px; border-bottom: 1px solid var(--surface2); cursor: pointer; transition: 0.2s; }
.dropdown-item:hover { background: var(--primary-light); }

@media print {
    .sidebar, .topbar, .card-header, .btn, .results-dropdown { display: none !important; }
    .main-wrap { margin: 0 !important; padding: 0 !important; }
    .page-content { padding: 0 !important; }
    .card { border: none !important; box-shadow: none !important; }
    body { background: #fff !important; }
}
</style>

<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
