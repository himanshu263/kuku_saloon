<?php
// GET /api/feedback/report.php?from=&to=&outlet_id=
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';

$session = requireLogin();
$pdo = getDB();

$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-d');
$isAdm = isAdminOrAbove($session);
if (!$isAdm && !empty($session['outlet_id'])) {
    $outletId = (int)$session['outlet_id'];
} elseif (isset($_GET['outlet_id']) && $_GET['outlet_id'] !== '') {
    $outletId = (int)$_GET['outlet_id'];
} else {
    $outletId = (int)($session['outlet_id'] ?? 0);
}

$where  = ['f.SUBMITTED_AT IS NOT NULL', 'DATE(f.SUBMITTED_AT) BETWEEN ? AND ?'];
$params = [$from, $to];
if ($outletId > 0) {
    $where[] = 'f.OUTLET_ID = ?';
    $params[] = $outletId;
}
$whereSql = implode(' AND ', $where);

// KPIs & star distribution
$kStmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total_reviews,
        COALESCE(ROUND(AVG(f.RATING), 2), 0) AS avg_rating,
        SUM(f.RATING = 5) AS s5,
        SUM(f.RATING = 4) AS s4,
        SUM(f.RATING = 3) AS s3,
        SUM(f.RATING = 2) AS s2,
        SUM(f.RATING = 1) AS s1,
        SUM(f.RATING >= 4) AS positive_count,
        SUM(f.RATING <= 2) AS low_count,
        SUM(f.COMMENTS IS NOT NULL AND TRIM(f.COMMENTS) <> '') AS with_comments
    FROM feedback f
    WHERE $whereSql
");
$kStmt->execute($params);
$k = $kStmt->fetch() ?: [];
$tot = (int)($k['total_reviews'] ?? 0);
$kpis = [
    'total_reviews' => $tot,
    'avg_rating' => (float)($k['avg_rating'] ?? 0),
    'positive_pct' => $tot > 0 ? round(((int)$k['positive_count'] / $tot) * 100, 1) : 0,
    'positive_count' => (int)($k['positive_count'] ?? 0),
    'neutral_count' => (int)($k['s3'] ?? 0),
    'low_count' => (int)($k['low_count'] ?? 0),
    'with_comments' => (int)($k['with_comments'] ?? 0),
];
$distribution = [
    5 => (int)($k['s5'] ?? 0),
    4 => (int)($k['s4'] ?? 0),
    3 => (int)($k['s3'] ?? 0),
    2 => (int)($k['s2'] ?? 0),
    1 => (int)($k['s1'] ?? 0),
];

// Staff leaderboard (best avg rating first)
$stStmt = $pdo->prepare("
    SELECT
        f.THERAPIST_ID,
        COALESCE(e.EMP_NAME, 'General / Unassigned') AS therapist_name,
        COUNT(*) AS review_count,
        ROUND(AVG(f.RATING), 2) AS avg_rating,
        SUM(f.RATING <= 2) AS low_ratings
    FROM feedback f
    LEFT JOIN employees e ON f.THERAPIST_ID = e.EMP_ID
    WHERE $whereSql
    GROUP BY f.THERAPIST_ID
    ORDER BY avg_rating DESC, review_count DESC
");
$stStmt->execute($params);
$staffLeaderboard = $stStmt->fetchAll();

// Detailed summary by employee & service
$sumStmt = $pdo->prepare("
    SELECT
        f.THERAPIST_ID, e.EMP_NAME AS therapist_name,
        f.SERVICE_NAME,
        COUNT(*) AS review_count,
        ROUND(AVG(f.RATING), 2) AS avg_rating,
        SUM(f.RATING <= 2) AS low_ratings
    FROM feedback f
    LEFT JOIN employees e ON f.THERAPIST_ID = e.EMP_ID
    WHERE $whereSql
    GROUP BY f.THERAPIST_ID, f.SERVICE_NAME
    ORDER BY avg_rating ASC, review_count DESC
");
$sumStmt->execute($params);
$rows = $sumStmt->fetchAll();

// Recent reviews (includes outlet name & Guest fallback)
$recentStmt = $pdo->prepare("
    SELECT f.SUBMITTED_AT, f.SERVICE_NAME, e.EMP_NAME AS therapist_name,
           o.OUTLET_NAME, f.RATING, f.COMMENTS,
           COALESCE(c.FULL_NAME, 'Guest') AS customer_name
    FROM feedback f
    LEFT JOIN employees e ON f.THERAPIST_ID = e.EMP_ID
    LEFT JOIN customers c ON f.CUSTOMER_ID = c.CUSTOMER_ID
    LEFT JOIN outlets o ON f.OUTLET_ID = o.OUTLET_ID
    WHERE $whereSql
    ORDER BY f.SUBMITTED_AT DESC
    LIMIT 100
");
$recentStmt->execute($params);
$recent = $recentStmt->fetchAll();

jsonOut([
    'success' => true,
    'kpis' => $kpis,
    'distribution' => $distribution,
    'staff_leaderboard' => $staffLeaderboard,
    'summary' => $rows,
    'recent' => $recent,
]);
