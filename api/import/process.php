<?php
// POST /api/import/process.php   (multipart: file, type, mode, options)
//   type = customers | inventory | staff | services | suppliers
//   mode = preview | run
//
// Preview parses + validates and reports what WOULD happen, without writing
// anything. Run performs the insert inside a transaction. The client sends
// the file again for the run step rather than the server stashing it — the
// files are small and it avoids temp-state to clean up.
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';
require_once '../../includes/SpreadsheetReader.php';
$session = requireLogin();
if (!isAdminOrAbove($session) && ($session['user_role'] ?? '') !== 'outlet_admin') {
    jsonOut(['success' => false, 'error' => 'Admin access required for bulk import'], 403);
}
$pdo     = getDB();

$type = $_POST['type'] ?? 'customers';
$mode = $_POST['mode'] ?? 'preview';
$onExisting = $_POST['on_existing'] ?? 'skip';   // skip | update
$includeProblem = ($_POST['include_problem'] ?? '1') === '1';

if (!in_array($type, ['customers', 'inventory', 'staff', 'services', 'suppliers'], true)) jsonOut(['success' => false, 'error' => 'Unknown import type'], 400);
if (empty($_FILES['file']['tmp_name'])) jsonOut(['success' => false, 'error' => 'No file uploaded'], 400);

$outletId = isAdminOrAbove($session) ? (int)($_POST['outlet_id'] ?? 0) : (int)($session['outlet_id'] ?? 0);
if (!$outletId) {
    $outletId = (int)($session['outlet_id'] ?: $pdo->query("SELECT OUTLET_ID FROM outlets WHERE IS_ACTIVE=1 ORDER BY OUTLET_ID LIMIT 1")->fetchColumn());
}

try {
    $rows = SpreadsheetReader::read($_FILES['file']['tmp_name'], $_FILES['file']['name'] ?? '');
} catch (Exception $e) {
    jsonOut(['success' => false, 'error' => $e->getMessage()], 400);
}
if (count($rows) < 2) jsonOut(['success' => false, 'error' => 'File has no data rows (needs a header row plus at least one row)'], 400);

$header = array_map(fn($h) => strtolower(preg_replace('/[^a-z0-9]/i', '', (string)$h)), $rows[0]);
$body   = array_slice($rows, 1);

/** Find the column index for the first matching alias, or null. */
function colOf(array $header, array $aliases): ?int {
    foreach ($aliases as $a) {
        $i = array_search($a, $header, true);
        if ($i !== false) return $i;
    }
    return null;
}
function cell(array $row, ?int $idx): string {
    if ($idx === null) return '';
    $v = $row[$idx] ?? '';
    $v = trim((string)$v);
    // Excel numeric cells come through as e.g. "9810110725" or "1700.0"
    if (preg_match('/^(\d+)\.0+$/', $v, $m)) $v = $m[1];
    return $v;
}
function num(array $row, ?int $idx): float {
    $v = cell($row, $idx);
    $v = preg_replace('/[^0-9.\-]/', '', $v);
    return $v === '' ? 0.0 : (float)$v;
}

$parsed = [];      // rows to import
$problems = [];    // ['row'=>n, 'reason'=>..., 'data'=>...]
$skipExisting = [];
$dupeInFile = [];
$seen = [];

