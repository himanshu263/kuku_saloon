<?php $pageTitle = 'Package Management'; include dirname(__DIR__, 2) . '/admin/_header.php'; ?>

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:30px">
    <div>
        <h2 style="font-family:'Playfair Display',serif;color:#6f42c1;margin:0;font-size:32px">Premium Packages</h2>
        <p style="color:var(--muted);margin:0">Create and manage your exclusive salon bundles & memberships</p>
    </div>
    <div style="display:flex;gap:10px">
        <a href="packages_sale.php" class="btn" style="background:#0d9488;color:#fff;padding:12px 24px;border-radius:12px;font-weight:600;text-decoration:none">
            <i class="fas fa-shopping-cart"></i> Sell Package
        </a>
        <button class="btn" style="background:#6f42c1;color:#fff;padding:12px 24px;border-radius:12px;font-weight:600" onclick="openAdd()">
            <i class="fas fa-plus-circle"></i> Create New Package
        </button>
    </div>
</div>

<div class="filter-bar" style="background:var(--surface);padding:15px;border-radius:15px;margin-bottom:30px;display:flex;gap:15px;border:1px solid var(--border)">
    <select class="form-control" id="type-filter" style="width:220px;border-radius:10px" onchange="load()">
      <option value="">All Packages</option>
      <option value="service">Service Bundles</option>
      <option value="membership">Memberships</option>
      <option value="wallet">Wallet Recharges</option>
      <option value="session">Session Packs</option>
      <option value="combo">Combo Offers</option>
    </select>
    <div style="margin-left:auto;display:flex;align-items:center;gap:10px">
        <span style="font-size:12px;color:var(--muted)">Total Packages: <strong id="p-count" style="color:#6f42c1">0</strong></span>
    </div>
</div>

<div class="package-grid" id="pkg-grid">
    <!-- Cards loaded via JS -->
</div>

<script>
let packages = [];
let services = [];

async function load() {
  const type = document.getElementById('type-filter').value;
  const d = await apiCall('/api/packages/index.php?type=' + type);
  if (!d.success) return;
  packages = d.packages || [];
  render();
}

async function loadServices() {
    const d = await apiCall('/api/services/index.php');
    if (d.success) services = d.services || [];
}

function render() {
    const grid = document.getElementById('pkg-grid');
    document.getElementById('p-count').textContent = packages.length;
    
    if (!packages.length) {
        grid.innerHTML = `
            <div style="grid-column:1/-1;text-align:center;padding:100px;background:var(--surface);border-radius:20px;border:2px dashed var(--border)">
                <div style="font-size:48px;opacity:0.3;margin-bottom:20px">🎁</div>
                <h3 style="color:var(--primary)">No Packages Found</h3>
                <p style="color:var(--muted)">Start by creating your first premium package!</p>
            </div>`;
        return;
    }

    grid.innerHTML = packages.map(p => {
        const typeInfo = getTypeInfo(p.type);
        return `
        <div class="pkg-card" onclick="openEdit(${p.id})">
            <div class="pkg-card-header">
                <span class="pkg-badge" style="background:${typeInfo.bg};color:${typeInfo.color}">${typeInfo.label}</span>
                ${p.is_active != 1 ? '<span class="pkg-badge" style="background:#fee2e2;color:#ef4444">Inactive</span>' : ''}
            </div>
            <div class="pkg-card-body">
                <h3 class="pkg-name">${p.name}</h3>
                <div class="pkg-price">${money(p.price)}</div>
                <div class="pkg-benefit">${getBenefitLabel(p)}</div>
            </div>
            <div class="pkg-card-footer">
                <div class="pkg-meta"><i class="far fa-calendar-alt"></i> ${p.validity_days} Days</div>
                <div class="pkg-actions">
                    <button class="btn-action" onclick="event.stopPropagation();openEdit(${p.id})"><i class="fas fa-pen"></i></button>
                    <button class="btn-action btn-del" onclick="event.stopPropagation();del(${p.id})"><i class="fas fa-trash"></i></button>
                </div>
            </div>
        </div>`;
    }).join('');
}

function getTypeInfo(type) {
    const types = {
        service:    { label: 'Service Bundle', bg: '#eff6ff', color: '#3b82f6' },
        membership: { label: 'Membership',     bg: '#fff7ed', color: '#f59e0b' },
        wallet:     { label: 'Wallet',         bg: '#f0fdf4', color: '#22c55e' },
        session:    { label: 'Session Pack',   bg: '#fff7ed', color: '#ea580c' },
        combo:      { label: 'Combo Offer',    bg: '#fdf2f8', color: '#ec4899' }
    };
    return types[type] || types.service;
}

