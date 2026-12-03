<?php
// Generator murni berkas Microsoft Excel (.xlsx) dengan pilihan Template Pesantren (IJOP/EMIS), LPQ, MDT, PDF, SPM, PKPPS

require_once __DIR__ . '/../core/Auth.php';
Auth::requireRole(['super_admin']);

class XLSXWriter {
    public static function output($filename, $headers, $data) {
        $tmpDir = sys_get_temp_dir() . '/xlsx_' . uniqid();
        mkdir($tmpDir);
        mkdir($tmpDir . '/_rels');
        mkdir($tmpDir . '/xl');
        mkdir($tmpDir . '/xl/_rels');
        mkdir($tmpDir . '/xl/worksheets');

        file_put_contents($tmpDir . '/[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
<Default Extension="xml" ContentType="application/xml"/>
<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>
</Types>');

        file_put_contents($tmpDir . '/_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>');

        file_put_contents($tmpDir . '/xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
<sheets><sheet name="Data Lembaga" sheetId="1" r:id="rId1"/></sheets>
</workbook>');

        file_put_contents($tmpDir . '/xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>
</Relationships>');

        $strings = [];
        $stringMap = [];
        $getStringId = function($str) use (&$strings, &$stringMap) {
            $str = (string)$str;
            if (!isset($stringMap[$str])) {
                $stringMap[$str] = count($strings);
                $strings[] = $str;
            }
            return $stringMap[$str];
        };

        $sheetRows = [];
        $headerCells = [];
        foreach ($headers as $colIdx => $h) {
            $colLetter = self::colLetter($colIdx + 1);
            $sid = $getStringId($h);
            $headerCells[] = '<c r="' . $colLetter . '1" t="s"><v>' . $sid . '</v></c>';
        }
        $sheetRows[] = '<row r="1">' . implode('', $headerCells) . '</row>';

        $rowNum = 2;
        foreach ($data as $row) {
            $cells = [];
            foreach ($row as $colIdx => $val) {
                $colLetter = self::colLetter($colIdx + 1);
                $sid = $getStringId($val);
                $cells[] = '<c r="' . $colLetter . $rowNum . '" t="s"><v>' . $sid . '</v></c>';
            }
            $sheetRows[] = '<row r="' . $rowNum . '">' . implode('', $cells) . '</row>';
            $rowNum++;
        }

        $ssXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="' . count($strings) . '" uniqueCount="' . count($strings) . '">';
        foreach ($strings as $s) {
            $ssXml .= '<si><t>' . htmlspecialchars($s, ENT_QUOTES | ENT_XML1, 'UTF-8') . '</t></si>';
        }
        $ssXml .= '</sst>';
        file_put_contents($tmpDir . '/xl/sharedStrings.xml', $ssXml);

        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>' . implode('', $sheetRows) . '</sheetData></worksheet>';
        file_put_contents($tmpDir . '/xl/worksheets/sheet1.xml', $sheetXml);

        $zipFile = sys_get_temp_dir() . '/out_' . uniqid() . '.xlsx';
        $zip = new ZipArchive();
        $zip->open($zipFile, ZipArchive::CREATE);

        self::addDirToZip($zip, $tmpDir, strlen($tmpDir) + 1);
        $zip->close();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($zipFile));
        header('Cache-Control: max-age=0');

        readfile($zipFile);
        unlink($zipFile);
        self::rrmdir($tmpDir);
        exit;
    }

    private static function colLetter($n) {
        $s = '';
        while ($n > 0) {
            $m = ($n - 1) % 26;
            $s = chr(65 + $m) . $s;
            $n = (int)(($n - $m) / 26);
        }
        return $s;
    }

    private static function addDirToZip($zip, $dir, $baseLen) {
        $files = scandir($dir);
        foreach ($files as $file) {
            if ($file == '.' || $file == '..') continue;
            $filePath = $dir . '/' . $file;
            $localPath = substr($filePath, $baseLen);
            if (is_dir($filePath)) {
                $zip->addEmptyDir($localPath);
                self::addDirToZip($zip, $filePath, $baseLen);
            } else {
                $zip->addFile($filePath, $localPath);
            }
        }
    }

    private static function rrmdir($dir) {
        if (is_dir($dir)) {
            $objects = scandir($dir);
            foreach ($objects as $object) {
                if ($object != "." && $object != "..") {
                    if (is_dir($dir . "/" . $object)) self::rrmdir($dir . "/" . $object);
                    else unlink($dir . "/" . $object);
                }
            }
            rmdir($dir);
        }
    }
}

$type = $_GET['type'] ?? 'ijop';

if ($type === 'lpq') {
    $headers = ['NSLPQ', 'Nama LPQ', 'Jenjang', 'Wilayah', 'Tgl. IJOP', 'Data', 'Detail'];
    $sampleData = [
        ['401235170001', 'AL-HIDAYAH II', 'Taman Kanak-kanak Al-Qur\'an (TKQ)', 'MOJOWARNO - JOMBANG', '05/11/2025', 'Lengkap', 'Detail'],
        ['401235170002', 'TPQ AL-FALAH', 'Taman Pendidikan Al-Qur\'an (TPQ)', 'JOMBANG - JOMBANG', '10/12/2024', 'Lengkap', 'Detail']
    ];
    XLSXWriter::output('Template_Import_LPQ.xlsx', $headers, $sampleData);
} elseif (in_array($type, ['mdt', 'pdf', 'spm', 'pkpps'])) {
    $titleUpper = strtoupper($type);
    $headers = ['No', 'Nomor Statistik', 'Nama Lembaga', 'Jenjang', 'Alamat', 'Nomor SK', 'Tanggal SK', 'Nomor Piagam', 'Tanggal Piagam', 'Nomor Hp'];
    $sampleData = [
        ['1', '311235170177', 'AL-HIKMAH', 'Ula', 'TANGGUNGAN SANTREN, Diwek, Jombang, Jawa Timur', '', '', '-', '-', ''],
        ['2', '311235170174', 'AL-IMAMY', 'Ula', 'WRINGINPITU, Mojowarno, Jombang, Jawa Timur', '774', '2020-08-24', '-', '-', '085707041261']
    ];
    XLSXWriter::output("Template_Import_{$titleUpper}.xlsx", $headers, $sampleData);
} elseif ($type === 'ijop') {
    // Template 10 Kolom IJOP Daerah
    $headers = ['No.', 'NSPP LAMA', 'NSPP BARU', 'NAMA PESANTREN', 'NAMA PENDIRI', 'ALAMAT', 'KELURAHAN', 'KECAMATAN', 'KABUPATEN/KOTA', 'PROVINSI'];
    $sampleData = [
        ['1', '510035170062', '510035170062', 'PP. UMAR ZAHID', 'KH. UMAR ZAHID', 'Jl. Masjid Umar Zahid Semelo', 'Kayen', 'Bandar Kedung Mulyo', 'Jombang', 'Jawa Timur'],
        ['2', '', '510035170151', 'Al-Ashfiya\'', '', 'Jl. Ki Ageng Core\'an No. 01 RT/RW 003/003', 'Brodot', 'Bandar Kedung Mulyo', 'Jombang', 'Jawa Timur'],
        ['3', '510335170035', '510335170035', 'TARBIYATUL BANAT', 'Syamsul Arifin', 'Dsn. Semelo Rt.07 Rw.01', 'Kayen', 'Bandar Kedung Mulyo', 'Jombang', 'Jawa Timur']
    ];
    XLSXWriter::output('Template_IJOP_Pesantren_10_Kolom.xlsx', $headers, $sampleData);
} else {
    // Template 25 Kolom EMIS Pusat
    $headers = [
        'No.', 'NSPP', 'NAMA PESANTREN', 'STATUS PENGAJUAN', 'TANGGAL SK', 'NOMOR SK',
        'ALAMAT', 'KABUPATEN/KOTA', 'PROVINSI', 'TANGGAL PENGAJUAN', 'TAHUN BERDIRI', 'NAMA PENDIRI',
        'STATUS LAHAN', 'NAMA YAYASAN', 'NPWP', 'NAMA KYAI', 'NIK KYAI', 'JENIS PESANTREN',
        'JENIS PENDIRI', 'AFILIASI ORMAS', 'PETUGAS VISITASI', 'TANGGAL VISITASI', 'TANGGAL VERVAL KAB',
        'TANGGAL VERVAL PROV', 'TANGGAL VERVAL PUSAT'
    ];
    $sampleData = [
        [
            '1', '510235170290', 'Aqobah International School', 'Proses Selesai', '06/11/2025', '36897',
            'Jl. Bakalan no 1 Ngasem Jombok', 'Jombang', 'Jawa Timur', '16/07/2025', '2021', 'YAYASAN AL-AQOBAH AL-HIDAYAH',
            'Hak Milik Lembaga', 'YAYASAN AL-AQOBAH AL-HIDAYAH', '738911650602000', 'H. Ahmad Kanzul Fikri',
            '3517080407870005', 'pesantren_induk', 'Yayasan', 'NAHDLATUL ULAMA (NU)', 'Muhammad Agussalim',
            '15/11/2025', '09/09/2025', '27/10/2025', '30/10/2025'
        ]
    ];
    XLSXWriter::output('Template_EMIS_Pesantren_25_Kolom.xlsx', $headers, $sampleData);
}
