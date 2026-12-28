<?php $pageTitle = 'Sell Packages'; include dirname(__DIR__, 2) . '/admin/_header.php'; ?>

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:30px">
    <div>
        <h2 style="font-family:'Playfair Display',serif;color:#6f42c1;margin:0;font-size:32px">Sell Membership & Packages</h2>
        <p style="color:var(--muted);margin:0">Assign premium benefits to your customers</p>
    </div>
</div>

<div class="card" style="max-width:800px; margin: 0 auto">
    <div class="card-body" style="padding:40px">
        <div class="form-group" style="margin-bottom:25px">
            <label class="form-label">Search Customer</label>
            <div style="position:relative">
                <input class="form-control premium-input" id="c-search" placeholder="Type name or mobile..." oninput="searchCust(this.value)">
                <div id="c-results" class="results-dropdown"></div>
                <input type="hidden" id="c-id">
            </div>
            <div id="c-selected" style="margin-top:10px; display:none; padding:15px; background:#f8f5ff; border-radius:12px; border:1px solid #e9ecef">
                <div style="display:flex; justify-content:space-between; align-items:center">
                    <div>
                        <strong id="selected-name" style="color:#6f42c1; font-size:16px"></strong>
                        <div id="selected-mobile" style="color:var(--muted); font-size:13px"></div>
                    </div>
                    <button class="btn btn-sm btn-outline" onclick="resetCust()">Change</button>
                </div>
            </div>
        </div>

        <div id="pkg-selection" style="display:none">
            <div class="form-group" style="margin-bottom:25px">
                <label class="form-label">Select Package</label>
                <div class="pkg-list-scroll" id="pkg-list">
                    <!-- Loaded via JS -->
                </div>
                <input type="hidden" id="p-id">
            </div>

            <div id="pkg-summary" style="display:none; background:var(--surface2); padding:20px; border-radius:15px; margin-bottom:25px">
                <div style="display:flex; justify-content:space-between; margin-bottom:10px">
                    <span>Selling Price</span>
                    <strong id="s-price" style="font-size:18px; color:#6f42c1">₹0.00</strong>
                </div>
                <div style="display:flex; justify-content:space-between; font-size:13px; color:var(--muted)">
                    <span>Validity</span>
                    <span id="s-validity">0 Days</span>
                </div>
                <div id="s-benefit" style="margin-top:10px; padding-top:10px; border-top:1px dashed var(--border); font-weight:600; font-size:13px"></div>
            </div>

            <div class="form-group" style="margin-bottom:25px">
                <label class="form-label">Payment Mode</label>
                <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:10px">
                    <button class="btn-pay-mode active" onclick="setMode('cash', this)">Cash</button>
                    <button class="btn-pay-mode" onclick="setMode('upi', this)">UPI</button>
                    <button class="btn-pay-mode" onclick="setMode('card', this)">Card</button>
                </div>
            </div>

            <button class="btn" style="width:100%; padding:15px; background:#6f42c1; color:#fff; font-size:16px; border-radius:12px; font-weight:700" onclick="sell()">
                Confirm Sale & Activate Package
            </button>
        </div>
    </div>
</div>

<script>
let customers = [];
let packages = [];
let payMode = 'cash';

async function loadPackages() {
    const d = await apiCall('/api/packages/index.php');
    console.log('API Response:', d);
    if (d.success) {
        packages = d.packages.filter(p => p.is_active == 1);
        console.log('Filtered Packages:', packages);
        renderPackages();
    }
}

function renderPackages() {
    const list = document.getElementById('pkg-list');
    list.innerHTML = packages.map(p => `
        <div class="pkg-opt" onclick="pickPkg(${p.id})">
            <div style="font-weight:700">${p.name}</div>
            <div style="font-size:12px; color:var(--muted)">${money(p.price)}</div>
        </div>
    `).join('');
}

let searchTimer;
function searchCust(q) {
    clearTimeout(searchTimer);
    const dd = document.getElementById('c-results');
    if (q.length < 2) { dd.style.display='none'; return; }
    searchTimer = setTimeout(async () => {
        const d = await apiCall('/api/customers/index.php?q='+encodeURIComponent(q));
        if (!d.success || !d.customers.length) { dd.style.display='none'; return; }
        dd.style.display='block';
        dd.innerHTML = d.customers.map(c => `
            <div class="dropdown-item" onclick="pickCust(${c.CUSTOMER_ID}, '${c.FULL_NAME}', '${c.MOBILE}')">
                <strong>${c.FULL_NAME}</strong> - ${c.MOBILE}
            </div>
        `).join('');
    }, 300);
}

