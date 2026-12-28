<?php
$pageTitle = 'Tax Breakup Report';
include dirname(__DIR__, 2) . '/admin/_header.php';
$showOutletPicker = (isAdminOrAbove($role) && $outletCount > 1);
$taxBreakupOutlets = $showOutletPicker ? $pdo->query("SELECT OUTLET_ID, OUTLET_NAME FROM outlets WHERE IS_ACTIVE=1 ORDER BY OUTLET_NAME")->fetchAll() : [];
?>

<div class="card" style="margin-bottom:20px">
    <div class="card-header">
        <span class="card-title">🧮 Tax Breakup Report — GST Slab-wise, Date-wise</span>
        <div style="display:flex; gap:10px; flex-wrap:wrap">
            <?php if ($showOutletPicker): ?>
            <select class="form-control" id="outlet-filter" onchange="load()">
                <option value="">All Outlets</option>
                <?php foreach ($taxBreakupOutlets as $o): ?>
                <option value="<?= $o['OUTLET_ID'] ?>"><?= htmlspecialchars($o['OUTLET_NAME']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php endif; ?>
            <input type="date" id="from-date" class="form-control" value="<?= date('Y-m-01') ?>">
            <input type="date" id="to-date" class="form-control" value="<?= date('Y-m-d') ?>">
            <button class="btn btn-primary" onclick="load()"><i class="fas fa-sync"></i> Filter</button>
            <button class="btn btn-outline" onclick="exportExcel()"><i class="fas fa-file-excel"></i> Excel</button>
            <button class="btn btn-outline" onclick="exportPDF()"><i class="fas fa-file-pdf"></i> PDF</button>
        </div>
    </div>
</div>

<div id="other-rate-banner" style="display:none; margin-bottom:16px; padding:12px 16px; border-radius:10px; background:#fffbeb; border:1px solid #fde68a; color:#92400e; font-size:13px"></div>

<div class="card">
    <div class="table-wrap">
        <table id="report-table" class="table-hairline">
            <thead>
                <tr>
                    <th>Date</th>
                    <th style="text-align:right">Total Sales</th>
                    <th style="text-align:right">GST 0%</th>
                    <th style="text-align:right">Taxable 5%</th>
                    <th style="text-align:right">Tax Amount 5%</th>
                    <th style="text-align:right">Taxable 18%</th>
                    <th style="text-align:right">Tax Amount 18%</th>
                    <th style="text-align:right">Taxable 40%</th>
                    <th style="text-align:right">Tax Amount 40%</th>
                    <th style="text-align:right">Basic Cost</th>
                </tr>
            </thead>
            <tbody id="tbody">
                <tr><td colspan="10" style="text-align:center; padding:30px; color:var(--muted)">Loading…</td></tr>
            </tbody>
        </table>
    </div>
    <div style="padding:14px 20px; font-size:12px; color:var(--muted); border-top:1px solid var(--grid-line)">
        Basic Cost = GST 0% + Taxable 5% + Taxable 18% + Taxable 40% (total taxable value before tax, for the day).
        Cancelled/refunded bills are excluded entirely — they never counted as revenue on any date.
    </div>
</div>

<script>
let lastData = null;

function fmtDate(dt) {
    return new Date(dt + 'T00:00:00').toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });
}

async function load() {
    const from = document.getElementById('from-date').value;
    const to   = document.getElementById('to-date').value;
    const outletSel = document.getElementById('outlet-filter');
    const oid  = outletSel ? outletSel.value : (window.USER.outlet_id || '');
    const tbody = document.getElementById('tbody');
    tbody.innerHTML = '<tr><td colspan="10" style="text-align:center; padding:30px; color:var(--muted)">Loading…</td></tr>';

    const d = await apiCall(`/api/reports/tax_breakup.php?from=${from}&to=${to}&outlet_id=${oid}`);
    if (!d.success) { tbody.innerHTML = `<tr><td colspan="10" style="text-align:center; padding:30px; color:var(--red)">${d.error || 'Failed to load report'}</td></tr>`; return; }

    lastData = d;
    renderBanner(d.other_rates);
    renderTable(d.rows, d.totals);
}

