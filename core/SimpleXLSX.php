<?php
// Simple XLSX Parser dengan penanganan Excel Serial Date & Format Tanggal

class SimpleXLSX {
    public static function parse($filename) {
        $zip = new ZipArchive();
        if ($zip->open($filename) !== true) {
            return false;
        }

        // Shared strings
        $sharedStrings = [];
        if (($sharedStringsXml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $xml = simplexml_load_string($sharedStringsXml);
            foreach ($xml->si as $val) {
                if (isset($val->t)) {
                    $sharedStrings[] = (string)$val->t;
                } else {
                    $t = [];
                    foreach ($val->r as $r) {
                        $t[] = (string)$r->t;
                    }
                    $sharedStrings[] = implode('', $t);
                }
            }
        }

        // Sheet 1
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXml === false) {
            return false;
        }

        $xml = simplexml_load_string($sheetXml);
        $rows = [];

        foreach ($xml->sheetData->row as $r) {
            $row = [];
            foreach ($r->c as $c) {
                $val = (string)$c->v;
                $type = (string)$c['t'];

                if ($type === 's' && isset($sharedStrings[$val])) {
                    $val = $sharedStrings[$val];
                } elseif (is_numeric($val) && (float)$val > 20000 && (float)$val < 70000 && strpos((string)$c['s'], '1') !== false) {
                    // Konversi Excel Serial Date (e.g. 45602) -> YYYY-MM-DD
                    $unixTimestamp = ((float)$val - 25569) * 86400;
                    $val = date('Y-m-d', $unixTimestamp);
                }

                $row[] = trim($val);
            }
            if (!empty(array_filter($row))) {
                $rows[] = $row;
            }
        }

        return $rows;
    }
}
