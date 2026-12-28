<?php
$pageTitle = 'Excel / CSV Import';
include dirname(__DIR__, 2) . '/admin/_header.php';
$showOutletPicker = (isAdminOrAbove($role) && $outletCount > 1);
$importOutlets = $showOutletPicker ? $pdo->query("SELECT OUTLET_ID, OUTLET_NAME FROM outlets WHERE IS_ACTIVE=1 ORDER BY OUTLET_NAME")->fetchAll() : [];
?>

<div class="page-header">
  <div>
    <h1 class="page-title-text">Excel / CSV Bulk Import</h1>
    <p class="page-subtitle">Download ready-made sample CSV files, fill in your data, preview validation, and import in one click.</p>
  </div>
</div>

<!-- SAMPLE TEMPLATES DOWNLOAD STRIP -->
<div class="card">
  <div class="card-header">
    <span class="card-title"><i class="fas fa-download" style="color:var(--primary)"></i> Ready-to-Use Sample CSV Templates</span>
  </div>
  <div class="card-body">
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:10px">
      <a class="btn btn-outline btn-sm" style="justify-content:flex-start" href="<?= APP_BASE ?>api/import/sample.php?type=customers"><i class="fas fa-user-group" style="color:#8b5cf6"></i> Customers CSV</a>
      <a class="btn btn-outline btn-sm" style="justify-content:flex-start" href="<?= APP_BASE ?>api/import/sample.php?type=staff"><i class="fas fa-user-tie" style="color:#6366f1"></i> Staff CSV</a>
      <a class="btn btn-outline btn-sm" style="justify-content:flex-start" href="<?= APP_BASE ?>api/import/sample.php?type=inventory"><i class="fas fa-boxes-stacked" style="color:#b45309"></i> Inventory CSV</a>
      <a class="btn btn-outline btn-sm" style="justify-content:flex-start" href="<?= APP_BASE ?>api/import/sample.php?type=services"><i class="fas fa-wand-magic-sparkles" style="color:#06b6d4"></i> Services CSV</a>
      <a class="btn btn-outline btn-sm" style="justify-content:flex-start" href="<?= APP_BASE ?>api/import/sample.php?type=suppliers"><i class="fas fa-truck" style="color:#78716c"></i> Suppliers CSV</a>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <span class="card-title"><i class="fas fa-file-import" style="color:var(--primary)"></i> Upload & Validate</span>
    <div class="tabs" style="flex-wrap:wrap">
      <button class="tab-btn active" id="btn-customers" onclick="setType('customers')">Customers</button>
      <button class="tab-btn" id="btn-staff" onclick="setType('staff')">Staff</button>
      <button class="tab-btn" id="btn-inventory" onclick="setType('inventory')">Inventory</button>
      <button class="tab-btn" id="btn-services" onclick="setType('services')">Services</button>
      <button class="tab-btn" id="btn-suppliers" onclick="setType('suppliers')">Suppliers</button>
    </div>
  </div>
  <div class="card-body">
    <div id="expected-cols" style="background:var(--surface2); border:1px solid var(--border); border-radius:10px; padding:12px 14px; margin-bottom:14px; font-size:12.5px"></div>

    <div style="display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap">
      <?php if ($showOutletPicker): ?>
      <div class="form-group" style="margin:0">
        <label class="form-label">Import Into Branch</label>
        <select class="form-control" id="imp-outlet" style="min-width:190px">
          <?php foreach ($importOutlets as $o): ?>
          <option value="<?= $o['OUTLET_ID'] ?>"><?= htmlspecialchars($o['OUTLET_NAME']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php endif; ?>
      <div class="form-group" style="margin:0; flex:1; min-width:240px">
        <label class="form-label">Upload File (.xlsx or .csv)</label>
        <input type="file" class="form-control" id="imp-file" accept=".xlsx,.xlsm,.csv" onchange="resetResults()">
      </div>
      <a class="btn btn-outline btn-sm" id="btn-sample-dl" href="<?= APP_BASE ?>api/import/sample.php?type=customers">
        <i class="fas fa-file-csv"></i> Sample File
      </a>
      <button class="btn btn-primary btn-sm" onclick="doPreview()"><i class="fas fa-magnifying-glass"></i> Check File</button>
    </div>

    <label style="display:flex; align-items:center; gap:8px; margin-top:12px; font-size:12.5px; cursor:pointer">
      <input type="checkbox" id="opt-include-problem" checked>
      <span>Include rows with missing / malformed values (recommended for customers)</span>
    </label>
  </div>
</div>

<div id="preview-area" style="display:none">
  <div class="card">
    <div class="card-header"><span class="card-title">Validation Summary</span></div>
    <div class="card-body">
      <div id="summary-cards" class="grid-dashboard"></div>
      <div id="detected-cols" style="font-size:12px; color:var(--muted); margin-bottom:12px"></div>
      <div id="breakdown"></div>
      <div style="margin-top:14px; display:flex; gap:10px; align-items:center; flex-wrap:wrap">
        <button class="btn btn-primary btn-sm" id="btn-import" onclick="doImport()"><i class="fas fa-upload"></i> Import <span id="import-count"></span></button>
        <span style="font-size:12px; color:var(--muted)">Runs inside one database transaction — if anything fails, nothing is saved.</span>
      </div>
    </div>
  </div>
  <div class="card">
    <div class="card-header"><span class="card-title">Preview — First 10 Rows</span></div>
    <div class="table-wrap"><table id="preview-table"><thead id="preview-head"></thead><tbody id="preview-body"></tbody></table></div>
  </div>
</div>

<div id="result-area" style="display:none" class="card">
  <div class="card-header"><span class="card-title">Import Result</span></div>
  <div class="card-body" id="result-body"></div>
</div>

<script>
const TYPES = ['customers', 'staff', 'inventory', 'services', 'suppliers'];
let currentType = 'customers';

const EXPECTED = {
  customers: {
    title: 'Customers',
    required: 'customer_name (or name / full_name)',
    optional: 'mobile, gender (male/female), email',
    note: 'Duplicate mobiles already in the database are skipped.'
  },
  staff: {
    title: 'Staff / Employees',
    required: 'emp_name (or name / full_name)',
    optional: 'emp_code (auto-generated if blank), mobile, email, gender, role (stylist/barber/beautician/therapist/receptionist/manager), designation, department, joining_date (YYYY-MM-DD), commission_type (percentage/fixed), commission_value, basic_salary',
    note: 'Staff are automatically linked to the selected branch.'
  },
  inventory: {
    title: 'Inventory Items',
    required: 'item_name (or name / product)',
    optional: 'item_code, barcode, brand, category, mrp, selling_price, unit_cost, quantity, gst_rate, hsn_code, uom, min_stock_level',
    note: 'Existing item_code / barcode rows are skipped. Default GST is 18%.'
  },
  services: {
    title: 'Services Menu',
    required: 'service_name (or name)',
    optional: 'service_code, category, category_type (salon/spa), duration_mins, price, gst_rate, hsn_code, gender_for (male/female/both)',
    note: 'Missing categories are created automatically.'
  },
  suppliers: {
    title: 'Suppliers',
    required: 'supplier_name (or name / vendor)',
    optional: 'supplier_code, contact_person, phone, email, address, gst_number',
    note: 'Existing supplier names are skipped.'
  }
};

const PREVIEW_COLS = {
  customers: ['name','mobile','gender','email','flag'],
  staff: ['code','name','mobile','role','designation','commission_type','commission_value','basic_salary'],
  inventory: ['name','code','brand','category','qty','cost','mrp','selling','gst'],
  services: ['code','name','category','cat_type','duration','price','gst','gender_for'],
  suppliers: ['code','name','contact','phone','email','gst_number']
};

function setType(t) {
  currentType = t;
  TYPES.forEach(k => document.getElementById('btn-' + k).classList.toggle('active', k === t));
  document.getElementById('btn-sample-dl').href = `${window.APP_BASE}api/import/sample.php?type=${t}`;
  resetResults();
  renderExpected();
}

function renderExpected() {
  const e = EXPECTED[currentType];
  document.getElementById('expected-cols').innerHTML =
    `<div style="font-weight:700; margin-bottom:4px">${e.title} — Expected Columns</div>
     <div><b>Required:</b> ${e.required}</div>
     <div style="margin:3px 0"><b>Optional:</b> ${e.optional}</div>
     <div style="color:var(--muted); font-size:11.5px">${e.note}</div>`;
}

function resetResults() {
  document.getElementById('preview-area').style.display = 'none';
  document.getElementById('result-area').style.display = 'none';
}

function buildForm(mode) {
  const f = document.getElementById('imp-file');
  if (!f.files.length) { toast('Choose a file first', 'warning'); return null; }
  const fd = new FormData();
  fd.append('file', f.files[0]);
  fd.append('type', currentType);
  fd.append('mode', mode);
  fd.append('include_problem', document.getElementById('opt-include-problem').checked ? '1' : '0');
  const oSel = document.getElementById('imp-outlet');
  if (oSel) fd.append('outlet_id', oSel.value);
  return fd;
}

async function post(fd) {
  const res = await fetch(`${window.APP_BASE}api/import/process.php`, { method: 'POST', body: fd });
  return res.json();
}

function statCard(label, val, color) {
  return `<div class="stat-card"><div class="stat-label">${label}</div><div class="stat-value" style="${color ? 'color:'+color : ''}">${val}</div></div>`;
}

function sampleBlock(title, lines) {
  return `<div style="margin-bottom:10px; font-size:12px"><strong>${title}:</strong><div style="color:var(--muted); margin-top:3px">${lines.join(' · ')}</div></div>`;
}

async function doPreview() {
  const fd = buildForm('preview');
  if (!fd) return;
  toast('Reading file…', 'info');
  const d = await post(fd);
  if (!d.success) return toast(d.error || 'Could not read file', 'error');

  const s = d.summary;
  document.getElementById('summary-cards').innerHTML =
    statCard('Rows in File', s.total_rows, '') +
    statCard('Ready to Import', s.ready, 'var(--green)') +
    statCard('Skipped (Exists)', s.skipped_existing, 'var(--muted)') +
    statCard('Duplicates', s.skipped_dupe, 'var(--amber)') +
    statCard('Problem Rows', s.problems, s.problems ? 'var(--red)' : 'var(--muted)');

  document.getElementById('detected-cols').textContent = 'Detected columns: ' + (s.detected_columns || []).join(', ');
  let bd = '';
  if (d.existing_sample?.length) bd += sampleBlock('Skipped (already exist)', d.existing_sample.map(r => `Row ${r.row}: ${r.name}`));
  if (d.dupe_sample?.length)     bd += sampleBlock('Duplicates in file', d.dupe_sample.map(r => `Row ${r.row}: ${r.name}`));
  if (d.problem_sample?.length)  bd += sampleBlock('Problems', d.problem_sample.map(r => `Row ${r.row}: ${r.reason}`));
  document.getElementById('breakdown').innerHTML = bd;

  const cols = PREVIEW_COLS[currentType];
  document.getElementById('preview-head').innerHTML = '<tr>' + cols.map(c => `<th>${c.replace('_',' ')}</th>`).join('') + '</tr>';
  document.getElementById('preview-body').innerHTML = (d.sample || []).map(r =>
    '<tr>' + cols.map(c => `<td>${(r[c] === '' || r[c] === null || r[c] === undefined) ? '<span style="color:var(--muted)">—</span>' : r[c]}</td>`).join('') + '</tr>'
  ).join('') || `<tr><td colspan="${cols.length}" style="text-align:center;padding:18px;color:var(--muted)">Nothing to import</td></tr>`;

  document.getElementById('import-count').textContent = s.ready ? `${s.ready} rows` : '';
  document.getElementById('btn-import').disabled = s.ready === 0;
  document.getElementById('preview-area').style.display = 'block';
}

async function doImport() {
  const fd = buildForm('run');
  if (!fd) return;
  const d = await post(fd);
  if (!d.success) return toast(d.error || 'Import failed', 'error');
  document.getElementById('preview-area').style.display = 'none';
  document.getElementById('result-area').style.display = 'block';
  document.getElementById('result-body').innerHTML =
    `<div style="font-size:15px; font-weight:700; color:var(--green)"><i class="fas fa-circle-check"></i> Successfully imported ${d.inserted} ${EXPECTED[currentType].title} rows!</div>`;
  toast(`Imported ${d.inserted} rows`, 'success');
}

renderExpected();
</script>

<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
