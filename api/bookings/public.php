<?php
/**
 * /api/bookings/public.php
 * Public Online Self-Booking API (no login required).
 *  - GET  : returns active outlets, services (respecting business_type), categories, and public staff list.
 *  - POST : creates an online booking (SOURCE='online', STATUS='pending') + booking_items in one transaction.
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../config/database.php';
addSecurityHeaders();

$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if (($_GET['action'] ?? '') === 'lookup') {
        $q = trim($_GET['q'] ?? '');
        $digits = preg_replace('/[^0-9]/', '', $q);
        $isRef = preg_match('/^[A-Za-z]{2}\d{6,}$/', $q);

        if (!$isRef && strlen($digits) < 10) {
            jsonOut(['success' => false, 'error' => 'Enter a valid 10-digit mobile number or Booking Reference (e.g. BK...).'], 400);
        }

        if ($isRef) {
            $stmt = $pdo->prepare("
                SELECT b.BOOKING_ID, b.BOOKING_REF, b.BOOKING_DATE, b.START_TIME, b.STATUS, b.AMOUNT, b.NOTES,
                       o.OUTLET_NAME, c.FULL_NAME
                FROM bookings b
                JOIN outlets o ON o.OUTLET_ID = b.OUTLET_ID
                JOIN customers c ON c.CUSTOMER_ID = b.CUSTOMER_ID
                WHERE b.BOOKING_REF = ?
                ORDER BY b.BOOKING_DATE DESC, b.START_TIME DESC
                LIMIT 10
            ");
            $stmt->execute([strtoupper($q)]);
        } else {
            $mobile = substr($digits, -10);
            $stmt = $pdo->prepare("
                SELECT b.BOOKING_ID, b.BOOKING_REF, b.BOOKING_DATE, b.START_TIME, b.STATUS, b.AMOUNT, b.NOTES,
                       o.OUTLET_NAME, c.FULL_NAME
                FROM bookings b
                JOIN outlets o ON o.OUTLET_ID = b.OUTLET_ID
                JOIN customers c ON c.CUSTOMER_ID = b.CUSTOMER_ID
                WHERE c.MOBILE LIKE ?
                ORDER BY b.BOOKING_DATE DESC, b.START_TIME DESC
                LIMIT 10
            ");
            $stmt->execute(['%' . $mobile]);
        }

        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            $iStmt = $pdo->prepare("SELECT s.SERVICE_NAME, bi.DURATION, bi.PRICE, e.EMP_NAME AS stylist_name FROM booking_items bi JOIN services s ON s.SERVICE_ID=bi.SERVICE_ID LEFT JOIN employees e ON e.EMP_ID=bi.THERAPIST_ID WHERE bi.BOOKING_ID=?");
            $iStmt->execute([$r['BOOKING_ID']]);
            $r['items'] = $iStmt->fetchAll();
        }
        jsonOut(['success' => true, 'bookings' => $rows]);
    }

    $outlets = $pdo->query("SELECT OUTLET_ID, OUTLET_NAME, LOCATION, OPENING_TIME, CLOSING_TIME, CONTACT_PHONE FROM outlets WHERE IS_ACTIVE=1 ORDER BY OUTLET_ID")->fetchAll();
    $bizType = $pdo->query("SELECT SETTING_VALUE FROM system_settings WHERE SETTING_KEY='business_type'")->fetchColumn() ?: 'both';

    $cSql = "SELECT CAT_ID, CAT_NAME, CAT_TYPE FROM service_categories WHERE IS_ACTIVE=1";
    $sSql = "SELECT s.SERVICE_ID, s.CAT_ID, s.SERVICE_NAME, s.DURATION_MINS, s.PRICE, sc.CAT_NAME, sc.CAT_TYPE
             FROM services s
             LEFT JOIN service_categories sc ON s.CAT_ID = sc.CAT_ID
             WHERE s.IS_ACTIVE=1";
    $params = [];
    if (in_array($bizType, ['salon', 'spa'], true)) {
        $cSql .= " AND CAT_TYPE = ?";
        $sSql .= " AND sc.CAT_TYPE = ?";
        $params[] = $bizType;
    }
    $cSql .= " ORDER BY CAT_NAME";
    $sSql .= " ORDER BY sc.CAT_NAME, s.SERVICE_NAME";

    $cStmt = $pdo->prepare($cSql);
    $cStmt->execute($params);
    $sStmt = $pdo->prepare($sSql);
    $sStmt->execute($params);

    $staff = $pdo->query("
        SELECT e.EMP_ID, e.EMP_NAME, e.DESIGNATION, eo.OUTLET_ID
        FROM employees e
        LEFT JOIN employee_outlets eo ON eo.EMP_ID = e.EMP_ID
        WHERE e.IS_ACTIVE=1
        ORDER BY e.EMP_NAME
    ")->fetchAll();

    jsonOut([
        'success'    => true,
        'brand'      => appName($pdo),
        'outlets'    => $outlets,
        'categories' => $cStmt->fetchAll(),
        'services'   => $sStmt->fetchAll(),
        'staff'      => $staff,
    ]);
}

if ($method === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $outletId   = (int)($in['outlet_id'] ?? 0);
    $serviceIds = array_values(array_filter(array_map('intval', (array)($in['service_ids'] ?? []))));
    $staffId    = (int)($in['staff_id'] ?? 0) ?: null;
    $date       = trim($in['date'] ?? '');
    $time       = trim($in['start_time'] ?? '');
    $fullName   = trim($in['full_name'] ?? '');
    $mobile     = preg_replace('/[^0-9]/', '', (string)($in['mobile'] ?? ''));
    $notes      = trim($in['notes'] ?? '');

    if (!$outletId || !$serviceIds || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !preg_match('/^\d{2}:\d{2}/', $time)) {
        jsonOut(['success' => false, 'error' => 'Please select a branch, at least one service, date, and time.'], 400);
    }
    if ($fullName === '' || strlen($mobile) < 10) {
        jsonOut(['success' => false, 'error' => 'Please enter your name and a valid 10-digit mobile number.'], 400);
    }
    $mobile = substr($mobile, -10);
    if ($date < date('Y-m-d')) {
        jsonOut(['success' => false, 'error' => 'Please choose today or a future date.'], 400);
    }

    // Validate outlet exists
    $oStmt = $pdo->prepare("SELECT OUTLET_ID, OUTLET_NAME FROM outlets WHERE OUTLET_ID=? AND IS_ACTIVE=1");
    $oStmt->execute([$outletId]);
    $outlet = $oStmt->fetch();
    if (!$outlet) {
        jsonOut(['success' => false, 'error' => 'Selected branch is unavailable.'], 404);
    }

    // Validate services & compute totals
    $ph = implode(',', array_fill(0, count($serviceIds), '?'));
    $svStmt = $pdo->prepare("SELECT SERVICE_ID, SERVICE_NAME, PRICE, DURATION_MINS FROM services WHERE IS_ACTIVE=1 AND SERVICE_ID IN ($ph)");
    $svStmt->execute($serviceIds);
    $svcs = $svStmt->fetchAll();
    if (!$svcs) {
        jsonOut(['success' => false, 'error' => 'Selected services were not found.'], 404);
    }

    // Pick a default active employee for booking_items if none chosen (booking_items.THERAPIST_ID is NOT NULL)
    if (!$staffId) {
        $stStmt = $pdo->prepare("SELECT eo.EMP_ID FROM employee_outlets eo JOIN employees e ON e.EMP_ID=eo.EMP_ID WHERE eo.OUTLET_ID=? AND e.IS_ACTIVE=1 ORDER BY eo.EMP_ID LIMIT 1");
        $stStmt->execute([$outletId]);
        $staffId = (int)($stStmt->fetchColumn() ?: $pdo->query("SELECT EMP_ID FROM employees WHERE IS_ACTIVE=1 ORDER BY EMP_ID LIMIT 1")->fetchColumn());
    }

    $totalAmt = 0.0;
    $totalMins = 0;
    foreach ($svcs as $s) {
        $totalAmt += (float)$s['PRICE'];
        $totalMins += (int)($s['DURATION_MINS'] ?: 45);
    }
    $startTime = strlen($time) === 5 ? $time . ':00' : $time;
    $endTime = date('H:i:s', strtotime("$date $startTime") + ($totalMins * 60));

    $pdo->beginTransaction();
    try {
        // Find or create customer by mobile
        $cStmt = $pdo->prepare("SELECT CUSTOMER_ID FROM customers WHERE MOBILE LIKE ? LIMIT 1");
        $cStmt->execute(['%' . $mobile]);
        $custId = (int)$cStmt->fetchColumn();
        if (!$custId) {
            $last = (int)$pdo->query("SELECT MAX(CAST(SUBSTRING(CUST_CODE,2) AS UNSIGNED)) FROM customers WHERE CUST_CODE LIKE 'C%'")->fetchColumn();
            $code = 'C' . str_pad($last + 1, 4, '0', STR_PAD_LEFT);
            $pdo->prepare("INSERT INTO customers (OUTLET_ID, CUST_CODE, FULL_NAME, MOBILE) VALUES (?,?,?,?)")
                ->execute([$outletId, $code, $fullName, $mobile]);
            $custId = (int)$pdo->lastInsertId();
        }

        $ref = nextBookingRef($pdo);
        $pdo->prepare("
            INSERT INTO bookings (OUTLET_ID, BOOKING_REF, CUSTOMER_ID, BOOKING_DATE, START_TIME, END_TIME, SERVICE_ID, THERAPIST_ID, STATUS, SOURCE, NOTES, AMOUNT)
            VALUES (?,?,?,?,?,?,?,?,'pending','online',?,?)
        ")->execute([$outletId, $ref, $custId, $date, $startTime, $endTime, $svcs[0]['SERVICE_ID'], $staffId, $notes ?: null, $totalAmt]);
        $bookingId = (int)$pdo->lastInsertId();

        $biStmt = $pdo->prepare("INSERT INTO booking_items (BOOKING_ID, SERVICE_ID, THERAPIST_ID, DURATION, STATUS, PRICE) VALUES (?,?,?,?,'booked',?)");
        foreach ($svcs as $s) {
            $biStmt->execute([$bookingId, $s['SERVICE_ID'], $staffId, (int)($s['DURATION_MINS'] ?: 45), (float)$s['PRICE']]);
        }

        $pdo->commit();
        jsonOut([
            'success'      => true,
            'booking_id'   => $bookingId,
            'booking_ref'  => $ref,
            'outlet_name'  => $outlet['OUTLET_NAME'],
            'date'         => $date,
            'start_time'   => substr($startTime, 0, 5),
            'total_amount' => $totalAmt,
            'services'     => array_column($svcs, 'SERVICE_NAME'),
        ]);
    } catch (Throwable $e) {
        $pdo->rollBack();
        jsonOut(['success' => false, 'error' => 'Could not save booking. Please try again.'], 500);
    }
}

jsonOut(['success' => false, 'error' => 'Method not allowed'], 405);
