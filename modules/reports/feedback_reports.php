<?php
$pageTitle = 'Feedback Dashboard';
include dirname(__DIR__, 2) . '/admin/_header.php';
$fbOutlets = $pdo->query("SELECT OUTLET_ID, OUTLET_NAME FROM outlets WHERE IS_ACTIVE=1 ORDER BY OUTLET_ID")->fetchAll();
$fbIsAdmin = isAdminOrAbove($role);
$fbActiveOid = (int)($_SESSION['outlet_id'] ?? 0);
?>

<style>
.fb-kpis { display: grid; grid-template-columns: repeat(5, 1fr); gap: 12px; margin-bottom: 16px; }
.fb-kpi { padding: 14px 16px; display: flex; flex-direction: column; gap: 3px; }
.fb-kpi .lbl { font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; color: var(--muted); }
.fb-kpi .val { font-size: 24px; font-weight: 800; line-height: 1.1; }
.fb-kpi .sub { font-size: 11px; color: var(--muted); }

.fb-insights { display: grid; grid-template-columns: 1fr 1.25fr; gap: 16px; margin-bottom: 16px; }
.dist-row {
  display: grid; grid-template-columns: 44px 1fr 56px; align-items: center; gap: 10px;
  padding: 6px 8px; border-radius: 8px; cursor: pointer; transition: background-color .14s;
}
.dist-row:hover { background: var(--surface2); }
.dist-track { height: 10px; border-radius: 999px; background: var(--surface2); overflow: hidden; }
.dist-fill { height: 100%; border-radius: 999px; transition: width .35s ease; }

