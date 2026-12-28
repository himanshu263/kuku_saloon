<?php
// GET /api/staff/dashboard.php
header('Content-Type: application/json');
require_once '../../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['lifetime'=>0,'path'=>APP_BASE,'secure'=>false,'httponly'=>true,'samesite'=>'Lax']);
    session_start();
}

if (empty($_SESSION['staff_id'])) {
    jsonOut(['success' => false, 'error' => 'Unauthorized'], 401);
}

$pdo = getDB();
$empId = $_SESSION['staff_id'];
$today = date('Y-m-d');

// Total Appointments Today
$stmt = $pdo->prepare("SELECT COUNT(DISTINCT b.BOOKING_ID) FROM bookings b JOIN booking_items bi ON b.BOOKING_ID = bi.BOOKING_ID WHERE bi.THERAPIST_ID = ? AND b.BOOKING_DATE = ? AND b.STATUS NOT IN ('cancelled', 'no_show')");
$stmt->execute([$empId, $today]);
$totalApts = $stmt->fetchColumn();

// Completed Services
$stmt = $pdo->prepare("SELECT COUNT(DISTINCT b.BOOKING_ID) FROM bookings b JOIN booking_items bi ON b.BOOKING_ID = bi.BOOKING_ID WHERE bi.THERAPIST_ID = ? AND b.BOOKING_DATE = ? AND b.STATUS = 'completed'");
$stmt->execute([$empId, $today]);
$completed = $stmt->fetchColumn();

// Pending Services
$stmt = $pdo->prepare("SELECT COUNT(DISTINCT b.BOOKING_ID) FROM bookings b JOIN booking_items bi ON b.BOOKING_ID = bi.BOOKING_ID WHERE bi.THERAPIST_ID = ? AND b.BOOKING_DATE = ? AND b.STATUS IN ('pending', 'confirmed', 'waiting', 'checked_in')");
$stmt->execute([$empId, $today]);
$pending = $stmt->fetchColumn();

// Employee's commission plan (used to compute earnings below — there's no
// separate ledger table populated by the live billing flow, so it's derived
// from actual sales each time rather than read from a stale running total)
$stmt = $pdo->prepare("SELECT COMMISSION_TYPE, COMMISSION_VALUE FROM employees WHERE EMP_ID=?");
$stmt->execute([$empId]);
$commPlan = $stmt->fetch();
$commType  = $commPlan['COMMISSION_TYPE']  ?? 'percentage';
$commValue = (float)($commPlan['COMMISSION_VALUE'] ?? 0);

// Today's Sales — actual billing writes per-employee splits to
// service_employee_map (supports multiple staff sharing one service), not a
// simple ASSIGNED_EMP_ID column on invoice_items.
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(sem.ALLOCATED_AMOUNT), 0) AS total, COUNT(*) AS cnt
    FROM service_employee_map sem
    JOIN invoices i ON sem.INVOICE_ID = i.INVOICE_ID
    WHERE sem.EMPLOYEE_ID = ? AND DATE(i.CREATED_AT) = ? AND i.IS_CANCELLED = 0
");
$stmt->execute([$empId, $today]);
$todayRow = $stmt->fetch();
$sales = (float)$todayRow['total'];
$commission = $commType === 'percentage' ? round($sales * $commValue / 100, 2) : round(((int)$todayRow['cnt']) * $commValue, 2);

// Monthly Sales
$monthStart = date('Y-m-01');
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(sem.ALLOCATED_AMOUNT), 0) AS total, COUNT(*) AS cnt
    FROM service_employee_map sem
    JOIN invoices i ON sem.INVOICE_ID = i.INVOICE_ID
    WHERE sem.EMPLOYEE_ID = ? AND i.CREATED_AT >= ? AND i.IS_CANCELLED = 0
");
$stmt->execute([$empId, $monthStart]);
$monthRow = $stmt->fetch();
$monthlySales = (float)$monthRow['total'];
$monthlyCommission = $commType === 'percentage' ? round($monthlySales * $commValue / 100, 2) : round(((int)$monthRow['cnt']) * $commValue, 2);

// Working Hours Today (from attendance)
$stmt = $pdo->prepare("
    SELECT MIN(IN_TIME) as first_in, MAX(OUT_TIME) as last_out
    FROM attendance
    WHERE EMP_CODE = ? AND ATTEND_DATE = ?
");
$stmt->execute([$_SESSION['staff_code'], $today]);
$att = $stmt->fetch();
$hours = '0h 0m';
if ($att && $att['first_in']) {
    $in = strtotime($att['first_in']);
    $out = $att['last_out'] ? strtotime($att['last_out']) : time();
    $diff = $out - $in;
    $hours = floor($diff / 3600) . 'h ' . floor(($diff / 60) % 60) . 'm';
}

jsonOut([
    'success' => true,
    'data' => [
        'total_appointments' => $totalApts,
        'completed_services' => $completed,
        'pending_services' => $pending,
        'today_sales' => $sales,
        'today_commission' => $commission,
        'monthly_sales' => $monthlySales,
        'monthly_commission' => $monthlyCommission,
        'working_hours' => $hours
    ]
]);
