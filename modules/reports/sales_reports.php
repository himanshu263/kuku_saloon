<?php $pageTitle = 'Sales & Compliance Reports'; include dirname(__DIR__, 2) . '/admin/_header.php'; ?>

<div class="card" style="margin-bottom:20px">
    <div class="card-header">
        <div style="display:flex; gap:15px; align-items:center; flex:1">
            <div class="view-toggle" style="background:var(--surface2); padding:4px; border-radius:10px; display:flex">
                <button class="vt-btn active" id="btn-media" onclick="setTab('media')">Media Split</button>
                <button class="vt-btn" id="btn-billwise" onclick="setTab('billwise')">Bill-wise Summary</button>
                <?php if ($activeGstScheme !== 'composition'): ?>
                <button class="vt-btn" id="btn-gstr1" onclick="setTab('gstr1')">GSTR-1</button>
                <?php endif; ?>
                <button class="vt-btn" id="btn-hourly" onclick="setTab('hourly')">Hourly Sales</button>
                <button class="vt-btn" id="btn-day_summary" onclick="setTab('day_summary')" style="color:var(--primary)"><b>Day Close Summary</b></button>
            </div>
            <div style="height:24px; width:1px; background:var(--border)"></div>
            <div style="display:flex; gap:8px; align-items:center">
                <input type="date" id="f-from" class="form-control" value="<?= date('Y-m-d') ?>" style="width:140px">
                <input type="date" id="f-to" class="form-control" value="<?= date('Y-m-d') ?>" style="width:140px">
                <button class="btn btn-primary" onclick="load()"><i class="fas fa-sync"></i></button>
            </div>
        </div>
        <div style="display:flex; gap:10px">
            <button class="btn btn-outline" onclick="exportExcel()"><i class="fas fa-file-excel"></i> Excel</button>
            <button class="btn btn-outline" onclick="exportPDF()"><i class="fas fa-file-pdf"></i> PDF</button>
        </div>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table id="report-table">
            <thead id="thead"></thead>
            <tbody id="tbody"></tbody>
        </table>
    </div>
</div>

<script>
let currentTab = 'media';

function setTab(t) {
    currentTab = t;
    document.querySelectorAll('.vt-btn').forEach(b => b.classList.toggle('active', b.id === 'btn-' + t));
    load();
}

async function load() {
    const from = document.getElementById('f-from').value;
    const to = document.getElementById('f-to').value;
    const d = await apiCall(`/api/reports/sales_analytics.php?type=${currentTab}&from=${from}&to=${to}`);
    if (!d.success) return;

    render(d.data);
}

