<?php
// POST /api/tickets/create_staff.php
// Admin/staff — logs a ticket on a customer's behalf (phone call, walk-in
// complaint, etc). Unlike the public create.php, the customer must already
// be picked via the admin customer search (customer_id), not looked up by
// mobile number here.
// Body: { customer_id, subject, description, priority, invoice_id?, booking_id?, outlet_id? }
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';
require_once '../../includes/notifications.php';
$session = requireLogin();
$pdo     = getDB();

$in          = json_decode(file_get_contents('php://input'), true) ?? [];
$customerId  = (int)($in['customer_id'] ?? 0);
$subject     = trim($in['subject'] ?? '');
$description = trim($in['description'] ?? '');
$priority    = in_array($in['priority'] ?? '', ['low', 'medium', 'high', 'urgent']) ? $in['priority'] : 'medium';
$invoiceId   = (int)($in['invoice_id'] ?? 0) ?: null;
$bookingId   = (int)($in['booking_id'] ?? 0) ?: null;

if (!$customerId || !$subject || !$description) {
    jsonOut(['success' => false, 'error' => 'Customer, subject and description are required'], 400);
}

try {
    $cust = $pdo->prepare("SELECT CUSTOMER_ID, FULL_NAME, OUTLET_ID FROM customers WHERE CUSTOMER_ID = ?");
    $cust->execute([$customerId]);
    $customer = $cust->fetch();
    if (!$customer) jsonOut(['success' => false, 'error' => 'Customer not found'], 404);

    // Outlet-scoped staff can only log tickets for their own branch.
    if (!isAdminOrAbove($session) && $session['outlet_id']) {
        $outletId = (int)$session['outlet_id'];
    } else {
        $outletId = (int)($in['outlet_id'] ?? 0) ?: $customer['OUTLET_ID'];
    }

    if ($invoiceId) {
        $ck = $pdo->prepare("SELECT OUTLET_ID FROM invoices WHERE INVOICE_ID=?");
        $ck->execute([$invoiceId]);
        $row = $ck->fetch();
        if (!$row) { $invoiceId = null; } else { $outletId = $row['OUTLET_ID']; }
    }
    if ($bookingId) {
        $ck = $pdo->prepare("SELECT OUTLET_ID FROM bookings WHERE BOOKING_ID=?");
        $ck->execute([$bookingId]);
        $row = $ck->fetch();
        if (!$row) { $bookingId = null; } elseif (!$outletId) { $outletId = $row['OUTLET_ID']; }
    }

    $ticketNumber = nextTicketNumber($pdo);
    $token = bin2hex(random_bytes(16));

    $pdo->prepare("INSERT INTO tickets (TICKET_NUMBER, TOKEN, CUSTOMER_ID, OUTLET_ID, INVOICE_ID, BOOKING_ID, SUBJECT, DESCRIPTION, PRIORITY, ASSIGNED_TO)
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
        ->execute([$ticketNumber, $token, $customerId, $outletId, $invoiceId, $bookingId, $subject, $description, $priority, $session['user_id']]);
    $ticketId = $pdo->lastInsertId();

    auditLog($pdo, $session, 'ticket_create_staff', 'tickets', $ticketId, [], ['customer_id' => $customerId, 'subject' => $subject]);

    // Same staff-alert pattern as the public form — lets the owner know even
    // when it's a colleague who logged the ticket, not the customer directly.
    try {
        $notifier = new Notifier($pdo);
        $recipients = $pdo->prepare("
            SELECT MOBILE, EMAIL FROM users
            WHERE IS_ACTIVE=1 AND (ROLE='owner' OR (ROLE='outlet_admin' AND OUTLET_ID = ?)) AND USER_ID != ?
        ");
        $recipients->execute([$outletId, $session['user_id']]);
        $priorityLabel = strtoupper($priority);
        $msg = "🎫 *New Support Ticket* (logged by staff)\n\n"
            . "Ticket: {$ticketNumber}\n"
            . "Priority: {$priorityLabel}\n"
            . "Customer: {$customer['FULL_NAME']}\n"
            . "Subject: {$subject}";
        foreach ($recipients->fetchAll() as $r) {
            if (!empty($r['MOBILE'])) $notifier->whatsapp($r['MOBILE'], $msg, $ticketId, 'ticket_new');
        }
    } catch (Throwable $e) {
    }

    jsonOut(['success' => true, 'ticket_id' => $ticketId, 'ticket_number' => $ticketNumber, 'token' => $token]);
} catch (Exception $e) {
    jsonOut(['success' => false, 'error' => $e->getMessage()], 500);
}
