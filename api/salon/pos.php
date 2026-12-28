<?php
// /api/salon/pos.php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';

$session = requireLogin();
$pdo     = getDB();
$method  = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];

    $outletId   = (int)($in['outlet_id']   ?? $session['outlet_id'] ?? 0);
    $customerId = (int)($in['customer_id'] ?? 0);
    $items      = $in['items'] ?? [];     // [{service_id, stylist_id, qty, unit_price, discount_pct, gst_rate}]
    $payMode    = $in['payment_mode'] ?? 'cash';
    $splits       = $in['splits'] ?? [];  // [{mode, amount, reference}]
    $stationId  = (int)($in['station_id'] ?? 0) ?: null;

    if (!$outletId || !$customerId || empty($items)) {
        jsonOut(['success' => false, 'error' => 'Incomplete POS data'], 400);
    }

    // GST Composition Scheme: composition dealers cannot charge GST on the
    // customer's bill — computed at invoice level below instead of per line.
    $gstSchemeStmt = $pdo->prepare("SELECT GST_SCHEME FROM outlets WHERE OUTLET_ID=?");
    $gstSchemeStmt->execute([$outletId]);
    $isComposition = ($gstSchemeStmt->fetchColumn() === 'composition');

    $pdo->beginTransaction();
    try {
        // Calculate totals
        $subtotal = 0; $discountAmt = 0; $cgstAmt = 0; $sgstAmt = 0;
        $lineItems = [];

        foreach ($items as $it) {
            $qty        = max(1, (int)($it['qty'] ?? 1));
            $unitPrice  = (float)($it['unit_price'] ?? 0);
            $discPct    = (float)($it['discount_pct'] ?? 0);
            $gstRate    = (float)($it['gst_rate'] ?? 18);
            $serviceId  = (int)($it['service_id'] ?? 0);
            $stylistId  = (int)($it['stylist_id'] ?? 0) ?: null;

            // Fetch service name/hsn if not provided
            $svcStmt = $pdo->prepare("SELECT SERVICE_NAME, HSN_CODE FROM services WHERE SERVICE_ID=?");
            $svcStmt->execute([$serviceId]);
            $svc = $svcStmt->fetch();
            $svcName = $svc['SERVICE_NAME'] ?? 'Salon Service';
            $hsn     = $svc['HSN_CODE'] ?? '999721';

            $lineDiscount = $unitPrice * $qty * $discPct / 100;
            $taxable      = $unitPrice * $qty - $lineDiscount;
            if ($isComposition) {
                // No per-item GST — liability computed on the invoice total below.
                $cgst = 0; $sgst = 0;
                $total = round($taxable, 2);
            } else {
                $cgst         = round($taxable * $gstRate / 2 / 100, 2);
                $sgst         = $cgst;
                $total        = round($taxable + $cgst + $sgst, 2);
            }

            $subtotal    += $unitPrice * $qty;
            $discountAmt += $lineDiscount;
            $cgstAmt     += $cgst;
            $sgstAmt     += $sgst;

            $lineItems[] = [
                'service_id' => $serviceId,
                'stylist_id' => $stylistId,
                'name'       => $svcName,
                'hsn'        => $hsn,
                'qty'        => $qty,
                'price'      => $unitPrice,
                'disc_pct'   => $discPct,
                'disc_amt'   => $lineDiscount,
                'taxable'    => $taxable,
                'gst_rate'   => $gstRate,
                'cgst'       => $cgst,
                'sgst'       => $sgst,
                'total'      => $total
            ];
        }

        $grandTotal = round($subtotal - $discountAmt + $cgstAmt + $sgstAmt, 2);
        $amountPaid = !empty($splits) ? array_sum(array_column($splits, 'amount')) : $grandTotal;

        // Composition liability is 6% (3% CGST + 3% SGST) of the final sale
        // value — an internal figure only, never added to the customer's total.
        $invTaxableAmt = $subtotal - $discountAmt;
        if ($isComposition) {
            $invTaxableAmt = $grandTotal;
            $cgstAmt = round($grandTotal * 0.03, 2);
            $sgstAmt = round($grandTotal * 0.03, 2);
        }

        // 1. Create Invoice
        $invNumber = nextInvoiceNumber($pdo, $outletId);
        $pdo->prepare("INSERT INTO invoices (OUTLET_ID,INVOICE_NUMBER,CUSTOMER_ID,INVOICE_DATE,
            SUBTOTAL, DISCOUNT_AMT, TAXABLE_AMT, CGST_AMT, SGST_AMT, TOTAL_TAX,
            GRAND_TOTAL, AMOUNT_PAID, BALANCE_DUE, PAYMENT_MODE, PAYMENT_STATUS, GST_SCHEME, CREATED_BY)
            VALUES (?,?,?,CURDATE(),?,?,?,?,?,?,?,?,?,?,?,?,?)")->execute([
            $outletId, $invNumber, $customerId,
            $subtotal, $discountAmt, $invTaxableAmt, $cgstAmt, $sgstAmt, ($cgstAmt + $sgstAmt),
            $grandTotal, $amountPaid, ($grandTotal - $amountPaid),
            $payMode, ($grandTotal <= $amountPaid ? 'paid' : 'partial'),
            ($isComposition ? 'composition' : 'regular'), $session['user_id']
        ]);
        $invoiceId = $pdo->lastInsertId();

        // 2. Insert Items & Process Logistics
        foreach ($lineItems as $li) {
            $pdo->prepare("INSERT INTO invoice_items (INVOICE_ID,SERVICE_ID,ASSIGNED_EMP_ID,SERVICE_NAME,HSN_CODE,QTY,
                UNIT_PRICE,DISCOUNT_PCT,DISCOUNT_AMT,TAXABLE_AMT,GST_RATE,CGST_AMT,SGST_AMT,TOTAL_AMT)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)")->execute([
                $invoiceId, $li['service_id'], $li['stylist_id'], $li['name'], $li['hsn'], $li['qty'],
                $li['price'], $li['disc_pct'], $li['disc_amt'], $li['taxable'],
                $li['gst_rate'], $li['cgst'], $li['sgst'], $li['total']
            ]);
            $itemId = $pdo->lastInsertId();

            // ── STAFF COMMISSION ──
            if ($li['stylist_id']) {
                $eStmt = $pdo->prepare("SELECT COMMISSION_TYPE, COMMISSION_VALUE FROM employees WHERE EMP_ID=?");
                $eStmt->execute([$li['stylist_id']]);
                $emp = $eStmt->fetch();
                if ($emp && $emp['COMMISSION_VALUE'] > 0) {
                    $earned = ($emp['COMMISSION_TYPE'] === 'percentage') 
                        ? ($li['taxable'] * $emp['COMMISSION_VALUE'] / 100) 
                        : ($emp['COMMISSION_VALUE'] * $li['qty']);
                    
                    $pdo->prepare("INSERT INTO employee_commissions (EMP_ID, INVOICE_ID, ITEM_ID, COMM_TYPE, COMM_VALUE, EARNED_AMT)
                        VALUES (?,?,?,?,?,?)")->execute([
                        $li['stylist_id'], $invoiceId, $itemId, $emp['COMMISSION_TYPE'], $emp['COMMISSION_VALUE'], $earned
                    ]);
                }
            }

            // ── INVENTORY AUTO-DEDUCTION ──
            $conStmt = $pdo->prepare("SELECT PRODUCT_ID, QTY_CONSUMED FROM service_consumption WHERE SERVICE_ID=?");
            $conStmt->execute([$li['service_id']]);
            while ($con = $conStmt->fetch()) {
                $totalConsume = $con['QTY_CONSUMED'] * $li['qty'];
                // Update Stock
                $pdo->prepare("UPDATE inventory_items SET CURRENT_STOCK = CURRENT_STOCK - ? WHERE PRODUCT_ID=?")
                    ->execute([$totalConsume, $con['PRODUCT_ID']]);
                // Log Transaction
                $pdo->prepare("INSERT INTO stock_transactions (PRODUCT_ID, TRANS_TYPE, QTY, REFERENCE, CREATED_BY)
                    VALUES (?, 'consumption', ?, ?, ?)")->execute([
                    $con['PRODUCT_ID'], -$totalConsume, "INV#$invNumber", $session['user_id']
                ]);
            }
        }

        // 3. Payment splits
        foreach ($splits as $sp) {
            $pdo->prepare("INSERT INTO payment_splits (INVOICE_ID,PAYMENT_MODE,AMOUNT,REFERENCE)
                VALUES (?,?,?,?)")->execute([
                $invoiceId, $sp['mode'], (float)$sp['amount'], $sp['reference'] ?? null
            ]);
        }

        // 4. Update Station Status if provided
        if ($stationId) {
            $pdo->prepare("UPDATE salon_stations SET LIVE_STATUS='occupied' WHERE STATION_ID=?")->execute([$stationId]);
            // Also create a booking entry for historical tracking
            $pdo->prepare("INSERT INTO bookings (OUTLET_ID, BOOKING_REF, CUSTOMER_ID, BOOKING_DATE, START_TIME, END_TIME, 
                SERVICE_ID, THERAPIST_ID, STATION_ID, STATUS, AMOUNT) VALUES (?,?,?,CURDATE(),CURTIME(),CURTIME(),?,?,?,'completed',?)")
                ->execute([$outletId, "SALON-$invNumber", $customerId, $lineItems[0]['service_id'], $lineItems[0]['stylist_id'], $stationId, $grandTotal]);
        }

        $pdo->commit();
        jsonOut(['success' => true, 'invoice_id' => $invoiceId, 'invoice_number' => $invNumber]);

    } catch (Throwable $e) {
        $pdo->rollBack();
        jsonOut(['success' => false, 'error' => $e->getMessage()], 500);
    }
}
?>
