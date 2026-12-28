<?php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';
$pdo = getDB();
$session = requireLogin();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $from = $_GET['from'] ?? date('Y-m-d');
    $to   = $_GET['to'] ?? date('Y-m-d');
    $catId = (int)($_GET['category_id'] ?? 0);
    $outletId = (int)($_GET['outlet_id'] ?? $session['outlet_id']);

    $where = " e.EXPENSE_DATE BETWEEN ? AND ? ";
    $params = [$from, $to];

    if ($catId) {
        $where .= " AND e.CATEGORY_ID = ? ";
        $params[] = $catId;
    }
    if ($outletId && !isAdminOrAbove($session)) {
        $where .= " AND e.OUTLET_ID = ? ";
        $params[] = $outletId;
    }

    $stmt = $pdo->prepare("SELECT e.*, c.NAME as CATEGORY_NAME, o.OUTLET_NAME 
                            FROM expenses e 
                            JOIN expense_categories c ON e.CATEGORY_ID = c.ID 
                            JOIN outlets o ON e.OUTLET_ID = o.OUTLET_ID
                            WHERE $where ORDER BY e.EXPENSE_DATE DESC, e.ID DESC");
    $stmt->execute($params);
    $expenses = $stmt->fetchAll();

    // Get Categories for filter/form
    $categories = $pdo->query("SELECT * FROM expense_categories ORDER BY NAME ASC")->fetchAll();

    jsonOut(['success' => true, 'expenses' => $expenses, 'categories' => $categories]);
}

elseif ($method === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true);
    if (!$in) jsonOut(['success' => false, 'error' => 'No data']);

    try {
        $id = (int)($in['id'] ?? 0);
        $fields = [
            'CATEGORY_ID' => (int)$in['category_id'],
            'OUTLET_ID'   => (int)($in['outlet_id'] ?? $session['outlet_id']),
            'AMOUNT'      => (float)$in['amount'],
            'PAYMENT_MODE'=> $in['payment_mode'] ?? 'cash',
            'DESCRIPTION' => $in['description'] ?? '',
            'EXPENSE_DATE'=> $in['expense_date'] ?? date('Y-m-d'),
            'CREATED_BY'  => $session['user_id']
        ];

        if ($id) {
            $sets = implode(', ', array_map(fn($k) => "$k=?", array_keys($fields)));
            $stmt = $pdo->prepare("UPDATE expenses SET $sets WHERE ID = ?");
            $stmt->execute([...array_values($fields), $id]);
        } else {
            $cols = implode(', ', array_keys($fields));
            $phs  = implode(', ', array_fill(0, count($fields), '?'));
            $stmt = $pdo->prepare("INSERT INTO expenses ($cols) VALUES ($phs)");
            $stmt->execute(array_values($fields));
        }

        jsonOut(['success' => true, 'message' => 'Expense saved']);
    } catch (Exception $e) {
        jsonOut(['success' => false, 'error' => $e->getMessage()]);
    }
}

elseif ($method === 'DELETE') {
    $in = json_decode(file_get_contents('php://input'), true);
    $id = (int)($in['id'] ?? 0);
    if (!$id) jsonOut(['success' => false, 'error' => 'ID required']);
    
    $pdo->prepare("DELETE FROM expenses WHERE ID = ?")->execute([$id]);
    jsonOut(['success' => true, 'message' => 'Expense deleted']);
}
