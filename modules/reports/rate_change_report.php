<?php $pageTitle = 'Rate Change Report'; include dirname(__DIR__, 2) . '/admin/_header.php'; ?>

<div class="card" style="margin-bottom:20px">
    <div class="card-header">
        <span class="card-title">💲 Rate Change Report — Overridden Prices at Checkout</span>
        <div style="display:flex; gap:10px">
            <input type="date" id="from-date" class="form-control" value="<?= date('Y-m-01') ?>">
            <input type="date" id="to-date" class="form-control" value="<?= date('Y-m-d') ?>">
            <button class="btn btn-primary" onclick="load()"><i class="fas fa-sync"></i> Filter</button>
            <button class="btn btn-outline" onclick="exportCsv()"><i class="fas fa-file-excel"></i> Export</button>
        </div>
    </div>
</div>

<div class="grid-dashboard" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:20px; margin-bottom:20px">
    <div class="stat-card">
        <div class="stat-label">Items with a Rate Change</div>
        <div class="stat-value" id="stat-count">0</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Net Revenue Impact</div>
        <div class="stat-value" id="stat-impact">₹0.00</div>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Invoice #</th>
                    <th>Date</th>
                    <th>Branch</th>
                    <th>Customer</th>
                    <th>Service</th>
                    <th>Qty</th>
                    <th>Original Rate</th>
                    <th>Billed Rate</th>
                    <th>Difference</th>
                    <th>Billed By</th>
                </tr>
            </thead>
            <tbody id="tbody"></tbody>
        </table>
    </div>
</div>

<script>
let lastReportData = [];

async function load() {
    const from = document.getElementById('from-date').value;
    const to = document.getElementById('to-date').value;
    const d = await apiCall(`/api/reports/rate_changes.php?from=${from}&to=${to}`);
    if (!d.success) return toast(d.error || 'Failed to load report', 'error');

    lastReportData = d.data;
    document.getElementById('stat-count').textContent = d.data.length;
    document.getElementById('stat-impact').textContent = '₹' + d.total_impact.toLocaleString('en-IN', {minimumFractionDigits: 2});
    document.getElementById('stat-impact').style.color = d.total_impact < 0 ? 'var(--red)' : (d.total_impact > 0 ? 'var(--green,#16a34a)' : '');

    if (!d.data.length) {
        document.getElementById('tbody').innerHTML = '<tr><td colspan="10" style="text-align:center; padding:30px; color:var(--muted)">No rate overrides in this period.</td></tr>';
        return;
    }

    document.getElementById('tbody').innerHTML = d.data.map(r => {
        const diff = parseFloat(r.rate_diff);
        const diffColor = diff > 0 ? 'var(--red)' : (diff < 0 ? 'var(--green,#16a34a)' : 'var(--muted)');
        const cancelled = Number(r.IS_CANCELLED) === 1;
        return `
            <tr style="${cancelled ? 'opacity:0.5' : ''}">
                <td style="font-weight:700; color:var(--primary)">${r.INVOICE_NUMBER}${cancelled ? ' <span class="badge bg-red" style="font-size:9px">CANCELLED</span>' : ''}</td>
                <td>${new Date(r.CREATED_AT).toLocaleDateString('en-IN', {day:'2-digit', month:'short', year:'numeric'})}</td>
                <td>${r.OUTLET_NAME}</td>
                <td>${r.customer_name}</td>
                <td>${r.SERVICE_NAME}</td>
                <td>${r.QTY}</td>
                <td>₹${parseFloat(r.ORIGINAL_RATE).toFixed(2)}</td>
                <td style="font-weight:700">₹${parseFloat(r.UNIT_PRICE).toFixed(2)}</td>
                <td style="font-weight:700; color:${diffColor}">${diff > 0 ? '-' : '+'}₹${Math.abs(diff).toFixed(2)}</td>
                <td>${r.billed_by || '—'}</td>
            </tr>
        `;
    }).join('');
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

async function exportCsv() {
    if (!lastReportData.length) return toast('Nothing to export', 'warning');

    const headers = ['Invoice #', 'Date', 'Branch', 'Customer', 'Service', 'Qty', 'Original Rate', 'Billed Rate', 'Difference', 'Total Impact', 'Billed By', 'Cancelled'];
    const rows = lastReportData.map(r => [
        r.INVOICE_NUMBER, r.CREATED_AT, r.OUTLET_NAME, r.customer_name, r.SERVICE_NAME, r.QTY,
        parseFloat(r.ORIGINAL_RATE).toFixed(2), parseFloat(r.UNIT_PRICE).toFixed(2),
        parseFloat(r.rate_diff).toFixed(2), parseFloat(r.total_impact).toFixed(2),
        r.billed_by || '', Number(r.IS_CANCELLED) === 1 ? 'Yes' : 'No'
    ]);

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
        <tr><td style="border:none;padding:4px 8px;font-size:14px;font-weight:bold;color:#333333">Rate Change Report</td></tr>
        <tr><td style="border:none;padding:4px 8px;font-size:11px;color:#666666">Period: ${esc(from)} to ${esc(to)}</td></tr>
        <tr><td style="border:none;padding:4px 8px;font-size:11px;color:#666666">Generated: ${esc(new Date().toLocaleString())}</td></tr>
        </table><br>`;

    const html = `<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40"><head><meta charset="UTF-8"></head><body>${brand}<table style="border-collapse:collapse">${body}</table></body></html>`;

    const blob = new Blob(['﻿' + html], { type: 'application/vnd.ms-excel;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.setAttribute('download', `${window.APP_NAME}_Rate_Changes_${new Date().toISOString().split('T')[0]}.xls`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);
}

load();
</script>

<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
