<?php
require_once dirname(__DIR__, 2) . '/config/database.php';
$session = requireLogin();
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);
$params = [$id];
$outletClause = '';
if (!isAdminOrAbove($session) && !empty($session['outlet_id'])) {
    $outletClause = ' AND i.OUTLET_ID = ?';
    $params[] = (int)$session['outlet_id'];
}

$inv = $pdo->prepare("
    SELECT i.*, c.FULL_NAME, c.MOBILE, o.OUTLET_NAME, o.ADDRESS, o.CONTACT_PHONE,
           o.GST_NUMBER, o.INVOICE_HEADER, o.INVOICE_FOOTER, o.LOGO_PATH
    FROM invoices i
    JOIN customers c ON i.CUSTOMER_ID = c.CUSTOMER_ID
    JOIN outlets o   ON i.OUTLET_ID   = o.OUTLET_ID
    WHERE i.INVOICE_ID = ? $outletClause
");
$inv->execute($params);
$invoice = $inv->fetch();
if (!$invoice) die("Invoice not found");

$IS_COMPOSITION = ($invoice['GST_SCHEME'] ?? 'regular') === 'composition';

$items = $pdo->prepare("
    SELECT ii.*, COALESCE(ii.HSN_CODE, s.HSN_CODE, '999721') AS SAC_CODE
    FROM invoice_items ii
    LEFT JOIN services s ON ii.SERVICE_ID = s.SERVICE_ID
    WHERE ii.INVOICE_ID = ?
    ORDER BY ii.ITEM_ID
");
$items->execute([$id]);
$lineItems = $items->fetchAll();

// Feedback token
$fbRow = $pdo->prepare("SELECT TOKEN FROM feedback WHERE INVOICE_ID = ? LIMIT 1");
$fbRow->execute([$id]);
$fbToken = $fbRow->fetchColumn();

$taxMode  = $pdo->query("SELECT SETTING_VALUE FROM system_settings WHERE SETTING_KEY='tax_mode'")->fetchColumn();
$TAX_INCL = ($taxMode !== 'exclusive');

function h($s) { return htmlspecialchars((string)$s); }
function rs($n) { return '₹' . number_format((float)$n, 2); }
function qtyFmt($q) { $q = (float)$q; return $q == (int)$q ? (int)$q : $q; }

// ── Split payment breakdown ───────────────────────────
$splitPayments = [];
if ($invoice['PAYMENT_MODE'] === 'split' && !empty($invoice['APPROVAL_CODE'])) {
    $decoded = json_decode($invoice['APPROVAL_CODE'], true);
    if (is_array($decoded)) $splitPayments = $decoded;
}

$subTotal   = (float)$invoice['SUBTOTAL'];
$discAmt    = (float)$invoice['DISCOUNT_AMT'];
$taxableAmt = (float)$invoice['TAXABLE_AMT'];
$cgst       = (float)$invoice['CGST_AMT'];
$sgst       = (float)$invoice['SGST_AMT'];
$grandTotal = (float)$invoice['GRAND_TOTAL'];
$amtPaid    = (float)($invoice['AMOUNT_PAID'] ?? $grandTotal);
$balanceDue = (float)($invoice['BALANCE_DUE'] ?? 0);
$gstRates   = array_unique(array_map(fn($it) => (float)$it['GST_RATE'], $lineItems));

// Exclusive tax shows pre-tax line amounts; inclusive shows the line total
$lineAmtCol = ($TAX_INCL && !$IS_COMPOSITION) ? 'TOTAL_AMT' : 'TAXABLE_AMT';

// Totals block as [label, value, css class]
$totals = [];
$totals[] = ['Sub Total (Qty: ' . qtyFmt(array_sum(array_column($lineItems, 'QTY'))) . ')',
             rs(($TAX_INCL || $IS_COMPOSITION) ? $subTotal : $taxableAmt), ''];
if ($discAmt > 0) $totals[] = ['Discount', '-' . rs($discAmt), ''];
if (!$TAX_INCL && !$IS_COMPOSITION) {
    foreach ($gstRates as $rate) {
        $totals[] = ['CGST @' . ($rate / 2) . '%', rs($cgst), ''];
        $totals[] = ['SGST @' . ($rate / 2) . '%', rs($sgst), ''];
    }
}

// Footer policy lines
$footerLines = [];
if ($invoice['INVOICE_FOOTER']) {
    foreach (explode("\n", $invoice['INVOICE_FOOTER']) as $fl) if (trim($fl) !== '') $footerLines[] = trim($fl);
    if (stripos($invoice['INVOICE_FOOTER'], 'refund') === false) $footerLines[] = 'No Cash Refund';
} else {
    $footerLines = ['No Returns / Exchange', 'No Cash Refund', 'Subject to Delhi Jurisdiction'];
}

$proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host  = $_SERVER['HTTP_HOST'] ?? 'localhost';

// Logo URL
$logoUrl = '';
if (!empty($invoice['LOGO_PATH'])) {
    $lp = $invoice['LOGO_PATH'];
    $logoUrl = strpos($lp, 'http') === 0 ? $lp : $proto . '://' . $host . '/' . ltrim($lp, '/');
}

// Feedback QR URL
$feedbackUrl = $fbToken ? $proto . '://' . $host . '/feedback.php?t=' . urlencode($fbToken) : '';

$addrLines = [];
foreach ([$invoice['INVOICE_HEADER'], str_replace('\n', "\n", (string)$invoice['ADDRESS'])] as $blk)
    foreach (explode("\n", (string)$blk) as $l) if (trim($l) !== '') $addrLines[] = trim($l);
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Bill #<?= h($invoice['INVOICE_NUMBER']) ?></title>
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }

/* Proportional sans-serif prints much cleaner on thermal heads than a
   squeezed monospace; layout uses flex rows instead of padded text. */
body {
    width: 80mm;
    padding: 0 3mm;
    background: #fff;
    color: #000;
    font-family: Arial, Helvetica, sans-serif;
    font-size: 13px;
    line-height: 1.35;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}
b, .b { font-weight: 700; }
.c   { text-align: center; }
.row { display: flex; justify-content: space-between; gap: 6px; }
.row > :last-child { text-align: right; white-space: nowrap; }
.hr  { border-top: 1.5px dashed #000; margin: 6px 0; }
.hr2 { border-top: 2px solid #000; margin: 6px 0; }

.logo-wrap { text-align: center; padding: 6px 0 2px; }
.logo-wrap img { max-width: 230px; max-height: 80px; object-fit: contain; }
.outlet-name { text-align: center; font-size: 19px; font-weight: 800; text-transform: uppercase; line-height: 1.2; margin: 2px 0 3px; }
.addr { text-align: center; font-size: 12.5px; }
.title { text-align: center; font-size: 15px; font-weight: 800; letter-spacing: .5px; }
.meta .row { margin: 2px 0; }

.items-head { font-weight: 800; font-size: 13.5px; }
.item { margin: 5px 0; }
.item-name { font-weight: 700; font-size: 13.5px; }
.item-sub  { font-size: 12px; }

.tot .row  { margin: 3px 0; }
.grand     { font-size: 18px; font-weight: 800; }
.policy    { text-align: center; font-weight: 700; font-size: 13px; line-height: 1.5; }
.thanks    { text-align: center; font-weight: 800; font-size: 14px; margin: 4px 0; }

.qr-wrap { text-align: center; padding: 4px 0 8px; }
.qr-wrap > div { display: inline-block !important; }

.no-print {
    position: fixed; bottom: 0; left: 0; right: 0;
    background: #f3f4f6; padding: 10px; text-align: center;
    border-top: 1px solid #d1d5db; font-family: sans-serif; font-size: 13px;
    display: flex; gap: 10px; justify-content: center;
}
.no-print button { padding: 8px 22px; border-radius: 6px; cursor: pointer; font-size: 13px; font-weight: 600; border: none; }
.btn-print { background: #1d4ed8; color: #fff; }
.btn-close { background: #e5e7eb; color: #111; }

@media print {
    @page { margin: 0; size: 80mm auto; }
    body  { margin: 0; width: 80mm; }
    .no-print { display: none !important; }
}
</style>
</head>
<body>

<div class="no-print">
    <button class="btn-print" onclick="window.print()">🖨️ Print</button>
    <button class="btn-close"  onclick="window.close()">✕ Close</button>
</div>

<?php if ($logoUrl): ?>
<div class="logo-wrap"><img src="<?= h($logoUrl) ?>" alt="Logo" id="logo-img"></div>
<?php endif; ?>

<div class="outlet-name"><?= h($invoice['OUTLET_NAME']) ?></div>
<div class="addr">
    <?php foreach ($addrLines as $l): ?><div><?= h($l) ?></div><?php endforeach; ?>
    <?php if ($invoice['CONTACT_PHONE']): ?><div>Ph: <?= h($invoice['CONTACT_PHONE']) ?></div><?php endif; ?>
    <?php if ($invoice['GST_NUMBER']): ?><div>GSTIN: <b><?= h($invoice['GST_NUMBER']) ?></b></div><?php endif; ?>
</div>

<div class="hr"></div>
<div class="title"><?= $IS_COMPOSITION ? 'BILL OF SUPPLY' : 'TAX INVOICE' ?></div>
<div class="hr"></div>

<div class="meta">
    <div class="row"><span>Bill No: <b><?= h($invoice['INVOICE_NUMBER']) ?></b></span><span>Date: <b><?= date('d-M-y', strtotime($invoice['CREATED_AT'])) ?></b></span></div>
    <div class="row"><span>Pay: <b><?= h(ucwords(str_replace('_', ' ', $invoice['PAYMENT_MODE']))) ?></b></span><span>Time: <b><?= date('h:i A', strtotime($invoice['CREATED_AT'])) ?></b></span></div>
    <?php if (!$TAX_INCL && !$IS_COMPOSITION): ?>
    <div>SAC: <?= h(implode(', ', array_unique(array_map(fn($it) => $it['SAC_CODE'] ?: '999721', $lineItems)))) ?></div>
    <?php endif; ?>
</div>
<div class="hr"></div>
<div><b>Bill To:</b> <?= h($invoice['FULL_NAME']) ?></div>
<div>Ph: XXXXXX<?= h(substr($invoice['MOBILE'], -4)) ?></div>
<div class="hr"></div>

<div class="row items-head"><span>Item Description</span><span>Amount</span></div>
<div class="hr"></div>
<?php foreach ($lineItems as $it): ?>
<div class="item">
    <div class="row item-name"><span><?= h($it['SERVICE_NAME'] ?? 'Service') ?></span><span><?= rs($it[$lineAmtCol]) ?></span></div>
    <div class="item-sub"><?= qtyFmt($it['QTY']) ?> × <?= rs($it['UNIT_PRICE']) ?><?php if (!$IS_COMPOSITION && (float)$it['GST_RATE'] > 0): ?> &nbsp;·&nbsp; GST <?= (float)$it['GST_RATE'] ?>%<?php endif; ?></div>
</div>
<?php endforeach; ?>
<div class="hr"></div>

<div class="tot">
    <?php foreach ($totals as [$l, $v]): ?>
    <div class="row"><span><?= h($l) ?></span><span><?= h($v) ?></span></div>
    <?php endforeach; ?>
</div>
<div class="hr2"></div>
<div class="row grand"><span>GRAND TOTAL</span><span><?= rs($grandTotal) ?></span></div>
<div class="hr2"></div>

<div class="tot">
<?php if ($TAX_INCL && !$IS_COMPOSITION): foreach ($gstRates as $rate): if ($rate <= 0) continue; ?>
    <div class="row"><span>Incl. CGST @<?= $rate / 2 ?>%</span><span><?= rs($cgst) ?></span></div>
    <div class="row"><span>Incl. SGST @<?= $rate / 2 ?>%</span><span><?= rs($sgst) ?></span></div>
<?php endforeach; endif; ?>
<?php if ($invoice['PAYMENT_MODE'] === 'split' && $splitPayments): ?>
    <div class="b" style="margin-top:3px">Payment Split</div>
    <?php foreach ($splitPayments as $sp): ?>
    <div class="row"><span><?= h(strtoupper($sp['mode'] ?? '')) ?></span><span><?= rs($sp['amount'] ?? 0) ?></span></div>
    <?php endforeach; ?>
<?php endif; ?>
<?php if ($amtPaid < $grandTotal && $balanceDue > 0.01): ?>
    <div class="row"><span>Paid Amount</span><span><?= rs($amtPaid) ?></span></div>
    <div class="row b"><span>BALANCE DUE</span><span><?= rs($balanceDue) ?></span></div>
<?php endif; ?>
</div>

<?php if ($IS_COMPOSITION): ?>
<div class="hr"></div>
<div class="c" style="font-size:12px">Composition taxable person, not eligible to collect tax on supplies.</div>
<?php endif; ?>

<div class="hr"></div>
<div class="policy"><?php foreach ($footerLines as $l): ?><div><?= h($l) ?></div><?php endforeach; ?></div>
<div class="hr"></div>
<div class="thanks">Thank You! Visit Again</div>

<?php if ($feedbackUrl): ?>
<div class="qr-wrap"><div id="qr-canvas"></div></div>
<?php endif; ?>

<script>
// Logos are often uploaded with large blank margins, which makes them print
// tiny — crop the image to its visible content before display.
(function(){
    var img = document.getElementById('logo-img');
    if (!img) return;
    function trim() {
        try {
            var w = img.naturalWidth, hh = img.naturalHeight, c = document.createElement('canvas');
            c.width = w; c.height = hh;
            var x = c.getContext('2d'); x.drawImage(img, 0, 0);
            var d = x.getImageData(0, 0, w, hh).data, t = hh, b = -1, l = w, r = -1;
            for (var y = 0; y < hh; y++) for (var X = 0; X < w; X++) {
                var k = (y * w + X) * 4;
                if (d[k+3] > 20 && !(d[k] > 240 && d[k+1] > 240 && d[k+2] > 240)) {
                    if (y < t) t = y; if (y > b) b = y; if (X < l) l = X; if (X > r) r = X;
                }
            }
            if (b < 0 || (r - l + 1) * (b - t + 1) > w * hh * 0.9) return;
            var o = document.createElement('canvas'); o.width = r - l + 1; o.height = b - t + 1;
            o.getContext('2d').drawImage(c, l, t, o.width, o.height, 0, 0, o.width, o.height);
            img.onload = null; img.src = o.toDataURL('image/png');
        } catch (e) {}
    }
    if (img.complete) trim(); else img.onload = trim;
})();
<?php if ($feedbackUrl): ?>
(function(){
    var s = document.createElement('script');
    s.src = 'https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js';
    s.onload = function() {
        new QRCode(document.getElementById('qr-canvas'), {
            text: <?= json_encode($feedbackUrl) ?>,
            width: 150, height: 150,
            correctLevel: QRCode.CorrectLevel.M
        });
    };
    document.head.appendChild(s);
})();
<?php endif; ?>
</script>
</body>
</html>
