<?php $pageTitle = 'Suppliers'; include dirname(__DIR__, 2) . '/admin/_header.php'; ?>

<div class="card" style="margin-bottom:20px">
    <div class="card-header">
        <span class="card-title">🚚 Suppliers</span>
        <div style="display:flex; gap:10px">
            <input class="form-control" id="sp-search" placeholder="Search name, phone, or code..." style="width:260px" oninput="spLoad()">
            <button class="btn btn-primary" onclick="spNew()"><i class="fas fa-plus"></i> Add Supplier</button>
        </div>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Supplier</th>
                    <th>Contact</th>
                    <th>GSTIN</th>
                    <th>Purchases</th>
                    <th>Outstanding</th>
                    <th></th>
                </tr>
            </thead>
            <tbody id="sp-tbody"></tbody>
        </table>
    </div>
</div>

<script>
async function spLoad() {
    const q = document.getElementById('sp-search').value;
    const d = await apiCall(`/api/suppliers/index.php?q=${encodeURIComponent(q)}`);
    if (!d.success) return toast(d.error || 'Failed to load suppliers', 'error');

    if (!d.suppliers.length) {
        document.getElementById('sp-tbody').innerHTML = '<tr><td colspan="7" style="text-align:center; padding:30px; color:var(--muted)">No suppliers yet.</td></tr>';
        return;
    }

    document.getElementById('sp-tbody').innerHTML = d.suppliers.map(s => `
        <tr>
            <td style="font-weight:700; color:var(--primary)">${s.SUPPLIER_CODE}</td>
            <td>
                <div style="font-weight:600">${s.SUPPLIER_NAME}</div>
                ${s.CONTACT_PERSON ? `<div style="font-size:11px; color:var(--muted)">${s.CONTACT_PERSON}</div>` : ''}
            </td>
            <td style="font-size:12px">${s.PHONE || '—'}${s.EMAIL ? `<div style="color:var(--muted)">${s.EMAIL}</div>` : ''}</td>
            <td style="font-size:12px; color:var(--muted)">${s.GST_NUMBER || '—'}</td>
            <td style="text-align:center">${s.purchase_count}</td>
            <td style="text-align:right; font-weight:700; color:${parseFloat(s.balance_due) > 0 ? 'var(--red)' : 'var(--muted)'}">₹${parseFloat(s.balance_due).toLocaleString('en-IN', {minimumFractionDigits:2})}</td>
            <td><button class="btn btn-sm btn-icon" style="background:var(--surface2)" onclick='spEdit(${JSON.stringify(s)})'><i class="fas fa-pen"></i></button></td>
        </tr>
    `).join('');
}

function spNew() { spModal(null); }
function spEdit(s) { spModal(s); }

function spModal(s) {
    showModal(`
        <div class="modal-header">
            <h3 class="modal-title">${s ? 'Edit Supplier' : 'Add Supplier'}</h3>
            <button class="modal-close" onclick="closeModal()">✕</button>
        </div>
        <div class="form-grid-2" style="padding:20px">
            <div class="form-group" style="grid-column:span 2"><label class="form-label">Supplier Name *</label><input class="form-control" id="sp-name" value="${s?.SUPPLIER_NAME || ''}"></div>
            <div class="form-group"><label class="form-label">Contact Person</label><input class="form-control" id="sp-contact" value="${s?.CONTACT_PERSON || ''}"></div>
            <div class="form-group"><label class="form-label">Phone</label><input class="form-control" id="sp-phone" value="${s?.PHONE || ''}"></div>
            <div class="form-group"><label class="form-label">Email</label><input class="form-control" id="sp-email" type="email" value="${s?.EMAIL || ''}"></div>
            <div class="form-group"><label class="form-label">GSTIN</label><input class="form-control" id="sp-gst" value="${s?.GST_NUMBER || ''}"></div>
            <div class="form-group" style="grid-column:span 2"><label class="form-label">Address</label><textarea class="form-control" id="sp-address">${s?.ADDRESS || ''}</textarea></div>
            <button class="btn btn-primary" style="grid-column:span 2" onclick="spSave(${s?.SUPPLIER_ID || 0})"><i class="fas fa-save"></i> Save Supplier</button>
        </div>
    `);
}

async function spSave(supplierId) {
    const supplier_name = document.getElementById('sp-name').value.trim();
    if (!supplier_name) return toast('Supplier name is required', 'error');

    const payload = {
        supplier_id: supplierId || undefined,
        supplier_name,
        contact_person: document.getElementById('sp-contact').value.trim(),
        phone: document.getElementById('sp-phone').value.trim(),
        email: document.getElementById('sp-email').value.trim(),
        gst_number: document.getElementById('sp-gst').value.trim(),
        address: document.getElementById('sp-address').value.trim()
    };
    const d = await apiCall('/api/suppliers/index.php', 'POST', payload);
    if (d.success) { toast(d.message, 'success'); closeModal(); spLoad(); }
    else toast(d.error || 'Failed to save supplier', 'error');
}

spLoad();
</script>

<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
