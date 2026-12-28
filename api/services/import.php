<?php
// POST /api/services/import.php — Import services from CSV or Excel (.xlsx)
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';
$session = requireLogin('owner');
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonOut(['success' => false, 'error' => 'POST required'], 405);
}

if (empty($_FILES['file'])) {
    jsonOut(['success' => false, 'error' => 'No file uploaded'], 400);
}

$file     = $_FILES['file'];
$tmpPath  = $file['tmp_name'];
$origName = strtolower($file['name']);
$ext      = pathinfo($origName, PATHINFO_EXTENSION);

if (!in_array($ext, ['csv', 'xlsx', 'xls'])) {
    jsonOut(['success' => false, 'error' => 'Only CSV or Excel (.xlsx/.xls) files allowed'], 400);
}

// ── Parse rows ────────────────────────────────────────────────────────────────
$rows = [];

if ($ext === 'csv') {
    $handle = fopen($tmpPath, 'r');
    // Strip UTF-8 BOM if present
    $bom = fread($handle, 3);
    if ($bom !== "\xEF\xBB\xBF") rewind($handle);
    $header = fgetcsv($handle);
    while (($row = fgetcsv($handle)) !== false) {
        if (array_filter($row)) $rows[] = $row;
    }
    fclose($handle);

} elseif (in_array($ext, ['xlsx', 'xls'])) {
    // Lightweight inline XLSX reader (no composer needed — reads ZIP XML directly)
    $rows = parseXlsx($tmpPath);
}

if (empty($rows)) {
    jsonOut(['success' => false, 'error' => 'No data rows found in file (check template format)'], 400);
}

// ── Column index mapping (0-based, matches template header order) ─────────────
// 0:category_name  1:category_type  2:service_name  3:price  4:duration_mins
// 5:gst_rate       6:gender_for     7:description   8:hsn_code  9:is_discountable

$created = 0;
$skipped = 0;
$errors  = [];

// Cache categories to avoid re-querying each row
$catCache = [];
$catRows = $pdo->query("SELECT CAT_ID, CAT_NAME, CAT_TYPE FROM service_categories")->fetchAll(PDO::FETCH_ASSOC);
foreach ($catRows as $c) {
    $catCache[strtolower(trim($c['CAT_NAME'])) . '|' . $c['CAT_TYPE']] = (int)$c['CAT_ID'];
}

