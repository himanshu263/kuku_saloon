<?php $pageTitle = 'Package Usage Report'; include dirname(__DIR__, 2) . '/admin/_header.php'; ?>

<div class="card" style="margin-bottom:20px">
    <div class="card-header">
        <span class="card-title">📖 Package Redemption History</span>
        <div style="display:flex; gap:10px">
            <input type="date" id="from-date" class="form-control" value="<?= date('Y-m-01') ?>">
            <input type="date" id="to-date" class="form-control" value="<?= date('Y-m-d') ?>">
            <button class="btn btn-primary" onclick="load()"><i class="fas fa-sync"></i> Filter</button>
        </div>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Customer</th>
                    <th>Package Name</th>
                    <th>Bill #</th>
                    <th>Package Value</th>
                    <th>Amount Used</th>
                    <th>Remaining Bal</th>
                </tr>
            </thead>
            <tbody id="tbody">
                <tr><td colspan="6" style="text-align:center; padding:50px; color:var(--muted)">No redemption records found. If you just did a bill, please check if the payment was set to "Package".</td></tr>
            </tbody>
        </table>
    </div>
</div>

<script>
async function load() {
    const from = document.getElementById('from-date').value;
    const to = document.getElementById('to-date').value;
    const d = await apiCall(`/api/reports/package_usage.php?from=${from}&to=${to}`);
    
    if (!d.success) return toast(d.error || 'Failed to load report', 'error');

    if (d.data.length === 0) {
        document.getElementById('tbody').innerHTML = '<tr><td colspan="6" style="text-align:center; padding:50px; color:var(--muted)">No redemption records found for this period</td></tr>';
        return;
    }

    document.getElementById('tbody').innerHTML = d.data.map(r => `
        <tr onclick="viewBill(${r.bill_id})" style="cursor:pointer" title="Click to view bill details">
            <td>${new Date(r.created_at).toLocaleDateString()}</td>
            <td>
                <div style="font-weight:700">${r.FULL_NAME}</div>
                <div style="font-size:11px; color:var(--muted)">${r.MOBILE}</div>
            </td>
            <td><span class="badge bg-blue">${r.PACKAGE_NAME}</span></td>
            <td><strong>${r.INVOICE_NUMBER}</strong></td>
            <td style="font-weight:600">₹${parseFloat(r.ORIGINAL_AMOUNT).toFixed(2)}</td>
            <td style="color:var(--red); font-weight:700">-₹${parseFloat(r.used_amount).toFixed(2)}</td>
            <td style="font-weight:700">₹${parseFloat(r.remaining_balance).toFixed(2)}</td>
        </tr>
    `).join('');
}

async function viewBill(id) {
    if (!id) return;
    const d = await apiCall(`/api/billing/index.php?invoice_id=${id}`);
    if (!d.success) return;

    const i = d.invoice;
    showModal(`
        <div class="modal-header">
            <h3 class="modal-title">Bill Detail: ${i.INVOICE_NUMBER}</h3>
            <button class="modal-close" onclick="closeModal()">✕</button>
        </div>
        <div style="padding:20px; max-height:80vh; overflow-y:auto">
            <div style="display:flex; justify-content:space-between; margin-bottom:20px; border-bottom:1px solid var(--border); padding-bottom:10px">
                <div>
                    <div style="font-size:12px; color:var(--muted)">Customer</div>
                    <div style="font-weight:700">${i.customer_name}</div>
                    <div style="font-size:11px">${i.MOBILE}</div>
                </div>
                <div style="text-align:right">
                    <div style="font-size:12px; color:var(--muted)">Date & Time</div>
                    <div style="font-weight:700">${new Date(i.CREATED_AT).toLocaleString()}</div>
                </div>
            </div>
            
            <table class="table-sm">
                <thead>
                    <tr>
                        <th>Service/Product</th>
                        <th>Staff</th>
                        <th style="text-align:right">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    ${i.items.map(it => `
                        <tr>
                            <td>${it.SERVICE_NAME} x ${it.QTY}</td>
                            <td><small>${it.staff_names || '—'}</small></td>
                            <td style="text-align:right">₹${parseFloat(it.TOTAL_AMT).toFixed(2)}</td>
                        </tr>
                    `).join('')}
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2" style="text-align:right; font-weight:700">Grand Total</td>
                        <td style="text-align:right; font-weight:800; color:var(--primary)">₹${parseFloat(i.GRAND_TOTAL).toFixed(2)}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    `);
}

load();
</script>

<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
