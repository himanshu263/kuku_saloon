<?php
// includes/notifications.php — WhatsApp, Telegram, Email sender

require_once __DIR__ . '/../config/database.php';

class Notifier
{
    private PDO $pdo;
    private array $settings = [];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $rows = $pdo->query("SELECT SETTING_KEY, SETTING_VALUE FROM system_settings")->fetchAll();
        foreach ($rows as $r) {
            $this->settings[$r['SETTING_KEY']] = $r['SETTING_VALUE'];
        }
    }

    private function brandName(): string
    {
        return $this->settings['company_name'] ?: APP_NAME;
    }

    // ─── WhatsApp (Meta Business API) ────────────────────────────
    public function whatsapp(string $phone, string $message, int $refId = 0, string $type = 'general'): bool
    {
        $apiKey  = $this->settings['whatsapp_api_key']  ?? '';
        $phoneId = $this->settings['whatsapp_phone_id'] ?? '';

        if (!$apiKey || !$phoneId) {
            error_log("WhatsApp not configured");
            return false;
        }

        $phone = preg_replace('/[^0-9]/', '', $phone);
        if (strlen($phone) === 10) $phone = '91' . $phone;

        $payload = [
            'messaging_product' => 'whatsapp',
            'to'                => $phone,
            'type'              => 'text',
            'text'              => ['body' => $message]
        ];

        $ch = curl_init("https://graph.facebook.com/v19.0/{$phoneId}/messages");
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => [
                "Authorization: Bearer $apiKey",
                "Content-Type: application/json"
            ]
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $status = ($httpCode === 200) ? 'sent' : 'failed';
        $this->log('whatsapp', $phone, $type, $refId, $status, $response);
        return $status === 'sent';
    }

    // ─── Telegram ─────────────────────────────────────────────────
    public function telegram(string $message, int $refId = 0, string $type = 'alert'): bool
    {
        $token  = $this->settings['telegram_bot_token'] ?? '';
        $chatId = $this->settings['telegram_chat_id']   ?? '';

        if (!$token || !$chatId) {
            error_log("Telegram not configured");
            return false;
        }

        $url  = "https://api.telegram.org/bot{$token}/sendMessage";
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode(['chat_id' => $chatId, 'text' => $message, 'parse_mode' => 'HTML']),
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json']
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $status = $httpCode === 200 ? 'sent' : 'failed';
        $this->log('telegram', $chatId, $type, $refId, $status, $response);
        return $status === 'sent';
    }

    // ─── Email (SMTP via PHPMailer or mail()) ─────────────────────
    public function email(string $to, string $subject, string $htmlBody, int $refId = 0, string $type = 'invoice'): bool
    {
        $host     = $this->settings['smtp_host']      ?? 'smtp.gmail.com';
        $port     = (int)($this->settings['smtp_port'] ?? 587);
        $user     = $this->settings['smtp_user']      ?? '';
        $pass     = $this->settings['smtp_pass']      ?? '';
        $fromName = $this->settings['smtp_from_name'] ?? $this->brandName();

        if (!$user || !$pass) {
            // Fallback to PHP mail()
            $headers  = "MIME-Version: 1.0\r\n";
            $headers .= "Content-type: text/html; charset=UTF-8\r\n";
            $headers .= "From: $fromName <noreply@lotusspa.in>\r\n";
            $ok = mail($to, $subject, $htmlBody, $headers);
            $this->log('email', $to, $type, $refId, $ok ? 'sent' : 'failed', null);
            return $ok;
        }

        // Use SMTP via socket (minimal, no PHPMailer dependency)
        try {
            $socket = fsockopen('ssl://' . $host, $port === 465 ? 465 : 587, $errno, $errstr, 10);
            if (!$socket) throw new \RuntimeException("Cannot connect: $errstr");
            $this->smtpRead($socket);
            $this->smtpSend($socket, "EHLO localhost");
            if ($port !== 465) {
                $this->smtpSend($socket, "STARTTLS");
                stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
                $this->smtpSend($socket, "EHLO localhost");
            }
            $this->smtpSend($socket, "AUTH LOGIN");
            $this->smtpSend($socket, base64_encode($user));
            $this->smtpSend($socket, base64_encode($pass));
            $this->smtpSend($socket, "MAIL FROM:<$user>");
            $this->smtpSend($socket, "RCPT TO:<$to>");
            $this->smtpSend($socket, "DATA");
            $msg  = "From: $fromName <$user>\r\n";
            $msg .= "To: $to\r\n";
            $msg .= "Subject: $subject\r\n";
            $msg .= "MIME-Version: 1.0\r\n";
            $msg .= "Content-type: text/html; charset=UTF-8\r\n\r\n";
            $msg .= $htmlBody . "\r\n.";
            $this->smtpSend($socket, $msg);
            $this->smtpSend($socket, "QUIT");
            fclose($socket);
            $this->log('email', $to, $type, $refId, 'sent', null);
            return true;
        } catch (\Throwable $e) {
            error_log("Email error: " . $e->getMessage());
            $this->log('email', $to, $type, $refId, 'failed', $e->getMessage());
            return false;
        }
    }

    // ─── Booking confirmation message ─────────────────────────────
    public function sendBookingConfirmation(array $booking): void
    {
        $msg = "✅ *Booking Confirmed!*\n\n"
            . "📋 Ref: {$booking['BOOKING_REF']}\n"
            . "📅 Date: " . date('d M Y', strtotime($booking['BOOKING_DATE'])) . "\n"
            . "⏰ Time: " . date('h:i A', strtotime($booking['START_TIME'])) . "\n"
            . "💆 Service: {$booking['SERVICE_NAME']}\n"
            . "💰 Amount: ₹{$booking['AMOUNT']}\n\n"
            . "Thank you for choosing " . $this->brandName() . "! 🌿";

        if (!empty($booking['MOBILE'])) {
            $this->whatsapp($booking['MOBILE'], $msg, $booking['BOOKING_ID'] ?? 0, 'booking_confirm');
        }
    }

    // ─── Invoice email HTML ───────────────────────────────────────
    public function sendInvoiceEmail(array $invoice, array $items, string $email): void
    {
        $itemRows = '';
        foreach ($items as $it) {
            $itemRows .= "<tr><td style='padding:12px;border-bottom:1px solid #eee'>{$it['SERVICE_NAME']}</td><td style='text-align:center;padding:12px;border-bottom:1px solid #eee'>{$it['QTY']}</td><td style='text-align:right;padding:12px;border-bottom:1px solid #eee'>₹{$it['UNIT_PRICE']}</td><td style='text-align:right;padding:12px;border-bottom:1px solid #eee;font-weight:600'>₹{$it['TOTAL_AMT']}</td></tr>";
        }

        $logoHtml = '';
        if (!empty($invoice['LOGO_PATH'])) {
            // Ensure absolute URL for email images — built from whichever
            // domain this request came in on, never hardcoded, since the
            // same codebase serves multiple branded sites on different hosts.
            $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host  = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $logoUrl = $proto . '://' . $host . rtrim(APP_BASE, '/') . '/' . ltrim($invoice['LOGO_PATH'], '/');
            $logoHtml = "<img src='{$logoUrl}' alt='Logo' style='max-height:60px;margin-bottom:15px;background:#fff;padding:8px;border-radius:6px;object-fit:contain;'>";
        }

        $discountHtml = ($invoice['DISCOUNT_AMT'] > 0) ? "<tr><td style='padding:6px 0;color:#ef4444'>Discount</td><td align='right' style='color:#ef4444'>-₹{$invoice['DISCOUNT_AMT']}</td></tr>" : "";
        $taxHtml = ($invoice['CGST_AMT'] > 0) ? "<tr><td style='padding:6px 0;color:#6b7280'>CGST</td><td align='right' style='color:#6b7280'>₹{$invoice['CGST_AMT']}</td></tr><tr><td style='padding:6px 0;color:#6b7280'>SGST</td><td align='right' style='color:#6b7280'>₹{$invoice['SGST_AMT']}</td></tr>" : "";

        $html = "<!DOCTYPE html><html><body style='font-family:-apple-system,BlinkMacSystemFont,\"Segoe UI\",Roboto,sans-serif;color:#1f2937;background:#f3f4f6;padding:20px;margin:0'>
            <div style='max-width:600px;margin:0 auto;background:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 4px 6px rgba(0,0,0,0.05)'>
                <div style='background:linear-gradient(135deg, #1e293b, #0f172a);padding:30px 20px;text-align:center;color:#fff'>
                    {$logoHtml}
                    <h2 style='margin:0;color:#f8fafc;font-size:24px'>{$invoice['OUTLET_NAME']}</h2>
                    <p style='color:#94a3b8;margin:5px 0 0'>Invoice #{$invoice['INVOICE_NUMBER']}</p>
                </div>
                <div style='padding:30px 20px'>
                    <p style='margin:0 0 15px'>Dear <strong>{$invoice['customer_name']}</strong>,</p>
                    <p style='margin:0 0 25px;color:#6b7280'>Thank you for visiting us. Here is your invoice details:</p>
                    
                    <table style='width:100%;border-collapse:collapse;margin-bottom:25px'>
                        <thead>
                            <tr style='background:#f9fafb'>
                                <th style='text-align:left;padding:12px;font-size:12px;color:#6b7280;text-transform:uppercase'>Service</th>
                                <th style='text-align:center;padding:12px;font-size:12px;color:#6b7280;text-transform:uppercase'>Qty</th>
                                <th style='text-align:right;padding:12px;font-size:12px;color:#6b7280;text-transform:uppercase'>Rate</th>
                                <th style='text-align:right;padding:12px;font-size:12px;color:#6b7280;text-transform:uppercase'>Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            $itemRows
                        </tbody>
                    </table>
                    
                    <table style='width:100%;max-width:250px;margin-left:auto'>
                        <tr><td style='padding:6px 0;color:#6b7280'>Subtotal</td><td align='right' style='color:#6b7280'>₹{$invoice['SUBTOTAL']}</td></tr>
                        $discountHtml
                        $taxHtml
                        <tr><td colspan='2' style='border-top:2px solid #e5e7eb;padding-top:12px;margin-top:6px'></td></tr>
                        <tr style='font-weight:bold;font-size:18px;color:#7c3aed'><td>Grand Total</td><td align='right'>₹{$invoice['GRAND_TOTAL']}</td></tr>
                    </table>
                </div>
                <div style='background:#f8fafc;padding:20px;text-align:center;border-top:1px solid #e5e7eb'>
                    <div style='font-weight:500;color:#1f2937;margin-bottom:4px'>Thank You! Visit Again.</div>
                    <div style='font-size:12px;color:#94a3b8'>This is a computer generated invoice from " . $this->brandName() . "</div>
                </div>
            </div>
        </body></html>";

        $this->email($email, "Invoice #{$invoice['INVOICE_NUMBER']} — " . $this->brandName(), $html, $invoice['INVOICE_ID'] ?? 0, 'invoice');
    }

    // ─── Package expiry alert ──────────────────────────────────────
    public function checkAndAlertExpiringPackages(int $daysAhead = 7): void
    {
        $stmt = $this->pdo->prepare("
            SELECT cp.*, c.FULL_NAME, c.MOBILE, c.EMAIL, pm.PKG_NAME
            FROM customer_packages cp
            JOIN customers c ON cp.CUSTOMER_ID=c.CUSTOMER_ID
            JOIN package_master pm ON cp.PKG_ID=pm.PKG_ID
            WHERE cp.STATUS='active'
              AND cp.EXPIRY_DATE BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)
        ");
        $stmt->execute([$daysAhead]);
        foreach ($stmt->fetchAll() as $row) {
            $msg = "⚠️ *Package Expiry Alert*\n\n"
                . "Hi {$row['FULL_NAME']},\n"
                . "Your *{$row['PKG_NAME']}* is expiring on " . date('d M Y', strtotime($row['EXPIRY_DATE'])) . ".\n"
                . "Remaining balance: ₹{$row['REMAINING_VALUE']}\n\n"
                . "Book your session today! 🌿";
            if ($row['MOBILE']) $this->whatsapp($row['MOBILE'], $msg, $row['WALLET_ID'], 'pkg_expiry');
        }
    }

    // ─── Private helpers ──────────────────────────────────────────
    private function log(string $channel, string $recipient, string $type, int $refId, string $status, ?string $response): void
    {
        try {
            $this->pdo->prepare("INSERT INTO notification_log (CHANNEL,RECIPIENT,MESSAGE_TYPE,REFERENCE_ID,STATUS,RESPONSE,SENT_AT)
                VALUES (?,?,?,?,?,?,NOW())")->execute([$channel, $recipient, $type, $refId ?: null, $status, $response]);
        } catch (\Throwable) {}
    }

    private function smtpRead($socket): string
    {
        $data = '';
        while ($line = fgets($socket, 512)) {
            $data .= $line;
            if (substr($line, 3, 1) === ' ') break;
        }
        return $data;
    }

    private function smtpSend($socket, string $cmd): string
    {
        fputs($socket, $cmd . "\r\n");
        return $this->smtpRead($socket);
    }
}
