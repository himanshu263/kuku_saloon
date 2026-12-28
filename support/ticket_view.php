<?php
require_once __DIR__ . '/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Track Ticket — <?= htmlspecialchars($SUPPORT_BRAND) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
  :root{ --primary:#b8860b; --primary-dark:#8a6204; --grad:linear-gradient(135deg,#c5a059 0%,#9a6f06 100%); --bg:#f7f5f0; --text:#18181b; --muted:#6b7280; --border:#e5dfd3; }
  *{box-sizing:border-box;margin:0;padding:0;font-family:'Plus Jakarta Sans',sans-serif;}
  body{background:var(--bg);color:var(--text);min-height:100vh;display:flex;justify-content:center;padding:30px 16px;}
  .wrap{max-width:520px;width:100%;}
  .brand{text-align:center;margin-bottom:22px;}
  .brand-icon{width:46px;height:46px;border-radius:13px;background:var(--grad);color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:20px;margin-bottom:10px;box-shadow:0 6px 16px rgba(197,160,89,.28);}
  .brand h1{font-family:'Cormorant Garamond',serif;font-size:26px;font-weight:700;}
  .brand p{font-size:11px;color:var(--primary);text-transform:uppercase;letter-spacing:1.4px;font-weight:700;margin-top:2px;}
  .card{background:#fff;border:1px solid var(--border);border-radius:16px;padding:20px;margin-bottom:16px;box-shadow:0 4px 16px rgba(24,24,27,.04);}
  .top-row{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:10px;flex-wrap:wrap;gap:8px}
  .ticket-num{font-size:18px;font-weight:800;color:var(--primary-dark);}
  .badge{display:inline-block;padding:4px 10px;border-radius:999px;font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.3px}
  .subject{font-size:16px;font-weight:700;margin-bottom:4px}
  .desc{font-size:13.5px;color:var(--muted);white-space:pre-wrap;margin-top:8px;padding-top:12px;border-top:1px solid var(--border)}
  .bubble{border-radius:12px;padding:10px 14px;margin-bottom:10px;font-size:13px;max-width:85%}
  .bubble.customer{background:var(--bg);border:1px solid var(--border);margin-left:auto}
  .bubble.staff{background:rgba(184,134,11,.08);border:1px solid rgba(184,134,11,.25)}
  .bubble .who{font-size:10px;font-weight:700;text-transform:uppercase;color:var(--muted);margin-bottom:4px}
  .bubble .when{font-size:10px;color:var(--muted);margin-top:4px}
  textarea{width:100%;border:1.5px solid var(--border);border-radius:10px;padding:11px 12px;font-size:14.5px;resize:vertical;min-height:74px;outline:none;font-family:inherit;margin-bottom:10px}
  textarea:focus{border-color:var(--primary)}
  .btn{width:100%;padding:12px;background:var(--grad);color:#fff;border:none;border-radius:11px;font-size:14px;font-weight:700;cursor:pointer}
  .btn:hover{filter:brightness(1.06)}
  .btn:disabled{opacity:.55;cursor:not-allowed}
  .err{color:#b91c1c;text-align:center;margin-top:8px;font-size:13px}
  .foot-link{text-align:center;font-size:12.5px;color:var(--muted);margin-top:6px}
  .foot-link a{color:var(--primary);font-weight:600;text-decoration:none}
</style>
</head>
<body>
<div class="wrap">
  <div class="brand">
    <div class="brand-icon"><i class="fas fa-comments"></i></div>
    <h1><?= htmlspecialchars($SUPPORT_BRAND) ?></h1>
    <p>Track Your Ticket</p>
  </div>
  <div id="content"><p style="text-align:center;color:var(--muted)">Loading...</p></div>
  <div class="foot-link"><a href="ticket.php">← Raise a new ticket</a></div>
</div>

<script>
const API_BASE = <?= json_encode($SUPPORT_API_BASE) ?>;
const token = new URLSearchParams(location.search).get('t');
const PRI_COLOR = { low:'#64748b', medium:'#d97706', high:'#dc2626', urgent:'#991b1b' };
const STATUS_COLOR = { open:'#2563eb', in_progress:'#d97706', resolved:'#16a34a', closed:'#64748b' };
const STATUS_LABEL = { open:'Open', in_progress:'In Progress', resolved:'Resolved', closed:'Closed' };

function esc(s) { const d = document.createElement('div'); d.textContent = s; return d.innerHTML; }

async function load() {
  const content = document.getElementById('content');
  if (!token) { content.innerHTML = '<div class="card"><p class="err">Open the tracking link sent when you submitted your ticket.</p></div>'; return; }

  const res = await fetch(API_BASE + 'view.php?token=' + encodeURIComponent(token));
  const d = await res.json();
  if (!d.success) { content.innerHTML = `<div class="card"><p class="err">${esc(d.error)}</p></div>`; return; }

  const t = d.ticket;
  content.innerHTML = `
    <div class="card">
      <div class="top-row">
        <div class="ticket-num">${esc(t.TICKET_NUMBER)}</div>
        <div>
          <span class="badge" style="background:${STATUS_COLOR[t.STATUS]}22;color:${STATUS_COLOR[t.STATUS]}">${STATUS_LABEL[t.STATUS]}</span>
          <span class="badge" style="background:${PRI_COLOR[t.PRIORITY]}22;color:${PRI_COLOR[t.PRIORITY]}">${t.PRIORITY}</span>
        </div>
      </div>
      <div class="subject">${esc(t.SUBJECT)}</div>
      <div class="desc">${esc(t.DESCRIPTION)}</div>
    </div>
    <div class="card" id="thread">
      ${t.replies.map(r => `
        <div class="bubble ${r.AUTHOR_TYPE}">
          <div class="who">${r.AUTHOR_TYPE === 'staff' ? esc(r.staff_name || 'Support Team') : 'You'}</div>
          ${esc(r.MESSAGE)}
          <div class="when">${new Date(r.CREATED_AT.replace(' ', 'T')).toLocaleString('en-IN', {day:'2-digit',month:'short',hour:'2-digit',minute:'2-digit'})}</div>
        </div>
      `).join('') || '<p style="color:var(--muted);font-size:13px;text-align:center">No replies yet.</p>'}
    </div>
    <div class="card">
      <textarea id="reply-msg" placeholder="Add a follow-up message..."></textarea>
      <button class="btn" id="btn-reply" onclick="sendReply()">Send Reply</button>
      <p class="err" id="reply-err" style="display:none"></p>
    </div>
  `;
}

async function sendReply() {
  const msg = document.getElementById('reply-msg').value.trim();
  const err = document.getElementById('reply-err');
  err.style.display = 'none';
  if (!msg) { err.textContent = 'Type a message first.'; err.style.display = 'block'; return; }

  const btn = document.getElementById('btn-reply');
  btn.disabled = true; btn.textContent = 'Sending...';

  try {
    const res = await fetch(API_BASE + 'customer_reply.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ token, message: msg })
    });
    const d = await res.json();
    btn.disabled = false; btn.textContent = 'Send Reply';
    if (!d.success) { err.textContent = d.error || 'Something went wrong.'; err.style.display = 'block'; return; }
    load();
  } catch (e) {
    btn.disabled = false; btn.textContent = 'Send Reply';
    err.textContent = 'Connection error. Please try again.'; err.style.display = 'block';
  }
}

load();
</script>
</body>
</html>
