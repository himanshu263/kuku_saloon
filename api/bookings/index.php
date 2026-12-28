<?php
// /api/bookings/index.php
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';

try {
    ob_start();
    $session = requireLogin();
    $pdo     = getDB();
    $method  = $_SERVER['REQUEST_METHOD'];

// ─── GET — list bookings ─────────────────────────────────────────
if ($method === 'GET') {
    $date     = $_GET['date']      ?? date('Y-m-d');
    $outletId = (int)($_GET['outlet_id'] ?? $session['outlet_id'] ?? 0);
    $status   = $_GET['status']    ?? '';
    $bid      = (int)($_GET['booking_id'] ?? 0);

    $where = $bid ? ['b.BOOKING_ID = ?'] : ['b.BOOKING_DATE = ?'];
    $params = [$bid ?: $date];

    if (!isAdminOrAbove($session) && $session['outlet_id']) {
        $where[] = 'b.OUTLET_ID = ?';
        $params[] = $session['outlet_id'];
    } elseif ($outletId && (!$bid || isset($_GET['outlet_id']))) {
        // When fetching a specific booking_id as owner/superadmin, do NOT filter it
        // out by the active session outlet — otherwise clicking "Bill" on another
        // branch's booking returns empty results in POS.
        $where[] = 'b.OUTLET_ID = ?';
        $params[] = $outletId;
    }
    if ($status) { $where[] = 'b.STATUS = ?'; $params[] = $status; }

    // Also support filtering by customer_id (used by POS to auto-detect today's booking)
    $custFilterId = (int)($_GET['customer_id'] ?? 0);
    if ($custFilterId && !$bid) {
        $where[] = 'b.CUSTOMER_ID = ?';
        $params[] = $custFilterId;
    }

    $sql = "SELECT b.*, 
                   c.FULL_NAME AS customer_name, c.MOBILE AS customer_mobile, c.GENDER AS customer_gender,
                   o.OUTLET_NAME
            FROM   bookings b
            JOIN   customers c ON b.CUSTOMER_ID = c.CUSTOMER_ID
            JOIN   outlets   o ON b.OUTLET_ID   = o.OUTLET_ID
            WHERE  " . implode(' AND ', $where) . "
            ORDER BY b.START_TIME ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $bookings = $stmt->fetchAll();

    // Fetch items for each booking
    foreach ($bookings as &$b) {
        $iStmt = $pdo->prepare("
            SELECT bi.*, s.SERVICE_NAME, s.PRICE AS svc_price, s.COLOR_CODE, s.GST_RATE, s.HSN_CODE, s.IS_DISCOUNTABLE, e.EMP_NAME AS therapist_name
            FROM booking_items bi
            JOIN services s ON bi.SERVICE_ID = s.SERVICE_ID
            LEFT JOIN employees e ON bi.THERAPIST_ID = e.EMP_ID
            WHERE bi.BOOKING_ID = ?
        ");
        $iStmt->execute([$b['BOOKING_ID']]);
        $b['items'] = $iStmt->fetchAll();

        // Fallback for single-service / legacy bookings missing booking_items rows
        if (empty($b['items']) && !empty($b['SERVICE_ID'])) {
            $fbStmt = $pdo->prepare("
                SELECT s.SERVICE_ID, s.SERVICE_NAME, s.PRICE, s.PRICE AS svc_price, s.DURATION_MINS AS DURATION,
                       s.COLOR_CODE, s.GST_RATE, s.HSN_CODE, s.IS_DISCOUNTABLE,
                       ? AS THERAPIST_ID, e.EMP_NAME AS therapist_name
                FROM services s
                LEFT JOIN employees e ON e.EMP_ID = ?
                WHERE s.SERVICE_ID = ?
            ");
            $fbStmt->execute([$b['THERAPIST_ID'] ?? null, $b['THERAPIST_ID'] ?? null, $b['SERVICE_ID']]);
            $fbItem = $fbStmt->fetch();
            if ($fbItem) $b['items'] = [$fbItem];
        }
        
        // Backward compatibility for existing UI logic if it expects top-level therapist/service
        if (!empty($b['items'])) {
            $b['SERVICE_NAME']   = $b['items'][0]['SERVICE_NAME'];
            $b['therapist_name'] = $b['items'][0]['therapist_name'];
            $b['THERAPIST_ID']   = $b['items'][0]['THERAPIST_ID'];
            $b['DURATION']       = $b['items'][0]['DURATION'];
        }

        $b['customer_mobile'] = maskPhone($b['customer_mobile'], isAdminOrAbove($session));
    }

    ob_clean();
    jsonOut(['success' => true, 'bookings' => $bookings, 'date' => $date]);
}

// ─── POST — create multi-service booking ──────────────────────────
elseif ($method === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];

    $outletId   = (int)($in['outlet_id']   ?? $session['outlet_id']  ?? 0);
    $customerId = (int)($in['customer_id'] ?? 0);
    $date       = $in['date']       ?? '';
    $startTime  = $in['start_time'] ?? '';
    $items      = $in['items']      ?? []; // Array of {service_id, therapist_id, duration}
    $notes      = $in['notes']      ?? '';

    if (!$outletId || !$customerId || empty($items) || !$date || !$startTime) {
        jsonOut(['success' => false, 'error' => 'Missing required fields'], 400);
    }

    // ─── ROSTER CHECK ─────────────────────────────────────────────
    $dayOfWeek = date('w', strtotime($date)); // 0 (Sun) to 6 (Sat)
    foreach ($items as $it) {
        if (empty($it['therapist_id'])) continue;
        
        $chk = $pdo->prepare("
            SELECT COUNT(*) FROM staff_roster 
            WHERE EMP_ID = ? 
            AND (
                (TYPE='weekly' AND OFF_DAY = ?) OR 
                (TYPE='leave'  AND OFF_DATE = ?)
            )
        ");
        $chk->execute([$it['therapist_id'], $dayOfWeek, $date]);
        if ($chk->fetchColumn() > 0) {
            $empName = $pdo->query("SELECT EMP_NAME FROM employees WHERE EMP_ID=" . (int)$it['therapist_id'])->fetchColumn();
            jsonOut(['success' => false, 'error' => "$empName is OFF on this day. Please choose another therapist."], 400);
        }
    }

    $pdo->beginTransaction();
    try {
        $ref = nextBookingRef($pdo);
        $totalAmount = array_reduce($items, fn($acc, $it) => $acc + ($it['price'] ?? 0), 0);
        
        // Insert Master
        $stmt = $pdo->prepare("
            INSERT INTO bookings (OUTLET_ID, BOOKING_REF, CUSTOMER_ID, BOOKING_DATE, START_TIME, STATUS, NOTES, AMOUNT, CREATED_BY)
            VALUES (?,?,?,?,?,'confirmed',?,?,?)
        ");
        $stmt->execute([$outletId, $ref, $customerId, $date, $startTime, $notes, $totalAmount, $session['user_id']]);
        $bookingId = $pdo->lastInsertId();

        // Insert Items
        $itStmt = $pdo->prepare("
            INSERT INTO booking_items (BOOKING_ID, SERVICE_ID, THERAPIST_ID, DURATION, PRICE, STATUS)
            VALUES (?,?,?,?,?, 'booked')
        ");
        foreach ($items as $it) {
            $itStmt->execute([
                $bookingId, 
                (int)$it['service_id'], 
                (int)$it['therapist_id'], 
                (int)($it['duration'] ?? 60),
                (float)($it['price'] ?? 0)
            ]);
        }

        $pdo->commit();
        auditLog($pdo, $session, 'booking_create_multi', 'bookings', $bookingId);
        jsonOut(['success' => true, 'booking_id' => $bookingId, 'booking_ref' => $ref]);
    } catch (Throwable $e) {
        $pdo->rollBack();
        jsonOut(['success' => false, 'error' => $e->getMessage()], 500);
    }
}

// ─── PATCH — update status / Check-In ──────────────────────────────
elseif ($method === 'PATCH') {
    $in        = json_decode(file_get_contents('php://input'), true) ?? [];
    $bookingId = (int)($in['booking_id'] ?? 0);
    $status    = $in['status'] ?? '';
    
    if (!$bookingId || !$status) jsonOut(['success' => false, 'error' => 'Invalid parameters'], 400);

    $updates = ["STATUS = ?"];
    $params  = [$status];

    if ($status === 'checked_in') {
        $updates[] = "CHECK_IN_TIME = NOW()";
    } elseif ($status === 'ongoing') {
        $updates[] = "ACTUAL_START = NOW()";
    } elseif ($status === 'completed') {
        $updates[] = "ACTUAL_END = NOW()";
    }

    $params[] = $bookingId;
    $sql = "UPDATE bookings SET " . implode(', ', $updates) . " WHERE BOOKING_ID = ?";
    $pdo->prepare($sql)->execute($params);
    
    // Also update items status to match if applicable
    $pdo->prepare("UPDATE booking_items SET STATUS = ? WHERE BOOKING_ID = ?")->execute([$status, $bookingId]);

    auditLog($pdo, $session, "booking_status_$status", 'bookings', $bookingId);
    jsonOut(['success' => true, 'message' => "Status updated to $status"]);
}

elseif ($method === 'PUT') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $bookingId  = (int)($in['booking_id']  ?? 0);
    $customerId = (int)($in['customer_id'] ?? 0);
    $date       = $in['date']       ?? '';
    $startTime  = $in['start_time'] ?? '';
    $items      = $in['items']      ?? [];
    $notes      = $in['notes']      ?? '';

    if (!$bookingId || !$customerId || empty($items) || !$date || !$startTime) {
        jsonOut(['success' => false, 'error' => 'Missing required fields for update'], 400);
    }

    // ─── ROSTER CHECK ─────────────────────────────────────────────
    $dayOfWeek = date('w', strtotime($date));
    foreach ($items as $it) {
        if (empty($it['therapist_id'])) continue;
        $chk = $pdo->prepare("
            SELECT COUNT(*) FROM staff_roster 
            WHERE EMP_ID = ? AND ((TYPE='weekly' AND OFF_DAY = ?) OR (TYPE='leave' AND OFF_DATE = ?))
        ");
        $chk->execute([$it['therapist_id'], $dayOfWeek, $date]);
        if ($chk->fetchColumn() > 0) {
            $empName = $pdo->query("SELECT EMP_NAME FROM employees WHERE EMP_ID=" . (int)$it['therapist_id'])->fetchColumn();
            jsonOut(['success' => false, 'error' => "$empName is OFF on this day."], 400);
        }
    }

    $pdo->beginTransaction();
    try {
        $totalAmount = array_reduce($items, fn($acc, $it) => $acc + ($it['price'] ?? 0), 0);
        
        // Update Master
        $stmt = $pdo->prepare("
            UPDATE bookings SET CUSTOMER_ID=?, BOOKING_DATE=?, START_TIME=?, NOTES=?, AMOUNT=?
            WHERE  BOOKING_ID=?
        ");
        $stmt->execute([$customerId, $date, $startTime, $notes, $totalAmount, $bookingId]);

        // Refresh Items: Delete existing and insert new
        $pdo->prepare("DELETE FROM booking_items WHERE BOOKING_ID=?")->execute([$bookingId]);

        $itStmt = $pdo->prepare("
            INSERT INTO booking_items (BOOKING_ID, SERVICE_ID, THERAPIST_ID, DURATION, PRICE, STATUS)
            VALUES (?,?,?,?,?, 'booked')
        ");
        foreach ($items as $it) {
            $itStmt->execute([
                $bookingId, 
                (int)$it['service_id'], 
                (int)$it['therapist_id'], 
                (int)($it['duration'] ?? 60),
                (float)($it['price'] ?? 0)
            ]);
        }

        $pdo->commit();
        auditLog($pdo, $session, 'booking_update_full', 'bookings', $bookingId);
        jsonOut(['success' => true, 'message' => 'Booking updated successfully']);
    } catch (Throwable $e) {
        $pdo->rollBack();
        jsonOut(['success' => false, 'error' => $e->getMessage()], 500);
    }
}

elseif ($method === 'DELETE') {
    $in        = json_decode(file_get_contents('php://input'), true) ?? [];
    $bookingId = (int)($in['booking_id'] ?? 0);
    $pdo->prepare("UPDATE bookings SET STATUS='cancelled' WHERE BOOKING_ID=?")->execute([$bookingId]);
    ob_clean();
    jsonOut(['success' => true]);
}

else { 
    ob_clean();
    jsonOut(['success' => false, 'error' => 'Method not allowed'], 405); 
}

} catch (Throwable $e) {
    ob_clean();
    jsonOut(['success' => false, 'error' => $e->getMessage()]);
}
