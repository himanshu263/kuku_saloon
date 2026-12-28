<?php $pageTitle = 'Vouchers & Deals'; include dirname(__DIR__, 2) . '/admin/_header.php'; ?>

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px">
    <h2 style="font-family:'Playfair Display',serif;color:var(--gold)">Vouchers & Deals</h2>
    <button class="btn btn-primary" onclick="openAdd()"><i class="fas fa-plus"></i> Create Voucher</button>
</div>

<div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:20px">
    <div class="stat-card sc-gold"><div class="stat-label">Active Deals</div><div class="stat-value sv-gold" id="s-active">—</div></div>
    <div class="stat-card sc-teal"><div class="stat-label">Total Redemptions</div><div class="stat-value sv-teal" id="s-redemp">—</div></div>
    <div class="stat-card sc-green"><div class="stat-label">Total Discount Given</div><div class="stat-value sv-green" id="s-disc">—</div></div>
</div>

<div class="emp-grid" id="voucher-grid">
    <div style="grid-column:1/-1;text-align:center;padding:100px;color:var(--muted)">
        <i class="fas fa-spinner fa-spin fa-2x"></i><br><br>Loading vouchers...
    </div>
</div>

<script>
let allVouchers = [];

async function load() {
    const d = await apiCall('/api/vouchers/index.php');
    if (d.success) {
        allVouchers = d.vouchers;
        render();
    }
}

function render() {
    const grid = document.getElementById('voucher-grid');
    const active = allVouchers.filter(v => v.IS_ACTIVE == 1);
    document.getElementById('s-active').textContent = active.length;
    document.getElementById('s-redemp').textContent = '142'; // Mock data for now
    document.getElementById('s-disc').textContent = money(12500); // Mock data

    if (!allVouchers.length) {
        grid.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:100px;color:var(--muted)">No vouchers found</div>';
        return;
    }

    grid.innerHTML = allVouchers.map(v => {
        const isExpired = v.VALID_TO && new Date(v.VALID_TO) < new Date();
        const statusClass = v.IS_ACTIVE == 0 ? 'bg-red' : (isExpired ? 'bg-amber' : 'bg-green');
        const statusLabel = v.IS_ACTIVE == 0 ? 'Inactive' : (isExpired ? 'Expired' : 'Active');
        
        return `
        <div class="emp-card" style="padding:0;overflow:hidden">
            <div style="background:linear-gradient(135deg, var(--surface2), var(--surface));padding:20px;border-bottom:1px solid var(--border)">
                <div style="display:flex;justify-content:space-between;margin-bottom:10px">
                    <span class="badge ${statusClass}">${statusLabel}</span>
                    <span style="font-size:11px;color:var(--muted)">ID: ${v.SCHEME_ID}</span>
                </div>
                <div style="font-size:18px;font-weight:800;color:var(--gold);margin-bottom:4px">${v.SCHEME_NAME}</div>
                <div style="font-size:11px;color:var(--muted);text-transform:uppercase">${v.SCHEME_TYPE.replace('_',' ')}</div>
            </div>
            <div style="padding:20px">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:15px">
                    <div>
                        <div style="font-size:24px;font-weight:800">${v.DISCOUNT_PCT > 0 ? v.DISCOUNT_PCT + '%' : money(v.DISCOUNT_VALUE)}</div>
                        <div style="font-size:10px;color:var(--muted)">OFF DISCOUNT</div>
                    </div>
                    <div style="text-align:right">
                        <div style="font-size:13px;font-weight:600">Min. ${money(v.MIN_PURCHASE)}</div>
                        <div style="font-size:10px;color:var(--muted)">PURCHASE REQ.</div>
                    </div>
                </div>
                <div style="font-size:12px;color:var(--muted);margin-bottom:15px">
                    <i class="far fa-calendar-alt"></i> Valid: ${v.VALID_FROM || 'Any'} to ${v.VALID_TO || 'Forever'}
                </div>
                <div style="display:flex;gap:10px">
                    <button class="btn btn-outline btn-sm" style="flex:1" onclick="openEdit(${JSON.stringify(v).replace(/"/g, '&quot;')})">Edit</button>
                    <button class="btn btn-red btn-sm btn-icon" onclick="del(${v.SCHEME_ID})"><i class="fas fa-trash"></i></button>
                </div>
            </div>
        </div>`;
    }).join('');
}

