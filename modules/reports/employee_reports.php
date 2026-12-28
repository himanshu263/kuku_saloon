<?php $pageTitle = 'Employee Performance Report'; include dirname(__DIR__, 2) . '/admin/_header.php'; ?>

<div class="card" style="margin-bottom:20px">
    <div class="card-header">
        <span class="card-title">📊 Employee Performance & Revenue Split</span>
        <div style="display:flex; gap:10px">
            <select id="emp-filter" class="form-control" style="width:200px" onchange="load()">
                <option value="">All Employees</option>
            </select>
            <input type="date" id="from-date" class="form-control" value="<?= date('Y-m-01') ?>">
            <input type="date" id="to-date" class="form-control" value="<?= date('Y-m-d') ?>">
            <button class="btn btn-primary" onclick="load()"><i class="fas fa-sync"></i> Filter</button>
            <button class="btn btn-outline" onclick="exportExcel()"><i class="fas fa-file-excel"></i> Export</button>
        </div>
    </div>
</div>

<div class="grid-dashboard" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap:20px; margin-bottom:20px">
    <div class="stat-card">
        <div class="stat-label">Revenue (Excl. Tax)</div>
        <div class="stat-value" id="stat-total-rev">₹0.00</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Revenue (Incl. Tax)</div>
        <div class="stat-value" id="stat-total-rev-tax">₹0.00</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total Services Done</div>
        <div class="stat-value" id="stat-total-svc">0</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Avg Ticket Value</div>
        <div class="stat-value" id="stat-avg-ticket">₹0.00</div>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Employee</th>
                    <th>Branch</th>
                    <th>Services Done</th>
                    <th>Customers</th>
                    <th>Revenue (Excl. Tax)</th>
                    <th>Tax Collected</th>
                    <th>Revenue (Incl. Tax)</th>
                    <th>Total Discount</th>
                    <th style="color:var(--primary)">Net Contribution</th>
                    <th>Performance</th>
                </tr>
            </thead>
            <tbody id="tbody"></tbody>
        </table>
    </div>
</div>

<script>
let lastReportData = [];

// Consistent colour per branch name (same name always hashes to the same
// colour), so multi-branch staff are visually distinguishable at a glance.
function branchColor(name) {
    let hash = 0;
    for (let i = 0; i < name.length; i++) hash = name.charCodeAt(i) + ((hash << 5) - hash);
    return `hsl(${hash % 360}, 65%, 42%)`;
}

function branchBadges(branches) {
    if (!branches) return '<span style="color:var(--muted); font-size:11px">— none linked —</span>';
    return branches.split(', ').map(b => {
        const c = branchColor(b);
        return `<span style="display:inline-block; padding:2px 8px; margin:1px; border-radius:10px; font-size:10px; font-weight:700; color:#fff; background:${c}">${b}</span>`;
    }).join('');
}