function render(data) {
    const thead = document.getElementById('thead');
    const tbody = document.getElementById('tbody');

    if (currentTab === 'media') {
        // 1. Process data into matrix
        const dates = [...new Set(data.map(r => r.dt))].sort((a,b) => new Date(b) - new Date(a));
        const modes = [...new Set(data.map(r => r.PAYMENT_MODE))];
        const matrix = {};
        
        data.forEach(r => {
            if (!matrix[r.dt]) matrix[r.dt] = {};
            matrix[r.dt][r.PAYMENT_MODE] = parseFloat(r.amount);
        });

        // 2. Build Header
        thead.innerHTML = `<tr><th>Date</th>${modes.map(m => `<th style="text-align:right">${(m || 'OTHER').toUpperCase()}</th>`).join('')}<th style="text-align:right; color:var(--primary)">Total</th></tr>`;
        
        // 3. Build Body
        tbody.innerHTML = dates.map(dt => {
            let rowTotal = 0;
            const cells = modes.map(m => {
                const val = matrix[dt][m] || 0;
                rowTotal += val;
                return `<td style="text-align:right">${val ? money(val) : '—'}</td>`;
            }).join('');
            
            return `
                <tr>
                    <td style="font-weight:700">${new Date(dt).toLocaleDateString([], {day:'2-digit', month:'short', year:'numeric'})}</td>
                    ${cells}
                    <td style="text-align:right; font-weight:800; color:var(--primary)">${money(rowTotal)}</td>
                </tr>
            `;
        }).join('') || '<tr><td colspan="10" style="text-align:center; padding:30px">No data found</td></tr>';

        // Grand total footer across the whole period - this was missing
        // entirely before (only per-day row totals existed).
        if (dates.length) {
            const modeGrandTotals = {};
            let grandTotal = 0;
            data.forEach(r => {
                const amt = parseFloat(r.amount) || 0;
                modeGrandTotals[r.PAYMENT_MODE] = (modeGrandTotals[r.PAYMENT_MODE] || 0) + amt;
                grandTotal += amt;
            });
            const footCells = modes.map(m => `<td style="text-align:right">${money(modeGrandTotals[m] || 0)}</td>`).join('');
            tbody.innerHTML += `
                <tr style="border-top:2px solid var(--primary); background:var(--surface2)">
                    <td style="font-weight:800">TOTAL</td>
                    ${footCells}
                    <td style="text-align:right; font-weight:800; color:var(--primary); font-size:15px">${money(grandTotal)}</td>
                </tr>
            `;
        }
    } 
    
    else if (currentTab === 'billwise') {
        thead.innerHTML = '<tr><th>Date/Time</th><th>Bill No</th><th>Customer</th><th>Mode</th><th style="text-align:right">Total</th><th>Status</th></tr>';
        tbody.innerHTML = data.map(r => {
            const cancelled = Number(r.IS_CANCELLED) === 1;
            return `
            <tr style="${cancelled ? 'opacity:0.5' : ''}">
                <td style="font-size:11px">${new Date(r.CREATED_AT).toLocaleString([], {day:'2-digit', month:'short', hour:'2-digit', minute:'2-digit'})}</td>
                <td style="font-weight:700">${r.INVOICE_NUMBER}</td>
                <td>${r.FULL_NAME}</td>
                <td><span class="badge bg-muted">${r.PAYMENT_MODE}</span></td>
                <td style="text-align:right; font-weight:800">${money(r.GRAND_TOTAL)}</td>
                <td>${cancelled ? '<span class="badge bg-red" style="font-size:9px">CANCELLED</span>' : '<span class="badge bg-green" style="font-size:9px">PAID</span>'}</td>
            </tr>`;
        }).join('') || '<tr><td colspan="6" style="text-align:center; padding:30px">No bills found</td></tr>';
    }

    else if (currentTab === 'gstr1') {
        thead.innerHTML = '<tr><th>HSN Code</th><th>GST Rate</th><th style="text-align:right">Taxable Amount</th><th style="text-align:right">CGST</th><th style="text-align:right">SGST</th><th style="text-align:right">Grand Total</th></tr>';
        tbody.innerHTML = data.map(r => `
            <tr>
                <td><code style="background:var(--surface2); padding:2px 6px; border-radius:4px">${r.HSN_CODE || '—'}</code></td>
                <td><strong>${r.GST_RATE}%</strong></td>
                <td style="text-align:right">${money(r.taxable)}</td>
                <td style="text-align:right">${money(r.cgst)}</td>
                <td style="text-align:right">${money(r.sgst)}</td>
                <td style="text-align:right; font-weight:800; color:var(--primary)">${money(r.total)}</td>
            </tr>
        `).join('') || '<tr><td colspan="6" style="text-align:center; padding:30px">No tax data found</td></tr>';
    }

    else if (currentTab === 'hourly') {
        thead.innerHTML = '<tr><th>Hour of Day</th><th style="text-align:center">Bills</th><th style="text-align:right">Revenue</th></tr>';
        tbody.innerHTML = data.map(r => `
            <tr>
                <td><strong>${r.hr}:00 - ${r.hr}:59</strong></td>
                <td style="text-align:center">${r.bills}</td>
                <td style="text-align:right; font-weight:700">${money(r.amount)}</td>
            </tr>
        `).join('') || '<tr><td colspan="3" style="text-align:center; padding:30px">No hourly data found</td></tr>';
    }

    else if (currentTab === 'day_summary') {
        const salesTotal = data.sales.reduce((acc, s) => acc + parseFloat(s.amount), 0);
        const net = salesTotal - parseFloat(data.expenses);

        thead.innerHTML = '<tr><th>Description</th><th style="text-align:right">Amount</th></tr>';
        tbody.innerHTML = `
            ${data.sales.map(s => `
                <tr><td>Sales via ${s.PAYMENT_MODE.toUpperCase()}</td><td style="text-align:right; font-weight:600">${money(s.amount)}</td></tr>
            `).join('')}
            <tr style="background:var(--surface2); font-weight:800"><td style="color:var(--primary)">Total Daily Sales</td><td style="text-align:right; color:var(--primary)">${money(salesTotal)}</td></tr>
            <tr><td style="color:var(--red)">Total Daily Expenses</td><td style="text-align:right; color:var(--red)">- ${money(data.expenses)}</td></tr>
            <tr style="background:var(--primary-light); font-size:18px"><td style="font-weight:800">Net Business Position</td><td style="text-align:right; font-weight:900; color:var(--primary)">${money(net)}</td></tr>
        `;
    }
}

