<?php
// GET /api/reports/tax_breakup.php?from=&to=&outlet_id=
// Date-wise GST-slab breakdown for GST filing reconciliation.
//
// Total Sales is pulled from the invoice header totals (not reconstructed
// by summing line items) so it matches the Sales Report's Net Sales figure
// exactly — line-item sums exclude invoice-level rounding and bill
// discounts. The GST-slab columns (Taxable 5/18/40%, Basic Cost) DO come
// from line items, since that's the only place a per-rate taxable/tax
// split exists; the two totals can differ by a small amount and that gap
// legitimately doesn't belong to any single slab.
//
// Refunds: this app has no partial/item-level refund concept and no refund
// ledger — a "refund" IS cancelling the whole invoice via IS_CANCELLED=1
// (see api/billing/cancel_invoice.php), which erases that invoice's
// revenue everywhere, retroactively, on its own original sale date. There
// is no separate "refund date" to net on: a cancelled invoice was never
// counted as revenue in the first place (same IS_CANCELLED=0 filter every
// other report in this app uses), so it must NOT also be subtracted a
// second time via CANCELLED_AT — that was a double-subtraction bug caught
// during testing (a 6-invoice cancellation set on the live wsas site
// undercounted Total Sales by exactly the cancelled amount before this was
// fixed). Excluding cancelled invoices via IS_CANCELLED=0 is the complete
// and only netting this schema supports.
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
    // ── Bill-level Total Sales ──────────────────────────────────────────
    $salesStmt = $pdo->prepare("
        SELECT DATE(i.CREATED_AT) AS dt, SUM(i.GRAND_TOTAL) AS total
        FROM invoices i
        WHERE i.CREATED_AT BETWEEN ? AND ? AND i.IS_CANCELLED = 0 $outletWhere
        GROUP BY DATE(i.CREATED_AT)
    ");
    $salesStmt->execute(array_merge($rangeParams, $outletParams));
    $salesByDate = [];
    foreach ($salesStmt->fetchAll() as $r) $salesByDate[$r['dt']] = (float)$r['total'];

    // ── Line-item level GST-slab breakdown ──────────────────────────────
    $itemsStmt = $pdo->prepare("
        SELECT DATE(i.CREATED_AT) AS dt, ii.GST_RATE AS rate,
               SUM(ii.TAXABLE_AMT) AS taxable,
               SUM(ii.CGST_AMT + ii.SGST_AMT + ii.IGST_AMT) AS tax_amt
        FROM invoice_items ii
        JOIN invoices i ON ii.INVOICE_ID = i.INVOICE_ID
        WHERE i.CREATED_AT BETWEEN ? AND ? AND i.IS_CANCELLED = 0 $outletWhere
        GROUP BY DATE(i.CREATED_AT), ii.GST_RATE
    ");
    $itemsStmt->execute(array_merge($rangeParams, $outletParams));
    $items = $itemsStmt->fetchAll();

    // ── Bucket line items per date, by slab ──────────────────────────────
    $byDate = []; // dt => ['gst_0'=>float, '5'=>['taxable','tax'], '18'=>[...], '40'=>[...], 'other'=>[...]]

    $emptyBucket = static function () {
        return [
            'gst_0' => 0.0,
            '5'     => ['taxable' => 0.0, 'tax' => 0.0],
            '18'    => ['taxable' => 0.0, 'tax' => 0.0],
            '40'    => ['taxable' => 0.0, 'tax' => 0.0],
            'other' => ['taxable' => 0.0, 'tax' => 0.0],
        ];
    };

    foreach ($items as $r) {
        $dt = $r['dt'];
        if (!$dt) continue; // guard stray NULL dates
        if (!isset($byDate[$dt])) $byDate[$dt] = $emptyBucket();

        $rate    = (string)(float)$r['rate']; // normalize "5.00" -> "5"
        $taxable = (float)$r['taxable'];
        $tax     = (float)$r['tax_amt'];

        if ($rate === '0') {
            $byDate[$dt]['gst_0'] += $taxable;
        } elseif (in_array($rate, ['5', '18', '40'], true)) {
            $byDate[$dt][$rate]['taxable'] += $taxable;
            $byDate[$dt][$rate]['tax']     += $tax;
        } else {
            $byDate[$dt]['other']['taxable'] += $taxable;
            $byDate[$dt]['other']['tax']     += $tax;
        }
    }

    // Every date with a bill-level sales figure needs a slab bucket too,
    // even on the rare date with no line items at all.
    foreach (array_keys($salesByDate) as $dt) {
        if (!isset($byDate[$dt])) $byDate[$dt] = $emptyBucket();
    }

    ksort($byDate);

    $rows   = [];
    $totals = [
        'total_sales' => 0.0, 'gst_0' => 0.0,
        'taxable_5' => 0.0, 'tax_5' => 0.0,
        'taxable_18' => 0.0, 'tax_18' => 0.0,
        'taxable_40' => 0.0, 'tax_40' => 0.0,
        'basic_cost' => 0.0,
    ];
    $otherRatesSeen    = [];
    $otherTaxableTotal = 0.0;
    $otherTaxTotal     = 0.0;

    foreach ($byDate as $dt => $slabs) {
        $totalSales = $salesByDate[$dt] ?? 0.0;
        $basicCost  = $slabs['gst_0'] + $slabs['5']['taxable'] + $slabs['18']['taxable']
                    + $slabs['40']['taxable'] + $slabs['other']['taxable'];

        $row = [
            'date'        => $dt,
            'total_sales' => round($totalSales, 2),
            'gst_0'       => round($slabs['gst_0'], 2),
            'taxable_5'   => round($slabs['5']['taxable'], 2),
            'tax_5'       => round($slabs['5']['tax'], 2),
            'taxable_18'  => round($slabs['18']['taxable'], 2),
            'tax_18'      => round($slabs['18']['tax'], 2),
            'taxable_40'  => round($slabs['40']['taxable'], 2),
            'tax_40'      => round($slabs['40']['tax'], 2),
            'basic_cost'  => round($basicCost, 2),
        ];
        $rows[] = $row;

        foreach ($totals as $k => $v) $totals[$k] += $row[$k];

        $otherTaxableTotal += $slabs['other']['taxable'];
        $otherTaxTotal     += $slabs['other']['tax'];
    }

    foreach ($items as $r) {
        $rate = (float)$r['rate'];
        if (!in_array((string)$rate, ['0', '5', '18', '40'], true)) {
            $otherRatesSeen[$rate] = true;
        }
    }
    ksort($otherRatesSeen);

    foreach ($totals as $k => $v) $totals[$k] = round($v, 2);

    jsonOut([
        'success' => true,
        'from'    => $from,
        'to'      => $to,
        'rows'    => $rows,
        'totals'  => $totals,
        'other_rates' => [
            'rates'   => array_map('floatval', array_keys($otherRatesSeen)),
            'taxable' => round($otherTaxableTotal, 2),
            'tax'     => round($otherTaxTotal, 2),
        ],
    ]);
} catch (Exception $e) {
    jsonOut(['success' => false, 'error' => $e->getMessage()]);
}
