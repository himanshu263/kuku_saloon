<?php
require_once '../config/database.php';
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['lifetime'=>0,'path'=>APP_BASE,'secure'=>false,'httponly'=>true,'samesite'=>'Lax']);
    session_start();
}
if (empty($_SESSION['staff_id'])) {
    header('Location: ' . APP_BASE . 'staff/login.php');
    exit;
}
$staffName = $_SESSION['staff_name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Employee Portal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="assets/app.css">
</head>
<body>

<!-- Header -->
<header class="app-header">
    <h1 id="header-title">Dashboard</h1>
    <div class="header-actions">
        <button onclick="toggleDarkMode()"><i class="fas fa-moon"></i></button>
        <button onclick="logout()"><i class="fas fa-sign-out-alt"></i></button>
    </div>
</header>

<!-- Main App Container -->
<div class="app-container" id="app-container">
    
    <!-- DASHBOARD VIEW -->
    <div id="view-dashboard" class="view-section active">
        <h2 style="font-size: 20px; font-weight: 700; margin-bottom: 20px; color: var(--text-main);">
            Hello, <?= htmlspecialchars($staffName) ?> 👋
        </h2>
        
        <!-- Next Appointment Widget -->
        <div id="next-apt-container"></div>
        
        <div class="section-title">Today's Summary</div>
        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="icon"><i class="fas fa-calendar-check"></i></div>
                <div class="value" id="kpi-total-apt">-</div>
                <div class="label">Total Appointments</div>
            </div>
            <div class="kpi-card">
                <div class="icon" style="color:var(--success)"><i class="fas fa-check-circle"></i></div>
                <div class="value" id="kpi-completed-svc">-</div>
                <div class="label">Completed Services</div>
            </div>
            <div class="kpi-card">
                <div class="icon" style="color:var(--info)"><i class="fas fa-wallet"></i></div>
                <div class="value" id="kpi-sales">-</div>
                <div class="label">Today's Sales (₹)</div>
            </div>
            <div class="kpi-card">
                <div class="icon" style="color:var(--primary-dark)"><i class="fas fa-chart-line"></i></div>
                <div class="value" id="kpi-monthly-sales">-</div>
                <div class="label">Monthly Sales (₹)</div>
            </div>
            <div class="kpi-card">
                <div class="icon" style="color:var(--success)"><i class="fas fa-hand-holding-usd"></i></div>
                <div class="value" id="kpi-monthly-commission">-</div>
                <div class="label">Monthly Commission</div>
            </div>
            <div class="kpi-card">
                <div class="icon" style="color:var(--warning)"><i class="fas fa-clock"></i></div>
                <div class="value" id="kpi-hours">-</div>
                <div class="label">Working Hours</div>
            </div>
        </div>
    </div>
    
    <!-- APPOINTMENTS VIEW -->
    <div id="view-appointments" class="view-section">
        <div class="section-title">Today's Schedule</div>
        <div class="timeline" id="appointments-timeline">
            <!-- Rendered via JS -->
            <div style="text-align:center; padding: 30px; color: var(--text-muted);">
                <i class="fas fa-spinner fa-spin" style="font-size:30px; margin-bottom:10px;"></i><br>
                Loading schedule...
            </div>
        </div>
    </div>

</div>

<!-- Bottom Navigation -->
<nav class="bottom-nav">
    <a href="#" class="nav-item active" data-view="dashboard" onclick="switchView('dashboard')">
        <i class="fas fa-home"></i>
        <span>Home</span>
    </a>
    <a href="#" class="nav-item" data-view="appointments" onclick="switchView('appointments')">
        <i class="fas fa-calendar-alt"></i>
        <span>Schedule</span>
    </a>
</nav>

<script src="js/app.js"></script>
</body>
</html>