if ($type === 'customers') {
    $cName   = colOf($header, ['customername', 'fullname', 'name', 'customer']);
    $cMobile = colOf($header, ['mobileno', 'mobile', 'phone', 'contact', 'mobilenumber', 'phoneno']);
    $cGender = colOf($header, ['gender', 'sex']);
    $cEmail  = colOf($header, ['email', 'emailid', 'mail']);

    if ($cName === null) {
        jsonOut(['success' => false, 'error' => 'Could not find a name column. Expected a header like "customer_name", "full_name" or "name". Found: ' . implode(', ', $rows[0])], 400);
    }

    // Existing mobiles on this site
    $existing = [];
    foreach ($pdo->query("SELECT MOBILE FROM customers WHERE MOBILE <> ''")->fetchAll(PDO::FETCH_COLUMN) as $m) {
        $existing[trim($m)] = true;
    }

    foreach ($body as $i => $r) {
        $rowNo = $i + 2;
        $name = cell($r, $cName);
        if ($name === '') { $problems[] = ['row' => $rowNo, 'reason' => 'Blank name', 'data' => implode(' | ', $r)]; continue; }

        $mobile = preg_replace('/[^0-9]/', '', cell($r, $cMobile));
        $g = strtolower(cell($r, $cGender));
        $gender = in_array($g, ['f', 'female'], true) ? 'female' : (in_array($g, ['m', 'male'], true) ? 'male' : null);
        $email = cell($r, $cEmail) ?: null;

        $malformed = ($mobile !== '' && strlen($mobile) !== 10);
        if ($mobile !== '') {
            if (isset($existing[$mobile])) { $skipExisting[] = ['row' => $rowNo, 'name' => $name, 'mobile' => $mobile]; continue; }
            if (isset($seen[$mobile]))     { $dupeInFile[]   = ['row' => $rowNo, 'name' => $name, 'mobile' => $mobile]; continue; }
            $seen[$mobile] = true;
        }
        if (($mobile === '' || $malformed) && !$includeProblem) {
            $problems[] = ['row' => $rowNo, 'reason' => $mobile === '' ? 'No mobile number' : 'Mobile not 10 digits', 'data' => $name . ' | ' . $mobile];
            continue;
        }
        $parsed[] = ['name' => $name, 'mobile' => $mobile, 'gender' => $gender, 'email' => $email,
                     'flag' => $mobile === '' ? 'no_mobile' : ($malformed ? 'malformed_mobile' : '')];
    }
} elseif ($type === 'inventory') { // inventory
    $cName  = colOf($header, ['itemname', 'name', 'product', 'productname', 'item']);
    $cCode  = colOf($header, ['itemcode', 'code', 'sku']);
    $cBar   = colOf($header, ['barcode', 'ean']);
    $cBrand = colOf($header, ['brand']);
    $cCat   = colOf($header, ['category', 'cat']);
    $cMrp   = colOf($header, ['mrp']);
    $cSell  = colOf($header, ['sellingprice', 'price', 'saleprice', 'rate']);
    $cCost  = colOf($header, ['unitcost', 'cost', 'purchaseprice', 'costprice']);
    $cQty   = colOf($header, ['quantity', 'qty', 'stock', 'openingstock']);
    $cGst   = colOf($header, ['gstrate', 'gst', 'tax', 'taxrate']);
    $cHsn   = colOf($header, ['hsncode', 'hsn']);
    $cUom   = colOf($header, ['uom', 'unit']);
    $cMin   = colOf($header, ['minstocklevel', 'minstock', 'reorderlevel']);

    if ($cName === null) {
        jsonOut(['success' => false, 'error' => 'Could not find an item name column. Expected a header like "item_name", "product" or "name". Found: ' . implode(', ', $rows[0])], 400);
    }

    $existingCode = [];
    foreach ($pdo->query("SELECT ITEM_CODE FROM inventory_items WHERE ITEM_CODE IS NOT NULL AND ITEM_CODE <> ''")->fetchAll(PDO::FETCH_COLUMN) as $c) {
        $existingCode[strtoupper(trim($c))] = true;
    }
    $existingBar = [];
    foreach ($pdo->query("SELECT BARCODE FROM inventory_items WHERE BARCODE IS NOT NULL AND BARCODE <> ''")->fetchAll(PDO::FETCH_COLUMN) as $c) {
        $existingBar[trim($c)] = true;
    }
    // Rows with neither a code nor a barcode have nothing unique to match
    // on, so fall back to the item name — otherwise re-running the same
    // file would silently duplicate them.
    $existingName = [];
    foreach ($pdo->query("SELECT ITEM_NAME FROM inventory_items WHERE ITEM_NAME IS NOT NULL AND ITEM_NAME <> ''")->fetchAll(PDO::FETCH_COLUMN) as $c) {
        $existingName[strtolower(trim($c))] = true;
    }

    foreach ($body as $i => $r) {
        $rowNo = $i + 2;
        $name = cell($r, $cName);
        if ($name === '') { $problems[] = ['row' => $rowNo, 'reason' => 'Blank item name', 'data' => implode(' | ', $r)]; continue; }

        $code = strtoupper(cell($r, $cCode));
        $bar  = cell($r, $cBar);

        $nameKey = strtolower($name);
        $key = $code !== '' ? 'C:' . $code : ($bar !== '' ? 'B:' . $bar : 'N:' . $nameKey);
        if ($code !== '' && isset($existingCode[$code])) { $skipExisting[] = ['row' => $rowNo, 'name' => $name, 'mobile' => $code]; continue; }
        if ($bar !== '' && isset($existingBar[$bar]))    { $skipExisting[] = ['row' => $rowNo, 'name' => $name, 'mobile' => $bar]; continue; }
        if ($code === '' && $bar === '' && isset($existingName[$nameKey])) {
            $skipExisting[] = ['row' => $rowNo, 'name' => $name, 'mobile' => 'matched by name'];
            continue;
        }
        if (isset($seen[$key])) { $dupeInFile[] = ['row' => $rowNo, 'name' => $name, 'mobile' => substr($key, 2)]; continue; }
        $seen[$key] = true;

        $parsed[] = [
            'name' => $name, 'code' => $code, 'barcode' => $bar,
            'brand' => cell($r, $cBrand), 'category' => cell($r, $cCat),
            'mrp' => num($r, $cMrp), 'selling' => num($r, $cSell), 'cost' => num($r, $cCost),
            'qty' => num($r, $cQty), 'gst' => $cGst === null ? 18.0 : num($r, $cGst),
            'hsn' => cell($r, $cHsn), 'uom' => cell($r, $cUom) ?: 'unit',
            'min' => num($r, $cMin),
            'flag' => $code === '' ? 'code_autogen' : '',
        ];
    }
} elseif ($type === 'staff') {
    $cName   = colOf($header, ['empname', 'fullname', 'name', 'staffname', 'employeename']);
    $cCode   = colOf($header, ['empcode', 'code', 'employeeid', 'staffcode']);
    $cMobile = colOf($header, ['mobile', 'phone', 'contact', 'mobileno']);
    $cEmail  = colOf($header, ['email', 'emailid']);
    $cGender = colOf($header, ['gender', 'sex']);
    $cRole   = colOf($header, ['role']);
    $cDesig  = colOf($header, ['designation', 'title', 'position']);
    $cDept   = colOf($header, ['department', 'dept']);
    $cJoin   = colOf($header, ['joiningdate', 'doj', 'startdate']);
    $cCType  = colOf($header, ['commissiontype', 'commtype']);
    $cCVal   = colOf($header, ['commissionvalue', 'commission', 'commval']);
    $cSal    = colOf($header, ['basicsalary', 'salary', 'monthlysalary']);

    if ($cName === null) {
        jsonOut(['success' => false, 'error' => 'Could not find a staff name column (e.g. emp_name, full_name, name). Found: ' . implode(', ', $rows[0])], 400);
    }
    $existingCodes = array_fill_keys(array_map('strtoupper', $pdo->query("SELECT EMP_CODE FROM employees WHERE EMP_CODE <> ''")->fetchAll(PDO::FETCH_COLUMN)), true);
    $validRoles = ['therapist','receptionist','manager','housekeeping','other','stylist','beautician','assistant'];

    foreach ($body as $i => $r) {
        $rowNo = $i + 2;
        $name = cell($r, $cName);
        if ($name === '') { $problems[] = ['row' => $rowNo, 'reason' => 'Blank staff name', 'data' => implode(' | ', $r)]; continue; }
        $code = strtoupper(cell($r, $cCode));
        if ($code !== '' && isset($existingCodes[$code])) { $skipExisting[] = ['row' => $rowNo, 'name' => $name, 'mobile' => $code]; continue; }
        $key = $code !== '' ? $code : strtolower($name);
        if (isset($seen[$key])) { $dupeInFile[] = ['row' => $rowNo, 'name' => $name, 'mobile' => $code ?: $name]; continue; }
        $seen[$key] = true;

        $g = strtolower(cell($r, $cGender));
        $gender = in_array($g, ['f','female'], true) ? 'female' : (in_array($g, ['m','male'], true) ? 'male' : 'other');
        $roleVal = strtolower(cell($r, $cRole));
        if (!in_array($roleVal, $validRoles, true)) $roleVal = 'stylist';
        $ctype = strtolower(cell($r, $cCType)) === 'fixed' ? 'fixed' : 'percentage';

        $parsed[] = [
            'code' => $code, 'name' => $name, 'mobile' => preg_replace('/[^0-9]/', '', cell($r, $cMobile)),
            'email' => cell($r, $cEmail) ?: null, 'gender' => $gender, 'role' => $roleVal,
            'designation' => cell($r, $cDesig) ?: 'Stylist', 'department' => cell($r, $cDept) ?: 'Salon',
            'joining_date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', cell($r, $cJoin)) ? cell($r, $cJoin) : date('Y-m-d'),
            'commission_type' => $ctype, 'commission_value' => num($r, $cCVal), 'basic_salary' => num($r, $cSal),
            'flag' => $code === '' ? 'code_autogen' : '',
        ];
    }
} elseif ($type === 'services') {
    $cName  = colOf($header, ['servicename', 'name', 'service']);
    $cCode  = colOf($header, ['servicecode', 'code']);
    $cCat   = colOf($header, ['category', 'catname', 'cat']);
    $cCType = colOf($header, ['categorytype', 'cattype', 'type']);
    $cDur   = colOf($header, ['durationmins', 'duration', 'mins', 'minutes']);
    $cPrice = colOf($header, ['price', 'rate', 'amount']);
    $cGst   = colOf($header, ['gstrate', 'gst', 'tax']);
    $cHsn   = colOf($header, ['hsncode', 'hsn']);
    $cGen   = colOf($header, ['genderfor', 'gender']);

    if ($cName === null) {
        jsonOut(['success' => false, 'error' => 'Could not find a service name column (e.g. service_name, name). Found: ' . implode(', ', $rows[0])], 400);
    }
    $existingNames = array_fill_keys(array_map('strtolower', $pdo->query("SELECT SERVICE_NAME FROM services WHERE SERVICE_NAME <> ''")->fetchAll(PDO::FETCH_COLUMN)), true);

    foreach ($body as $i => $r) {
        $rowNo = $i + 2;
        $name = cell($r, $cName);
        if ($name === '') { $problems[] = ['row' => $rowNo, 'reason' => 'Blank service name', 'data' => implode(' | ', $r)]; continue; }
        $key = strtolower($name);
        if (isset($existingNames[$key])) { $skipExisting[] = ['row' => $rowNo, 'name' => $name, 'mobile' => 'exists']; continue; }
        if (isset($seen[$key])) { $dupeInFile[] = ['row' => $rowNo, 'name' => $name, 'mobile' => 'dup']; continue; }
        $seen[$key] = true;

        $ct = strtolower(cell($r, $cCType)) === 'spa' ? 'spa' : 'salon';
        $gf = strtolower(cell($r, $cGen));
        if (!in_array($gf, ['male','female','both'], true)) $gf = 'both';
        $parsed[] = [
            'name' => $name, 'code' => strtoupper(cell($r, $cCode)),
            'category' => cell($r, $cCat) ?: 'General', 'cat_type' => $ct,
            'duration' => max(5, (int)num($r, $cDur) ?: 45), 'price' => num($r, $cPrice),
            'gst' => $cGst === null ? 18.0 : num($r, $cGst), 'hsn' => cell($r, $cHsn) ?: '999722',
            'gender_for' => $gf, 'flag' => '',
        ];
    }
} else { // suppliers
    $cName    = colOf($header, ['suppliername', 'name', 'vendor', 'vendorname']);
    $cCode    = colOf($header, ['suppliercode', 'code']);
    $cContact = colOf($header, ['contactperson', 'contact', 'person']);
    $cPhone   = colOf($header, ['phone', 'mobile', 'mobileno', 'phoneno']);
    $cEmail   = colOf($header, ['email', 'emailid']);
    $cAddr    = colOf($header, ['address', 'addr']);
    $cGst     = colOf($header, ['gstnumber', 'gstin', 'gst']);

    if ($cName === null) {
        jsonOut(['success' => false, 'error' => 'Could not find a supplier name column (e.g. supplier_name, name). Found: ' . implode(', ', $rows[0])], 400);
    }
    $existingNames = array_fill_keys(array_map('strtolower', $pdo->query("SELECT SUPPLIER_NAME FROM suppliers WHERE SUPPLIER_NAME <> ''")->fetchAll(PDO::FETCH_COLUMN)), true);

    foreach ($body as $i => $r) {
        $rowNo = $i + 2;
        $name = cell($r, $cName);
        if ($name === '') { $problems[] = ['row' => $rowNo, 'reason' => 'Blank supplier name', 'data' => implode(' | ', $r)]; continue; }
        $key = strtolower($name);
        if (isset($existingNames[$key])) { $skipExisting[] = ['row' => $rowNo, 'name' => $name, 'mobile' => 'exists']; continue; }
        if (isset($seen[$key])) { $dupeInFile[] = ['row' => $rowNo, 'name' => $name, 'mobile' => 'dup']; continue; }
        $seen[$key] = true;

        $parsed[] = [
            'name' => $name, 'code' => strtoupper(cell($r, $cCode)),
            'contact' => cell($r, $cContact), 'phone' => preg_replace('/[^0-9]/', '', cell($r, $cPhone)),
            'email' => cell($r, $cEmail) ?: null, 'address' => cell($r, $cAddr), 'gst_number' => strtoupper(cell($r, $cGst)),
            'flag' => '',
        ];
    }
}

