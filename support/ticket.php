<?php
require_once __DIR__ . '/config.php';
$invoiceId = (int)($_GET['invoice_id'] ?? 0);
$bookingId = (int)($_GET['booking_id'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Raise a Ticket — <?= htmlspecialchars($SUPPORT_BRAND) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
  :root{ --primary:#b8860b; --primary-dark:#8a6204; --grad:linear-gradient(135deg,#c5a059 0%,#9a6f06 100%); --bg:#f7f5f0; --text:#18181b; --muted:#6b7280; --border:#e5dfd3; }
  *{box-sizing:border-box;margin:0;padding:0;font-family:'Plus Jakarta Sans',sans-serif;}
  body{background:var(--bg);color:var(--text);min-height:100vh;display:flex;justify-content:center;align-items:flex-start;padding:30px 16px;}
  .wrap{max-width:480px;width:100%;}
  .brand{text-align:center;margin-bottom:22px;}
  .brand-icon{width:46px;height:46px;border-radius:13px;background:var(--grad);color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:20px;margin-bottom:10px;box-shadow:0 6px 16px rgba(197,160,89,.28);}
  .brand h1{font-family:'Cormorant Garamond',serif;font-size:26px;font-weight:700;}
  .brand p{font-size:11px;color:var(--primary);text-transform:uppercase;letter-spacing:1.4px;font-weight:700;margin-top:2px;}
  .card{background:#fff;border:1px solid var(--border);border-radius:16px;padding:22px;margin-bottom:16px;box-shadow:0 4px 16px rgba(24,24,27,.04);}
  label{display:block;font-size:11px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:6px;}
  input,textarea,select{width:100%;border:1.5px solid var(--border);border-radius:10px;padding:11px 12px;font-size:15px;outline:none;margin-bottom:14px;font-family:inherit;transition:.2s;}
  input:focus,textarea:focus,select:focus{border-color:var(--primary);box-shadow:0 0 0 3px rgba(184,134,11,.1);}
  textarea{resize:vertical;min-height:92px;}
  .priority-row{display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin-bottom:14px;}
  .pri-btn{padding:9px 4px;border:1.5px solid var(--border);border-radius:10px;text-align:center;font-size:12px;font-weight:600;cursor:pointer;background:#fff;color:var(--muted);transition:.15s;}
  .pri-btn.active{border-color:var(--primary);background:var(--grad);color:#fff;}
  .btn{width:100%;padding:13px;background:var(--grad);color:#fff;border:none;border-radius:11px;font-size:14.5px;font-weight:700;cursor:pointer;box-shadow:0 6px 14px rgba(197,160,89,.25);}
  .btn:hover{filter:brightness(1.06);}
  .btn:disabled{opacity:.55;cursor:not-allowed;}
  .btn-outline{background:#fff;color:var(--primary);border:1.5px solid var(--primary);box-shadow:none;}
  .msg{text-align:center;padding:34px 18px;}
  .ticket-num{font-size:21px;font-weight:800;color:var(--primary-dark);margin:10px 0;}
  .track-link{word-break:break-all;font-size:12px;background:var(--bg);border:1px dashed var(--border);border-radius:10px;padding:10px;margin:14px 0;}
  .err{color:#b91c1c;text-align:center;margin-top:10px;font-size:13px;font-weight:500;}
  .foot-link{text-align:center;font-size:12.5px;color:var(--muted);margin-top:8px;}
  .foot-link a{color:var(--primary);font-weight:600;text-decoration:none;}
</style>
</head>
<body>
<div class="wrap">
  <div class="brand">
    <div class="brand-icon"><i class="fas fa-headset"></i></div>
    <h1><?= htmlspecialchars($SUPPORT_BRAND) ?></h1>
    <p>Support Ticket Portal</p>
  </div>

  <div id="step-mobile" class="card">
    <label>Your Mobile Number</label>
    <input type="tel" id="t-mobile" placeholder="10-digit mobile number" maxlength="10" inputmode="numeric">
    <button class="btn" id="btn-check" onclick="checkMobile()">Continue</button>
    <p class="err" id="mobile-err" style="display:none"></p>
  </div>

  <div id="step-details" class="card" style="display:none">
    <p id="greet" style="margin-bottom:14px;font-size:13.5px;font-weight:500"></p>
    <div id="name-field" style="display:none">
      <label>Your Name</label>
      <input type="text" id="t-name" placeholder="Full name">
    </div>
    <label>Priority</label>
    <div class="priority-row">
      <div class="pri-btn" data-val="low" onclick="setPriority('low')">Low</div>
      <div class="pri-btn active" data-val="medium" onclick="setPriority('medium')">Medium</div>
      <div class="pri-btn" data-val="high" onclick="setPriority('high')">High</div>
      <div class="pri-btn" data-val="urgent" onclick="setPriority('urgent')">Urgent</div>
    </div>
    <label>Subject</label>
    <input type="text" id="t-subject" placeholder="Briefly describe the issue">
    <label>Details</label>
    <textarea id="t-description" placeholder="Tell us what happened..."></textarea>
    <button class="btn" id="btn-submit" onclick="submitTicket()">Submit Ticket</button>
    <p class="err" id="submit-err" style="display:none"></p>
  </div>

  <div class="foot-link">
    Have a tracking link? Check your ticket in <a href="ticket_view.php">Track Ticket</a>
  </div>
</div>

<script>
const API_BASE   = <?= json_encode($SUPPORT_API_BASE) ?>;
const INVOICE_ID = <?= json_encode($invoiceId ?: null) ?>;
const BOOKING_ID = <?= json_encode($bookingId ?: null) ?>;
let priority = 'medium', foundCustomer = false;

function setPriority(p) {
  priority = p;
  document.querySelectorAll('.pri-btn').forEach(b => b.classList.toggle('active', b.dataset.val === p));
}

async function checkMobile() {
  const mobile = document.getElementById('t-mobile').value.replace(/\D/g, '');
  const err = document.getElementById('mobile-err');
  err.style.display = 'none';
  if (mobile.length < 10) { err.textContent = 'Enter a valid 10-digit mobile number.'; err.style.display = 'block'; return; }

  const btn = document.getElementById('btn-check');
  btn.disabled = true; btn.textContent = 'Checking...';

  try {
    const res = await fetch(API_BASE + 'lookup_customer.php?mobile=' + encodeURIComponent(mobile));
    const d = await res.json();
    btn.disabled = false; btn.textContent = 'Continue';
    if (!d.success) { err.textContent = d.error || 'Something went wrong.'; err.style.display = 'block'; return; }

    foundCustomer = d.found;
    document.getElementById('step-mobile').style.display = 'none';
    document.getElementById('step-details').style.display = 'block';
    if (d.found) {
      document.getElementById('greet').textContent = `Welcome back, ${d.full_name}!`;
      document.getElementById('name-field').style.display = 'none';
    } else {
      document.getElementById('greet').textContent = "We couldn't find that number — enter your name to continue.";
      document.getElementById('name-field').style.display = 'block';
    }
  } catch (e) {
    btn.disabled = false; btn.textContent = 'Continue';
    err.textContent = 'Connection error. Please try again.'; err.style.display = 'block';
  }
}

async function submitTicket() {
  const mobile = document.getElementById('t-mobile').value.replace(/\D/g, '');
  const name = document.getElementById('t-name').value.trim();
  const subject = document.getElementById('t-subject').value.trim();
  const description = document.getElementById('t-description').value.trim();
  const err = document.getElementById('submit-err');
  err.style.display = 'none';

  if (!foundCustomer && !name) { err.textContent = 'Please enter your name.'; err.style.display = 'block'; return; }
  if (!subject || !description) { err.textContent = 'Please fill in the subject and details.'; err.style.display = 'block'; return; }

  const btn = document.getElementById('btn-submit');
  btn.disabled = true; btn.textContent = 'Submitting...';

  try {
    const res = await fetch(API_BASE + 'create.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ mobile, full_name: name, subject, description, priority, invoice_id: INVOICE_ID, booking_id: BOOKING_ID })
    });
    const d = await res.json();
    if (!d.success) {
      err.textContent = d.error || 'Something went wrong.'; err.style.display = 'block';
      btn.disabled = false; btn.textContent = 'Submit Ticket';
      return;
    }
    const trackUrl = location.origin + location.pathname.replace('ticket.php', 'ticket_view.php') + '?t=' + encodeURIComponent(d.token);
    document.querySelector('.wrap').innerHTML = `
      <div class="msg card">
        <i class="fas fa-circle-check" style="font-size:48px;color:#16a34a"></i>
        <h2 style="margin-top:14px">Ticket Submitted!</h2>
        <div class="ticket-num">${d.ticket_number}</div>
        <p style="color:var(--muted);font-size:13.5px">Our team has been notified and will get back to you soon.</p>
        <div class="track-link">${trackUrl}</div>
        <button class="btn btn-outline" onclick="location.href='${trackUrl}'">Track This Ticket</button>
      </div>`;
  } catch (e) {
    err.textContent = 'Connection error. Please try again.'; err.style.display = 'block';
    btn.disabled = false; btn.textContent = 'Submit Ticket';
  }
}

document.getElementById('t-mobile').addEventListener('keydown', e => { if (e.key === 'Enter') checkMobile(); });
</script>
</body>
</html>
