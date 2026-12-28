<?php
$pageTitle = 'POS & Billing';
include dirname(__DIR__, 2) . '/admin/_header.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
$pdo = getDB();
$taxModeSetting = $pdo->query("SELECT SETTING_VALUE FROM system_settings WHERE SETTING_KEY='tax_mode'")->fetchColumn();
$taxInclusive   = ($taxModeSetting !== 'exclusive') ? 'true' : 'false';

$outlets = $pdo->query("SELECT OUTLET_ID, OUTLET_NAME FROM outlets WHERE IS_ACTIVE=1 ORDER BY OUTLET_ID")->fetchAll();
$showOutletPicker = (isAdminOrAbove($role) && $outletCount > 1);
$billingActiveOutletId = $outletId ?: ($outlets[0]['OUTLET_ID'] ?? null);

if ($billingActiveOutletId) {
    $todayDow = (int) date('w');
    $staffStmt = $pdo->prepare("SELECT e.EMP_ID, e.EMP_NAME, e.DESIGNATION FROM employees e
        JOIN employee_outlets eo ON e.EMP_ID = eo.EMP_ID AND eo.OUTLET_ID = ?
        WHERE e.IS_ACTIVE=1 AND NOT EXISTS (
            SELECT 1 FROM staff_roster sr
            WHERE sr.EMP_ID = e.EMP_ID AND sr.TYPE='weekly' AND sr.OFF_DAY=$todayDow
              AND (sr.OUTLET_ID IS NULL OR sr.OUTLET_ID <> ?)
        )
        ORDER BY e.EMP_NAME ASC");
    $staffStmt->execute([$billingActiveOutletId, $billingActiveOutletId]);
    $staff = $staffStmt->fetchAll();
} else {
    $staff = $pdo->query("SELECT EMP_ID, EMP_NAME, DESIGNATION FROM employees WHERE IS_ACTIVE=1 ORDER BY EMP_NAME ASC")->fetchAll();
}

// Preload categories & services in PHP for instant 0ms POS startup (respects business_type)
$posBizType = $pdo->query("SELECT SETTING_VALUE FROM system_settings WHERE SETTING_KEY='business_type'")->fetchColumn() ?: 'both';
$posCatSql  = "SELECT CAT_ID, CAT_NAME, CAT_TYPE FROM service_categories WHERE IS_ACTIVE=1";
$posCatPrm  = [];
$posSvcSql  = "SELECT s.SERVICE_ID, s.CAT_ID, s.SERVICE_NAME, s.PRICE, s.DURATION_MINS, s.GST_RATE, s.HSN_CODE, s.IS_DISCOUNTABLE
               FROM services s JOIN service_categories c ON c.CAT_ID = s.CAT_ID
               WHERE s.IS_ACTIVE=1 AND c.IS_ACTIVE=1";
$posSvcPrm  = [];
if ($posBizType === 'salon' || $posBizType === 'spa') {
    $posCatSql .= " AND CAT_TYPE=?";
    $posCatPrm[] = $posBizType;
    $posSvcSql .= " AND c.CAT_TYPE=?";
    $posSvcPrm[] = $posBizType;
}
$posCatSql .= " ORDER BY CAT_NAME";
$posSvcSql .= " ORDER BY s.SERVICE_NAME";
$posCatStmt = $pdo->prepare($posCatSql); $posCatStmt->execute($posCatPrm); $preloadCats = $posCatStmt->fetchAll();
$posSvcStmt = $pdo->prepare($posSvcSql); $posSvcStmt->execute($posSvcPrm); $preloadSvcs = $posSvcStmt->fetchAll();
?>

<style>
/* ── Maximize canvas on POS page ── */
.page-content { padding: 10px 12px 18px !important; }

/* ── Compact High-Density Modern Single POS ── */
.upos-shell {
  display: grid;
  grid-template-columns: 152px 1fr 370px;
  gap: 0;
  height: calc(100vh - 78px);
  min-height: 540px;
  border: 1px solid var(--border);
  border-radius: 12px;
  overflow: hidden;
  background: var(--surface);
  box-shadow: var(--shadow);
  margin-bottom: 14px;
}
.upos-cats {
  background: var(--surface2);
  border-right: 1px solid var(--border);
  overflow-y: auto;
  padding: 6px;
  display: flex;
  flex-direction: column;
  gap: 3px;
}
.upos-cat-btn {
  width: 100%; padding: 8px 9px; border: 1px solid transparent; border-radius: 8px;
  background: transparent; color: var(--text); font-family: inherit; font-size: 12px;
  font-weight: 700; text-align: left; cursor: pointer;
  display: flex; align-items: center; justify-content: space-between; gap: 4px;
  transition: background-color .12s, color .12s;
}
.upos-cat-btn:hover { background: var(--primary-light); color: var(--primary); }
.upos-cat-btn.active {
  background: var(--grad, linear-gradient(135deg, var(--primary), var(--primary-dark, #8a6204)));
  color: #fff; box-shadow: 0 3px 8px rgba(184, 134, 11, 0.22);
}
.upos-cat-count {
  font-size: 9.5px; font-weight: 700; opacity: .75;
  background: rgba(0,0,0,.08); padding: 1px 5px; border-radius: 999px; flex-shrink: 0;
}
.upos-cat-btn.active .upos-cat-count { background: rgba(255,255,255,.22); opacity: 1; }

.upos-center { display: flex; flex-direction: column; min-width: 0; overflow: hidden; background: var(--bg); }
.upos-search-bar {
  display: flex; align-items: center; gap: 6px;
  padding: 7px 9px; background: var(--surface); border-bottom: 1px solid var(--border); flex-wrap: nowrap;
}
.upos-search-box { flex: 1; min-width: 140px; position: relative; }
.upos-search-box > i {
  position: absolute; left: 10px; top: 50%; transform: translateY(-50%);
  color: var(--muted); font-size: 11.5px; pointer-events: none;
}
.upos-search-box input { padding-left: 29px !important; padding-right: 36px !important; height: 34px; border-radius: 8px; font-size: 12.5px; }
.upos-kbd-hint {
  position: absolute; right: 8px; top: 50%; transform: translateY(-50%);
  font-size: 9.5px; font-weight: 700; color: var(--muted); background: var(--surface2);
  border: 1px solid var(--border); border-radius: 4px; padding: 1px 5px; pointer-events: none;
}
.upos-staff-select { width: 146px; height: 34px; border-radius: 8px; font-size: 11.5px; padding: 0 6px; flex-shrink: 0; }
.upos-outlet-select { width: auto; max-width: 165px; height: 34px; border-radius: 8px; font-size: 11.5px; font-weight: 600; padding: 0 6px; flex-shrink: 0; }
.upos-bar-btn {
  height: 34px; padding: 0 9px; border-radius: 8px; font-size: 11.5px; white-space: nowrap; flex-shrink: 0;
  display: inline-flex; align-items: center; gap: 5px;
}

.upos-grid-scroll { flex: 1; overflow-y: auto; padding: 9px; }
.upos-grid-meta {
  font-size: 10px; font-weight: 700; color: var(--muted); text-transform: uppercase;
  letter-spacing: .5px; margin-bottom: 7px; display: flex; justify-content: space-between; align-items: center;
}
.upos-svc-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(132px, 1fr)); gap: 7px; }
.upos-svc-card {
  position: relative; background: var(--surface); border: 1.5px solid var(--border);
  border-radius: 10px; padding: 9px 10px; cursor: pointer;
  display: flex; flex-direction: column; justify-content: space-between; gap: 6px; min-height: 82px;
  transition: transform .1s, border-color .12s, background-color .12s; user-select: none;
}
.upos-svc-card:hover { border-color: var(--primary); transform: translateY(-1px); box-shadow: 0 4px 12px rgba(24,24,27,.07); }
.upos-svc-card:active { transform: scale(.96); }
.upos-svc-card.added { border-color: var(--green); background: rgba(22, 163, 74, 0.06); }
.upos-svc-name { font-size: 12px; font-weight: 700; line-height: 1.25; color: var(--text); padding-right: 18px; }
.upos-svc-price { font-size: 14.5px; font-weight: 800; color: var(--primary); line-height: 1.1; }
.upos-svc-meta { font-size: 9.5px; color: var(--muted); display: flex; align-items: center; justify-content: space-between; gap: 3px; }
.upos-qty-pill {
  position: absolute; top: 6px; right: 6px; background: var(--green); color: #fff;
  font-size: 9.5px; font-weight: 800; padding: 1px 6px; border-radius: 999px;
}

.upos-cart {
  border-left: 1px solid var(--border); background: var(--surface);
  display: flex; flex-direction: column; min-width: 0; overflow: hidden;
}
.upos-cart-head {
  padding: 7px 10px; background: var(--primary); color: #fff;
  display: flex; align-items: center; justify-content: space-between; gap: 6px; font-size: 12.5px; font-weight: 800;
}
.upos-cart-head .clear-btn {
  background: rgba(255,255,255,.18); border: none; color: #fff;
  border-radius: 6px; padding: 3px 7px; font-size: 10.5px; font-weight: 700; cursor: pointer;
}
.upos-cart-cust { padding: 7px 9px; border-bottom: 1px solid var(--border); background: var(--surface2); }
.upos-cart-list { flex: 1; overflow-y: auto; padding: 6px 8px; min-height: 110px; }
.upos-cart-card {
  background: var(--surface2); border: 1px solid var(--border); border-radius: 8px;
  padding: 6px 8px; margin-bottom: 5px; display: flex; flex-direction: column; gap: 4px;
}
.upos-cart-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 6px; }
.upos-cart-name { font-size: 12px; font-weight: 700; color: var(--text); line-height: 1.2; }
.upos-cart-rm { background: none; border: none; color: var(--red); cursor: pointer; padding: 1px 4px; border-radius: 5px; font-size: 11px; }
.upos-cart-rm:hover { background: rgba(220,38,38,.12); }
.upos-cart-controls { display: flex; align-items: center; justify-content: space-between; gap: 5px; }
.upos-qty-stepper {
  display: inline-flex; align-items: center; border: 1px solid var(--border);
  border-radius: 6px; overflow: hidden; background: var(--surface);
}
.upos-qty-stepper button { width: 22px; height: 22px; border: none; background: transparent; color: var(--text); cursor: pointer; font-weight: 800; font-size: 12px; }
.upos-qty-stepper button:hover { background: var(--primary-light); color: var(--primary); }
.upos-qty-stepper input {
  width: 28px; height: 22px; border: none; border-left: 1px solid var(--border); border-right: 1px solid var(--border);
  text-align: center; font-size: 11.5px; font-weight: 700; background: transparent; color: var(--text); padding: 0;
}
.upos-rate-input {
  width: 66px; height: 22px; padding: 1px 5px; border: 1px solid var(--border); border-radius: 5px;
  text-align: right; font-size: 11.5px; font-weight: 700; background: var(--surface); color: var(--text);
}
.upos-line-total { font-size: 12.5px; font-weight: 800; color: var(--primary); min-width: 52px; text-align: right; }

.upos-bill-foot {
  border-top: 1px solid var(--border); background: var(--surface);
  padding: 7px 9px 9px; display: flex; flex-direction: column; gap: 6px;
  overflow-y: auto; max-height: 66%;
}
.upos-totals-mini {
  background: var(--primary-light); border-radius: 8px; padding: 6px 9px;
  display: flex; flex-direction: column; gap: 2px; font-size: 10.5px;
}
.upos-totals-mini .row { display: flex; justify-content: space-between; align-items: center; gap: 6px; }
.upos-totals-mini .grand {
  font-size: 17px; font-weight: 900; color: var(--primary);
  border-top: 1px dashed var(--border); margin-top: 2px; padding-top: 3px;
}
.upos-tax-detail { display: none; font-size: 10px; color: var(--muted); }
.upos-tax-detail.open { display: flex; justify-content: space-between; }
.upos-pay-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 3px; }
.upos-pay-grid .pay-btn {
  padding: 6px 1px; border-radius: 6px; text-align: center; border: 1px solid var(--border);
  cursor: pointer; background: var(--surface2); color: var(--text); font-size: 10px; font-weight: 700;
  transition: all .12s; white-space: nowrap; user-select: none;
}
.upos-pay-grid .pay-btn:hover { border-color: var(--primary); color: var(--primary); }
.upos-pay-grid .pay-btn.active {
  background: var(--primary); color: #fff; border-color: var(--primary);
  box-shadow: 0 2px 8px rgba(184, 134, 11, 0.25);
}
.upos-pay-ref {
  display: none; background: var(--surface2); border: 1px solid var(--border);
  border-radius: 8px; padding: 6px 8px;
}
.upos-pay-ref label {
  display: block; font-size: 9.5px; font-weight: 700; text-transform: uppercase;
  letter-spacing: .4px; color: var(--muted); margin-bottom: 3px;
}
.upos-pay-ref input { height: 30px; font-size: 12px; font-weight: 600; padding: 2px 8px; }
.split-row-card {
  background: var(--surface); border: 1px solid rgba(22, 163, 74, 0.45);
  border-radius: 8px; padding: 6px 7px; margin-bottom: 5px; display: flex; flex-direction: column; gap: 5px;
}
.split-row-top { display: flex; align-items: center; justify-content: space-between; gap: 4px; }
.split-mode-pills { display: flex; gap: 3px; flex-wrap: wrap; }
.split-pill {
  padding: 3px 7px; border-radius: 999px; border: 1px solid var(--border);
  background: var(--surface2); color: var(--text); font-size: 10px; font-weight: 700; cursor: pointer;
}
.split-pill.active { background: #16a34a; border-color: #16a34a; color: #fff; }
.split-amt-line { display: flex; align-items: center; gap: 5px; }
.split-amt-line input { flex: 1; height: 29px; padding: 2px 7px; border: 1px solid var(--border); border-radius: 6px; font-size: 12.5px; font-weight: 800; color: #15803d; background: var(--surface); }
.split-ref-input { width: 100%; height: 27px; padding: 2px 7px; border: 1px dashed var(--border); border-radius: 6px; font-size: 11px; background: var(--surface2); color: var(--text); }
  padding: 5px 1px; border-radius: 6px; text-align: center; border: 1px solid var(--border);
  cursor: pointer; background: var(--surface2); font-size: 10px; font-weight: 700; transition: all .12s;
  white-space: nowrap;
}
.upos-inputs-row { display: grid; grid-template-columns: 1fr 0.92fr 1.15fr; gap: 5px; align-items: end; }
.upos-inputs-row label { font-size: 9.5px; font-weight: 700; color: var(--muted); display: flex; justify-content: space-between; align-items: center; margin-bottom: 2px; text-transform: uppercase; }
.upos-inputs-row .form-control { height: 30px; padding: 2px 6px; font-size: 11.5px; border-radius: 7px; }
.upos-exact-btn {
  border: none; background: var(--primary-light); color: var(--primary);
  border-radius: 4px; padding: 0 4px; font-size: 9px; font-weight: 800; cursor: pointer;
}
.upos-change-line { display: flex; justify-content: space-between; align-items: center; font-size: 11px; color: var(--muted); padding: 0 1px; }
.upos-action-row { display: grid; grid-template-columns: 84px 1fr; gap: 6px; }
.upos-action-row .btn { height: 38px; justify-content: center; border-radius: 9px; font-weight: 800; font-size: 13px; }

@media (max-width: 1180px) {
  .upos-shell { grid-template-columns: 132px 1fr 336px; }
  .upos-search-bar { flex-wrap: wrap; }
  .upos-pay-grid { grid-template-columns: repeat(4, 1fr); }
}
@media (max-width: 960px) {
  .upos-shell { grid-template-columns: 1fr; height: auto; min-height: 0; }
  .upos-cats { flex-direction: row; overflow-x: auto; border-right: none; border-bottom: 1px solid var(--border); }
  .upos-cat-btn { width: auto; white-space: nowrap; flex-shrink: 0; padding: 7px 10px; }
  .upos-grid-scroll { max-height: 340px; }
  .upos-cart { border-left: none; border-top: 1px solid var(--border); }
}
</style>

<!-- ═══ UNIFIED ULTRA-FAST POS ═══ -->
<div class="upos-shell">
  <aside class="upos-cats" id="upos-cat-list"></aside>

  <section class="upos-center">
    <div class="upos-search-bar">
      <?php if ($showOutletPicker): ?>
        <select class="form-control upos-outlet-select" id="b-outlet" onchange="reloadStaffForOutlet(this.value)" title="Switch billing branch">
          <?php foreach ($outlets as $o): ?>
            <option value="<?= $o['OUTLET_ID'] ?>" <?= ($o['OUTLET_ID'] == $billingActiveOutletId) ? 'selected' : '' ?>><?= htmlspecialchars($o['OUTLET_NAME']) ?></option>
          <?php endforeach; ?>
        </select>
      <?php else: ?>
        <input type="hidden" id="b-outlet" value="<?= (int)$billingActiveOutletId ?>">
      <?php endif; ?>

      <div class="upos-search-box">
        <i class="fas fa-search"></i>
        <input class="form-control" id="search-item" placeholder="Search service, product or barcode…" oninput="searchItems(this.value); uposFilterGrid(this.value)" autocomplete="off">
        <span class="upos-kbd-hint">F2</span>
        <div id="item-results" class="results-dropdown"></div>
      </div>

      <select class="form-control upos-staff-select" id="b-staff" title="Default staff for added items">
        <option value="">Staff (opt.)</option>
        <?php foreach ($staff as $s): ?>
          <option value="<?= $s['EMP_ID'] ?>"><?= htmlspecialchars($s['EMP_NAME']) ?></option>
        <?php endforeach; ?>
      </select>

      <a href="#recent-tx" class="btn btn-outline btn-xs upos-bar-btn" title="Today's Bills"><i class="fas fa-receipt"></i></a>
      <button type="button" class="btn btn-outline btn-xs upos-bar-btn" onclick="openBrowseMenu()" title="Browse All Services"><i class="fas fa-list"></i></button>
      <button type="button" class="btn btn-outline btn-xs upos-bar-btn" style="position:relative" onclick="showHeldBills()" title="Held Bills">
        <i class="fas fa-pause-circle"></i>
        <span id="held-count-badge" style="display:none;position:absolute;top:-5px;right:-5px;background:var(--red);color:#fff;font-size:9px;font-weight:800;min-width:16px;height:16px;border-radius:8px;align-items:center;justify-content:center;padding:0 4px">0</span>
      </button>
    </div>

    <div class="upos-grid-scroll">
      <div class="upos-grid-meta">
        <span id="upos-grid-title">All Services</span>
        <span><span id="upos-grid-count"></span> · <span style="opacity:.75">F2 Search · F4 Cust · F9 Bill</span></span>
      </div>
      <div class="upos-svc-grid" id="upos-svc-grid"></div>
    </div>
  </section>

  <aside class="upos-cart">
    <div class="upos-cart-head">
      <span><i class="fas fa-shopping-bag" style="margin-right:5px"></i> Cart <span id="cart-count-badge" style="background:rgba(255,255,255,.22);padding:0 6px;border-radius:999px;font-size:10.5px;margin-left:3px">0</span></span>
      <button type="button" class="clear-btn" onclick="if(lines.length && confirm('Clear cart?')){lines=[];renderLines();}" title="Clear Cart"><i class="fas fa-trash"></i> Clear</button>
    </div>

    <div class="upos-cart-cust">
      <div style="display:flex;gap:5px;position:relative">
        <div style="flex:1;position:relative">
          <input class="form-control" id="b-cust-q" placeholder="Customer name / mobile (F4)…" oninput="searchCust(this.value)" autocomplete="off" style="height:32px;font-size:12px">
          <div id="b-cust-dd" class="results-dropdown"></div>
        </div>
        <button id="btn-cust-history" class="btn btn-outline btn-xs" style="display:none;height:32px;padding:0 8px" onclick="showHistory()" title="Customer History"><i class="fas fa-history"></i></button>
        <button class="btn btn-primary btn-xs" style="height:32px;padding:0 10px" onclick="openAddCust()" title="Quick Add Customer"><i class="fas fa-user-plus"></i></button>
      </div>
      <input type="hidden" id="b-cust-id">
    </div>

    <div class="upos-cart-list">
      <div id="line-items"></div>
      <div id="no-items" style="padding:32px 10px;text-align:center;color:var(--muted);font-size:12px">
        <i class="fas fa-hand-pointer" style="font-size:20px;display:block;margin-bottom:6px;opacity:.4"></i>
        Tap any service card to add
      </div>
    </div>

    <div class="upos-bill-foot">
      <div class="upos-totals-mini">
        <div class="row" style="cursor:pointer" onclick="document.getElementById('upos-tax-more').classList.toggle('open')" title="Toggle tax breakdown">
          <span style="color:var(--muted)">Sub <strong id="t-sub" style="color:var(--text)">₹0.00</strong> · Disc <span id="t-disc-items" style="color:var(--red)">-₹0.00</span></span>
          <span style="color:var(--primary);font-weight:700;font-size:9.5px">Tax <i class="fas fa-chevron-down"></i></span>
        </div>
        <div class="upos-tax-detail" id="upos-tax-more">
          <span>Taxable <strong id="t-taxable">₹0.00</strong></span>
          <span>CGST <strong id="t-cgst">₹0.00</strong> · SGST <strong id="t-sgst">₹0.00</strong></span>
        </div>
        <div class="row grand"><span>Total</span><span id="t-grand">₹0.00</span></div>
      </div>

      <div class="upos-pay-grid">
        <?php foreach(['cash'=>'Cash','upi'=>'UPI','card'=>'Card','split'=>'Split','package'=>'Pkg','credit'=>'Credit','discount_card'=>'Disc'] as $k=>$v): ?>
          <button type="button" class="pay-btn" id="btn-pay-<?=$k?>" onclick="setPayMode('<?=$k?>')"><?=$v?></button>
        <?php endforeach; ?>
      </div>

      <!-- Reference / Transaction No for UPI, Card, Package, etc. -->
      <div id="pay-ref-wrap" class="upos-pay-ref">
        <label id="pay-ref-label" for="b-pay-ref">Reference / Transaction No</label>
        <input type="text" class="form-control" id="b-pay-ref" maxlength="40" placeholder="Enter UTR / Auth / Transaction No">
      </div>

      <div id="split-pay-wrap" style="display:none;background:rgba(22,163,74,.08);padding:7px;border-radius:8px;border:1.5px solid #16a34a">
        <div id="split-rows"></div>
        <button type="button" onclick="addSplitRow()" style="width:100%;margin-top:4px;padding:5px;border:1.5px dashed #16a34a;border-radius:6px;background:none;color:#15803d;font-weight:700;cursor:pointer;font-size:10.5px"><i class="fas fa-plus"></i> Add Payment Row</button>
        <div style="margin-top:5px;display:flex;justify-content:space-between;font-size:10.5px;font-weight:700">
          <span style="color:#15803d">Paid: <span id="split-paid-lbl">₹0.00</span></span>
          <span style="color:#dc2626">Pending: <span id="split-pending-lbl">₹0.00</span></span>
        </div>
      </div>

      <div id="pkg-pay-wrap" style="display:none;background:#f8f5ff;padding:7px;border-radius:8px;border:1.5px solid #6f42c1">
        <select class="form-control" id="b-pay-pkg-id" style="height:30px;font-size:11.5px;border-color:#6f42c1"><option value="">Choose Package...</option></select>
        <div id="pkg-balance-note" style="font-size:10px;color:#6f42c1;margin-top:3px;font-weight:600"></div>
      </div>

      <div id="discount-card-wrap" style="display:none;background:#fff8ec;padding:7px;border-radius:8px;border:1.5px solid var(--primary)">
        <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;font-size:11px;margin-bottom:5px">
          <label style="cursor:pointer"><input type="radio" name="dc_pct" value="10" onchange="updateDiscountCardPct()"> 10%</label>
          <label style="cursor:pointer"><input type="radio" name="dc_pct" value="20" onchange="updateDiscountCardPct()"> 20%</label>
          <label style="cursor:pointer"><input type="radio" name="dc_pct" value="30" onchange="updateDiscountCardPct()" checked> 30%</label>
          <label style="cursor:pointer;display:inline-flex;align-items:center;gap:4px">
            <input type="radio" name="dc_pct" value="custom" onchange="updateDiscountCardPct()"> Custom
            <input type="number" id="dc-custom-pct" min="0" max="100" step="0.5" placeholder="%"
                   style="display:none;width:54px;height:24px;padding:1px 5px;font-size:11px;font-weight:700;border:1px solid var(--primary);border-radius:5px;background:var(--surface);color:var(--text)"
                   oninput="applyCustomDiscountCardPct(this.value)">
          </label>
        </div>
        <input class="form-control" id="b-approval-code" placeholder="Approval code..." style="height:28px;font-size:11.5px">
      </div>

      <div class="upos-inputs-row">
        <div>
          <label>Date</label>
          <input class="form-control" id="b-invoice-date" type="date">
        </div>
        <div>
          <label>
            <span id="disc-label">Disc (%)</span>
            <span style="display:inline-flex;gap:2px">
              <button type="button" id="disc-type-amt" onclick="setDiscType('amt')" style="border:none;border-radius:4px;padding:0 4px;font-size:9px;cursor:pointer;background:transparent;color:var(--muted)">₹</button>
              <button type="button" id="disc-type-pct" onclick="setDiscType('pct')" style="border:none;border-radius:4px;padding:0 4px;font-size:9px;cursor:pointer;background:var(--primary);color:#fff">%</button>
            </span>
          </label>
          <input class="form-control" id="b-discount" type="number" value="0" oninput="recalc()" style="font-weight:700">
        </div>
        <div>
          <label>
            <span>Recv (₹)</span>
            <button type="button" class="upos-exact-btn" onclick="uposFillExact()" title="Fill exact total">Exact</button>
          </label>
          <input class="form-control" id="b-received" type="number" oninput="calcChange()" style="font-weight:800;color:var(--primary)">
        </div>
      </div>
      <input class="form-control" id="b-discount-remarks" type="text" placeholder="Discount remarks..." style="display:none;height:28px;font-size:11px">

      <div class="upos-change-line">
        <span>Change to Return</span>
        <strong id="pay-change" style="color:var(--green);font-size:12.5px">₹0.00</strong>
      </div>

      <div class="upos-action-row">
        <button type="button" class="btn btn-outline" onclick="holdBill()"><i class="fas fa-pause-circle"></i> Hold</button>
        <button type="button" class="btn btn-primary" onclick="createInvoice()"><i class="fas fa-check-circle"></i> Save &amp; Print</button>
      </div>
    </div>
  </aside>
</div>

<script>
window.__UPOS_CATS__ = <?= json_encode($preloadCats, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS) ?>;
window.__UPOS_SVCS__ = <?= json_encode($preloadSvcs, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS) ?>;
</script>

<div class="card" id="recent-tx">
  <div class="card-header">
    <span class="card-title">Recent Transactions</span>
    <div style="display:flex;gap:8px;align-items:center">
      <input type="date" id="inv-date" class="form-control" style="width:150px;padding:6px 10px" onchange="loadInvoices()">
      <button class="btn btn-outline btn-sm" onclick="loadInvoices()"><i class="fas fa-sync"></i></button>
    </div>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th style="text-align:left">Invoice #</th>
          <th style="text-align:left">Date</th>
          <th style="text-align:left">Customer</th>
          <th style="text-align:right">Amount</th>
          <th style="text-align:center">Mode</th>
          <th style="text-align:center">Status</th>
          <th style="text-align:center">Actions</th>
        </tr>
      </thead>
      <tbody id="inv-tbody"></tbody>
    </table>
  </div>
</div>

<script>
const TAX_INCLUSIVE = <?= $taxInclusive ?>; // set in Admin → Settings → Tax Mode

let lines = [], payMode = 'cash', lastInvoiceId = null, discType = 'pct';
let splitRows = [{ mode: 'cash', amount: 0, ref: '' }, { mode: 'upi', amount: 0, ref: '' }];

let sysSettings = {};

// Helper: given a service price and gst_rate, return {taxable, tax, total}
function calcLineTax(rate, qty, gst_rate) {
    const lineAmt = qty * rate;
    if (TAX_INCLUSIVE) {
        const taxable = lineAmt / (1 + gst_rate / 100);
        const tax     = lineAmt - taxable;
        return { taxable, tax, total: lineAmt };
    } else {
        const taxable = lineAmt;
        const tax     = lineAmt * (gst_rate / 100);
        return { taxable, tax, total: lineAmt + tax };
    }
}

document.addEventListener('DOMContentLoaded', async () => {
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('inv-date').value = today;
    const billDateEl = document.getElementById('b-invoice-date');
    billDateEl.value = today;
    billDateEl.max = today;
    loadInvoices();
    refreshHeldCount();
    setPayMode('cash');
    setDiscType('pct');

    // Fetch necessary settings
    const s = await apiCall('/api/settings/get.php?keys=company_name,whatsapp_enabled,whatsapp_api_link,print_enabled,default_print_format');
    if (s.success) sysSettings = s.settings;

    // Handle booking_id from URL
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('booking_id')) loadBooking(urlParams.get('booking_id'));
});

