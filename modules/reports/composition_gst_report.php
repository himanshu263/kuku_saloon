<?php $pageTitle = 'Composition GST Report'; include dirname(__DIR__, 2) . '/admin/_header.php'; ?>

<div class="card" style="margin-bottom:20px">
    <div class="card-header">
        <span class="card-title">🧾 Composition GST Report — Bill-wise GST Liability</span>
        <div style="display:flex; gap:10px">
            <input type="date" id="from-date" class="form-control" value="<?= date('Y-m-01') ?>">
            <input type="date" id="to-date" class="form-control" value="<?= date('Y-m-d') ?>">
            <button class="btn btn-primary" onclick="load()"><i class="fas fa-sync"></i> Filter</button>
            <button class="btn btn-outline" onclick="exportReport('composition_gst', document.getElementById('from-date').value, document.getElementById('to-date').value)"><i class="fas fa-file-excel"></i> Export</button>
        </div>
    </div>
</div>

<div class="grid-dashboard" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap:20px; margin-bottom:20px">
    <div class="stat-card">
        <div class="stat-label">Total Sales</div>
        <div class="stat-value" id="stat-sales">₹0.00</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Taxable Value</div>
        <div class="stat-value" id="stat-taxable">₹0.00</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">CGST @ 3%</div>
        <div class="stat-value" id="stat-cgst">₹0.00</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">SGST @ 3%</div>
        <div class="stat-value" id="stat-sgst">₹0.00</div>
    </div>
    <div class="stat-card" style="border-left:4px solid var(--primary)">
        <div class="stat-label">Total GST Liability</div>
        <div class="stat-value" id="stat-liability" style="color:var(--primary)">₹0.00</div>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Bill No.</th>
                    <th>Bill Date</th>
                    <th>Customer Name</th>
                    <th>Taxable Amount</th>
                    <th>CGST @ 3%</th>
                    <th>SGST @ 3%</th>
                    <th>Total GST (6%)</th>
                    <th>Total Bill Amount</th>
                </tr>
            </thead>
            <tbody id="tbody"></tbody>
        </table>
    </div>
</div>

<script>
async function load() {
    const from = document.getElementById('from-date').value;
    const to   = document.getElementById('to-date').value;
    const d = await apiCall(`/api/reports/index.php?type=composition_gst&from=${from}&to=${to}`);
    if (!d.success) return toast(d.error || 'Failed to load report', 'error');

    document.getElementById('stat-sales').textContent    = '₹' + d.totals.sales.toLocaleString('en-IN', {minimumFractionDigits: 2});
    document.getElementById('stat-taxable').textContent  = '₹' + d.totals.taxable.toLocaleString('en-IN', {minimumFractionDigits: 2});
    document.getElementById('stat-cgst').textContent     = '₹' + d.totals.cgst.toLocaleString('en-IN', {minimumFractionDigits: 2});
    document.getElementById('stat-sgst').textContent     = '₹' + d.totals.sgst.toLocaleString('en-IN', {minimumFractionDigits: 2});
    document.getElementById('stat-liability').textContent = '₹' + d.totals.gst_liability.toLocaleString('en-IN', {minimumFractionDigits: 2});

    if (!d.rows.length) {
        document.getElementById('tbody').innerHTML = '<tr><td colspan="8" style="text-align:center; padding:30px; color:var(--muted)">No Composition Scheme bills in this period.</td></tr>';
        return;
    }

    document.getElementById('tbody').innerHTML = d.rows.map(r => `
        <tr>
            <td style="font-weight:700; color:var(--primary)">${r.INVOICE_NUMBER}</td>
            <td>${new Date(r.bill_date).toLocaleDateString('en-IN', {day:'2-digit', month:'short', year:'numeric'})}</td>
            <td>${r.customer_name}</td>
            <td>₹${parseFloat(r.taxable).toFixed(2)}</td>
            <td>₹${parseFloat(r.cgst).toFixed(2)}</td>
            <td>₹${parseFloat(r.sgst).toFixed(2)}</td>
            <td style="font-weight:600">₹${parseFloat(r.total_gst).toFixed(2)}</td>
            <td style="font-weight:700">₹${parseFloat(r.bill_total).toFixed(2)}</td>
        </tr>
    `).join('');
}

load();
</script>

<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
