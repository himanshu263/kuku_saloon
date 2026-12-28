<?php $pageTitle = 'Advanced Insights'; include dirname(__DIR__, 2) . '/admin/_header.php'; ?>

<div class="card" style="margin-bottom:20px; position:sticky; top:20px; z-index:100; box-shadow:var(--shadow-lg)">
    <div class="card-header" style="padding:12px 20px">
        <div style="display:flex; gap:15px; align-items:center; flex:1">
            <div class="view-toggle" style="background:var(--surface2); padding:4px; border-radius:10px; display:flex">
                <button class="vt-btn active" id="btn-summary" onclick="setView('summary')">Summary View</button>
                <button class="vt-btn" id="btn-detail" onclick="setView('detail')">Detail View</button>
            </div>
            <div style="height:24px; width:1px; background:var(--border)"></div>
            <div style="display:flex; gap:8px; align-items:center">
                <input type="date" id="from-date" class="form-control" value="<?= date('Y-m-01') ?>" style="width:140px">
                <span style="color:var(--muted)">to</span>
                <input type="date" id="to-date" class="form-control" value="<?= date('Y-m-d') ?>" style="width:140px">
            </div>
            <select id="emp-filter" class="form-control" style="width:180px">
                <option value="">All Employees</option>
            </select>
        </div>
        <div style="display:flex; gap:10px">
            <button class="btn btn-primary" onclick="loadData()"><i class="fas fa-sync"></i> Refresh</button>
            <div style="display:flex; gap:5px; background:var(--surface2); padding:4px; border-radius:10px">
                <button class="btn btn-sm btn-outline" onclick="exportExcel()" style="border:none; background:none"><i class="fas fa-file-excel"></i> Excel</button>
                <button class="btn btn-sm btn-outline" onclick="exportPDF()" style="border:none; background:none"><i class="fas fa-file-pdf"></i> PDF</button>
            </div>
        </div>
    </div>
</div>

<!-- SUMMARY VIEW -->
<div id="summary-view">
    <div class="grid-dashboard" style="display:grid; grid-template-columns: repeat(5, 1fr); gap:15px; margin-bottom:20px">
        <div class="stat-card sc-gold">
            <div class="stat-label">Total Revenue</div>
            <div class="stat-value sv-gold" id="sum-total">₹0</div>
        </div>
        <div class="stat-card sc-blue">
            <div class="stat-label">Service Revenue</div>
            <div class="stat-value sv-blue" id="sum-service">₹0</div>
        </div>
        <div class="stat-card sc-teal">
            <div class="stat-label">Product Revenue</div>
            <div class="stat-value sv-teal" id="sum-product">₹0</div>
        </div>
        <div class="stat-card sc-red">
            <div class="stat-label">Total Discount</div>
            <div class="stat-value sv-red" id="sum-discount">₹0</div>
        </div>
        <div class="stat-card sc-green">
            <div class="stat-label">Net Revenue</div>
            <div class="stat-value sv-green" id="sum-net">₹0</div>
        </div>
    </div>

    <div style="display:grid; grid-template-columns: 1fr 2fr; gap:20px; margin-bottom:20px">
        <div class="card">
            <div class="card-header"><span class="card-title">📊 Contribution Split</span></div>
            <div class="card-body">
                <div style="height:250px; margin-bottom:20px"><canvas id="contributionChart"></canvas></div>
                <table class="table-mini">
                    <thead><tr><th>Type</th><th>Amount</th><th>%</th></tr></thead>
                    <tbody id="contribution-tbody"></tbody>
                </table>
            </div>
        </div>
        <div class="card">
            <div class="card-header"><span class="card-title">👨‍💼 Employee Productivity & Profitability</span></div>
            <div class="table-wrap">
                <table id="productivity-table">
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Salary</th>
                            <th>Revenue</th>
                            <th>Productivity</th>
                            <th>Profit (30%)</th>
                            <th>Net Gain</th>
                        </tr>
                    </thead>
                    <tbody id="prod-tbody"></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- DETAIL VIEW -->
<div id="detail-view" style="display:none">
    <div class="card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Bill No</th>
                        <th>Customer</th>
                        <th>Type</th>
                        <th>Item</th>
                        <th>Qty</th>
                        <th style="text-align:right">Amount</th>
                        <th style="text-align:right">Disc</th>
                        <th style="text-align:right">Net</th>
                    </tr>
                </thead>
                <tbody id="detail-tbody"></tbody>
            </table>
        </div>
    </div>
</div>

<script>
let charts = {};
let currentView = 'summary';

async function init() {
    const d = await apiCall('/api/employees/index.php');
    if (d.success) {
        const sel = document.getElementById('emp-filter');
        d.employees.forEach(e => sel.innerHTML += `<option value="${e.EMP_ID}">${e.EMP_NAME}</option>`);
    }
    loadData();
}

