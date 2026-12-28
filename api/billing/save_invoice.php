<?php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';
$session = requireLogin();
$pdo = getDB();

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!$data || empty($data['items'])) {
    jsonOut(['success' => false, 'error' => 'Invalid data'], 400);
}

try {
    $pdo->beginTransaction();

    $cid      = (int)$data['customer_id'];
    $oid      = (int)$data['outlet_id'];
    $payMode  = $data['payment_mode'];

    // GST Composition Scheme: composition dealers cannot charge GST on the
    // customer's bill — the 6% (3% CGST + 3% SGST) is an internal liability
    // computed on the final sale value, tracked only for reporting.
    $gstScheme     = $pdo->prepare("SELECT GST_SCHEME FROM outlets WHERE OUTLET_ID=?");
    $gstScheme->execute([$oid]);
    $isComposition = ($gstScheme->fetchColumn() === 'composition');
    $extraDisc = (float)$data['extra_discount'];
    $received = (float)$data['received'];
    $approvalCode = trim((string)($data['approval_code'] ?? $data['reference_no'] ?? ''));
    $discountRemarks = trim($data['discount_remarks'] ?? '');
    $splitPayments = is_array($data['split_payments'] ?? null) ? $data['split_payments'] : [];
    $invNotes = trim((string)($data['notes'] ?? ''));

    // Bill date: defaults to today, but a cashier catching up on a missed
    // day's billing can backdate it. Never allowed into the future.
    $invoiceDate = trim($data['invoice_date'] ?? '');
    $today = date('Y-m-d');
    if (!$invoiceDate || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $invoiceDate) || $invoiceDate > $today) {
        $invoiceDate = $today;
    }

    if ($payMode === 'discount_card' && !$approvalCode) {
        jsonOut(['success' => false, 'error' => 'Approval code is required for Discount Card payment'], 400);
    }

    // For split: sum non-pending rows; store short summary in APPROVAL_CODE (varchar(40))
    // and insert structured rows into payment_splits (with per-row REFERENCE).
    if ($payMode === 'split' && !empty($splitPayments)) {
        $nonPending = array_filter($splitPayments, fn($r) => ($r['mode'] ?? '') !== 'pending' && (float)($r['amount'] ?? 0) > 0);
        $received = array_sum(array_map(fn($r) => (float)($r['amount'] ?? 0), $nonPending));
        $modeSummary = implode('+', array_unique(array_map(fn($r) => (string)($r['mode'] ?? ''), $nonPending)));
        $approvalCode = substr('SPLIT:' . $modeSummary, 0, 40);
        $noteParts = [];
        foreach ($splitPayments as $sp) {
            $m = (string)($sp['mode'] ?? 'cash');
            $a = round((float)($sp['amount'] ?? 0), 2);
            $ref = trim((string)($sp['reference'] ?? $sp['ref'] ?? ''));
            if ($a <= 0 && $m !== 'pending') continue;
            $noteParts[] = strtoupper($m) . ' ₹' . number_format($a, 2, '.', '') . ($ref !== '' ? " (Ref: $ref)" : '');
        }
        if ($noteParts) {
            $invNotes = trim(($invNotes ? $invNotes . ' | ' : '') . 'Split: ' . implode(', ', $noteParts));
        }
    } else {
        $approvalCode = substr($approvalCode, 0, 40);
    }

    // Read tax mode from settings
    $taxModeSetting = $pdo->query("SELECT SETTING_VALUE FROM system_settings WHERE SETTING_KEY='tax_mode'")->fetchColumn();
    $taxInclusive   = ($taxModeSetting !== 'exclusive');

    // Calculate totals server-side
    $taxableSvc = 0; $taxSvc = 0;
    $taxableProd = 0; $taxProd = 0;

    foreach ($data['items'] as $it) {
        $lineAmt = $it['qty'] * $it['rate'];
        if ($isComposition) {
            // No GST on the customer's price — the full line amount is the
            // taxable turnover, liability is computed at invoice level below.
            $lineTaxable = $lineAmt;
            $lineTax     = 0;
        } elseif ($taxInclusive) {
            // Price already includes GST — back-calculate base
            $lineTaxable = round($lineAmt / (1 + $it['gst_rate'] / 100), 4);
            $lineTax     = round($lineAmt - $lineTaxable, 4);
        } else {
            $lineTaxable = $lineAmt;
            $lineTax     = round($lineAmt * ($it['gst_rate'] / 100), 4);
        }

        if ($it['type'] === 'service') {
            $taxableSvc += $lineTaxable;
            $taxSvc     += $lineTax;
        } else {
            $taxableProd += $lineTaxable;
            $taxProd     += $lineTax;
        }
    }

    $totalTaxable = $taxableSvc + $taxableProd;
    $totalTax     = $taxSvc + $taxProd;

    if ($taxInclusive) {
        $subTotal   = $totalTaxable + $totalTax; // = sum of qty*rate
        $grandTotal = $subTotal - $extraDisc;
    } else {
        $subTotal   = $totalTaxable + $totalTax;
        $grandTotal = $subTotal - $extraDisc;
    }

    // Split Logic for Package
    $pkgShareOfDisc = ($subTotal > 0) ? ($extraDisc * (($taxableSvc + $taxSvc) / $subTotal)) : 0;
    $serviceGrand   = ($taxableSvc + $taxSvc) - $pkgShareOfDisc;
    $productGrand   = $grandTotal - $serviceGrand;

    $pkgDeduct = ($payMode === 'package') ? $serviceGrand : 0;
    $cashNeeded = $grandTotal - $pkgDeduct;

    // Generate Invoice Number (per-outlet, per-financial-year serial)
    $invNo = nextInvoiceNumber($pdo, $oid);

    $balanceDue = max(0, round($grandTotal - $received, 2));
    if ($payMode === 'credit') {
        $payStatus  = 'unpaid';
        $balanceDue = $grandTotal;
        $received   = 0;
    } elseif ($payMode === 'split' && $balanceDue > 0.01) {
        $payStatus = 'partial';
    } else {
        $payStatus  = 'paid';
        $balanceDue = 0;
    }

    // Insert Invoice
    // Composition liability is 6% (3% CGST + 3% SGST) of the final sale value
    // (post all discounts) — it is never added to what the customer pays.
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

    $sql = "INSERT INTO invoices (INVOICE_NUMBER, CUSTOMER_ID, OUTLET_ID, INVOICE_DATE, SUBTOTAL, DISCOUNT_AMT, discount_remarks, TAXABLE_AMT, CGST_AMT, SGST_AMT, IGST_AMT, TOTAL_TAX, GRAND_TOTAL, PAYMENT_MODE, APPROVAL_CODE, PAYMENT_STATUS, AMOUNT_PAID, BALANCE_DUE, GST_SCHEME, NOTES, CREATED_BY)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $invNo, $cid, $oid, $invoiceDate, $subTotal, $extraDisc, $discountRemarks, $invTaxableAmt,
        $invCgst, $invSgst, 0, $invTotalTax,
        $grandTotal, $payMode, ($approvalCode ?: null), $payStatus, $received, $balanceDue,
        ($isComposition ? 'composition' : 'regular'), ($invNotes ?: null), $session['user_id']
    ]);
    $invoiceId = $pdo->lastInsertId();

    // Persist structured split payment rows (including per-row UPI/Card Reference No)
    if ($payMode === 'split' && !empty($splitPayments)) {
        $spStmt = $pdo->prepare("INSERT INTO payment_splits (INVOICE_ID, PAYMENT_MODE, AMOUNT, REFERENCE) VALUES (?, ?, ?, ?)");
        foreach ($splitPayments as $sp) {
            $m = strtolower(trim((string)($sp['mode'] ?? '')));
            $amt = round((float)($sp['amount'] ?? 0), 2);
            if ($amt <= 0 || !in_array($m, ['cash', 'upi', 'card', 'package'], true)) continue;
            $ref = substr(trim((string)($sp['reference'] ?? $sp['ref'] ?? '')), 0, 60);
            $spStmt->execute([$invoiceId, $m, $amt, ($ref !== '' ? $ref : null)]);
        }
    }

    // Insert Items
    $stmtItem = $pdo->prepare("INSERT INTO invoice_items (INVOICE_ID, ITEM_TYPE, SERVICE_ID, PRODUCT_ID, SERVICE_NAME, QTY, UNIT_PRICE, ORIGINAL_RATE, GST_RATE, TAXABLE_AMT, CGST_AMT, SGST_AMT, TOTAL_AMT)
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    $stmtEmpMap = $pdo->prepare("INSERT INTO service_employee_map (INVOICE_ID, ITEM_ID, EMPLOYEE_ID, SPLIT_PERCENTAGE, ALLOCATED_AMOUNT, ALLOCATED_DISCOUNT) VALUES (?, ?, ?, ?, ?, ?)");
    $stmtFeedback = $pdo->prepare("INSERT INTO feedback (TOKEN, INVOICE_ID, INVOICE_ITEM_ID, CUSTOMER_ID, OUTLET_ID, SERVICE_ID, SERVICE_NAME, THERAPIST_ID) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $feedbackToken = bin2hex(random_bytes(16));

    foreach ($data['items'] as $it) {
        $lineAmt = $it['qty'] * $it['rate'];
        if ($isComposition) {
            // No per-item GST for composition bills — liability is tracked
            // only at invoice level, so existing item-level GST/HSN reports
            // (which sum invoice_items) stay composition-free automatically.
            $lineTaxable = $lineAmt;
            $lineTax     = 0;
            $lineTotal   = $lineAmt;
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

        $type      = $it['type'];
        $sid       = ($type === 'service') ? $it['id'] : null;
        $pid       = ($type === 'product') ? $it['id'] : null;

        // Original rate = the service/product's normal price before any at-checkout
        // override; NULL if the item never carried one (older clients, or rate untouched).
        $originalRate = isset($it['original_rate']) ? (float)$it['original_rate'] : null;
        if ($originalRate !== null && abs($originalRate - (float)$it['rate']) < 0.005) $originalRate = null;

        $stmtItem->execute([
            $invoiceId, $type, $sid, $pid, $it['name'], $it['qty'], $it['rate'], $originalRate, $it['gst_rate'], $lineTaxable, $cgst, $sgst, $lineTotal
        ]);
        $lineItemId = $pdo->lastInsertId();

        $lineShareOfDiscount = ($totalTaxable > 0) ? (($lineTaxable / $totalTaxable) * $extraDisc) : 0;

        if ($type === 'service' && !empty($it['employees'])) {
            foreach ($it['employees'] as $emp) {
                $eId = (int)$emp['id'];
                $pct = (float)$emp['percent'];
                $empAllocatedAmt = ($lineTaxable * $pct) / 100;
                $empAllocatedDisc = ($lineShareOfDiscount * $pct) / 100;
                $stmtEmpMap->execute([$invoiceId, $lineItemId, $eId, $pct, $empAllocatedAmt, $empAllocatedDisc]);
            }
        }

        if ($type === 'service') {
            $primaryEmpId = !empty($it['employees']) ? (int)$it['employees'][0]['id'] : null;
            $stmtFeedback->execute([$feedbackToken, $invoiceId, $lineItemId, $cid, $oid, $sid, $it['name'], $primaryEmpId]);
        }

        if ($type === 'product') {
            $pdo->prepare("UPDATE inventory_items SET QUANTITY = QUANTITY - ? WHERE ITEM_ID = ?")
                ->execute([$it['qty'], $pid]);
        }
    }

    // Update Customer Stats & Loyalty
    $loyaltyRate = (float)$pdo->query("SELECT SETTING_VALUE FROM system_settings WHERE SETTING_KEY='loyalty_points_per_100'")->fetchColumn() ?: 1;
    $earnedPoints = floor(($grandTotal / 100) * $loyaltyRate);

    $pdo->prepare("UPDATE customers SET 
                    TOTAL_SPENT = TOTAL_SPENT + ?, 
                    TOTAL_VISITS = TOTAL_VISITS + 1,
                    LOYALTY_POINTS = LOYALTY_POINTS + ?,
                    UPDATED_AT = NOW() 
                    WHERE CUSTOMER_ID = ?")
        ->execute([$grandTotal, $earnedPoints, $cid]);

    $pkgInfo = null;
    if ($payMode === 'package') {
        $cpId = (int)($data['customer_package_id'] ?? 0);
        if ($cpId > 0 && $pkgDeduct > 0) {
            $stmt = $pdo->prepare("SELECT remaining_balance FROM customer_packages WHERE id = ? AND status = 'active' FOR UPDATE");
            $stmt->execute([$cpId]);
            $cp = $stmt->fetch();
            
            if (!$cp) throw new Exception("Active customer package not found.");
            if ($cp['remaining_balance'] < $pkgDeduct) throw new Exception("Insufficient package balance. Available: ₹" . (float)$cp['remaining_balance'] . " but Service portion is ₹" . $pkgDeduct);

            $oldBal = (float)$cp['remaining_balance'];
            $newBal = $oldBal - $pkgDeduct;

            $pdo->prepare("UPDATE customer_packages SET remaining_balance = ? WHERE id = ?")->execute([$newBal, $cpId]);
            $pdo->prepare("INSERT INTO package_transactions (customer_package_id, used_amount, bill_id) VALUES (?, ?, ?)")
                ->execute([$cpId, $pkgDeduct, $invoiceId]);

            if ($newBal <= 0) {
                $pdo->prepare("UPDATE customer_packages SET status = 'exhausted' WHERE id = ?")->execute([$cpId]);
            }

            $pkgInfo = [
                'old_balance' => $oldBal,
                'used_amount' => $pkgDeduct,
                'new_balance' => $newBal
            ];
        }
    }

    // Handle Audit Log
    auditLog($pdo, $session, 'invoice_create', 'invoices', $invoiceId);

    // Fetch customer details for response
    $cust = $pdo->prepare("SELECT FULL_NAME, MOBILE FROM customers WHERE CUSTOMER_ID = ?");
    $cust->execute([$cid]);
    $c = $cust->fetch();

    $pdo->commit();
    jsonOut([
        'success' => true, 
        'invoice_id' => $invoiceId, 
        'invoice_number' => $invNo,
        'customer_name' => $c['FULL_NAME'] ?? 'Customer',
        'customer_mobile' => $c['MOBILE'] ?? '',
        'grand_total' => $grandTotal,
        'package_info' => $pkgInfo,
        'feedback_token' => $feedbackToken
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    jsonOut(['success' => false, 'error' => $e->getMessage()], 500);
}
