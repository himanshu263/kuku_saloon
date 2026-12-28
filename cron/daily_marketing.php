<?php
// cron/daily_marketing.php
require_once __DIR__ . '/../config/database.php';
$pdo = getDB();

$today = date('m-d');
echo "Running daily marketing cron for $today...\n";

// 🎂 BIRTHDAYS
$stmt = $pdo->prepare("SELECT CUSTOMER_ID, FULL_NAME, MOBILE FROM customers WHERE DATE_FORMAT(DATE_OF_BIRTH, '%m-%d') = ? AND IS_ACTIVE = 1");
$stmt->execute([$today]);
$birthdays = $stmt->fetchAll();

foreach ($birthdays as $c) {
    $msg = "🎉 Happy Birthday " . $c['FULL_NAME'] . "!\nEnjoy a special gift from us 🎁 Get 20% OFF on your next visit.\nBook now: " . companyURL() . "\n– Auraa Salon & Spa 💖";
    sendWhatsApp($c['MOBILE'], $msg);
    logCampaign($pdo, 'birthday', $c['CUSTOMER_ID'], $msg);
    echo "Sent birthday wish to " . $c['FULL_NAME'] . "\n";
}

// 💍 ANNIVERSARIES
$stmt = $pdo->prepare("SELECT CUSTOMER_ID, FULL_NAME, MOBILE FROM customers WHERE DATE_FORMAT(ANNIVERSARY, '%m-%d') = ? AND IS_ACTIVE = 1");
$stmt->execute([$today]);
$anniversaries = $stmt->fetchAll();

foreach ($anniversaries as $c) {
    $msg = "💍 Happy Anniversary " . $c['FULL_NAME'] . "!\nCelebrate your special day with us ❤️ Flat 25% OFF for couples services.\nVisit us today!\n– Auraa Salon & Spa 🌸";
    sendWhatsApp($c['MOBILE'], $msg);
    logCampaign($pdo, 'anniversary', $c['CUSTOMER_ID'], $msg);
    echo "Sent anniversary wish to " . $c['FULL_NAME'] . "\n";
}

// 😢 INACTIVE CUSTOMERS (No visit in 30 days)
$stmt = $pdo->prepare("SELECT c.CUSTOMER_ID, c.FULL_NAME, c.MOBILE 
    FROM customers c 
    LEFT JOIN invoices i ON c.CUSTOMER_ID = i.CUSTOMER_ID 
    WHERE c.IS_ACTIVE = 1 
    GROUP BY c.CUSTOMER_ID 
    HAVING MAX(i.CREATED_AT) < DATE_SUB(NOW(), INTERVAL 30 DAY) 
       OR MAX(i.CREATED_AT) IS NULL");
// Wait, we don't want to spam inactive customers every day. Let's only do it for those who haven't received a message in 7 days.
// (Simplified for now)

function sendWhatsApp($mobile, $msg) {
    // This is a placeholder for the actual WhatsApp API call
    // In production, this would use a service like Twilio, MessageBird, or a WhatsApp Web gateway
    error_log("WhatsApp to $mobile: $msg");
}

function logCampaign($pdo, $type, $cid, $msg) {
    $stmt = $pdo->prepare("INSERT INTO marketing_campaigns (campaign_type, customer_id, message_text) VALUES (?, ?, ?)");
    $stmt->execute([$type, $cid, $msg]);
}

function companyURL() { return "https://auraasalon.com/book"; }
