<?php $pageTitle = 'System Settings'; include dirname(__DIR__, 2) . '/admin/_header.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
$pdo = getDB();
$settings = $pdo->query("SELECT SETTING_KEY, SETTING_VALUE FROM system_settings ORDER BY SETTING_KEY")->fetchAll(PDO::FETCH_KEY_PAIR);
?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px">

<div class="card">
  <div class="card-header"><span class="card-title">🏢 Company Settings</span></div>
  <div class="card-body" style="display:flex;flex-direction:column;gap:14px">
    <div class="form-group">
      <label class="form-label">Company Name</label>
      <input class="form-control" id="s-company" value="<?= htmlspecialchars($settings['company_name']??'') ?>" placeholder="KUKU Saloon">
      <div style="font-size:11px; color:var(--muted); margin-top:6px">
        <i class="fas fa-info-circle"></i> Shown app-wide: login page, sidebar, browser tab, and notifications.
      </div>
    </div>
    <div class="form-group">
      <label class="form-label">Company Logo</label>
      <div style="display:flex; align-items:center; gap:14px">
        <div id="company-logo-preview" style="width:56px; height:56px; border-radius:12px; overflow:hidden; background:var(--surface2); display:flex; align-items:center; justify-content:center; flex-shrink:0">
          <?php if (!empty($settings['company_logo'])): ?>
            <img src="<?= htmlspecialchars($settings['company_logo']) ?>" style="width:100%; height:100%; object-fit:contain">
          <?php else: ?>
            <i class="fas fa-spa" style="font-size:22px; color:var(--muted)"></i>
          <?php endif; ?>
        </div>
        <div>
          <input type="file" id="company-logo-input" accept="image/*" style="display:none" onchange="uploadCompanyLogo(this)">
          <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('company-logo-input').click()">
            <i class="fas fa-upload"></i> Upload Logo
          </button>
          <div style="font-size:11px; color:var(--muted); margin-top:6px">Replaces the icon next to your name on the login page and sidebar.</div>
        </div>
      </div>
    </div>
    <div class="form-group"><label class="form-label">Invoice Prefix</label><input class="form-control" id="s-inv-prefix" value="<?= htmlspecialchars($settings['invoice_prefix']??'INV') ?>"></div>
    <div class="form-group"><label class="form-label">Default HSN Code</label><input class="form-control" id="s-hsn" value="<?= htmlspecialchars($settings['default_hsn']??'999721') ?>"></div>
    <div class="form-group"><label class="form-label">CGST Rate %</label><input class="form-control" id="s-cgst" type="number" value="<?= htmlspecialchars($settings['gst_cgst_rate']??'9') ?>"></div>
    <div class="form-group"><label class="form-label">SGST Rate %</label><input class="form-control" id="s-sgst" type="number" value="<?= htmlspecialchars($settings['gst_sgst_rate']??'9') ?>"></div>
    <div class="form-group"><label class="form-label">Currency Symbol</label><input class="form-control" id="s-curr" value="<?= htmlspecialchars($settings['currency_symbol']??'₹') ?>"></div>
    <div class="form-group">
      <label class="form-label">Business Type</label>
      <select class="form-control" id="s-biz-type">
        <option value="both" <?= ($settings['business_type']??'both')==='both'?'selected':'' ?>>Both (Spa & Salon)</option>
        <option value="spa" <?= ($settings['business_type']??'both')==='spa'?'selected':'' ?>>Spa Only</option>
        <option value="salon" <?= ($settings['business_type']??'both')==='salon'?'selected':'' ?>>Salon Only</option>
      </select>
    </div>
    <div class="form-group">
      <label class="form-label">Service Tax Mode (Bill Print)</label>
      <select class="form-control" id="s-tax-mode">
        <option value="inclusive" <?= ($settings['tax_mode']??'inclusive')==='inclusive'?'selected':'' ?>>Inclusive — GST included in price</option>
        <option value="exclusive" <?= ($settings['tax_mode']??'inclusive')==='exclusive'?'selected':'' ?>>Exclusive — GST added on top of price</option>
      </select>
      <div style="font-size:11px;color:var(--muted);margin-top:4px">Controls how GST is shown on printed bills</div>
    </div>
    <div class="form-group">
      <label class="form-label">Default Bill Print Format</label>
      <select class="form-control" id="s-print-format">
        <option value="thermal" <?= ($settings['default_print_format']??'thermal')==='thermal'?'selected':'' ?>>Thermal (80mm receipt printer)</option>
        <option value="a5" <?= ($settings['default_print_format']??'thermal')==='a5'?'selected':'' ?>>A5 (regular printer)</option>
      </select>
      <div style="font-size:11px;color:var(--muted);margin-top:4px">Which format the "Print Bill" button uses after checkout. The other format is always available as a secondary option.</div>
    </div>
    <button class="btn btn-primary" onclick="saveGroup('company')"><i class="fas fa-save"></i> Save Company Settings</button>
  </div>
