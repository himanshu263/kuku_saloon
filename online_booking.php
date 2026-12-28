<?php
require_once __DIR__ . '/config/database.php';
$companyName = appName(getDB());
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Book Online — <?= htmlspecialchars($companyName) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
  :root {
    --primary: #b8860b; --primary-dark: #8a6204;
    --grad: linear-gradient(135deg, #c5a059 0%, #9a6f06 100%);
    --bg: #f7f5f0; --surface: #fff; --surface2: #f1ede4;
    --text: #18181b; --muted: #6b7280; --border: #e5dfd3;
    --green: #16a34a; --red: #dc2626;
  }
  * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', sans-serif; }
  body { background: var(--bg); color: var(--text); min-height: 100vh; padding: 20px 14px 40px; }
  .wrap { max-width: 780px; margin: 0 auto; }
  .hero { text-align: center; margin-bottom: 20px; }
  .hero-icon { width: 48px; height: 48px; border-radius: 14px; background: var(--grad); color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 20px; margin-bottom: 8px; box-shadow: 0 6px 16px rgba(197,160,89,.28); }
  .hero h1 { font-family: 'Cormorant Garamond', serif; font-size: 30px; font-weight: 700; }
  .hero p { font-size: 12px; color: var(--primary); font-weight: 700; text-transform: uppercase; letter-spacing: 1.5px; }
  .card { background: var(--surface); border: 1px solid var(--border); border-radius: 16px; padding: 18px; margin-bottom: 14px; box-shadow: 0 4px 14px rgba(24,24,27,.04); }
  .step-title { font-size: 13px; font-weight: 700; color: var(--text); margin-bottom: 12px; display: flex; align-items: center; gap: 8px; }
  .step-num { width: 22px; height: 22px; border-radius: 50%; background: var(--grad); color: #fff; font-size: 11px; display: inline-flex; align-items: center; justify-content: center; }
  .grid-2 { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; }
  .svc-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 10px; }
  @media (max-width: 600px) { .grid-2 { grid-template-columns: 1fr; } .svc-grid { grid-template-columns: 1fr; } }
  .opt-card { border: 1.5px solid var(--border); border-radius: 12px; padding: 12px; cursor: pointer; transition: .16s; background: var(--surface2); }
  .opt-card:hover { border-color: var(--primary); }
  .opt-card.selected { border-color: var(--primary); background: rgba(184,134,11,.09); }
  .opt-name { font-weight: 700; font-size: 13.5px; }
  .opt-meta { font-size: 11.5px; color: var(--muted); margin-top: 2px; }
  .opt-price { font-weight: 800; color: var(--primary-dark); font-size: 14px; margin-top: 6px; }
  .cat-bar { display: flex; gap: 6px; overflow-x: auto; padding-bottom: 8px; margin-bottom: 8px; }
  .cat-pill { border: 1px solid var(--border); background: var(--surface2); padding: 6px 12px; border-radius: 999px; font-size: 12px; font-weight: 600; cursor: pointer; white-space: nowrap; }
  .cat-pill.active { background: var(--grad); color: #fff; border-color: transparent; }
  .form-label { display: block; font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: .5px; margin-bottom: 5px; }
  .form-control { width: 100%; padding: 10px 12px; border: 1.5px solid var(--border); border-radius: 10px; font-size: 14px; outline: none; background: #fff; }
  .form-control:focus { border-color: var(--primary); }
  .slots-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(74px, 1fr)); gap: 6px; margin-top: 8px; }
  .slot-btn { padding: 8px 4px; border: 1.5px solid var(--border); border-radius: 9px; background: var(--surface2); font-size: 12px; font-weight: 600; cursor: pointer; text-align: center; }
  .slot-btn.active { background: var(--grad); color: #fff; border-color: transparent; }
  .summary-bar { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
  .btn-primary { background: var(--grad); color: #fff; border: none; padding: 13px 24px; border-radius: 11px; font-size: 14.5px; font-weight: 700; cursor: pointer; box-shadow: 0 6px 16px rgba(197,160,89,.28); }
  .btn-primary:disabled { opacity: .55; cursor: not-allowed; }
  .err { color: var(--red); font-size: 13px; margin-top: 8px; font-weight: 600; display: none; }
  .success-box { text-align: center; padding: 34px 20px; }
  .ref-code { font-size: 24px; font-weight: 800; color: var(--primary-dark); margin: 10px 0; letter-spacing: .5px; }
</style>
</head>
<body>
<div class="wrap">
  <div class="hero">
    <div class="hero-icon"><i class="fas fa-spa"></i></div>
    <h1><?= htmlspecialchars($companyName) ?></h1>
    <p>Online Appointment Booking</p>
    <div style="margin-top:12px">
      <button type="button" id="btn-toggle-lookup" onclick="toggleLookupPanel()" style="border:1.5px solid var(--primary); background:#fff; color:var(--primary-dark); padding:8px 16px; border-radius:999px; font-size:12.5px; font-weight:700; cursor:pointer">
        <i class="fas fa-magnifying-glass"></i> Check My Appointment
      </button>
    </div>
  </div>

  <!-- Check My Appointment Panel -->
  <div id="lookup-panel" class="card" style="display:none">
    <div class="step-title"><i class="fas fa-calendar-check" style="color:var(--primary)"></i> Check My Appointment</div>
    <div style="display:flex; gap:8px; flex-wrap:wrap">
      <input type="text" id="lookup-q" class="form-control" style="flex:1; min-width:200px" placeholder="Enter 10-digit mobile no or Booking Ref (e.g. BK...)" onkeydown="if(event.key==='Enter')lookupMyAppointments()">
      <button type="button" class="btn-primary" style="padding:10px 18px" onclick="lookupMyAppointments()"><i class="fas fa-search"></i> Check</button>
    </div>
    <div class="err" id="lookup-err"></div>
    <div id="lookup-results" style="margin-top:12px"></div>
  </div>

  <div id="booking-flow">
    <!-- Step 1: Branch -->
    <div class="card">
      <div class="step-title"><span class="step-num">1</span> Choose Branch</div>
      <div class="grid-2" id="outlet-grid">Loading branches...</div>
    </div>

    <!-- Step 2: Services -->
    <div class="card">
      <div class="step-title"><span class="step-num">2</span> Select Service(s)</div>
      <div class="cat-bar" id="cat-bar"></div>
      <div class="svc-grid" id="svc-grid">Loading services...</div>
    </div>

    <!-- Step 3: Date, Time & Stylist -->
    <div class="card">
      <div class="step-title"><span class="step-num">3</span> Pick Date, Time & Optional Stylist</div>
      <div class="grid-2">
        <div>
          <label class="form-label">Appointment Date</label>
          <input type="date" id="ob-date" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" onchange="renderSlots()">
        </div>
        <div>
          <label class="form-label">Preferred Stylist (Optional)</label>
          <select id="ob-staff" class="form-control"><option value="">Any Available</option></select>
        </div>
      </div>
      <label class="form-label" style="margin-top:12px">Available Time Slots</label>
      <div class="slots-grid" id="slots-grid"></div>
    </div>

    <!-- Step 4: Details & Confirm -->
    <div class="card">
      <div class="step-title"><span class="step-num">4</span> Your Details</div>
      <div class="grid-2">
        <div>
          <label class="form-label">Full Name</label>
          <input type="text" id="ob-name" class="form-control" placeholder="Enter your name">
        </div>
        <div>
          <label class="form-label">Mobile Number</label>
          <input type="tel" id="ob-mobile" class="form-control" placeholder="10-digit mobile" maxlength="10" inputmode="numeric">
        </div>
      </div>
      <div style="margin-top:10px">
        <label class="form-label">Special Notes (Optional)</label>
        <input type="text" id="ob-notes" class="form-control" placeholder="e.g. Prefer female stylist, bridal trial...">
      </div>
      <div class="err" id="ob-err"></div>
    </div>

    <div class="card summary-bar">
      <div>
        <div style="font-size:11.5px; color:var(--muted)" id="ob-sum-meta">Select services to see estimate</div>
        <div style="font-size:20px; font-weight:800; color:var(--primary-dark)" id="ob-sum-total">₹0.00</div>
      </div>
      <button class="btn-primary" id="ob-submit" onclick="submitBooking()"><i class="fas fa-calendar-check"></i> Confirm Booking</button>
    </div>
  </div>
</div>

<script>
const API = '<?= APP_BASE ?>api/bookings/public.php';
let data = { outlets: [], categories: [], services: [], staff: [] };
let selOutlet = null, selCat = 0, selServices = new Set(), selTime = '';

async function init() {
  const res = await fetch(API);
  data = await res.json();
  if (!data.success) return;
  selOutlet = data.outlets[0]?.OUTLET_ID || null;
  renderOutlets();
  renderCats();
  renderServices();
  renderStaff();
  renderSlots();
}

function renderOutlets() {
  document.getElementById('outlet-grid').innerHTML = data.outlets.map(o => `
    <div class="opt-card ${selOutlet == o.OUTLET_ID ? 'selected' : ''}" onclick="pickOutlet(${o.OUTLET_ID})">
      <div class="opt-name"><i class="fas fa-store" style="color:var(--primary)"></i> ${o.OUTLET_NAME}</div>
      <div class="opt-meta">${o.LOCATION || ''}</div>
    </div>
  `).join('');
}

function pickOutlet(id) {
  selOutlet = id;
  renderOutlets();
  renderStaff();
  renderSlots();
}

function renderCats() {
  const allBtn = `<button class="cat-pill ${selCat === 0 ? 'active' : ''}" onclick="selCat=0;renderCats();renderServices()">All Services</button>`;
  document.getElementById('cat-bar').innerHTML = allBtn + data.categories.map(c => `
    <button class="cat-pill ${selCat == c.CAT_ID ? 'active' : ''}" onclick="selCat=${c.CAT_ID};renderCats();renderServices()">${c.CAT_NAME}</button>
  `).join('');
}

function renderServices() {
  const list = selCat === 0 ? data.services : data.services.filter(s => s.CAT_ID == selCat);
  document.getElementById('svc-grid').innerHTML = list.map(s => `
    <div class="opt-card ${selServices.has(s.SERVICE_ID) ? 'selected' : ''}" onclick="toggleSvc(${s.SERVICE_ID})">
      <div class="opt-name">${s.SERVICE_NAME}</div>
      <div class="opt-meta">${s.DURATION_MINS || 45} mins · ${s.CAT_NAME || ''}</div>
      <div class="opt-price">₹${Number(s.PRICE).toLocaleString('en-IN')}</div>
    </div>
  `).join('') || '<div style="color:var(--muted);font-size:13px">No services in this category.</div>';
}

function toggleSvc(id) {
  if (selServices.has(id)) selServices.delete(id);
  else selServices.add(id);
  renderServices();
  updateSummary();
}

function renderStaff() {
  const list = data.staff.filter(s => !s.OUTLET_ID || s.OUTLET_ID == selOutlet);
  document.getElementById('ob-staff').innerHTML = '<option value="">Any Available</option>' +
    list.map(s => `<option value="${s.EMP_ID}">${s.EMP_NAME}${s.DESIGNATION ? ' (' + s.DESIGNATION + ')' : ''}</option>`).join('');
}

function renderSlots() {
  const o = data.outlets.find(x => x.OUTLET_ID == selOutlet);
  const startH = parseInt((o?.OPENING_TIME || '09:00').slice(0, 2), 10);
  const endH = parseInt((o?.CLOSING_TIME || '21:00').slice(0, 2), 10);
  const slots = [];
  for (let h = startH; h < endH; h++) {
    slots.push(`${String(h).padStart(2,'0')}:00`);
    slots.push(`${String(h).padStart(2,'0')}:30`);
  }
  if (!selTime && slots.length) selTime = slots[2] || slots[0];
  document.getElementById('slots-grid').innerHTML = slots.map(t => `
    <button type="button" class="slot-btn ${selTime === t ? 'active' : ''}" onclick="selTime='${t}';renderSlots()">${t}</button>
  `).join('');
}

function updateSummary() {
  const picked = data.services.filter(s => selServices.has(s.SERVICE_ID));
  const total = picked.reduce((a, s) => a + parseFloat(s.PRICE || 0), 0);
  const mins = picked.reduce((a, s) => a + parseInt(s.DURATION_MINS || 45, 10), 0);
  document.getElementById('ob-sum-meta').textContent = picked.length ? `${picked.length} service(s) · ~${mins} mins` : 'Select services to see estimate';
  document.getElementById('ob-sum-total').textContent = '₹' + total.toLocaleString('en-IN', { minimumFractionDigits: 2 });
}

async function submitBooking() {
  const err = document.getElementById('ob-err');
  err.style.display = 'none';
  const payload = {
    outlet_id: selOutlet,
    service_ids: Array.from(selServices),
    staff_id: document.getElementById('ob-staff').value || null,
    date: document.getElementById('ob-date').value,
    start_time: selTime,
    full_name: document.getElementById('ob-name').value.trim(),
    mobile: document.getElementById('ob-mobile').value.replace(/\D/g, ''),
    notes: document.getElementById('ob-notes').value.trim(),
  };
  if (!payload.service_ids.length) { err.textContent = 'Please select at least one service.'; err.style.display = 'block'; return; }
  if (!payload.full_name || payload.mobile.length < 10) { err.textContent = 'Please enter your name and valid 10-digit mobile number.'; err.style.display = 'block'; return; }

  const btn = document.getElementById('ob-submit');
  btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Booking...';

  try {
    const res = await fetch(API, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
    const d = await res.json();
    if (!d.success) {
      err.textContent = d.error || 'Booking failed.'; err.style.display = 'block';
      btn.disabled = false; btn.innerHTML = '<i class="fas fa-calendar-check"></i> Confirm Booking';
      return;
    }
    document.getElementById('booking-flow').innerHTML = `
      <div class="card success-box">
        <i class="fas fa-circle-check" style="font-size:54px; color:var(--green)"></i>
        <h2 style="margin-top:12px">Booking Confirmed!</h2>
        <div class="ref-code">${d.booking_ref}</div>
        <p style="font-size:13.5px; color:var(--muted); margin-bottom:14px">
          ${d.outlet_name} · ${d.date} at <strong>${d.start_time}</strong><br>
          ${d.services.join(', ')} — <strong>₹${Number(d.total_amount).toLocaleString('en-IN', {minimumFractionDigits:2})}</strong>
        </p>
        <button class="btn-primary" onclick="location.reload()">Book Another Appointment</button>
      </div>`;
  } catch (e) {
    err.textContent = 'Connection error. Please try again.'; err.style.display = 'block';
    btn.disabled = false; btn.innerHTML = '<i class="fas fa-calendar-check"></i> Confirm Booking';
  }
}

function toggleLookupPanel() {
  const panel = document.getElementById('lookup-panel');
  const flow = document.getElementById('booking-flow');
  const btn = document.getElementById('btn-toggle-lookup');
  const opening = panel.style.display === 'none';
  panel.style.display = opening ? 'block' : 'none';
  flow.style.display = opening ? 'none' : 'block';
  btn.innerHTML = opening
    ? '<i class="fas fa-arrow-left"></i> Back to Booking'
    : '<i class="fas fa-magnifying-glass"></i> Check My Appointment';
  if (opening) document.getElementById('lookup-q').focus();
}

function escHtml(s) {
  const d = document.createElement('div');
  d.textContent = s == null ? '' : String(s);
  return d.innerHTML;
}

async function lookupMyAppointments() {
  const q = document.getElementById('lookup-q').value.trim();
  const err = document.getElementById('lookup-err');
  const out = document.getElementById('lookup-results');
  err.style.display = 'none';
  out.innerHTML = '';
  if (!q) { err.textContent = 'Enter your mobile number or booking reference.'; err.style.display = 'block'; return; }

  try {
    const res = await fetch(API + '?action=lookup&q=' + encodeURIComponent(q));
    const d = await res.json();
    if (!d.success) { err.textContent = d.error || 'Lookup failed.'; err.style.display = 'block'; return; }
    if (!d.bookings || !d.bookings.length) {
      out.innerHTML = '<div style="text-align:center; padding:18px; color:var(--muted); font-size:13px">No appointments found for that mobile or booking reference.</div>';
      return;
    }
    const statusColor = { pending:'#d97706', confirmed:'#2563eb', checked_in:'#7c3aed', ongoing:'#0d9488', completed:'#16a34a', cancelled:'#dc2626' };
    out.innerHTML = d.bookings.map(b => {
      const svcs = (b.items || []).map(i => `${escHtml(i.SERVICE_NAME)} (${i.DURATION}m)`).join(', ') || '—';
      const st = (b.STATUS || 'pending').toLowerCase();
      const sc = statusColor[st] || '#6b7280';
      return `
        <div style="border:1px solid var(--border); border-radius:12px; padding:12px; margin-bottom:10px; background:var(--surface2)">
          <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap">
            <strong style="color:var(--primary-dark)">${escHtml(b.BOOKING_REF)}</strong>
            <span style="padding:3px 10px; border-radius:999px; font-size:11px; font-weight:700; text-transform:uppercase; background:${sc}22; color:${sc}">${escHtml(st.replace('_',' '))}</span>
          </div>
          <div style="font-size:13px; margin-top:6px"><strong>${escHtml(b.BOOKING_DATE)}</strong> at <strong>${escHtml((b.START_TIME || '').slice(0,5))}</strong> · ${escHtml(b.OUTLET_NAME)}</div>
          <div style="font-size:12.5px; color:var(--muted); margin-top:3px">${svcs}</div>
          <div style="font-size:12.5px; font-weight:700; margin-top:6px">Total: ₹${Number(b.AMOUNT || 0).toLocaleString('en-IN', { minimumFractionDigits: 2 })}</div>
        </div>`;
    }).join('');
  } catch (e) {
    err.textContent = 'Connection error. Please try again.'; err.style.display = 'block';
  }
}

init();
</script>
</body>
</html>