$summary = [
    'total_rows'     => count($body),
    'ready'          => count($parsed),
    'skipped_existing' => count($skipExisting),
    'skipped_dupe'   => count($dupeInFile),
    'problems'       => count($problems),
    'detected_columns' => array_values(array_filter($rows[0], fn($h) => trim((string)$h) !== '')),
];

if ($mode === 'preview') {
    jsonOut([
        'success' => true,
        'type' => $type,
        'summary' => $summary,
        'sample'  => array_slice($parsed, 0, 10),
        'problem_sample' => array_slice($problems, 0, 10),
        'existing_sample' => array_slice($skipExisting, 0, 10),
        'dupe_sample' => array_slice($dupeInFile, 0, 10),
        'outlet_id' => $outletId,
    ]);
}

// ── RUN ───────────────────────────────────────────────────────────────
if (!$parsed) jsonOut(['success' => false, 'error' => 'Nothing to import after validation']);

$pdo->beginTransaction();
try {
    $inserted = 0;

    if ($type === 'customers') {
        $last = (int)$pdo->query("SELECT MAX(CAST(SUBSTRING(CUST_CODE,2) AS UNSIGNED)) FROM customers WHERE CUST_CODE LIKE 'C%'")->fetchColumn();
        foreach (array_chunk($parsed, 200) as $chunk) {
            $vals = []; $params = [];
            foreach ($chunk as $p) {
                $last++;
                $vals[] = '(?,?,?,?,?,?)';
                array_push($params, $outletId, 'C' . str_pad($last, 4, '0', STR_PAD_LEFT), $p['name'], $p['mobile'], $p['gender'], $p['email']);
            }
            $pdo->prepare("INSERT INTO customers (OUTLET_ID,CUST_CODE,FULL_NAME,MOBILE,GENDER,EMAIL) VALUES " . implode(',', $vals))->execute($params);
            $inserted += count($chunk);
        }
    } elseif ($type === 'inventory') {
        $lastId = (int)$pdo->query("SELECT MAX(ITEM_ID) FROM inventory_items")->fetchColumn();
        foreach (array_chunk($parsed, 200) as $chunk) {
            $vals = []; $params = [];
            foreach ($chunk as $p) {
                $lastId++;
                $code = $p['code'] !== '' ? $p['code'] : 'ITEM' . str_pad($lastId, 3, '0', STR_PAD_LEFT);
                $vals[] = '(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)';
                array_push($params, $outletId, $code, $p['barcode'], $p['name'], $p['brand'], $p['category'],
                    $p['qty'], $p['qty'], $p['uom'], $p['min'], $p['cost'], $p['mrp'], $p['selling'], $p['gst'], $p['hsn']);
            }
            $pdo->prepare("INSERT INTO inventory_items
                (OUTLET_ID,ITEM_CODE,BARCODE,ITEM_NAME,BRAND,CATEGORY,OPENING_STOCK,QUANTITY,UOM,MIN_STOCK_LEVEL,UNIT_COST,MRP,SELLING_PRICE,GST_RATE,HSN_CODE)
                VALUES " . implode(',', $vals))->execute($params);
            $inserted += count($chunk);
        }
    } elseif ($type === 'staff') {
        $lastId = (int)$pdo->query("SELECT MAX(EMP_ID) FROM employees")->fetchColumn();
        $eStmt = $pdo->prepare("INSERT INTO employees (EMP_CODE,EMP_NAME,MOBILE,EMAIL,GENDER,JOINING_DATE,DESIGNATION,DEPARTMENT,ROLE,COMMISSION_TYPE,COMMISSION_VALUE,BASIC_SALARY,IS_ACTIVE) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,1)");
        $eoStmt = $pdo->prepare("INSERT INTO employee_outlets (EMP_ID,OUTLET_ID) VALUES (?,?)");
        foreach ($parsed as $p) {
            $lastId++;
            $code = $p['code'] !== '' ? $p['code'] : 'EMP' . str_pad($lastId, 3, '0', STR_PAD_LEFT);
            $eStmt->execute([$code, $p['name'], $p['mobile'], $p['email'], $p['gender'], $p['joining_date'], $p['designation'], $p['department'], $p['role'], $p['commission_type'], $p['commission_value'], $p['basic_salary']]);
            $eoStmt->execute([(int)$pdo->lastInsertId(), $outletId]);
            $inserted++;
        }
    } elseif ($type === 'services') {
        $catCache = [];
        foreach ($pdo->query("SELECT CAT_ID, LOWER(CAT_NAME) AS nm FROM service_categories")->fetchAll() as $c) {
            $catCache[$c['nm']] = (int)$c['CAT_ID'];
        }
        $sStmt = $pdo->prepare("INSERT INTO services (CAT_ID,SERVICE_CODE,SERVICE_NAME,DURATION_MINS,PRICE,GST_RATE,HSN_CODE,GENDER_FOR,IS_ACTIVE,IS_DISCOUNTABLE) VALUES (?,?,?,?,?,?,?,?,1,1)");
        $lastId = (int)$pdo->query("SELECT MAX(SERVICE_ID) FROM services")->fetchColumn();
        foreach ($parsed as $p) {
            $cKey = strtolower($p['category']);
            if (!isset($catCache[$cKey])) {
                $pdo->prepare("INSERT INTO service_categories (CAT_NAME,CAT_TYPE,IS_ACTIVE) VALUES (?,?,1)")->execute([$p['category'], $p['cat_type']]);
                $catCache[$cKey] = (int)$pdo->lastInsertId();
            }
            $lastId++;
            $code = $p['code'] !== '' ? $p['code'] : 'SV' . str_pad($lastId, 3, '0', STR_PAD_LEFT);
            $sStmt->execute([$catCache[$cKey], $code, $p['name'], $p['duration'], $p['price'], $p['gst'], $p['hsn'], $p['gender_for']]);
            $inserted++;
        }
    } else { // suppliers
        $lastId = (int)$pdo->query("SELECT MAX(SUPPLIER_ID) FROM suppliers")->fetchColumn();
        $supStmt = $pdo->prepare("INSERT INTO suppliers (SUPPLIER_CODE,SUPPLIER_NAME,CONTACT_PERSON,PHONE,EMAIL,ADDRESS,GST_NUMBER,OUTLET_ID,IS_ACTIVE) VALUES (?,?,?,?,?,?,?,?,1)");
        foreach ($parsed as $p) {
            $lastId++;
            $code = $p['code'] !== '' ? $p['code'] : 'SUP-' . str_pad($lastId, 3, '0', STR_PAD_LEFT);
            $supStmt->execute([$code, $p['name'], $p['contact'], $p['phone'], $p['email'], $p['address'], $p['gst_number'], $outletId]);
            $inserted++;
        }
    }

    $pdo->commit();
    auditLog($pdo, $session, 'bulk_import', $type, 0, [], ['inserted' => $inserted]);
    jsonOut(['success' => true, 'inserted' => $inserted, 'summary' => $summary]);
} catch (Throwable $e) {
    $pdo->rollBack();
    jsonOut(['success' => false, 'error' => $e->getMessage()]);
}