</div>

<div class="card">
  <div class="card-header"><span class="card-title">📱 Integrations</span></div>
  <div class="card-body" style="display:flex;flex-direction:column;gap:14px">
    <div style="font-size:12px;color:var(--gold);text-transform:uppercase;letter-spacing:.5px;margin-bottom:4px">WhatsApp Business API</div>
    <div class="form-group"><label class="form-label">API Key / Bearer Token</label><input class="form-control" id="s-wa-key" type="password" placeholder="Enter WhatsApp API key" value="<?= htmlspecialchars($settings['whatsapp_api_key']??'') ?>"></div>
    <div class="form-group"><label class="form-label">Phone Number ID</label><input class="form-control" id="s-wa-pid" placeholder="Meta Phone Number ID" value="<?= htmlspecialchars($settings['whatsapp_phone_id']??'') ?>"></div>

    <div style="font-size:12px;color:var(--teal);text-transform:uppercase;letter-spacing:.5px;margin-top:8px">Telegram Bot</div>
    <div class="form-group"><label class="form-label">Bot Token</label><input class="form-control" id="s-tg-token" type="password" placeholder="Bot token from @BotFather" value="<?= htmlspecialchars($settings['telegram_bot_token']??'') ?>"></div>
    <div class="form-group"><label class="form-label">Chat ID</label><input class="form-control" id="s-tg-chat" placeholder="Your Telegram chat ID" value="<?= htmlspecialchars($settings['telegram_chat_id']??'') ?>"></div>

    <button class="btn btn-teal" onclick="saveGroup('integrations')"><i class="fas fa-save"></i> Save Integrations</button>
  </div>
</div>

<div class="card">
  <div class="card-header"><span class="card-title">📧 Email / SMTP</span></div>
  <div class="card-body" style="display:flex;flex-direction:column;gap:14px">
    <div class="form-grid-2">
      <div class="form-group"><label class="form-label">SMTP Host</label><input class="form-control" id="s-smtp-host" value="<?= htmlspecialchars($settings['smtp_host']??'smtp.gmail.com') ?>"></div>
      <div class="form-group"><label class="form-label">SMTP Port</label><input class="form-control" id="s-smtp-port" type="number" value="<?= htmlspecialchars($settings['smtp_port']??'587') ?>"></div>
      <div class="form-group"><label class="form-label">SMTP Username</label><input class="form-control" id="s-smtp-user" value="<?= htmlspecialchars($settings['smtp_user']??'') ?>"></div>
      <div class="form-group"><label class="form-label">SMTP Password</label><input class="form-control" id="s-smtp-pass" type="password" value="<?= htmlspecialchars($settings['smtp_pass']??'') ?>"></div>
    </div>
    <div class="form-group"><label class="form-label">From Name</label><input class="form-control" id="s-smtp-from" value="<?= htmlspecialchars($settings['smtp_from_name']??'Lotus Spa') ?>"></div>
    <button class="btn btn-primary" onclick="saveGroup('smtp')"><i class="fas fa-save"></i> Save Email Settings</button>
    <button class="btn btn-outline" onclick="testEmail()"><i class="fas fa-paper-plane"></i> Send Test Email</button>
  </div>
</div>