function getBenefitLabel(p) {
    if (p.type === 'wallet') return 'Wallet: ' + money(p.wallet_value);
    if (p.type === 'membership') return p.discount_percent + '% Discount';
    return 'Bundled Items';
}

function openAdd() {
    showModal(formHTML());
    addServiceRow();
}

async function openEdit(id) {
    const d = await apiCall('/api/packages/index.php?id=' + id);
    if (d.success) {
        showModal(formHTML(d.package));
        if (d.package.items && d.package.items.length) {
            d.package.items.forEach(item => addServiceRow(item));
        } else {
            addServiceRow();
        }
    }
}

function formHTML(p = {}) {
    return `
    <div class="modal-header" style="background:#f8f5ff;border-bottom:none;padding:25px">
        <div>
            <h3 class="modal-title" style="color:#6f42c1;font-weight:700">${p.id ? 'Edit' : 'Create'} Package</h3>
            <p style="margin:0;font-size:12px;color:var(--muted)">Configure your package benefits and items</p>
        </div>
        <button class="modal-close" onclick="closeModal()">✕</button>
    </div>
    <div style="padding:25px; max-height:75vh; overflow-y:auto; background:var(--surface)">
        <div style="background:var(--primary-light);padding:15px;border-radius:12px;margin-bottom:25px">
            <h4 style="font-size:14px;color:var(--primary);margin-bottom:15px;font-weight:600"><i class="fas fa-info-circle"></i> Basic Information</h4>
            <div class="form-grid-2" style="padding:0">
                <div class="form-group">
                    <label class="form-label">Package Name</label>
                    <input class="form-control premium-input" id="p-name" placeholder="e.g. Bridal Glow Pack" value="${p.name || ''}">
                </div>
                <div class="form-group">
                    <label class="form-label">Package Category</label>
                    <select class="form-control premium-input" id="p-type" onchange="toggleTypeFields(this.value)">
                        <option value="service" ${p.type === 'service' ? 'selected' : ''}>Service Bundle</option>
                        <option value="membership" ${p.type === 'membership' ? 'selected' : ''}>Membership</option>
                        <option value="wallet" ${p.type === 'wallet' ? 'selected' : ''}>Prepaid Wallet</option>
                        <option value="session" ${p.type === 'session' ? 'selected' : ''}>Session Pack</option>
                        <option value="combo" ${p.type === 'combo' ? 'selected' : ''}>Combo Offer</option>
                    </select>
                </div>
            </div>
        </div>

        <div style="background:var(--surface);padding:15px;border:1px solid var(--border);border-radius:12px;margin-bottom:25px">
            <h4 style="font-size:14px;color:var(--primary);margin-bottom:15px;font-weight:600"><i class="fas fa-tag"></i> Pricing & Validity</h4>
            <div class="form-grid-2" style="padding:0">
                <div class="form-group">
                    <label class="form-label">Selling Price</label>
                    <div style="position:relative">
                        <span style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--muted)">₹</span>
                        <input class="form-control premium-input" style="padding-left:30px" id="p-price" type="number" value="${p.price || ''}">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Validity Period</label>
                    <div style="position:relative">
                        <input class="form-control premium-input" id="p-validity" type="number" value="${p.validity_days || 365}">
                        <span style="position:absolute;right:12px;top:50%;transform:translateY(-50%);color:var(--muted);font-size:11px">Days</span>
                    </div>
                </div>
            </div>

            <div id="wallet-fields" style="display:${p.type === 'wallet' ? 'block' : 'none'}" class="form-group mt-3">
                <label class="form-label">Wallet Value (Load Amount)</label>
                <input class="form-control premium-input" id="p-wallet" type="number" placeholder="0.00" value="${p.wallet_value || ''}">
            </div>

            <div id="membership-fields" style="display:${p.type === 'membership' ? 'block' : 'none'}" class="form-group mt-3">
                <label class="form-label">Membership Discount Percent</label>
                <input class="form-control premium-input" id="p-discount" type="number" placeholder="0%" value="${p.discount_percent || ''}">
            </div>
        </div>

        <div id="service-items-wrap" style="background:var(--surface);padding:15px;border:1px solid var(--border);border-radius:12px">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:15px">
                <h4 style="font-size:14px;color:var(--primary);margin:0;font-weight:600"><i class="fas fa-concierge-bell"></i> Services Included</h4>
                <button class="btn btn-sm btn-primary" onclick="addServiceRow()"><i class="fas fa-plus"></i> Add Service</button>
            </div>
            <div id="service-rows"></div>
        </div>
    </div>
    <div class="modal-footer" style="background:#f8f5ff;border-top:none;padding:20px">
        <button class="btn btn-outline" style="border:none" onclick="closeModal()">Cancel</button>
        <button class="btn" style="background:#6f42c1;color:#fff;padding:10px 30px;border-radius:10px" onclick="save(${p.id || 0})">
            ${p.id ? 'Update Package' : 'Create Package'}
        </button>
    </div>`;
}

