<?php $pageTitle = 'Salon Profile & Settings'; include dirname(__DIR__, 2) . '/admin/_header.php'; 
require_once dirname(__DIR__, 2) . '/config/database.php';
$pdo = getDB();

// Use the currently active outlet (session outlet for outlet_admin, or the
// topbar-switched outlet for owner) rather than always the first row.
$activeOutletId = $outletId ?: $singleOutletId;
if ($activeOutletId) {
    $stmt = $pdo->prepare("SELECT * FROM outlets WHERE OUTLET_ID = ?");
    $stmt->execute([$activeOutletId]);
    $outlet = $stmt->fetch();
} else {
    $outlet = $pdo->query("SELECT * FROM outlets LIMIT 1")->fetch();
}
if (!$outlet) {
    // Create a default outlet if none exists
    $pdo->exec("INSERT INTO outlets (OUTLET_CODE, OUTLET_NAME) VALUES ('MAIN', 'My Salon')");
    $outlet = $pdo->query("SELECT * FROM outlets LIMIT 1")->fetch();
}

$proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host  = $_SERVER['HTTP_HOST'] ?? 'localhost';
$staffPortalUrl = $proto . '://' . $host . rtrim(APP_BASE, '/') . '/staff/login.php';
?>

<div style="max-width: 1000px; margin: 0 auto;">
    <div style="margin-bottom: 25px;">
        <h2 style="font-family:'Playfair Display',serif; color:var(--primary); margin:0; font-size:28px">Salon Profile</h2>
        <p style="color:var(--muted); margin:0; font-size:14px">Manage your salon's public information, logo, and timings</p>
    </div>

    <form id="salon-form" onsubmit="saveSalon(event)">
        <input type="hidden" name="outlet_id" value="<?= $outlet['OUTLET_ID'] ?>">
        
        <div style="display:grid; grid-template-columns: 1fr 2fr; gap:25px;">
            <!-- Left Column: Logo & Contact -->
            <div style="display:flex; flex-direction:column; gap:20px;">
                <div class="card">
                    <div class="card-header"><span class="card-title">Logo & Branding</span></div>
                    <div class="card-body" style="text-align:center;">
                        <div id="logo-preview-container" style="width:150px; height:150px; border:2px dashed var(--border); border-radius:16px; margin:0 auto 15px; display:flex; align-items:center; justify-content:center; overflow:hidden; background:var(--surface2)">
                            <?php if ($outlet['LOGO_PATH']): ?>
                                <img src="<?= $outlet['LOGO_PATH'] ?>" id="logo-preview" style="max-width:100%; max-height:100%; object-fit:contain;">
                            <?php else: ?>
                                <i class="fas fa-image" style="font-size:40px; color:var(--muted)"></i>
                            <?php endif; ?>
                        </div>
                        <input type="file" id="logo-input" accept="image/*" style="display:none" onchange="previewLogo(this)">
                        <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('logo-input').click()">
                            <i class="fas fa-upload"></i> Upload Logo
                        </button>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><span class="card-title">Employee Login Portal</span></div>
                    <div class="card-body">
                        <div style="font-size:11px; color:var(--muted); margin-bottom:8px">Share this link with staff — same URL for every branch.</div>
                        <div style="display:flex; gap:8px">
                            <input class="form-control" id="staff-portal-url" value="<?= htmlspecialchars($staffPortalUrl) ?>" readonly style="background:var(--surface2); cursor:default; font-size:13px">
                            <button type="button" class="btn btn-outline btn-sm" onclick="copyStaffPortalUrl()" title="Copy link">
                                <i class="fas fa-copy"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><span class="card-title">Security & Privacy</span></div>
                    <div class="card-body">
                        <div class="form-group">
                            <label class="form-label">Owner Security PIN (4 Digits)</label>
                            <input class="form-control" name="owner_pin" type="password" maxlength="4" pattern="\d{4}" 
                                   value="<?= htmlspecialchars($pdo->query("SELECT SETTING_VALUE FROM system_settings WHERE SETTING_KEY='owner_pin'")->fetchColumn() ?: '') ?>" 
                                   placeholder="e.g. 1234" oninput="this.value=this.value.replace(/[^0-9]/g,'')">
                            <div style="font-size:11px; color:var(--muted); margin-top:8px">
                                <i class="fas fa-lock"></i> This PIN is required to view/export full phone numbers in reports.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><span class="card-title">Contact Details</span></div>
                    <div class="card-body" style="display:flex; flex-direction:column; gap:12px;">
                        <div class="form-group">
                            <label class="form-label">Phone Number</label>
                            <input class="form-control" name="contact_phone" value="<?= htmlspecialchars($outlet['CONTACT_PHONE']??'') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Email Address</label>
                            <input class="form-control" name="contact_email" type="email" value="<?= htmlspecialchars($outlet['CONTACT_EMAIL']??'') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">WhatsApp Number</label>
                            <input class="form-control" name="whatsapp" value="<?= htmlspecialchars($outlet['WHATSAPP']??'') ?>">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Info, GST, Timings -->
            <div style="display:flex; flex-direction:column; gap:20px;">
                <div class="card">
                    <div class="card-header"><span class="card-title">Business Information</span></div>
                    <div class="card-body" style="display:grid; grid-template-columns:1fr 1fr; gap:15px;">
                        <div class="form-group" style="grid-column: span 2;">
                            <label class="form-label">Salon Name</label>
                            <input class="form-control" value="<?= htmlspecialchars($companyName) ?>" readonly style="background:var(--surface2); cursor:default">
                            <div style="font-size:11px; color:var(--muted); margin-top:6px">
                                <i class="fas fa-lock"></i> Same for every branch — change it in Settings &gt; Company Name.
                            </div>
                        </div>
                        <div class="form-group" style="grid-column: span 2;">
                            <label class="form-label">Branch Name</label>
                            <input class="form-control" name="outlet_name" value="<?= htmlspecialchars($outlet['OUTLET_NAME']) ?>" required>
                            <div style="font-size:11px; color:var(--muted); margin-top:6px">This branch's own name/location — shown on its receipts, e.g. "Heritage City".</div>
                        </div>
                        <div class="form-group" style="grid-column: span 2;">
                            <label class="form-label">Full Address</label>
                            <textarea class="form-control" name="address" rows="3"><?= htmlspecialchars($outlet['ADDRESS']??'') ?></textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label">City</label>
                            <input class="form-control" name="city" value="<?= htmlspecialchars($outlet['CITY']??'') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">GST Number</label>
                            <input class="form-control" name="gst_number" value="<?= htmlspecialchars($outlet['GST_NUMBER']??'') ?>" placeholder="e.g. 07AAAAA0000A1Z5">
                        </div>
                        <div class="form-group" style="grid-column: span 2;">
                            <label class="form-label">GST Registration Type</label>
                            <select class="form-control" name="gst_scheme">
                                <option value="regular" <?= ($outlet['GST_SCHEME']??'regular')==='regular' ? 'selected' : '' ?>>Regular</option>
                                <option value="composition" <?= ($outlet['GST_SCHEME']??'')==='composition' ? 'selected' : '' ?>>Composition</option>
                            </select>
                            <div style="font-size:11px; color:var(--muted); margin-top:6px">Composition dealers cannot show GST on invoices — bills print as "Bill of Supply" with no tax breakup, and GST (6%) is tracked internally for reporting only.</div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><span class="card-title">Operation Hours (Controls Bookings)</span></div>
                    <div class="card-body" style="display:grid; grid-template-columns:1fr 1fr; gap:15px;">
                        <div class="form-group">
                            <label class="form-label">Opening Time</label>
                            <input class="form-control" type="time" name="opening_time" value="<?= substr($outlet['OPENING_TIME'], 0, 5) ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Closing Time</label>
                            <input class="form-control" type="time" name="closing_time" value="<?= substr($outlet['CLOSING_TIME'], 0, 5) ?>">
                        </div>
                        <div style="grid-column: span 2; font-size:12px; color:var(--primary); background:var(--primary-light); padding:10px; border-radius:8px;">
                            <i class="fas fa-info-circle"></i> These timings define the visible slots on the booking calendar.
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><span class="card-title">Invoice Customization</span></div>
                    <div class="card-body" style="display:flex; flex-direction:column; gap:15px;">
                        <div class="form-group">
                            <label class="form-label">Invoice Header (Optional)</label>
                            <textarea class="form-control" name="invoice_header" rows="2" placeholder="Text to show at the top of the bill"><?= htmlspecialchars($outlet['INVOICE_HEADER']??'') ?></textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Invoice Footer / Terms</label>
                            <textarea class="form-control" name="invoice_footer" rows="2" placeholder="Thank you message or terms"><?= htmlspecialchars($outlet['INVOICE_FOOTER']??'') ?></textarea>
                        </div>
                    </div>
                </div>

                <div style="display:flex; justify-content:flex-end; gap:15px; margin-top:10px;">
                    <button type="button" class="btn btn-outline" onclick="location.reload()">Reset</button>
                    <button type="submit" class="btn btn-primary" style="padding: 12px 30px;">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
