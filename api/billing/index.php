<?php
// /api/billing/index.php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';

$session = requireLogin();
$pdo     = getDB();
$method  = $_SERVER['REQUEST_METHOD'];

// ── GET invoice ───────────────────────────────────────────────────
if ($method === 'GET') {
    $invId = (int)($_GET['invoice_id'] ?? 0);
    $custId = (int)($_GET['customer_id'] ?? 0);
    $date   = $_GET['date'] ?? date('Y-m-d');
    $search = '%' . trim($_GET['q'] ?? '') . '%';

    if ($invId) {
        $inv = $pdo->prepare("SELECT i.*, c.FULL_NAME AS customer_name, c.MOBILE, c.EMAIL,
            o.OUTLET_NAME, o.ADDRESS AS outlet_address, o.GST_NUMBER, o.CONTACT_PHONE
            FROM invoices i
            JOIN customers c ON i.CUSTOMER_ID=c.CUSTOMER_ID
            JOIN outlets o ON i.OUTLET_ID=o.OUTLET_ID
            WHERE i.INVOICE_ID=?");
        $inv->execute([$invId]);
        $invoice = $inv->fetch();
        if (!$invoice) jsonOut(['success' => false, 'error' => 'Invoice not found'], 404);

        $items = $pdo->prepare("SELECT ii.*,
            (SELECT GROUP_CONCAT(e.EMP_NAME SEPARATOR ', ')
             FROM service_employee_map sem
             JOIN employees e ON sem.EMPLOYEE_ID = e.EMP_ID
             WHERE sem.ITEM_ID = ii.ITEM_ID) AS staff_names,
            (SELECT GROUP_CONCAT(CONCAT(sem.EMPLOYEE_ID,':',e.EMP_NAME,':',sem.SPLIT_PERCENTAGE) SEPARATOR '||')
             FROM service_employee_map sem
             JOIN employees e ON sem.EMPLOYEE_ID = e.EMP_ID
             WHERE sem.ITEM_ID = ii.ITEM_ID) AS emp_detail
            FROM invoice_items ii WHERE ii.INVOICE_ID=?");
        $items->execute([$invId]);
        $invoice['items'] = $items->fetchAll();

        $splits = $pdo->prepare("SELECT * FROM payment_splits WHERE INVOICE_ID=?");
        $splits->execute([$invId]);
        $invoice['splits'] = $splits->fetchAll();

        jsonOut(['success' => true, 'invoice' => $invoice]);
    }

    // List invoices
    $outletFilter = (!isAdminOrAbove($session) && $session['outlet_id'])
        ? " AND i.OUTLET_ID=" . (int)$session['outlet_id'] : '';

    $stmt = $pdo->prepare("
        SELECT i.INVOICE_ID, i.INVOICE_NUMBER, i.INVOICE_DATE, i.GRAND_TOTAL,
               i.PAYMENT_MODE, i.PAYMENT_STATUS,
               c.FULL_NAME AS customer_name, c.MOBILE,
               (SELECT COUNT(*) FROM invoice_items ii WHERE ii.INVOICE_ID=i.INVOICE_ID) AS item_count
        FROM invoices i
        JOIN customers c ON i.CUSTOMER_ID=c.CUSTOMER_ID
        WHERE i.INVOICE_DATE BETWEEN ? AND ?
          AND (c.FULL_NAME LIKE ? OR i.INVOICE_NUMBER LIKE ? OR c.MOBILE LIKE ?)
          $outletFilter
        ORDER BY i.INVOICE_ID DESC
        LIMIT 200
    ");
    $from = $_GET['from'] ?? $date;
    $to   = $_GET['to']   ?? $date;
    $stmt->execute([$from, $to, $search, $search, $search]);
    jsonOut(['success' => true, 'invoices' => $stmt->fetchAll()]);
}

// ── POST — create invoice ─────────────────────────────────────────
elseif ($method === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];

    $outletId   = (int)($in['outlet_id']   ?? $session['outlet_id'] ?? 0);
    $customerId = (int)($in['customer_id'] ?? 0);
    $items      = $in['items'] ?? [];     // [{service_id, service_name, qty, unit_price, discount_pct, gst_rate}]
    $payMode    = $in['payment_mode'] ?? 'cash';
    $pkgCredit  = (float)($in['package_credit'] ?? 0);
    $walletId   = (int)($in['wallet_id'] ?? 0) ?: null;
    $cashDiscount = (float)($in['cash_discount'] ?? 0);
    $upiDiscount  = (float)($in['upi_discount']  ?? 0);
    $cardCharges  = (float)($in['card_charges']  ?? 0);
    $notes        = $in['notes'] ?? '';
    $splits       = $in['splits'] ?? [];  // [{mode, amount, reference}]

    if (!$outletId || !$customerId || empty($items)) {
        jsonOut(['success' => false, 'error' => 'outlet_id, customer_id, items required'], 400);
    }

    $pdo->beginTransaction();
    try {
        // Calculate totals
        $subtotal    = 0;
        $discountAmt = 0;
        $cgstAmt     = 0;
        $sgstAmt     = 0;
        $lineItems   = [];

        foreach ($items as $it) {
            $qty        = max(1, (int)($it['qty'] ?? 1));
            $unitPrice  = (float)($it['unit_price'] ?? 0);
            $discPct    = (float)($it['discount_pct'] ?? 0);
            $gstRate    = (float)($it['gst_rate'] ?? 18);
            $serviceId  = (int)($it['service_id'] ?? 0) ?: null;
            $svcName    = $it['service_name'] ?? 'Service';
            $hsn        = $it['hsn_code'] ?? '999721';

            $lineDiscount = $unitPrice * $qty * $discPct / 100;
            $taxable      = $unitPrice * $qty - $lineDiscount;
            $cgst         = round($taxable * $gstRate / 2 / 100, 2);
            $sgst         = $cgst;
            $total        = round($taxable + $cgst + $sgst, 2);

            $subtotal    += $unitPrice * $qty;
            $discountAmt += $lineDiscount;
            $cgstAmt     += $cgst;
            $sgstAmt     += $sgst;

            $lineItems[] = compact('serviceId','svcName','hsn','qty','unitPrice','discPct','lineDiscount','taxable','gstRate','cgst','sgst','total');
        }

        // Apply payment mode discounts
        if ($payMode === 'cash' && $cashDiscount > 0) {
            $discountAmt += $cashDiscount;
        }
        if ($payMode === 'upi' && $upiDiscount > 0) {
            $discountAmt += $upiDiscount;
        }
        if ($payMode === 'card' && $cardCharges > 0) {
            $discountAmt -= $cardCharges; // card charges increase the bill
        }

        $taxableAmt = $subtotal - $discountAmt - $pkgCredit;
        if ($taxableAmt < 0) $taxableAmt = 0;
        $totalTax   = $cgstAmt + $sgstAmt;
        $grandTotal = round($taxableAmt + $totalTax + ($cardCharges > 0 ? $cardCharges : 0), 2);
        $amountPaid = !empty($splits) ? array_sum(array_column($splits, 'amount')) : $grandTotal;
        $balance    = $grandTotal - $amountPaid;

        $invNumber = nextInvoiceNumber($pdo, $outletId);
        $pdo->prepare("INSERT INTO invoices (OUTLET_ID,INVOICE_NUMBER,CUSTOMER_ID,INVOICE_DATE,
            SUBTOTAL,DISCOUNT_AMT,PACKAGE_CREDIT,TAXABLE_AMT,CGST_AMT,SGST_AMT,TOTAL_TAX,
            GRAND_TOTAL,AMOUNT_PAID,BALANCE_DUE,PAYMENT_MODE,PAYMENT_STATUS,
            CASH_DISCOUNT,UPI_DISCOUNT,CARD_CHARGES,NOTES,CREATED_BY)
            VALUES (?,?,?,CURDATE(),?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")->execute([
            $outletId, $invNumber, $customerId,
            round($subtotal, 2), round($discountAmt, 2), $pkgCredit, round($taxableAmt, 2),
            round($cgstAmt, 2), round($sgstAmt, 2), round($totalTax, 2),
            $grandTotal, $amountPaid, $balance,
            $payMode, $balance <= 0 ? 'paid' : 'partial',
            $cashDiscount, $upiDiscount, $cardCharges, $notes, $session['user_id']
        ]);
        $invoiceId = $pdo->lastInsertId();

        // Insert line items
        foreach ($lineItems as $li) {
            $pdo->prepare("INSERT INTO invoice_items (INVOICE_ID,SERVICE_ID,SERVICE_NAME,HSN_CODE,QTY,
                UNIT_PRICE,DISCOUNT_PCT,DISCOUNT_AMT,TAXABLE_AMT,GST_RATE,CGST_AMT,SGST_AMT,TOTAL_AMT)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)")->execute([
                $invoiceId, $li['serviceId'], $li['svcName'], $li['hsn'], $li['qty'],
                $li['unitPrice'], $li['discPct'], $li['lineDiscount'], $li['taxable'],
                $li['gstRate'], $li['cgst'], $li['sgst'], $li['total']
            ]);
        }

        // Payment splits
        foreach ($splits as $sp) {
            $pdo->prepare("INSERT INTO payment_splits (INVOICE_ID,PAYMENT_MODE,AMOUNT,REFERENCE,WALLET_ID)
                VALUES (?,?,?,?,?)")->execute([
                $invoiceId, $sp['mode'], (float)$sp['amount'], $sp['reference'] ?? null,
                ($sp['mode'] === 'package' && $walletId) ? $walletId : null
            ]);
        }

        // Deduct from package wallet
        if ($pkgCredit > 0 && $walletId) {
            $pdo->prepare("UPDATE customer_packages SET USED_VALUE=USED_VALUE+?
                WHERE WALLET_ID=? AND STATUS='active'")->execute([$pkgCredit, $walletId]);
            // Auto-expire if exhausted
            $pdo->prepare("UPDATE customer_packages SET STATUS='exhausted'
                WHERE WALLET_ID=? AND REMAINING_VALUE<=0")->execute([$walletId]);
        }

        // Update customer totals
        $pdo->prepare("UPDATE customers SET TOTAL_VISITS=TOTAL_VISITS+1, TOTAL_SPENT=TOTAL_SPENT+?, UPDATED_AT=NOW()
            WHERE CUSTOMER_ID=?")->execute([$grandTotal, $customerId]);

        $pdo->commit();
        auditLog($pdo, $session, 'invoice_create', 'invoices', $invoiceId, [], ['INVOICE_NUMBER' => $invNumber]);

        jsonOut([
            'success'        => true,
            'invoice_id'     => $invoiceId,
            'invoice_number' => $invNumber,
            'grand_total'    => $grandTotal,
            'message'        => "Invoice $invNumber created"
        ]);
    } catch (Throwable $e) {
        $pdo->rollBack();
        jsonOut(['success' => false, 'error' => $e->getMessage()], 500);
    }
}

else { jsonOut(['success' => false, 'error' => 'Method not allowed'], 405); }
