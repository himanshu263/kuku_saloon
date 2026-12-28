<?php
// /api/purchases/index.php
// GET  ?purchase_id=      -> single purchase with line items
// GET  ?supplier_id=&status=&from=&to= -> filtered list
// POST { supplier_id, outlet_id, purchase_date, invoice_ref, notes, items[], amount_paid }
//      -> creates the purchase, increases inventory QUANTITY (and UNIT_COST)
//         per item, and logs each line into stock_transactions as TRANS_TYPE='purchase'.
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';
$session = requireLogin();
$pdo     = getDB();
$method  = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $purchaseId = (int)($_GET['purchase_id'] ?? 0);

    $outletFilter = (!isAdminOrAbove($session) && $session['outlet_id'])
        ? " AND p.OUTLET_ID = " . (int)$session['outlet_id'] . " " : '';

    if ($purchaseId) {
        $stmt = $pdo->prepare("
            SELECT p.*, s.SUPPLIER_NAME, s.PHONE AS supplier_phone, o.OUTLET_NAME, u.FULL_NAME AS created_by_name
            FROM purchases p
            JOIN suppliers s ON p.SUPPLIER_ID = s.SUPPLIER_ID
            JOIN outlets o ON p.OUTLET_ID = o.OUTLET_ID
            LEFT JOIN users u ON p.CREATED_BY = u.USER_ID
            WHERE p.PURCHASE_ID = ? $outletFilter
        ");
        $stmt->execute([$purchaseId]);
        $purchase = $stmt->fetch();
        if (!$purchase) jsonOut(['success' => false, 'error' => 'Purchase not found'], 404);

        $items = $pdo->prepare("SELECT * FROM purchase_items WHERE PURCHASE_ID = ?");
        $items->execute([$purchaseId]);
        $purchase['items'] = $items->fetchAll();

        jsonOut(['success' => true, 'purchase' => $purchase]);
    }

    $where  = ['1=1'];
    $params = [];
    if ($outletFilter) $where[] = "p.OUTLET_ID = " . (int)$session['outlet_id'];
    elseif (!empty($_GET['outlet_id'])) { $where[] = 'p.OUTLET_ID = ?'; $params[] = (int)$_GET['outlet_id']; }
    if (!empty($_GET['supplier_id'])) { $where[] = 'p.SUPPLIER_ID = ?'; $params[] = (int)$_GET['supplier_id']; }
    if (!empty($_GET['status']))      { $where[] = 'p.PAYMENT_STATUS = ?'; $params[] = $_GET['status']; }
    if (!empty($_GET['from']) && !empty($_GET['to'])) {
        $where[] = 'p.PURCHASE_DATE BETWEEN ? AND ?';
        $params[] = $_GET['from']; $params[] = $_GET['to'];
    }

    $stmt = $pdo->prepare("
        SELECT p.PURCHASE_ID, p.PURCHASE_NUMBER, p.PURCHASE_DATE, p.GRAND_TOTAL, p.AMOUNT_PAID, p.BALANCE_DUE, p.PAYMENT_STATUS,
               s.SUPPLIER_NAME, o.OUTLET_NAME,
               (SELECT COUNT(*) FROM purchase_items pi WHERE pi.PURCHASE_ID = p.PURCHASE_ID) AS item_count
        FROM purchases p
        JOIN suppliers s ON p.SUPPLIER_ID = s.SUPPLIER_ID
        JOIN outlets o ON p.OUTLET_ID = o.OUTLET_ID
        WHERE " . implode(' AND ', $where) . "
        ORDER BY p.PURCHASE_ID DESC
        LIMIT 500
    ");
    $stmt->execute($params);
    jsonOut(['success' => true, 'purchases' => $stmt->fetchAll()]);
}

elseif ($method === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];

    $supplierId = (int)($in['supplier_id'] ?? 0);
    $outletId   = (int)($in['outlet_id'] ?? $session['outlet_id'] ?? 0);
    $items      = $in['items'] ?? [];
    $amountPaid = (float)($in['amount_paid'] ?? 0);

    if (!$supplierId || !$outletId || empty($items)) {
        jsonOut(['success' => false, 'error' => 'Supplier, outlet and at least one item are required'], 400);
    }
    if (!isAdminOrAbove($session) && $session['outlet_id'] && $outletId !== (int)$session['outlet_id']) {
        jsonOut(['success' => false, 'error' => 'Access denied for this outlet'], 403);
    }

    $purchaseDate = $in['purchase_date'] ?? date('Y-m-d');
    $today = date('Y-m-d');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $purchaseDate) || $purchaseDate > $today) $purchaseDate = $today;

    try {
        $pdo->beginTransaction();

        // Purchases are always GST-exclusive (a supplier invoice adds GST on
        // top of cost) — independent of the salon's own sales tax_mode, which
        // only governs how services/products are priced to customers.
        $subTotal = 0; $taxableAmt = 0; $cgstAmt = 0; $sgstAmt = 0;
        $lineData = [];

        foreach ($items as $it) {
            $itemId   = (int)($it['item_id'] ?? 0);
            $qty      = (float)($it['qty'] ?? 0);
            $unitCost = (float)($it['unit_cost'] ?? 0);
            $gstRate  = (float)($it['gst_rate'] ?? 0);
            if (!$itemId || $qty <= 0) continue;

            $lineTaxable = round($qty * $unitCost, 2);
            $lineTax     = round($lineTaxable * $gstRate / 100, 2);
            $lineCgst    = round($lineTax / 2, 2);
            $lineSgst    = round($lineTax / 2, 2);
            $lineTotal   = round($lineTaxable + $lineTax, 2);

            $subTotal   += $lineTaxable;
            $taxableAmt += $lineTaxable;
            $cgstAmt    += $lineCgst;
            $sgstAmt    += $lineSgst;

            $lineData[] = [
                'item_id' => $itemId, 'name' => $it['name'] ?? '', 'hsn' => $it['hsn'] ?? null,
                'qty' => $qty, 'unit_cost' => $unitCost, 'gst_rate' => $gstRate,
                'taxable' => $lineTaxable, 'cgst' => $lineCgst, 'sgst' => $lineSgst, 'total' => $lineTotal
            ];
        }

        if (!$lineData) { $pdo->rollBack(); jsonOut(['success' => false, 'error' => 'No valid items'], 400); }

        $totalTax   = $cgstAmt + $sgstAmt;
        $grandTotal = round($subTotal + $totalTax, 2);
        $balanceDue = max(0, round($grandTotal - $amountPaid, 2));
        $payStatus  = $balanceDue <= 0.01 ? 'paid' : ($amountPaid > 0 ? 'partial' : 'unpaid');

        $purchaseNumber = nextPurchaseNumber($pdo, $outletId);

        $pdo->prepare("INSERT INTO purchases (PURCHASE_NUMBER, SUPPLIER_ID, OUTLET_ID, PURCHASE_DATE, INVOICE_REF, SUBTOTAL, TAXABLE_AMT, CGST_AMT, SGST_AMT, TOTAL_TAX, GRAND_TOTAL, AMOUNT_PAID, BALANCE_DUE, PAYMENT_STATUS, NOTES, CREATED_BY)
                       VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
            ->execute([$purchaseNumber, $supplierId, $outletId, $purchaseDate, $in['invoice_ref'] ?? null,
                       $subTotal, $taxableAmt, $cgstAmt, $sgstAmt, $totalTax, $grandTotal, $amountPaid, $balanceDue, $payStatus, $in['notes'] ?? null, $session['user_id']]);
        $purchaseId = $pdo->lastInsertId();

        $stmtItem = $pdo->prepare("INSERT INTO purchase_items (PURCHASE_ID, ITEM_ID, ITEM_NAME, HSN_CODE, QTY, UNIT_COST, GST_RATE, TAXABLE_AMT, CGST_AMT, SGST_AMT, TOTAL_AMT)
                                   VALUES (?,?,?,?,?,?,?,?,?,?,?)");
        $stmtStock = $pdo->prepare("UPDATE inventory_items SET QUANTITY = QUANTITY + ?, UNIT_COST = ? WHERE ITEM_ID = ?");
        $stmtTrans = $pdo->prepare("INSERT INTO stock_transactions (PRODUCT_ID, TRANS_TYPE, QTY, REFERENCE, CREATED_BY) VALUES (?, 'purchase', ?, ?, ?)");

        foreach ($lineData as $l) {
            $stmtItem->execute([$purchaseId, $l['item_id'], $l['name'], $l['hsn'], $l['qty'], $l['unit_cost'], $l['gst_rate'], $l['taxable'], $l['cgst'], $l['sgst'], $l['total']]);
            $stmtStock->execute([$l['qty'], $l['unit_cost'], $l['item_id']]);
            $stmtTrans->execute([$l['item_id'], $l['qty'], $purchaseNumber, $session['user_id']]);
        }

        auditLog($pdo, $session, 'purchase_create', 'purchases', $purchaseId, [], ['supplier_id' => $supplierId, 'grand_total' => $grandTotal]);
        $pdo->commit();

        jsonOut(['success' => true, 'purchase_id' => $purchaseId, 'purchase_number' => $purchaseNumber, 'grand_total' => $grandTotal]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        jsonOut(['success' => false, 'error' => $e->getMessage()], 500);
    }
}

else { jsonOut(['success' => false, 'error' => 'Method not allowed'], 405); }
