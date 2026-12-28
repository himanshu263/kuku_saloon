<?php
// POST /kuku_ai/api.php
// KUKU AI Assistant — supports both Public Website (mode=public) and Admin ERP (mode=admin)
// Works out-of-the-box using live DB queries (no external API key required).
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';

$pdo = getDB();
$companyName = appName($pdo);

$in = json_decode(file_get_contents('php://input'), true) ?? [];
$mode = ($in['mode'] ?? 'public') === 'admin' ? 'admin' : 'public';
$msg  = trim((string)($in['message'] ?? ''));

if ($msg === '') {
    jsonOut(['success' => false, 'error' => 'Please enter a message'], 400);
}
if (mb_strlen($msg) > 500) {
    $msg = mb_substr($msg, 0, 500);
}

$q = mb_strtolower($msg);
$has = fn(array $words): bool => (bool)array_filter($words, fn($w) => str_contains($q, $w));

$currency = (string)($pdo->query("SELECT SETTING_VALUE FROM system_settings WHERE SETTING_KEY='currency_symbol'")->fetchColumn() ?: '₹');
$base = APP_BASE;

// ════════════════════════════════════════════════════════════════════
//  ADMIN ERP MODE — Requires Login & Respects Role / Outlet Scoping
// ════════════════════════════════════════════════════════════════════
if ($mode === 'admin') {
    $session = requireLogin();
    addSecurityHeaders();

    $isAdm = isAdminOrAbove($session);
    $oid = (!$isAdm && !empty($session['outlet_id']))
        ? (int)$session['outlet_id']
        : (int)($session['outlet_id'] ?? 0);
    $firstName = trim(explode(' ', (string)($session['full_name'] ?? 'Admin'))[0]);

    $reply = '';
    $links = [];
    $suggestions = ['Today revenue', 'Today bookings', 'Staff attendance', 'Low stock', 'Pending tickets', 'Feedback rating'];

    try {
        // 1. Greeting
        if ($has(['hi', 'hello', 'hey', 'good morning', 'good evening', 'namaste']) && mb_strlen($q) <= 22) {
            $reply = "Hi $firstName! I'm KUKU AI, your live salon ERP assistant. Ask me about today's revenue, bookings, attendance, low stock, pending tickets, feedback ratings, or top services.";
            $links = [
                ['label' => 'POS & Bill', 'url' => $base . 'admin/billing.php'],
                ['label' => 'Bookings', 'url' => $base . 'admin/bookings.php'],
            ];
        }
        // 2. Revenue / Sales / Invoices
        elseif ($has(['revenue', 'sale', 'sales', 'earning', 'income', 'collection', 'bill', 'invoice', 'business'])) {
            $today = date('Y-m-d');
            $monthStart = date('Y-m-01');
            $whereO = $oid > 0 ? ' AND OUTLET_ID = ?' : '';
            $pDay = $oid > 0 ? [$today, $oid] : [$today];
            $pMon = $oid > 0 ? [$monthStart, $today, $oid] : [$monthStart, $today];

            $dStmt = $pdo->prepare("SELECT COUNT(*) AS cnt, COALESCE(SUM(GRAND_TOTAL),0) AS tot FROM invoices WHERE INVOICE_DATE=? AND IS_CANCELLED=0$whereO");
            $dStmt->execute($pDay);
            $dayRow = $dStmt->fetch();

            $mStmt = $pdo->prepare("SELECT COUNT(*) AS cnt, COALESCE(SUM(GRAND_TOTAL),0) AS tot FROM invoices WHERE INVOICE_DATE BETWEEN ? AND ? AND IS_CANCELLED=0$whereO");
            $mStmt->execute($pMon);
            $monRow = $mStmt->fetch();

            $scopeLbl = $oid > 0 ? 'your active branch' : 'all outlets';
            $reply = "Sales summary ($scopeLbl):\n"
                   . "• Today: {$currency}" . number_format((float)$dayRow['tot'], 2) . " across {$dayRow['cnt']} bill(s)\n"
                   . "• This Month: {$currency}" . number_format((float)$monRow['tot'], 2) . " across {$monRow['cnt']} bill(s)";
            $links = [
                ['label' => 'Open POS & Billing', 'url' => $base . 'admin/billing.php'],
                ['label' => 'Sales Reports', 'url' => $base . 'admin/sales_reports.php'],
            ];
        }
        // 3. Bookings / Appointments
        elseif ($has(['booking', 'appointment', 'schedule', 'slot'])) {
            $today = date('Y-m-d');
            $whereO = $oid > 0 ? ' AND OUTLET_ID = ?' : '';
            $p = $oid > 0 ? [$today, $oid] : [$today];

            $stmt = $pdo->prepare("SELECT COUNT(*) AS total, SUM(STATUS IN ('confirmed','pending')) AS upcoming, SUM(STATUS='checked_in') AS checked_in, SUM(STATUS='completed') AS completed, SUM(STATUS='cancelled') AS cancelled FROM bookings WHERE BOOKING_DATE=?$whereO");
            $stmt->execute($p);
            $b = $stmt->fetch();

            $reply = "Today's appointments (" . date('d M') . "):\n"
                   . "• Total: " . (int)$b['total'] . "\n"
                   . "• Upcoming: " . (int)$b['upcoming'] . " · Checked In: " . (int)$b['checked_in'] . "\n"
                   . "• Completed: " . (int)$b['completed'] . " · Cancelled: " . (int)$b['cancelled'];
            $links = [
                ['label' => 'Open Bookings', 'url' => $base . 'admin/bookings.php'],
                ['label' => 'Online Booking Link', 'url' => $base . 'online_booking.php'],
            ];
        }
        // 4. Attendance / Staff / Face Enrollment
        elseif ($has(['attendance', 'present', 'late', 'absent', 'staff', 'employee', 'face', 'kiosk'])) {
            $today = date('Y-m-d');
            $whereO = $oid > 0 ? ' AND OUTLET_ID = ?' : '';
            $p = $oid > 0 ? [$today, $oid] : [$today];

            $aStmt = $pdo->prepare("SELECT SUM(STATUS='present') AS present, SUM(STATUS='late') AS late, SUM(LAST_ACTION='out') AS checked_out FROM attendance WHERE ATTEND_DATE=?$whereO");
            $aStmt->execute($p);
            $a = $aStmt->fetch();

            $fRow = $pdo->query("SELECT COUNT(*) AS total, SUM(CASE WHEN FACE_DESCRIPTOR IS NOT NULL AND FACE_DESCRIPTOR <> '' THEN 1 ELSE 0 END) AS enrolled FROM employees WHERE IS_ACTIVE=1")->fetch();

            $reply = "Staff & attendance today:\n"
                   . "• Present: " . (int)$a['present'] . " · Late: " . (int)$a['late'] . " · Checked Out: " . (int)$a['checked_out'] . "\n"
                   . "• Active Staff: " . (int)$fRow['total'] . " (" . (int)$fRow['enrolled'] . " face-enrolled for camera check-in)";
            $links = [
                ['label' => 'HR Attendance', 'url' => $base . 'admin/attendance.php'],
                ['label' => 'Enroll Staff Faces', 'url' => $base . 'admin/employees.php'],
                ['label' => 'Mobile Face Scanner', 'url' => $base . 'face_attendance.php'],
            ];
        }
        // 5. Low Stock / Inventory
        elseif ($has(['stock', 'inventory', 'low', 'product', 'reorder', 'supply'])) {
            $whereO = $oid > 0 ? ' AND OUTLET_ID = ?' : '';
            $p = $oid > 0 ? [$oid] : [];
            $stmt = $pdo->prepare("SELECT ITEM_NAME, QUANTITY, MIN_STOCK_LEVEL FROM inventory_items WHERE IS_ACTIVE=1 AND QUANTITY <= MIN_STOCK_LEVEL$whereO ORDER BY QUANTITY ASC LIMIT 6");
            $stmt->execute($p);
            $items = $stmt->fetchAll();

            if (!$items) {
                $reply = "All active inventory items are currently above minimum stock levels.";
            } else {
                $lines = array_map(fn($it) => "• {$it['ITEM_NAME']}: {$it['QUANTITY']} left (min {$it['MIN_STOCK_LEVEL']})", $items);
                $reply = "Low stock alerts (" . count($items) . "):\n" . implode("\n", $lines);
            }
            $links = [
                ['label' => 'Manage Stock', 'url' => $base . 'admin/stock.php'],
                ['label' => 'Purchase Orders', 'url' => $base . 'admin/purchases.php'],
            ];
        }
        // 6. Support Tickets
        elseif ($has(['ticket', 'support', 'issue', 'complaint', 'helpdesk'])) {
            $whereO = $oid > 0 ? ' AND OUTLET_ID = ?' : '';
            $p = $oid > 0 ? [$oid] : [];
            $stmt = $pdo->prepare("SELECT SUM(STATUS='open') AS open_cnt, SUM(STATUS='in_progress') AS prog_cnt, SUM(STATUS='resolved') AS res_cnt FROM tickets WHERE 1=1$whereO");
            $stmt->execute($p);
            $t = $stmt->fetch();
            $reply = "Support tickets overview:\n"
                   . "• Open: " . (int)$t['open_cnt'] . "\n"
                   . "• In Progress: " . (int)$t['prog_cnt'] . "\n"
                   . "• Resolved: " . (int)$t['res_cnt'];
            $links = [
                ['label' => 'Open Tickets', 'url' => $base . 'admin/tickets.php'],
            ];
        }
        // 7. Feedback / Ratings
        elseif ($has(['feedback', 'rating', 'review', 'star', 'happy'])) {
            $whereO = $oid > 0 ? ' AND OUTLET_ID = ?' : '';
            $p = $oid > 0 ? [$oid] : [];
            $stmt = $pdo->prepare("SELECT COUNT(*) AS cnt, COALESCE(ROUND(AVG(RATING),2),0) AS avg_r, SUM(RATING <= 2) AS low_cnt FROM feedback WHERE SUBMITTED_AT IS NOT NULL$whereO");
            $stmt->execute($p);
            $f = $stmt->fetch();
            $reply = "Customer feedback summary:\n"
                   . "• Average Rating: " . ($f['cnt'] ? "{$f['avg_r']} / 5" : "No reviews yet") . "\n"
                   . "• Total Reviews: " . (int)$f['cnt'] . " · Low (≤2★): " . (int)$f['low_cnt'];
            $links = [
                ['label' => 'Feedback Dashboard', 'url' => $base . 'admin/feedback_reports.php'],
                ['label' => 'Public Feedback Form', 'url' => $base . 'feedback.php'],
            ];
        }
        // 8. Marketing / Customers / Retention
        elseif ($has(['customer', 'client', 'vip', 'birthday', 'anniversary', 'marketing', 'winback', 'campaign'])) {
            $todayMd = date('m-d');
            $cTot = (int)$pdo->query("SELECT COUNT(*) FROM customers WHERE IS_ACTIVE=1")->fetchColumn();
            $bStmt = $pdo->prepare("SELECT COUNT(*) FROM customers WHERE IS_ACTIVE=1 AND DATE_FORMAT(DATE_OF_BIRTH,'%m-%d')=?");
            $bStmt->execute([$todayMd]);
            $bday = (int)$bStmt->fetchColumn();
            $aStmt = $pdo->prepare("SELECT COUNT(*) FROM customers WHERE IS_ACTIVE=1 AND DATE_FORMAT(ANNIVERSARY,'%m-%d')=?");
            $aStmt->execute([$todayMd]);
            $anniv = (int)$aStmt->fetchColumn();

            $reply = "Customers & retention:\n"
                   . "• Active Customers: $cTot\n"
                   . "• Birthdays Today: $bday · Anniversaries Today: $anniv\n"
                   . "Use Marketing & Retention to send birthday wishes, win-back offers, or VIP perks.";
            $links = [
                ['label' => 'Marketing Dashboard', 'url' => $base . 'admin/marketing_dashboard.php'],
                ['label' => 'Customer List', 'url' => $base . 'admin/customers.php'],
            ];
        }
        // 9. Top Services / Pricing
        elseif ($has(['service', 'menu', 'price', 'popular', 'top', 'package', 'wallet'])) {
            $top = $pdo->query("SELECT SERVICE_NAME, PRICE, DURATION_MINS FROM services WHERE IS_ACTIVE=1 ORDER BY PRICE DESC LIMIT 5")->fetchAll();
            $lines = array_map(fn($s) => "• {$s['SERVICE_NAME']} — {$currency}" . number_format((float)$s['PRICE'], 0) . " ({$s['DURATION_MINS']}m)", $top);
            $reply = "Highlighted active services:\n" . ($lines ? implode("\n", $lines) : "• No active services found.");
            $links = [
                ['label' => 'Services Menu', 'url' => $base . 'admin/services.php'],
                ['label' => 'Packages & Wallets', 'url' => $base . 'admin/packages.php'],
            ];
        }
        // 10. Help / Navigation / Settings / Pin
        elseif ($has(['help', 'pin', 'setting', 'module', 'outlet', 'website', 'how'])) {
            $reply = "Quick admin shortcuts:\n"
                   . "• Use F2 (search), F4 (customer), F9 (Save & Print) inside POS & Billing.\n"
                   . "• Manage Owner Security PIN inside Company Settings.\n"
                   . "• Enroll staff faces inside Employees → Camera icon.\n"
                   . "• Open Website in a new tab from the top bar.";
            $links = [
                ['label' => 'Company Settings', 'url' => $base . 'admin/company_settings.php'],
                ['label' => 'Open Website', 'url' => $base . 'website.php'],
            ];
        }
        // Fallback
        else {
            $reply = "I can pull live ERP insights for you right now! Try asking:\n"
                   . "• \"Today's revenue\"\n"
                   . "• \"Today's bookings\"\n"
                   . "• \"Staff attendance\"\n"
                   . "• \"Low stock alerts\"\n"
                   . "• \"Pending tickets\" or \"Feedback rating\"";
            $links = [
                ['label' => 'Dashboard', 'url' => $base . 'admin/index.php'],
                ['label' => 'POS & Billing', 'url' => $base . 'admin/billing.php'],
            ];
        }
    } catch (Throwable $e) {
        $reply = "Sorry, I hit a snag reading live ERP data. Please try again in a moment.";
    }

    jsonOut(['success' => true, 'mode' => 'admin', 'reply' => $reply, 'links' => $links, 'suggestions' => $suggestions]);
}

