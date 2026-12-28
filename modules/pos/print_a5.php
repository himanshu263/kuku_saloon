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

$gstRates = array_unique(array_map(fn($it) => (float)$it['GST_RATE'], $lineItems));

$sacCodes = [];
if (!$TAX_INCL && !$IS_COMPOSITION) {
    $sacCodes = array_unique(array_map(fn($it) => $it['SAC_CODE'] ?: '999721', $lineItems));
}

// Logo URL
$logoUrl = '';
if (!empty($invoice['LOGO_PATH'])) {
    $lp = $invoice['LOGO_PATH'];
    if (strpos($lp, 'http') === 0) {
        $logoUrl = $lp;
    } else {
        $proto   = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host    = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $logoUrl = $proto . '://' . $host . '/' . ltrim($lp, '/');
    }
}

// Feedback QR URL
$feedbackUrl = '';
if ($fbToken) {
    $proto       = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host        = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $feedbackUrl = $proto . '://' . $host . '/feedback.php?t=' . urlencode($fbToken);
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Bill #<?= htmlspecialchars($invoice['INVOICE_NUMBER']) ?></title>
<style>
* { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, Helvetica, sans-serif; }

body {
    background: #e5e7eb;
    color: #111;
    padding: 12px;
}

.sheet {
    width: 148mm;
    min-height: 210mm;
    margin: 0 auto;
    background: #fff;
    padding: 10mm 9mm;
}

.logo-wrap { text-align: center; margin-bottom: 4px; }
.logo-wrap img { max-width: 45mm; max-height: 22mm; object-fit: contain; }

.outlet-name { text-align: center; font-size: 16px; font-weight: 700; text-transform: uppercase; }
.outlet-meta { text-align: center; font-size: 10.5px; color: #444; margin-top: 2px; line-height: 1.4; }

.doc-title {
    text-align: center; font-size: 12.5px; font-weight: 700; letter-spacing: .5px;
    border-top: 1px solid #000; border-bottom: 1px solid #000;
    padding: 4px 0; margin: 8px 0;
}

.meta-row { display: flex; justify-content: space-between; font-size: 11px; margin-bottom: 2px; }
.cust-row { font-size: 11px; margin: 6px 0 8px; padding-bottom: 6px; border-bottom: 1px dashed #999; }

table.items { width: 100%; border-collapse: collapse; font-size: 10.5px; margin-bottom: 6px; }
table.items th {
    text-align: left; padding: 4px 3px; font-size: 10px; text-transform: uppercase;
    border-top: 1px solid #000; border-bottom: 1px solid #000; color: #333;
}
table.items th.num, table.items td.num { text-align: right; }
table.items td { padding: 4px 3px; border-bottom: 1px solid #eee; vertical-align: top; }
.item-sub { font-size: 9px; color: #666; }

.totals { width: 62mm; margin-left: auto; font-size: 11px; margin-top: 4px; }
.tot-row { display: flex; justify-content: space-between; padding: 2px 0; }
.tot-row.grand { font-size: 14px; font-weight: 700; border-top: 1px solid #000; margin-top: 4px; padding-top: 5px; }
.tot-row.due { color: #b91c1c; font-weight: 700; }

.split-block { margin-top: 8px; font-size: 11px; }
.split-block .hd { font-weight: 700; font-size: 10px; text-transform: uppercase; margin-bottom: 3px; color: #333; }

.note {
    margin-top: 10px; font-size: 9.5px; color: #444; text-align: center;
}

.footer {
    margin-top: 14px; padding-top: 8px; border-top: 1px dashed #999;
    text-align: center; font-size: 10.5px;
}
.footer .thanks { font-weight: 700; margin-bottom: 4px; }

.qr-wrap { text-align: center; margin-top: 10px; }
.qr-wrap > div { display: inline-block !important; }
.qr-label { font-size: 9px; color: #444; margin-top: 3px; }

.no-print {
    position: fixed; bottom: 0; left: 0; right: 0;
    background: #f3f4f6; padding: 10px; text-align: center;
    border-top: 1px solid #d1d5db; font-size: 13px;
    display: flex; gap: 10px; justify-content: center;
}
.no-print button {
    padding: 8px 22px; border-radius: 6px; cursor: pointer;
    font-size: 13px; font-weight: 600; border: none;
}
.btn-print { background: #1d4ed8; color: #fff; }
.btn-close  { background: #e5e7eb; color: #111; }

@media print {
    @page { size: A5; margin: 0; }
    body { background: #fff; padding: 0; }
    .sheet { width: auto; min-height: 0; margin: 0; padding: 8mm 8mm; }
    .no-print { display: none !important; }
}
</style>
</head>
<body>

<div class="no-print">
    <button class="btn-print" onclick="window.print()">🖨️ Print A5</button>
    <button class="btn-close" onclick="window.close()">✕ Close</button>
</div>

<div class="sheet">

    <?php if ($logoUrl): ?>
    <div class="logo-wrap"><img src="<?= htmlspecialchars($logoUrl) ?>" alt="Logo"></div>
    <?php endif; ?>

    <div class="outlet-name"><?= htmlspecialchars($invoice['OUTLET_NAME']) ?></div>
    <div class="outlet-meta">
        <?php if ($invoice['INVOICE_HEADER']): ?><?= nl2br(htmlspecialchars($invoice['INVOICE_HEADER'])) ?><br><?php endif; ?>
        <?php if ($invoice['ADDRESS']): ?><?= nl2br(htmlspecialchars($invoice['ADDRESS'])) ?><br><?php endif; ?>
        <?php if ($invoice['CONTACT_PHONE']): ?>Ph: <?= htmlspecialchars($invoice['CONTACT_PHONE']) ?><?php endif; ?>
        <?php if ($invoice['GST_NUMBER']): ?> &nbsp;|&nbsp; GSTIN: <?= htmlspecialchars($invoice['GST_NUMBER']) ?><?php endif; ?>
    </div>

    <div class="doc-title"><?= $IS_COMPOSITION ? 'BILL OF SUPPLY' : 'TAX INVOICE' ?></div>

    <div class="meta-row">
        <span>Bill No: <strong><?= htmlspecialchars($invoice['INVOICE_NUMBER']) ?></strong></span>
        <span><?= date('d/m/Y', strtotime($invoice['CREATED_AT'])) ?> &nbsp; <?= date('h:i A', strtotime($invoice['CREATED_AT'])) ?></span>
    </div>
    <?php if (!empty($sacCodes)): ?>
    <div class="meta-row"><span>SAC Code: <?= htmlspecialchars(implode(', ', $sacCodes)) ?></span><span></span></div>
    <?php endif; ?>

    <div class="cust-row">
        <strong><?= htmlspecialchars($invoice['FULL_NAME']) ?></strong>
        &nbsp;(XXXXXX<?= htmlspecialchars(substr($invoice['MOBILE'], -4)) ?>)
    </div>

    <table class="items">
        <thead>
            <tr>
                <th>Item / Service</th>
                <th class="num">Qty</th>
                <th class="num">Rate</th>
                <?php if (!$IS_COMPOSITION): ?><th class="num">GST%</th><?php endif; ?>
                <th class="num">Amount</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($lineItems as $it):
                $qty = (float)$it['QTY'];
                $amt = $IS_COMPOSITION ? (float)$it['TAXABLE_AMT'] : (float)$it['TOTAL_AMT'];
            ?>
            <tr>
                <td>
                    <?= htmlspecialchars($it['SERVICE_NAME'] ?? 'Service') ?>
                    <?php if (!empty($it['STAFF_NAME'])): ?><div class="item-sub">Staff: <?= htmlspecialchars($it['STAFF_NAME']) ?></div><?php endif; ?>
                </td>
                <td class="num"><?= $qty == (int)$qty ? (int)$qty : $qty ?></td>
                <td class="num">₹<?= number_format((float)$it['UNIT_PRICE'], 2) ?></td>
                <?php if (!$IS_COMPOSITION): ?><td class="num"><?= (float)$it['GST_RATE'] ?>%</td><?php endif; ?>
                <td class="num">₹<?= number_format($amt, 2) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="totals">
        <div class="tot-row"><span>Sub Total</span><span>₹<?= number_format($IS_COMPOSITION ? $subTotal : ($TAX_INCL ? $subTotal : $taxableAmt), 2) ?></span></div>
        <?php if ($discAmt > 0): ?>
        <div class="tot-row" style="color:#b91c1c"><span>Discount</span><span>-₹<?= number_format($discAmt, 2) ?></span></div>
        <?php endif; ?>
        <?php if (!$IS_COMPOSITION): foreach ($gstRates as $rate): $h = $rate / 2; ?>
        <div class="tot-row"><span><?= $TAX_INCL ? "Incl.CGST@{$h}%" : "CGST@{$h}%" ?></span><span>₹<?= number_format($cgst, 2) ?></span></div>
        <div class="tot-row"><span><?= $TAX_INCL ? "Incl.SGST@{$h}%" : "SGST@{$h}%" ?></span><span>₹<?= number_format($sgst, 2) ?></span></div>
        <?php endforeach; endif; ?>
        <div class="tot-row grand"><span>Grand Total</span><span>₹<?= number_format($grandTotal, 2) ?></span></div>
    </div>

    <?php if ($invoice['PAYMENT_MODE'] === 'split' && !empty($splitPayments)): ?>
    <div class="split-block">
        <div class="hd">Payment Split</div>
        <?php foreach ($splitPayments as $sp): ?>
        <div class="tot-row"><span><?= htmlspecialchars(strtoupper($sp['mode'] ?? '')) ?></span><span>₹<?= number_format((float)($sp['amount'] ?? 0), 2) ?></span></div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="meta-row" style="margin-top:8px"><span>Payment: <strong><?= htmlspecialchars(strtoupper(str_replace('_', ' ', $invoice['PAYMENT_MODE']))) ?></strong></span><span></span></div>
    <?php endif; ?>

    <?php if ($amtPaid < $grandTotal && $balanceDue > 0.01): ?>
    <div class="totals" style="margin-top:6px">
        <div class="tot-row"><span>Amount Paid</span><span>₹<?= number_format($amtPaid, 2) ?></span></div>
        <div class="tot-row due"><span>Balance Due</span><span>₹<?= number_format($balanceDue, 2) ?></span></div>
    </div>
    <?php endif; ?>

    <?php if ($IS_COMPOSITION): ?>
    <div class="note">Composition taxable person, not eligible to collect tax on supplies.</div>
    <?php endif; ?>

    <div class="footer">
        <div class="thanks">Thank You! Visit Again.</div>
        <?php if ($invoice['INVOICE_FOOTER']): ?>
            <?= nl2br(htmlspecialchars($invoice['INVOICE_FOOTER'])) ?>
        <?php else: ?>
            No Returns / Exchange<br>No Cash Refund<br>Subject to Delhi Jurisdiction
        <?php endif; ?>
    </div>

    <?php if ($feedbackUrl): ?>
    <div class="qr-wrap">
        <div id="qr-canvas"></div>
        <div class="qr-label">Scan to share feedback</div>
    </div>
    <?php endif; ?>

</div>

<script>
<?php if ($feedbackUrl): ?>
(function(){
    var s = document.createElement('script');
    s.src = 'https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js';
    s.onload = function() {
        new QRCode(document.getElementById('qr-canvas'), {
            text: <?= json_encode($feedbackUrl) ?>,
            width: 90, height: 90,
            correctLevel: QRCode.CorrectLevel.M
        });
    };
    document.head.appendChild(s);
})();
<?php endif; ?>
</script>
</body>
</html>
