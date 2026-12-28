<?php
require_once __DIR__ . '/config/database.php';
$companyName = appName(getDB());
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
  <title><?= htmlspecialchars($companyName) ?> — Staff Attendance</title>
  <meta name="theme-color" id="meta-theme-color" content="#f7f5f0">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <script>
    (function () {
      var t = localStorage.getItem('theme') === 'dark' ? 'dark' : 'light';
      document.documentElement.setAttribute('data-theme', t);
    })();
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    :root {
      --primary: #b8860b;
      --accent: #b8860b;
      --grad: linear-gradient(135deg, #c5a059 0%, #9a6f06 100%);
      --bg: #f7f5f0;
      --surface: #ffffff;
      --surface2: #f1ede4;
      --header-bg: rgba(255, 255, 255, 0.94);
      --text: #18181b;
      --muted: #6b7280;
      --border: #e5dfd3;
      --card-shadow: 0 6px 20px rgba(24, 24, 27, 0.05), 0 1px 3px rgba(24, 24, 27, 0.04);
      --green: #16a34a;
      --red: #dc2626;
      --amber: #d97706;
      --ok-bg: rgba(22, 163, 74, 0.12);
      --ok-text: #15803d;
      --ok-border: rgba(22, 163, 74, 0.30);
      --err-bg: rgba(220, 38, 38, 0.10);
      --err-text: #b91c1c;
      --err-border: rgba(220, 38, 38, 0.28);
      --stat-in: #15803d;
      --stat-late: #b45309;
      --stat-out: #4b5563;
      --b-in-bg: rgba(22, 163, 74, 0.14);
      --b-in-text: #15803d;
      --b-out-bg: rgba(107, 114, 128, 0.16);
      --b-out-text: #374151;
      --b-late-bg: rgba(217, 119, 6, 0.16);
      --b-late-text: #b45309;
    }
    [data-theme="dark"] {
      --accent: #d4af37;
      --bg: #0e1015;
      --surface: #161922;
      --surface2: #1e222d;
      --header-bg: rgba(22, 25, 34, 0.94);
      --text: #f3f4f6;
      --muted: #9ca3af;
      --border: #262a36;
      --card-shadow: none;
      --ok-bg: rgba(22, 163, 74, 0.16);
      --ok-text: #4ade80;
      --ok-border: rgba(22, 163, 74, 0.35);
      --err-bg: rgba(220, 38, 38, 0.16);
      --err-text: #f87171;
      --err-border: rgba(220, 38, 38, 0.35);
      --stat-in: #4ade80;
      --stat-late: #fbbf24;
      --stat-out: #d1d5db;
      --b-in-bg: rgba(22, 163, 74, 0.20);
      --b-in-text: #4ade80;
      --b-out-bg: rgba(156, 163, 175, 0.20);
      --b-out-text: #d1d5db;
      --b-late-bg: rgba(217, 119, 6, 0.22);
      --b-late-text: #fbbf24;
    }
    * { box-sizing: border-box; margin: 0; padding: 0; -webkit-tap-highlight-color: transparent; }
    body {
      font-family: 'Plus Jakarta Sans', -apple-system, sans-serif;
      background: var(--bg);
      color: var(--text);
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      transition: background-color .2s ease, color .2s ease;
    }
    .kiosk-header {
      position: sticky; top: 0; z-index: 40;
      padding: 12px 18px;
      background: var(--header-bg);
      backdrop-filter: blur(10px);
      border-bottom: 1px solid var(--border);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      transition: background-color .2s ease, border-color .2s ease;
    }
    .kiosk-brand { display: flex; align-items: center; gap: 10px; min-width: 0; }
    .kiosk-logo {
      width: 38px; height: 38px; border-radius: 11px; background: var(--grad);
      display: flex; align-items: center; justify-content: center; color: #fff; font-size: 16px; flex-shrink: 0;
    }
    .kiosk-brand h1 { font-family: 'Cormorant Garamond', serif; font-size: 21px; font-weight: 700; line-height: 1.05; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .kiosk-brand p { font-size: 9.5px; color: var(--accent); text-transform: uppercase; letter-spacing: 1.3px; font-weight: 700; }
    .hdr-right { display: flex; align-items: center; gap: 10px; flex-shrink: 0; }
    .kiosk-clock { font-family: 'JetBrains Mono', monospace; font-size: 15px; font-weight: 600; color: var(--accent); background: var(--surface2); padding: 6px 10px; border-radius: 9px; border: 1px solid var(--border); }
    .hdr-link {
      background: var(--surface2); color: var(--text); border: 1px solid var(--border);
      text-decoration: none; padding: 7px 12px; border-radius: 9px; font-size: 12px; font-weight: 600;
      display: inline-flex; align-items: center; gap: 6px; cursor: pointer; font-family: inherit;
      transition: background-color .18s, border-color .18s;
    }
    .theme-btn {
      width: 34px; height: 34px; padding: 0; justify-content: center; flex-shrink: 0;
      color: var(--accent);
    }
    .theme-btn:active { transform: scale(.94); }
    .kiosk-main {
      flex: 1;
      max-width: 1160px;
      width: 100%;
      margin: 0 auto;
      padding: 22px 18px 30px;
      display: grid;
      grid-template-columns: 420px 1fr;
      gap: 20px;
    }
    .card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 18px;
      box-shadow: var(--card-shadow);
      overflow: hidden;
      height: fit-content;
      transition: background-color .2s ease, border-color .2s ease;
    }
    .card-header {
      padding: 14px 18px;
      border-bottom: 1px solid var(--border);
      display: flex;
      align-items: center;
      justify-content: space-between;
      font-weight: 700;
      font-size: 14px;
    }
    .card-body { padding: 18px; }
    .tabs {
      display: flex; gap: 5px; padding: 4px; background: var(--surface2);
      border-radius: 12px; border: 1px solid var(--border); margin-bottom: 16px;
    }
    .tab-btn {
      flex: 1; padding: 10px 8px; border: none; background: transparent; color: var(--muted);
      font-weight: 600; font-size: 13px; border-radius: 9px; cursor: pointer; font-family: inherit;
      display: inline-flex; align-items: center; justify-content: center; gap: 6px;
    }
    .tab-btn.active { background: var(--grad); color: #fff; }
    .form-label { display: block; font-size: 10.5px; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: 0.7px; margin-bottom: 6px; }
    .form-control {
      width: 100%; padding: 13px 14px; border-radius: 12px; border: 1.5px solid var(--border);
      background: var(--surface2); color: var(--text); font-family: inherit; font-size: 16px;
      outline: none; margin-bottom: 14px; transition: border-color .18s;
    }
    .form-control:focus { border-color: var(--accent); }
    .btn-row { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 4px; }
    .btn {
      height: 50px; padding: 0 16px; border-radius: 12px; border: none; font-family: inherit;
      font-weight: 700; font-size: 14.5px; cursor: pointer; display: inline-flex;
      align-items: center; justify-content: center; gap: 8px; transition: transform .12s, opacity .18s;
    }
    .btn:active { transform: scale(.98); }
    .btn:disabled { opacity: .45; cursor: not-allowed; }
    .btn-in { background: var(--green); color: #fff; }
    .btn-out { background: var(--red); color: #fff; }
    .btn-gold { background: var(--grad); color: #fff; width: 100%; }
    .cam-box {
      width: 100%; aspect-ratio: 4/3; background: #090a0d; border-radius: 14px;
      border: 1.5px dashed var(--border); display: flex; align-items: center; justify-content: center;
      overflow: hidden; margin-bottom: 12px;
    }
    .cam-box video { width: 100%; height: 100%; object-fit: cover; }
    .status-banner {
      padding: 13px 14px; border-radius: 12px; font-size: 13.5px; font-weight: 600;
      margin-top: 14px; display: none; text-align: center;
    }
    .status-banner.ok { display: block; background: var(--ok-bg); color: var(--ok-text); border: 1px solid var(--ok-border); }
    .status-banner.err { display: block; background: var(--err-bg); color: var(--err-text); border: 1px solid var(--err-border); }

    /* Staff Attendance Cards (great on both mobile & desktop) */
    .board-stats {
      display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; padding: 12px 16px;
      border-bottom: 1px solid var(--border); background: var(--surface2);
    }
    .bstat { text-align: center; }
    .bstat strong { display: block; font-size: 18px; line-height: 1.1; }
    .bstat span { font-size: 10px; text-transform: uppercase; letter-spacing: .5px; color: var(--muted); font-weight: 700; }
    .staff-list { padding: 12px 16px; display: flex; flex-direction: column; gap: 10px; }
    .staff-row {
      display: flex; align-items: center; justify-content: space-between; gap: 12px;
      padding: 12px; border-radius: 12px; background: var(--surface2); border: 1px solid var(--border);
    }
    .staff-meta { min-width: 0; }
    .staff-name { font-weight: 700; font-size: 14px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .staff-sub { font-size: 11.5px; color: var(--muted); margin-top: 2px; }
    .staff-times { text-align: right; flex-shrink: 0; }
    .staff-times div { font-family: 'JetBrains Mono', monospace; font-size: 11.5px; color: var(--muted); margin-top: 4px; }
    .badge { display: inline-block; padding: 3px 9px; border-radius: 999px; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .3px; }
    .b-in { background: var(--b-in-bg); color: var(--b-in-text); }
    .b-out { background: var(--b-out-bg); color: var(--b-out-text); }
    .b-late { background: var(--b-late-bg); color: var(--b-late-text); }
    .quick-links { display: flex; justify-content: center; gap: 16px; margin-top: 14px; font-size: 12.5px; }
    .quick-links a { color: var(--accent); text-decoration: none; font-weight: 600; }

    /* Mobile Bottom Tab Bar */
    .mob-tabs {
      display: none; position: fixed; bottom: 0; left: 0; right: 0; z-index: 50;
      height: calc(64px + env(safe-area-inset-bottom)); padding-bottom: env(safe-area-inset-bottom);
      background: var(--surface); border-top: 1px solid var(--border);
      align-items: center; justify-content: space-around;
    }
    .mob-tab {
      flex: 1; height: 100%; border: none; background: none; color: var(--muted);
      display: flex; flex-direction: column; align-items: center; justify-content: center;
      gap: 3px; font-size: 11px; font-weight: 600; font-family: inherit; text-decoration: none; cursor: pointer;
    }
    .mob-tab i { font-size: 18px; }
    .mob-tab.active { color: var(--accent); }

    @media (max-width: 900px) {
      .kiosk-main { grid-template-columns: 1fr; padding: 14px 12px calc(84px + env(safe-area-inset-bottom)); gap: 14px; }
      .hdr-link.hide-mob { display: none; }
      .kiosk-clock { font-size: 12.5px; padding: 5px 8px; }
      .mob-tabs { display: flex; }
      .card.mob-hidden { display: none; }
      .quick-links { display: none; }
    }
  </style>
</head>
<body>
  <header class="kiosk-header">
    <div class="kiosk-brand">
      <div class="kiosk-logo"><i class="fas fa-fingerprint"></i></div>
      <div>
        <h1><?= htmlspecialchars($companyName) ?></h1>
        <p>Staff Attendance</p>
      </div>
    </div>
    <div class="hdr-right">
      <div class="kiosk-clock" id="kiosk-clock">--:--</div>
      <button type="button" class="hdr-link theme-btn" id="theme-toggle" onclick="toggleTheme()" aria-label="Toggle light or dark mode" title="Toggle Light / Dark Mode">
        <i class="fas fa-moon" id="theme-icon"></i>
      </button>
      <a href="staff/login.php" class="hdr-link hide-mob"><i class="fas fa-user"></i> Staff Portal</a>
      <a href="login.php" class="hdr-link hide-mob"><i class="fas fa-arrow-left"></i> ERP Login</a>
    </div>
  </header>

  <main class="kiosk-main">
    <!-- CLOCK IN / OUT CARD -->
    <section class="card" id="sec-punch">
      <div class="card-header">
        <span><i class="fas fa-user-clock" style="color:var(--accent); margin-right:6px"></i> Clock In / Out</span>
        <span style="font-size:11.5px; color:var(--muted)"><?= date('d M Y') ?></span>
      </div>
      <div class="card-body">
        <label class="form-label">Select Branch</label>
        <select id="kiosk-outlet" class="form-control" onchange="loadBoard()"></select>

        <div class="tabs">
          <button type="button" class="tab-btn active" onclick="switchMode('pin', this)"><i class="fas fa-key"></i> ID / Mobile</button>
          <button type="button" class="tab-btn" onclick="switchMode('face', this)"><i class="fas fa-camera"></i> Face Scan</button>
        </div>

        <div id="mode-pin">
          <label class="form-label">Employee ID or Mobile Number</label>
          <input type="text" id="k-emp" class="form-control" placeholder="EMP001 or 9811110001" autocomplete="username">
          <label class="form-label">Password</label>
          <input type="password" id="k-pass" class="form-control" placeholder="Enter your password" autocomplete="current-password">
          <div class="btn-row">
            <button type="button" class="btn btn-in" onclick="submitPin('in')"><i class="fas fa-sign-in-alt"></i> Check In</button>
            <button type="button" class="btn btn-out" onclick="submitPin('out')"><i class="fas fa-sign-out-alt"></i> Check Out</button>
          </div>
        </div>

        <div id="mode-face" style="display:none">
          <div class="cam-box" id="cam-box">
            <span style="color:#cbd5e1; font-size:13px"><i class="fas fa-video"></i> Camera ready</span>
          </div>
          <button type="button" class="btn btn-gold" onclick="startFaceScan()"><i class="fas fa-camera"></i> Start Face Scan</button>
          <div class="btn-row" style="margin-top:10px">
            <button type="button" class="btn btn-in" id="face-in" disabled onclick="submitFace('in')"><i class="fas fa-sign-in-alt"></i> Check In</button>
            <button type="button" class="btn btn-out" id="face-out" disabled onclick="submitFace('out')"><i class="fas fa-sign-out-alt"></i> Check Out</button>
          </div>
        </div>

        <div id="kiosk-msg" class="status-banner"></div>

        <div class="quick-links">
          <a href="staff/login.php"><i class="fas fa-user"></i> Staff Portal</a>
          <a href="login.php"><i class="fas fa-lock"></i> ERP Login</a>
        </div>
      </div>
    </section>

    <!-- TODAY'S STAFF BOARD -->
    <section class="card mob-hidden" id="sec-board">
      <div class="card-header">
        <span><i class="fas fa-users" style="color:var(--accent); margin-right:6px"></i> Today's Attendance Board</span>
        <button type="button" class="hdr-link" style="padding:5px 10px" onclick="loadBoard()"><i class="fas fa-arrows-rotate"></i> Refresh</button>
      </div>
      <div class="board-stats">
        <div class="bstat"><strong id="bs-in" style="color:var(--stat-in)">0</strong><span>On Duty</span></div>
        <div class="bstat"><strong id="bs-late" style="color:var(--stat-late)">0</strong><span>Late</span></div>
        <div class="bstat"><strong id="bs-out" style="color:var(--stat-out)">0</strong><span>Out</span></div>
      </div>
      <div class="staff-list" id="staff-list">
        <div style="text-align:center; padding:30px; color:var(--muted)">Loading attendance...</div>
      </div>
    </section>
  </main>

  <!-- Mobile Bottom Navigation -->
  <nav class="mob-tabs">
    <button type="button" class="mob-tab active" id="mt-punch" onclick="showMobTab('punch')">
      <i class="fas fa-fingerprint"></i>
      <span>Clock In/Out</span>
    </button>
    <button type="button" class="mob-tab" id="mt-board" onclick="showMobTab('board')">
      <i class="fas fa-users"></i>
      <span>Today's Board</span>
    </button>
    <a href="staff/login.php" class="mob-tab">
      <i class="fas fa-user"></i>
      <span>Staff App</span>
    </a>
    <a href="login.php" class="mob-tab">
      <i class="fas fa-lock"></i>
      <span>ERP</span>
    </a>
  </nav>

  <script src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script>
  <script>
    const API = '<?= APP_BASE ?>api/attendance/kiosk.php';
    const MODELS_URL = 'https://raw.githubusercontent.com/justadudewhohacks/face-api.js/master/weights';
    let lastDescriptor = null;

    function applyTheme(theme) {
      const dark = theme === 'dark';
      document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light');
      const icon = document.getElementById('theme-icon');
      const btn = document.getElementById('theme-toggle');
      const meta = document.getElementById('meta-theme-color');
      if (icon) icon.className = dark ? 'fas fa-sun' : 'fas fa-moon';
      if (btn) btn.title = dark ? 'Switch to Light Mode' : 'Switch to Dark Mode';
      if (meta) meta.setAttribute('content', dark ? '#0e1015' : '#f7f5f0');
    }

    function toggleTheme() {
      const next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      localStorage.setItem('theme', next);
      applyTheme(next);
    }

    applyTheme(document.documentElement.getAttribute('data-theme') || 'light');

    function tickClock() {
      document.getElementById('kiosk-clock').textContent = new Date().toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit', hour12: true });
    }
    tickClock();
    setInterval(tickClock, 15000);

    function showMobTab(tab) {
      const punch = document.getElementById('sec-punch');
      const board = document.getElementById('sec-board');
      document.getElementById('mt-punch').classList.toggle('active', tab === 'punch');
      document.getElementById('mt-board').classList.toggle('active', tab === 'board');
      punch.classList.toggle('mob-hidden', tab !== 'punch');
      board.classList.toggle('mob-hidden', tab !== 'board');
      if (tab === 'board') loadBoard();
    }

    function switchMode(mode, btn) {
      document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      document.getElementById('mode-pin').style.display = mode === 'pin' ? 'block' : 'none';
      document.getElementById('mode-face').style.display = mode === 'face' ? 'block' : 'none';
    }

    function showMsg(text, ok) {
      const el = document.getElementById('kiosk-msg');
      el.className = 'status-banner ' + (ok ? 'ok' : 'err');
      el.textContent = text;
    }

    function esc(s) { const d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }

    async function loadBoard() {
      const sel = document.getElementById('kiosk-outlet');
      const oid = sel.value || '';
      const res = await fetch(API + (oid ? '?outlet_id=' + oid : ''));
      const d = await res.json();
      if (!d.success) return;

      if (!sel.options.length && d.outlets) {
        sel.innerHTML = d.outlets.map(o => `<option value="${o.OUTLET_ID}">${esc(o.OUTLET_NAME)}</option>`).join('');
      }

      const list = d.today || [];
      document.getElementById('bs-in').textContent = list.filter(r => r.LAST_ACTION === 'in').length;
      document.getElementById('bs-late').textContent = list.filter(r => r.STATUS === 'late').length;
      document.getElementById('bs-out').textContent = list.filter(r => r.LAST_ACTION === 'out').length;

      const wrap = document.getElementById('staff-list');
      if (!list.length) {
        wrap.innerHTML = '<div style="text-align:center; color:var(--muted); padding:28px; font-size:13px">No attendance marked yet today.</div>';
        return;
      }
      wrap.innerHTML = list.map(r => {
        const cls = r.LAST_ACTION === 'in' ? (r.STATUS === 'late' ? 'b-late' : 'b-in') : 'b-out';
        const lbl = r.LAST_ACTION === 'in' ? r.STATUS : 'checked out';
        return `
          <div class="staff-row">
            <div class="staff-meta">
              <div class="staff-name">${esc(r.EMP_NAME)}</div>
              <div class="staff-sub">${esc(r.EMP_CODE)}${r.DESIGNATION ? ' · ' + esc(r.DESIGNATION) : ''}${r.OUTLET_NAME ? ' · ' + esc(r.OUTLET_NAME) : ''}</div>
            </div>
            <div class="staff-times">
              <span class="badge ${cls}">${esc(lbl)}</span>
              <div>In ${r.IN_TIME ? esc(r.IN_TIME.slice(0,5)) : '—'} · Out ${r.OUT_TIME ? esc(r.OUT_TIME.slice(0,5)) : '—'}</div>
            </div>
          </div>`;
      }).join('');
    }

    async function submitPin(action) {
      const emp_code = document.getElementById('k-emp').value.trim();
      const password = document.getElementById('k-pass').value;
      const outlet_id = document.getElementById('kiosk-outlet').value;
      if (!emp_code || !password) { showMsg('Enter Employee ID/Mobile and Password.', false); return; }

      const res = await fetch(API, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action, emp_code, password, outlet_id })
      });
      const d = await res.json();
      showMsg(d.success ? d.message : (d.error || 'Failed'), d.success);
      if (d.success) {
        document.getElementById('k-pass').value = '';
        loadBoard();
      }
    }

    async function startFaceScan() {
      const box = document.getElementById('cam-box');
      try {
        await Promise.all([
          faceapi.nets.tinyFaceDetector.loadFromUri(MODELS_URL),
          faceapi.nets.faceLandmark68Net.loadFromUri(MODELS_URL),
          faceapi.nets.faceRecognitionNet.loadFromUri(MODELS_URL)
        ]);
        const stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' } });
        box.innerHTML = '<video id="k-video" autoplay muted playsinline></video>';
        const video = document.getElementById('k-video');
        video.srcObject = stream;
        const timer = setInterval(async () => {
          const det = await faceapi.detectSingleFace(video, new faceapi.TinyFaceDetectorOptions()).withFaceLandmarks().withFaceDescriptor();
          if (det) {
            lastDescriptor = Array.from(det.descriptor);
            document.getElementById('face-in').disabled = false;
            document.getElementById('face-out').disabled = false;
            showMsg('Face captured! Tap Check In or Check Out.', true);
            clearInterval(timer);
          }
        }, 700);
      } catch (e) {
        showMsg('Camera/Model error: ' + e.message, false);
      }
    }

    async function submitFace(action) {
      if (!lastDescriptor) return;
      const outlet_id = document.getElementById('kiosk-outlet').value;
      const res = await fetch(API, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action, face_descriptor: lastDescriptor, outlet_id })
      });
      const d = await res.json();
      showMsg(d.success ? d.message : (d.error || 'Face not recognized'), d.success);
      if (d.success) loadBoard();
    }

    loadBoard();
  </script>
</body>
</html>
