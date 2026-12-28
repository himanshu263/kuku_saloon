<?php
$pageTitle = 'Marketing & Retention';
include dirname(__DIR__, 2) . '/admin/_header.php';
$mktOutlets = $pdo->query("SELECT OUTLET_ID, OUTLET_NAME FROM outlets WHERE IS_ACTIVE=1 ORDER BY OUTLET_ID")->fetchAll();
$mktIsAdmin = isAdminOrAbove($role);
$mktActiveOid = (int)($_SESSION['outlet_id'] ?? 0);
?>

<style>
.mkt-kpis { display: grid; grid-template-columns: repeat(5, 1fr); gap: 12px; margin-bottom: 16px; }
.mkt-kpi { padding: 14px 16px; display: flex; flex-direction: column; gap: 3px; }
.mkt-kpi .lbl { font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; color: var(--muted); }
.mkt-kpi .val { font-size: 24px; font-weight: 800; line-height: 1.1; }
.mkt-kpi .sub { font-size: 11px; color: var(--muted); }

.mkt-tabs { display: flex; gap: 6px; padding: 4px; background: var(--surface2); border: 1px solid var(--border); border-radius: 10px; flex-wrap: wrap; }
.mkt-tab {
  padding: 7px 14px; border: none; border-radius: 7px; background: transparent;
  color: var(--muted); font-family: inherit; font-size: 12.5px; font-weight: 700; cursor: pointer;
  display: inline-flex; align-items: center; gap: 6px;
}
.mkt-tab.active { background: var(--primary); color: #fff; }
.mkt-count { font-size: 10px; padding: 1px 6px; border-radius: 999px; background: rgba(0,0,0,.08); }
.mkt-tab.active .mkt-count { background: rgba(255,255,255,.24); }

.wa-btn {
  background: rgba(22, 163, 74, 0.13); color: #15803d; border: 1px solid rgba(22, 163, 74, 0.28);
  padding: 5px 10px; border-radius: 8px; font-size: 12px; font-weight: 700; cursor: pointer;
  display: inline-flex; align-items: center; gap: 5px;
}
.wa-btn:hover { background: #16a34a; color: #fff; }
.day-pill { font-size: 10px; font-weight: 800; padding: 2px 7px; border-radius: 999px; text-transform: uppercase; }
.dp-today { background: rgba(220, 38, 38, 0.14); color: #b91c1c; }
.dp-soon { background: rgba(217, 119, 6, 0.14); color: #b45309; }

@media (max-width: 1100px) { .mkt-kpis { grid-template-columns: repeat(3, 1fr); } }
@media (max-width: 680px) { .mkt-kpis { grid-template-columns: repeat(2, 1fr); } }
</style>

<div class="page-header">
  <div>
    <h1 class="page-title-text">Marketing &amp; Customer Retention</h1>
    <p class="page-subtitle">Send birthday wishes, win back inactive guests, reward VIPs, and log every WhatsApp campaign.</p>
  </div>
  <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
    <?php if ($mktIsAdmin && count($mktOutlets) > 1): ?>
      <select class="form-control" id="mkt-outlet" style="width:auto;min-width:170px" onchange="loadMarketing()">
        <option value="0" <?= $mktActiveOid === 0 ? 'selected' : '' ?>>All Outlets</option>
        <?php foreach ($mktOutlets as $mo): ?>
          <option value="<?= (int)$mo['OUTLET_ID'] ?>" <?= (int)$mo['OUTLET_ID'] === $mktActiveOid ? 'selected' : '' ?>><?= htmlspecialchars($mo['OUTLET_NAME']) ?></option>
        <?php endforeach; ?>
      </select>
    <?php else: ?>
      <input type="hidden" id="mkt-outlet" value="<?= $mktActiveOid ?>">
    <?php endif; ?>
    <button class="btn btn-outline btn-sm" onclick="loadMarketing()"><i class="fas fa-arrows-rotate"></i> Refresh</button>
    <button class="btn btn-primary btn-sm" onclick="openComposer()"><i class="fab fa-whatsapp"></i> Quick Promo</button>
  </div>
</div>

<!-- KPI Strip -->
<div class="mkt-kpis">
  <div class="card mkt-kpi" style="border-left:4px solid var(--green)">
    <span class="lbl">Campaigns Sent</span>
    <span class="val" id="stat-total" style="color:var(--green)">—</span>
    <span class="sub">Logged outreach</span>
  </div>
  <div class="card mkt-kpi" style="border-left:4px solid var(--primary)">
    <span class="lbl">Birthdays Today</span>
    <span class="val" id="stat-bday" style="color:var(--primary)">—</span>
    <span class="sub">Ready to wish</span>
  </div>
  <div class="card mkt-kpi" style="border-left:4px solid var(--teal)">
    <span class="lbl">Anniversaries Today</span>
    <span class="val" id="stat-anniv" style="color:var(--teal)">—</span>
    <span class="sub">Couple offers</span>
  </div>
  <div class="card mkt-kpi" style="border-left:4px solid var(--amber)">
    <span class="lbl">Next 7 Days</span>
    <span class="val" id="stat-upcoming" style="color:var(--amber)">—</span>
    <span class="sub">Upcoming events</span>
  </div>
  <div class="card mkt-kpi" style="border-left:4px solid var(--red)">
    <span class="lbl">Win-Back (30d+)</span>
    <span class="val" id="stat-winback" style="color:var(--red)">—</span>
    <span class="sub">Inactive guests</span>
  </div>
</div>

<!-- Action Console Card -->
<div class="card">
  <div class="card-header" style="flex-wrap:wrap;gap:10px">
    <div class="mkt-tabs">
      <button type="button" class="mkt-tab active" id="mt-cel" onclick="switchMktTab('cel')">
        <i class="fas fa-cake-candles"></i> Celebrations <span class="mkt-count" id="cnt-cel">0</span>
      </button>
      <button type="button" class="mkt-tab" id="mt-wb" onclick="switchMktTab('wb')">
        <i class="fas fa-rotate-left"></i> Win-Back <span class="mkt-count" id="cnt-wb">0</span>
      </button>
      <button type="button" class="mkt-tab" id="mt-vip" onclick="switchMktTab('vip')">
        <i class="fas fa-crown"></i> VIP Spenders <span class="mkt-count" id="cnt-vip">0</span>
      </button>
      <button type="button" class="mkt-tab" id="mt-hist" onclick="switchMktTab('hist')">
        <i class="fas fa-clock-rotate-left"></i> History <span class="mkt-count" id="cnt-hist">0</span>
      </button>
    </div>
    <input class="form-control" id="mkt-search" placeholder="Search customer…" style="max-width:220px" oninput="renderActiveTab()">
  </div>

  <div class="table-wrap" id="mkt-pane"></div>
</div>

<script>
let mktData = { company_name: 'KUKU Saloon', celebrations: [], winback: [], vips: [], recent: [] };
let mktTab = 'cel';

function esc(s) {
    const d = document.createElement('div');
    d.textContent = s == null ? '' : String(s);
    return d.innerHTML;
}

function defaultMsg(type, name) {
    const brand = mktData.company_name || 'KUKU Saloon';
    if (type === 'birthday') return `Happy Birthday ${name}! Celebrate with 15% OFF your next visit at ${brand}. Valid for 7 days!`;
    if (type === 'anniversary') return `Happy Anniversary ${name}! Treat yourself & your partner at ${brand} with 15% OFF spa & styling services.`;
    if (type === 'winback') return `We miss you at ${brand}, ${name}! Book this week and enjoy 15% OFF any service. Reply or book online anytime.`;
    if (type === 'vip') return `Thank you for being a VIP guest at ${brand}, ${name}! Enjoy priority booking & a complimentary hair spa add-on on your next visit.`;
    return `Special offer from ${brand}, ${name}! Book your next grooming or spa session this week and save 15%.`;
}

async function loadMarketing() {
    const oid = document.getElementById('mkt-outlet')?.value ?? '0';
    const d = await apiCall(`/api/marketing/summary.php?outlet_id=${encodeURIComponent(oid)}`);
    if (!d.success) {
        toast(d.error || 'Could not load marketing data', 'error');
        return;
    }
    mktData = d;
    document.getElementById('stat-total').textContent = d.total_sent ?? 0;
    document.getElementById('stat-bday').textContent = d.bday_today ?? 0;
    document.getElementById('stat-anniv').textContent = d.anniv_today ?? 0;
    document.getElementById('stat-upcoming').textContent = d.upcoming_7d ?? 0;
    document.getElementById('stat-winback').textContent = d.inactive_30d ?? 0;

    document.getElementById('cnt-cel').textContent = (d.celebrations || []).length;
    document.getElementById('cnt-wb').textContent = (d.winback || []).length;
    document.getElementById('cnt-vip').textContent = (d.vips || []).length;
    document.getElementById('cnt-hist').textContent = (d.recent || []).length;

    renderActiveTab();
}

function switchMktTab(tab) {
    mktTab = tab;
    ['cel', 'wb', 'vip', 'hist'].forEach(t => document.getElementById('mt-' + t).classList.toggle('active', t === tab));
    renderActiveTab();
}

function renderActiveTab() {
    const q = (document.getElementById('mkt-search')?.value || '').trim().toLowerCase();
    const wrap = document.getElementById('mkt-pane');
    const match = (r) => !q || `${r.FULL_NAME || ''} ${r.MOBILE || ''} ${r.campaign_type || ''} ${r.message_text || ''}`.toLowerCase().includes(q);

    if (mktTab === 'cel') {
        const list = (mktData.celebrations || []).filter(match);
        wrap.innerHTML = `<table>
          <thead><tr><th>Customer</th><th>Event</th><th>Date</th><th>When</th><th>Lifetime Spend</th><th>Action</th></tr></thead>
          <tbody>
          ${list.length ? list.map(c => {
              const t = c.event_type === 'BIRTHDAY' ? 'birthday' : 'anniversary';
              const when = c.days_away === 0 ? '<span class="day-pill dp-today">Today</span>' : `<span class="day-pill dp-soon">${c.days_away === 1 ? 'Tomorrow' : 'In ' + c.days_away + 'd'}</span>`;
              return `<tr>
                <td><strong>${esc(c.FULL_NAME)}</strong><br><small style="color:var(--muted)">${esc(c.MOBILE)}</small></td>
                <td><span class="badge ${t === 'birthday' ? 'bg-primary' : 'bg-teal'}">${esc(c.event_type)}</span></td>
                <td>${esc(c.event_date)}</td>
                <td>${when}</td>
                <td>${money(c.TOTAL_SPENT || 0)}</td>
                <td><button type="button" class="wa-btn" onclick="openComposer(${c.CUSTOMER_ID}, '${t}', '${esc(c.FULL_NAME).replace(/'/g, '&#39;')}', '${esc(c.MOBILE)}')"><i class="fab fa-whatsapp"></i> Wish &amp; Log</button></td>
              </tr>`;
          }).join('') : '<tr><td colspan="6" style="text-align:center;color:var(--muted);padding:34px">No birthdays or anniversaries in the next 7 days</td></tr>'}
          </tbody></table>`;
    } else if (mktTab === 'wb') {
        const list = (mktData.winback || []).filter(match);
        wrap.innerHTML = `<table>
          <thead><tr><th>Customer</th><th>Last Visit</th><th>Idle Days</th><th>Visits</th><th>Lifetime Spend</th><th>Action</th></tr></thead>
          <tbody>
          ${list.length ? list.map(c => `<tr>
              <td><strong>${esc(c.FULL_NAME)}</strong><br><small style="color:var(--muted)">${esc(c.MOBILE)}</small></td>
              <td>${esc(c.last_invoice || 'No bill yet')}</td>
              <td><span class="day-pill ${c.days_idle >= 60 ? 'dp-today' : 'dp-soon'}">${parseInt(c.days_idle, 10)} days</span></td>
              <td>${parseInt(c.TOTAL_VISITS, 10) || 0}</td>
              <td><strong>${money(c.TOTAL_SPENT || 0)}</strong></td>
              <td><button type="button" class="wa-btn" onclick="openComposer(${c.CUSTOMER_ID}, 'winback', '${esc(c.FULL_NAME).replace(/'/g, '&#39;')}', '${esc(c.MOBILE)}')"><i class="fab fa-whatsapp"></i> Win-Back</button></td>
            </tr>`).join('') : '<tr><td colspan="6" style="text-align:center;color:var(--muted);padding:34px">No inactive customers (30d+) found — great retention!</td></tr>'}
          </tbody></table>`;
    } else if (mktTab === 'vip') {
        const list = (mktData.vips || []).filter(match);
        wrap.innerHTML = `<table>
          <thead><tr><th>#</th><th>Guest</th><th>Visits</th><th>Loyalty Pts</th><th>Lifetime Spend</th><th>Action</th></tr></thead>
          <tbody>
          ${list.length ? list.map((c, idx) => `<tr>
              <td style="color:var(--muted);font-weight:700">${idx + 1}</td>
              <td><strong>${esc(c.FULL_NAME)}</strong><br><small style="color:var(--muted)">${esc(c.MOBILE)}</small></td>
              <td>${parseInt(c.TOTAL_VISITS, 10) || 0}</td>
              <td><span class="badge bg-gold">${parseInt(c.LOYALTY_POINTS, 10) || 0} pts</span></td>
              <td><strong style="color:var(--primary)">${money(c.TOTAL_SPENT || 0)}</strong></td>
              <td><button type="button" class="wa-btn" onclick="openComposer(${c.CUSTOMER_ID}, 'vip', '${esc(c.FULL_NAME).replace(/'/g, '&#39;')}', '${esc(c.MOBILE)}')"><i class="fab fa-whatsapp"></i> Send Perk</button></td>
            </tr>`).join('') : '<tr><td colspan="6" style="text-align:center;color:var(--muted);padding:34px">No VIP guests yet</td></tr>'}
          </tbody></table>`;
    } else {
        const list = (mktData.recent || []).filter(match);
        wrap.innerHTML = `<table>
          <thead><tr><th>Date</th><th>Customer</th><th>Type</th><th>Message</th><th>Status</th></tr></thead>
          <tbody>
          ${list.length ? list.map(m => `<tr>
              <td style="white-space:nowrap;font-size:12px">${new Date(m.created_at).toLocaleString('en-IN', { day:'2-digit', month:'short', hour:'2-digit', minute:'2-digit' })}</td>
              <td><strong>${esc(m.FULL_NAME)}</strong><br><small style="color:var(--muted)">${esc(m.MOBILE)}</small></td>
              <td><span class="badge bg-teal">${esc((m.campaign_type || 'promo').toUpperCase())}</span></td>
              <td style="max-width:340px;font-size:12px" title="${esc(m.message_text)}">${esc(m.message_text)}</td>
              <td><span class="badge ${m.status === 'failed' ? 'bg-red' : 'bg-green'}">${esc((m.status || 'sent').toUpperCase())}</span></td>
            </tr>`).join('') : '<tr><td colspan="5" style="text-align:center;color:var(--muted);padding:34px">No campaigns logged yet — click Wish, Win-Back, or Quick Promo to start!</td></tr>'}
          </tbody></table>`;
    }
}

function openComposer(custId = 0, type = 'promo', name = '', mobile = '') {
    // Default pick from VIP list when launched via top Quick Promo button
    const pool = [...(mktData.celebrations || []), ...(mktData.winback || []), ...(mktData.vips || [])];
    const unique = [];
    const seen = new Set();
    pool.forEach(c => { if (!seen.has(c.CUSTOMER_ID)) { seen.add(c.CUSTOMER_ID); unique.push(c); } });

    const preName = name || (unique[0]?.FULL_NAME || 'Valued Guest');
    const preId = custId || (unique[0]?.CUSTOMER_ID || 0);
    const preMob = mobile || (unique[0]?.MOBILE || '');
    const msg = defaultMsg(type, preName);

    showModal(`
      <div class="modal-header">
        <h3 class="modal-title"><i class="fab fa-whatsapp" style="color:#16a34a"></i> Compose WhatsApp Campaign</h3>
        <button class="modal-close" onclick="closeModal()">✕</button>
      </div>
      <div style="padding:18px 20px;display:flex;flex-direction:column;gap:12px">
        ${!custId ? `
        <div class="form-group">
          <label class="form-label">Select Recipient</label>
          <select class="form-control" id="mc-cust" onchange="mcSyncRecipient()">
            ${unique.map(c => `<option value="${c.CUSTOMER_ID}" data-name="${esc(c.FULL_NAME)}" data-mob="${esc(c.MOBILE)}">${esc(c.FULL_NAME)} — ${esc(c.MOBILE)}</option>`).join('')}
          </select>
        </div>` : `<input type="hidden" id="mc-cust" value="${preId}" data-name="${esc(preName)}" data-mob="${esc(preMob)}"><div style="font-size:13px;font-weight:700">To: ${esc(preName)} <span style="color:var(--muted);font-weight:500">(${esc(preMob)})</span></div>`}
        <div class="form-group">
          <label class="form-label">Campaign Template</label>
          <select class="form-control" id="mc-type" onchange="mcApplyTemplate()">
            <option value="birthday" ${type==='birthday'?'selected':''}>🎂 Birthday Offer</option>
            <option value="anniversary" ${type==='anniversary'?'selected':''}>💍 Anniversary Special</option>
            <option value="winback" ${type==='winback'?'selected':''}>🔄 Win-Back (Come Back 15% Off)</option>
            <option value="vip" ${type==='vip'?'selected':''}>👑 VIP Loyalty Perk</option>
            <option value="promo" ${type==='promo'?'selected':''}>📣 General Promo</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Message</label>
          <textarea class="form-control" id="mc-msg" rows="4">${esc(msg)}</textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal()">Cancel</button>
        <button type="button" class="btn btn-primary" style="background:#16a34a;border-color:#16a34a" onclick="mcSendAndLog()"><i class="fab fa-whatsapp"></i> Open WhatsApp &amp; Log</button>
      </div>
    `);
}

function mcRecipient() {
    const el = document.getElementById('mc-cust');
    if (el.tagName === 'SELECT') {
        const opt = el.options[el.selectedIndex];
        return { id: parseInt(el.value, 10) || 0, name: opt?.dataset.name || 'Guest', mobile: opt?.dataset.mob || '' };
    }
    return { id: parseInt(el.value, 10) || 0, name: el.dataset.name || 'Guest', mobile: el.dataset.mob || '' };
}

function mcSyncRecipient() { mcApplyTemplate(); }
function mcApplyTemplate() {
    const r = mcRecipient();
    const type = document.getElementById('mc-type').value;
    document.getElementById('mc-msg').value = defaultMsg(type, r.name);
}

async function mcSendAndLog() {
    const r = mcRecipient();
    const type = document.getElementById('mc-type').value;
    const msg = document.getElementById('mc-msg').value.trim();
    if (!r.id || !msg) return toast('Select recipient and enter message', 'error');

    const digits = String(r.mobile).replace(/[^0-9]/g, '').slice(-10);
    const d = await apiCall('/api/marketing/summary.php', 'POST', { customer_id: r.id, campaign_type: type, message_text: msg });
    if (d.success) {
        toast('Campaign logged!', 'success');
        if (digits.length === 10) {
            window.open(`https://wa.me/91${digits}?text=${encodeURIComponent(msg)}`, '_blank', 'noopener');
        }
        closeModal();
        loadMarketing();
    } else {
        toast(d.error || 'Failed to log campaign', 'error');
    }
}

loadMarketing();
</script>

<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