$stmtInsCat = $pdo->prepare("INSERT INTO service_categories (CAT_NAME, CAT_TYPE) VALUES (?, ?)");
$stmtCheck  = $pdo->prepare("SELECT SERVICE_ID FROM services WHERE LOWER(SERVICE_NAME) = LOWER(?) AND CAT_ID = ?");
$stmtIns    = $pdo->prepare("
    INSERT INTO services
        (CAT_ID, SERVICE_CODE, SERVICE_NAME, PRICE, DURATION_MINS, GST_RATE, GENDER_FOR, DESCRIPTION, HSN_CODE, IS_DISCOUNTABLE, IS_ACTIVE)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
");

$pdo->beginTransaction();
try {
    foreach ($rows as $i => $row) {
        $lineNo = $i + 2; // 1-based + header

        $catName  = trim($row[0] ?? '');
        $catType  = strtolower(trim($row[1] ?? 'spa'));
        $svcName  = trim($row[2] ?? '');
        $price    = (float)($row[3] ?? 0);
        $duration = (int)($row[4] ?? 60);
        $gst      = (float)($row[5] ?? 5);
        $gender   = strtolower(trim($row[6] ?? 'both'));
        $desc     = trim($row[7] ?? '');
        $hsn      = trim($row[8] ?? '999721') ?: '999721';
        $disc     = isset($row[9]) ? (int)$row[9] : 1;

        if (!$catName || !$svcName) {
            $errors[] = "Row $lineNo: category_name and service_name are required — skipped.";
            $skipped++;
            continue;
        }
        if ($price <= 0) {
            $errors[] = "Row $lineNo: price must be > 0 — skipped.";
            $skipped++;
            continue;
        }
        if (!in_array($catType, ['spa', 'salon'])) $catType = 'spa';
        if (!in_array($gender, ['both', 'male', 'female'])) $gender = 'both';

        // Get or create category
        $cacheKey = strtolower($catName) . '|' . $catType;
        if (!isset($catCache[$cacheKey])) {
            $stmtInsCat->execute([$catName, $catType]);
            $catCache[$cacheKey] = (int)$pdo->lastInsertId();
        }
        $catId = $catCache[$cacheKey];

        // Auto-generate SERVICE_CODE from service name (e.g. "Classic Facial" → "CLASFAC")
        $code = strtoupper(preg_replace('/[^A-Z0-9]/', '', preg_replace('/[aeiou\s]/i', '', $svcName)));
        $code = substr($code, 0, 8) ?: strtoupper(substr(preg_replace('/\s+/', '', $svcName), 0, 8));
        // Ensure uniqueness by appending counter if needed
        $baseCode = $code;
        $suffix = 1;
        while (true) {
            $exists = $pdo->prepare("SELECT 1 FROM services WHERE SERVICE_CODE = ?");
            $exists->execute([$code]);
            if (!$exists->fetchColumn()) break;
            $code = substr($baseCode, 0, 6) . $suffix++;
        }

        // Skip duplicate service in same category
        $stmtCheck->execute([$svcName, $catId]);
        if ($stmtCheck->fetchColumn()) {
            $errors[] = "Row $lineNo: \"$svcName\" already exists in \"$catName\" — skipped.";
            $skipped++;
            continue;
        }

        $stmtIns->execute([$catId, $code, $svcName, $price, $duration, $gst, $gender, $desc ?: null, $hsn, $disc]);
        $created++;
    }

    $pdo->commit();
    jsonOut([
        'success'  => true,
        'created'  => $created,
        'skipped'  => $skipped,
        'errors'   => $errors,
        'message'  => "$created service(s) imported" . ($skipped ? ", $skipped skipped" : ''),
    ]);

} catch (Throwable $e) {
    $pdo->rollBack();
    jsonOut(['success' => false, 'error' => $e->getMessage()], 500);
}

// ── Inline XLSX parser ────────────────────────────────────────────────────────
function parseXlsx(string $path): array
{
    $rows = [];
    $zip  = new ZipArchive();
    if ($zip->open($path) !== true) return $rows;

    // Shared strings
    $sharedStrings = [];
    $ssXml = $zip->getFromName('xl/sharedStrings.xml');
    if ($ssXml) {
        $ss = simplexml_load_string($ssXml);
        if ($ss) {
            foreach ($ss->si as $si) {
                // Collect all <t> text nodes under <si>
                $text = '';
                foreach ($si->r as $r) {
                    $text .= (string)$r->t;
                }
                if (!$text && isset($si->t)) {
                    $text = (string)$si->t;
                }
                $sharedStrings[] = $text;
            }
        }
    }

    // Sheet 1
    $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();
    if (!$sheetXml) return $rows;

    $sheet = simplexml_load_string($sheetXml);
    if (!$sheet) return $rows;

    $firstRow = true;
    foreach ($sheet->sheetData->row as $row) {
        if ($firstRow) { $firstRow = false; continue; } // skip header

        $cols = [];
        foreach ($row->c as $cell) {
            $t   = (string)($cell['t'] ?? '');
            $val = (string)$cell->v;
            if ($t === 's') {
                // shared string index
                $val = $sharedStrings[(int)$val] ?? '';
            } elseif ($t === 'inlineStr') {
                $val = (string)$cell->is->t;
            }
            // Determine column index from ref (e.g. B3 → 1)
            preg_match('/^([A-Z]+)/', (string)$cell['r'], $m);
            $colIdx = colLetterToIndex($m[1] ?? 'A');
            $cols[$colIdx] = $val;
        }
        // Fill gaps so row is a 0-based sequential array
        if ($cols) {
            $maxIdx = max(array_keys($cols));
            $arr = [];
            for ($i = 0; $i <= $maxIdx; $i++) {
                $arr[] = $cols[$i] ?? '';
            }
            $rows[] = $arr;
        }
    }
    return $rows;
}

function colLetterToIndex(string $letters): int
{
    $idx = 0;
    foreach (str_split(strtoupper($letters)) as $ch) {
        $idx = $idx * 26 + (ord($ch) - ord('A') + 1);
    }
    return $idx - 1;
}
