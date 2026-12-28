<?php
$pageTitle = 'Attendance (HR)';
include dirname(__DIR__, 2) . '/admin/_header.php';
$attOutlets = $pdo->query("SELECT OUTLET_ID, OUTLET_NAME FROM outlets WHERE IS_ACTIVE=1 ORDER BY OUTLET_ID")->fetchAll();
$attIsAdmin = isAdminOrAbove($role);
$attActiveOid = (int)($_SESSION['outlet_id'] ?? 0);
$attDefaultMarkOid = $attActiveOid ?: (int)($attOutlets[0]['OUTLET_ID'] ?? 0);
?>

<style>
.att-hr-grid { display: grid; grid-template-columns: 380px 1fr; gap: 20px; }
.att-stat-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 16px; }
@media (max-width: 960px) {
  .att-hr-grid { grid-template-columns: 1fr; }
  .att-stat-grid { grid-template-columns: repeat(2, 1fr); }
}
</style>

<div class="page-header">
  <div>
    <h1 class="page-title-text">HR Attendance & Face Check-In</h1>
    <p class="page-subtitle">Integrated HR attendance console — or open the mobile-friendly staff link.</p>
  </div>
  <div style="display:flex;gap:8px;flex-wrap:wrap">
    <a href="employees.php" class="btn btn-outline btn-sm">
      <i class="fas fa-user-plus"></i> Enroll Staff Faces
    </a>
    <a href="<?= APP_BASE ?>face_attendance.php" target="_blank" class="btn btn-outline btn-sm">
      <i class="fas fa-face-smile"></i> Face Scan Mobile
    </a>
    <a href="<?= APP_BASE ?>attendance_kiosk.php" target="_blank" class="btn btn-primary btn-sm">
      <i class="fas fa-mobile-screen-button"></i> Mobile Staff Kiosk
    </a>
  </div>
</div>

<div class="att-hr-grid">