async function loadBooking(bid) {
    const d = await apiCall(`/api/bookings/index.php?booking_id=${bid}`);
    if (!d.success || !d.bookings.length) {
        toast('Could not load booking details', 'error');
        return;
    }
    const b = d.bookings[0];
    await applyBookingToCart(b, true);
}

async function applyBookingToCart(b, setCustomer = true) {
    // Sync outlet & staff dropdown to the booking's branch if owner can switch outlets
    const outletEl = document.getElementById('b-outlet');
    if (outletEl && b.OUTLET_ID && outletEl.tagName === 'SELECT' && String(outletEl.value) !== String(b.OUTLET_ID)) {
        outletEl.value = b.OUTLET_ID;
        await reloadStaffForOutlet(b.OUTLET_ID);
    }

    if (setCustomer && b.CUSTOMER_ID) {
        pickCust(b.CUSTOMER_ID, b.customer_name || 'Customer', true);
    }

    const items = Array.isArray(b.items) ? b.items : [];
    if (items.length) {
        lines = items.map(it => {
            const rate = parseFloat(it.PRICE || it.svc_price || 0);
            const assignedEmployees = [];
            if (it.THERAPIST_ID && it.therapist_name) {
                assignedEmployees.push({ id: it.THERAPIST_ID, name: it.therapist_name, percent: 100 });
            }
            return {
                type: 'service',
                id: it.SERVICE_ID,
                name: it.SERVICE_NAME || 'Service',
                qty: 1,
                rate: rate,
                original_rate: rate,
                gst_rate: parseFloat(it.GST_RATE ?? 18),
                hsn: it.HSN_CODE || '999721',
                is_discountable: parseInt(it.IS_DISCOUNTABLE) !== 0 ? 1 : 0,
                employees: assignedEmployees
            };
        });
        const staffEl = document.getElementById('b-staff');
        if (staffEl && items[0].THERAPIST_ID && [...staffEl.options].some(o => String(o.value) === String(items[0].THERAPIST_ID))) {
            staffEl.value = items[0].THERAPIST_ID;
        }
        renderLines();
        toast(`Loaded ${items.length} booked service${items.length > 1 ? 's' : ''} for ${b.customer_name || 'customer'}`, 'success');
    } else {
        toast(`Selected ${b.customer_name || 'customer'} (no services attached to booking)`, 'info');
    }
}

