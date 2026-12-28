<?php
// POST /api/tickets/create.php
// Public, unauthenticated — the customer-facing ticket submission form.
// Body: { mobile, full_name?, subject, description, priority, invoice_id?, booking_id? }
header('Content-Type: application/json');
require_once '../../config/database.php';
require_once '../../includes/notifications.php';
$pdo = getDB();

$in = json_decode(file_get_contents('php://input'), true) ?? [];

$mobile      = preg_replace('/[^0-9]/', '', $in['mobile'] ?? '');
$fullName    = trim($in['full_name'] ?? '');
$subject     = trim($in['subject'] ?? '');
$description = trim($in['description'] ?? '');
$priority    = in_array($in['priority'] ?? '', ['low', 'medium', 'high', 'urgent']) ? $in['priority'] : 'medium';
$invoiceId   = (int)($in['invoice_id'] ?? 0) ?: null;
$bookingId   = (int)($in['booking_id'] ?? 0) ?: null;

if (strlen($mobile) < 10 || !$subject || !$description) {
    jsonOut(['success' => false, 'error' => 'Mobile, subject and description are required'], 400);
}
$mobile = substr($mobile, -10);

try {
    $pdo->beginTransaction();

    // Find or create the customer
    $custStmt = $pdo->prepare("SELECT CUSTOMER_ID, FULL_NAME, OUTLET_ID FROM customers WHERE MOBILE LIKE ? LIMIT 1");
    $custStmt->execute(['%' . $mobile]);
    $customer = $custStmt->fetch();

    $outletId = null;

    if ($customer) {
        $customerId = $customer['CUSTOMER_ID'];
        $outletId   = $customer['OUTLET_ID'];
    } else {
        if (!$fullName) {
            $pdo->rollBack();
            jsonOut(['success' => false, 'error' => 'Name is required for a new customer'], 400);
        }
        $last = (int)$pdo->query("SELECT MAX(CAST(SUBSTRING(CUST_CODE,2) AS UNSIGNED)) FROM customers WHERE CUST_CODE LIKE 'C%'")->fetchColumn();
        $code = 'C' . str_pad($last + 1, 4, '0', STR_PAD_LEFT);
        $pdo->prepare("INSERT INTO customers (CUST_CODE, FULL_NAME, MOBILE) VALUES (?, ?, ?)")
            ->execute([$code, $fullName, $mobile]);
        $customerId = $pdo->lastInsertId();
    }

    // Prefer the linked invoice/booking's outlet when given (more specific
    // than the customer's home outlet, and covers customers with no outlet set).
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

    $pdo->prepare("INSERT INTO tickets (TICKET_NUMBER, TOKEN, CUSTOMER_ID, OUTLET_ID, INVOICE_ID, BOOKING_ID, SUBJECT, DESCRIPTION, PRIORITY)
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)")
        ->execute([$ticketNumber, $token, $customerId, $outletId, $invoiceId, $bookingId, $subject, $description, $priority]);
    $ticketId = $pdo->lastInsertId();

    $pdo->commit();

    // Notify staff — the outlet's admins (if the ticket is tied to an outlet)
    // plus every owner, since owners see all branches.
    try {
        $notifier = new Notifier($pdo);
        $recipients = $pdo->prepare("
            SELECT MOBILE, EMAIL, FULL_NAME FROM users
            WHERE IS_ACTIVE=1 AND (ROLE='owner' OR (ROLE='outlet_admin' AND OUTLET_ID = ?))
        ");
        $recipients->execute([$outletId]);
        $custName = $customer['FULL_NAME'] ?? $fullName;
        $priorityLabel = strtoupper($priority);
        $msg = "🎫 *New Support Ticket*\n\n"
            . "Ticket: {$ticketNumber}\n"
            . "Priority: {$priorityLabel}\n"
            . "From: {$custName}\n"
            . "Subject: {$subject}\n\n"
            . mb_substr($description, 0, 200);
        foreach ($recipients->fetchAll() as $r) {
            if (!empty($r['MOBILE'])) $notifier->whatsapp($r['MOBILE'], $msg, $ticketId, 'ticket_new');
            if (!empty($r['EMAIL'])) {
                $html = "<p>New support ticket <strong>{$ticketNumber}</strong> ({$priorityLabel} priority) from <strong>" . htmlspecialchars($custName) . "</strong>.</p>"
                      . "<p><strong>Subject:</strong> " . htmlspecialchars($subject) . "</p>"
                      . "<p>" . nl2br(htmlspecialchars($description)) . "</p>";
                $notifier->email($r['EMAIL'], "New Ticket {$ticketNumber}: {$subject}", $html, $ticketId, 'ticket_new');
            }
        }
    } catch (Throwable $e) {
        // Notification failure must never block ticket creation.
    }

    jsonOut(['success' => true, 'ticket_number' => $ticketNumber, 'token' => $token]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    jsonOut(['success' => false, 'error' => $e->getMessage()], 500);
}