function setView(v) {
    currentView = v;
    document.getElementById('summary-view').style.display = v === 'summary' ? 'block' : 'none';
    document.getElementById('detail-view').style.display = v === 'detail' ? 'block' : 'none';
    document.getElementById('btn-summary').classList.toggle('active', v === 'summary');
    document.getElementById('btn-detail').classList.toggle('active', v === 'detail');
    loadData();
}

async function loadData() {
    const from = document.getElementById('from-date').value;
    const to = document.getElementById('to-date').value;
    const empId = document.getElementById('emp-filter').value;

    if (currentView === 'summary') {
        const d = await apiCall(`/api/reports/dashboard_summary.php?from=${from}&to=${to}&emp_id=${empId}`);
        if (!d.success) return;
        renderSummary(d);
    } else {
        const d = await apiCall(`/api/reports/dashboard_details.php?from=${from}&to=${to}&emp_id=${empId}`);
        if (!d.success) return;
        renderDetails(d.data);
    }
}

function renderSummary(d) {
    const s = d.summary;
    document.getElementById('sum-total').textContent = money(s.total_revenue);
    document.getElementById('sum-discount').textContent = money(s.total_discount);
    document.getElementById('sum-net').textContent = money(s.total_subtotal - s.total_discount);

    // Contribution
    const svc = parseFloat(d.contribution.service || 0);
    const prd = parseFloat(d.contribution.product || 0);
    const total = svc + prd;
    
    document.getElementById('sum-service').textContent = money(svc);
    document.getElementById('sum-product').textContent = money(prd);

    document.getElementById('contribution-tbody').innerHTML = `
        <tr><td>Service</td><td>${money(svc)}</td><td>${total ? ((svc/total)*100).toFixed(1) : 0}%</td></tr>
        <tr><td>Product</td><td>${money(prd)}</td><td>${total ? ((prd/total)*100).toFixed(1) : 0}%</td></tr>
    `;

    updateChart(svc, prd);

    // Productivity
    d.productivity.sort((a, b) => parseFloat(b.revenue_generated) - parseFloat(a.revenue_generated));
    document.getElementById('prod-tbody').innerHTML = d.productivity.map(p => {
        const rev = parseFloat(p.revenue_generated);
        const sal = parseFloat(p.BASIC_SALARY || 0);
        const hasSalary = sal > 0;
        // Without a real salary on file, "revenue / salary" is meaningless —
        // it used to fall back to dividing by 1, producing percentages in the
        // millions. Show a plain prompt to set it instead of a fake number.
        const prod = hasSalary ? (rev / sal) * 100 : null;
        const profit = rev * 0.30;
        const netGain = profit - sal;

        return `
            <tr onclick="showEmployeeDetail(${p.EMP_ID}, '${p.EMP_NAME}')" class="clickable-row">
                <td>
                    <div style="font-weight:700">${p.EMP_NAME}</div>
                    <div style="font-size:10px; color:var(--muted)">${p.ROLE}</div>
                </td>
                <td>${hasSalary ? money(sal) : '<span style="color:var(--muted); font-size:11px">Not set</span>'}</td>
                <td style="font-weight:800; color:var(--primary)">${money(rev)}</td>
                <td>
                    ${hasSalary ? `
                    <div style="font-weight:700; color:${prod > 150 ? 'var(--green)' : 'var(--amber)'}">${prod.toFixed(0)}%</div>
                    <div style="width:60px; height:4px; background:#eee; border-radius:2px; margin-top:4px">
                        <div style="width:${Math.min(100, prod/3)}%; height:100%; background:${prod > 150 ? 'var(--green)' : 'var(--amber)'}"></div>
                    </div>
                    ` : '<span style="color:var(--muted); font-size:11px">Set salary to calculate</span>'}
                </td>
                <td style="color:var(--teal); font-weight:700">${money(profit)}</td>
                <td style="font-weight:800; color:${netGain >= 0 ? 'var(--green)' : 'var(--red)'}">${money(netGain)}</td>
            </tr>
        `;
    }).join('');
}

function renderDetails(data) {
    document.getElementById('detail-tbody').innerHTML = data.map(i => `
        <tr style="border-bottom:1px solid var(--surface2)">
            <td style="font-size:11px">${new Date(i.date).toLocaleDateString()}</td>
            <td style="font-weight:600">${i.bill_no}</td>
            <td>${i.customer}</td>
            <td><span class="badge ${i.type==='service'?'bg-blue':'bg-teal'}">${i.type}</span></td>
            <td style="font-size:12px">${i.item_name}</td>
            <td style="text-align:center">${i.qty}</td>
            <td style="text-align:right">${money(i.amount)}</td>
            <td style="text-align:right; color:var(--red)">-${money(i.discount)}</td>
            <td style="text-align:right; font-weight:700">${money(i.net)}</td>
        </tr>
    `).join('');
}

function updateChart(svc, prd) {
    if (charts.contribution) charts.contribution.destroy();
    const ctx = document.getElementById('contributionChart').getContext('2d');
    charts.contribution = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Service', 'Product'],
            datasets: [{
                data: [svc, prd],
                backgroundColor: ['#3b82f6', '#10b981'],
                borderWidth: 0,
                cutout: '70%'
            }]
        },
        options: {
            plugins: { legend: { display: false } },
            maintainAspectRatio: false
        }
    });
}

