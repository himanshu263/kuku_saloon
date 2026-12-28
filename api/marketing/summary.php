<?php
// GET  /api/marketing/summary.php?outlet_id=
// POST /api/marketing/summary.php { customer_id, campaign_type, message_text } — log sent campaign
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';

$session = requireLogin();
$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];

// ── POST: Log a campaign message sent via WhatsApp / manual outreach ──
if ($method === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $custId = (int)($in['customer_id'] ?? 0);
    $rawType = strtolower(trim((string)($in['campaign_type'] ?? 'promo')));
    $allowedTypes = ['birthday', 'anniversary', 'winback', 'vip', 'promo', 'reminder'];
    $type = in_array($rawType, $allowedTypes, true) ? $rawType : 'promo';
    $msg  = trim((string)($in['message_text'] ?? ''));

    if (!$custId || $msg === '') {
        jsonOut(['success' => false, 'error' => 'Customer and message are required'], 400);
    }

    try {
        $chk = $pdo->prepare("SELECT CUSTOMER_ID, OUTLET_ID FROM customers WHERE CUSTOMER_ID=? AND IS_ACTIVE=1");
        $chk->execute([$custId]);
        $cust = $chk->fetch();
        if (!$cust) {
            jsonOut(['success' => false, 'error' => 'Customer not found'], 404);
        }
        if (!isAdminOrAbove($session) && !empty($session['outlet_id']) && !empty($cust['OUTLET_ID']) && (int)$cust['OUTLET_ID'] !== (int)$session['outlet_id']) {
            jsonOut(['success' => false, 'error' => 'Access denied for this outlet'], 403);
        }

        $stmt = $pdo->prepare("INSERT INTO marketing_campaigns (campaign_type, customer_id, message_text, status) VALUES (?, ?, ?, 'sent')");
        $stmt->execute([$type, $custId, substr($msg, 0, 1000)]);
        jsonOut(['success' => true, 'id' => (int)$pdo->lastInsertId(), 'message' => 'Campaign logged']);
    } catch (Throwable $e) {
        jsonOut(['success' => false, 'error' => 'Could not log campaign'], 500);
    }
}

