<?php
require_once '../config/database.php';
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['lifetime'=>0,'path'=>APP_BASE,'secure'=>false,'httponly'=>true,'samesite'=>'Lax']);
    session_start();
}
if (!empty($_SESSION['staff_id'])) {
    header('Location: ' . APP_BASE . 'staff/index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Employee Portal - Login</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="assets/app.css">
    <style>
        body { display: flex; align-items: center; justify-content: center; height: 100vh; margin: 0; }
        .login-box { background: var(--surface); padding: 40px 30px; border-radius: 24px; box-shadow: 0 20px 40px rgba(0,0,0,0.08); width: 90%; max-width: 400px; text-align: center; }
        .logo { font-size: 40px; color: var(--primary); margin-bottom: 20px; }
        h1 { font-size: 24px; color: var(--text-main); margin-bottom: 8px; font-weight: 700; }
        p { color: var(--text-muted); font-size: 14px; margin-bottom: 30px; }
        .input-group { position: relative; margin-bottom: 20px; text-align: left; }
        .input-group i { position: absolute; left: 16px; top: 16px; color: #9ca3af; font-size: 18px; }
        .input-group input { width: 100%; padding: 14px 14px 14px 45px; border: 1px solid var(--border); border-radius: 12px; background: var(--bg-color); color: var(--text-main); font-size: 15px; outline: none; transition: 0.3s; }
        .input-group input:focus { border-color: var(--primary); box-shadow: 0 0 0 4px rgba(139, 92, 246, 0.1); }
        .btn-login { width: 100%; background: var(--primary); color: white; border: none; padding: 15px; border-radius: 12px; font-size: 16px; font-weight: 600; cursor: pointer; transition: 0.3s; }
        .btn-login:hover { background: var(--primary-dark); transform: translateY(-2px); box-shadow: 0 8px 20px rgba(139, 92, 246, 0.3); }
        #error-msg { color: var(--danger); font-size: 14px; margin-bottom: 15px; display: none; background: rgba(239, 68, 68, 0.1); padding: 10px; border-radius: 8px; }
    </style>
</head>
<body>

<div class="login-box">
    <div class="logo"><i class="fas fa-spa"></i></div>
    <h1>KUKU Saloon</h1>
    <p>Staff Portal — Sign in with your ID or Mobile</p>
    
    <div id="error-msg"></div>

    <form id="loginForm" onsubmit="handleLogin(event)">
        <div class="input-group">
            <i class="fas fa-user"></i>
            <input type="text" id="empCode" placeholder="Employee ID (e.g. EMP001) or Mobile" required>
        </div>
        <div class="input-group">
            <i class="fas fa-lock"></i>
            <input type="password" id="password" placeholder="Password" required>
        </div>
        <button type="submit" class="btn-login" id="loginBtn">Sign In</button>
    </form>
    <p style="margin-top:20px; margin-bottom:0; font-size:12.5px">
        <a href="../attendance_kiosk.php" style="color:var(--primary); font-weight:600; text-decoration:none">Attendance Kiosk</a>
        &nbsp;·&nbsp;
        <a href="../login.php" style="color:var(--text-muted); font-weight:600; text-decoration:none">ERP Login</a>
    </p>
</div>

<script>
async function handleLogin(e) {
    e.preventDefault();
    const btn = document.getElementById('loginBtn');
    const err = document.getElementById('error-msg');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Authenticating...';
    err.style.display = 'none';

    try {
        const res = await fetch('../api/staff/auth.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                action: 'login',
                emp_code: document.getElementById('empCode').value,
                password: document.getElementById('password').value
            })
        });
        const data = await res.json();
        
        if (data.success) {
            btn.innerHTML = '<i class="fas fa-check"></i> Success!';
            btn.style.background = 'var(--success)';
            setTimeout(() => window.location.href = 'index.php', 500);
        } else {
            throw new Error(data.error || 'Login failed');
        }
    } catch(e) {
        err.innerText = e.message;
        err.style.display = 'block';
        btn.disabled = false;
        btn.innerHTML = 'Sign In';
    }
}
</script>

</body>
</html>