async function showEmployeeDetail(id, name) {
    const from = document.getElementById('from-date').value;
    const to = document.getElementById('to-date').value;
    const d = await apiCall(`/api/reports/dashboard_details.php?from=${from}&to=${to}&emp_id=${id}`);
    
    if (!d.success) return;

    let html = `
        <div class="modal-header">
            <div>
                <h3 class="modal-title">${name} — Performance Detail</h3>
                <p style="font-size:12px; color:var(--muted)">${from} to ${to}</p>
            </div>
            <button class="modal-close" onclick="closeModal()">✕</button>
        </div>
        <div style="padding:20px">
            <div class="table-wrap">
                <table class="table-mini">
                    <thead><tr><th>Date</th><th>Item</th><th>Type</th><th style="text-align:right">Revenue</th></tr></thead>
                    <tbody>
                        ${d.data.map(i => `
                            <tr>
                                <td>${new Date(i.date).toLocaleDateString()}</td>
                                <td>${i.item_name}</td>
                                <td><span class="badge ${i.type==='service'?'bg-blue':'bg-teal'}">${i.type}</span></td>
                                <td style="text-align:right; font-weight:700">${money(i.net)}</td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
        </div>
    `;
    showModal(html);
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
    let table = currentView === 'summary' ? document.getElementById('productivity-table') : document.querySelector('#detail-view table');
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
    const from = document.getElementById('from-date').value;
    const to = document.getElementById('to-date').value;
    const reportTitle = currentView === 'summary' ? 'Employee Productivity Summary' : 'Transaction Detail';
    const brand = `<table style="border-collapse:collapse">
        <tr>${logo ? `<td rowspan="4" style="width:90px;border:none;padding:4px 8px"><img src="${logo}" style="max-width:80px;max-height:80px"></td>` : ''}<td style="border:none;padding:4px 8px;font-size:20px;font-weight:bold;color:#8b5cf6">${esc(window.APP_NAME || (document.querySelector('.sb-logo-name')||{}).textContent || '')}</td></tr>
        <tr><td style="border:none;padding:4px 8px;font-size:14px;font-weight:bold;color:#333333">${esc(reportTitle)} Report</td></tr>
        <tr><td style="border:none;padding:4px 8px;font-size:11px;color:#666666">Period: ${esc(from)} to ${esc(to)}</td></tr>
        <tr><td style="border:none;padding:4px 8px;font-size:11px;color:#666666">Generated: ${esc(new Date().toLocaleString())}</td></tr>
        </table><br>`;

    let html = `<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40"><head><meta charset="UTF-8"></head><body>${brand}<table style="border-collapse:collapse">${body}</table></body></html>`;

    let blob = new Blob(['﻿' + html], { type: 'application/vnd.ms-excel;charset=utf-8;' });
    let link = document.createElement("a");
    link.href = URL.createObjectURL(blob);
    link.setAttribute("download", `${window.APP_NAME}_Report_${currentView}_${new Date().toISOString().split('T')[0]}.xls`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    toast('Excel export downloaded', 'success');
}

function exportPDF() {
    window.print();
}

init();
</script>

<style>
@media print {
    .sidebar, .topbar, .card-header, .btn, .view-toggle, .vt-btn { display: none !important; }
    .main-wrap { margin: 0 !important; padding: 0 !important; }
    .page-content { padding: 0 !important; }
    .card { border: none !important; box-shadow: none !important; }
    body { background: #fff !important; }
    .ec-avatar, .stat-card { border: 1px solid #eee !important; }
    #summary-view, #detail-view { display: block !important; }
    .grid-dashboard { grid-template-columns: repeat(3, 1fr) !important; }
}

.vt-btn { padding: 8px 20px; border: none; background: none; border-radius: 8px; font-weight: 600; color: var(--muted); cursor: pointer; transition: 0.2s; }
.vt-btn.active { background: #fff; color: var(--primary); box-shadow: var(--shadow-sm); }
.dark-mode .vt-btn.active { background: var(--surface2); color: #fff; }

.table-mini { width: 100%; border-collapse: collapse; }
.table-mini th { text-align: left; padding: 10px; font-size: 11px; text-transform: uppercase; color: var(--muted); border-bottom: 1px solid var(--border); }
.table-mini td { padding: 10px; font-size: 13px; border-bottom: 1px solid var(--surface2); }

#productivity-table td { vertical-align: middle; padding: 15px 10px; }
.badge { padding: 4px 8px; border-radius: 6px; font-size: 10px; font-weight: 700; text-transform: uppercase; }
.bg-blue { background: #dbeafe; color: #1e40af; }
.bg-teal { background: #ccfbf1; color: #115e59; }

.clickable-row { cursor: pointer; transition: background 0.2s; }
.clickable-row:hover { background: var(--primary-light) !important; }
</style>

<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
