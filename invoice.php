<?php
require_once 'config/database.php';
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);

$inv = $pdo->prepare("SELECT i.*, c.FULL_NAME, c.MOBILE, c.EMAIL, o.OUTLET_NAME, o.ADDRESS, o.CONTACT_PHONE, o.GST_NUMBER, o.INVOICE_HEADER, o.INVOICE_FOOTER, o.LOGO_PATH
                      FROM invoices i
                      JOIN customers c ON i.CUSTOMER_ID = c.CUSTOMER_ID
                      JOIN outlets o ON i.OUTLET_ID = o.OUTLET_ID
                      WHERE i.INVOICE_ID = ?");
$inv->execute([$id]);
$invoice = $inv->fetch();
if (!$invoice) die("Invoice not found");

$IS_COMPOSITION = ($invoice['GST_SCHEME'] ?? 'regular') === 'composition';

$items = $pdo->prepare("SELECT * FROM invoice_items WHERE INVOICE_ID = ?");
$items->execute([$id]);
$lineItems = $items->fetchAll();

// Determine Logo URL for display and og:image
$logoUrl = '';
$absoluteLogoUrl = '';
if (!empty($invoice['LOGO_PATH'])) {
    $logoUrl = APP_BASE . ltrim($invoice['LOGO_PATH'], '/');
    if (strpos($logoUrl, 'http') === 0) {
        $absoluteLogoUrl = $logoUrl;
    } else {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $absoluteLogoUrl = $protocol . $host . $logoUrl;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #<?= htmlspecialchars($invoice['INVOICE_NUMBER']) ?> - <?= htmlspecialchars($invoice['OUTLET_NAME']) ?></title>
    
    <!-- OpenGraph tags for WhatsApp Rich Preview -->
    <meta property="og:title" content="Invoice #<?= htmlspecialchars($invoice['INVOICE_NUMBER']) ?>" />
    <meta property="og:description" content="Your bill from <?= htmlspecialchars($invoice['OUTLET_NAME']) ?> for ₹<?= number_format($invoice['GRAND_TOTAL'], 2) ?>" />
    <?php if ($absoluteLogoUrl): ?>
    <meta property="og:image" content="<?= htmlspecialchars($absoluteLogoUrl) ?>" />
    <?php endif; ?>
    <meta property="og:type" content="website" />

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <style>
        :root {
            --primary: #8b5cf6;
            --primary-dark: #7c3aed;
            --text-main: #1f2937;
            --text-muted: #6b7280;
            --bg-color: #f3f4f6;
            --card-bg: #ffffff;
            --border: #e5e7eb;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background: var(--bg-color); color: var(--text-main); padding: 20px 10px; line-height: 1.5; }
        
        .invoice-wrapper {
            max-width: 600px;
            margin: 0 auto;
            background: var(--card-bg);
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.05);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #1e293b, #0f172a);
            color: #fff;
            padding: 30px 20px;
            text-align: center;
        }
        .header img {
            max-height: 70px;
            max-width: 200px;
            object-fit: contain;
            background: #fff;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 15px;
        }
        .outlet-name { font-size: 24px; font-weight: 700; margin-bottom: 5px; color: #f8fafc; }
        .outlet-address { font-size: 13px; color: #94a3b8; }
        .outlet-gst { font-size: 12px; color: #64748b; margin-top: 5px; }

        .invoice-body { padding: 30px 20px; }
        
        .row-split {
            display: flex; justify-content: space-between; margin-bottom: 25px;
            padding-bottom: 20px; border-bottom: 1px solid var(--border);
        }
        .info-block { flex: 1; }
        .info-block.right { text-align: right; }
        .info-label { font-size: 13px; color: var(--text-muted); text-transform: uppercase; font-weight: 600; letter-spacing: 0.5px; margin-bottom: 5px; }
        .info-val { font-size: 16px; font-weight: 500; color: var(--text-main); }
        
        table { width: 100%; border-collapse: collapse; margin-bottom: 25px; }
        th { text-align: left; padding: 12px 10px; font-size: 13px; color: var(--text-muted); font-weight: 600; text-transform: uppercase; border-bottom: 2px solid var(--border); }
        th.num { text-align: right; }
        td { padding: 12px 10px; font-size: 15.5px; border-bottom: 1px solid var(--border); }
        td.num { text-align: right; }
        
        .totals {
            width: 100%; max-width: 280px; margin-left: auto;
        }
        .tot-row { display: flex; justify-content: space-between; padding: 6px 0; font-size: 15px; color: var(--text-muted); }
        .tot-row.grand { font-size: 21px; font-weight: 700; color: var(--text-main); border-top: 2px solid var(--border); padding-top: 12px; margin-top: 6px; }
        
        .footer {
            text-align: center; padding: 20px; background: #f8fafc;
            border-top: 1px solid var(--border);
        }
        .footer-msg { font-size: 15.5px; color: var(--text-main); font-weight: 500; margin-bottom: 5px; }
        .footer-sub { font-size: 12.5px; color: var(--text-muted); margin-top: 6px; }
        .footer-policy { font-size: 13.5px; font-weight: 600; color: var(--text-main); line-height: 1.6; margin: 8px 0 4px; }

        .actions {
            max-width: 600px; margin: 20px auto; display: flex; gap: 15px; justify-content: center;
        }
        .btn {
            padding: 12px 24px; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer;
            text-decoration: none; display: inline-flex; align-items: center; gap: 8px; border: none;
            transition: all 0.2s;
        }
        .btn-primary { background: var(--primary); color: #fff; box-shadow: 0 4px 12px rgba(139, 92, 246, 0.3); }
        .btn-primary:hover { background: var(--primary-dark); transform: translateY(-1px); }
        
        @media print {
            body { background: #fff; padding: 0; }
            .invoice-wrapper { box-shadow: none; border-radius: 0; }
            .actions { display: none !important; }
            /* In case they still print this page via browser Ctrl+P */
        }
    </style>
</head>
<body>

<div class="actions">
    <button class="btn btn-primary" onclick="window.print()"><i class="fas fa-print"></i> Download / Print PDF</button>
</div>

<div class="invoice-wrapper">
    <div class="header">
        <?php if ($logoUrl): ?>
            <img src="<?= htmlspecialchars($logoUrl) ?>" alt="Logo">
        <?php endif; ?>
        <div class="outlet-name"><?= htmlspecialchars($invoice['OUTLET_NAME']) ?></div>
        <?php if (!empty($invoice['ADDRESS'])): ?>
            <div class="outlet-address"><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($invoice['ADDRESS']) ?></div>
        <?php endif; ?>
        <?php if (!empty($invoice['CONTACT_PHONE'])): ?>
            <div class="outlet-address"><i class="fas fa-phone-alt"></i> <?= htmlspecialchars($invoice['CONTACT_PHONE']) ?></div>
        <?php endif; ?>
        <?php if (!empty($invoice['GST_NUMBER'])): ?>
            <div class="outlet-gst">GSTIN: <?= htmlspecialchars($invoice['GST_NUMBER']) ?></div>
        <?php endif; ?>
        <div style="font-size:13px; font-weight:700; letter-spacing:0.5px; margin-top:10px; color:#f8fafc;">
            <?= $IS_COMPOSITION ? 'BILL OF SUPPLY' : 'TAX INVOICE' ?>
        </div>
    </div>
    
    <div class="invoice-body">
        
        <?php if (!empty($invoice['INVOICE_HEADER'])): ?>
            <div style="text-align:center; font-size:13px; font-weight:500; color:var(--text-muted); margin-bottom:25px;">
                <?= nl2br(htmlspecialchars($invoice['INVOICE_HEADER'])) ?>
            </div>
        <?php endif; ?>

        <div class="row-split">
            <div class="info-block">
                <div class="info-label">Billed To</div>
                <div class="info-val"><?= htmlspecialchars($invoice['FULL_NAME']) ?></div>
                <div style="font-size:13px; color:var(--text-muted); margin-top:3px;"><?= htmlspecialchars($invoice['MOBILE']) ?></div>
            </div>
            <div class="info-block right">
                <div class="info-label">Invoice Details</div>
                <div class="info-val">#<?= htmlspecialchars($invoice['INVOICE_NUMBER']) ?></div>
                <div style="font-size:13px; color:var(--text-muted); margin-top:3px;">
                    <?= date('d M Y, h:i A', strtotime($invoice['INVOICE_DATE'])) ?>
                </div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Item / Service</th>
                    <th class="num">Qty</th>
                    <th class="num">Rate</th>
                    <th class="num">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lineItems as $it): ?>
                <tr>
                    <td>
                        <strong><?= htmlspecialchars($it['SERVICE_NAME']) ?></strong>
                        <?php if ($it['STAFF_NAME']): ?>
                        <div style="font-size:11px;color:var(--text-muted)">Staff: <?= htmlspecialchars($it['STAFF_NAME']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="num"><?= floatval($it['QTY']) ?></td>
                    <td class="num">₹<?= number_format($it['UNIT_PRICE'], 2) ?></td>
                    <td class="num" style="font-weight:500">₹<?= number_format($it['TOTAL_AMT'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="totals">
            <div class="tot-row">
                <span>Subtotal</span>
                <span>₹<?= number_format($invoice['SUBTOTAL'], 2) ?></span>
            </div>
            <?php if ($invoice['DISCOUNT_AMT'] > 0): ?>
            <div class="tot-row" style="color:#ef4444">
                <span>Discount</span>
                <span>- ₹<?= number_format($invoice['DISCOUNT_AMT'], 2) ?></span>
            </div>
            <?php endif; ?>
            <?php if (!$IS_COMPOSITION && $invoice['CGST_AMT'] > 0): ?>
            <div class="tot-row">
                <span>CGST</span>
                <span>₹<?= number_format($invoice['CGST_AMT'], 2) ?></span>
            </div>
            <div class="tot-row">
                <span>SGST</span>
                <span>₹<?= number_format($invoice['SGST_AMT'], 2) ?></span>
            </div>
            <?php endif; ?>
            <div class="tot-row grand">
                <span>Grand Total</span>
                <span style="color:var(--primary-dark)">₹<?= number_format($invoice['GRAND_TOTAL'], 2) ?></span>
            </div>
        </div>
        
        <?php if (!empty($invoice['DISCOUNT_REMARKS'])): ?>
            <div style="margin-top:20px; font-size:12px; color:var(--text-muted);">
                <strong>Remarks:</strong> <?= htmlspecialchars($invoice['DISCOUNT_REMARKS']) ?>
            </div>
        <?php endif; ?>

        <?php if ($IS_COMPOSITION): ?>
            <div style="margin-top:20px; padding-top:15px; border-top:1px solid var(--border); font-size:12px; font-weight:600; color:var(--text-muted); text-align:center;">
                Composition taxable person, not eligible to collect tax on supplies.
            </div>
        <?php endif; ?>

    </div>
    
    <div class="footer">
        <div class="footer-msg">Thank You! Visit Again.</div>
        <?php // Same policy lines as the printed bill ?>
        <div class="footer-policy">
            <?php if (!empty($invoice['INVOICE_FOOTER'])): ?>
                <?= nl2br(htmlspecialchars($invoice['INVOICE_FOOTER'])) ?>
                <?php if (stripos($invoice['INVOICE_FOOTER'], 'refund') === false): ?><br>No Cash Refund<?php endif; ?>
            <?php else: ?>
                No Returns / Exchange<br>No Cash Refund<br>Subject to Delhi Jurisdiction
            <?php endif; ?>
        </div>
        <div class="footer-sub">This is a computer generated invoice.</div>
    </div>
</div>

</body>
</html>