function renderBanner(otherRates) {
    const banner = document.getElementById('other-rate-banner');
    if (!otherRates || !otherRates.rates.length) { banner.style.display = 'none'; return; }
    const ratesLabel = otherRates.rates.map(r => r + '%').join(', ');
    banner.style.display = 'block';
    banner.innerHTML = `<i class="fas fa-triangle-exclamation" style="margin-right:8px"></i>`
        + `${money(otherRates.taxable)} taxable value (${money(otherRates.tax)} tax) at GST rate(s) ${ratesLabel} is included in `
        + `<b>Total Sales</b> and <b>Basic Cost</b> above, but isn't broken into its own column since it falls outside the 0/5/18/40% slabs.`;
}

function rowHtml(r, isTotal) {
    const style = isTotal ? ' style="font-weight:800; background:var(--surface2); border-top:2px solid var(--primary)"' : '';
    const dateCell = isTotal ? 'TOTAL' : fmtDate(r.date);
    return `<tr${style}>
        <td>${dateCell}</td>
        <td style="text-align:right; font-weight:700; color:var(--primary)">${money(r.total_sales)}</td>
        <td style="text-align:right">${money(r.gst_0)}</td>
        <td style="text-align:right">${money(r.taxable_5)}</td>
        <td style="text-align:right">${money(r.tax_5)}</td>
        <td style="text-align:right">${money(r.taxable_18)}</td>
        <td style="text-align:right">${money(r.tax_18)}</td>
        <td style="text-align:right">${money(r.taxable_40)}</td>
        <td style="text-align:right">${money(r.tax_40)}</td>
        <td style="text-align:right; font-weight:700">${money(r.basic_cost)}</td>
    </tr>`;
}

function renderTable(rows, totals) {
    const tbody = document.getElementById('tbody');
    if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="10" style="text-align:center; padding:30px; color:var(--muted)">No sales in this period.</td></tr>';
        return;
    }
    tbody.innerHTML = rows.map(r => rowHtml(r, false)).join('') + rowHtml({ ...totals, date: 'TOTAL' }, true);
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
    if (!lastData || !lastData.rows.length) return toast('Nothing to export', 'warning');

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
    const from = document.getElementById('from-date').value;
    const to = document.getElementById('to-date').value;
    const outletSel = document.getElementById('outlet-filter');
    const branchLabel = outletSel ? (outletSel.value ? outletSel.options[outletSel.selectedIndex].textContent : 'All Outlets') : '';
    const brand = `<table style="border-collapse:collapse">
        <tr>${logo ? `<td rowspan="4" style="width:90px;border:none;padding:4px 8px"><img src="${logo}" style="max-width:80px;max-height:80px"></td>` : ''}<td style="border:none;padding:4px 8px;font-size:20px;font-weight:bold;color:#8b5cf6">${esc(window.APP_NAME || (document.querySelector('.sb-logo-name')||{}).textContent || '')}</td></tr>
        <tr><td style="border:none;padding:4px 8px;font-size:14px;font-weight:bold;color:#333333">Tax Breakup Report</td></tr>
        <tr><td style="border:none;padding:4px 8px;font-size:11px;color:#666666">${branchLabel ? `Branch: ${esc(branchLabel)} &nbsp;|&nbsp; ` : ''}Period: ${esc(from)} to ${esc(to)}</td></tr>
        <tr><td style="border:none;padding:4px 8px;font-size:11px;color:#666666">Generated: ${esc(new Date().toLocaleString())}</td></tr>
        </table><br>`;

    let html = `<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40"><head><meta charset="UTF-8"></head><body>${brand}<table style="border-collapse:collapse">${body}</table></body></html>`;
    let blob = new Blob(['﻿' + html], { type: 'application/vnd.ms-excel;charset=utf-8;' });
    let link = document.createElement("a");
    link.href = URL.createObjectURL(blob);
    link.setAttribute("download", `${window.APP_NAME}_Tax_Breakup_${new Date().toISOString().split('T')[0]}.xls`);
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
.table-hairline th, .table-hairline td { border: 1px solid var(--grid-line); }
.table-hairline th { border-color: var(--grid-line-header); }

@media print {
    .sidebar, .topbar, .card-header, .btn, #other-rate-banner { display: none !important; }
    .main-wrap { margin: 0 !important; padding: 0 !important; }
    .page-content { padding: 0 !important; }
    .card { border: none !important; box-shadow: none !important; }
    body { background: #fff !important; }
}
</style>

<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