async function autoDetectCustomerBooking(custId) {
    if (!custId || lines.length > 0) return;
    const today = new Date().toISOString().split('T')[0];
    const d = await apiCall(`/api/bookings/index.php?date=${today}&customer_id=${encodeURIComponent(custId)}`);
    if (!d.success || !Array.isArray(d.bookings)) return;
    const active = d.bookings.find(b => !['cancelled', 'completed'].includes(String(b.STATUS || '').toLowerCase()) && Array.isArray(b.items) && b.items.length > 0);
    if (active && lines.length === 0) {
        await applyBookingToCart(active, false);
    }
}

async function reloadStaffForOutlet(outletId) {
    const sel = document.getElementById('b-staff');
    const prevValue = sel.value;
    const d = await apiCall(`/api/employees/index.php?outlet_id=${encodeURIComponent(outletId)}&status=active`);
    if (!d.success) return;
    sel.innerHTML = '<option value="">Select Staff</option>' + d.employees.map(e =>
        `<option value="${e.EMP_ID}">${e.EMP_NAME}${e.DESIGNATION ? ' (' + e.DESIGNATION + ')' : ''}</option>`
    ).join('');
    if ([...sel.options].some(o => o.value === prevValue)) sel.value = prevValue;
    refreshHeldCount();
}

async function searchItems(q) {
    const results = document.getElementById('item-results');
    if (q.length < 2) { results.style.display = 'none'; return; }
    
    const d = await apiCall(`/api/billing/search_items.php?q=${encodeURIComponent(q)}`);
    if (!d.success) return;
    itemSelectedIdx = -1;
    
    if (d.items.length === 0) {
        results.style.display = 'block';
        results.innerHTML = '<div style="padding:15px; text-align:center; color:var(--red)">❌ No items found for this scan/search</div>';
        return;
    }

    // Auto-add on exact barcode match
    const barcodeMatch = d.items.find(it => it.is_barcode_match);
    if (barcodeMatch) {
        addItem(barcodeMatch.type, barcodeMatch.id, barcodeMatch.name, barcodeMatch.price, barcodeMatch.gst, barcodeMatch.hsn, barcodeMatch.is_discountable);
        results.style.display = 'none';
        return;
    }

    results.style.display = 'block';
    results.innerHTML = d.items.map((it, idx) => `
        <div class="dropdown-item" id="item-res-${idx}" onmousedown="addItem('${it.type}', ${it.id}, '${it.name.replace(/'/g, "\\'")}', ${it.price}, ${it.gst}, '${it.hsn}', ${it.is_discountable})">
            <div style="display:flex; justify-content:space-between; align-items:center">
                <div>
                    <div style="font-weight:700">${it.name} ${it.is_discountable == 0 ? '<i class="fas fa-ban" title="Non-Discountable" style="color:var(--red); font-size:10px"></i>' : ''}</div>
                    <div style="font-size:11px">
                        ${it.type === 'service' ? '<span style="color:var(--green)">● Service</span>' : '<span style="color:var(--red)">● Product</span>'}
                        ${it.type === 'product' ? (it.is_retail ? '<span class="badge bg-green" style="margin-left:10px">Retail</span>' : '<span class="badge bg-muted" style="margin-left:10px">Consumable</span>') : ''}
                    </div>
                </div>
                <div style="text-align:right">
                    <div style="font-weight:800">₹${it.price}</div>
                    <div style="font-size:10px; color:var(--muted)">GST ${it.gst}%</div>
                </div>
            </div>
        </div>
    `).join('');
}

// Add Keyboard Support to Search
document.getElementById('search-item').addEventListener('keydown', e => handleSearchKey(e, 'item-results', 'item-res', 'item'));
document.getElementById('b-cust-q').addEventListener('keydown', e => handleSearchKey(e, 'b-cust-dd', 'cust-res', 'cust'));

let itemSelectedIdx = -1, custSelectedIdx = -1;

function handleSearchKey(e, ddId, resIdPrefix, indexKey) {
    const dd = document.getElementById(ddId);
    if (dd.style.display === 'none') return;
    const items = dd.querySelectorAll('.dropdown-item');
    if (!items.length) return;
    
    let idx = (indexKey === 'item') ? itemSelectedIdx : custSelectedIdx;

    if (e.key === 'ArrowDown') {
        e.preventDefault();
        idx = Math.min(idx + 1, items.length - 1);
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        idx = Math.max(idx - 1, 0);
    } else if (e.key === 'Enter') {
        e.preventDefault();
        const target = idx > -1 ? idx : 0; // default to first item if none highlighted
        if (items[target]) {
            items[target].dispatchEvent(new MouseEvent('mousedown'));
            idx = -1;
        }
    } else if (e.key === 'Escape') {
        dd.style.display = 'none';
        idx = -1;
    }

    if (indexKey === 'item') itemSelectedIdx = idx; else custSelectedIdx = idx;
    highlightItem(items, idx);
}

function highlightItem(items, idx) {
    items.forEach((it, i) => {
        it.style.background = i === idx ? 'var(--primary-light)' : '';
        it.style.color = i === idx ? 'var(--primary)' : '';
        if (i === idx) it.scrollIntoView({ block: 'nearest' });
    });
}

function addItem(type, id, name, price, gst, hsn, is_discountable) {
    // Check if item already exists in bill (for products/barcodes)
    const existing = lines.find(l => l.id === id && l.type === type);
    if (existing) {
        existing.qty++;
        toast(`Increased quantity for ${name}`, 'info');
        renderLines();
        document.getElementById('search-item').value = '';
        document.getElementById('item-results').style.display = 'none';
        return;
    }

    const staffId = document.getElementById('b-staff').value;
    let assignedEmployees = [];
    
    if (staffId) {
        const staffName = document.querySelector(`#b-staff option[value="${staffId}"]`).textContent;
        assignedEmployees.push({ id: staffId, name: staffName, percent: 100 });
    }

    lines.push({
        type, id, name, qty: 1, rate: price, original_rate: price, gst_rate: gst, hsn,
        is_discountable: parseInt(is_discountable) !== 0 ? 1 : 0,
        employees: assignedEmployees
    });
    document.getElementById('search-item').value = '';
    document.getElementById('item-results').style.display = 'none';
    if (typeof uposQuery !== 'undefined') uposQuery = '';
    renderLines();
    // Return focus to service search for next item
    setTimeout(() => document.getElementById('search-item').focus(), 50);
}

function openSplitModal(index) {
    _currentSplitIndex = index;
    const l = lines[index];
    tempSplit = JSON.parse(JSON.stringify(l.employees));
    if (!tempSplit.length) tempSplit.push({ id: '', name: '', percent: 100 });

    showModal(`
        <div class="modal-header">
            <h3 class="modal-title">👤 Assign Staff — ${l.name}</h3>
            <button class="modal-close" onclick="closeModal()">✕</button>
        </div>
        <div style="padding:18px 20px 20px">
            <div id="split-slots"></div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal()">Cancel</button>
            <button class="btn btn-primary" style="min-width:160px" onclick="saveSplit(${index})">
                <i class="fas fa-check"></i> Confirm
            </button>
        </div>
    `);
    renderSplitUI(index);
}

let tempSplit = [];
function renderSplitUI(index) {
    const allStaff = Array.from(document.querySelectorAll('#b-staff option')).filter(o => o.value).map(o => ({ id: o.value, name: o.textContent.trim() }));
    const container = document.getElementById('split-slots');

    let html = tempSplit.map((emp, slotIdx) => `
        <div style="margin-bottom:18px">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px">
                <div style="font-size:12px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.5px">
                    ${slotIdx === 0 ? 'Primary Staff' : 'Second Staff'}
                </div>
                ${slotIdx > 0 ? `<button onclick="removeTempEmp(${slotIdx})" style="background:none;border:none;color:var(--red);cursor:pointer;font-size:12px;font-weight:700"><i class="fas fa-times"></i> Remove</button>` : ''}
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:10px">
                ${allStaff.map(s => `
                    <button onclick="selectTempEmp(${slotIdx}, '${s.id}', '${s.name.replace(/'/g,"\\'")}')"
                        style="padding:8px 14px;border-radius:20px;border:2px solid ${emp.id == s.id ? 'var(--primary)' : 'var(--border)'};
                               background:${emp.id == s.id ? 'var(--primary)' : 'var(--surface2)'};
                               color:${emp.id == s.id ? '#fff' : 'var(--text)'};
                               font-weight:700;font-size:12px;cursor:pointer;transition:.15s;white-space:nowrap">
                        ${emp.id == s.id ? '✓ ' : ''}${s.name}
                    </button>`).join('')}
            </div>
            ${emp.id ? `
            <div style="display:flex;align-items:center;gap:10px;background:var(--surface2);padding:10px 14px;border-radius:10px">
                <span style="font-size:13px;font-weight:700;color:var(--text);flex:1">
                    <i class="fas fa-user" style="color:var(--primary)"></i> ${emp.name}
                </span>
                <span style="font-size:12px;color:var(--muted)">Split %</span>
                <input type="number" min="1" max="100" value="${emp.percent}"
                    oninput="updateTempEmp(${slotIdx}, 'percent', this.value)"
                    style="width:70px;padding:6px 8px;border:1.5px solid var(--primary);border-radius:8px;font-weight:800;font-size:14px;text-align:center">
                <span style="font-weight:800;color:var(--primary)">%</span>
            </div>` : `<div style="font-size:12px;color:var(--muted);font-style:italic;padding:6px 0">Tap a name above to select</div>`}
        </div>
    `).join('');

    // Split total indicator
    const total = tempSplit.reduce((s, e) => s + (parseFloat(e.percent) || 0), 0);
    const totalColor = total === 100 ? 'var(--green,#22c55e)' : 'var(--red,#ef4444)';
    html += `
        <div style="display:flex;align-items:center;justify-content:space-between;background:var(--primary-light);padding:12px 16px;border-radius:10px;margin-top:4px">
            <span style="font-weight:700;color:var(--primary)">Total Split</span>
            <span style="font-size:20px;font-weight:900;color:${totalColor}">${total}%</span>
        </div>`;

    if (tempSplit.length < 2) {
        html += `<button onclick="addEmployeeToSplit(${index})"
            style="width:100%;margin-top:12px;padding:10px;border:2px dashed var(--border);border-radius:10px;background:none;cursor:pointer;color:var(--muted);font-size:13px;font-weight:700;transition:.15s"
            onmouseover="this.style.borderColor='var(--primary)';this.style.color='var(--primary)'"
            onmouseout="this.style.borderColor='var(--border)';this.style.color='var(--muted)'">
            <i class="fas fa-user-plus"></i> Add Second Staff
        </button>`;
    }

    container.innerHTML = html;
    document.getElementById('split-total-pct') && (document.getElementById('split-total-pct').textContent = total + '%');
}

function selectTempEmp(slotIdx, id, name) {
    tempSplit[slotIdx].id   = id;
    tempSplit[slotIdx].name = name;
    renderSplitUI(_currentSplitIndex);
}

let _currentSplitIndex = 0;
function openSplitModal_orig() {} // placeholder

function addEmployeeToSplit(index) {
    if (tempSplit.length >= 2) return;
    tempSplit.push({ id: '', name: '', percent: 50 });
    if (tempSplit[0].percent === 100) tempSplit[0].percent = 50;
    renderSplitUI(index);
}