// ════════════════════════════════════════════════════════════════════
//  PUBLIC WEBSITE MODE — Safe Read-Only Guest Data Only (Zero PII)
// ════════════════════════════════════════════════════════════════════
$reply = '';
$links = [];
$suggestions = ['Our services', 'Book appointment', 'Branches & hours', 'Packages', 'Track ticket', 'Give feedback'];

try {
    $bizType = (string)($pdo->query("SELECT SETTING_VALUE FROM system_settings WHERE SETTING_KEY='business_type'")->fetchColumn() ?: 'both');

    // 1. Greeting
    if ($has(['hi', 'hello', 'hey', 'namaste', 'good morning', 'good evening']) && mb_strlen($q) <= 22) {
        $reply = "Welcome to {$companyName}! I'm KUKU AI. I can help you explore services & prices, packages, branch hours, online bookings, support tickets, or feedback.";
        $links = [
            ['label' => 'Book Appointment', 'url' => $base . 'online_booking.php'],
            ['label' => 'Our Services', 'url' => '#services'],
        ];
    }
    // 2. Booking / Appointment
    elseif ($has(['book', 'appointment', 'slot', 'reserve', 'schedule'])) {
        $reply = "You can book your appointment online 24/7 in under a minute — choose your branch, services, preferred stylist, and time slot. Already booked? Use \"Check My Appointment\" on the booking page!";
        $links = [
            ['label' => 'Book Online Now', 'url' => $base . 'online_booking.php'],
        ];
    }
    // 3. Branches / Hours / Location / Contact
    elseif ($has(['branch', 'outlet', 'location', 'address', 'hour', 'time', 'open', 'close', 'contact', 'phone', 'whatsapp', 'where'])) {
        $outlets = $pdo->query("SELECT OUTLET_NAME, CITY, ADDRESS, CONTACT_PHONE, OPENING_TIME, CLOSING_TIME FROM outlets WHERE IS_ACTIVE=1 ORDER BY OUTLET_ID")->fetchAll();
        if (!$outlets) {
            $reply = "Visit {$companyName} during regular studio hours or book online anytime.";
        } else {
            $lines = array_map(function ($o) {
                $hrs = substr((string)($o['OPENING_TIME'] ?? '09:00'), 0, 5) . '–' . substr((string)($o['CLOSING_TIME'] ?? '21:00'), 0, 5);
                $loc = trim(($o['ADDRESS'] ?? '') . ' ' . ($o['CITY'] ?? ''));
                $ph  = !empty($o['CONTACT_PHONE']) ? " · {$o['CONTACT_PHONE']}" : '';
                return "• {$o['OUTLET_NAME']} ($hrs)$ph" . ($loc ? "\n  $loc" : '');
            }, $outlets);
            $reply = "Our studio branches & hours:\n" . implode("\n", $lines);
        }
        $links = [
            ['label' => 'Book at a Branch', 'url' => $base . 'online_booking.php'],
        ];
    }
    // 4. Packages / Wallets / Offers
    elseif ($has(['package', 'wallet', 'offer', 'discount', 'membership', 'combo'])) {
        $pkgs = $pdo->query("SELECT name, price, wallet_value, discount_percent, validity_days FROM packages WHERE is_active=1 ORDER BY price ASC LIMIT 5")->fetchAll();
        if (!$pkgs) {
            $reply = "Ask at reception for our latest seasonal combo offers and membership deals!";
        } else {
            $lines = array_map(function ($p) use ($currency) {
                $benefit = (float)$p['wallet_value'] > 0
                    ? "Value {$currency}" . number_format((float)$p['wallet_value'], 0)
                    : ((float)$p['discount_percent'] > 0 ? "{$p['discount_percent']}% off" : 'Bundle deal');
                return "• {$p['name']} — {$currency}" . number_format((float)$p['price'], 0) . " ($benefit)";
            }, $pkgs);
            $reply = "Active packages & wallets:\n" . implode("\n", $lines);
        }
        $links = [
            ['label' => 'View Packages', 'url' => '#packages'],
            ['label' => 'Book Visit', 'url' => $base . 'online_booking.php'],
        ];
    }
    // 5. Support Ticket
    elseif ($has(['ticket', 'support', 'track', 'help', 'issue', 'complaint'])) {
        $reply = "Need help with a booking or invoice? Submit a support ticket anytime, or track an existing ticket using your tracking link.";
        $links = [
            ['label' => 'Raise Support Ticket', 'url' => $base . 'support/ticket.php'],
            ['label' => 'Track Ticket', 'url' => $base . 'support/ticket_view.php'],
        ];
    }
    // 6. Feedback / Review
    elseif ($has(['feedback', 'review', 'rate', 'rating', 'star'])) {
        $reply = "We'd love to hear how your visit went! Share general feedback directly or enter your Mobile / Invoice # to rate each service and stylist.";
        $links = [
            ['label' => 'Give Feedback', 'url' => $base . 'feedback.php'],
        ];
    }
    // 7. Login / Staff / Kiosk
    elseif ($has(['login', 'admin', 'staff', 'attendance', 'kiosk', 'face'])) {
        $reply = "Team & management portals:\n• Owner / Admin / Branch Manager: ERP Login\n• Staff Portal: Employee ID or Mobile\n• Attendance Kiosk & Face Scanner: Mobile-friendly clock-in pages.";
        $links = [
            ['label' => 'ERP Login', 'url' => $base . 'login.php'],
            ['label' => 'Staff Portal', 'url' => $base . 'staff/login.php'],
            ['label' => 'Face Attendance', 'url' => $base . 'face_attendance.php'],
        ];
    }
    // 8. Service search & price lookup (default smart DB search)
    else {
        $typeCond = ($bizType === 'salon' || $bizType === 'spa') ? " AND c.CAT_TYPE = ?" : '';
        $isBroadList = $has(['service', 'menu', 'price', 'list', 'treatment', 'rate', 'cost']);

        $matched = [];
        if (!$isBroadList) {
            $keywords = array_filter(preg_split('/\s+/', preg_replace('/[^a-z0-9\s]/', ' ', $q)), fn($w) => strlen($w) >= 3);
            if ($keywords) {
                $kwClauses = [];
                $kwParams = [];
                foreach (array_slice($keywords, 0, 3) as $kw) {
                    $kwClauses[] = '(s.SERVICE_NAME LIKE ? OR c.CAT_NAME LIKE ?)';
                    $kwParams[] = "%$kw%";
                    $kwParams[] = "%$kw%";
                }
                $sql = "SELECT s.SERVICE_NAME, s.PRICE, s.DURATION_MINS, c.CAT_NAME
                        FROM services s JOIN service_categories c ON c.CAT_ID = s.CAT_ID
                        WHERE s.IS_ACTIVE=1 AND c.IS_ACTIVE=1$typeCond AND (" . implode(' OR ', $kwClauses) . ")
                        ORDER BY s.PRICE ASC LIMIT 6";
                $params = $typeCond ? array_merge([$bizType], $kwParams) : $kwParams;
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $matched = $stmt->fetchAll();
            }
        }

        if (!$matched) {
            $sql = "SELECT s.SERVICE_NAME, s.PRICE, s.DURATION_MINS, c.CAT_NAME
                    FROM services s JOIN service_categories c ON c.CAT_ID = s.CAT_ID
                    WHERE s.IS_ACTIVE=1 AND c.IS_ACTIVE=1$typeCond
                    ORDER BY c.CAT_NAME, s.PRICE ASC LIMIT 6";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($typeCond ? [$bizType] : []);
            $matched = $stmt->fetchAll();
            $header = "Popular services at {$companyName}:";
        } else {
            $header = "Here are matching services I found:";
        }

        $lines = array_map(fn($s) => "• {$s['SERVICE_NAME']} ({$s['CAT_NAME']}) — {$currency}" . number_format((float)$s['PRICE'], 0) . " · {$s['DURATION_MINS']}m", $matched);
        $reply = $header . "\n" . ($lines ? implode("\n", $lines) : "• Visit our Services section to explore all treatments.");
        $links = [
            ['label' => 'Book Online', 'url' => $base . 'online_booking.php'],
            ['label' => 'See Full Menu', 'url' => '#services'],
        ];
    }
} catch (Throwable $e) {
    $reply = "I'm having trouble loading live details right now. You can browse services or book directly below.";
    $links = [['label' => 'Book Online', 'url' => $base . 'online_booking.php']];
}

jsonOut(['success' => true, 'mode' => 'public', 'reply' => $reply, 'links' => $links, 'suggestions' => $suggestions]);
