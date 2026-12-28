<?php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';

$session = requireLogin('owner');
$pdo = getDB();

$data  = json_decode(file_get_contents('php://input'), true) ?? [];
$invId = (int)($data['invoice_id'] ?? 0);
$items = $data['items'] ?? [];

if (!$invId || empty($items)) {
    jsonOut(['success' => false, 'error' => 'Invoice and at least one item are required'], 400);
}

try {
    $inv = $pdo->prepare("SELECT * FROM invoices WHERE INVOICE_ID = ?");
    $inv->execute([$invId]);
    $invoice = $inv->fetch();
    if (!$invoice) jsonOut(['success' => false, 'error' => 'Invoice not found'], 404);
    if ((int)$invoice['IS_CANCELLED'] === 1) jsonOut(['success' => false, 'error' => 'Cannot edit items on a cancelled bill'], 400);
    if ($invoice['PAYMENT_MODE'] === 'package') {
        jsonOut(['success' => false, 'error' => 'Cannot edit items on a package-paid bill — the package wallet balance would need manual reconciliation'], 400);
    }

    $oid = (int)$invoice['OUTLET_ID'];

    $gstScheme     = $pdo->prepare("SELECT GST_SCHEME FROM outlets WHERE OUTLET_ID=?");
    $gstScheme->execute([$oid]);
    $isComposition = ($gstScheme->fetchColumn() === 'composition');

    $taxModeSetting = $pdo->query("SELECT SETTING_VALUE FROM system_settings WHERE SETTING_KEY='tax_mode'")->fetchColumn();
    $taxInclusive   = ($taxModeSetting !== 'exclusive');

    $extraDisc       = isset($data['extra_discount']) ? (float)$data['extra_discount'] : (float)$invoice['DISCOUNT_AMT'];
    $discountRemarks = isset($data['discount_remarks']) ? trim($data['discount_remarks']) : (string)$invoice['discount_remarks'];

    $pdo->beginTransaction();

    // Snapshot the items being replaced — both to restore inventory and to
    // keep a readable audit trail of exactly what was removed/changed.
    $oldItemsFull = $pdo->prepare("SELECT item_type, SERVICE_NAME, QTY, UNIT_PRICE, PRODUCT_ID FROM invoice_items WHERE INVOICE_ID = ?");
    $oldItemsFull->execute([$invId]);
    $oldItemsFull = $oldItemsFull->fetchAll();

    foreach ($oldItemsFull as $oi) {
        if ($oi['item_type'] === 'product' && $oi['PRODUCT_ID']) {
            $pdo->prepare("UPDATE inventory_items SET QUANTITY = QUANTITY + ? WHERE ITEM_ID = ?")
                ->execute([$oi['QTY'], $oi['PRODUCT_ID']]);
        }
    }

    // Reuse the existing feedback token (if any) so an already-shared feedback
    // link keeps working; only generate a new one if this invoice never had one.
    $feedbackToken = $pdo->prepare("SELECT TOKEN FROM feedback WHERE INVOICE_ID = ? LIMIT 1");
    $feedbackToken->execute([$invId]);
    $feedbackToken = $feedbackToken->fetchColumn() ?: bin2hex(random_bytes(16));

    $pdo->prepare("DELETE FROM feedback WHERE INVOICE_ID = ?")->execute([$invId]);
    $pdo->prepare("DELETE FROM service_employee_map WHERE INVOICE_ID = ?")->execute([$invId]);
    $pdo->prepare("DELETE FROM invoice_items WHERE INVOICE_ID = ?")->execute([$invId]);

    // ── Recompute totals (mirrors save_invoice.php) ──
    $taxableSvc = 0; $taxSvc = 0;
    $taxableProd = 0; $taxProd = 0;

    foreach ($items as $it) {
        $lineAmt = $it['qty'] * $it['rate'];
        if ($isComposition) {
            $lineTaxable = $lineAmt;
            $lineTax     = 0;
        } elseif ($taxInclusive) {
            $lineTaxable = round($lineAmt / (1 + $it['gst_rate'] / 100), 4);
            $lineTax     = round($lineAmt - $lineTaxable, 4);
        } else {
            $lineTaxable = $lineAmt;
            $lineTax     = round($lineAmt * ($it['gst_rate'] / 100), 4);
        }

        if ($it['type'] === 'service') { $taxableSvc += $lineTaxable; $taxSvc += $lineTax; }
        else { $taxableProd += $lineTaxable; $taxProd += $lineTax; }
    }

    $totalTaxable = $taxableSvc + $taxableProd;
    $totalTax     = $taxSvc + $taxProd;
    $subTotal     = $totalTaxable + $totalTax;
    $grandTotal   = $subTotal - $extraDisc;

    if ($isComposition) {
        $invTaxableAmt = $grandTotal;
        $invCgst       = round($grandTotal * 0.03, 2);
        $invSgst       = round($grandTotal * 0.03, 2);
        $invTotalTax   = $invCgst + $invSgst;
    } else {
        $invTaxableAmt = $totalTaxable;
        $invCgst       = $totalTax / 2;
        $invSgst       = $totalTax / 2;
        $invTotalTax   = $totalTax;
    }

    // Payment mode/amount untouched — only the balance is re-derived against
    // the (possibly changed) grand total. Credit bills stay fully unpaid.
    $amountPaid = ($invoice['PAYMENT_MODE'] === 'credit') ? 0 : (float)$invoice['AMOUNT_PAID'];
    $balanceDue = max(0, round($grandTotal - $amountPaid, 2));
    if ($invoice['PAYMENT_MODE'] === 'credit') {
        $balanceDue = $grandTotal;
        $payStatus  = 'unpaid';
    } else {
        $payStatus = $balanceDue > 0.01 ? 'partial' : 'paid';
    }

    $pdo->prepare("UPDATE invoices SET SUBTOTAL=?, DISCOUNT_AMT=?, discount_remarks=?, TAXABLE_AMT=?, CGST_AMT=?, SGST_AMT=?, TOTAL_TAX=?, GRAND_TOTAL=?, AMOUNT_PAID=?, BALANCE_DUE=?, PAYMENT_STATUS=? WHERE INVOICE_ID=?")
        ->execute([$subTotal, $extraDisc, $discountRemarks, $invTaxableAmt, $invCgst, $invSgst, $invTotalTax, $grandTotal, $amountPaid, $balanceDue, $payStatus, $invId]);

    // ── Re-insert items (mirrors save_invoice.php) ──
    $stmtItem     = $pdo->prepare("INSERT INTO invoice_items (INVOICE_ID, item_type, SERVICE_ID, PRODUCT_ID, SERVICE_NAME, QTY, UNIT_PRICE, ORIGINAL_RATE, GST_RATE, TAXABLE_AMT, CGST_AMT, SGST_AMT, TOTAL_AMT)
                                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmtEmpMap   = $pdo->prepare("INSERT INTO service_employee_map (INVOICE_ID, ITEM_ID, EMPLOYEE_ID, SPLIT_PERCENTAGE, ALLOCATED_AMOUNT, ALLOCATED_DISCOUNT) VALUES (?, ?, ?, ?, ?, ?)");
    $stmtFeedback = $pdo->prepare("INSERT INTO feedback (TOKEN, INVOICE_ID, INVOICE_ITEM_ID, CUSTOMER_ID, OUTLET_ID, SERVICE_ID, SERVICE_NAME, THERAPIST_ID) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");

    foreach ($items as $it) {
        $lineAmt = $it['qty'] * $it['rate'];
        if ($isComposition) {
            $lineTaxable = $lineAmt; $lineTax = 0; $lineTotal = $lineAmt;
        } elseif ($taxInclusive) {
            $lineTaxable = round($lineAmt / (1 + $it['gst_rate'] / 100), 2);
            $lineTax     = round($lineAmt - $lineTaxable, 2);
            $lineTotal   = $lineAmt;
        } else {
            $lineTaxable = $lineAmt;
            $lineTax     = round($lineAmt * ($it['gst_rate'] / 100), 2);
            $lineTotal   = $lineAmt + $lineTax;
        }

        $cgst = round($lineTax / 2, 2);
        $sgst = round($lineTax / 2, 2);

        $type = $it['type'];
        $sid  = ($type === 'service') ? $it['id'] : null;
        $pid  = ($type === 'product') ? $it['id'] : null;

        $originalRate = isset($it['original_rate']) ? (float)$it['original_rate'] : null;
        if ($originalRate !== null && abs($originalRate - (float)$it['rate']) < 0.005) $originalRate = null;

        $stmtItem->execute([
            $invId, $type, $sid, $pid, $it['name'], $it['qty'], $it['rate'], $originalRate, $it['gst_rate'], $lineTaxable, $cgst, $sgst, $lineTotal
        ]);
        $lineItemId = $pdo->lastInsertId();

        if ($type === 'service' && !empty($it['employees'])) {
            $lineShareOfDiscount = ($totalTaxable > 0) ? (($lineTaxable / $totalTaxable) * $extraDisc) : 0;
            foreach ($it['employees'] as $emp) {
                $eId = (int)$emp['id'];
                $pct = (float)$emp['percent'];
                $empAllocatedAmt  = ($lineTaxable * $pct) / 100;
                $empAllocatedDisc = ($lineShareOfDiscount * $pct) / 100;
                $stmtEmpMap->execute([$invId, $lineItemId, $eId, $pct, $empAllocatedAmt, $empAllocatedDisc]);
            }
        }

        if ($type === 'service') {
            $primaryEmpId = !empty($it['employees']) ? (int)$it['employees'][0]['id'] : null;
            $stmtFeedback->execute([$feedbackToken, $invId, $lineItemId, $invoice['CUSTOMER_ID'], $oid, $sid, $it['name'], $primaryEmpId]);
        }

        if ($type === 'product') {
            $pdo->prepare("UPDATE inventory_items SET QUANTITY = QUANTITY - ? WHERE ITEM_ID = ?")
                ->execute([$it['qty'], $pid]);
        }
    }

    // Adjust customer's running totals by the difference the edit made.
    $spendDelta = $grandTotal - (float)$invoice['GRAND_TOTAL'];
    if (abs($spendDelta) > 0.001) {
        $loyaltyRate  = (float)$pdo->query("SELECT SETTING_VALUE FROM system_settings WHERE SETTING_KEY='loyalty_points_per_100'")->fetchColumn() ?: 1;
        $pointsDelta  = floor(($spendDelta / 100) * $loyaltyRate);
        $pdo->prepare("UPDATE customers SET TOTAL_SPENT = TOTAL_SPENT + ?, LOYALTY_POINTS = GREATEST(0, LOYALTY_POINTS + ?), UPDATED_AT = NOW() WHERE CUSTOMER_ID = ?")
            ->execute([$spendDelta, $pointsDelta, $invoice['CUSTOMER_ID']]);
    }

    $oldSummary = ['grand_total' => (float)$invoice['GRAND_TOTAL'], 'items' => array_map(
        fn($oi) => "{$oi['SERVICE_NAME']} x{$oi['QTY']} @₹{$oi['UNIT_PRICE']}", $oldItemsFull
    )];
    $newSummary = ['grand_total' => $grandTotal, 'items' => array_map(
        fn($it) => "{$it['name']} x{$it['qty']} @₹{$it['rate']}", $items
    )];
    auditLog($pdo, $session, 'invoice_edit_items', 'invoices', $invId, $oldSummary, $newSummary);
    $pdo->commit();

    jsonOut(['success' => true, 'grand_total' => $grandTotal, 'balance_due' => $balanceDue]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    jsonOut(['success' => false, 'error' => $e->getMessage()], 500);
}