<!-- CAMERA PANEL -->
<div class="card" style="height:fit-content">
  <div class="card-header"><span class="card-title">🎥 Face Recognition</span></div>
  <div class="card-body" style="text-align:center">
    <div class="camera-frame" id="cam-frame">
      <i class="fas fa-camera" style="font-size:48px;color:var(--muted)"></i>
    </div>
    <div id="face-status" style="margin-bottom:14px;font-size:14px;color:var(--muted)">
      Camera ready — click Start Scan
    </div>
    <div style="margin-bottom:14px">
      <div style="font-size:11px;color:var(--muted);margin-bottom:4px;text-transform:uppercase;letter-spacing:.5px">Detected Employee</div>
      <div style="font-size:16px;font-weight:700" id="detected-name">—</div>
      <div style="font-size:12px;color:var(--teal)" id="detected-match">—</div>
    </div>
    <div style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap">
      <button class="btn btn-primary btn-sm" id="btn-scan" onclick="startScan()">
        <i class="fas fa-camera"></i> Start Scan
      </button>
      <button class="btn btn-success btn-sm" onclick="markAtt('in')" id="btn-in" disabled>
        <i class="fas fa-sign-in-alt"></i> Check In
      </button>
      <button class="btn btn-danger btn-sm" onclick="markAtt('out')" id="btn-out" disabled>
        <i class="fas fa-sign-out-alt"></i> Check Out
      </button>
    </div>

    <div style="margin-top:20px;border-top:1px solid var(--border);padding-top:16px">
      <div style="font-size:12px;color:var(--muted);margin-bottom:10px">Branch & Manual Override</div>
      <?php if ($attIsAdmin && count($attOutlets) > 1): ?>
      <div class="form-group">
        <label class="form-label">Outlet</label>
        <select class="form-control" id="att-mark-outlet">
          <?php foreach ($attOutlets as $ao): ?>
            <option value="<?= (int)$ao['OUTLET_ID'] ?>" <?= (int)$ao['OUTLET_ID'] === $attDefaultMarkOid ? 'selected' : '' ?>><?= htmlspecialchars($ao['OUTLET_NAME']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php else: ?>
        <input type="hidden" id="att-mark-outlet" value="<?= $attDefaultMarkOid ?>">
      <?php endif; ?>
      <div class="form-group">
        <label class="form-label">Employee Code</label>
        <input class="form-control" id="manual-code" placeholder="e.g. EMP001">
      </div>
      <div style="display:flex;gap:8px">
        <button class="btn btn-outline btn-sm" onclick="manualMark('in')">Manual In</button>
        <button class="btn btn-outline btn-sm" onclick="manualMark('out')">Manual Out</button>
      </div>
    </div>

    <div style="margin-top:16px;font-size:11px;color:var(--muted);line-height:1.8;text-align:left;background:var(--surface2);border-radius:8px;padding:12px">
      <strong style="color:var(--text)">Face-API.js Integration</strong><br>
      • 128-D face embeddings stored in DB<br>
      • Euclidean distance matching<br>
      • Threshold: 0.5 (configurable)<br>
      • Works 100% offline after model load
    </div>
  </div>
</div>

<!-- TODAY'S TABLE -->
<div>
  <div class="att-stat-grid" id="att-stats"></div>
  <div class="card">
    <div class="card-header" style="flex-wrap:wrap;gap:8px">
      <span class="card-title">Today's Attendance — <span id="att-date" style="color:var(--teal)"></span></span>
      <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
        <?php if ($attIsAdmin && count($attOutlets) > 1): ?>
        <select class="form-control" id="att-outlet" style="width:auto;min-width:170px" onchange="loadAttendance()">
          <option value="0" <?= $attActiveOid === 0 ? 'selected' : '' ?>>All Outlets</option>
          <?php foreach ($attOutlets as $ao): ?>
            <option value="<?= (int)$ao['OUTLET_ID'] ?>" <?= (int)$ao['OUTLET_ID'] === $attActiveOid ? 'selected' : '' ?>><?= htmlspecialchars($ao['OUTLET_NAME']) ?></option>
          <?php endforeach; ?>
        </select>
        <?php else: ?>
          <input type="hidden" id="att-outlet" value="<?= $attActiveOid ?: $attDefaultMarkOid ?>">
        <?php endif; ?>
        <input class="form-control" style="max-width:190px" placeholder="🔍 Search…" oninput="filterTable(this.value,'att-tbody')">
        <button class="btn btn-outline btn-sm" onclick="exportAttendance()">
          <i class="fas fa-file-excel"></i> Export
        </button>
      </div>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Employee</th><th>Outlet</th><th>In Time</th><th>Out Time</th><th>Hours</th><th>Status</th><th>Face Match</th></tr></thead>
        <tbody id="att-tbody"></tbody>
      </table>
    </div>
  </div>
</div>
</div>

<!-- Face-api.js -->
<script src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script>
<script>
const MODELS_URL = 'https://raw.githubusercontent.com/justadudewhohacks/face-api.js/master/weights';
const today = new Date().toISOString().split('T')[0];
document.getElementById('att-date').textContent = new Date().toLocaleDateString('en-IN',{day:'numeric',month:'long',year:'numeric'});

let modelsLoaded = false, stream = null, detInterval = null;
let detectedEmpCode = null, detectedMatchPct = null;

async function loadModels() {
  setStatus('Loading face models…', 'scanning');
  try {
    await faceapi.nets.tinyFaceDetector.loadFromUri(MODELS_URL);
    await faceapi.nets.faceLandmark68Net.loadFromUri(MODELS_URL);
    await faceapi.nets.faceRecognitionNet.loadFromUri(MODELS_URL);
    modelsLoaded = true;
    setStatus('Models ready ✅', '');
  } catch(e) {
    setStatus('Model load failed: ' + e.message, '');
    toast('Face models failed to load. Check internet.', 'error');
  }
}

async function startScan() {
  if (!modelsLoaded) await loadModels();
  if (!modelsLoaded) return;

  try {
    stream = await navigator.mediaDevices.getUserMedia({ video: { width:320, height:240, facingMode:'user' } });
  } catch(e) {
    toast('Camera error: ' + e.message, 'error'); return;
  }

  const frame = document.getElementById('cam-frame');
  frame.className = 'camera-frame scanning';
  const video = document.createElement('video');
  video.autoplay = true; video.muted = true; video.playsinline = true;
  video.srcObject = stream;
  video.style.cssText = 'width:100%;height:100%;object-fit:cover;border-radius:50%;transform:scaleX(-1)';
  const scanLine = document.createElement('div');
  scanLine.className = 'scan-line';
  frame.innerHTML = ''; frame.appendChild(video); frame.appendChild(scanLine);

  document.getElementById('btn-scan').disabled = true;
  document.getElementById('btn-in').disabled   = true;
  document.getElementById('btn-out').disabled  = true;
  detectedEmpCode = null; detectedMatchPct = null;
  document.getElementById('detected-name').textContent = 'Scanning…';
  document.getElementById('detected-match').textContent = '';

  setStatus('Scanning… analyzing face features', 'scanning');

  video.addEventListener('play', () => {
    detInterval = setInterval(() => runDetection(video), 1500);
  });
}

async function runDetection(video) {
  const det = await faceapi.detectSingleFace(video, new faceapi.TinyFaceDetectorOptions({ inputSize:320, scoreThreshold:.4 }))
    .withFaceLandmarks().withFaceDescriptor();

  if (!det) { setStatus('No face detected — look at camera', 'scanning'); return; }

  clearInterval(detInterval);

  // Get canvas snapshot
  const canvas = document.createElement('canvas');
  canvas.width = video.videoWidth; canvas.height = video.videoHeight;
  canvas.getContext('2d').drawImage(video, 0, 0);
  const snapshot = canvas.toDataURL('image/jpeg', .7);

  // Send to server for matching
  const d = await apiCall('/api/attendance/index.php', 'POST', {
    action: 'match_only',
    face_descriptor: JSON.stringify(Array.from(det.descriptor)),
    face_snapshot: snapshot
  });

  stopCamera();

  if (d.success || d.emp_code) {
    detectedEmpCode  = d.emp_code;
    detectedMatchPct = d.face_match_pct;
    document.getElementById('detected-name').textContent  = d.emp_name || '—';
    document.getElementById('detected-match').textContent = `✅ ${d.face_match_pct}% match`;
    document.getElementById('cam-frame').className = 'camera-frame success';
    document.getElementById('cam-frame').innerHTML = '<i class="fas fa-check-circle" style="font-size:64px;color:var(--green)"></i>';
    setStatus(`Recognized: ${d.emp_name}`, 'success');
    document.getElementById('btn-in').disabled  = false;
    document.getElementById('btn-out').disabled = false;
    document.getElementById('btn-scan').disabled = false;
    toast(`${d.emp_name} identified (${d.face_match_pct}% confidence)`, 'success');
  } else {
    document.getElementById('cam-frame').className = 'camera-frame fail';
    document.getElementById('cam-frame').innerHTML = '<i class="fas fa-times-circle" style="font-size:64px;color:var(--red)"></i>';
    document.getElementById('detected-name').textContent = 'Not Recognized';
    setStatus('Face not matched — try again or use manual', '');
    document.getElementById('btn-scan').disabled = false;
    toast('Face not recognized. Use manual override.', 'error');
  }
}

function stopCamera() {
  clearInterval(detInterval);
  if (stream) { stream.getTracks().forEach(t => t.stop()); stream = null; }
}

async function markAtt(action) {
  if (!detectedEmpCode) { toast('No face detected. Scan first.', 'error'); return; }
  const outletId = parseInt(document.getElementById('att-mark-outlet')?.value || '0', 10) || null;
  const d = await apiCall('/api/attendance/index.php', 'POST', {
    action, emp_code: detectedEmpCode, face_match_pct: detectedMatchPct,
    outlet_id: outletId
  });
  if (d.success) {
    toast(d.message, 'success');
    loadAttendance();
    resetScan();
  } else toast(d.error, 'error');
}

async function manualMark(action) {
  const code = document.getElementById('manual-code').value.trim().toUpperCase();
  if (!code) { toast('Enter employee code', 'error'); return; }
  const outletId = parseInt(document.getElementById('att-mark-outlet')?.value || '0', 10) || null;
  const d = await apiCall('/api/attendance/index.php', 'POST', {
    action, emp_code: code, outlet_id: outletId
  });
  if (d.success) { toast(d.message, 'success'); loadAttendance(); }
  else toast(d.error, 'error');
}

function exportAttendance() {
  const oid = parseInt(document.getElementById('att-outlet')?.value || '0', 10) || '';
  if (oid && typeof window.exportReport === 'function') {
    window.location.href = `${window.APP_BASE}api/reports/export.php?type=attendance&from=${today}&to=${today}&outlet_id=${oid}`;
  } else {
    exportReport('attendance', today, today);
  }
}

function resetScan() {
  detectedEmpCode = null; detectedMatchPct = null;
  document.getElementById('cam-frame').className = 'camera-frame';
  document.getElementById('cam-frame').innerHTML = '<i class="fas fa-camera" style="font-size:48px;color:var(--muted)"></i>';
  document.getElementById('detected-name').textContent = '—';
  document.getElementById('detected-match').textContent = '—';
  document.getElementById('btn-in').disabled  = true;
  document.getElementById('btn-out').disabled = true;
  setStatus('Camera ready — click Start Scan', '');
}

function setStatus(msg, type) {
  const el = document.getElementById('face-status');
  el.textContent = msg;
  el.style.color = type==='scanning'?'var(--teal)':type==='success'?'var(--green)':'var(--muted)';
}

async function loadAttendance() {
  const oid = document.getElementById('att-outlet')?.value ?? '0';
  const d = await apiCall(`/api/attendance/index.php?date=${today}&from=${today}&to=${today}&outlet_id=${encodeURIComponent(oid)}`);
  if (!d.success) return;
  const s = d.summary || {};
  document.getElementById('att-stats').innerHTML = `
    <div class="stat-card sc-green"><div class="stat-icon si-green">✅</div><div class="stat-label">Present</div><div class="stat-value sv-green">${s.present||0}</div></div>
    <div class="stat-card sc-amber"><div class="stat-icon si-amber">🕐</div><div class="stat-label">Late</div><div class="stat-value sv-amber">${s.late||0}</div></div>
    <div class="stat-card sc-red"><div class="stat-icon si-red">❌</div><div class="stat-label">Checked Out</div><div class="stat-value sv-red">${s.checked_out||0}</div></div>
    <div class="stat-card sc-purple"><div class="stat-icon si-purple">📊</div><div class="stat-label">Absent</div><div class="stat-value sv-purple">${s.absent||0}</div></div>`;

  document.getElementById('att-tbody').innerHTML = d.attendance.length
    ? d.attendance.map(a => `
      <tr data-search="${(a.EMP_NAME+a.EMP_CODE).toLowerCase()}">
        <td><div style="font-weight:600">${a.EMP_NAME}</div><div style="font-size:11px;color:var(--muted)">${a.EMP_CODE}</div></td>
        <td>${a.OUTLET_NAME||'—'}</td>
        <td style="color:var(--green)">${a.IN_TIME||'—'}</td>
        <td style="color:var(--muted)">${a.OUT_TIME||'—'}</td>
        <td>${a.hours_worked||'—'}h</td>
        <td>${statusBadge(a.STATUS)}</td>
        <td style="color:var(--teal)">${a.FACE_MATCH_PCT ? '✅ '+a.FACE_MATCH_PCT+'%' : '—'}</td>
      </tr>`).join('')
    : '<tr><td colspan="7" style="text-align:center;color:var(--muted);padding:24px">No attendance records yet</td></tr>';
}

loadAttendance();
</script>

<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