.fb-tabs { display: inline-flex; gap: 4px; padding: 3px; background: var(--surface2); border: 1px solid var(--border); border-radius: 9px; }
.fb-tab { padding: 6px 13px; border: none; border-radius: 7px; background: transparent; color: var(--muted); font-family: inherit; font-size: 12px; font-weight: 700; cursor: pointer; }
.fb-tab.active { background: var(--primary); color: #fff; }
.star-pills { display: flex; gap: 5px; flex-wrap: wrap; }
.star-pill {
  padding: 4px 10px; border-radius: 999px; border: 1px solid var(--border);
  background: var(--surface2); color: var(--text); font-size: 11px; font-weight: 700; cursor: pointer;
}
.star-pill.active { background: var(--primary); color: #fff; border-color: var(--primary); }
.rank-badge {
  width: 24px; height: 24px; border-radius: 50%; display: inline-flex; align-items: center;
  justify-content: center; font-size: 11px; font-weight: 800; background: var(--surface2); color: var(--muted);
}
.rank-1 { background: rgba(212, 175, 55, 0.22); color: #9a6f06; }
.rank-2 { background: rgba(148, 163, 184, 0.25); color: #475569; }
.rank-3 { background: rgba(180, 83, 9, 0.16); color: #b45309; }

@media (max-width: 1100px) { .fb-kpis { grid-template-columns: repeat(3, 1fr); } .fb-insights { grid-template-columns: 1fr; } }
@media (max-width: 640px) { .fb-kpis { grid-template-columns: repeat(2, 1fr); } }
</style>

<div class="page-header">
  <div>
    <h1 class="page-title-text">Customer Feedback Dashboard</h1>
    <p class="page-subtitle">Track guest satisfaction, star distribution, staff ratings, and low-rating alerts.</p>
  </div>
  <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
    <a href="<?= APP_BASE ?>feedback.php" target="_blank" class="btn btn-outline btn-sm">
      <i class="fas fa-star"></i> Feedback Form
    </a>
    <?php if ($fbIsAdmin && count($fbOutlets) > 1): ?>
      <select class="form-control" id="fb-outlet" style="width:auto;min-width:160px" onchange="load()">
        <option value="0" <?= $fbActiveOid === 0 ? 'selected' : '' ?>>All Outlets</option>
        <?php foreach ($fbOutlets as $fo): ?>
          <option value="<?= (int)$fo['OUTLET_ID'] ?>" <?= (int)$fo['OUTLET_ID'] === $fbActiveOid ? 'selected' : '' ?>><?= htmlspecialchars($fo['OUTLET_NAME']) ?></option>
        <?php endforeach; ?>
      </select>
    <?php else: ?>
      <input type="hidden" id="fb-outlet" value="<?= $fbActiveOid ?>">
    <?php endif; ?>
    <input type="date" id="from-date" class="form-control" style="width:auto" value="<?= date('Y-m-01') ?>">
    <input type="date" id="to-date" class="form-control" style="width:auto" value="<?= date('Y-m-d') ?>">
    <button class="btn btn-outline btn-sm" onclick="setRange(30)">30d</button>
    <button class="btn btn-outline btn-sm" onclick="setRange(365)">All</button>
    <button class="btn btn-primary btn-sm" onclick="load()"><i class="fas fa-sync"></i> Filter</button>
  </div>
</div>

<!-- KPI Strip -->
<div class="fb-kpis">
  <div class="card fb-kpi" style="border-left:4px solid var(--primary)">
    <span class="lbl">Average Rating</span>
    <span class="val" id="k-avg" style="color:var(--primary)">—</span>
    <span class="sub" id="k-avg-stars">Out of 5.0</span>
  </div>
  <div class="card fb-kpi" style="border-left:4px solid var(--teal)">
    <span class="lbl">Total Reviews</span>
    <span class="val" id="k-total" style="color:var(--teal)">—</span>
    <span class="sub" id="k-comments">With comments</span>
  </div>
  <div class="card fb-kpi" style="border-left:4px solid var(--green)">
    <span class="lbl">Happy (4–5★)</span>
    <span class="val" id="k-pos" style="color:var(--green)">—</span>
    <span class="sub" id="k-pos-cnt">Positive reviews</span>
  </div>
  <div class="card fb-kpi" style="border-left:4px solid var(--amber)">
    <span class="lbl">Neutral (3★)</span>
    <span class="val" id="k-neu" style="color:var(--amber)">—</span>
    <span class="sub">Room to delight</span>
  </div>
  <div class="card fb-kpi" style="border-left:4px solid var(--red)">
    <span class="lbl">Needs Action (≤2★)</span>
    <span class="val" id="k-low" style="color:var(--red)">—</span>
    <span class="sub">Follow up quickly</span>
  </div>
</div>

<!-- Insights Row -->
<div class="fb-insights">
  <div class="card">
    <div class="card-header"><span class="card-title"><i class="fas fa-chart-bar" style="color:var(--primary)"></i> Rating Distribution</span><span style="font-size:11px;color:var(--muted)">Click bar to filter</span></div>
    <div class="card-body" id="dist-box" style="display:flex;flex-direction:column;gap:4px"></div>
  </div>
  <div class="card">
    <div class="card-header"><span class="card-title"><i class="fas fa-trophy" style="color:var(--primary)"></i> Staff Leaderboard</span></div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>#</th><th>Staff Member</th><th>Reviews</th><th>Avg Rating</th><th>≤2★</th></tr></thead>
        <tbody id="leader-tbody"></tbody>
      </table>
    </div>
  </div>
</div>

<!-- Detailed Reviews & Breakdown -->
<div class="card">
  <div class="card-header" style="flex-wrap:wrap;gap:10px">
    <div class="fb-tabs">
      <button type="button" class="fb-tab active" id="ft-recent" onclick="switchFbTab('recent')">Recent Reviews</button>
      <button type="button" class="fb-tab" id="ft-summary" onclick="switchFbTab('summary')">By Employee &amp; Service</button>
    </div>
    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
      <div class="star-pills" id="star-filters">
        <button type="button" class="star-pill active" onclick="setStarFilter('all', this)">All</button>
        <button type="button" class="star-pill" onclick="setStarFilter('5', this)">5★</button>
        <button type="button" class="star-pill" onclick="setStarFilter('4', this)">4★</button>
        <button type="button" class="star-pill" onclick="setStarFilter('3', this)">3★</button>
        <button type="button" class="star-pill" onclick="setStarFilter('low', this)">1–2★</button>
      </div>
      <input class="form-control" id="fb-search" placeholder="Search…" style="max-width:170px" oninput="renderTables()">
    </div>
  </div>

  <div class="table-wrap" id="pane-recent">
    <table>
      <thead><tr><th>Date</th><th>Customer</th><th>Outlet</th><th>Service</th><th>Staff</th><th>Rating</th><th>Comments</th></tr></thead>
      <tbody id="recent-tbody"></tbody>
    </table>
  </div>
  <div class="table-wrap" id="pane-summary" style="display:none">
    <table>
      <thead><tr><th>Employee</th><th>Service</th><th>Reviews</th><th>Avg Rating</th><th>Low Ratings (≤2★)</th></tr></thead>
      <tbody id="summary-tbody"></tbody>
    </table>
  </div>
</div>

<script>
let fbData = { kpis: {}, distribution: {}, staff_leaderboard: [], summary: [], recent: [] };
let fbStarFilter = 'all';

function esc(s) {
    const d = document.createElement('div');
    d.textContent = s == null ? '' : String(s);
    return d.innerHTML;
}
function stars(n) {
    const k = Math.max(0, Math.min(5, Math.round(n || 0)));
    return '★'.repeat(k) + '☆'.repeat(5 - k);
}

function setRange(days) {
    const to = new Date();
    const from = new Date();
    from.setDate(to.getDate() - days);
    document.getElementById('to-date').value = to.toISOString().split('T')[0];
    document.getElementById('from-date').value = from.toISOString().split('T')[0];
    load();
}

function switchFbTab(tab) {
    document.getElementById('ft-recent').classList.toggle('active', tab === 'recent');
    document.getElementById('ft-summary').classList.toggle('active', tab === 'summary');
    document.getElementById('pane-recent').style.display = tab === 'recent' ? 'block' : 'none';
    document.getElementById('pane-summary').style.display = tab === 'summary' ? 'block' : 'none';
}

function setStarFilter(f, btn) {
    fbStarFilter = f;
    document.querySelectorAll('#star-filters .star-pill').forEach(p => p.classList.remove('active'));
    if (btn) btn.classList.add('active');
    switchFbTab('recent');
    renderTables();
}

async function load() {
    const from = document.getElementById('from-date').value;
    const to = document.getElementById('to-date').value;
    const oid = document.getElementById('fb-outlet')?.value ?? '0';
    const d = await apiCall(`/api/feedback/report.php?from=${encodeURIComponent(from)}&to=${encodeURIComponent(to)}&outlet_id=${encodeURIComponent(oid)}`);
    if (!d.success) {
        toast(d.error || 'Could not load feedback', 'error');
        return;
    }
    fbData = d;
    const k = d.kpis || {};
    document.getElementById('k-avg').textContent = k.total_reviews ? Number(k.avg_rating).toFixed(2) : '—';
    document.getElementById('k-avg-stars').innerHTML = k.total_reviews ? `<span style="color:#d4af37">${stars(k.avg_rating)}</span>` : 'No reviews yet';
    document.getElementById('k-total').textContent = k.total_reviews ?? 0;
    document.getElementById('k-comments').textContent = `${k.with_comments ?? 0} with comments`;
    document.getElementById('k-pos').textContent = `${k.positive_pct ?? 0}%`;
    document.getElementById('k-pos-cnt').textContent = `${k.positive_count ?? 0} happy reviews`;
    document.getElementById('k-neu').textContent = k.neutral_count ?? 0;
    document.getElementById('k-low').textContent = k.low_count ?? 0;

    // Distribution bars
    const dist = d.distribution || {};
    const tot = k.total_reviews || 0;
    const colors = { 5: '#16a34a', 4: '#65a30d', 3: '#d97706', 2: '#ea580c', 1: '#dc2626' };
    document.getElementById('dist-box').innerHTML = [5, 4, 3, 2, 1].map(st => {
        const cnt = dist[st] || 0;
        const pct = tot > 0 ? Math.round((cnt / tot) * 100) : 0;
        const key = st <= 2 ? 'low' : String(st);
        return `
        <div class="dist-row" onclick="setStarFilter('${key}')">
          <strong style="font-size:12.5px">${st} <span style="color:#d4af37">★</span></strong>
          <div class="dist-track"><div class="dist-fill" style="width:${pct}%;background:${colors[st]}"></div></div>
          <span style="font-size:11.5px;color:var(--muted);text-align:right">${cnt} (${pct}%)</span>
        </div>`;
    }).join('');

    // Staff Leaderboard
    const lb = d.staff_leaderboard || [];
    document.getElementById('leader-tbody').innerHTML = lb.length ? lb.map((s, idx) => `
      <tr>
        <td><span class="rank-badge ${idx === 0 ? 'rank-1' : idx === 1 ? 'rank-2' : idx === 2 ? 'rank-3' : ''}">${idx + 1}</span></td>
        <td><strong>${esc(s.therapist_name)}</strong></td>
        <td>${parseInt(s.review_count, 10) || 0}</td>
        <td style="font-weight:700">${Number(s.avg_rating).toFixed(2)} <span style="color:#d4af37">${stars(s.avg_rating)}</span></td>
        <td>${s.low_ratings > 0 ? `<span class="badge bg-red">${s.low_ratings}</span>` : '<span style="color:var(--muted)">0</span>'}</td>
      </tr>`).join('') : '<tr><td colspan="5" style="text-align:center;color:var(--muted);padding:26px">No staff ratings in this range</td></tr>';

    renderTables();
}

function renderTables() {
    const q = (document.getElementById('fb-search')?.value || '').trim().toLowerCase();
    const rec = (fbData.recent || []).filter(r => {
        const rat = parseInt(r.RATING, 10) || 0;
        if (fbStarFilter === '5' && rat !== 5) return false;
        if (fbStarFilter === '4' && rat !== 4) return false;
        if (fbStarFilter === '3' && rat !== 3) return false;
        if (fbStarFilter === 'low' && rat > 2) return false;
        if (q && !`${r.customer_name || ''} ${r.SERVICE_NAME || ''} ${r.therapist_name || ''} ${r.COMMENTS || ''}`.toLowerCase().includes(q)) return false;
        return true;
    });

    document.getElementById('recent-tbody').innerHTML = rec.length ? rec.map(r => `
      <tr>
        <td style="white-space:nowrap;font-size:12px">${new Date(r.SUBMITTED_AT).toLocaleDateString('en-IN', { day:'2-digit', month:'short', year:'numeric' })}</td>
        <td><strong>${esc(r.customer_name)}</strong></td>
        <td style="font-size:12px">${esc(r.OUTLET_NAME || '—')}</td>
        <td>${esc(r.SERVICE_NAME || '—')}</td>
        <td>${esc(r.therapist_name || '—')}</td>
        <td style="white-space:nowrap;color:${r.RATING <= 2 ? 'var(--red)' : '#d4af37'};font-weight:700">${stars(r.RATING)}</td>
        <td style="max-width:300px;font-size:12.5px">${esc(r.COMMENTS || '—')}</td>
      </tr>`).join('') : '<tr><td colspan="7" style="text-align:center;color:var(--muted);padding:34px">No matching feedback found.</td></tr>';

    const sum = (fbData.summary || []).filter(r => !q || `${r.therapist_name || ''} ${r.SERVICE_NAME || ''}`.toLowerCase().includes(q));
    document.getElementById('summary-tbody').innerHTML = sum.length ? sum.map(r => `
      <tr>
        <td><strong>${esc(r.therapist_name || 'General / Unassigned')}</strong></td>
        <td>${esc(r.SERVICE_NAME || '—')}</td>
        <td>${parseInt(r.review_count, 10) || 0}</td>
        <td style="color:${r.avg_rating < 3 ? 'var(--red)' : 'var(--text)'};font-weight:700">${Number(r.avg_rating).toFixed(2)} <span style="color:#d4af37">${stars(r.avg_rating)}</span></td>
        <td>${r.low_ratings > 0 ? `<span class="badge bg-red">${r.low_ratings}</span>` : '0'}</td>
      </tr>`).join('') : '<tr><td colspan="5" style="text-align:center;color:var(--muted);padding:34px">No feedback submitted in this range.</td></tr>';
}

load();
</script>

<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
