<?php
// POST /api/feedback/submit.php  (public, no login)
// Mode A (bill link): { token, ratings: [{ feedback_id, rating, comments }] }
// Mode B (general):   { mode: 'general', outlet_id?, customer_name?, mobile?, service_name?, rating, comments? }
header('Content-Type: application/json');
require_once '../../config/database.php';
$pdo = getDB();

$in = json_decode(file_get_contents('php://input'), true) ?? [];

// Mode B: Direct general feedback without requiring an invoice token
if (($in['mode'] ?? '') === 'general') {
    $rating = (int)($in['rating'] ?? 0);
    if ($rating < 1 || $rating > 5) {
        jsonOut(['success' => false, 'error' => 'Please select a rating from 1 to 5 stars.'], 400);
    }
    $outletId = (int)($in['outlet_id'] ?? 0) ?: null;
    if ($outletId) {
        $chkO = $pdo->prepare("SELECT OUTLET_ID FROM outlets WHERE OUTLET_ID=? AND IS_ACTIVE=1");
        $chkO->execute([$outletId]);
        if (!$chkO->fetchColumn()) $outletId = null;
    }

    $custName = trim((string)($in['customer_name'] ?? ''));
    $mobile   = preg_replace('/[^0-9]/', '', (string)($in['mobile'] ?? ''));
    $service  = trim((string)($in['service_name'] ?? '')) ?: 'General Experience';
    $comments = trim((string)($in['comments'] ?? ''));

    // Link customer_id if exact 10-digit mobile matches an existing customer
    $custId = null;
    if (strlen($mobile) >= 10) {
        $mob10 = substr($mobile, -10);
        $cs = $pdo->prepare("SELECT CUSTOMER_ID FROM customers WHERE MOBILE=? LIMIT 1");
        $cs->execute([$mob10]);
        $custId = $cs->fetchColumn() ?: null;
        if (!$custId && $custName !== '') {
            $comments = trim("Guest: $custName ($mob10)" . ($comments !== '' ? " — $comments" : ''));
        }
    } elseif ($custName !== '') {
        $comments = trim("Guest: $custName" . ($comments !== '' ? " — $comments" : ''));
    }

    try {
        $tok = 'GEN-' . bin2hex(random_bytes(12));
        $stmt = $pdo->prepare("
            INSERT INTO feedback (TOKEN, INVOICE_ID, CUSTOMER_ID, OUTLET_ID, SERVICE_NAME, RATING, COMMENTS, SUBMITTED_AT)
            VALUES (?, NULL, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$tok, $custId, $outletId, substr($service, 0, 120), $rating, $comments ?: null]);
        jsonOut(['success' => true, 'message' => 'Thank you for your feedback!']);
    } catch (Throwable $e) {
        jsonOut(['success' => false, 'error' => 'Could not save feedback.'], 500);
    }
}

$token   = $in['token']   ?? '';
$ratings = $in['ratings'] ?? [];

if (!$token || empty($ratings)) {
    jsonOut(['success' => false, 'error' => 'Missing token or ratings'], 400);
}

try {
    $check = $pdo->prepare("SELECT COUNT(*) FROM feedback WHERE TOKEN = ?");
    $check->execute([$token]);
    if (!$check->fetchColumn()) jsonOut(['success' => false, 'error' => 'Invalid feedback link'], 404);

    $stmt = $pdo->prepare("
        UPDATE feedback SET RATING = ?, COMMENTS = ?, SUBMITTED_AT = NOW()
        WHERE TOKEN = ? AND FEEDBACK_ID = ?
    ");

    foreach ($ratings as $r) {
        $rating = (int)($r['rating'] ?? 0);
        if ($rating < 1 || $rating > 5) continue;
        $stmt->execute([$rating, trim($r['comments'] ?? ''), $token, (int)($r['feedback_id'] ?? 0)]);
    }

    jsonOut(['success' => true, 'message' => 'Thank you for your feedback!']);
} catch (Throwable $e) {
    jsonOut(['success' => false, 'error' => $e->getMessage()], 500);
}
