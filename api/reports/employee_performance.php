<?php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';
$pdo = getDB();
$session = requireLogin();

$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to'] ?? date('Y-m-d');
$empId = (int)($_GET['emp_id'] ?? 0);

// Outlet admins must only see staff linked to their own branch, and only the
// revenue those staff earned AT that branch — not their company-wide total,
// which an outlet_admin has no business seeing. Owners see everyone (or a
// specific branch, if ?outlet_id= is passed) since they manage all branches.
$scopeOutletId = null;
if (!isAdminOrAbove($session) && $session['outlet_id']) {
    $scopeOutletId = (int) $session['outlet_id'];
} elseif (!empty($_GET['outlet_id'])) {
    $scopeOutletId = (int) $_GET['outlet_id'];
}

try {
    $empFilter = $empId ? " AND e.EMP_ID = $empId " : "";
    $empOutletFilter = $scopeOutletId
        ? " AND EXISTS (SELECT 1 FROM employee_outlets eo WHERE eo.EMP_ID = e.EMP_ID AND eo.OUTLET_ID = ?) "
        : "";
    $invOutletFilter = $scopeOutletId ? " AND i.OUTLET_ID = ? " : "";

    // Note: the date range must live on the invoices JOIN itself (not a LEFT
    // JOIN's ON clause, and not employees' own join) so it actually restricts
    // which sales count — a LEFT JOIN there previously kept every row
    // regardless of date, silently showing all-time totals. Cancelled bills
    // are excluded so revenue here always reflects money actually taken.
    $sql = "SELECT
                e.EMP_ID,
                e.EMP_NAME,
                e.DESIGNATION,
                (SELECT GROUP_CONCAT(o2.OUTLET_NAME SEPARATOR ', ')
                 FROM employee_outlets eo2 JOIN outlets o2 ON eo2.OUTLET_ID = o2.OUTLET_ID
                 WHERE eo2.EMP_ID = e.EMP_ID) AS branches,
                COUNT(DISTINCT m.INVOICE_ID) as total_customers,
                COUNT(m.MAP_ID) as total_services,
                COALESCE(SUM(m.ALLOCATED_AMOUNT), 0) as total_revenue,
                COALESCE(SUM(m.ALLOCATED_DISCOUNT), 0) as total_discount,
                COALESCE(SUM(m.ALLOCATED_AMOUNT - m.ALLOCATED_DISCOUNT), 0) as net_revenue,
                COALESCE(SUM(
                    m.ALLOCATED_AMOUNT + (m.ALLOCATED_AMOUNT / NULLIF(i.TAXABLE_AMT, 0)) * i.TOTAL_TAX
                ), 0) as total_revenue_with_tax
            FROM employees e
            LEFT JOIN service_employee_map m ON e.EMP_ID = m.EMPLOYEE_ID
            LEFT JOIN invoices i ON m.INVOICE_ID = i.INVOICE_ID
                AND i.CREATED_AT BETWEEN ? AND ?
                AND i.IS_CANCELLED = 0
                $invOutletFilter
            WHERE e.IS_ACTIVE = 1 $empFilter $empOutletFilter
                AND (m.MAP_ID IS NULL OR i.INVOICE_ID IS NOT NULL)
            GROUP BY e.EMP_ID, e.EMP_NAME, e.DESIGNATION
            ORDER BY net_revenue DESC";

    $params = [$from . ' 00:00:00', $to . ' 23:59:59'];
    if ($scopeOutletId) $params[] = $scopeOutletId; // matches $invOutletFilter's ?
    if ($scopeOutletId) $params[] = $scopeOutletId; // matches $empOutletFilter's ?

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $data = $stmt->fetchAll();

    jsonOut(['success' => true, 'data' => $data]);
} catch (Exception $e) {
    jsonOut(['success' => false, 'error' => $e->getMessage()]);
}
