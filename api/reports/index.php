<?php
// /api/reports/index.php
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';

try {
    $session  = requireLogin();
    $pdo      = getDB();
    $type     = $_GET['type'] ?? 'daily';
    $from     = $_GET['from'] ?? date('Y-m-d');
    $to       = $_GET['to']   ?? date('Y-m-d');

    addSecurityHeaders();
    $isAuthorized = (isAdminOrAbove($session));

    $outletId = (int)($_GET['outlet_id'] ?? ($session['outlet_id'] ?? 0));

// Outlet filter based on role / active switched branch
$outletWhere = '';
$outletParams = [];
if (!isAdminOrAbove($session) && $session['outlet_id']) {
    $outletWhere = " AND i.OUTLET_ID=? ";
    $outletParams[] = (int)$session['outlet_id'];
} elseif ($outletId) {
    $outletWhere = " AND i.OUTLET_ID=? ";
    $outletParams[] = $outletId;
}
$activeOidInt = (!isAdminOrAbove($session) && $session['outlet_id']) ? (int)$session['outlet_id'] : $outletId;
$bOutletWhere = $activeOidInt ? " AND b.OUTLET_ID=$activeOidInt " : '';
$plainOutletWhere = $activeOidInt ? " AND OUTLET_ID=$activeOidInt " : '';

// ─── DAILY REPORT ─────────────────────────────────────────────────
if ($type === 'daily') {
    $stmt = $pdo->prepare("
        SELECT o.OUTLET_NAME,
               COUNT(i.INVOICE_ID) AS total_invoices,
               SUM(i.SUBTOTAL) AS gross,
               SUM(i.DISCOUNT_AMT) AS discount,
               SUM(i.GRAND_TOTAL) AS net_revenue,
               SUM(CASE WHEN i.PAYMENT_MODE='cash'    THEN i.GRAND_TOTAL ELSE 0 END) AS cash,
               SUM(CASE WHEN i.PAYMENT_MODE='upi'     THEN i.GRAND_TOTAL ELSE 0 END) AS upi,
               SUM(CASE WHEN i.PAYMENT_MODE='card'    THEN i.GRAND_TOTAL ELSE 0 END) AS card
        FROM invoices i
        JOIN outlets o ON i.OUTLET_ID=o.OUTLET_ID
        WHERE DATE(i.CREATED_AT) BETWEEN ? AND ? AND i.IS_CANCELLED=0 $outletWhere
        GROUP BY i.OUTLET_ID
        ORDER BY net_revenue DESC
    ");
    $stmt->execute(array_merge([$from, $to], $outletParams));
    $summary = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $txStmt = $pdo->prepare("
        SELECT i.INVOICE_NUMBER, i.CREATED_AT, c.FULL_NAME, c.MOBILE,
               i.SUBTOTAL, i.DISCOUNT_AMT, i.GRAND_TOTAL, i.IS_CANCELLED,
               i.PAYMENT_MODE, i.PAYMENT_STATUS,
               o.OUTLET_ID, o.OUTLET_NAME
        FROM invoices i
        JOIN customers c ON i.CUSTOMER_ID=c.CUSTOMER_ID
        JOIN outlets o ON i.OUTLET_ID=o.OUTLET_ID
        WHERE DATE(i.CREATED_AT) BETWEEN ? AND ? $outletWhere
        ORDER BY o.OUTLET_NAME ASC, i.INVOICE_ID DESC
    ");
    $txStmt->execute(array_merge([$from, $to], $outletParams));
    $transactions = $txStmt->fetchAll(PDO::FETCH_ASSOC);

    foreach($transactions as &$t) {
        $t['MOBILE'] = maskPhone($t['MOBILE'] ?? null, $isAuthorized);
    }

    jsonOut([
        'success' => true, 'type' => 'daily', 'from' => $from, 'to' => $to,
        'summary' => $summary, 'transactions' => $transactions
    ]);
}

// ─── PAYMENT MODE REPORT ────────────────────────────────────────────
// Cash/UPI/Card/etc split, per branch. $outletWhere already restricts an
// outlet_admin to their own branch and an owner to whichever branch (or all)
// they've selected, same as every other report here.
elseif ($type === 'payment_mode') {
    $stmt = $pdo->prepare("
        SELECT o.OUTLET_ID, o.OUTLET_NAME, i.PAYMENT_MODE,
               COUNT(*) AS bill_count,
               SUM(i.GRAND_TOTAL) AS amount
        FROM invoices i
        JOIN outlets o ON i.OUTLET_ID = o.OUTLET_ID
        WHERE DATE(i.CREATED_AT) BETWEEN ? AND ? AND i.IS_CANCELLED = 0 $outletWhere
        GROUP BY o.OUTLET_ID, i.PAYMENT_MODE
        ORDER BY o.OUTLET_NAME ASC, amount DESC
    ");
    $stmt->execute(array_merge([$from, $to], $outletParams));
    jsonOut(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
}

// ─── GST REPORT ───────────────────────────────────────────────────
elseif ($type === 'gst') {
    $stmt = $pdo->prepare("
        SELECT o.OUTLET_NAME, o.GST_NUMBER,
               it.SERVICE_NAME, it.GST_RATE,
               COUNT(*) AS invoice_count,
               SUM(it.TAXABLE_AMT) AS taxable,
               SUM(it.CGST_AMT) AS cgst,
               SUM(it.SGST_AMT) AS sgst,
               SUM(it.CGST_AMT+it.SGST_AMT) AS total_gst
        FROM invoice_items it
        JOIN invoices i ON it.INVOICE_ID=i.INVOICE_ID
        JOIN outlets o ON i.OUTLET_ID=o.OUTLET_ID
        WHERE DATE(i.CREATED_AT) BETWEEN ? AND ? AND i.IS_CANCELLED=0 AND i.GST_SCHEME='regular' $outletWhere
        GROUP BY i.OUTLET_ID, it.GST_RATE
        ORDER BY o.OUTLET_NAME, total_gst DESC
    ");
    $stmt->execute(array_merge([$from, $to], $outletParams));
    $gstRows = $stmt->fetchAll();

    jsonOut(['success' => true, 'type' => 'gst', 'from' => $from, 'to' => $to, 'rows' => $gstRows]);
}

// ─── TAX REGISTER (DAY-WISE GST BREAKUP) ───────────────────────────
// One row per day with a Taxable/Tax column pair per GST slab actually
// used in the period, plus Total Sales and Basic Cost (sales - tax).
elseif ($type === 'tax_register') {
    $salesStmt = $pdo->prepare("
        SELECT DATE(i.CREATED_AT) AS bill_date, SUM(i.GRAND_TOTAL) AS total_sales, COUNT(*) AS bill_count
        FROM invoices i
        WHERE DATE(i.CREATED_AT) BETWEEN ? AND ? AND i.IS_CANCELLED=0 AND i.GST_SCHEME='regular' $outletWhere
        GROUP BY DATE(i.CREATED_AT)
        ORDER BY bill_date ASC
    ");
    $salesStmt->execute(array_merge([$from, $to], $outletParams));
    $salesByDate = [];
    foreach ($salesStmt->fetchAll() as $r) {
        $salesByDate[$r['bill_date']] = ['total_sales' => (float)$r['total_sales'], 'bill_count' => (int)$r['bill_count']];
    }

    $rateStmt = $pdo->prepare("
        SELECT DATE(i.CREATED_AT) AS bill_date, it.GST_RATE AS gst_rate,
               SUM(it.TAXABLE_AMT) AS taxable,
               SUM(it.CGST_AMT+it.SGST_AMT) AS tax_amt
        FROM invoice_items it
        JOIN invoices i ON it.INVOICE_ID=i.INVOICE_ID
        WHERE DATE(i.CREATED_AT) BETWEEN ? AND ? AND i.IS_CANCELLED=0 AND i.GST_SCHEME='regular' $outletWhere
        GROUP BY DATE(i.CREATED_AT), it.GST_RATE
        ORDER BY bill_date ASC, gst_rate ASC
    ");
    $rateStmt->execute(array_merge([$from, $to], $outletParams));

    $rates = [];
    $byDate = [];
    foreach ($rateStmt->fetchAll() as $r) {
        $rateKey = (string)(float)$r['gst_rate'];
        $rates[$rateKey] = true;
        $byDate[$r['bill_date']][$rateKey] = ['taxable' => (float)$r['taxable'], 'tax_amt' => (float)$r['tax_amt']];
    }
    $rates = array_keys($rates);
    sort($rates, SORT_NUMERIC);

    $out = [];
    foreach ($salesByDate as $date => $s) {
        $totalTax = 0;
        $slabs = [];
        foreach ($rates as $rate) {
            $cell = $byDate[$date][$rate] ?? ['taxable' => 0, 'tax_amt' => 0];
            $slabs[$rate] = $cell;
            $totalTax += $cell['tax_amt'];
        }
        $out[] = [
            'bill_date' => $date,
            'total_sales' => $s['total_sales'],
            'bill_count' => $s['bill_count'],
            'slabs' => $slabs,
            'basic_cost' => $s['total_sales'] - $totalTax,
        ];
    }

    jsonOut(['success' => true, 'type' => 'tax_register', 'from' => $from, 'to' => $to, 'rates' => $rates, 'rows' => $out]);
}

// ─── COMPOSITION GST REPORT ───────────────────────────────────────
// Bill-wise (not item-wise) turnover summary for Composition Scheme
// outlets — used to determine the quarterly GST (CMP-08) payable.
elseif ($type === 'composition_gst') {
    $stmt = $pdo->prepare("
        SELECT i.INVOICE_ID, i.INVOICE_NUMBER, i.CREATED_AT AS bill_date, c.FULL_NAME AS customer_name,
               i.TAXABLE_AMT AS taxable, i.CGST_AMT AS cgst, i.SGST_AMT AS sgst,
               i.TOTAL_TAX AS total_gst, i.GRAND_TOTAL AS bill_total
        FROM invoices i
        JOIN customers c ON i.CUSTOMER_ID=c.CUSTOMER_ID
        WHERE i.GST_SCHEME='composition' AND DATE(i.CREATED_AT) BETWEEN ? AND ? AND i.IS_CANCELLED=0 $outletWhere
        ORDER BY i.CREATED_AT ASC
    ");
    $stmt->execute(array_merge([$from, $to], $outletParams));
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $totals = ['sales' => 0, 'taxable' => 0, 'cgst' => 0, 'sgst' => 0, 'gst_liability' => 0];
    foreach ($rows as $r) {
        $totals['sales']         += (float)$r['bill_total'];
        $totals['taxable']       += (float)$r['taxable'];
        $totals['cgst']          += (float)$r['cgst'];
        $totals['sgst']          += (float)$r['sgst'];
        $totals['gst_liability'] += (float)$r['total_gst'];
    }

    jsonOut(['success' => true, 'type' => 'composition_gst', 'from' => $from, 'to' => $to, 'rows' => $rows, 'totals' => $totals]);
}

// ─── SERVICE REMINDERS (NEW) ──────────────────────────────────────
elseif ($type === 'reminders') {
    // Customers who took a service with REMINDER_DAYS, and today is X days since their last visit
    $stmt = $pdo->prepare("
        SELECT c.FULL_NAME, c.MOBILE, s.SERVICE_NAME, i.CREATED_AT as last_visit,
               s.REMINDER_DAYS,
               DATE_ADD(i.CREATED_AT, INTERVAL s.REMINDER_DAYS DAY) as reminder_date
        FROM invoice_items it
        JOIN invoices i ON it.INVOICE_ID = i.INVOICE_ID
        JOIN customers c ON i.CUSTOMER_ID = c.CUSTOMER_ID
        JOIN services s ON it.SERVICE_ID = s.SERVICE_ID
        WHERE s.REMINDER_DAYS > 0
          AND DATE_ADD(i.CREATED_AT, INTERVAL s.REMINDER_DAYS DAY) BETWEEN ? AND ?
        ORDER BY reminder_date ASC
    ");
    $stmt->execute([$from, $to]);
    jsonOut(['success' => true, 'type' => 'reminders', 'data' => $stmt->fetchAll()]);
}

// ─── SUITE LANDING STATS ──────────────────────────────────────────
elseif ($type === 'suite_stats') {
    $today = date('Y-m-d');
    
    // Today's Sales
    $revStmt = $pdo->prepare("SELECT COALESCE(SUM(GRAND_TOTAL),0) FROM invoices i WHERE DATE(i.CREATED_AT)=? AND i.IS_CANCELLED=0 $outletWhere");
    $revStmt->execute(array_merge([$today], $outletParams));
    $todayRev = (float)$revStmt->fetchColumn();

    // Today's Appointments & Est. Revenue
    $bkStmt = $pdo->prepare("SELECT COUNT(*), COALESCE(SUM(AMOUNT),0) FROM bookings WHERE BOOKING_DATE=? AND STATUS != 'cancelled'");
    $bkStmt->execute([$today]);
    $bkRes = $bkStmt->fetch(PDO::FETCH_NUM);
    $todayBk = (int)$bkRes[0];
    $estRev = (float)$bkRes[1];

    // Attendance / Staff on Duty
    $totalEmp = (int)$pdo->query("SELECT COUNT(*) FROM employees WHERE IS_ACTIVE=1 AND (UPPER(ROLE)='THERAPIST' OR UPPER(ROLE)='SPECIALIST')")->fetchColumn();
    $activeEmp = $pdo->prepare("SELECT COUNT(DISTINCT EMP_CODE) FROM attendance WHERE ATTEND_DATE=?");
    $activeEmp->execute([$today]);
    $activeEmpCount = (int)$activeEmp->fetchColumn();

    // Service vs Product split today
    $splitStmt = $pdo->prepare("SELECT ii.item_type, SUM(ii.TOTAL_AMT) as total
                                FROM invoice_items ii
                                JOIN invoices i ON ii.INVOICE_ID = i.INVOICE_ID
                                WHERE DATE(i.CREATED_AT)=? AND i.IS_CANCELLED=0 $outletWhere
                                GROUP BY ii.item_type");
    $splitStmt->execute(array_merge([$today], $outletParams));
    $split = $splitStmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Package Sales today
    $pkgStmt = $pdo->prepare("SELECT SUM(p.price) FROM customer_packages cp JOIN packages p ON cp.package_id = p.id WHERE DATE(cp.created_at)=?");
    $pkgStmt->execute([$today]);
    $pkgSales = (float)$pkgStmt->fetchColumn();

    // Composition GST payable today (0 for outlets on Regular GST)
    $compStmt = $pdo->prepare("SELECT COALESCE(SUM(CGST_AMT),0), COALESCE(SUM(SGST_AMT),0) FROM invoices i WHERE DATE(i.CREATED_AT)=? AND i.IS_CANCELLED=0 AND i.GST_SCHEME='composition' $outletWhere");
    $compStmt->execute(array_merge([$today], $outletParams));
    [$compCgst, $compSgst] = $compStmt->fetch(PDO::FETCH_NUM);

    jsonOut([
        'success' => true,
        'today_sales' => $todayRev,
        'comp_cgst' => (float)$compCgst,
        'comp_sgst' => (float)$compSgst,
        'service_rev' => (float)($split['service'] ?? 0),
        'product_rev' => (float)($split['product'] ?? 0),
        'package_sales' => $pkgSales,
        'today_bills' => $pdo->query("SELECT COUNT(*) FROM invoices WHERE DATE(CREATED_AT)='".date('Y-m-d')."' AND IS_CANCELLED=0")->fetchColumn(),
        'today_appointments' => $todayBk,
        'est_revenue' => $estRev,
        'staff_active' => $activeEmpCount,
        'staff_total' => $totalEmp,
        'reorder_alerts' => $alerts,
        'stock_value' => (float)$pdo->query("SELECT SUM(QUANTITY * UNIT_COST) FROM inventory_items WHERE IS_ACTIVE=1")->fetchColumn()
    ]);
}

// ─── BIRTHDAY REPORT ──────────────────────────────────────────────
elseif ($type === 'birthdays') {
    $stmt = $pdo->prepare("
        SELECT FULL_NAME, MOBILE, DATE_OF_BIRTH, GENDER, TOTAL_VISITS
        FROM customers
        WHERE DATE_OF_BIRTH IS NOT NULL
          AND DATE_FORMAT(DATE_OF_BIRTH, '%m-%d') BETWEEN DATE_FORMAT(?, '%m-%d') AND DATE_FORMAT(?, '%m-%d')
        ORDER BY DATE_FORMAT(DATE_OF_BIRTH, '%m-%d') ASC
    ");
    $stmt->execute([$from, $to]);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach($data as &$r) { $r['MOBILE'] = maskPhone($r['MOBILE'], $isAuthorized); }
    jsonOut(['success' => true, 'data' => $data]);
}

// ─── HOURLY SALES MATRIX ──────────────────────────────────────────
elseif ($type === 'hourly') {
    $stmt = $pdo->prepare("
        SELECT DATE(i.CREATED_AT) as d, HOUR(i.CREATED_AT) as hr, COUNT(*) as bills, SUM(i.GRAND_TOTAL) as amount
        FROM invoices i
        WHERE DATE(i.CREATED_AT) BETWEEN ? AND ? AND i.IS_CANCELLED=0 $outletWhere
        GROUP BY DATE(i.CREATED_AT), HOUR(i.CREATED_AT)
        ORDER BY d DESC, hr ASC
    ");
    $stmt->execute(array_merge([$from, $to], $outletParams));
    jsonOut(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
}

// ─── BOOKING AUDIT ────────────────────────────────────────────────
elseif ($type === 'bookings') {
    $stmt = $pdo->prepare("
        SELECT b.BOOKING_DATE, b.START_TIME, c.FULL_NAME, c.MOBILE, 
               s.SERVICE_NAME, e.EMP_NAME as therapist, b.STATUS, b.AMOUNT
        FROM bookings b
        JOIN customers c ON b.CUSTOMER_ID = c.CUSTOMER_ID
        JOIN booking_items bi ON b.BOOKING_ID = bi.BOOKING_ID
        JOIN services s ON bi.SERVICE_ID = s.SERVICE_ID
        LEFT JOIN employees e ON bi.THERAPIST_ID = e.EMP_ID
        WHERE b.BOOKING_DATE BETWEEN ? AND ? $bOutletWhere
        ORDER BY b.BOOKING_DATE DESC, b.START_TIME DESC
    ");
    $stmt->execute([$from, $to]);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach($data as &$r) { $r['MOBILE'] = maskPhone($r['MOBILE'], $isAuthorized); }
    jsonOut(['success' => true, 'data' => $data]);
}

// ─── MONTHLY SUMMARY ──────────────────────────────────────────────
elseif ($type === 'monthly_summary') {
    $stmt = $pdo->prepare("
        SELECT DATE_FORMAT(CREATED_AT, '%Y-%m') as month,
               COUNT(*) as bills,
               SUM(GRAND_TOTAL) as revenue,
               SUM(DISCOUNT_AMT) as discounts
        FROM invoices
        WHERE CREATED_AT >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH) AND IS_CANCELLED=0 $plainOutletWhere
        GROUP BY DATE_FORMAT(CREATED_AT, '%Y-%m')
        ORDER BY month DESC
    ");
    $stmt->execute();
    jsonOut(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
}

// ─── UPCOMING APPOINTMENTS ────────────────────────────────────────
elseif ($type === 'upcoming_appointments') {
    $today = date('Y-m-d');
    $stmt = $pdo->prepare("
        SELECT b.BOOKING_ID, b.START_TIME, c.FULL_NAME, c.MOBILE, s.SERVICE_NAME, e.EMP_NAME, b.STATUS, b.LATE_ACTION
        FROM bookings b
        JOIN customers c ON b.CUSTOMER_ID = c.CUSTOMER_ID
        JOIN booking_items bi ON b.BOOKING_ID = bi.BOOKING_ID
        JOIN services s ON bi.SERVICE_ID = s.SERVICE_ID
        LEFT JOIN employees e ON bi.THERAPIST_ID = e.EMP_ID
        WHERE b.BOOKING_DATE = ? AND b.STATUS IN ('confirmed', 'checked_in', 'ongoing') $bOutletWhere
        ORDER BY b.START_TIME ASC
        LIMIT 20
    ");
    $stmt->execute([$today]);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach($data as &$r) { $r['MOBILE'] = maskPhone($r['MOBILE'], $isAuthorized); }
    jsonOut(['success' => true, 'upcoming' => $data]);
}

// ─── DASHBOARD CHARTS ─────────────────────────────────────────────
elseif ($type === 'dashboard_charts') {
    // 1. Last 7 Days Revenue Trend
    $trend = $pdo->query("SELECT DATE(CREATED_AT) as dt, SUM(GRAND_TOTAL) as rev
                          FROM invoices
                          WHERE CREATED_AT >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) AND IS_CANCELLED=0 $plainOutletWhere
                          GROUP BY DATE(CREATED_AT)
                          ORDER BY dt ASC")->fetchAll();

    // 2. Service vs Product Mix
    $mix = $pdo->query("SELECT ITEM_TYPE, SUM(TOTAL_AMT) as total
                        FROM invoice_items ii
                        JOIN invoices i ON ii.INVOICE_ID = i.INVOICE_ID
                        WHERE i.CREATED_AT >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) AND i.IS_CANCELLED=0" . ($activeOidInt ? " AND i.OUTLET_ID=$activeOidInt" : "") . "
                        GROUP BY ITEM_TYPE")->fetchAll(PDO::FETCH_KEY_PAIR);

    jsonOut(['success' => true, 'trend' => $trend, 'mix' => $mix]);
}

// ─── HSN-WISE SALES DETAILED ──────────────────────────────────────
elseif ($type === 'hsn_report') {
    $stmt = $pdo->prepare("
        SELECT ii.HSN_CODE, ii.SERVICE_NAME, 
               SUM(ii.QTY) as total_qty, 
               SUM(ii.TAXABLE_AMT) as total_taxable,
               SUM(ii.CGST_AMT) as total_cgst,
               SUM(ii.SGST_AMT) as total_sgst,
               SUM(ii.TOTAL_AMT) as total_final,
               ii.GST_RATE
        FROM invoice_items ii
        JOIN invoices i ON ii.INVOICE_ID = i.INVOICE_ID
        WHERE DATE(i.CREATED_AT) BETWEEN ? AND ? AND i.IS_CANCELLED=0 AND i.GST_SCHEME='regular'
        GROUP BY ii.HSN_CODE, ii.SERVICE_NAME, ii.GST_RATE
        ORDER BY ii.HSN_CODE ASC
    ");
    $stmt->execute([$from, $to]);
    jsonOut(['success' => true, 'data' => $stmt->fetchAll()]);
}

// ─── LATE CHECK-IN AUDIT ──────────────────────────────────────────
elseif ($type === 'late_checkins') {
    $stmt = $pdo->prepare("
        SELECT b.BOOKING_REF, c.FULL_NAME, b.START_TIME, b.CHECK_IN_TIME, b.LATE_ACTION,
               TIMESTAMPDIFF(MINUTE, CONCAT(b.BOOKING_DATE, ' ', b.START_TIME), b.CHECK_IN_TIME) as delay_mins
        FROM bookings b
        JOIN customers c ON b.CUSTOMER_ID = c.CUSTOMER_ID
        WHERE b.BOOKING_DATE BETWEEN ? AND ?
          AND b.CHECK_IN_TIME IS NOT NULL
          AND TIMESTAMPDIFF(MINUTE, CONCAT(b.BOOKING_DATE, ' ', b.START_TIME), b.CHECK_IN_TIME) > 5
        ORDER BY delay_mins DESC
    ");
    $stmt->execute([$from, $to]);
    jsonOut(['success' => true, 'data' => $stmt->fetchAll()]);
}

// ─── SYSTEM ACTIVITY AUDIT ────────────────────────────────────────
elseif ($type === 'system_audit') {
    $stmt = $pdo->prepare("
        SELECT al.CREATED_AT, u.FULL_NAME as user_name, al.ACTION, al.NEW_DATA as notes
        FROM audit_log al
        LEFT JOIN users u ON al.USER_ID = u.USER_ID
        WHERE DATE(al.CREATED_AT) BETWEEN ? AND ?
        ORDER BY al.CREATED_AT DESC
    ");
    $stmt->execute([$from, $to]);
    jsonOut(['success' => true, 'data' => $stmt->fetchAll()]);
}

else { 
    jsonOut(['success' => false, 'error' => 'Unknown report type or not implemented in this update'], 400); 
}

} catch (Exception $e) {
    jsonOut(['success' => false, 'error' => $e->getMessage()]);
}