async function load() {
    const from = document.getElementById('from-date').value;
    const to = document.getElementById('to-date').value;
    const empId = document.getElementById('emp-filter').value;
    const d = await apiCall(`/api/reports/employee_performance.php?from=${from}&to=${to}&emp_id=${empId}`);

    if (!d.success) return;
    lastReportData = d.data;

    let totalRev = 0, totalRevTax = 0, totalSvc = 0;

    document.getElementById('tbody').innerHTML = d.data.map(r => {
        const net = parseFloat(r.net_revenue);
        const excl = parseFloat(r.total_revenue);
        const incl = parseFloat(r.total_revenue_with_tax);
        const tax = incl - excl;
        const disc = parseFloat(r.total_discount);

        totalRev += excl;
        totalRevTax += incl;
        totalSvc += parseInt(r.total_services);

        return `
            <tr>
                <td>
                    <div style="display:flex; align-items:center; gap:10px">
                        <div style="width:32px; height:32px; border-radius:50%; background:var(--primary-light); color:var(--primary); display:flex; align-items:center; justify-content:center; font-weight:800; font-size:12px">
                            ${r.EMP_NAME.charAt(0)}
                        </div>
                        <div>
                            <div style="font-weight:700">${r.EMP_NAME}</div>
                            <div style="font-size:10px; color:var(--muted)">${r.DESIGNATION || 'Stylist'}</div>
                        </div>
                    </div>
                </td>
                <td>${branchBadges(r.branches)}</td>
                <td style="font-weight:600">${r.total_services}</td>
                <td>${r.total_customers}</td>
                <td>₹${excl.toFixed(2)}</td>
                <td style="color:var(--muted)">₹${tax.toFixed(2)}</td>
                <td style="font-weight:600">₹${incl.toFixed(2)}</td>
                <td style="color:var(--red)">-₹${disc.toFixed(2)}</td>
                <td style="font-weight:800; color:var(--primary); font-size:15px">₹${net.toFixed(2)}</td>
                <td>
                    <div style="width:100px; height:6px; background:var(--surface2); border-radius:10px; overflow:hidden">
                        <div style="width:${Math.min(100, (net/10000)*100)}%; height:100%; background:var(--primary)"></div>
                    </div>
                </td>
            </tr>
        `;
    }).join('');

    document.getElementById('stat-total-rev').textContent = '₹' + totalRev.toLocaleString('en-IN', {minimumFractionDigits:2});
    document.getElementById('stat-total-rev-tax').textContent = '₹' + totalRevTax.toLocaleString('en-IN', {minimumFractionDigits:2});
    document.getElementById('stat-total-svc').textContent = totalSvc;
    document.getElementById('stat-avg-ticket').textContent = '₹' + (totalSvc ? (totalRev / totalSvc).toFixed(2) : '0.00');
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
    if (!lastReportData.length) return toast('Nothing to export', 'warning');

    const headers = ['Employee', 'Branch', 'Designation', 'Services Done', 'Customers', 'Revenue (Excl. Tax)', 'Tax Collected', 'Revenue (Incl. Tax)', 'Total Discount', 'Net Contribution'];
    const rows = lastReportData.map(r => {
        const excl = parseFloat(r.total_revenue);
        const incl = parseFloat(r.total_revenue_with_tax);
        return [
            r.EMP_NAME, r.branches || '', r.DESIGNATION || '', r.total_services, r.total_customers,
            excl.toFixed(2), (incl - excl).toFixed(2), incl.toFixed(2),
            parseFloat(r.total_discount).toFixed(2), parseFloat(r.net_revenue).toFixed(2)
        ];
    });

    const esc  = s => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    const body = [headers, ...rows].map((row, ri) => {
        const isHeader = ri === 0;
        const tag = isHeader ? 'th' : 'td';
        const style = isHeader
            ? "background:#8b5cf6;color:#ffffff;font-weight:bold;padding:6px 8px;border:1px solid #ffffff;text-align:left"
            : "padding:5px 8px;border:1px solid #dddddd";
        return '<tr>' + row.map(v => `<${tag} style="${style}">${esc(v)}</${tag}>`).join('') + '</tr>';
    }).join('');

    const logo = await fetchLogoDataUri();
    const from = document.getElementById('from-date').value;
    const to = document.getElementById('to-date').value;
    const brand = `<table style="border-collapse:collapse">
        <tr>${logo ? `<td rowspan="4" style="width:90px;border:none;padding:4px 8px"><img src="${logo}" style="max-width:80px;max-height:80px"></td>` : ''}<td style="border:none;padding:4px 8px;font-size:20px;font-weight:bold;color:#8b5cf6">${esc(window.APP_NAME || (document.querySelector('.sb-logo-name')||{}).textContent || '')}</td></tr>
        <tr><td style="border:none;padding:4px 8px;font-size:14px;font-weight:bold;color:#333333">Employee Sales Report</td></tr>
        <tr><td style="border:none;padding:4px 8px;font-size:11px;color:#666666">Period: ${esc(from)} to ${esc(to)}</td></tr>
        <tr><td style="border:none;padding:4px 8px;font-size:11px;color:#666666">Generated: ${esc(new Date().toLocaleString())}</td></tr>
        </table><br>`;

    const html = `<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40"><head><meta charset="UTF-8"></head><body>${brand}<table style="border-collapse:collapse">${body}</table></body></html>`;

    const blob = new Blob(['﻿' + html], { type: 'application/vnd.ms-excel;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.setAttribute('download', `${window.APP_NAME}_Employee_Sales_${new Date().toISOString().split('T')[0]}.xls`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);
}

async function init() {
    const d = await apiCall('/api/employees/index.php?ignore_roster=1');
    if (d.success) {
        const sel = document.getElementById('emp-filter');
        d.employees.forEach(e => {
            sel.innerHTML += `<option value="${e.EMP_ID}">${e.EMP_NAME} (${e.ROLE})</option>`;
        });
    }
    load();
}

init();
</script>

<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
