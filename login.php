<?php
require_once 'config/database.php';

if (session_status() === PHP_SESSION_NONE) {
  session_set_cookie_params(['lifetime' => 0, 'path' => APP_BASE, 'secure' => false, 'httponly' => true, 'samesite' => 'Lax']);
  session_start();
}

if (!empty($_SESSION['user_id'])) {
  header('Location: ' . APP_BASE . 'admin/index.php');
  exit;
}

$pdo = getDB();
$companyName = appName($pdo);
$companyLogo = $pdo->query("SELECT SETTING_VALUE FROM system_settings WHERE SETTING_KEY='company_logo'")->fetchColumn();
$activeOutlets = $pdo->query("SELECT OUTLET_ID, OUTLET_NAME FROM outlets WHERE IS_ACTIVE=1 ORDER BY OUTLET_ID")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($companyName) ?> — Professional Salon Management</title>
  <meta name="description" content="<?= htmlspecialchars($companyName) ?> Salon & Spa Management System - Secure Login Portal">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    :root {
      --primary: #b8860b;
      --primary-dark: #8a6204;
      --accent: #d4af37;
      --grad: linear-gradient(135deg, #c5a059 0%, #9a6f06 100%);
      --bg-light: #f7f5f0;
      --text-dark: #18181b;
      --text-muted: #6b7280;
      --border: #e5dfd3;
      --white: #ffffff;
      --radius-lg: 22px;
      --radius-md: 12px;
      --shadow: 0 20px 50px rgba(24, 24, 27, 0.08);
    }

    *,
    *::before,
    *::after {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    html,
    body {
      height: 100%;
      font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
      background: var(--bg-light);
      color: var(--text-dark);
      overflow-x: hidden;
    }

    .login-container {
      display: flex;
      min-height: 100vh;
      width: 100%;
    }

    /* ── Left Side: Visual ── */
    .visual-side {
      flex: 1.2;
      position: relative;
      background-image: url('assets/images/login-bg.png');
      background-size: cover;
      background-position: center;
      display: flex;
      flex-direction: column;
      justify-content: flex-end;
      padding: 60px;
      color: var(--white);
    }

    .visual-side::after {
      content: '';
      position: absolute;
      inset: 0;
      background: linear-gradient(to top, rgba(0, 0, 0, 0.7) 0%, rgba(0, 0, 0, 0.2) 50%, rgba(0, 0, 0, 0.1) 100%);
      z-index: 1;
    }

    .visual-content {
      position: relative;
      z-index: 2;
      max-width: 500px;
    }

    .visual-content h2 {
      font-family: 'Cormorant Garamond', Georgia, serif;
      font-size: 52px;
      line-height: 1.1;
      font-weight: 700;
      margin-bottom: 18px;
      letter-spacing: -0.01em;
    }

    .visual-content p {
      font-size: 18px;
      opacity: 0.9;
      font-weight: 300;
      line-height: 1.6;
    }

    /* ── Right Side: Form ── */
    .form-side {
      flex: 1;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 40px;
      background: var(--bg-light);
    }

    .login-card {
      width: 100%;
      max-width: 420px;
      animation: fadeIn 0.8s ease-out;
    }

    @keyframes fadeIn {
      from {
        opacity: 0;
        transform: translateY(20px);
      }

      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .brand-logo {
      display: flex;
      align-items: center;
      gap: 12px;
      margin-bottom: 40px;
    }

    .logo-icon {
      width: 48px;
      height: 48px;
      background: var(--primary);
      border-radius: var(--radius-md);
      display: flex;
      align-items: center;
      justify-content: center;
      color: var(--white);
      font-size: 20px;
    }

    .brand-name h1 {
      font-family: 'Cormorant Garamond', Georgia, serif;
      font-size: 26px;
      font-weight: 700;
      color: var(--text-dark);
      line-height: 1.1;
    }

    .brand-name p {
      font-size: 11px;
      text-transform: uppercase;
      letter-spacing: 2px;
      color: var(--primary);
      font-weight: 700;
      margin-top: 2px;
    }

    .welcome-msg h3 {
      font-size: 24px;
      font-family: 'Plus Jakarta Sans', sans-serif;
      font-weight: 700;
      margin-bottom: 6px;
    }

    .welcome-msg p {
      color: var(--text-muted);
      font-size: 14px;
      margin-bottom: 32px;
    }

    /* ── Role Tabs ── */
    .role-selector {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 6px;
      margin-bottom: 24px;
      background: #f0ede8;
      padding: 5px;
      border-radius: var(--radius-md);
    }

    .role-btn {
      flex: 1;
      border: none;
      background: transparent;
      padding: 12px;
      border-radius: 10px;
      font-size: 13px;
      font-weight: 500;
      color: var(--text-muted);
      cursor: pointer;
      transition: all 0.3s;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
    }

    .role-btn.active {
      background: var(--white);
      color: var(--primary-dark);
      box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
    }

    /* ── Form Groups ── */
    .form-group {
      margin-bottom: 24px;
    }

    .form-group label {
      display: block;
      font-size: 13px;
      font-weight: 500;
      color: var(--text-dark);
      margin-bottom: 8px;
    }

    .input-container {
      position: relative;
    }

    .input-container i:not(.pw-toggle i) {
      position: absolute;
      left: 16px;
      top: 50%;
      transform: translateY(-50%);
      color: var(--text-muted);
      font-size: 16px;
    }

    .form-group input,
    .form-group select {
      width: 100%;
      padding: 14px 16px 14px 48px;
      border: 1.5px solid var(--border);
      border-radius: var(--radius-md);
      font-family: 'Inter', sans-serif;
      font-size: 15px;
      color: var(--text-dark);
      background: var(--white);
      transition: all 0.3s;
      outline: none;
    }

    .form-group input:focus,
    .form-group select:focus {
      border-color: var(--primary);
      box-shadow: 0 0 0 4px rgba(197, 160, 89, 0.1);
    }

    .pw-toggle {
      position: absolute;
      right: 16px;
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      color: var(--text-muted);
      cursor: pointer;
      padding: 5px;
    }

    .btn-login {
      width: 100%;
      padding: 16px;
      background: var(--primary);
      color: var(--white);
      border: none;
      border-radius: var(--radius-md);
      font-size: 16px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 12px;
      box-shadow: 0 10px 20px rgba(197, 160, 89, 0.2);
    }

    .btn-login:hover {
      background: var(--primary-dark);
      transform: translateY(-2px);
      box-shadow: 0 15px 30px rgba(197, 160, 89, 0.3);
    }

    .btn-login:active {
      transform: scale(0.98);
    }

    .btn-login:disabled {
      background: #ccc;
      cursor: not-allowed;
      box-shadow: none;
    }

    /* ── Loading Spinner ── */
    .spinner {
      display: none;
      width: 20px;
      height: 20px;
      border: 2px solid rgba(255, 255, 255, 0.3);
      border-top-color: var(--white);
      border-radius: 50%;
      animation: spin 0.8s linear infinite;
    }

    @keyframes spin {
      to {
        transform: rotate(360deg);
      }
    }

    /* ── Error Message ── */
    .error-msg {
      background: #fff5f5;
      color: #c53030;
      padding: 14px;
      border-radius: var(--radius-md);
      font-size: 14px;
      margin-top: 20px;
      display: none;
      border: 1px solid #fed7d7;
      animation: shake 0.4s ease-in-out;
    }

    @keyframes shake {

      0%,
      100% {
        transform: translateX(0);
      }

      25% {
        transform: translateX(-5px);
      }

      75% {
        transform: translateX(5px);
      }
    }

    .footer {
      margin-top: 40px;
      text-align: center;
      font-size: 12px;
      color: var(--text-muted);
    }

    /* ── Responsive ── */
    @media (max-width: 1024px) {
      .visual-side {
        display: none;
      }

      .form-side {
        background: var(--bg-light);
        padding: 20px;
      }

      .login-card {
        background: var(--white);
        padding: 40px;
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow);
      }
    }

    @media (max-width: 480px) {
      .login-card {
        padding: 30px 20px;
      }

      .welcome-msg h3 {
        font-size: 24px;
      }
    }
  </style>
</head>

<body>

  <div class="login-container">
    <!-- Left Side Visual -->
    <div class="visual-side">
      <div class="visual-content">
        <h2>Elevate Your Salon Experience.</h2>
        <p>Precision management tools designed for luxury spa and salon professionals. Streamline your operations with
          elegance.</p>
      </div>
    </div>

    <!-- Right Side Form -->
    <div class="form-side">
      <div class="login-card">
        <div class="brand-logo">
          <div class="logo-icon">
            <?php if ($companyLogo): ?>
              <img src="<?= htmlspecialchars($companyLogo) ?>" alt="Logo" style="width:100%; height:100%; object-fit:contain; border-radius:inherit">
            <?php else: ?>
              <i class="fas fa-spa"></i>
            <?php endif; ?>
          </div>
          <div class="brand-name">
            <h1><?= htmlspecialchars($companyName) ?></h1>
            <p>KUKU Saloon Management</p>
          </div>
        </div>

        <div class="welcome-msg">
          <h3>Welcome Back</h3>
          <p>Please sign in to your account to continue.</p>
        </div>

        <div class="role-selector">
          <button class="role-btn active" id="role-owner" onclick="setRole('owner', this)">
            <i class="fas fa-crown"></i> Owner
          </button>
          <button class="role-btn" id="role-admin" onclick="setRole('admin', this)">
            <i class="fas fa-building"></i> Admin
          </button>
          <button class="role-btn" id="role-employee" onclick="setRole('employee', this)">
            <i class="fas fa-user"></i> Staff
          </button>
        </div>

        <div class="form-group">
          <label>Username / Mobile / Employee ID</label>
          <div class="input-container">
            <i class="fas fa-user-circle"></i>
            <input type="text" id="username" placeholder="Enter username, mobile no, or EMP001" autocomplete="username">
          </div>
        </div>

        <div class="form-group" id="owner-outlet-group">
          <label>Outlet / Branch</label>
          <div class="input-container">
            <i class="fas fa-store"></i>
            <select id="owner-outlet-select">
              <option value="0">All Outlets (Global View)</option>
              <?php foreach ($activeOutlets as $ao): ?>
                <option value="<?= (int)$ao['OUTLET_ID'] ?>"><?= htmlspecialchars($ao['OUTLET_NAME']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-group" id="outlet-group" style="display:none">
          <label>Assigned Outlet / Location</label>
          <div class="input-container">
            <i class="fas fa-map-marker-alt"></i>
            <input type="text" id="outlet-display" placeholder="Detected from your account…" readonly style="background:var(--bg-light, #f3f3f3); cursor:default">
          </div>
        </div>

        <div class="form-group">
          <label>Password</label>
          <div class="input-container">
            <i class="fas fa-lock"></i>
            <input type="password" id="password" placeholder="••••••••" autocomplete="current-password"
              onkeydown="if(event.key==='Enter')doLogin()">
            <button class="pw-toggle" type="button" onclick="togglePw()" title="Toggle visibility">
              <i class="fas fa-eye" id="pw-eye"></i>
            </button>
          </div>
        </div>

        <button class="btn-login" id="login-btn" onclick="doLogin()">
          <span class="spinner" id="spinner"></span>
          <span id="btn-label">Sign In</span>
          <i class="fas fa-arrow-right" id="btn-arrow"></i>
        </button>

        <div class="error-msg" id="error-msg"></div>

        <div class="footer">
          <p style="margin-bottom:10px">
            <a href="<?= APP_BASE ?>online_booking.php" style="color:var(--primary); font-weight:600; text-decoration:none">
              <i class="fas fa-calendar-plus"></i> Book Online
            </a>
            &nbsp;·&nbsp;
            <a href="<?= APP_BASE ?>attendance_kiosk.php" style="color:var(--primary); font-weight:600; text-decoration:none">
              <i class="fas fa-fingerprint"></i> Attendance Kiosk
            </a>
            &nbsp;·&nbsp;
            <a href="<?= APP_BASE ?>staff/login.php" style="color:var(--text-muted); font-weight:600; text-decoration:none">
              Staff Portal
            </a>
          </p>
          <p>Powered by <?= htmlspecialchars($companyName) ?> &copy; <?= date('Y') ?></p>
        </div>
      </div>
    </div>
  </div>

  <script>
    let currentRole = 'owner';

    function setRole(role, el) {
      currentRole = role;
      document.querySelectorAll('.role-btn').forEach(t => t.classList.remove('active'));
      el.classList.add('active');
      const isGlobal = (role === 'owner');
      document.getElementById('owner-outlet-group').style.display = isGlobal ? 'block' : 'none';
      document.getElementById('outlet-group').style.display = isGlobal ? 'none' : 'block';

      // Clear and focus
      document.getElementById('username').value = '';
      document.getElementById('password').value = '';
      document.getElementById('outlet-display').value = '';
      document.getElementById('username').focus();
    }

    // Auto-detect the outlet a username is already linked to in User Manager —
    // no manual picking needed, and nothing wrong to select.
    let outletLookupTimer;
    async function lookupOutletForUsername() {
      const username = document.getElementById('username').value.trim();
      const outletInput = document.getElementById('outlet-display');
      if (currentRole === 'owner' || !username) {
        outletInput.value = '';
        return;
      }
      try {
        const res = await fetch('<?= APP_BASE ?>api/auth/lookup_outlet.php?username=' + encodeURIComponent(username));
        const data = await res.json();
        outletInput.value = data.outlet_name || '';
      } catch (e) {
        outletInput.value = '';
      }
    }

    document.getElementById('username').addEventListener('input', () => {
      clearTimeout(outletLookupTimer);
      outletLookupTimer = setTimeout(lookupOutletForUsername, 400);
    });

    function togglePw() {
      const pw = document.getElementById('password');
      const eye = document.getElementById('pw-eye');
      if (pw.type === 'password') {
        pw.type = 'text';
        eye.className = 'fas fa-eye-slash';
      } else {
        pw.type = 'password';
        eye.className = 'fas fa-eye';
      }
    }

    async function doLogin() {
      const username = document.getElementById('username').value.trim();
      const password = document.getElementById('password').value;
      const errorEl = document.getElementById('error-msg');
      const spinner = document.getElementById('spinner');
      const btnLabel = document.getElementById('btn-label');
      const btnArrow = document.getElementById('btn-arrow');

      errorEl.style.display = 'none';

      if (!username || !password) {
        showError('Please enter both your username and password.');
        return;
      }

      spinner.style.display = 'block';
      btnLabel.textContent = 'Authenticating…';
      btnArrow.style.display = 'none';
      document.getElementById('login-btn').disabled = true;

      try {
        const outletId = currentRole === 'owner'
          ? (parseInt(document.getElementById('owner-outlet-select')?.value || '0', 10) || 0)
          : 0;
        const res = await fetch('<?= APP_BASE ?>api/auth/login.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ username, password, outlet_id: outletId })
        });
        const data = await res.json();

        if (data.success) {
          btnLabel.textContent = 'Welcome Back!';
          spinner.style.display = 'none';

          // Artificial delay for smooth transition
          setTimeout(() => {
            if (data.user.role === 'employee') {
              window.location.href = '<?= APP_BASE ?>staff/index.php';
            } else if (data.user.role === 'superadmin') {
              window.location.href = '<?= APP_BASE ?>admin/superadmin.php';
            } else {
              window.location.href = '<?= APP_BASE ?>admin/index.php';
            }
          }, 500);
        } else {
          showError(data.error || 'The credentials provided are incorrect.');
          resetBtn();
        }
      } catch (e) {
        showError('Could not connect to the server. Please try again later.');
        resetBtn();
      }
    }

    function resetBtn() {
      const spinner = document.getElementById('spinner');
      const btnLabel = document.getElementById('btn-label');
      const btnArrow = document.getElementById('btn-arrow');
      spinner.style.display = 'none';
      btnLabel.textContent = 'Sign In';
      btnArrow.style.display = '';
      document.getElementById('login-btn').disabled = false;
    }

    function showError(msg) {
      const el = document.getElementById('error-msg');
      el.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + msg;
      el.style.display = 'block';
    }

    document.addEventListener('DOMContentLoaded', () => {
      document.getElementById('username').focus();
    });
  </script>
</body>

</html>