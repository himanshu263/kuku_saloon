<?php
// /api/dashboard/index.php — Enhanced for modern dashboard
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';

$session  = requireLogin();
$pdo      = getDB();
$outletId = (int)($_GET['outlet_id'] ?? $session['outlet_id'] ?? 0);
$range    = $_GET['range'] ?? 'today';
$today    = date('Y-m-d');

$activeOid    = (!isAdminOrAbove($session) && $session['outlet_id']) ? (int)$session['outlet_id'] : $outletId;
$outletFilter = $activeOid > 0 ? " AND OUTLET_ID=$activeOid" : '';
$bOutletFilter = $activeOid > 0 ? " AND b.OUTLET_ID=$activeOid" : '';

// 1. Revenue & Growth
// Cancelled bills must never count toward revenue — otherwise this figure
// disagrees with every report/reprint screen, which all exclude them.
$todayRev = $pdo->query("SELECT COALESCE(SUM(GRAND_TOTAL),0) FROM invoices WHERE INVOICE_DATE='$today' AND IS_CANCELLED=0 $outletFilter")->fetchColumn();
$prevDay  = date('Y-m-d', strtotime('-1 day'));
$prevRev  = $pdo->query("SELECT COALESCE(SUM(GRAND_TOTAL),0) FROM invoices WHERE INVOICE_DATE='$prevDay' AND IS_CANCELLED=0 $outletFilter")->fetchColumn();
$growth   = $prevRev > 0 ? round((($todayRev - $prevRev) / $prevRev) * 100, 1) : 0;

// 2. Bookings
$bookings = $pdo->query("SELECT COUNT(*) as total, SUM(STATUS='completed') as completed FROM bookings WHERE BOOKING_DATE='$today' $outletFilter")->fetch();

// 3. Occupancy
$occ = $pdo->query("SELECT COUNT(*) as total, SUM(LIVE_STATUS='occupied') as occupied FROM rooms WHERE IS_ACTIVE=1 $outletFilter")->fetch();
$occPct = $occ['total'] > 0 ? round(($occ['occupied'] / $occ['total']) * 100) : 0;

// 4. Attendance
$att = $pdo->query("SELECT COUNT(*) as present FROM attendance WHERE ATTEND_DATE='$today' AND STATUS='present' $outletFilter")->fetch();
$totalStaff = $pdo->query("SELECT COUNT(*) FROM employee_outlets WHERE 1 " . ($activeOid > 0 ? " AND OUTLET_ID=$activeOid" : ""))->fetchColumn();

// 5. Upcoming
$upcoming = $pdo->query("SELECT b.START_TIME, c.FULL_NAME as customer_name, s.SERVICE_NAME, e.EMP_NAME
    FROM bookings b
    JOIN customers c ON b.CUSTOMER_ID=c.CUSTOMER_ID
    JOIN services s ON b.SERVICE_ID=s.SERVICE_ID
    LEFT JOIN employees e ON b.THERAPIST_ID=e.EMP_ID
    WHERE b.BOOKING_DATE='$today' AND b.STATUS IN ('confirmed','pending') $bOutletFilter
    ORDER BY b.START_TIME ASC LIMIT 5")->fetchAll();

// 6. Low Stock
$lowStock = $pdo->query("SELECT ITEM_NAME AS PRODUCT_NAME, QUANTITY AS CURRENT_STOCK, MIN_STOCK_LEVEL FROM inventory_items
    WHERE QUANTITY <= MIN_STOCK_LEVEL AND IS_ACTIVE=1 $outletFilter LIMIT 5")->fetchAll();

// 7. Charts
$revTrend = $pdo->query("SELECT INVOICE_DATE as date, SUM(GRAND_TOTAL) as rev FROM invoices
    WHERE INVOICE_DATE >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) AND IS_CANCELLED=0 $outletFilter
    GROUP BY INVOICE_DATE ORDER BY INVOICE_DATE ASC")->fetchAll();

$busyHours = $pdo->query("SELECT HOUR(START_TIME) as hour, COUNT(*) as count FROM bookings 
    WHERE BOOKING_DATE='$today' $outletFilter 
    GROUP BY hour ORDER BY hour ASC")->fetchAll();

jsonOut([
    'success' => true,
    'revenue' => ['today' => (float)$todayRev, 'growth_pct' => (float)$growth],
    'bookings' => ['total' => (int)$bookings['total'], 'completed' => (int)$bookings['completed']],
    'occupancy' => ['pct' => (int)$occPct, 'active_rooms' => (int)$occ['occupied']],
    'attendance' => ['present' => (int)$att['present'], 'total' => (int)$totalStaff],
    'upcoming' => $upcoming,
    'low_stock' => $lowStock,
    'charts' => [
        'revenue' => $revTrend,
        'busy_hours' => $busyHours
    ]
]);
?>
