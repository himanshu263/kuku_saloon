<?php
// /api/notifications/whatsapp.php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';
$session = requireLogin();
$pdo = getDB();

$in = json_decode(file_get_contents('php://input'), true) ?? [];
$invoiceId = (int)($in['invoice_id'] ?? 0);

if (!$invoiceId) jsonOut(['success' => false, 'error' => 'invoice_id required'], 400);

try {
    // Fetch Invoice & Customer Details
    $stmt = $pdo->prepare("SELECT i.*, c.FULL_NAME, c.MOBILE, o.OUTLET_NAME 
                           FROM invoices i 
                           JOIN customers c ON i.CUSTOMER_ID = c.CUSTOMER_ID 
                           JOIN outlets o ON i.OUTLET_ID = o.OUTLET_ID 
                           WHERE i.INVOICE_ID = ?");
    $stmt->execute([$invoiceId]);
    $inv = $stmt->fetch();

    if (!$inv) throw new Exception("Invoice not found");

    $mobile = preg_replace('/[^0-9]/', '', $inv['MOBILE']);
    if (strlen($mobile) == 10) $mobile = '91' . $mobile; // Default to India prefix

    // Build links against whichever domain this request actually came in on —
    // never hardcode a domain here, since the same codebase serves multiple
    // branded sites (mdm, mdmgzb, zerohour, ...) on different hosts.
    $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host  = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $base  = $proto . '://' . $host . APP_BASE;
    $companyName = appName($pdo);

    $message = "Hello {$inv['FULL_NAME']},\n\nYour bill from *{$inv['OUTLET_NAME']}* for ₹{$inv['GRAND_TOTAL']} (Inv: {$inv['INVOICE_NUMBER']}) is ready.\n\nView Bill: {$base}invoice.php?id={$invoiceId}\n\n_No Returns / Exchange • No Cash Refund_\n\nThank you for choosing {$companyName}!";

    // Append feedback link if this invoice has service feedback rows pending
    $fbToken = $pdo->prepare("SELECT TOKEN FROM feedback WHERE INVOICE_ID = ? LIMIT 1");
    $fbToken->execute([$invoiceId]);
    $token = $fbToken->fetchColumn();
    if ($token) {
        $message .= "\n\nHow was your visit? Rate your services: {$base}feedback.php?t={$token}";
    }

    // MOCK API CALL - This is where you'd integrate your WhatsApp Gateway
    // Example: curl_post('https://api.whatsapp.com/send', ['phone' => $mobile, 'text' => $message]);
    
    // Log the notification
    $pdo->prepare("INSERT INTO notification_log (CHANNEL, RECIPIENT, MESSAGE_TYPE, REFERENCE_ID, STATUS, RESPONSE, SENT_AT) VALUES (?,?,?,?,?,?,NOW())")
        ->execute(['whatsapp', $mobile, 'invoice', $invoiceId, 'sent', $message]);

    jsonOut([
        'success' => true, 
        'message' => 'WhatsApp queued', 
        'preview' => $message,
        'target' => $mobile
    ]);

} catch (Throwable $e) {
    jsonOut(['success' => false, 'error' => $e->getMessage()], 500);
}
