<?php
// /api/reports/export.php — Excel export for all report types
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';
$session = requireLogin();
$pdo     = getDB();

$type   = $_GET['type']  ?? 'daily';
$from   = $_GET['from']  ?? date('Y-m-d');
$to     = $_GET['to']    ?? date('Y-m-d');
$format = $_GET['format'] ?? 'csv';

addSecurityHeaders();
$isAuthorized = (isAdminOrAbove($session));

if ($isAuthorized) {
    auditLog($pdo, $session, 'export_full_data', 'report', 0, [], ['type' => $type, 'from' => $from, 'to' => $to]);
}

// ── Query data based on type ──────────────────────────────────────
$outletId = (int)($_GET['outlet_id'] ?? 0);
$outletWhere = '';
$outletParams = [];
if (!isAdminOrAbove($session) && $session['outlet_id']) {
    $outletWhere  = " AND i.OUTLET_ID=? "; $outletParams[] = $session['outlet_id'];
} elseif ($outletId) {
    $outletWhere  = " AND i.OUTLET_ID=? "; $outletParams[] = $outletId;
}

$data    = [];
$columns = [];

if ($type === 'daily' || $type === 'transactions') {
    $stmt = $pdo->prepare("
        SELECT i.INVOICE_NUMBER, i.INVOICE_DATE, c.FULL_NAME AS Customer, c.MOBILE,
               GROUP_CONCAT(it.SERVICE_NAME SEPARATOR ' + ') AS Services,
               i.SUBTOTAL AS Gross, i.DISCOUNT_AMT AS Discount, i.PACKAGE_CREDIT AS Pkg_Credit,
               i.CGST_AMT AS CGST, i.SGST_AMT AS SGST, i.GRAND_TOTAL AS Net_Total,
               i.PAYMENT_MODE, i.PAYMENT_STATUS, o.OUTLET_NAME AS Outlet
        FROM invoices i
        JOIN customers c ON i.CUSTOMER_ID=c.CUSTOMER_ID
        JOIN outlets o ON i.OUTLET_ID=o.OUTLET_ID
        LEFT JOIN invoice_items it ON it.INVOICE_ID=i.INVOICE_ID
        WHERE i.INVOICE_DATE BETWEEN ? AND ? $outletWhere
        GROUP BY i.INVOICE_ID ORDER BY i.INVOICE_ID
    ");
    $stmt->execute(array_merge([$from, $to], $outletParams));
    $data    = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach($data as &$r) {
        $r['MOBILE'] = maskPhone($r['MOBILE'], $isAuthorized);
    }

    $columns = ['Invoice #','Date','Customer','Mobile','Services','Gross','Discount','Pkg Credit','CGST','SGST','Net Total','Payment Mode','Status','Outlet'];
    $filename = "spa_transactions_{$from}_{$to}";
}

elseif ($type === 'gst') {
    $stmt = $pdo->prepare("
        SELECT o.OUTLET_NAME AS Outlet, o.GST_NUMBER, it.HSN_CODE AS HSN, it.GST_RATE AS GST_Pct,
               COUNT(*) AS Invoices, SUM(it.TAXABLE_AMT) AS Taxable, SUM(it.CGST_AMT) AS CGST, SUM(it.SGST_AMT) AS SGST,
               SUM(it.CGST_AMT+it.SGST_AMT) AS Total_Tax
        FROM invoice_items it JOIN invoices i ON it.INVOICE_ID=i.INVOICE_ID
        JOIN outlets o ON i.OUTLET_ID=o.OUTLET_ID
        WHERE i.INVOICE_DATE BETWEEN ? AND ? AND i.GST_SCHEME='regular' $outletWhere
        GROUP BY i.OUTLET_ID, it.HSN_CODE, it.GST_RATE ORDER BY o.OUTLET_NAME
    ");
    $stmt->execute(array_merge([$from, $to], $outletParams));
    $data     = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $columns  = ['Outlet','GST Number','HSN','GST %','Invoices','Taxable','CGST','SGST','Total Tax'];
    $filename = "spa_gst_{$from}_{$to}";
}

elseif ($type === 'composition_gst') {
    $stmt = $pdo->prepare("
        SELECT i.INVOICE_NUMBER AS Bill_No, i.CREATED_AT AS Bill_Date, c.FULL_NAME AS Customer,
               i.TAXABLE_AMT AS Taxable_Amount, i.CGST_AMT AS CGST, i.SGST_AMT AS SGST,
               i.TOTAL_TAX AS Total_GST, i.GRAND_TOTAL AS Bill_Amount
        FROM invoices i
        JOIN customers c ON i.CUSTOMER_ID=c.CUSTOMER_ID
        WHERE i.GST_SCHEME='composition' AND i.INVOICE_DATE BETWEEN ? AND ? AND i.IS_CANCELLED=0 $outletWhere
        ORDER BY i.CREATED_AT ASC
    ");
    $stmt->execute(array_merge([$from, $to], $outletParams));
    $data     = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $columns  = ['Bill No.','Bill Date','Customer Name','Taxable Amount','CGST @ 3%','SGST @ 3%','Total GST (6%)','Total Bill Amount'];
    $filename = "spa_composition_gst_{$from}_{$to}";
}

elseif ($type === 'attendance') {
    $attWhere = str_replace('i.OUTLET_ID','a.OUTLET_ID',$outletWhere);
    $stmt = $pdo->prepare("
        SELECT e.EMP_CODE, e.EMP_NAME AS Employee, e.ROLE, o.OUTLET_NAME AS Outlet,
               a.ATTEND_DATE AS Date, a.IN_TIME, a.OUT_TIME,
               ROUND(a.TOTAL_MINUTES/60,2) AS Hours_Worked, a.STATUS, a.FACE_MATCH_PCT AS Face_Match
        FROM attendance a JOIN employees e ON a.EMP_CODE=e.EMP_CODE
        LEFT JOIN outlets o ON a.OUTLET_ID=o.OUTLET_ID
        WHERE a.ATTEND_DATE BETWEEN ? AND ? $attWhere
        ORDER BY a.ATTEND_DATE, e.EMP_NAME
    ");
    $stmt->execute(array_merge([$from, $to], $outletParams));
    $data     = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $columns  = ['Emp Code','Employee','Role','Outlet','Date','In Time','Out Time','Hours','Status','Face Match%'];
    $filename = "spa_attendance_{$from}_{$to}";
}

elseif ($type === 'therapist') {
    $bkWhere = str_replace('i.OUTLET_ID','b.OUTLET_ID',$outletWhere);
    $stmt = $pdo->prepare("
        SELECT e.EMP_CODE, e.EMP_NAME AS Therapist, e.GENDER, o.OUTLET_NAME AS Outlet,
               COUNT(b.BOOKING_ID) AS Total_Services,
               SUM(CASE WHEN b.STATUS='completed' THEN 1 ELSE 0 END) AS Completed,
               SUM(s.PRICE) AS Revenue_Generated,
               COUNT(DISTINCT a.ATTEND_DATE) AS Days_Present
        FROM employees e
        JOIN employee_outlets eo ON e.EMP_ID=eo.EMP_ID
        JOIN outlets o ON eo.OUTLET_ID=o.OUTLET_ID
        LEFT JOIN bookings b ON b.THERAPIST_ID=e.EMP_ID AND b.BOOKING_DATE BETWEEN ? AND ? $bkWhere
        LEFT JOIN services s ON b.SERVICE_ID=s.SERVICE_ID
        LEFT JOIN attendance a ON a.EMP_CODE=e.EMP_CODE AND a.ATTEND_DATE BETWEEN ? AND ?
        WHERE e.ROLE='therapist' AND e.IS_ACTIVE=1
        GROUP BY e.EMP_ID ORDER BY Revenue_Generated DESC
    ");
    $p = [$from,$to];
    if ($outletParams) $p = array_merge($p,$outletParams);
    $p = array_merge($p,[$from,$to]);
    $stmt->execute($p);
    $data     = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $columns  = ['Emp Code','Therapist','Gender','Outlet','Total Services','Completed','Revenue ₹','Days Present'];
    $filename = "spa_therapist_{$from}_{$to}";
}

elseif ($type === 'customers') {
    $stmt = $pdo->prepare("
        SELECT c.CUST_CODE, c.FULL_NAME, c.MOBILE, c.GENDER, c.TOTAL_VISITS, c.TOTAL_SPENT,
               (SELECT b.BOOKING_DATE FROM bookings b WHERE b.CUSTOMER_ID=c.CUSTOMER_ID ORDER BY b.BOOKING_DATE DESC LIMIT 1) as last_visit
        FROM customers c
        WHERE 1=1 ORDER BY c.TOTAL_VISITS DESC
    ");
    $stmt->execute();
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach($data as &$r) {
        $r['MOBILE'] = maskPhone($r['MOBILE'], $isAuthorized);
    }

    $columns = ['Code','Customer Name','Mobile','Gender','Visits','Total Spent','Last Visit'];
    $filename = "customer_master_" . date('Y-m-d');
}

elseif ($type === 'wallet_balance') {
    $stmt = $pdo->prepare("
        SELECT c.CUST_CODE, c.FULL_NAME, c.MOBILE, cp.remaining_balance as balance
        FROM customers c JOIN customer_packages cp ON c.CUSTOMER_ID = cp.customer_id
        WHERE cp.status = 'active' AND cp.remaining_balance > 0
        ORDER BY cp.remaining_balance DESC
    ");
    $stmt->execute();
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach($data as &$r) {
        $r['MOBILE'] = maskPhone($r['MOBILE'], $isAuthorized);
    }

    $columns = ['Code','Customer Name','Mobile','Wallet Balance'];
    $filename = "wallet_balances_" . date('Y-m-d');
}

// ── Output branded "Excel" (HTML table saved as .xls) ──────────────
// Plain CSV was the previous format here — Excel auto-detects long digit
// strings (mobile numbers, codes) as numbers and mangles them into
// scientific notation, and CSV can carry no styling at all. An HTML table
// with the Excel namespace fixes both: mso-number-format:'\@' forces
// problem columns to stay text, and it can carry the store name, logo and
// brand color a plain CSV never could.
$companyName = appName($pdo);

// A single branch being reported on gets its own logo (the same one used on
// printed bills); a multi-branch/all-outlets export falls back to the
// site-wide logo, since there's no single branch identity to show.
$effectiveOutletId = $outletId ?: ((!isAdminOrAbove($session) && $session['outlet_id']) ? (int)$session['outlet_id'] : 0);

$outletLabel = 'All Outlets';
$logoPath = '';
if ($effectiveOutletId) {
    $o = $pdo->prepare("SELECT OUTLET_NAME, LOGO_PATH FROM outlets WHERE OUTLET_ID=?");
    $o->execute([$effectiveOutletId]);
    $o = $o->fetch();
    if ($o) { $outletLabel = $o['OUTLET_NAME']; $logoPath = $o['LOGO_PATH']; }
}
if (!$logoPath) {
    $logoPath = $pdo->query("SELECT SETTING_VALUE FROM system_settings WHERE SETTING_KEY='company_logo'")->fetchColumn();
}

$logoDataUri = '';
if ($logoPath) {
    $logoFsPath = __DIR__ . '/../../' . ltrim($logoPath, '/');
    if (is_file($logoFsPath)) {
        $mime = match (strtolower(pathinfo($logoFsPath, PATHINFO_EXTENSION))) {
            'png' => 'image/png', 'jpg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif', 'webp' => 'image/webp',
            default => null
        };
        if ($mime) $logoDataUri = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($logoFsPath));
    }
}

$reportTitles = [
    'daily' => 'Sales Transactions', 'transactions' => 'Sales Transactions',
    'gst' => 'GST Summary (Regular Scheme)', 'composition_gst' => 'Composition GST Summary',
    'attendance' => 'Staff Attendance', 'therapist' => 'Therapist Performance',
    'customers' => 'Customer Master', 'wallet_balance' => 'Package Wallet Balances',
];
$reportTitle = $reportTitles[$type] ?? ucfirst($type);

// Columns whose values are long digit strings that Excel would otherwise
// mangle into scientific notation or strip leading zeros from.
$textForceColumns = [];
foreach ($columns as $i => $label) {
    if (stripos($label, 'mobile') !== false || stripos($label, 'code') !== false) $textForceColumns[$i] = true;
}

$brandColor = '#8b5cf6';

header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header("Content-Disposition: attachment; filename={$filename}.xls");

echo "<html xmlns:o=\"urn:schemas-microsoft-com:office:office\" xmlns:x=\"urn:schemas-microsoft-com:office:excel\" xmlns=\"http://www.w3.org/TR/REC-html40\">\n";
echo "<head><meta charset=\"UTF-8\">\n";
echo "<!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet>\n";
echo "<x:Name>" . htmlspecialchars($reportTitle) . "</x:Name>\n";
echo "<x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions>\n";
echo "</x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]-->\n";
echo "<style>
    body { font-family: Calibri, Arial, sans-serif; }
    table { border-collapse: collapse; }
    .brand-row td { border: none; padding: 4px 8px; }
    .brand-name { font-size: 20px; font-weight: bold; color: {$brandColor}; }
    .report-title { font-size: 14px; font-weight: bold; color: #333333; }
    .report-meta { font-size: 11px; color: #666666; }
    th { background: {$brandColor}; color: #ffffff; font-weight: bold; font-size: 12px; padding: 6px 8px; border: 1px solid #ffffff; text-align: left; }
    td.data { padding: 5px 8px; border: 1px solid #dddddd; font-size: 12px; }
    tr.alt td.data { background: #f7f5fb; }
</style></head><body>\n";

echo "<table>";
if ($logoDataUri) {
    echo "<tr class=\"brand-row\"><td rowspan=\"4\" style=\"width:90px\"><img src=\"{$logoDataUri}\" style=\"max-width:80px;max-height:80px\"></td>";
} else {
    echo "<tr class=\"brand-row\"><td>";
}
echo "<td class=\"brand-name\">" . htmlspecialchars($companyName) . "</td></tr>\n";
echo "<tr class=\"brand-row\"><td class=\"report-title\">" . htmlspecialchars($reportTitle) . " Report</td></tr>\n";
echo "<tr class=\"brand-row\"><td class=\"report-meta\">Branch: " . htmlspecialchars($outletLabel) . " &nbsp;|&nbsp; Period: {$from} to {$to}</td></tr>\n";
echo "<tr class=\"brand-row\"><td class=\"report-meta\">Generated: " . date('d M Y, h:i A') . "</td></tr>\n";
echo "<tr><td colspan=\"" . (count($columns) + 1) . "\">&nbsp;</td></tr>\n";
echo "</table>\n";

echo "<table>\n<tr>";
foreach ($columns as $label) echo "<th>" . htmlspecialchars($label) . "</th>";
echo "</tr>\n";

foreach ($data as $ri => $row) {
    $rowClass = ($ri % 2 === 1) ? ' class="alt"' : '';
    echo "<tr{$rowClass}>";
    foreach (array_values($row) as $i => $val) {
        $style = isset($textForceColumns[$i]) ? " style=\"mso-number-format:'\\@'\"" : '';
        echo "<td class=\"data\"{$style}>" . htmlspecialchars((string)$val) . "</td>";
    }
    echo "</tr>\n";
}
echo "</table>\n";
echo "</body></html>";
exit;