load();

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
    let table = document.getElementById('report-table');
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
    const from = document.getElementById('f-from').value;
    const to = document.getElementById('f-to').value;
    const reportTitle = (currentTab || 'sales').replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
    const brand = `<table style="border-collapse:collapse">
        <tr>${logo ? `<td rowspan="4" style="width:90px;border:none;padding:4px 8px"><img src="${logo}" style="max-width:80px;max-height:80px"></td>` : ''}<td style="border:none;padding:4px 8px;font-size:20px;font-weight:bold;color:#8b5cf6">${esc(window.APP_NAME || '')}</td></tr>
        <tr><td style="border:none;padding:4px 8px;font-size:14px;font-weight:bold;color:#333333">${esc(reportTitle)} Report</td></tr>
        <tr><td style="border:none;padding:4px 8px;font-size:11px;color:#666666">Period: ${esc(from)} to ${esc(to)}</td></tr>
        <tr><td style="border:none;padding:4px 8px;font-size:11px;color:#666666">Generated: ${esc(new Date().toLocaleString())}</td></tr>
        </table><br>`;

    let html = `<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40"><head><meta charset="UTF-8"></head><body>${brand}<table style="border-collapse:collapse">${body}</table></body></html>`;
    let blob = new Blob(['﻿' + html], { type: 'application/vnd.ms-excel;charset=utf-8;' });
    let link = document.createElement("a");
    link.href = URL.createObjectURL(blob);
    link.setAttribute("download", `${window.APP_NAME}_Sales_${currentTab}_${new Date().toISOString().split('T')[0]}.xls`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    toast('Excel export downloaded', 'success');
}

function exportPDF() {
    window.print();
}
</script>

<style>
.vt-btn { padding: 8px 15px; border: none; background: none; border-radius: 8px; font-weight: 600; color: var(--muted); cursor: pointer; transition: 0.2s; font-size: 13px; }
.vt-btn.active { background: #fff; color: var(--primary); box-shadow: var(--shadow-sm); }
.dark-mode .vt-btn.active { background: var(--surface2); color: #fff; }
.badge { padding: 4px 8px; border-radius: 6px; font-size: 10px; font-weight: 700; text-transform: uppercase; }

@media print {
    .sidebar, .topbar, .card-header, .btn, .view-toggle, .vt-btn { display: none !important; }
    .main-wrap { margin: 0 !important; padding: 0 !important; }
    .page-content { padding: 0 !important; }
    .card { border: none !important; box-shadow: none !important; }
    body { background: #fff !important; }
}
</style>

<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
