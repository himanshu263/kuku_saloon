<?php
// includes/SpreadsheetReader.php
//
// Minimal .xlsx / .csv reader. An .xlsx file is just a zip of XML, and both
// ZipArchive and SimpleXML ship with PHP here — so this avoids pulling in
// PhpSpreadsheet (which needs composer, unavailable on this shared host).
//
// Handles the flat "header row + data rows" shape an import file has; it is
// not a general-purpose spreadsheet library (no formulas, styles, or dates
// beyond raw serial numbers).

class SpreadsheetReader
{
    /**
     * Returns a plain array of rows, each row an array of cell strings.
     * Blank trailing cells are padded so every row has the same width as
     * the header.
     */
    public static function read(string $path, string $originalName = ''): array
    {
        $ext = strtolower(pathinfo($originalName ?: $path, PATHINFO_EXTENSION));
        if ($ext === 'csv' || $ext === 'txt') return self::readCsv($path);
        if ($ext === 'xlsx' || $ext === 'xlsm') return self::readXlsx($path);
        throw new Exception("Unsupported file type '.$ext' — upload .xlsx or .csv");
    }

    private static function readCsv(string $path): array
    {
        $rows = [];
        if (($h = fopen($path, 'r')) === false) throw new Exception('Could not open the uploaded file');
        // Strip a UTF-8 BOM if Excel wrote one, otherwise the first header
        // comes back with invisible junk prepended and never matches.
        $first = true;
        while (($data = fgetcsv($h, 0, ',')) !== false) {
            if ($first) {
                if (isset($data[0])) $data[0] = preg_replace('/^\xEF\xBB\xBF/', '', $data[0]);
                $first = false;
            }
            $rows[] = array_map(fn($v) => trim((string)$v), $data);
        }
        fclose($h);
        return self::normalize($rows);
    }

    private static function readXlsx(string $path): array
    {
        if (!class_exists('ZipArchive')) throw new Exception('ZipArchive missing on this server — save the file as .csv and upload that instead');

        $zip = new ZipArchive();
        if ($zip->open($path) !== true) throw new Exception('That file is not a readable .xlsx');

        // Shared string table (most text cells are references into this)
        $shared = [];
        if (($ss = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $xml = @simplexml_load_string($ss);
            if ($xml !== false) {
                foreach ($xml->si as $si) {
                    // <si> is either a single <t> or a run of <r><t> pieces
                    $text = '';
                    if (isset($si->t)) {
                        $text = (string)$si->t;
                    } else {
                        foreach ($si->r as $r) $text .= (string)$r->t;
                    }
                    $shared[] = $text;
                }
            }
        }

        $sheetPath = self::firstSheetPath($zip);
        $sheetXml  = $zip->getFromName($sheetPath);
        $zip->close();
        if ($sheetXml === false) throw new Exception('Could not find a worksheet inside that .xlsx');

        $xml = @simplexml_load_string($sheetXml);
        if ($xml === false) throw new Exception('Worksheet XML could not be parsed');

        $rows = [];
        foreach ($xml->sheetData->row as $row) {
            $cells = [];
            foreach ($row->c as $c) {
                $ref  = (string)$c['r'];              // e.g. "B7"
                $col  = self::colIndex(preg_replace('/\d+/', '', $ref));
                $type = (string)$c['t'];

                if ($type === 's') {
                    $idx = (int)$c->v;
                    $val = $shared[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $val = isset($c->is->t) ? (string)$c->is->t : '';
                } else {
                    $val = isset($c->v) ? (string)$c->v : '';
                }
                $cells[$col] = trim($val);
            }
            if (!$cells) { $rows[] = []; continue; }
            // Fill gaps so column positions stay aligned with the header
            $max = max(array_keys($cells));
            $flat = [];
            for ($i = 0; $i <= $max; $i++) $flat[] = $cells[$i] ?? '';
            $rows[] = $flat;
        }
        return self::normalize($rows);
    }

    private static function firstSheetPath(ZipArchive $zip): string
    {
        // Resolve the first sheet properly via workbook rels — sheet order
        // isn't guaranteed to be sheet1.xml.
        $wb = $zip->getFromName('xl/workbook.xml');
        $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($wb !== false && $rels !== false) {
            $wbx = @simplexml_load_string($wb);
            $rx  = @simplexml_load_string($rels);
            if ($wbx !== false && $rx !== false && isset($wbx->sheets->sheet[0])) {
                $rid = (string)$wbx->sheets->sheet[0]->attributes('r', true)['id'];
                foreach ($rx->Relationship as $rel) {
                    if ((string)$rel['Id'] === $rid) {
                        $target = ltrim((string)$rel['Target'], '/');
                        if (strpos($target, 'xl/') !== 0) $target = 'xl/' . $target;
                        return $target;
                    }
                }
            }
        }
        return 'xl/worksheets/sheet1.xml';
    }

    private static function colIndex(string $letters): int
    {
        $n = 0;
        foreach (str_split(strtoupper($letters)) as $ch) {
            $n = $n * 26 + (ord($ch) - 64);
        }
        return $n - 1;
    }

    /** Drop fully-empty trailing rows and pad every row to the header width. */
    private static function normalize(array $rows): array
    {
        while ($rows && count(array_filter($rows[count($rows) - 1], fn($v) => $v !== '')) === 0) {
            array_pop($rows);
        }
        if (!$rows) return [];
        $width = count($rows[0]);
        foreach ($rows as &$r) {
            while (count($r) < $width) $r[] = '';
        }
        return $rows;
    }
}