function copyStaffPortalUrl() {
    const input = document.getElementById('staff-portal-url');
    navigator.clipboard.writeText(input.value).then(() => {
        toast('Link copied!', 'success');
    }).catch(() => {
        input.select();
        document.execCommand('copy');
        toast('Link copied!', 'success');
    });
}

function previewLogo(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const container = document.getElementById('logo-preview-container');
            container.innerHTML = `<img src="${e.target.result}" id="logo-preview" style="max-width:100%; max-height:100%; object-fit:contain;">`;
        }
        reader.readAsDataURL(input.files[0]);
    }
}

async function saveSalon(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);
    
    // Add logo if selected
    const logoInput = document.getElementById('logo-input');
    if (logoInput.files[0]) {
        formData.append('logo', logoInput.files[0]);
    }

    try {
        const url = window.APP_BASE + 'api/outlets/save.php';
        const response = await fetch(url, {
            method: 'POST',
            body: formData
        });
        const result = await response.json();
        
        if (result.success) {
            toast('Salon settings updated successfully!', 'success');
        } else {
            toast(result.error || 'Failed to update settings', 'error');
        }
    } catch (err) {
        toast('Connection error. Please try again.', 'error');
        console.error(err);
    }
}
</script>

<style>
.form-group { margin-bottom: 5px; }
.card { border-radius: 16px; border: none; box-shadow: 0 4px 20px rgba(0,0,0,0.05); }
.card-header { background: transparent; border-bottom: 1px solid var(--surface2); padding: 15px 20px; }
.card-title { font-weight: 700; color: var(--text); font-size: 16px; }
.card-body { padding: 20px; }
</style>

<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
