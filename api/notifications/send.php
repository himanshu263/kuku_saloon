<?php
// /api/notifications/send.php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';
require_once '../../includes/notifications.php';

$session = requireLogin();
$pdo     = getDB();
$in      = json_decode(file_get_contents('php://input'), true) ?? [];

$channel    = $in['channel']    ?? '';
$invoiceId  = (int)($in['invoice_id']  ?? 0);
$bookingId  = (int)($in['booking_id']  ?? 0);
$customerId = (int)($in['customer_id'] ?? 0);
$message    = $in['message'] ?? '';

$notifier = new Notifier($pdo);

try {
    if ($channel === 'whatsapp' && $customerId && $message) {
        $c = $pdo->prepare("SELECT MOBILE FROM customers WHERE CUSTOMER_ID=?");
        $c->execute([$customerId]);
        $cust = $c->fetch();
        $ok = $notifier->whatsapp($cust['MOBILE'] ?? '', $message, $bookingId ?: $invoiceId, 'manual');
        jsonOut(['success' => $ok, 'channel' => 'whatsapp']);
    }

    elseif ($channel === 'telegram' && $message) {
        $ok = $notifier->telegram($message, $invoiceId, 'alert');
        jsonOut(['success' => $ok, 'channel' => 'telegram']);
    }

    elseif ($channel === 'email' && $invoiceId) {
        $inv = $pdo->prepare("SELECT i.*, c.FULL_NAME AS customer_name, c.EMAIL, o.OUTLET_NAME
            FROM invoices i JOIN customers c ON i.CUSTOMER_ID=c.CUSTOMER_ID
            JOIN outlets o ON i.OUTLET_ID=o.OUTLET_ID WHERE i.INVOICE_ID=?");
        $inv->execute([$invoiceId]);
        $invoice = $inv->fetch();

        $items = $pdo->prepare("SELECT * FROM invoice_items WHERE INVOICE_ID=?");
        $items->execute([$invoiceId]);

        if (!$invoice || !$invoice['EMAIL']) {
            jsonOut(['success' => false, 'error' => 'No email on record for this customer']);
        }
        $notifier->sendInvoiceEmail($invoice, $items->fetchAll(), $invoice['EMAIL']);
        jsonOut(['success' => true, 'channel' => 'email', 'sent_to' => $invoice['EMAIL']]);
    }

    elseif ($channel === 'booking_confirm' && $bookingId) {
        $bk = $pdo->prepare("SELECT b.*, s.SERVICE_NAME, c.MOBILE FROM bookings b
            JOIN services s ON b.SERVICE_ID=s.SERVICE_ID
            JOIN customers c ON b.CUSTOMER_ID=c.CUSTOMER_ID WHERE b.BOOKING_ID=?");
        $bk->execute([$bookingId]);
        $booking = $bk->fetch();
        if (!$booking) jsonOut(['success' => false, 'error' => 'Booking not found']);
        $notifier->sendBookingConfirmation($booking);
        jsonOut(['success' => true, 'message' => 'Booking confirmation sent']);
    }

    else {
        jsonOut(['success' => false, 'error' => 'Invalid channel or missing params'], 400);
    }
} catch (Throwable $e) {
    jsonOut(['success' => false, 'error' => $e->getMessage()], 500);
}