function removeTempEmp(i) {
    tempSplit.splice(i, 1);
    if (tempSplit.length === 1) tempSplit[0].percent = 100;
    renderSplitUI();
}

function updateTempEmp(i, field, val) {
    if (field === 'id') {
        tempSplit[i].id = val;
        const allStaff = Array.from(document.querySelectorAll('#b-staff option'));
        const opt = allStaff.find(o => o.value == val);
        tempSplit[i].name = opt ? opt.textContent : '';
    } else {
        tempSplit[i].percent = parseFloat(val) || 0;
    }
    renderSplitUI(_currentSplitIndex);
}

function saveSplit(index) {
    const total = tempSplit.reduce((sum, e) => sum + e.percent, 0);
    if (total !== 100) return toast('Total split must be exactly 100%', 'warning');
    if (tempSplit.some(e => !e.id)) return toast('Please select employees for all slots', 'warning');
    
    lines[index].employees = JSON.parse(JSON.stringify(tempSplit));
    tempSplit = [];
    closeModal();
    renderLines();
}

async function openBrowseMenu() {
    const [cRes, sRes] = await Promise.all([
        apiCall('/api/services/categories.php'),
        apiCall('/api/services/index.php')
    ]);
    
    if (!cRes.success || !sRes.success) return;
    
    const cats = cRes.categories;
    const services = sRes.services;

    showModal(`
        <div class="modal-header">
            <h3 class="modal-title">Service Menu</h3>
            <button class="modal-close" onclick="closeModal()">✕</button>
        </div>
        <div style="padding:20px; max-height:80vh; overflow-y:auto">
            <div style="display:flex; gap:10px; margin-bottom:20px; overflow-x:auto; padding-bottom:5px">
                <button class="btn btn-sm btn-outline active" onclick="filterBrowse('all')">All</button>
                ${cats.map(c => `<button class="btn btn-sm btn-outline" onclick="filterBrowse(${c.CAT_ID})">${c.CAT_NAME}</button>`).join('')}
            </div>
            <div id="browse-grid" style="display:grid; grid-template-columns:repeat(auto-fill, minmax(180px, 1fr)); gap:12px">
                ${services.map(s => `
                    <div class="svc-card" onclick="addItem('service', ${s.SERVICE_ID}, '${s.SERVICE_NAME.replace(/'/g, "\\'")}', ${s.PRICE}, ${s.GST_RATE}, '${s.HSN_CODE}', ${s.IS_DISCOUNTABLE}); closeModal();" 
                        style="background:var(--surface2); border:1px solid var(--border); border-radius:12px; padding:15px; cursor:pointer; transition:0.2s"
                        data-cat="${s.CAT_ID}">
                        <div style="font-weight:700; font-size:14px; margin-bottom:4px">${s.SERVICE_NAME} ${s.IS_DISCOUNTABLE == 0 ? '<i class="fas fa-ban" style="color:var(--red); font-size:10px"></i>' : ''}</div>
                        <div style="color:var(--primary); font-weight:800">₹${s.PRICE}</div>
                        <div style="font-size:10px; color:var(--muted); margin-top:5px">${s.CAT_NAME} | ${s.DURATION_MINS}m</div>
                    </div>
                `).join('')}
            </div>
        </div>
    `);
}

function filterBrowse(catId) {
    document.querySelectorAll('#browse-grid .svc-card').forEach(el => {
        el.style.display = (catId === 'all' || el.dataset.cat == catId) ? 'block' : 'none';
    });
    // Update active tab styling
    event.target.parentElement.querySelectorAll('.btn').forEach(b => b.classList.remove('active'));
    event.target.classList.add('active');
}

function renderLines() {
    const list = document.getElementById('line-items');
    const noItems = document.getElementById('no-items');
    if (noItems) noItems.style.display = lines.length ? 'none' : 'block';
    const cnt = document.getElementById('cart-count-badge');
    if (cnt) cnt.textContent = lines.reduce((s, l) => s + (parseFloat(l.qty) || 1), 0);

    list.innerHTML = lines.map((l, i) => {
        const { total } = calcLineTax(l.rate, l.qty, l.gst_rate);
        const staffTxt = l.employees.length
            ? l.employees.map(e => `${(e.name || 'Staff').split(' (')[0]} (${e.percent}%)`).join(', ')
            : 'Assign staff';
        const staffStyle = l.employees.length
            ? 'background:var(--primary-light);color:var(--primary)'
            : 'background:rgba(220,38,38,.1);color:var(--red)';
        return `
        <div class="upos-cart-card">
          <div class="upos-cart-top">
            <div style="min-width:0;flex:1">
              <div class="upos-cart-name">${l.name}</div>
              <div style="display:flex;gap:5px;flex-wrap:wrap;margin-top:4px;align-items:center">
                <span style="font-size:9.5px;font-weight:700;padding:1px 6px;border-radius:999px;${l.type==='service'?'background:rgba(22,163,74,.12);color:var(--green)':'background:rgba(100,116,139,.15);color:var(--muted)'}">${l.type==='service'?'SVC':'PROD'} · ${l.gst_rate}%</span>
                <button type="button" onclick="openSplitModal(${i})" style="border:none;border-radius:999px;padding:1px 7px;font-size:10px;font-weight:700;cursor:pointer;${staffStyle}">
                  <i class="fas fa-user"></i> ${staffTxt}
                </button>
              </div>
            </div>
            <button type="button" class="upos-cart-rm" onclick="removeLine(${i})" title="Remove"><i class="fas fa-times"></i></button>
          </div>
          <div class="upos-cart-controls">
            <div class="upos-qty-stepper">
              <button type="button" onclick="updateQty(${i}, Math.max(1, ${(parseFloat(l.qty)||1) - 1}))">−</button>
              <input type="number" min="1" value="${l.qty}" onchange="updateQty(${i}, this.value)">
              <button type="button" onclick="updateQty(${i}, ${(parseFloat(l.qty)||1) + 1})">+</button>
            </div>
            <input type="number" class="upos-rate-input" value="${l.rate}" min="0" step="0.01"
                   title="Unit rate${l.rate !== l.original_rate ? ` (Original ₹${l.original_rate.toFixed(2)})` : ''}"
                   style="${l.rate !== l.original_rate ? 'border-color:var(--amber);color:var(--amber)' : ''}"
                   onchange="updateRate(${i}, this.value)">
            <div class="upos-line-total">₹${total.toFixed(0)}</div>
          </div>
        </div>`;
    }).join('');
    recalc();
    if (typeof uposRenderServices === 'function' && uposServices.length) uposRenderServices();
}

function updateQty(i, val) { lines[i].qty = parseFloat(val) || 1; renderLines(); }
function updateRate(i, val) { lines[i].rate = Math.max(0, parseFloat(val) || 0); renderLines(); }
function removeLine(i) { lines.splice(i, 1); renderLines(); }

function recalc() {
    let taxableSvc = 0, taxSvc = 0;
    let taxableProd = 0, taxProd = 0;
    let subTotalDiscEligible = 0;
    
    lines.forEach(l => {
        const { taxable, tax, total: lineWithTax } = calcLineTax(l.rate, l.qty, l.gst_rate);

        if (l.type === 'service') {
            taxableSvc += taxable;
            taxSvc += tax;
        } else {
            taxableProd += taxable;
            taxProd += tax;
        }

        if (l.is_discountable !== 0) {
            subTotalDiscEligible += lineWithTax;
        }
    });

    const discVal = parseFloat(document.getElementById('b-discount').value) || 0;
    const subTotal = taxableSvc + taxSvc + taxableProd + taxProd;
    let extraDisc = 0;

    if (discType === 'pct') {
        extraDisc = (subTotalDiscEligible * discVal) / 100;
    } else {
        extraDisc = Math.min(discVal, subTotalDiscEligible);
    }

    if (extraDisc > 0) {
        document.getElementById('b-discount-remarks').style.display = 'block';
    } else {
        document.getElementById('b-discount-remarks').style.display = 'none';
        document.getElementById('b-discount-remarks').value = '';
    }

    const grand = subTotal - extraDisc;

    // Split Logic
    let pkgDeductible = taxableSvc + taxSvc; // Discount applies proportionally? 
    // Usually discount is on grand total. For simplicity, we apply it to total.
    // If user is paying via package, we need to show how much is from package.
    
    const pkgApplicable = Math.max(0, (taxableSvc + taxSvc) - (extraDisc * ((taxableSvc + taxSvc) / subTotal || 1)));
    const cashApplicable = grand - (payMode === 'package' ? pkgApplicable : 0);

    document.getElementById('t-sub').textContent = '₹' + subTotal.toFixed(2);
    document.getElementById('t-taxable').textContent = '₹' + (taxableSvc + taxableProd).toFixed(2);
    document.getElementById('t-cgst').textContent = '₹' + ((taxSvc + taxProd) / 2).toFixed(2);
    document.getElementById('t-sgst').textContent = '₹' + ((taxSvc + taxProd) / 2).toFixed(2);
    document.getElementById('t-grand').textContent = '₹' + grand.toFixed(2);

    // Update labels in summary
    const pkgNote = document.getElementById('pkg-balance-note');
    if (payMode === 'package') {
        pkgNote.innerHTML += `<div style="color:var(--primary); font-weight:700; margin-top:5px">Deducting ₹${pkgApplicable.toFixed(2)} from Package<br>Remaining ₹${cashApplicable.toFixed(2)} to be paid in Cash/Card</div>`;
        document.getElementById('b-received').value = Math.ceil(cashApplicable);
    } else if (payMode === 'split') {
        renderSplitRows(); // updates received field + pending display
        return; // calcChange called inside
    } else {
        document.getElementById('b-received').value = Math.ceil(grand);
    }

    calcChange();
}

function calcChange() {
    const grand = parseFloat(document.getElementById('t-grand').textContent.replace('₹','')) || 0;
    const received = parseFloat(document.getElementById('b-received').value) || 0;
    document.getElementById('pay-change').textContent = '₹' + (received - grand).toFixed(2);
}

// ── Split Payment (focus-safe + per-row Ref/Txn No + Fill Remainder) ──
const SPLIT_METHODS = { cash:'Cash', upi:'UPI', card:'Card', pending:'Pending' };

function getGrandTotalNum() {
    return parseFloat((document.getElementById('t-grand')?.textContent || '0').replace(/[^0-9.]/g, '')) || 0;
}

function updateSplitSummary() {
    const grand = getGrandTotalNum();
    const paid = splitRows.filter(r => r.mode !== 'pending').reduce((s, r) => s + (parseFloat(r.amount) || 0), 0);
    const pending = Math.max(0, grand - paid);
    const paidEl = document.getElementById('split-paid-lbl');
    const pendEl = document.getElementById('split-pending-lbl');
    if (paidEl) paidEl.textContent = '₹' + paid.toFixed(2);
    if (pendEl) {
        pendEl.textContent = '₹' + pending.toFixed(2);
        pendEl.style.color = pending > 0.01 ? '#dc2626' : '#16a34a';
    }
    if (payMode === 'split') {
        document.getElementById('b-received').value = paid.toFixed(2);
        calcChange();
    }
}

function fillSplitRemaining(i) {
    const grand = getGrandTotalNum();
    const others = splitRows.reduce((s, r, idx) => (idx !== i && r.mode !== 'pending') ? s + (parseFloat(r.amount) || 0) : s, 0);
    splitRows[i].amount = Math.max(0, Math.round((grand - others) * 100) / 100);
    renderSplitRows();
}