<div class="card">
  <div class="card-header"><span class="card-title">⚙️ Attendance & Booking</span></div>
  <div class="card-body" style="display:flex;flex-direction:column;gap:14px">
    <div class="form-group"><label class="form-label">Face Match Threshold (0.3–0.6)</label>
      <input class="form-control" id="s-face-thresh" type="number" step="0.05" min="0.3" max="0.6" value="<?= htmlspecialchars($settings['face_match_threshold']??'0.5') ?>">
      <div style="font-size:11px;color:var(--muted);margin-top:4px">Lower = stricter. Default: 0.5</div>
    </div>
    <div class="form-group"><label class="form-label">Late Threshold (minutes after shift start)</label><input class="form-control" id="s-late" type="number" value="<?= htmlspecialchars($settings['late_threshold_mins']??'15') ?>"></div>
    <div class="form-group"><label class="form-label">Max Advance Booking (days)</label><input class="form-control" id="s-adv" type="number" value="<?= htmlspecialchars($settings['booking_advance_days']??'30') ?>"></div>
    <button class="btn btn-primary" onclick="saveGroup('attendance')"><i class="fas fa-save"></i> Save Settings</button>
    <div style="border-top:1px solid var(--border); margin-top:6px; padding-top:14px">
      <div class="form-label" style="margin-bottom:8px">Staff Attendance (Integrated in HR)</div>
      <div style="display:flex; gap:8px; flex-wrap:wrap">
        <a href="<?= APP_BASE ?>attendance_kiosk.php" target="_blank" class="btn btn-primary btn-sm">
          <i class="fas fa-fingerprint"></i> Mobile Attendance Kiosk
        </a>
        <a href="<?= APP_BASE ?>admin/attendance.php" class="btn btn-outline btn-sm">
          <i class="fas fa-calendar-check"></i> HR Attendance Logs
        </a>
      </div>
      <div style="font-size:11px;color:var(--muted);margin-top:6px">Single unified attendance flow — mobile kiosk for staff + HR reports inside the ERP.</div>
    </div>
  </div>
</div>

</div>

<script>
async function uploadCompanyLogo(input) {
  if (!input.files || !input.files[0]) return;
  const formData = new FormData();
  formData.append('logo', input.files[0]);
  try {
    const url = window.APP_BASE + 'api/settings/upload_logo.php';
    const res = await fetch(url, { method: 'POST', body: formData });
    const d = await res.json();
    if (d.success) {
      document.getElementById('company-logo-preview').innerHTML =
        `<img src="${d.logo_path}" style="width:100%; height:100%; object-fit:contain">`;
      toast('Logo updated — refresh other tabs to see it everywhere', 'success');
    } else {
      toast(d.error || 'Failed to upload logo', 'error');
    }
  } catch (e) {
    toast('Connection error. Please try again.', 'error');
  }
}

async function saveGroup(group) {
  const maps = {
    company: {
      'company_name':    's-company',
      'invoice_prefix':  's-inv-prefix',
      'default_hsn':     's-hsn',
      'gst_cgst_rate':   's-cgst',
      'gst_sgst_rate':   's-sgst',
      'currency_symbol': 's-curr',
      'business_type':   's-biz-type',
      'tax_mode':        's-tax-mode',
      'default_print_format': 's-print-format'
    },
    integrations: {
      'whatsapp_api_key':   's-wa-key',
      'whatsapp_phone_id':  's-wa-pid',
      'telegram_bot_token': 's-tg-token',
      'telegram_chat_id':   's-tg-chat'
    },
    smtp: {
      'smtp_host':      's-smtp-host',
      'smtp_port':      's-smtp-port',
      'smtp_user':      's-smtp-user',
      'smtp_pass':      's-smtp-pass',
      'smtp_from_name': 's-smtp-from'
    },
    attendance: {
      'face_match_threshold': 's-face-thresh',
      'late_threshold_mins':  's-late',
      'booking_advance_days': 's-adv'
    }
  };
  const settings = {};
  for (const [key, elId] of Object.entries(maps[group])) {
    const el = document.getElementById(elId);
    if (el) settings[key] = el.value;
  }
  const d = await apiCall('/api/settings/save.php','POST',settings);
  if (d && d.success) toast('Settings saved successfully','success');
  else toast(d?.error||'Settings saved (check DB connection)','info');
}

async function testEmail() {
  const to = prompt('Send test email to:');
  if (!to) return;
  const d = await apiCall('/api/notifications/send.php','POST',{channel:'email',customer_id:0,invoice_id:0,message:`Test email from ${window.APP_NAME}`});
  toast(d.success ? 'Test email sent!' : (d.error||'Failed'),'success');
}
</script>
<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