// ── GET: Retention & campaign summary ──
try {
    $isAdm = isAdminOrAbove($session);
    $outletId = (!$isAdm && !empty($session['outlet_id']))
        ? (int)$session['outlet_id']
        : (isset($_GET['outlet_id']) && $_GET['outlet_id'] !== '' ? (int)$_GET['outlet_id'] : (int)($session['outlet_id'] ?? 0));

    $cWhere = 'c.IS_ACTIVE = 1';
    $cParams = [];
    if ($outletId > 0) {
        $cWhere .= ' AND (c.OUTLET_ID = ? OR c.OUTLET_ID IS NULL)';
        $cParams[] = $outletId;
    }

    // Build next-7-day mm-dd lookup list safely
    $nextDays = [];
    for ($i = 0; $i <= 7; $i++) {
        $nextDays[date('m-d', strtotime("+$i days"))] = $i;
    }
    $todayMd = date('m-d');
    $companyName = appName($pdo);

    // Fetch customers with DOB or Anniversary for Today + Next 7 Days
    $celStmt = $pdo->prepare("
        SELECT c.CUSTOMER_ID, c.FULL_NAME, c.MOBILE, c.DATE_OF_BIRTH, c.ANNIVERSARY,
               c.TOTAL_VISITS, c.TOTAL_SPENT, c.LOYALTY_POINTS
        FROM customers c
        WHERE $cWhere AND (c.DATE_OF_BIRTH IS NOT NULL OR c.ANNIVERSARY IS NOT NULL)
    ");
    $celStmt->execute($cParams);
    $bdayToday = 0;
    $annivToday = 0;
    $celebrations = [];

    foreach ($celStmt->fetchAll() as $c) {
        if (!empty($c['DATE_OF_BIRTH'])) {
            $md = date('m-d', strtotime($c['DATE_OF_BIRTH']));
            if (isset($nextDays[$md])) {
                if ($md === $todayMd) $bdayToday++;
                $celebrations[] = [
                    'CUSTOMER_ID' => (int)$c['CUSTOMER_ID'],
                    'FULL_NAME' => $c['FULL_NAME'],
                    'MOBILE' => $c['MOBILE'],
                    'event_type' => 'BIRTHDAY',
                    'event_date' => date('d M', strtotime($c['DATE_OF_BIRTH'])),
                    'days_away' => $nextDays[$md],
                    'TOTAL_SPENT' => (float)$c['TOTAL_SPENT'],
                ];
            }
        }
        if (!empty($c['ANNIVERSARY'])) {
            $md = date('m-d', strtotime($c['ANNIVERSARY']));
            if (isset($nextDays[$md])) {
                if ($md === $todayMd) $annivToday++;
                $celebrations[] = [
                    'CUSTOMER_ID' => (int)$c['CUSTOMER_ID'],
                    'FULL_NAME' => $c['FULL_NAME'],
                    'MOBILE' => $c['MOBILE'],
                    'event_type' => 'ANNIVERSARY',
                    'event_date' => date('d M', strtotime($c['ANNIVERSARY'])),
                    'days_away' => $nextDays[$md],
                    'TOTAL_SPENT' => (float)$c['TOTAL_SPENT'],
                ];
            }
        }
    }
    usort($celebrations, fn($a, $b) => $a['days_away'] <=> $b['days_away'] ?: strcmp($a['FULL_NAME'], $b['FULL_NAME']));

    // Win-Back: customers inactive 30+ days (or no invoice in 30d)
    $wbStmt = $pdo->prepare("
        SELECT c.CUSTOMER_ID, c.FULL_NAME, c.MOBILE, c.TOTAL_VISITS, c.TOTAL_SPENT,
               MAX(i.INVOICE_DATE) AS last_invoice,
               DATEDIFF(CURDATE(), COALESCE(MAX(i.INVOICE_DATE), DATE(c.CREATED_AT))) AS days_idle
        FROM customers c
        LEFT JOIN invoices i ON i.CUSTOMER_ID = c.CUSTOMER_ID AND i.IS_CANCELLED = 0
        WHERE $cWhere
        GROUP BY c.CUSTOMER_ID
        HAVING days_idle >= 30
        ORDER BY c.TOTAL_SPENT DESC, days_idle DESC
        LIMIT 30
    ");
    $wbStmt->execute($cParams);
    $winback = $wbStmt->fetchAll();

    // VIP Top Spenders
    $vipStmt = $pdo->prepare("
        SELECT c.CUSTOMER_ID, c.FULL_NAME, c.MOBILE, c.TOTAL_VISITS, c.TOTAL_SPENT, c.LOYALTY_POINTS
        FROM customers c
        WHERE $cWhere
        ORDER BY c.TOTAL_SPENT DESC, c.TOTAL_VISITS DESC
        LIMIT 20
    ");
    $vipStmt->execute($cParams);
    $vips = $vipStmt->fetchAll();

    // Total & recent campaigns
    $campWhere = '1=1';
    $campParams = [];
    if ($outletId > 0) {
        $campWhere = '(c.OUTLET_ID = ? OR c.OUTLET_ID IS NULL)';
        $campParams[] = $outletId;
    }
    $totStmt = $pdo->prepare("SELECT COUNT(*) FROM marketing_campaigns m JOIN customers c ON m.customer_id = c.CUSTOMER_ID WHERE $campWhere");
    $totStmt->execute($campParams);
    $totalSent = (int)$totStmt->fetchColumn();

    $recStmt = $pdo->prepare("
        SELECT m.id, m.campaign_type, m.message_text, m.status, m.created_at, c.FULL_NAME, c.MOBILE
        FROM marketing_campaigns m
        JOIN customers c ON m.customer_id = c.CUSTOMER_ID
        WHERE $campWhere
        ORDER BY m.created_at DESC
        LIMIT 50
    ");
    $recStmt->execute($campParams);
    $recent = $recStmt->fetchAll();

    jsonOut([
        'success' => true,
        'company_name' => $companyName,
        'total_sent' => $totalSent,
        'bday_today' => $bdayToday,
        'anniv_today' => $annivToday,
        'upcoming_7d' => count($celebrations),
        'inactive_30d' => count($winback),
        'vip_count' => count(array_filter($vips, fn($v) => (float)$v['TOTAL_SPENT'] > 0)),
        'celebrations' => $celebrations,
        'winback' => $winback,
        'vips' => $vips,
        'recent' => $recent,
    ]);
} catch (Throwable $e) {
    jsonOut(['success' => false, 'error' => 'Failed to load marketing insights'], 500);
}