function renderSplitRows() {
    const container = document.getElementById('split-rows');
    if (!container) return;
    container.innerHTML = splitRows.map((r, i) => {
        const needsRef = (r.mode === 'upi' || r.mode === 'card');
        const refPh = r.mode === 'upi' ? 'UPI Ref / UTR No (optional)' : 'Card Txn / Auth / Last 4 digits';
        return `
        <div class="split-row-card">
          <div class="split-row-top">
            <div class="split-mode-pills">
              ${Object.entries(SPLIT_METHODS).map(([k, v]) => `
                <button type="button" class="split-pill ${r.mode === k ? 'active' : ''}" onclick="splitRows[${i}].mode='${k}'; renderSplitRows()">${v}</button>
              `).join('')}
            </div>
            ${splitRows.length > 1
              ? `<button type="button" onclick="removeSplitRow(${i})" style="background:none;border:none;color:#dc2626;cursor:pointer;font-size:13px;padding:0 3px" title="Remove">✕</button>`
              : ''}
          </div>
          <div class="split-amt-line">
            <input type="number" min="0" step="0.01" value="${r.amount ? r.amount : ''}" placeholder="Amount ₹"
                   oninput="splitRows[${i}].amount=parseFloat(this.value)||0; updateSplitSummary()">
            ${r.mode !== 'pending'
              ? `<button type="button" class="upos-exact-btn" style="height:29px;padding:0 8px;font-size:10px" onclick="fillSplitRemaining(${i})" title="Fill remaining balance">Fill</button>`
              : ''}
          </div>
          ${needsRef ? `<input type="text" maxlength="60" class="split-ref-input" value="${String(r.ref || '').replace(/"/g, '&quot;')}" placeholder="${refPh}" oninput="splitRows[${i}].ref=this.value">` : ''}
        </div>`;
    }).join('');
    updateSplitSummary();
}

function addSplitRow() {
    const used = splitRows.map(r => r.mode);
    const available = Object.keys(SPLIT_METHODS).find(k => k !== 'pending' && !used.includes(k)) || 'upi';
    splitRows.push({ mode: available, amount: 0, ref: '' });
    renderSplitRows();
}

function removeSplitRow(i) {
    splitRows.splice(i, 1);
    renderSplitRows();
}

function getSplitTotal() {
    return splitRows.filter(r => r.mode !== 'pending').reduce((s, r) => s + (parseFloat(r.amount) || 0), 0);
}
// ────────────────────────────────────────────────────

function setPayMode(mode) {
    payMode = mode;
    document.querySelectorAll('.upos-pay-grid .pay-btn').forEach(btn => btn.classList.remove('active'));
    const active = document.getElementById('btn-pay-' + mode);
    if (active) active.classList.add('active');

    document.getElementById('pkg-pay-wrap').style.display = (mode === 'package') ? 'block' : 'none';
    document.getElementById('discount-card-wrap').style.display = (mode === 'discount_card') ? 'block' : 'none';
    document.getElementById('split-pay-wrap').style.display = (mode === 'split') ? 'block' : 'none';

    // Show clean Reference / Transaction No input for UPI, Card, Package, or Credit
    const refWrap = document.getElementById('pay-ref-wrap');
    const refLbl  = document.getElementById('pay-ref-label');
    const refInp  = document.getElementById('b-pay-ref');
    if (refWrap && refLbl && refInp) {
        if (mode === 'upi') {
            refWrap.style.display = 'block';
            refLbl.textContent = 'UPI Reference / UTR No';
            refInp.placeholder = 'e.g. 436123456789 (UTR / Txn ID)';
        } else if (mode === 'card') {
            refWrap.style.display = 'block';
            refLbl.textContent = 'Card Auth / Txn Reference No';
            refInp.placeholder = 'e.g. Approval code / Slip / Last 4 digits';
        } else if (mode === 'credit') {
            refWrap.style.display = 'block';
            refLbl.textContent = 'Credit Note / Reference';
            refInp.placeholder = 'Optional note / due promise';
        } else {
            refWrap.style.display = 'none';
        }
    }

    if (mode === 'credit') {
        document.getElementById('b-received').value = 0;
        document.getElementById('b-received').readOnly = true;
        document.getElementById('b-received').style.opacity = 0.5;
    } else if (mode === 'split') {
        document.getElementById('b-received').readOnly = true;
        document.getElementById('b-received').style.opacity = 0.7;
        renderSplitRows();
    } else {
        document.getElementById('b-received').readOnly = false;
        document.getElementById('b-received').style.opacity = 1;
    }

    const discInput = document.getElementById('b-discount');
    if (mode === 'discount_card') {
        setDiscType('pct');
        updateDiscountCardPct();
    } else {
        discInput.readOnly = false;
        discInput.style.opacity = 1;
        if (['10','20','30'].includes(discInput.value) && discType === 'pct') discInput.value = 0;
    }
    recalc();
    if (mode === 'split') updateSplitSummary();
}

function updateDiscountCardPct() {
    if (payMode !== 'discount_card') return;
    const checked = document.querySelector('input[name="dc_pct"]:checked');
    if (!checked) return;
    const val = checked.value;
    const discInput = document.getElementById('b-discount');
    const customInp = document.getElementById('dc-custom-pct');

    if (val === 'custom') {
        if (customInp) {
            customInp.style.display = 'inline-block';
            customInp.focus();
            discInput.value = Math.min(100, Math.max(0, parseFloat(customInp.value) || 0));
        }
        discInput.readOnly = false;
        discInput.style.opacity = 1;
    } else {
        if (customInp) customInp.style.display = 'none';
        discInput.value = val;
        discInput.readOnly = true;
        discInput.style.opacity = 0.6;
    }
    recalc();
}

function applyCustomDiscountCardPct(raw) {
    if (payMode !== 'discount_card') return;
    const val = Math.min(100, Math.max(0, parseFloat(raw) || 0));
    document.getElementById('b-discount').value = val;
    recalc();
}

async function createInvoice() {
    const custId = document.getElementById('b-cust-id').value;
    if (!custId) return toast('Select a customer', 'warning');
    if (!lines.length) return toast('Add items to invoice', 'warning');

    const pkgId = document.getElementById('b-pay-pkg-id').value;
    if (payMode === 'package' && !pkgId) return toast('Select a package to redeem','warning');

    const approvalCode = (payMode === 'discount_card')
        ? document.getElementById('b-approval-code').value.trim()
        : (document.getElementById('b-pay-ref')?.value.trim() || '');
    if (payMode === 'discount_card' && !approvalCode) return toast('Enter the approval code from the card machine', 'warning');

    // Validation: All services must have staff
    const missingStaff = lines.some(l => l.type === 'service' && (!l.employees || l.employees.length === 0));
    if (missingStaff) return toast('All services must have at least one employee assigned.', 'error');

    // Validate split payment
    if (payMode === 'split') {
        const nonPendingRows = splitRows.filter(r => r.mode !== 'pending');
        if (!nonPendingRows.length || nonPendingRows.every(r => !r.amount)) {
            return toast('Enter at least one payment amount in Split Payment', 'error');
        }
    }

    const invoiceDate = document.getElementById('b-invoice-date').value;
    const today = new Date().toISOString().split('T')[0];
    if (invoiceDate > today) return toast('Bill date cannot be in the future', 'error');

    const payload = {
        customer_id: custId,
        outlet_id: document.getElementById('b-outlet').value,
        payment_mode: payMode,
        invoice_date: invoiceDate,
        approval_code: approvalCode,
        reference_no: approvalCode,
        customer_package_id: pkgId,
        extra_discount: calculateExtraDisc(),
        discount_type: discType,
        discount_value: parseFloat(document.getElementById('b-discount').value) || 0,
        discount_remarks: document.getElementById('b-discount-remarks').value,
        received: document.getElementById('b-received').value,
        items: lines,
        split_payments: payMode === 'split' ? splitRows.map(r => ({ mode: r.mode, amount: parseFloat(r.amount) || 0, reference: (r.ref || '').trim() })) : []
    };

    const d = await apiCall('/api/billing/save_invoice.php', 'POST', payload);
    if (d.success) {
        lastInvoiceId = d.invoice_id;
        
        // Reset Form
        lines = [];
        splitRows = [{ mode: 'cash', amount: 0, ref: '' }, { mode: 'upi', amount: 0, ref: '' }];
        document.getElementById('b-cust-id').value = '';
        document.getElementById('b-cust-q').value = '';
        document.getElementById('b-discount').value = 0;
        setDiscType('pct');
        document.getElementById('b-received').value = 0;
        document.getElementById('b-pay-pkg-id').innerHTML = '<option value="">Choose Package...</option>';
        document.getElementById('pkg-balance-note').textContent = '';
        document.getElementById('b-approval-code').value = '';
        if (document.getElementById('b-pay-ref')) document.getElementById('b-pay-ref').value = '';
        if (document.getElementById('b-invoice-date')) document.getElementById('b-invoice-date').value = new Date().toISOString().split('T')[0];
        setPayMode('cash');
        renderLines();
        loadInvoices();
        
        // Show Success Modal
        showBillSuccessModal(d);
    } else {
        toast(d.error || 'Failed to save', 'error');
    }
}

// ── Hold / Resume Bill ──────────────────────────────────────────────
// Parks the in-progress cart (items, customer if picked, discount, pay
// mode) without finalizing it, so the same or a different terminal at this
// outlet can bring it straight back later — e.g. the guest steps out mid-
// bill. No payment happens here; resuming just repopulates the classic
// billing form exactly as it was, same as a completed sale would reset it.
async function holdBill() {
    if (!lines.length) return toast('Add items to hold', 'warning');

    const outletId = document.getElementById('b-outlet').value;
    const custId   = document.getElementById('b-cust-id').value;
    const custName = document.getElementById('b-cust-q').value;

    const payload = {
        lines,
        customer_id: custId || null,
        customer_name: custName || null,
        outlet_id: outletId,
        pay_mode: payMode,
        disc_type: discType,
        discount_value: parseFloat(document.getElementById('b-discount').value) || 0,
        discount_remarks: document.getElementById('b-discount-remarks').value,
        received: document.getElementById('b-received').value,
        approval_code: document.getElementById('b-approval-code').value,
        pkg_id: document.getElementById('b-pay-pkg-id').value,
        invoice_date: (document.getElementById('b-invoice-date') ? document.getElementById('b-invoice-date').value : new Date().toISOString().split('T')[0]),
        split_rows: splitRows,
    };
    const totalAmount = lines.reduce((s, l) => s + (l.rate * l.qty), 0);

    const d = await apiCall('/api/billing/hold_bill.php', 'POST', {
        outlet_id: outletId, customer_id: custId || null, customer_name: custName || null,
        item_count: lines.length, total_amount: totalAmount, payload
    });
    if (!d.success) return toast(d.error || 'Failed to hold bill', 'error');

    // Reset the form exactly like a completed sale does, minus the success modal
    lines = [];
    splitRows = [{ mode: 'cash', amount: 0 }, { mode: 'card', amount: 0 }];
    document.getElementById('b-cust-id').value = '';
    document.getElementById('b-cust-q').value = '';
    document.getElementById('b-discount').value = 0;
    setDiscType('pct');
    document.getElementById('b-received').value = 0;
    document.getElementById('b-pay-pkg-id').innerHTML = '<option value="">Choose Package...</option>';
    document.getElementById('pkg-balance-note').textContent = '';
    document.getElementById('b-approval-code').value = '';
    if (document.getElementById('b-invoice-date')) document.getElementById('b-invoice-date').value = new Date().toISOString().split('T')[0];
    setPayMode('cash');
    renderLines();

    toast('Bill held — resume it anytime from Held Bills', 'success');
    refreshHeldCount();
}

// holdBill() handles the unified single POS cart directly.

function timeAgoShort(dt) {
    const mins = Math.max(0, Math.round((Date.now() - new Date(dt.replace(' ', 'T'))) / 60000));
    if (mins < 1) return 'just now';
    if (mins < 60) return `${mins}m ago`;
    const hrs = Math.round(mins / 60);
    if (hrs < 24) return `${hrs}h ago`;
    return `${Math.round(hrs / 24)}d ago`;
}

async function showHeldBills() {
    const outletId = document.getElementById('b-outlet').value;
    const d = await apiCall(`/api/billing/list_held.php?outlet_id=${outletId}`);
    if (!d.success) return toast(d.error || 'Failed to load held bills', 'error');

    if (!d.rows.length) {
        showModal(`
            <div class="modal-header">
                <h3 class="modal-title">Held Bills</h3>
                <button class="modal-close" onclick="closeModal()">✕</button>
            </div>
            <div style="padding:30px; text-align:center; color:var(--muted)">No bills currently on hold.</div>
        `);
        return;
    }

    const rowsHtml = d.rows.map(r => `
        <tr>
            <td>
                <div style="font-weight:700">${r.CUSTOMER_NAME || 'Unnamed hold'}</div>
                <div style="font-size:11px; color:var(--muted)">${r.ITEM_COUNT} item${r.ITEM_COUNT == 1 ? '' : 's'} · held ${timeAgoShort(r.CREATED_AT)}${r.created_by_name ? ' · by ' + r.created_by_name : ''}</div>
            </td>
            <td style="text-align:right; font-weight:700">₹${parseFloat(r.TOTAL_AMOUNT).toFixed(2)}</td>
            <td style="text-align:right; white-space:nowrap">
                <button class="btn btn-primary btn-sm" onclick="resumeHeldBill(${r.HOLD_ID})"><i class="fas fa-play"></i> Resume</button>
                <button class="btn btn-outline btn-sm" style="color:var(--red)" onclick="discardHeldBill(${r.HOLD_ID})"><i class="fas fa-trash"></i></button>
            </td>
        </tr>
    `).join('');

    showModal(`
        <div class="modal-header">
            <h3 class="modal-title">Held Bills (${d.rows.length})</h3>
            <button class="modal-close" onclick="closeModal()">✕</button>
        </div>
        <div style="padding:10px 20px 20px; max-height:70vh; overflow-y:auto">
            <table class="table-sm" style="width:100%">
                <tbody>${rowsHtml}</tbody>
            </table>
        </div>
    `);
}

async function resumeHeldBill(holdId) {
    if (lines.length && !confirm('This will replace items currently on the billing screen. Continue?')) return;

    const d = await apiCall('/api/billing/resume_held.php', 'POST', { hold_id: holdId });
    if (!d.success) return toast(d.error || 'Failed to resume bill', 'error');

    const p = d.payload || {};
    lines = p.lines || [];
    if (p.customer_id) {
        document.getElementById('b-cust-id').value = p.customer_id;
        document.getElementById('b-cust-q').value  = p.customer_name || '';
    }
    if (p.outlet_id && document.getElementById('b-outlet').tagName === 'SELECT') {
        document.getElementById('b-outlet').value = p.outlet_id;
    }
    setDiscType(p.disc_type || 'pct');
    document.getElementById('b-discount').value = p.discount_value || 0;
    document.getElementById('b-discount-remarks').value = p.discount_remarks || '';
    document.getElementById('b-received').value = p.received || 0;
    document.getElementById('b-approval-code').value = p.approval_code || '';
    if (document.getElementById('b-invoice-date')) document.getElementById('b-invoice-date').value = p.invoice_date || new Date().toISOString().split('T')[0];
    if (Array.isArray(p.split_rows) && p.split_rows.length) splitRows = p.split_rows;

    setPayMode(p.pay_mode || 'cash');
    renderLines();
    closeModal();
    toast('Bill resumed', 'success');
    refreshHeldCount();
}

async function discardHeldBill(holdId) {
    if (!confirm('Discard this held bill? This cannot be undone.')) return;
    const d = await apiCall('/api/billing/discard_held.php', 'POST', { hold_id: holdId });
    if (!d.success) return toast(d.error || 'Failed to discard', 'error');
    toast('Held bill discarded', 'success');
    showHeldBills();
    refreshHeldCount();
}

async function refreshHeldCount() {
    const outletEl = document.getElementById('b-outlet');
    if (!outletEl) return;
    const d = await apiCall(`/api/billing/list_held.php?outlet_id=${outletEl.value}`);
    const badge = document.getElementById('held-count-badge');
    if (!badge) return;
    const n = d.success ? d.rows.length : 0;
    badge.textContent = n;
    badge.style.display = n > 0 ? 'inline-flex' : 'none';
}

function showBillSuccessModal(d) {
    const isWap = sysSettings.whatsapp_enabled === 'YES';
    const isPrint = sysSettings.print_enabled === 'YES';
    const invId = d.invoice_id;
    const custName = d.customer_name || 'Customer';
    const amount = d.grand_total || 0;

    showModal(`
        <div style="text-align:center; padding:30px">
            <div style="width:70px; height:70px; background:var(--green); color:#fff; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:30px; margin:0 auto 20px">
                <i class="fas fa-check"></i>
            </div>
            <h2 style="font-family:'Playfair Display',serif; margin-bottom:10px">Bill Generated Successfully!</h2>
            <p style="color:var(--muted); margin-bottom:30px">Invoice #${d.invoice_number} | Amount: ₹${parseFloat(amount).toLocaleString('en-IN', {minimumFractionDigits:2})}</p>
            
            <div style="display:flex; flex-direction:column; gap:12px">
                <button class="btn btn-primary" style="padding:15px; font-size:16px" onclick="printDefaultBill(${invId})">
                    <i class="fas fa-print"></i> Print Bill (${sysSettings.default_print_format === 'a5' ? 'A5' : 'Thermal'})
                </button>
                <div style="text-align:center; margin-top:-6px">
                    <a href="javascript:void(0)" style="font-size:12px; color:var(--muted); text-decoration:underline" onclick="${sysSettings.default_print_format === 'a5' ? `printThermal(3, ${invId})` : `printA5(${invId})`}">
                        Print ${sysSettings.default_print_format === 'a5' ? 'Thermal' : 'A5'} instead
                    </a>
                </div>

                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:12px">
                    <button class="btn" style="padding:12px; background:#25D366; color:#fff; border:none" onclick="sendWhatsAppBill(${invId}, '${d.customer_mobile}', '${custName}', ${amount})">
                        <i class="fab fa-whatsapp"></i> WhatsApp
                    </button>
                    <button class="btn" style="padding:12px; background:#007bff; color:#fff; border:none" onclick="sendEmailBill(${invId}, '${d.customer_email || ''}', '${custName}', ${amount})">
                        <i class="fas fa-envelope"></i> Email
                    </button>
                </div>

                <button class="btn btn-outline" style="padding:12px; margin-top:10px" onclick="closeModal()">
                    <i class="fas fa-plus"></i> Create New Bill
                </button>
            </div>
        </div>
    `);
}

function sendEmailBill(invId, email, name, amount) {
    if (!email || email === 'null') {
        email = prompt("Enter customer email address:");
        if (!email) return;
    }
    const subject = encodeURIComponent(`Your Bill from ${window.APP_NAME}`);
    const body = encodeURIComponent(`Hello ${name},\n\nThank you for your visit. Your bill amount is ₹${amount}.\n\nBest regards,\nTeam ${window.APP_NAME}`);
    window.location.href = `mailto:${email}?subject=${subject}&body=${body}`;
}

async function sendWhatsAppBill(invId, mobile, name, amount) {
    if (!mobile || mobile === 'null' || mobile.length < 10) {
        return alert("Customer mobile number is required for WhatsApp!");
    }

    const d = await apiCall('/api/notifications/whatsapp.php', 'POST', { invoice_id: invId });
    if (!d.success) {
        return toast(d.error || 'Could not prepare WhatsApp message', 'error');
    }

    const url = `https://wa.me/${d.target}?text=${encodeURIComponent(d.preview)}`;
    window.open(url, '_blank');
}

