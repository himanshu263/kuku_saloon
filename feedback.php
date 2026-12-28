<?php
require_once __DIR__ . '/config/database.php';
$pdo = getDB();
$companyName = appName($pdo);
$outlets = $pdo->query("SELECT OUTLET_ID, OUTLET_NAME FROM outlets WHERE IS_ACTIVE = 1 ORDER BY OUTLET_ID")->fetchAll();
$esc = fn($v): string => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<title>Rate Your Visit — <?= $esc($companyName) ?></title>
<meta name="theme-color" id="meta-theme-color" content="#f7f5f0">
<script>
  (function () {
    var t = localStorage.getItem('theme') === 'dark' ? 'dark' : 'light';
    document.documentElement.setAttribute('data-theme', t);
  })();
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
  :root {
    --primary: #b8860b; --accent: #b8860b;
    --grad: linear-gradient(135deg, #c5a059 0%, #9a6f06 100%);
    --bg: #f7f5f0; --surface: #ffffff; --surface2: #f1ede4;
    --text: #18181b; --muted: #6b7280; --border: #e5dfd3;
    --shadow: 0 10px 28px rgba(24, 24, 27, 0.06);
  }
  [data-theme="dark"] {
    --accent: #d4af37;
    --bg: #0c0e13; --surface: #151821; --surface2: #1d212c;
    --text: #f3f4f6; --muted: #9ca3af; --border: #262b38;
    --shadow: 0 14px 36px rgba(0, 0, 0, 0.45);
  }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    font-family: 'Plus Jakarta Sans', -apple-system, sans-serif;
    background: var(--bg); color: var(--text);
    min-height: 100vh; display: flex; justify-content: center;
    padding: 24px 14px 40px; transition: background-color .2s, color .2s;
  }
  .wrap { max-width: 500px; width: 100%; }
  .top-row { display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px; gap: 10px; }
  .brand h1 { font-family: 'Cormorant Garamond', serif; font-size: 28px; font-weight: 700; line-height: 1.05; }
  .brand p { font-size: 10.5px; color: var(--accent); font-weight: 700; text-transform: uppercase; letter-spacing: 1.4px; }
  .icon-btn {
    width: 36px; height: 36px; border-radius: 10px; border: 1px solid var(--border);
    background: var(--surface); color: var(--accent); display: inline-flex; align-items: center;
    justify-content: center; cursor: pointer; text-decoration: none;
  }
  .tabs {
    display: flex; gap: 5px; padding: 4px; background: var(--surface2);
    border: 1px solid var(--border); border-radius: 12px; margin-bottom: 16px;
  }
  .tab-btn {
    flex: 1; padding: 9px 10px; border: none; border-radius: 9px;
    background: transparent; color: var(--muted); font-family: inherit;
    font-size: 13px; font-weight: 700; cursor: pointer;
  }
  .tab-btn.active { background: var(--grad); color: #fff; }
  .card {
    background: var(--surface); border: 1px solid var(--border);
    border-radius: 18px; padding: 20px; margin-bottom: 14px; box-shadow: var(--shadow);
  }
  .card h3 { font-size: 16px; font-weight: 700; margin-bottom: 2px; }
  .therapist { font-size: 12.5px; color: var(--muted); margin-bottom: 12px; }
  .label { display: block; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .6px; color: var(--muted); margin-bottom: 5px; }
  .input, textarea {
    width: 100%; border: 1.5px solid var(--border); border-radius: 11px;
    padding: 11px 12px; font-size: 14.5px; font-family: inherit;
    background: var(--surface2); color: var(--text); outline: none; margin-bottom: 12px;
  }
  .input:focus, textarea:focus { border-color: var(--accent); }
  textarea { resize: vertical; min-height: 76px; }
  .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
  .stars { display: flex; gap: 8px; margin-bottom: 12px; }
  .star { font-size: 34px; cursor: pointer; color: var(--border); transition: transform .12s, color .15s; user-select: none; line-height: 1; }
  .star:hover { transform: scale(1.1); }
  .star.active { color: #d4af37; }
  .btn {
    width: 100%; padding: 13px; background: var(--grad); color: #fff;
    border: none; border-radius: 12px; font-size: 14.5px; font-weight: 700;
    cursor: pointer; font-family: inherit;
  }
  .btn:disabled { opacity: .5; cursor: not-allowed; }
  .btn-outline { background: var(--surface2); color: var(--text); border: 1px solid var(--border); }
  .msg { text-align: center; padding: 36px 16px; }
  .msg .ok-icon {
    width: 62px; height: 62px; border-radius: 50%; margin: 0 auto 14px;
    background: rgba(22, 163, 74, 0.14); color: #16a34a;
    display: flex; align-items: center; justify-content: center; font-size: 28px;
  }
  .msg h2 { font-size: 20px; margin-bottom: 6px; }
  .msg p { color: var(--muted); font-size: 13.5px; margin-bottom: 18px; }
  .err { color: #dc2626; text-align: center; margin-top: 8px; font-size: 13px; font-weight: 600; }
  .foot-links { display: flex; justify-content: center; gap: 18px; margin-top: 16px; font-size: 12.5px; }
  .foot-links a { color: var(--accent); text-decoration: none; font-weight: 600; }
  @media (max-width: 440px) { .grid-2 { grid-template-columns: 1fr; gap: 0; } }
</style>
</head>
<body>
<div class="wrap">
  <div class="top-row">
    <div class="brand">
      <h1 id="outlet-name"><?= $esc($companyName) ?></h1>
      <p>Rate Your Experience</p>
    </div>
    <div style="display:flex;gap:8px">
      <a href="website.php" class="icon-btn" title="Website"><i class="fas fa-house"></i></a>
      <button type="button" class="icon-btn" id="theme-toggle" onclick="toggleTheme()" title="Light / Dark Mode"><i class="fas fa-moon" id="theme-icon"></i></button>
    </div>
  </div>

  <div id="content"><div class="card" style="text-align:center;color:var(--muted)">Loading…</div></div>

  <div class="foot-links">
    <a href="online_booking.php"><i class="fas fa-calendar-check"></i> Book Appointment</a>
    <a href="support/ticket.php"><i class="fas fa-headset"></i> Support Ticket</a>
  </div>
</div>

<script>
let currentToken = new URLSearchParams(location.search).get('t') || '';
let items = [];
let generalRating = 0;

const OUTLETS = <?= json_encode($outlets, JSON_UNESCAPED_UNICODE) ?>;

function applyTheme(theme) {
  const dark = theme === 'dark';
  document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light');
  document.getElementById('theme-icon').className = dark ? 'fas fa-sun' : 'fas fa-moon';
  document.getElementById('meta-theme-color').setAttribute('content', dark ? '#0c0e13' : '#f7f5f0');
}
function toggleTheme() {
  const next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
  localStorage.setItem('theme', next);
  applyTheme(next);
}
applyTheme(document.documentElement.getAttribute('data-theme') || 'light');

function esc(s) { const d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }

function renderDirectPortal(defaultTab = 'general', notice = '') {
  const content = document.getElementById('content');
  content.innerHTML = `
    <div class="tabs">
      <button type="button" class="tab-btn ${defaultTab === 'general' ? 'active' : ''}" id="ft-gen" onclick="switchFbTab('general')">Share Feedback</button>
      <button type="button" class="tab-btn ${defaultTab === 'bill' ? 'active' : ''}" id="ft-bill" onclick="switchFbTab('bill')">Rate My Bill</button>
    </div>
    ${notice ? `<p class="err" style="margin-bottom:10px">${esc(notice)}</p>` : ''}

    <div id="pane-general" class="card" style="display:${defaultTab === 'general' ? 'block' : 'none'}">
      <label class="label">Overall Rating *</label>
      <div class="stars" id="gen-stars">
        ${[1,2,3,4,5].map(n => `<span class="star" data-val="${n}">&#9733;</span>`).join('')}
      </div>
      ${OUTLETS.length > 1 ? `
      <label class="label">Branch</label>
      <select id="gf-outlet" class="input">
        ${OUTLETS.map(o => `<option value="${o.OUTLET_ID}">${esc(o.OUTLET_NAME)}</option>`).join('')}
      </select>` : (OUTLETS.length ? `<input type="hidden" id="gf-outlet" value="${OUTLETS[0].OUTLET_ID}">` : `<input type="hidden" id="gf-outlet" value="">`)}
      <div class="grid-2">
        <div>
          <label class="label">Your Name (Optional)</label>
          <input id="gf-name" class="input" placeholder="Your name">
        </div>
        <div>
          <label class="label">Mobile (Optional)</label>
          <input id="gf-mobile" class="input" maxlength="10" placeholder="10-digit mobile" oninput="this.value=this.value.replace(/[^0-9]/g,'')">
        </div>
      </div>
      <label class="label">Service / Visit Topic (Optional)</label>
      <input id="gf-service" class="input" placeholder="e.g. Haircut, Facial, Staff, Ambience">
      <label class="label">Your Comments</label>
      <textarea id="gf-comments" placeholder="Tell us what you loved or how we can improve…"></textarea>
      <button type="button" class="btn" id="gf-btn" onclick="submitGeneral()">Submit Feedback</button>
      <p class="err" id="gf-err" style="display:none"></p>
    </div>

    <div id="pane-bill" class="card" style="display:${defaultTab === 'bill' ? 'block' : 'none'}">
      <h3 style="margin-bottom:4px">Find Your Bill to Rate</h3>
      <div class="therapist">Enter the mobile number or invoice number from your receipt to rate each service and stylist.</div>
      <label class="label">Mobile Number or Invoice #</label>
      <input id="fb-lookup-q" class="input" placeholder="e.g. 9876543210 or KUKU-KSM-26-27-0001">
      <button type="button" class="btn" onclick="lookupBill()">Find My Visit</button>
      <p class="err" id="fb-lk-err" style="display:none"></p>
    </div>
  `;

  document.getElementById('gen-stars').addEventListener('click', (e) => {
    const s = e.target.closest('.star');
    if (!s) return;
    generalRating = parseInt(s.dataset.val, 10);
    [...e.currentTarget.children].forEach((el, i) => el.classList.toggle('active', i < generalRating));
  });
}

function switchFbTab(tab) {
  document.getElementById('ft-gen').classList.toggle('active', tab === 'general');
  document.getElementById('ft-bill').classList.toggle('active', tab === 'bill');
  document.getElementById('pane-general').style.display = tab === 'general' ? 'block' : 'none';
  document.getElementById('pane-bill').style.display = tab === 'bill' ? 'block' : 'none';
}

async function lookupBill() {
  const q = document.getElementById('fb-lookup-q').value.trim();
  const errEl = document.getElementById('fb-lk-err');
  errEl.style.display = 'none';
  if (!q) { errEl.textContent = 'Enter your Mobile number or Invoice #.'; errEl.style.display = 'block'; return; }
  const res = await fetch('api/feedback/get.php?q=' + encodeURIComponent(q));
  const d = await res.json();
  if (!d.success) {
    errEl.textContent = d.error || 'No bill found.';
    errEl.style.display = 'block';
    return;
  }
  currentToken = d.token || '';
  renderTokenFeedback(d);
}

async function submitGeneral() {
  const errEl = document.getElementById('gf-err');
  errEl.style.display = 'none';
  if (!generalRating) {
    errEl.textContent = 'Please tap a star rating (1–5).';
    errEl.style.display = 'block';
    return;
  }
  const btn = document.getElementById('gf-btn');
  btn.disabled = true; btn.textContent = 'Submitting…';
  const res = await fetch('api/feedback/submit.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      mode: 'general',
      rating: generalRating,
      outlet_id: document.getElementById('gf-outlet').value || null,
      customer_name: document.getElementById('gf-name').value.trim(),
      mobile: document.getElementById('gf-mobile').value.trim(),
      service_name: document.getElementById('gf-service').value.trim(),
      comments: document.getElementById('gf-comments').value.trim()
    })
  });
  const d = await res.json();
  if (d.success) {
    generalRating = 0;
    document.getElementById('content').innerHTML = `
      <div class="card msg">
        <div class="ok-icon"><i class="fas fa-check"></i></div>
        <h2>Thank you for your feedback!</h2>
        <p>We truly appreciate you sharing your experience with us.</p>
        <button type="button" class="btn btn-outline" onclick="renderDirectPortal('general')">Share Another Review</button>
      </div>`;
  } else {
    errEl.textContent = d.error || 'Could not submit feedback.';
    errEl.style.display = 'block';
    btn.disabled = false; btn.textContent = 'Submit Feedback';
  }
}

function renderTokenFeedback(d) {
  const content = document.getElementById('content');
  document.getElementById('outlet-name').textContent = d.outlet || <?= json_encode($companyName) ?>;
  if (d.submitted) {
    content.innerHTML = `
      <div class="card msg">
        <div class="ok-icon"><i class="fas fa-check"></i></div>
        <h2>Already Rated — Thank You!</h2>
        <p>You have already submitted feedback for invoice ${esc(d.invoice || '')}.</p>
        <button type="button" class="btn btn-outline" onclick="renderDirectPortal('general')">Leave General Feedback</button>
      </div>`;
    return;
  }

  items = d.items || [];
  content.innerHTML = items.map((it, idx) => `
    <div class="card fb-item-card" data-idx="${idx}">
      <h3>${esc(it.service_name)}</h3>
      <div class="therapist">by ${esc(it.therapist_name)}</div>
      <div class="stars" data-idx="${idx}">
        ${[1,2,3,4,5].map(n => `<span class="star" data-val="${n}">&#9733;</span>`).join('')}
      </div>
      <textarea placeholder="Any comments (optional)"></textarea>
    </div>
  `).join('') + `<button type="button" class="btn" id="submit-btn" onclick="submitTokenFeedback()">Submit Feedback</button>
  <p class="err" id="err-msg" style="display:none"></p>`;

  document.querySelectorAll('.stars').forEach(starsEl => {
    starsEl.addEventListener('click', (e) => {
      const star = e.target.closest('.star');
      if (!star) return;
      const val = parseInt(star.dataset.val, 10);
      const idx = parseInt(starsEl.dataset.idx, 10);
      items[idx].rating = val;
      [...starsEl.children].forEach((s, i) => s.classList.toggle('active', i < val));
    });
  });
}

async function submitTokenFeedback() {
  const errMsg = document.getElementById('err-msg');
  const cards = document.querySelectorAll('.fb-item-card');
  const ratings = [...cards].map((card, idx) => ({
    feedback_id: items[idx].feedback_id,
    rating: items[idx].rating || 0,
    comments: card.querySelector('textarea').value
  }));
  if (ratings.some(r => !r.rating)) {
    errMsg.textContent = 'Please rate every service before submitting.';
    errMsg.style.display = 'block';
    return;
  }
  const btn = document.getElementById('submit-btn');
  btn.disabled = true; btn.textContent = 'Submitting…';
  const res = await fetch('api/feedback/submit.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ token: currentToken, ratings })
  });
  const d = await res.json();
  if (d.success) {
    document.getElementById('content').innerHTML = `
      <div class="card msg">
        <div class="ok-icon"><i class="fas fa-check"></i></div>
        <h2>Thank you!</h2>
        <p>Your visit feedback has been recorded.</p>
        <a href="website.php" class="btn btn-outline" style="display:inline-block;text-decoration:none">Back to Website</a>
      </div>`;
  } else {
    errMsg.textContent = d.error || 'Something went wrong.';
    errMsg.style.display = 'block';
    btn.disabled = false; btn.textContent = 'Submit Feedback';
  }
}

async function init() {
  if (!currentToken) {
    renderDirectPortal('general');
    return;
  }
  const res = await fetch('api/feedback/get.php?t=' + encodeURIComponent(currentToken));
  const d = await res.json();
  if (!d.success) {
    renderDirectPortal('general', 'That feedback link was invalid or expired — you can share feedback below or look up your bill.');
    return;
  }
  renderTokenFeedback(d);
}
init();
</script>
</body>
</html>
