<?php
$pageTitle = 'HSN-wise Summary Report';
include dirname(__DIR__, 2) . '/admin/_header.php';
$showOutletPicker = (isAdminOrAbove($role) && $outletCount > 1);
$hsnOutlets = $showOutletPicker ? $pdo->query("SELECT OUTLET_ID, OUTLET_NAME FROM outlets WHERE IS_ACTIVE=1 ORDER BY OUTLET_NAME")->fetchAll() : [];
?>

<div class="card" style="margin-bottom:20px">
    <div class="card-header">
        <span class="card-title">🏷️ HSN-wise Summary — GSTR-1 Table 12 (B2C Sales)</span>
        <div style="display:flex; gap:10px; flex-wrap:wrap">
            <?php if ($showOutletPicker): ?>
            <select class="form-control" id="outlet-filter" onchange="load()">
                <option value="">All Outlets</option>
                <?php foreach ($hsnOutlets as $o): ?>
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

<div class="grid-dashboard">
    <div class="stat-card">
        <div class="stat-label">No. of HSN</div>
        <div class="stat-value" id="stat-count">0</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total Value</div>
        <div class="stat-value" id="stat-value">₹0.00</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total Taxable Value</div>
        <div class="stat-value" id="stat-taxable">₹0.00</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total Integrated Tax</div>
        <div class="stat-value" id="stat-igst">₹0.00</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total Central Tax</div>
        <div class="stat-value" id="stat-cgst">₹0.00</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total State/UT Tax</div>
        <div class="stat-value" id="stat-sgst">₹0.00</div>
    </div>
    <div class="stat-card" style="border-left:4px solid var(--primary)">
        <div class="stat-label">Total Cess</div>
        <div class="stat-value" id="stat-cess" style="color:var(--primary)">₹0.00</div>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table id="report-table" class="table-hairline">
            <thead>
                <tr>
                    <th>HSN</th>
                    <th style="min-width:200px">Description</th>
                    <th>UQC</th>
                    <th style="text-align:right">Qty</th>
                    <th style="text-align:right">Total Value</th>
                    <th style="text-align:right">Rate</th>
                    <th style="text-align:right">Taxable</th>
                    <th style="text-align:right">IGST</th>
                    <th style="text-align:right">CGST</th>
                    <th style="text-align:right">SGST</th>
                    <th style="text-align:right">Cess</th>
                </tr>
            </thead>
            <tbody id="tbody">
                <tr><td colspan="11" style="text-align:center; padding:30px; color:var(--muted)">Loading…</td></tr>
            </tbody>
        </table>
    </div>
    <div style="padding:14px 20px; font-size:12px; color:var(--muted); border-top:1px solid var(--grid-line)">
        Description lists the service names billed under that HSN code (no official HSN/SAC description table exists in this system) — if one HSN code covers many different services, this can be a long comma-separated list, truncated at 60 characters.
        UQC defaults to OTH-OTHERS since per-item units aren't tracked for services in this system. Cess is always ₹0.00 — not tracked, and not applicable to salon/spa services.
        Composition-scheme outlets are excluded (they file CMP-08/GSTR-4, not GSTR-1). This app has no B2B/GSTIN capture on customers, so every sale is reported as B2C.
    </div>
</div>

<script>
let lastData = null;

async function load() {
    const from = document.getElementById('from-date').value;
    const to   = document.getElementById('to-date').value;
    const outletSel = document.getElementById('outlet-filter');
    const oid  = outletSel ? outletSel.value : (window.USER.outlet_id || '');
    const tbody = document.getElementById('tbody');
    tbody.innerHTML = '<tr><td colspan="11" style="text-align:center; padding:30px; color:var(--muted)">Loading…</td></tr>';

    const d = await apiCall(`/api/reports/hsn_summary.php?from=${from}&to=${to}&outlet_id=${oid}`);
    if (!d.success) { tbody.innerHTML = `<tr><td colspan="11" style="text-align:center; padding:30px; color:var(--red)">${d.error || 'Failed to load report'}</td></tr>`; return; }

    lastData = d;
    renderStats(d.totals);
    renderTable(d.rows);
}

function renderStats(t) {
    document.getElementById('stat-count').textContent   = t.hsn_count;
    document.getElementById('stat-value').textContent   = money(t.total_value);
    document.getElementById('stat-taxable').textContent = money(t.taxable_value);
    document.getElementById('stat-igst').textContent    = money(t.igst);
    document.getElementById('stat-cgst').textContent    = money(t.cgst);
    document.getElementById('stat-sgst').textContent    = money(t.sgst);
    document.getElementById('stat-cess').textContent    = money(t.cess);
}

function renderTable(rows) {
    const tbody = document.getElementById('tbody');
    if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="11" style="text-align:center; padding:30px; color:var(--muted)">No regular-scheme sales in this period.</td></tr>';
        return;
    }
    tbody.innerHTML = rows.map(r => `
        <tr>
            <td><code style="background:var(--surface2); padding:2px 6px; border-radius:4px">${r.hsn}</code></td>
            <td>${r.description || '—'}</td>
            <td>${r.uqc}</td>
            <td style="text-align:right">${r.total_qty}</td>
            <td style="text-align:right">${money(r.total_value)}</td>
            <td style="text-align:right">${r.rate.toFixed(2)}%</td>
            <td style="text-align:right">${money(r.taxable_value)}</td>
            <td style="text-align:right">${money(r.igst)}</td>
            <td style="text-align:right">${money(r.cgst)}</td>
            <td style="text-align:right">${money(r.sgst)}</td>
            <td style="text-align:right">${money(r.cess)}</td>
        </tr>
    `).join('');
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
        <tr><td style="border:none;padding:4px 8px;font-size:14px;font-weight:bold;color:#333333">HSN-wise Summary — GSTR-1 Table 12 (B2C Sales)</td></tr>
        <tr><td style="border:none;padding:4px 8px;font-size:11px;color:#666666">${branchLabel ? `Branch: ${esc(branchLabel)} &nbsp;|&nbsp; ` : ''}Period: ${esc(from)} to ${esc(to)}</td></tr>
        <tr><td style="border:none;padding:4px 8px;font-size:11px;color:#666666">Generated: ${esc(new Date().toLocaleString())}</td></tr>
        </table><br>`;

    let html = `<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40"><head><meta charset="UTF-8"></head><body>${brand}<table style="border-collapse:collapse">${body}</table></body></html>`;
    let blob = new Blob(['﻿' + html], { type: 'application/vnd.ms-excel;charset=utf-8;' });
    let link = document.createElement("a");
    link.href = URL.createObjectURL(blob);
    link.setAttribute("download", `${window.APP_NAME}_HSN_Summary_${new Date().toISOString().split('T')[0]}.xls`);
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
    .sidebar, .topbar, .card-header, .btn { display: none !important; }
    .main-wrap { margin: 0 !important; padding: 0 !important; }
    .page-content { padding: 0 !important; }
    .card { border: none !important; box-shadow: none !important; }
    body { background: #fff !important; }
}
</style>

<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