async function loadInvoices() {
    const date = document.getElementById('inv-date').value;
    const isToday = date === new Date().toISOString().slice(0, 10);
    const d = await apiCall(`/api/billing/list_invoices.php?date=${date}`);
    if (!d.success) return;

    document.getElementById('inv-tbody').innerHTML = d.invoices.map(i => {
        // Date shown is the bill's business date (INVOICE_DATE — editable via
        // "Edit Bill Date"), not CREATED_AT which is the fixed system insert
        // time. Parsed manually to avoid UTC/local timezone date-shift on the
        // date-only INVOICE_DATE string. Time still comes from CREATED_AT.
        const [dy, dm, dd] = (i.INVOICE_DATE || '').split('-').map(Number);
        const monthNames = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
        const formattedDate = dd ? `${String(dd).padStart(2,'0')} ${monthNames[dm-1]}` : '';
        const formattedTime = new Date(i.CREATED_AT).toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit' });
        const cancelled = Number(i.IS_CANCELLED) === 1;

        return `
            <tr style="border-bottom:1px solid var(--surface2); ${cancelled ? 'opacity:0.55' : ''}">
                <td style="padding:12px; font-weight:700; color:var(--primary)">${i.INVOICE_NUMBER}</td>
                <td style="padding:12px; font-size:12px; color:var(--muted)">
                    <div>${formattedDate}</div>
                    <div style="font-size:10px">${formattedTime}</div>
                </td>
                <td style="padding:12px">
                    <div style="font-weight:600">${i.FULL_NAME}</div>
                    <div style="font-size:11px; color:var(--muted)">${i.MOBILE}</div>
                </td>
                <td style="padding:12px; text-align:right; font-weight:800; color:var(--dark)">
                    <div>₹${parseFloat(i.GRAND_TOTAL).toLocaleString('en-IN', {minimumFractionDigits:2})}</div>
                    ${parseFloat(i.BALANCE_DUE) > 0 ? `<div style="font-size:10px; color:var(--red)">Due: ₹${parseFloat(i.BALANCE_DUE).toFixed(2)}</div>` : ''}
                </td>
                <td style="padding:12px; text-align:center">${statusBadge(i.PAYMENT_MODE)}</td>
                <td style="padding:12px; text-align:center">${cancelled ? statusBadge('cancelled') : statusBadge(i.PAYMENT_STATUS)}</td>
                <td style="padding:12px; text-align:center">
                    <div style="display:flex; gap:5px; justify-content:center">
                        ${cancelled ? '' : `
                        ${(i.PAYMENT_STATUS === 'unpaid' || i.PAYMENT_STATUS === 'partial') ? `<button class="btn btn-primary btn-sm" onclick="settleBill(${i.INVOICE_ID}, ${i.BALANCE_DUE})" title="Collect Pending Payment"><i class="fas fa-hand-holding-dollar"></i> Pay</button>` : ''}
                        <button class="btn btn-outline btn-sm btn-icon" onclick="printThermal(3, ${i.INVOICE_ID})" title="Print Receipt"><i class="fas fa-print"></i></button>
                        <button class="btn btn-outline btn-sm btn-icon" onclick="printA5(${i.INVOICE_ID})" title="Print A5"><i class="fas fa-file-alt"></i></button>
                        <button class="btn btn-teal btn-sm btn-icon" onclick="sendWhatsAppBill(${i.INVOICE_ID}, '${i.MOBILE}', '${i.FULL_NAME}', ${i.GRAND_TOTAL})" title="WhatsApp Bill"><i class="fab fa-whatsapp"></i></button>
                        <button class="btn btn-sm btn-icon" style="background:var(--surface2);color:var(--muted)" onclick="editPayMode(${i.INVOICE_ID}, '${i.PAYMENT_MODE}', ${i.GRAND_TOTAL})" title="Edit Payment Mode"><i class="fas fa-pen"></i></button>
                        ${window.IS_ADMIN_OR_ABOVE ? `
                        <button class="btn btn-sm btn-icon" style="background:var(--surface2);color:var(--muted)" onclick="editInvoiceDate(${i.INVOICE_ID}, '${i.INVOICE_DATE}')" title="Edit Bill Date"><i class="fas fa-calendar-alt"></i></button>
                        <button class="btn btn-sm btn-icon" style="background:var(--surface2);color:var(--muted)" onclick="editInvoiceItems(${i.INVOICE_ID})" title="Edit Items"><i class="fas fa-boxes"></i></button>
                        ` : ''}
                        ${isToday ? `<button class="btn btn-sm btn-icon" style="background:#fee2e2;color:#dc2626" onclick="cancelBill(${i.INVOICE_ID}, '${i.INVOICE_NUMBER}')" title="Cancel Bill (today only)"><i class="fas fa-ban"></i></button>` : ''}
                        `}
                    </div>
                </td>
            </tr>
        `;
    }).join('');
}

function cancelBill(invId, invNumber) {
    showModal(`
        <div class="modal-header">
            <h3 class="modal-title">Cancel Bill ${invNumber}</h3>
            <button class="modal-close" onclick="closeModal()">✕</button>
        </div>
        <div style="padding:24px">
            <div style="font-size:12px; color:var(--red); background:rgba(239,68,68,0.08); border:1px solid rgba(239,68,68,0.25); border-radius:10px; padding:10px 12px; margin-bottom:20px">
                <i class="fas fa-triangle-exclamation"></i> This reverses stock, customer totals, and any package balance used. This cannot be undone.
            </div>

            <label class="form-label">Reason (optional)</label>
            <input class="form-control" id="cb-reason" placeholder="e.g. Duplicate bill, guest changed mind…" style="margin-bottom:20px">

            <label class="form-label" style="text-align:center; display:block">Enter 4-Digit Owner Security PIN</label>
            <div style="display:flex; justify-content:center; margin-top:10px">
                <input type="password" id="cb-pin" maxlength="4" autocomplete="off"
                       style="width:200px; height:60px; text-align:center; font-size:32px; letter-spacing:12px; border-radius:16px; border:2px solid var(--primary); outline:none; background:var(--surface2); color:var(--text)"
                       oninput="this.value=this.value.replace(/[^0-9]/g,'')" onkeydown="if(event.key==='Enter') doCancelBill(${invId})">
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal()">Back</button>
            <button class="btn btn-primary" style="background:#dc2626; border-color:#dc2626" onclick="doCancelBill(${invId})">Verify & Cancel Bill</button>
        </div>
    `);
    setTimeout(() => document.getElementById('cb-pin')?.focus(), 100);
}

async function doCancelBill(invId) {
    const pin = document.getElementById('cb-pin').value;
    const reason = document.getElementById('cb-reason').value;
    if (pin.length !== 4) return toast('Enter the 4-digit PIN', 'warning');

    const d = await apiCall('/api/billing/cancel_invoice.php', 'POST', { invoice_id: invId, pin, reason });
    if (d.success) {
        closeModal();
        toast('Bill cancelled', 'success');
        loadInvoices();
    } else {
        toast(d.error || 'Failed to cancel bill', 'error');
    }
}

function settleBill(id, amount) {
    const due = parseFloat(amount);
    showModal(`
        <div class="modal-header">
            <h3 class="modal-title">Collect Pending Payment</h3>
            <button class="modal-close" onclick="closeModal()">✕</button>
        </div>
        <div style="padding:24px; text-align:center">
            <div style="font-size:13px; color:var(--muted); margin-bottom:6px">Pending Amount</div>
            <div style="font-size:36px; font-weight:900; color:#dc2626; margin-bottom:6px">₹${due.toLocaleString('en-IN', {minimumFractionDigits:2})}</div>
            <div style="font-size:12px; color:var(--muted); margin-bottom:24px">Full amount will be marked as paid</div>

            <label class="form-label" style="text-align:left; display:block; margin-bottom:12px">How is the guest paying?</label>
            <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:10px; margin-bottom:24px">
                <button class="btn btn-outline" style="padding:15px; flex-direction:column; gap:8px" onclick="confirmSettlement(${id}, 'cash')">
                    <i class="fas fa-money-bill-wave fa-lg" style="color:#16a34a"></i><br>💵 Cash
                </button>
                <button class="btn btn-outline" style="padding:15px; flex-direction:column; gap:8px" onclick="confirmSettlement(${id}, 'upi')">
                    <i class="fas fa-mobile-screen fa-lg" style="color:var(--primary)"></i><br>📱 UPI
                </button>
                <button class="btn btn-outline" style="padding:15px; flex-direction:column; gap:8px" onclick="confirmSettlement(${id}, 'card')">
                    <i class="fas fa-credit-card fa-lg" style="color:#1e40af"></i><br>💳 Card
                </button>
            </div>

            <button class="btn btn-outline" style="width:100%; justify-content:center" onclick="closeModal()">Cancel</button>
        </div>
    `);
}

async function confirmSettlement(id, mode) {
    const d = await apiCall('/api/billing/settle_invoice.php', 'POST', { invoice_id: id, payment_mode: mode });
    if (d.success) {
        toast('Payment collected successfully!', 'success');
        closeModal();
        loadInvoices();
    } else {
        toast(d.error || 'Failed to settle', 'error');
    }
}

function printThermal(size, id = null) {
    const printId = id || lastInvoiceId;
    if (!printId) return toast('No invoice selected', 'warning');

    // Using window.open instead of iframe. Thermal printer drivers often
    // fail or hang (red light) when receiving jobs from hidden/off-screen iframes.
    window.open(`${window.APP_BASE}admin/print_thermal.php?id=${printId}&size=${size}`, 'thermal_print', 'width=400,height=600');
}

function printA5(id = null) {
    const printId = id || lastInvoiceId;
    if (!printId) return toast('No invoice selected', 'warning');
    window.open(`${window.APP_BASE}admin/print_a5.php?id=${printId}`, 'a5_print', 'width=700,height=900');
}

function printDefaultBill(id = null) {
    if (sysSettings.default_print_format === 'a5') printA5(id);
    else printThermal(3, id);
}

async function sendLast(channel) {
    if (!lastInvoiceId) return toast('No invoice generated yet', 'warning');
    if (channel === 'whatsapp') {
        const d = await apiCall('/api/notifications/whatsapp.php', 'POST', { invoice_id: lastInvoiceId });
        if (d.success) {
            toast('WhatsApp sent to ' + d.target, 'success');
            // For mock demo, open the web whatsapp link if needed
            const url = `https://wa.me/${d.target}?text=${encodeURIComponent(d.preview)}`;
            window.open(url, '_blank');
        } else {
            toast(d.error || 'WhatsApp failed', 'error');
        }
    }
}

// Customer search
let searchTimer;
function searchCust(q) {
    clearTimeout(searchTimer);
    const dd = document.getElementById('b-cust-dd');
    if (q.length < 2) { dd.style.display='none'; return; }
    searchTimer = setTimeout(async () => {
        const d = await apiCall('/api/customers/index.php?q='+encodeURIComponent(q));
        if (!d.success) return;
        
        custSelectedIdx = -1;
        let html = d.customers.map((c, idx) => `
            <div class="dropdown-item" id="cust-res-${idx}" onmousedown="pickCust(${c.CUSTOMER_ID}, '${c.FULL_NAME}')">
                <strong>${c.FULL_NAME}</strong> - ${c.MOBILE}
                ${c.pkg_balance ? `<span style="float:right; color:var(--green); font-weight:700">₹${parseFloat(c.pkg_balance).toLocaleString()}</span>` : ''}
            </div>
        `).join('');

        // Always show Quick Add if no exact match or at end
        html += `
            <div class="dropdown-item" style="background:var(--primary-light); color:var(--primary); font-weight:700; border-top:1.5px dashed var(--primary)" onmousedown="quickAddModal('${q}')">
                <i class="fas fa-plus-circle"></i> Not Found? Add "${q}" Instantly
            </div>
        `;

        dd.innerHTML = html;
        dd.style.display='block';
    }, 300);
}

