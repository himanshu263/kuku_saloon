<?php
require_once __DIR__ . '/config/database.php';
$companyName = appName(getDB());
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
  <title><?= htmlspecialchars($companyName) ?> — Face Attendance</title>
  <meta name="theme-color" id="meta-theme-color" content="#f7f5f0">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="default">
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
      --accent: #b8860b;
      --accent-soft: rgba(184, 134, 11, 0.14);
      --grad: linear-gradient(135deg, #c5a059 0%, #9a6f06 100%);
      --bg: #f7f5f0;
      --surface: #ffffff;
      --surface2: #f1ede4;
      --text: #18181b;
      --muted: #6b7280;
      --border: #e5dfd3;
      --shadow: 0 12px 32px rgba(24, 24, 27, 0.08);
      --green: #16a34a;
      --green-bg: rgba(22, 163, 74, 0.13);
      --green-text: #15803d;
      --red: #dc2626;
      --red-bg: rgba(220, 38, 38, 0.11);
      --red-text: #b91c1c;
    }
    [data-theme="dark"] {
      --accent: #d4af37;
      --accent-soft: rgba(212, 175, 55, 0.16);
      --bg: #0c0e13;
      --surface: #151821;
      --surface2: #1d212c;
      --text: #f3f4f6;
      --muted: #9ca3af;
      --border: #262b38;
      --shadow: 0 16px 40px rgba(0, 0, 0, 0.45);
      --green-bg: rgba(22, 163, 74, 0.18);
      --green-text: #4ade80;
      --red-bg: rgba(220, 38, 38, 0.18);
      --red-text: #f87171;
    }

    * { box-sizing: border-box; margin: 0; padding: 0; -webkit-tap-highlight-color: transparent; }

    body {
      font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
      background: var(--bg);
      color: var(--text);
      min-height: 100dvh;
      display: flex;
      justify-content: center;
      transition: background-color .2s ease, color .2s ease;
    }

    .phone-shell {
      width: 100%;
      max-width: 460px;
      min-height: 100dvh;
      display: flex;
      flex-direction: column;
      padding: env(safe-area-inset-top) 0 env(safe-area-inset-bottom);
    }

    /* Top Header */
    .fa-header {
      padding: 14px 16px 10px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
    }
    .brand { display: flex; align-items: center; gap: 10px; min-width: 0; }
    .brand-icon {
      width: 38px; height: 38px; border-radius: 12px; background: var(--grad);
      color: #fff; display: flex; align-items: center; justify-content: center;
      font-size: 16px; flex-shrink: 0; box-shadow: 0 4px 14px rgba(184, 134, 11, 0.30);
    }
    .brand-txt h1 {
      font-family: 'Cormorant Garamond', serif; font-size: 21px; font-weight: 700; line-height: 1.05;
      white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .brand-txt p {
      font-size: 9.5px; color: var(--accent); font-weight: 700;
      text-transform: uppercase; letter-spacing: 1.3px;
    }
    .hdr-actions { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
    .clock-pill {
      font-family: 'JetBrains Mono', monospace; font-size: 12px; font-weight: 600;
      color: var(--accent); background: var(--surface); border: 1px solid var(--border);
      padding: 6px 10px; border-radius: 999px;
    }
    .icon-btn {
      width: 34px; height: 34px; border-radius: 10px; border: 1px solid var(--border);
      background: var(--surface); color: var(--accent); display: inline-flex;
      align-items: center; justify-content: center; cursor: pointer; font-size: 14px;
    }
    .icon-btn:active { transform: scale(.93); }

    /* Branch Picker */
    .branch-bar { padding: 4px 16px 12px; }
    .branch-wrap {
      position: relative; display: flex; align-items: center;
      background: var(--surface); border: 1px solid var(--border); border-radius: 12px;
      padding: 0 12px; height: 42px;
    }
    .branch-wrap i { color: var(--accent); font-size: 13px; margin-right: 8px; }
    .branch-select {
      flex: 1; border: none; background: transparent; color: var(--text);
      font-family: inherit; font-size: 14px; font-weight: 600; outline: none;
      appearance: none; -webkit-appearance: none; padding-right: 20px;
    }
    .branch-select option { background: var(--surface); color: var(--text); }
    .branch-wrap .chev { position: absolute; right: 12px; pointer-events: none; margin: 0; color: var(--muted); font-size: 11px; }

    /* Main Scanner Card */
    .stage {
      flex: 1;
      margin: 0 14px;
      padding: 20px 18px 18px;
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 24px;
      box-shadow: var(--shadow);
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      transition: background-color .2s ease, border-color .2s ease;
    }

    .date-line {
      font-size: 11px; font-weight: 700; text-transform: uppercase;
      letter-spacing: 1px; color: var(--muted);
    }

    /* Oval Camera Ring */
    .face-ring-outer {
      position: relative;
      width: min(74vw, 270px);
      aspect-ratio: 4 / 5;
      border-radius: 50%;
      padding: 6px;
      background: var(--border);
      display: flex;
      align-items: center;
      justify-content: center;
      transition: background-color .25s ease, box-shadow .25s ease;
    }
    .face-ring-outer.scanning {
      background: linear-gradient(135deg, #f5d376, var(--accent), #9a6f06);
      animation: pulseRing 1.8s ease-in-out infinite;
    }
    .face-ring-outer.matched {
      background: var(--green);
      box-shadow: 0 0 28px var(--green-bg);
    }
    .face-ring-outer.error {
      background: var(--red);
      box-shadow: 0 0 28px var(--red-bg);
    }
    @keyframes pulseRing {
      0%, 100% { box-shadow: 0 0 0 0 rgba(212, 175, 55, 0.35); }
      50% { box-shadow: 0 0 0 10px rgba(212, 175, 55, 0.08), 0 0 28px rgba(212, 175, 55, 0.30); }
    }

    .cam-viewport {
      position: relative;
      width: 100%;
      height: 100%;
      border-radius: 50%;
      overflow: hidden;
      background: #10131a;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      color: #cbd5e1;
      text-align: center;
      padding: 20px;
    }
    .cam-viewport video {
      position: absolute;
      inset: 0;
      width: 100%;
      height: 100%;
      object-fit: cover;
    }
    .cam-viewport video.mirrored { transform: scaleX(-1); }

    .scan-line {
      display: none;
      position: absolute;
      left: 8%; right: 8%;
      height: 2.5px;
      background: linear-gradient(90deg, transparent, #f5d376, transparent);
      box-shadow: 0 0 12px #d4af37;
      animation: scanMove 2s ease-in-out infinite;
      z-index: 3;
    }
    .face-ring-outer.scanning .scan-line { display: block; }
    @keyframes scanMove {
      0%, 100% { top: 14%; opacity: .35; }
      50% { top: 84%; opacity: 1; }
    }

    .cam-flip {
      position: absolute;
      bottom: 14px;
      right: 50%;
      transform: translateX(50%);
      z-index: 4;
      background: rgba(15, 18, 25, 0.72);
      color: #fff;
      border: 1px solid rgba(255, 255, 255, 0.22);
      backdrop-filter: blur(6px);
      border-radius: 999px;
      padding: 6px 12px;
      font-size: 11px;
      font-weight: 600;
      display: none;
      align-items: center;
      gap: 5px;
      cursor: pointer;
      font-family: inherit;
    }
    .cam-flip.show { display: inline-flex; }

    .placeholder-icon { font-size: 46px; color: #d4af37; opacity: .9; margin-bottom: 10px; }
    .placeholder-title { font-size: 14px; font-weight: 700; color: #f3f4f6; }
    .placeholder-sub { font-size: 11.5px; color: #9ca3af; margin-top: 4px; line-height: 1.4; }

    /* Status & Match Card */
    .status-box {
      width: 100%;
      text-align: center;
      min-height: 62px;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 4px;
    }
    .status-pill {
      display: inline-flex; align-items: center; gap: 6px;
      padding: 5px 12px; border-radius: 999px;
      font-size: 12px; font-weight: 700;
      background: var(--surface2); color: var(--muted);
    }
    .status-pill.ok { background: var(--green-bg); color: var(--green-text); }
    .status-pill.err { background: var(--red-bg); color: var(--red-text); }
    .status-pill.gold { background: var(--accent-soft); color: var(--accent); }
    .emp-name { font-size: 19px; font-weight: 700; letter-spacing: -0.2px; }
    .emp-sub { font-size: 12px; color: var(--muted); }

    /* Big Thumb Controls */
    .controls { width: 100%; display: flex; flex-direction: column; gap: 10px; }
    .btn {
      width: 100%; height: 52px; border-radius: 14px; border: none;
      font-family: inherit; font-size: 15px; font-weight: 700;
      display: inline-flex; align-items: center; justify-content: center; gap: 8px;
      cursor: pointer; transition: transform .12s, opacity .18s;
    }
    .btn:active { transform: scale(.98); }
    .btn:disabled { opacity: .38; cursor: not-allowed; }
    .btn-scan { background: var(--grad); color: #fff; box-shadow: 0 6px 18px rgba(184, 134, 11, 0.28); }
    .btn-row { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    .btn-in { background: var(--green); color: #fff; }
    .btn-out { background: var(--red); color: #fff; }
    .btn-outline {
      background: var(--surface2); color: var(--text); border: 1px solid var(--border);
      height: 44px; font-size: 13px;
    }
    .btn.recommended {
      box-shadow: 0 0 0 3px var(--accent-soft), 0 8px 20px rgba(22, 163, 74, 0.25);
    }

    /* Footer Links */
    .fa-footer {
      padding: 14px 16px 18px;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 18px;
      font-size: 12.5px;
      flex-wrap: wrap;
    }
    .fa-footer a {
      color: var(--accent); text-decoration: none; font-weight: 600;
      display: inline-flex; align-items: center; gap: 5px;
    }
    .fa-footer a.subtle { color: var(--muted); }

    /* Feedback banner */
    .result-banner {
      display: none; width: 100%; padding: 12px 14px; border-radius: 14px;
      font-size: 13.5px; font-weight: 700; text-align: center;
    }
    .result-banner.ok { display: block; background: var(--green-bg); color: var(--green-text); border: 1px solid rgba(22, 163, 74, 0.28); }
    .result-banner.err { display: block; background: var(--red-bg); color: var(--red-text); border: 1px solid rgba(220, 38, 38, 0.28); }

    @media (min-width: 520px) {
      .phone-shell { padding: 18px 0; justify-content: center; }
      .stage { flex: 0 0 auto; min-height: 540px; }
    }
  </style>
</head>
<body>
  <div class="phone-shell">
    <header class="fa-header">
      <div class="brand">
        <div class="brand-icon"><i class="fas fa-face-smile"></i></div>
        <div class="brand-txt">
          <h1><?= htmlspecialchars($companyName) ?></h1>
          <p>Face Attendance</p>
        </div>
      </div>
      <div class="hdr-actions">
        <div class="clock-pill" id="fa-clock">--:--</div>
        <button type="button" class="icon-btn" id="theme-toggle" onclick="toggleTheme()" aria-label="Toggle light or dark mode" title="Light / Dark Mode">
          <i class="fas fa-moon" id="theme-icon"></i>
        </button>
      </div>
    </header>

    <div class="branch-bar">
      <div class="branch-wrap">
        <i class="fas fa-location-dot"></i>
        <select id="fa-outlet" class="branch-select" aria-label="Select Branch"></select>
        <i class="fas fa-chevron-down chev"></i>
      </div>
    </div>

    <main class="stage">
      <div class="date-line"><?= date('l, d M Y') ?></div>

      <div class="face-ring-outer" id="face-ring">
        <div class="cam-viewport" id="cam-viewport">
          <div id="cam-placeholder">
            <div class="placeholder-icon"><i class="fas fa-camera"></i></div>
            <div class="placeholder-title">Ready to Scan</div>
            <div class="placeholder-sub">Look straight into the camera in good lighting</div>
          </div>
          <div class="scan-line"></div>
          <button type="button" class="cam-flip" id="btn-flip" onclick="flipCamera()">
            <i class="fas fa-rotate"></i> Flip
          </button>
        </div>
      </div>

      <div class="status-box">
        <span class="status-pill" id="status-pill"><i class="fas fa-circle-info"></i> Tap below to start face scan</span>
        <div class="emp-name" id="emp-name" style="display:none"></div>
        <div class="emp-sub" id="emp-sub" style="display:none"></div>
      </div>

      <div id="result-banner" class="result-banner"></div>

      <div class="controls">
        <button type="button" class="btn btn-scan" id="btn-scan" onclick="startScan()">
          <i class="fas fa-camera"></i> Start Face Scan
        </button>
        <div class="btn-row">
          <button type="button" class="btn btn-in" id="btn-in" disabled onclick="submitPunch('in')">
            <i class="fas fa-right-to-bracket"></i> Check In
          </button>
          <button type="button" class="btn btn-out" id="btn-out" disabled onclick="submitPunch('out')">
            <i class="fas fa-right-from-bracket"></i> Check Out
          </button>
        </div>
      </div>
    </main>

    <footer class="fa-footer">
      <a href="attendance_kiosk.php"><i class="fas fa-keyboard"></i> Use ID / Mobile</a>
      <a href="staff/login.php" class="subtle"><i class="fas fa-user"></i> Staff App</a>
      <a href="login.php" class="subtle"><i class="fas fa-lock"></i> ERP</a>
    </footer>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script>
  <script>
    const API = '<?= APP_BASE ?>api/attendance/kiosk.php';
    const MODELS_URL = 'https://raw.githubusercontent.com/justadudewhohacks/face-api.js/master/weights';

    let modelsLoaded = false;
    let stream = null;
    let detTimer = null;
    let facingMode = 'user';
    let lastDescriptor = null;
    let busy = false;

    function applyTheme(theme) {
      const dark = theme === 'dark';
      document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light');
      const icon = document.getElementById('theme-icon');
      const btn = document.getElementById('theme-toggle');
      const meta = document.getElementById('meta-theme-color');
      if (icon) icon.className = dark ? 'fas fa-sun' : 'fas fa-moon';
      if (btn) btn.title = dark ? 'Switch to Light Mode' : 'Switch to Dark Mode';
      if (meta) meta.setAttribute('content', dark ? '#0c0e13' : '#f7f5f0');
    }
    function toggleTheme() {
      const next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      localStorage.setItem('theme', next);
      applyTheme(next);
    }
    applyTheme(document.documentElement.getAttribute('data-theme') || 'light');

    function tickClock() {
      document.getElementById('fa-clock').textContent = new Date().toLocaleTimeString('en-IN', {
        hour: '2-digit', minute: '2-digit', hour12: true
      });
    }
    tickClock();
    setInterval(tickClock, 15000);

    function setPill(text, cls = '', icon = 'fa-circle-info') {
      const el = document.getElementById('status-pill');
      el.className = 'status-pill ' + cls;
      el.innerHTML = `<i class="fas ${icon}"></i> `;
      el.appendChild(document.createTextNode(text));
    }

    function showResult(text, ok) {
      const el = document.getElementById('result-banner');
      el.className = 'result-banner ' + (ok ? 'ok' : 'err');
      el.textContent = text;
    }

    function clearResult() {
      const el = document.getElementById('result-banner');
      el.className = 'result-banner';
      el.textContent = '';
    }

    function esc(s) {
      const d = document.createElement('div');
      d.textContent = s == null ? '' : String(s);
      return d.innerHTML;
    }

    async function loadOutlets() {
      try {
        const res = await fetch(API);
        const d = await res.json();
        if (!d.success || !d.outlets) return;
        const sel = document.getElementById('fa-outlet');
        sel.innerHTML = d.outlets.map(o => `<option value="${o.OUTLET_ID}">${esc(o.OUTLET_NAME)}</option>`).join('');
      } catch (e) {}
    }

    function stopCamera() {
      if (detTimer) { clearInterval(detTimer); detTimer = null; }
      if (stream) { stream.getTracks().forEach(t => t.stop()); stream = null; }
      document.getElementById('btn-flip').classList.remove('show');
    }

    async function loadModels() {
      if (modelsLoaded) return true;
      setPill('Loading face recognition...', 'gold', 'fa-spinner fa-spin');
      await Promise.all([
        faceapi.nets.tinyFaceDetector.loadFromUri(MODELS_URL),
        faceapi.nets.faceLandmark68Net.loadFromUri(MODELS_URL),
        faceapi.nets.faceRecognitionNet.loadFromUri(MODELS_URL)
      ]);
      modelsLoaded = true;
      return true;
    }

    function resetEmployeeCard() {
      document.getElementById('emp-name').style.display = 'none';
      document.getElementById('emp-sub').style.display = 'none';
      const btnIn = document.getElementById('btn-in');
      const btnOut = document.getElementById('btn-out');
      btnIn.disabled = true;
      btnOut.disabled = true;
      btnIn.classList.remove('recommended');
      btnOut.classList.remove('recommended');
      lastDescriptor = null;
    }

    async function startScan() {
      if (busy) return;
      clearResult();
      resetEmployeeCard();
      stopCamera();

      const ring = document.getElementById('face-ring');
      const btnScan = document.getElementById('btn-scan');
      btnScan.disabled = true;
      ring.className = 'face-ring-outer';

      try {
        await loadModels();
        setPill('Opening camera...', 'gold', 'fa-camera');
        stream = await navigator.mediaDevices.getUserMedia({
          video: { facingMode, width: { ideal: 640 }, height: { ideal: 640 } },
          audio: false
        });
      } catch (e) {
        btnScan.disabled = false;
        ring.className = 'face-ring-outer error';
        setPill('Camera unavailable — allow permission', 'err', 'fa-triangle-exclamation');
        showResult('Camera or model error: ' + e.message, false);
        return;
      }

      const vp = document.getElementById('cam-viewport');
      const existingVid = vp.querySelector('video');
      if (existingVid) existingVid.remove();
      document.getElementById('cam-placeholder').style.display = 'none';

      const video = document.createElement('video');
      video.autoplay = true;
      video.muted = true;
      video.playsInline = true;
      video.srcObject = stream;
      if (facingMode === 'user') video.className = 'mirrored';
      vp.insertBefore(video, vp.firstChild);

      document.getElementById('btn-flip').classList.add('show');
      ring.className = 'face-ring-outer scanning';
      setPill('Hold steady — scanning face...', 'gold', 'fa-expand');
      btnScan.innerHTML = '<i class="fas fa-rotate-right"></i> Scan Again';
      btnScan.disabled = false;

      video.addEventListener('play', () => {
        detTimer = setInterval(() => detectLoop(video), 700);
      }, { once: true });
    }

    async function flipCamera() {
      facingMode = facingMode === 'user' ? 'environment' : 'user';
      await startScan();
    }

    async function detectLoop(video) {
      if (busy || !stream) return;
      if (video.readyState < 2) return;

      const det = await faceapi
        .detectSingleFace(video, new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.45 }))
        .withFaceLandmarks()
        .withFaceDescriptor();

      if (!det) return;

      busy = true;
      clearInterval(detTimer);
      detTimer = null;
      const descriptor = Array.from(det.descriptor);
      setPill('Verifying face...', 'gold', 'fa-spinner fa-spin');

      try {
        const res = await fetch(API, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            action: 'match_only',
            face_descriptor: descriptor,
            outlet_id: document.getElementById('fa-outlet').value
          })
        });
        const d = await res.json();
        stopCamera();
        const ring = document.getElementById('face-ring');

        if (d.success && d.emp_name) {
          lastDescriptor = descriptor;
          if (navigator.vibrate) navigator.vibrate(70);
          ring.className = 'face-ring-outer matched';
          setPill(`${d.match_pct}% Match Verified`, 'ok', 'fa-circle-check');

          const nameEl = document.getElementById('emp-name');
          const subEl = document.getElementById('emp-sub');
          nameEl.textContent = d.emp_name;
          nameEl.style.display = 'block';
          subEl.textContent = (d.designation ? d.designation + ' · ' : '') +
            (d.is_checked_in ? `Checked in at ${String(d.in_time || '').slice(0, 5)}` : 'Ready to check in');
          subEl.style.display = 'block';

          const btnIn = document.getElementById('btn-in');
          const btnOut = document.getElementById('btn-out');
          btnIn.disabled = !!d.is_checked_in;
          btnOut.disabled = !d.is_checked_in;
          if (d.is_checked_in) btnOut.classList.add('recommended');
          else btnIn.classList.add('recommended');
        } else {
          ring.className = 'face-ring-outer error';
          setPill('Face not recognized', 'err', 'fa-circle-xmark');
          showResult(d.error || 'Try better lighting or use ID / Mobile.', false);
          showPlaceholder('Not Recognized', 'Tap "Scan Again" or use ID / Mobile below', 'fa-user-xmark');
        }
      } catch (e) {
        stopCamera();
        document.getElementById('face-ring').className = 'face-ring-outer error';
        setPill('Network error', 'err', 'fa-wifi');
        showResult('Could not reach server. Please retry.', false);
      } finally {
        busy = false;
      }
    }

    function showPlaceholder(title, sub, icon = 'fa-camera') {
      const vp = document.getElementById('cam-viewport');
      const vid = vp.querySelector('video');
      if (vid) vid.remove();
      const ph = document.getElementById('cam-placeholder');
      ph.style.display = 'block';
      ph.innerHTML = `
        <div class="placeholder-icon"><i class="fas ${icon}"></i></div>
        <div class="placeholder-title">${esc(title)}</div>
        <div class="placeholder-sub">${esc(sub)}</div>
      `;
    }

    async function submitPunch(action) {
      if (!lastDescriptor || busy) return;
      busy = true;
      const btnIn = document.getElementById('btn-in');
      const btnOut = document.getElementById('btn-out');
      btnIn.disabled = true;
      btnOut.disabled = true;

      try {
        const res = await fetch(API, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            action,
            face_descriptor: lastDescriptor,
            outlet_id: document.getElementById('fa-outlet').value
          })
        });
        const d = await res.json();
        if (d.success) {
          if (navigator.vibrate) navigator.vibrate([60, 40, 60]);
          showResult(d.message, true);
          setPill(action === 'in' ? 'Checked In!' : 'Checked Out!', 'ok', 'fa-circle-check');
          showPlaceholder('Attendance Saved', d.message, 'fa-circle-check');
          lastDescriptor = null;
          document.getElementById('btn-in').classList.remove('recommended');
          document.getElementById('btn-out').classList.remove('recommended');
        } else {
          showResult(d.error || 'Could not mark attendance', false);
          document.getElementById('face-ring').className = 'face-ring-outer error';
        }
      } catch (e) {
        showResult('Network error while saving attendance.', false);
      } finally {
        busy = false;
      }
    }

    loadOutlets();
  </script>
</body>
</html>