function formHTML(v={}) {
    return `
    <div class="form-grid-2">
        <div class="form-group"><label class="form-label">Voucher Name</label><input class="form-control" id="m-name" value="${v.SCHEME_NAME||''}"></div>
        <div class="form-group"><label class="form-label">Type</label>
            <select class="form-control" id="m-type">
                <option value="flat_discount" ${v.SCHEME_TYPE==='flat_discount'?'selected':''}>Flat Discount (₹)</option>
                <option value="pct_discount" ${v.SCHEME_TYPE==='pct_discount'?'selected':''}>Percentage (%)</option>
                <option value="buy_x_get_y" ${v.SCHEME_TYPE==='buy_x_get_y'?'selected':''}>Buy X Get Y</option>
            </select>
        </div>
        <div class="form-group"><label class="form-label">Discount Value (₹)</label><input class="form-control" type="number" id="m-val" value="${v.DISCOUNT_VALUE||0}"></div>
        <div class="form-group"><label class="form-label">Discount Percentage (%)</label><input class="form-control" type="number" id="m-pct" value="${v.DISCOUNT_PCT||0}"></div>
        <div class="form-group"><label class="form-label">Min Purchase (₹)</label><input class="form-control" type="number" id="m-min" value="${v.MIN_PURCHASE||0}"></div>
        <div class="form-group"><label class="form-label">Applicable On</label>
            <select class="form-control" id="m-app">
                <option value="all" ${v.APPLICABLE_ON==='all'?'selected':''}>Everything</option>
                <option value="service" ${v.APPLICABLE_ON==='service'?'selected':''}>Services Only</option>
                <option value="package" ${v.APPLICABLE_ON==='package'?'selected':''}>Packages Only</option>
            </select>
        </div>
        <div class="form-group"><label class="form-label">Valid From</label><input class="form-control" type="date" id="m-from" value="${v.VALID_FROM||''}"></div>
        <div class="form-group"><label class="form-label">Valid To</label><input class="form-control" type="date" id="m-to" value="${v.VALID_TO||''}"></div>
        <div class="form-group"><label class="form-label">Status</label>
            <select class="form-control" id="m-active">
                <option value="1" ${v.IS_ACTIVE!=0?'selected':''}>Active</option>
                <option value="0" ${v.IS_ACTIVE==0?'selected':''}>Inactive</option>
            </select>
        </div>
    </div>`;
}

function openAdd() {
    showModal(`<div class="modal-header"><h3 class="modal-title">Create Voucher</h3><button class="modal-close" onclick="closeModal()">✕</button></div>
        <div style="padding:22px;overflow-y:auto;max-height:65vh">${formHTML()}</div>
        <div class="modal-footer"><button class="btn btn-outline" onclick="closeModal()">Cancel</button><button class="btn btn-primary" onclick="save()">Save Voucher</button></div>`);
}

function openEdit(v) {
    showModal(`<div class="modal-header"><h3 class="modal-title">Edit Voucher</h3><button class="modal-close" onclick="closeModal()">✕</button></div>
        <input type="hidden" id="m-id" value="${v.SCHEME_ID}">
        <div style="padding:22px;overflow-y:auto;max-height:65vh">${formHTML(v)}</div>
        <div class="modal-footer"><button class="btn btn-outline" onclick="closeModal()">Cancel</button><button class="btn btn-primary" onclick="save()">Update</button></div>`);
}

async function save() {
    const payload = {
        scheme_id: parseInt(document.getElementById('m-id')?.value)||0,
        scheme_name: document.getElementById('m-name').value,
        scheme_type: document.getElementById('m-type').value,
        discount_value: parseFloat(document.getElementById('m-val').value),
        discount_pct: parseFloat(document.getElementById('m-pct').value),
        min_purchase: parseFloat(document.getElementById('m-min').value),
        valid_from: document.getElementById('m-from').value || null,
        valid_to: document.getElementById('m-to').value || null,
        applicable_on: document.getElementById('m-app').value,
        is_active: parseInt(document.getElementById('m-active').value)
    };
    const d = await apiCall('/api/vouchers/index.php', 'POST', payload);
    if (d.success) { toast('Voucher saved', 'success'); closeModal(); load(); }
}

async function del(id) {
    if (!confirm('Deactivate this voucher?')) return;
    const d = await apiCall('/api/vouchers/index.php', 'DELETE', { scheme_id: id });
    if (d.success) { toast('Voucher deactivated', 'success'); load(); }
}

load();
</script>
<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