function pickCust(id, name, mobile) {
    document.getElementById('c-id').value = id;
    document.getElementById('c-search').style.display = 'none';
    document.getElementById('c-results').style.display = 'none';
    document.getElementById('selected-name').textContent = name;
    document.getElementById('selected-mobile').textContent = mobile;
    document.getElementById('c-selected').style.display = 'block';
    document.getElementById('pkg-selection').style.display = 'block';
}

function resetCust() {
    document.getElementById('c-id').value = '';
    document.getElementById('c-search').value = '';
    document.getElementById('c-search').style.display = 'block';
    document.getElementById('c-selected').style.display = 'none';
    document.getElementById('pkg-selection').style.display = 'none';
}

function pickPkg(id) {
    const p = packages.find(pkg => pkg.id == id);
    if (!p) return;
    document.getElementById('p-id').value = id;
    document.querySelectorAll('.pkg-opt').forEach(el => el.classList.remove('active'));
    event.currentTarget.classList.add('active');
    
    document.getElementById('pkg-summary').style.display = 'block';
    document.getElementById('s-price').textContent = money(p.price);
    document.getElementById('s-validity').textContent = p.validity_days + ' Days';
    
    let benefit = '';
    if (p.type === 'wallet') benefit = 'Benefit: ₹' + p.wallet_value + ' Wallet Credit';
    else if (p.type === 'membership') benefit = 'Benefit: ' + p.discount_percent + '% Service Discount';
    else benefit = 'Benefit: Fixed Package Bundle';
    
    document.getElementById('s-benefit').textContent = benefit;
}

function setMode(mode, btn) {
    payMode = mode;
    document.querySelectorAll('.btn-pay-mode').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
}

async function sell() {
    const cid = document.getElementById('c-id').value;
    const pid = document.getElementById('p-id').value;
    if (!cid || !pid) return toast('Select customer and package','warning');
    
    const d = await apiCall('/api/packages/customer.php', 'POST', {
        action: 'assign',
        customer_id: cid,
        package_id: pid,
        payment_mode: payMode
    });
    
    if (d.success) {
        toast('Package sold and activated!', 'success');
        setTimeout(() => window.location.href = 'customers.php?id=' + cid, 1500);
    } else {
        toast(d.error || 'Sale failed', 'error');
    }
}

// Initialize
console.log('Package Sale Script Loaded');
window.addEventListener('DOMContentLoaded', () => {
    loadPackages();
});
</script>

<style>
.pkg-list-scroll { display: flex; gap: 15px; overflow-x: auto; padding: 10px 0; margin-bottom: 20px; }
.pkg-opt { flex: 0 0 180px; padding: 20px; background: #fff; border: 1.5px solid #eee; border-radius: 15px; cursor: pointer; transition: 0.2s; }
.pkg-opt:hover { border-color: #6f42c1; background: #f8f5ff; }
.pkg-opt.active { border-color: #6f42c1; background: #6f42c1; color: #fff; }
.pkg-opt.active .text-muted { color: rgba(255,255,255,0.7) !important; }

.btn-pay-mode { padding: 12px; border-radius: 10px; border: 1.5px solid #eee; background: #fff; cursor: pointer; font-weight: 600; transition: 0.2s; }
.btn-pay-mode.active { background: #6f42c1; color: #fff; border-color: #6f42c1; }

.results-dropdown { position: absolute; top: 100%; left: 0; right: 0; z-index: 1000; background: #fff; border: 1px solid #eee; border-radius: 12px; box-shadow: var(--shadow-lg); max-height: 250px; overflow-y: auto; display: none; }
.dropdown-item { padding: 12px 15px; border-bottom: 1px solid #f8f9fa; cursor: pointer; transition: 0.2s; }
.dropdown-item:hover { background: #f8f5ff; color: #6f42c1; }

.premium-input { border-radius: 12px; border: 1.5px solid #eee; padding: 15px; font-size: 15px; transition: 0.2s; }
.premium-input:focus { border-color: #6f42c1; box-shadow: 0 0 0 4px rgba(111, 66, 193, 0.1); }
</style>

<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
