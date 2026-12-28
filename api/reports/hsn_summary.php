<?php
// GET /api/reports/hsn_summary.php?from=&to=&outlet_id=
// HSN-wise Summary of Outward Supplies — matches GSTR-1 Table 12 (B2C),
// the format required for the official return filing utility: one row per
// HSN/SAC code (+ GST rate), with quantity, value, taxable value, and the
// tax split into Integrated/Central/State-UT/Cess.
//
// Regular-scheme invoices only — composition dealers don't file GSTR-1 at
// all (they file CMP-08/GSTR-4), so Table 12 doesn't apply to them, same
// exclusion the existing GST report already uses.
//
// This app has no B2B/GSTIN capture on customers, so every sale here is a
// B2C sale — there's no B2B/SEZ tab to build.
//
// Two things this app's schema doesn't track, called out below rather than
// guessed at: UQC (unit of measure) isn't recorded per service/product, so
// every row uses the standard GST "OTH-OTHERS" code; Cess isn't a column
// anywhere in invoice_items (salon/spa services aren't cess-rated goods),
// so it's always 0.00.
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';
$session = requireLogin();
$pdo     = getDB();

$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-d');

$outletWhere  = '';
$outletParams = [];
if (!isAdminOrAbove($session) && $session['outlet_id']) {
    $outletWhere = " AND i.OUTLET_ID = ? ";
    $outletParams[] = $session['outlet_id'];
} elseif (!empty($_GET['outlet_id'])) {
    $outletWhere = " AND i.OUTLET_ID = ? ";
    $outletParams[] = (int)$_GET['outlet_id'];
}

$rangeParams = [$from . ' 00:00:00', $to . ' 23:59:59'];

try {
    $stmt = $pdo->prepare("
        SELECT COALESCE(ii.HSN_CODE, s.HSN_CODE, '999721') AS hsn,
               GROUP_CONCAT(DISTINCT ii.SERVICE_NAME ORDER BY ii.SERVICE_NAME SEPARATOR ', ') AS description,
               ii.GST_RATE AS rate,
               SUM(ii.QTY) AS total_qty,
               SUM(ii.TOTAL_AMT) AS total_value,
               SUM(ii.TAXABLE_AMT) AS taxable_value,
               SUM(ii.IGST_AMT) AS igst,
               SUM(ii.CGST_AMT) AS cgst,
               SUM(ii.SGST_AMT) AS sgst
        FROM invoice_items ii
        JOIN invoices i ON ii.INVOICE_ID = i.INVOICE_ID
        LEFT JOIN services s ON ii.SERVICE_ID = s.SERVICE_ID
        WHERE i.CREATED_AT BETWEEN ? AND ? AND i.IS_CANCELLED = 0 AND i.GST_SCHEME = 'regular' $outletWhere
        GROUP BY hsn, ii.GST_RATE
        ORDER BY hsn ASC
    ");
    $stmt->execute(array_merge($rangeParams, $outletParams));
    $rawRows = $stmt->fetchAll();

    $rows = [];
    $totals = [
        'total_value' => 0.0, 'taxable_value' => 0.0,
        'igst' => 0.0, 'cgst' => 0.0, 'sgst' => 0.0, 'cess' => 0.0,
    ];

    foreach ($rawRows as $r) {
        $desc = (string)$r['description'];
        if (mb_strlen($desc) > 60) $desc = mb_substr($desc, 0, 57) . '...';

        $row = [
            'hsn'           => $r['hsn'],
            'description'   => $desc,
            'uqc'           => 'OTH-OTHERS',
            'total_qty'     => round((float)$r['total_qty'], 2),
            'total_value'   => round((float)$r['total_value'], 2),
            'rate'          => round((float)$r['rate'], 2),
            'taxable_value' => round((float)$r['taxable_value'], 2),
            'igst'          => round((float)$r['igst'], 2),
            'cgst'          => round((float)$r['cgst'], 2),
            'sgst'          => round((float)$r['sgst'], 2),
            'cess'          => 0.0,
        ];
        $rows[] = $row;

        $totals['total_value']   += $row['total_value'];
        $totals['taxable_value'] += $row['taxable_value'];
        $totals['igst']          += $row['igst'];
        $totals['cgst']          += $row['cgst'];
        $totals['sgst']          += $row['sgst'];
    }

    foreach ($totals as $k => $v) $totals[$k] = round($v, 2);
    $totals['hsn_count'] = count($rows);

    jsonOut([
        'success' => true,
        'from'    => $from,
        'to'      => $to,
        'rows'    => $rows,
        'totals'  => $totals,
    ]);
} catch (Exception $e) {
    jsonOut(['success' => false, 'error' => $e->getMessage()]);
}