function openAddCust() {
    quickAddModal(document.getElementById('b-cust-q').value.trim());
}

function quickAddModal(initialName = '') {
    // If the search box held digits (a phone number), prefill Mobile instead of Name.
    const isPhone = /^\d{6,}$/.test(initialName.trim());
    const nameVal = isPhone ? '' : initialName;
    const mobVal  = isPhone ? initialName.trim().slice(0, 10) : '';
    showModal(`
        <div class="modal-header">
            <h3 class="modal-title">Quick Add Customer</h3>
            <button class="modal-close" onclick="closeModal()">✕</button>
        </div>
        <div class="form-grid-2" style="padding:20px">
            <div class="form-group"><label class="form-label">Full Name *</label><input class="form-control" id="qa-name" value="${nameVal.replace(/"/g, '&quot;')}"></div>
            <div class="form-group"><label class="form-label">Mobile *</label><input class="form-control" id="qa-mob" maxlength="10" placeholder="10 Digits" value="${mobVal}" oninput="this.value=this.value.replace(/[^0-9]/g,'')"></div>
            <div class="form-group"><label class="form-label">Gender <span style="color:var(--muted);font-weight:400">(Optional)</span></label><select class="form-control" id="qa-gender"><option value="">Select</option><option value="female">Female</option><option value="male">Male</option><option value="other">Other</option></select></div>
            <div class="form-group"><label class="form-label">Date of Birth <span style="color:var(--muted);font-weight:400">(Optional)</span></label><input class="form-control" id="qa-dob" type="date"></div>
            <div class="form-group" style="grid-column: span 2"><label class="form-label">Email <span style="color:var(--muted);font-weight:400">(Optional)</span></label><input class="form-control" id="qa-email" type="email" placeholder="Optional"></div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal()">Cancel</button>
            <button class="btn btn-primary" onclick="saveQuickCust()">Save & Select</button>
        </div>
    `);
    setTimeout(() => document.getElementById('qa-name').focus(), 100);
}

async function saveQuickCust() {
    const payload = {
        full_name: document.getElementById('qa-name').value.trim(),
        mobile: document.getElementById('qa-mob').value.trim(),
        gender: document.getElementById('qa-gender').value || null,
        date_of_birth: document.getElementById('qa-dob').value || null,
        email: document.getElementById('qa-email').value.trim() || null
    };
    if (!payload.full_name || payload.mobile.length !== 10) {
        return toast('Name and valid 10-digit mobile required', 'error');
    }
    const d = await apiCall('/api/customers/index.php', 'POST', payload);
    if (d.success) {
        toast('Customer added!', 'success');
        closeModal();
        pickCust(d.customer_id, payload.full_name);
    } else {
        toast(d.error, 'error');
    }
}

function pickCust(id, name, skipBookingDetect = false) {
    document.getElementById('b-cust-id').value = id;
    document.getElementById('b-cust-q').value = name;
    document.getElementById('b-cust-dd').style.display = 'none';
    
    // Show History Button
    const histBtn = document.getElementById('btn-cust-history');
    if (histBtn) histBtn.style.display = 'inline-flex';

    loadCustPackages(id);
    if (!skipBookingDetect) autoDetectCustomerBooking(id);
    // Move focus to service search so user can immediately type a service
    setTimeout(() => document.getElementById('search-item').focus(), 100);
}

function setDiscType(type) {
    discType = type;
    const btnAmt = document.getElementById('disc-type-amt');
    const btnPct = document.getElementById('disc-type-pct');
    const label = document.getElementById('disc-label');

    if (type === 'amt') {
        btnAmt.style.background = 'var(--primary)';
        btnAmt.style.color = '#fff';
        btnPct.style.background = 'transparent';
        btnPct.style.color = 'var(--muted)';
        label.textContent = 'Additional Discount (₹)';
    } else {
        btnPct.style.background = 'var(--primary)';
        btnPct.style.color = '#fff';
        btnAmt.style.background = 'transparent';
        btnAmt.style.color = 'var(--muted)';
        label.textContent = 'Additional Discount (%)';
    }
    recalc();
}

function calculateExtraDisc() {
    let taxableSvc = 0, taxSvc = 0;
    let taxableProd = 0, taxProd = 0;
    lines.forEach(l => {
        const { taxable, tax } = calcLineTax(l.rate, l.qty, l.gst_rate);
        if (l.type === 'service') { taxableSvc += taxable; taxSvc += tax; }
        else { taxableProd += taxable; taxProd += tax; }
    });
    const subTotal = taxableSvc + taxSvc + taxableProd + taxProd;
    const discVal = parseFloat(document.getElementById('b-discount').value) || 0;
    return discType === 'pct' ? (subTotal * discVal / 100) : discVal;
}

async function showHistory() {
    const cid = document.getElementById('b-cust-id').value;
    if (!cid) return toast('Select a customer first', 'warning');

    const d = await apiCall(`/api/customers/history.php?customer_id=${cid}`);
    if (!d.success) return;

    showModal(`
        <div class="modal-header">
            <h3 class="modal-title">Customer Visit History</h3>
            <button class="modal-close" onclick="closeModal()">✕</button>
        </div>
        <div style="padding:20px; max-height:80vh; overflow-y:auto">
            <table class="table-sm">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Service</th>
                        <th>Staff</th>
                        <th>Amount</th>
                        <th>Disc</th>
                    </tr>
                </thead>
                <tbody>
                    ${d.history.length ? d.history.map(h => `
                        <tr>
                            <td>${new Date(h.CREATED_AT).toLocaleDateString()}</td>
                            <td><strong>${h.SERVICE_NAME}</strong></td>
                            <td><small>${h.staff_names || '—'}</small></td>
                            <td>₹${parseFloat(h.line_total).toFixed(2)}</td>
                            <td style="color:var(--red)">₹${parseFloat(h.line_discount).toFixed(2)}</td>
                        </tr>
                    `).join('') : '<tr><td colspan="5" style="text-align:center; padding:20px">No previous history found</td></tr>'}
                </tbody>
            </table>
        </div>
    `);
}

async function loadCustPackages(custId) {
    const d = await apiCall(`/api/packages/customer.php?customer_id=${custId}`);
    const sel = document.getElementById('b-pay-pkg-id');
    if (d.success && d.packages.length) {
        sel.innerHTML = '<option value="">Choose Package...</option>' + d.packages.map(p => {
            const bal = p.package_type === 'wallet' ? money(p.remaining_balance) : (p.remaining_sessions + ' Sessions');
            return `<option value="${p.id}" data-bal="${bal}">${p.package_name} (${bal})</option>`;
        }).join('');
        sel.onchange = () => {
            const opt = sel.options[sel.selectedIndex];
            document.getElementById('pkg-balance-note').textContent = opt.value ? 'Current Balance: ' + opt.dataset.bal : '';
        };
    } else {
        sel.innerHTML = '<option value="">No active packages</option>';
        document.getElementById('pkg-balance-note').textContent = '';
    }
}

// ═══════════════════════════════════════════════════
//  UNIFIED POS — Category Catalog (synced with lines[])
// ═══════════════════════════════════════════════════
let uposCategories = Array.isArray(window.__UPOS_CATS__) ? window.__UPOS_CATS__ : [];
let uposServices = Array.isArray(window.__UPOS_SVCS__) ? window.__UPOS_SVCS__ : [];
let uposActiveCat = 'all';
let uposQuery = '';

document.addEventListener('DOMContentLoaded', () => {
    if (uposServices.length) {
        // Instant 0ms render from PHP-preloaded catalog
        uposRenderCats();
        uposRenderServices();
    } else {
        uposInit();
    }
});

// Cashier keyboard shortcuts (F2 search, F4 customer, F9 bill, Esc clear)
document.addEventListener('keydown', (ev) => {
    if (ev.key === 'F2') {
        ev.preventDefault();
        const el = document.getElementById('search-item');
        if (el) { el.focus(); el.select(); }
    } else if (ev.key === 'F4') {
        ev.preventDefault();
        const el = document.getElementById('b-cust-q');
        if (el) { el.focus(); el.select(); }
    } else if (ev.key === 'F9') {
        ev.preventDefault();
        if (typeof createInvoice === 'function') createInvoice();
    } else if (ev.key === 'Escape') {
        const ir = document.getElementById('item-results');
        const cd = document.getElementById('b-cust-dd');
        if (ir) ir.style.display = 'none';
        if (cd) cd.style.display = 'none';
    }
});

function uposFillExact() {
    const raw = (document.getElementById('t-grand')?.textContent || '0').replace(/[^0-9.]/g, '');
    const amt = parseFloat(raw) || 0;
    const inp = document.getElementById('b-received');
    if (inp) { inp.value = amt.toFixed(2); calcChange(); }
}

async function uposInit() {
    const [cRes, sRes] = await Promise.all([
        apiCall('/api/services/categories.php'),
        apiCall('/api/services/index.php')
    ]);
    if (!cRes.success || !sRes.success) return;
    uposCategories = cRes.categories || [];
    uposServices = sRes.services || [];
    uposRenderCats();
    uposRenderServices();
}

function uposSelectCat(catId) {
    uposActiveCat = catId;
    uposRenderCats();
    uposRenderServices();
}

function uposFilterGrid(q) {
    uposQuery = (q || '').trim().toLowerCase();
    uposRenderServices();
}

function uposRenderCats() {
    const el = document.getElementById('upos-cat-list');
    if (!el) return;
    const counts = {};
    uposServices.forEach(s => { counts[s.CAT_ID] = (counts[s.CAT_ID] || 0) + 1; });

    let html = `
      <button type="button" class="upos-cat-btn ${uposActiveCat === 'all' ? 'active' : ''}" onclick="uposSelectCat('all')">
        <span>All Items</span><span class="upos-cat-count">${uposServices.length}</span>
      </button>`;
    html += uposCategories.map(c => `
      <button type="button" class="upos-cat-btn ${String(uposActiveCat) === String(c.CAT_ID) ? 'active' : ''}" onclick="uposSelectCat(${c.CAT_ID})">
        <span style="overflow:hidden;text-overflow:ellipsis">${c.CAT_NAME}</span>
        <span class="upos-cat-count">${counts[c.CAT_ID] || 0}</span>
      </button>`).join('');
    el.innerHTML = html;
}