function toggleTypeFields(type) {
    document.getElementById('wallet-fields').style.display = type === 'wallet' ? 'block' : 'none';
    document.getElementById('membership-fields').style.display = type === 'membership' ? 'block' : 'none';
}

function addServiceRow(item = null) {
    const row = document.createElement('div');
    row.className = 'service-row';
    row.style = 'display:flex;gap:10px;margin-bottom:10px';
    row.innerHTML = `
        <select class="form-control s-item-id" style="flex:2">
            <option value="">Select Service...</option>
            ${services.map(s => `<option value="${s.SERVICE_ID}" ${item && item.item_id == s.SERVICE_ID ? 'selected' : ''}>${s.SERVICE_NAME}</option>`).join('')}
        </select>
        <input class="form-control s-qty" type="number" placeholder="Qty" value="${item ? item.quantity : 1}" style="flex:1">
        <button class="btn btn-icon btn-red" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
    `;
    document.getElementById('service-rows').appendChild(row);
}

async function save(id) {
    const items = [];
    document.querySelectorAll('.service-row').forEach(row => {
        const itemId = row.querySelector('.s-item-id').value;
        const qty = row.querySelector('.s-qty').value;
        if (itemId) items.push({ item_id: itemId, quantity: qty, item_type: 'service' });
    });

    const payload = {
        id,
        name: document.getElementById('p-name').value,
        type: document.getElementById('p-type').value,
        price: document.getElementById('p-price').value,
        validity_days: document.getElementById('p-validity').value,
        wallet_value: document.getElementById('p-wallet').value,
        discount_percent: document.getElementById('p-discount').value,
        items
    };

    if (!payload.name || !payload.price) { toast('Name and Price are required','warning'); return; }

    const d = await apiCall('/api/packages/index.php', 'POST', payload);
    if (d.success) {
        toast('Package saved successfully', 'success');
        closeModal();
        load();
    } else {
        toast(d.error || 'Save failed', 'error');
    }
}

async function del(id) {
    if (!confirm('Are you sure you want to deactivate this package?')) return;
    const d = await apiCall('/api/packages/index.php', 'DELETE', { id });
    if (d.success) { load(); toast('Package deactivated'); }
}

// Initialize
(async () => {
    await loadServices();
    await load();
})();
</script>

<style>
.package-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 25px;
}
.pkg-card {
    background: var(--surface);
    border-radius: var(--radius-lg);
    padding: 20px;
    border: 1px solid var(--border);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    cursor: pointer;
    display: flex;
    flex-direction: column;
    position: relative;
    overflow: hidden;
}
.pkg-card:hover {
    transform: translateY(-6px);
    box-shadow: var(--shadow-lg);
    border-color: var(--primary);
}
.pkg-card::after {
    content: '';
    position: absolute;
    top: 0; right: 0; width: 60px; height: 60px;
    background: linear-gradient(135deg, transparent 50%, var(--primary-light) 50%);
    opacity: 0.5;
}
.pkg-card-header { display: flex; justify-content: space-between; margin-bottom: 15px; }
.pkg-badge { padding: 4px 12px; border-radius: 20px; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
.pkg-name { font-size: 18px; font-weight: 700; color: var(--text); margin: 0 0 5px; }
.pkg-price { font-size: 24px; font-weight: 800; color: var(--primary); margin-bottom: 10px; }
.pkg-benefit { font-size: 13px; color: var(--muted); margin-bottom: 20px; flex: 1; }
.pkg-card-footer { display: flex; justify-content: space-between; align-items: center; border-top: 1px solid var(--border); padding-top: 15px; }
.pkg-meta { font-size: 12px; color: var(--muted); }
.pkg-actions { display: flex; gap: 8px; }
.btn-action { width: 32px; height: 32px; border-radius: 8px; border: none; background: var(--primary-light); color: var(--primary); cursor: pointer; transition: 0.2s; }
.btn-action:hover { background: var(--primary); color: #fff; }
.btn-del:hover { background: #ef4444; }

.premium-input {
    border-radius: 12px;
    border: 1.5px solid var(--border);
    padding: 12px 15px;
    font-size: 14px;
    transition: 0.2s;
}
.premium-input:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 4px rgba(111, 66, 193, 0.1);
}
.service-row {
    animation: slideUp 0.3s ease-out;
}
@keyframes slideUp { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
</style>

<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