function uposRenderServices() {
    const grid = document.getElementById('upos-svc-grid');
    if (!grid) return;

    let list = uposServices;
    if (uposActiveCat !== 'all') list = list.filter(s => String(s.CAT_ID) === String(uposActiveCat));
    if (uposQuery) list = list.filter(s => (s.SERVICE_NAME || '').toLowerCase().includes(uposQuery));

    const catObj = uposCategories.find(c => String(c.CAT_ID) === String(uposActiveCat));
    document.getElementById('upos-grid-title').textContent = uposQuery
        ? `Search: "${uposQuery}"`
        : (catObj ? catObj.CAT_NAME : 'All Services');
    document.getElementById('upos-grid-count').textContent = `${list.length} item${list.length === 1 ? '' : 's'}`;

    if (!list.length) {
        grid.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:48px 16px;color:var(--muted);font-size:13px"><i class="fas fa-inbox" style="font-size:26px;opacity:.35;display:block;margin-bottom:8px"></i>No matching services — products appear in the search dropdown above.</div>';
        return;
    }

    grid.innerHTML = list.map(s => {
        const line = lines.find(l => l.type === 'service' && String(l.id) === String(s.SERVICE_ID));
        const safeName = String(s.SERVICE_NAME).replace(/\\/g, '\\\\').replace(/'/g, "\\'");
        const safeHsn = String(s.HSN_CODE || '999721').replace(/'/g, "\\'");
        return `
        <div class="upos-svc-card ${line ? 'added' : ''}"
             onclick="addItem('service', ${s.SERVICE_ID}, '${safeName}', ${parseFloat(s.PRICE)}, ${parseFloat(s.GST_RATE)}, '${safeHsn}', ${parseInt(s.IS_DISCOUNTABLE) !== 0 ? 1 : 0})">
          ${line ? `<span class="upos-qty-pill">×${line.qty}</span>` : ''}
          <div class="upos-svc-name">${s.SERVICE_NAME}</div>
          <div>
            <div class="upos-svc-price">₹${parseFloat(s.PRICE).toLocaleString('en-IN')}</div>
            <div class="upos-svc-meta"><span><i class="far fa-clock"></i> ${s.DURATION_MINS}m</span><span>GST ${s.GST_RATE}%</span></div>
          </div>
        </div>`;
    }).join('');
}

// ── Edit Payment Mode ───────────────────────────────
function editPayMode(invId, currentMode, grandTotal) {
    window._epInvId    = invId;
    window._epTotal    = parseFloat(grandTotal) || 0;
    window._epSplitRows = [{ mode:'cash', amount:'' }, { mode:'card', amount:'' }];

    const single = { cash:'💵 Cash', upi:'📱 UPI', card:'💳 Card', package:'🎁 Package', credit:'⏳ Credit', discount_card:'🏷️ Disc Card' };

    showModal(`
        <div class="modal-header">
            <h3 class="modal-title"><i class="fas fa-pen"></i> Edit Payment Mode</h3>
            <button class="modal-close" onclick="closeModal()">✕</button>
        </div>
        <div style="padding:20px" id="ep-body">
            <div style="font-size:12px;color:var(--muted);margin-bottom:14px">Invoice #${invId} · Grand Total: <strong>₹${parseFloat(grandTotal).toLocaleString('en-IN',{minimumFractionDigits:2})}</strong></div>

            <div style="font-size:11px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px">Single Payment</div>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;margin-bottom:16px">
                ${Object.entries(single).map(([k,v]) => {
                    const active = k === currentMode;
                    return `<button onclick="doEditPayMode(${invId},'${k}')"
                        style="padding:12px 6px;border-radius:10px;text-align:center;font-weight:700;font-size:12px;cursor:pointer;
                               border:2px solid ${active?'var(--primary)':'var(--border)'};
                               background:${active?'var(--primary)':'var(--surface2)'};
                               color:${active?'#fff':'var(--text)'};width:100%">${v}</button>`;
                }).join('')}
            </div>

            <div style="font-size:11px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px">✂️ Split Between Methods</div>
            <div id="ep-split-rows"></div>
            <button onclick="epAddRow()" style="width:100%;padding:8px;border:2px dashed #16a34a;border-radius:8px;background:none;color:#15803d;font-weight:700;cursor:pointer;font-size:12px;margin-bottom:12px">
                <i class="fas fa-plus"></i> Add Method
            </button>
            <div id="ep-split-summary" style="padding:10px 12px;background:#f0fdf4;border-radius:8px;display:flex;justify-content:space-between;font-size:13px;font-weight:700">
                <span style="color:#15803d">Paid: <span id="ep-paid">₹0.00</span></span>
                <span style="color:#dc2626">Pending: <span id="ep-pending">₹0.00</span></span>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal()">Cancel</button>
            <button class="btn btn-primary" onclick="saveEpSplit()"><i class="fas fa-check"></i> Save Split</button>
        </div>
    `);
    epRenderRows();
}

function epRenderRows() {
    const rows  = window._epSplitRows;
    const total = window._epTotal;
    const methods = { cash:'💵 Cash', upi:'📱 UPI', card:'💳 Card', pending:'⏳ Pending' };
    const container = document.getElementById('ep-split-rows');
    if (!container) return;

    container.innerHTML = rows.map((r, i) => `
        <div style="background:#fff;border:1.5px solid #16a34a;border-radius:10px;padding:10px 12px;margin-bottom:8px">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
                <div style="display:flex;gap:5px;flex-wrap:wrap">
                    ${Object.entries(methods).map(([k,v]) => `
                        <button onclick="window._epSplitRows[${i}].mode='${k}'; epRenderRows()"
                            style="padding:3px 9px;border-radius:20px;border:1.5px solid ${r.mode===k?'#16a34a':'#d1d5db'};
                                   background:${r.mode===k?'#16a34a':'#f9fafb'};color:${r.mode===k?'#fff':'#374151'};
                                   font-size:11px;font-weight:700;cursor:pointer">${v}</button>`).join('')}
                </div>
                ${rows.length > 1 ? `<button onclick="window._epSplitRows.splice(${i},1); epRenderRows()" style="background:none;border:none;color:#dc2626;cursor:pointer;font-size:14px;padding:2px 4px">✕</button>` : ''}
            </div>
            <input type="number" min="0" value="${r.amount}" placeholder="Enter amount ₹"
                oninput="window._epSplitRows[${i}].amount=parseFloat(this.value)||0; epRenderRows()"
                style="width:100%;padding:8px 10px;border:1px solid #d1d5db;border-radius:8px;font-weight:800;font-size:16px;color:#15803d;box-sizing:border-box">
        </div>
    `).join('');

    const paid    = rows.filter(r => r.mode !== 'pending').reduce((s,r) => s + (parseFloat(r.amount)||0), 0);
    const pending = Math.max(0, total - paid);
    const paidEl  = document.getElementById('ep-paid');
    const pendEl  = document.getElementById('ep-pending');
    if (paidEl) paidEl.textContent = '₹' + paid.toFixed(2);
    if (pendEl) { pendEl.textContent = '₹' + pending.toFixed(2); pendEl.style.color = pending > 0.01 ? '#dc2626' : '#16a34a'; }
}

function epAddRow() {
    const used = window._epSplitRows.map(r => r.mode);
    const next = ['cash','upi','card','pending'].find(k => !used.includes(k)) || 'cash';
    window._epSplitRows.push({ mode: next, amount: '' });
    epRenderRows();
}

async function saveEpSplit() {
    const rows    = window._epSplitRows;
    const invId   = window._epInvId;
    const total   = window._epTotal;
    const nonPend = rows.filter(r => r.mode !== 'pending');
    if (!nonPend.length || nonPend.every(r => !r.amount)) {
        return toast('Enter at least one payment amount', 'error');
    }
    const paid    = nonPend.reduce((s,r) => s + (parseFloat(r.amount)||0), 0);
    const pending = Math.max(0, total - paid);
    const d = await apiCall('/api/billing/edit_paymode.php', 'POST', {
        invoice_id:     invId,
        payment_mode:   'split',
        split_payments: rows,
        amount_paid:    paid,
        balance_due:    pending
    });
    if (d.success) { toast('Payment updated', 'success'); closeModal(); loadInvoices(); }
    else toast(d.error || 'Failed', 'error');
}

async function doEditPayMode(invId, mode) {
    const d = await apiCall('/api/billing/edit_paymode.php', 'POST', { invoice_id: invId, payment_mode: mode });
    if (d.success) { toast('Payment mode updated', 'success'); closeModal(); loadInvoices(); }
    else toast(d.error || 'Failed to update', 'error');
}
// ────────────────────────────────────────────────────

// ── Edit Bill Date ───────────────────────────────────
function editInvoiceDate(invId, currentDate) {
    const today = new Date().toISOString().split('T')[0];
    showModal(`
        <div class="modal-header">
            <h3 class="modal-title"><i class="fas fa-calendar-alt"></i> Edit Bill Date</h3>
            <button class="modal-close" onclick="closeModal()">✕</button>
        </div>
        <div style="padding:20px">
            <div style="font-size:12px;color:var(--muted);margin-bottom:14px">Invoice #${invId}</div>
            <div class="form-group">
                <label class="form-label">Bill Date</label>
                <input class="form-control" id="ed-invoice-date" type="date" value="${currentDate}" max="${today}">
                <div style="font-size:11px; color:var(--muted); margin-top:4px">Only for backdating a bill created late — future dates aren't allowed.</div>
            </div>
            <button class="btn btn-primary" style="width:100%; margin-top:10px" onclick="doEditInvoiceDate(${invId})">
                <i class="fas fa-save"></i> Save Date
            </button>
        </div>
    `);
}

async function doEditInvoiceDate(invId) {
    const newDate = document.getElementById('ed-invoice-date').value;
    const today = new Date().toISOString().split('T')[0];
    if (!newDate) return toast('Pick a date', 'warning');
    if (newDate > today) return toast('Bill date cannot be in the future', 'error');
    const d = await apiCall('/api/billing/edit_invoice_date.php', 'POST', { invoice_id: invId, invoice_date: newDate });
    if (d.success) { toast('Bill date updated', 'success'); closeModal(); loadInvoices(); }
    else toast(d.error || 'Failed to update', 'error');
}
// ────────────────────────────────────────────────────

// ── Edit Bill Items ──────────────────────────────────
let eiInvoiceId = null, eiLines = [], eiStaffList = [];

async function editInvoiceItems(invId) {
    const d = await apiCall(`/api/billing/index.php?invoice_id=${invId}`);
    if (!d.success) return toast(d.error || 'Failed to load invoice', 'error');
    const inv = d.invoice;

    if (Number(inv.IS_CANCELLED) === 1) return toast('Cannot edit items on a cancelled bill', 'error');
    if (inv.PAYMENT_MODE === 'package') return toast('Cannot edit items on a package-paid bill', 'error');

    eiInvoiceId = invId;
    eiLines = inv.items.map(it => {
        let employees = [];
        if (it.emp_detail) {
            employees = it.emp_detail.split('||').map(seg => {
                const [id, name, percent] = seg.split(':');
                return { id, name, percent: parseFloat(percent) };
            });
        }
        return {
            type: it.item_type, id: it.SERVICE_ID || it.PRODUCT_ID, name: it.SERVICE_NAME,
            qty: parseFloat(it.QTY), rate: parseFloat(it.UNIT_PRICE),
            original_rate: it.ORIGINAL_RATE ? parseFloat(it.ORIGINAL_RATE) : parseFloat(it.UNIT_PRICE),
            gst_rate: parseFloat(it.GST_RATE), hsn: it.HSN_CODE, employees
        };
    });

    const staffRes = await apiCall(`/api/employees/index.php?outlet_id=${inv.OUTLET_ID}&status=active`);
    eiStaffList = staffRes.success ? staffRes.employees : [];

    showModal(`
        <div class="modal-header">
            <h3 class="modal-title"><i class="fas fa-boxes"></i> Edit Items — Invoice #${invId}</h3>
            <button class="modal-close" onclick="closeModal()">✕</button>
        </div>
        <div style="padding:20px; max-height:70vh; overflow-y:auto">
            <div style="position:relative; margin-bottom:14px">
                <input class="form-control" id="ei-search" placeholder="Search service/product to add..." autocomplete="off" oninput="eiSearchItems(this.value)">
                <div id="ei-results" class="dropdown-menu" style="display:none; position:absolute; z-index:50; width:100%; max-height:220px; overflow-y:auto; background:var(--surface); border:1px solid var(--border); border-radius:8px; margin-top:4px"></div>
            </div>
            <div id="ei-lines"></div>
            <div class="form-group" style="margin-top:14px">
                <label class="form-label">Additional Discount (₹)</label>
                <input class="form-control" id="ei-discount" type="number" value="${parseFloat(inv.DISCOUNT_AMT) || 0}">
            </div>
            <button class="btn btn-primary" style="width:100%; margin-top:10px" onclick="doEditInvoiceItems()">
                <i class="fas fa-save"></i> Save Items
            </button>
        </div>
    `);
    eiRenderLines();
}

function eiRenderLines() {
    const wrap = document.getElementById('ei-lines');
    if (!eiLines.length) { wrap.innerHTML = '<div style="text-align:center; padding:20px; color:var(--muted)">No items — add at least one</div>'; return; }

    wrap.innerHTML = eiLines.map((l, i) => `
        <div style="display:flex; align-items:center; gap:8px; padding:10px 0; border-bottom:1px solid var(--surface2)">
            <div style="flex:2; min-width:0">
                <div style="font-weight:700; font-size:13px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis">${l.name}</div>
                <div style="font-size:10px; color:var(--muted)">${l.type === 'service' ? 'Service' : 'Product'} · GST ${l.gst_rate}%</div>
                ${l.type === 'service' ? `
                <select class="form-control" style="font-size:11px; padding:4px 6px; margin-top:4px" onchange="eiSetStaff(${i}, this.value)">
                    <option value="">Assign staff...</option>
                    ${eiStaffList.map(e => `<option value="${e.EMP_ID}" ${l.employees[0] && l.employees[0].id == e.EMP_ID ? 'selected' : ''}>${e.EMP_NAME}</option>`).join('')}
                </select>` : ''}
            </div>
            <input type="number" min="1" value="${l.qty}" style="width:55px; padding:6px; font-size:12px" class="form-control" onchange="eiUpdateQty(${i}, this.value)">
            <input type="number" min="0" step="0.01" value="${l.rate}" style="width:80px; padding:6px; font-size:12px" class="form-control" onchange="eiUpdateRate(${i}, this.value)">
            <button class="btn btn-sm btn-icon" style="background:#fee2e2; color:#dc2626" onclick="eiRemoveLine(${i})"><i class="fas fa-trash"></i></button>
        </div>
    `).join('');
}

async function eiSearchItems(q) {
    const results = document.getElementById('ei-results');
    if (q.length < 2) { results.style.display = 'none'; return; }
    const d = await apiCall(`/api/billing/search_items.php?q=${encodeURIComponent(q)}`);
    if (!d.success || !d.items.length) { results.style.display = 'none'; return; }
    results.style.display = 'block';
    results.innerHTML = d.items.map(it => `
        <div class="dropdown-item" style="padding:8px 10px; cursor:pointer" onmousedown="eiAddItem('${it.type}', ${it.id}, '${it.name.replace(/'/g, "\\'")}', ${it.price}, ${it.gst}, '${it.hsn}')">
            <strong>${it.name}</strong> — ₹${it.price} <span style="color:var(--muted); font-size:11px">(${it.type})</span>
        </div>
    `).join('');
}

function eiAddItem(type, id, name, price, gst, hsn) {
    const existing = eiLines.find(l => l.id == id && l.type === type);
    if (existing) { existing.qty++; }
    else { eiLines.push({ type, id, name, qty: 1, rate: price, original_rate: price, gst_rate: gst, hsn, employees: [] }); }
    document.getElementById('ei-search').value = '';
    document.getElementById('ei-results').style.display = 'none';
    eiRenderLines();
}

function eiUpdateQty(i, val) { eiLines[i].qty = Math.max(1, parseFloat(val) || 1); }
function eiUpdateRate(i, val) { eiLines[i].rate = Math.max(0, parseFloat(val) || 0); }
function eiRemoveLine(i) { eiLines.splice(i, 1); eiRenderLines(); }
function eiSetStaff(i, empId) {
    if (!empId) { eiLines[i].employees = []; return; }
    const name = eiStaffList.find(e => e.EMP_ID == empId)?.EMP_NAME || '';
    eiLines[i].employees = [{ id: empId, name, percent: 100 }];
}

async function doEditInvoiceItems() {
    if (!eiLines.length) return toast('Add at least one item', 'warning');
    const missingStaff = eiLines.some(l => l.type === 'service' && (!l.employees || l.employees.length === 0));
    if (missingStaff) return toast('All services must have a staff assigned', 'error');

    const payload = {
        invoice_id: eiInvoiceId,
        items: eiLines,
        extra_discount: parseFloat(document.getElementById('ei-discount').value) || 0
    };
    const d = await apiCall('/api/billing/edit_items.php', 'POST', payload);
    if (d.success) { toast('Bill items updated', 'success'); closeModal(); loadInvoices(); }
    else toast(d.error || 'Failed to update items', 'error');
}
// ────────────────────────────────────────────────────

// keyboard support for cp-cust-q
document.getElementById('cp-cust-q').addEventListener('keydown', e => {
    if (e.key === 'Enter') {
        const dd = document.getElementById('cp-cust-dd');
        const first = dd.querySelector('.dropdown-item');
        if (first) first.dispatchEvent(new MouseEvent('mousedown'));
    } else if (e.key === 'Escape') {
        document.getElementById('cp-cust-dd').style.display = 'none';
    }
});
</script>

<style>
.results-dropdown { position: absolute; top: 100%; left: 0; right: 0; z-index: 1000; background: var(--surface); color: var(--text); border: 1px solid var(--border); border-radius: 10px; box-shadow: var(--shadow-lg); max-height: 250px; overflow-y: auto; display: none; }
.dropdown-item { padding: 12px 15px; border-bottom: 1px solid var(--surface2); cursor: pointer; transition: 0.2s; font-size: 13px; }
.dropdown-item:hover { background: var(--primary-light); color: var(--primary); }
</style>

<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
