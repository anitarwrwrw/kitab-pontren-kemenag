<?php
// Controller Import Khusus Berkas Excel (.xlsx) Universal - Mendukung Ponpes (IJOP/EMIS), LPQ, MDT, PDF, SPM, & PKPPS

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Audit.php';
require_once __DIR__ . '/../core/SimpleXLSX.php';
require_once __DIR__ . '/../core/Toast.php';

Auth::requireRole(['super_admin']);

$db = Database::getInstance();
$message = '';
$error = '';
$previewData = null;
$previewMode = '';

$targetTarget = strtolower(trim($_GET['target'] ?? $_POST['target_portal'] ?? 'ponpes'));
$validPortals = ['ponpes', 'lpq', 'mdt', 'pdf', 'spm', 'pkpps'];
if (!in_array($targetTarget, $validPortals)) {
    $targetTarget = 'ponpes';
}

$portalMeta = [
    'ponpes' => ['title' => 'Pondok Pesantren', 'icon' => '🕌', 'jenjang' => 'Pesantren', 'redirect' => 'ponpes'],
    'lpq'    => ['title' => 'Lembaga Pendidikan Al-Qur\'an (LPQ)', 'icon' => '📖', 'jenjang' => 'TPQ', 'redirect' => 'lpq'],
    'mdt'    => ['title' => 'Madrasah Diniyah Takmiliyah (MDT)', 'icon' => '🏫', 'jenjang' => 'Nonformal Diniyah', 'redirect' => 'mdt'],
    'pdf'    => ['title' => 'Pendidikan Diniyah Formal (PDF)', 'icon' => '🎓', 'jenjang' => 'Diniyah Formal', 'redirect' => 'pdf'],
    'spm'    => ['title' => 'Satuan Pendidikan Muadalah (SPM)', 'icon' => '📜', 'jenjang' => 'Muadalah', 'redirect' => 'spm'],
    'pkpps'  => ['title' => 'Pendidikan Kesetaraan Pesantren (PKPPS)', 'icon' => '📚', 'jenjang' => 'Kesetaraan', 'redirect' => 'pkpps']
];

$meta = $portalMeta[$targetTarget];

$kecamatanList = $db->query("SELECT id, nama_kecamatan FROM ref_kecamatan")->fetchAll();

function matchKecamatan($text, $kecList) {
    if (empty($text)) return null;
    $text = strtolower(trim($text));
    foreach ($kecList as $k) {
        if (strpos($text, strtolower($k['nama_kecamatan'])) !== false || strtolower($k['nama_kecamatan']) === $text) {
            return $k['id'];
        }
    }
    return null;
}

function parseDate($dateStr) {
    if (empty($dateStr)) return null;
    $dateStr = trim($dateStr);
    if (empty($dateStr) || $dateStr === '-' || $dateStr === '00/00/0000') return null;

    if (is_numeric($dateStr) && (float)$dateStr > 20000 && (float)$dateStr < 70000) {
        $ts = ((float)$dateStr - 25569) * 86400;
        return date('Y-m-d', $ts);
    }

    if (strpos($dateStr, '/') !== false) {
        $parts = explode('/', $dateStr);
        if (count($parts) === 3 && is_numeric($parts[0]) && is_numeric($parts[1]) && is_numeric($parts[2])) {
            if (strlen($parts[0]) === 4) {
                return sprintf('%04d-%02d-%02d', (int)$parts[0], (int)$parts[1], (int)$parts[2]);
            } else {
                return sprintf('%04d-%02d-%02d', (int)$parts[2], (int)$parts[1], (int)$parts[0]);
            }
        }
    }
    
    $ts = strtotime($dateStr);
    return ($ts && $ts > 0 && date('Y', $ts) > 1971) ? date('Y-m-d', $ts) : null;
}

// STEP 1: UPLOAD & PREVIEW DATA EXCEL
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file_import']) && !isset($_POST['confirm_import'])) {
    $file = $_FILES['file_import'];

    if ($file['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if ($ext !== 'xlsx') {
            $error = 'Format file tidak valid! Sistem hanya menerima berkas asli Microsoft Excel (.xlsx)';
            setToast($error, 'error');
        } else {
            $rows = SimpleXLSX::parse($file['tmp_name']);
            if ($rows === false) {
                $error = 'Gagal membaca berkas Excel (.xlsx). Pastikan berkas tidak terkunci atau rusak.';
                setToast($error, 'error');
            } else {
                $mode = $targetTarget;
                if (isset($rows[0])) {
                    $headerRow = array_map(function($val) { return strtoupper(trim($val)); }, $rows[0]);
                    if (in_array('NSPP LAMA', $headerRow) || in_array('NSPP BARU', $headerRow)) {
                        $mode = 'ijop';
                    } elseif (in_array('PETUGAS VISITASI', $headerRow) || in_array('VERVAL PUSAT', $headerRow)) {
                        $mode = 'emis';
                    }
                    array_shift($rows);
                }

                $parsedRows = [];
                foreach ($rows as $idx => $row) {
                    if (count($row) < 1) continue;

                    if ($mode === 'ijop') {
                        $nsppLama = trim($row[1] ?? '');
                        $nsppBaru = trim($row[2] ?? '');
                        $nspp = !empty($nsppBaru) ? $nsppBaru : $nsppLama;
                        $nama = trim($row[3] ?? '');

                        if (empty($nspp) || empty($nama)) continue;

                        $parsedRows[] = [
                            'nspp_lama' => $nsppLama,
                            'nspp_baru' => $nsppBaru,
                            'nama_lembaga' => $nama,
                            'nama_pendiri' => trim($row[4] ?? ''),
                            'alamat' => trim($row[5] ?? ''),
                            'kelurahan' => trim($row[6] ?? ''),
                            'kabupaten' => trim($row[7] ?? ''),
                            'kecamatan' => trim($row[8] ?? ''),
                            'kec_id' => matchKecamatan(trim($row[8] ?? ''), $kecamatanList) ?: matchKecamatan(trim($row[5] ?? ''), $kecamatanList),
                            'status_ijop' => !empty($nsppBaru) ? 'aktif' : 'belum_ijop'
                        ];
                    } elseif ($mode === 'emis') {
                        $nspp = trim($row[1] ?? $row[0]);
                        $nama = trim($row[2] ?? $row[1]);
                        if (empty($nspp) || empty($nama)) continue;

                        $rawTglSk = trim($row[4] ?? '');
                        $rawVisitasi = trim($row[21] ?? '');

                        $parsedRows[] = [
                            'nspp_baru' => $nspp,
                            'nama_lembaga' => $nama,
                            'status_pengajuan' => trim($row[3] ?? ''),
                            'raw_tanggal_sk' => $rawTglSk,
                            'tanggal_sk' => parseDate($rawTglSk),
                            'nomor_sk' => trim($row[5] ?? ''),
                            'alamat' => trim($row[6] ?? ''),
                            'tanggal_pengajuan' => parseDate($row[9] ?? ''),
                            'tahun_berdiri' => trim($row[10] ?? ''),
                            'nama_pendiri' => trim($row[11] ?? ''),
                            'status_lahan' => trim($row[12] ?? ''),
                            'nama_yayasan' => trim($row[13] ?? ''),
                            'npwp' => trim($row[14] ?? ''),
                            'nama_kyai' => trim($row[15] ?? ''),
                            'nik_kyai' => trim($row[16] ?? ''),
                            'jenis_pesantren' => trim($row[17] ?? ''),
                            'jenis_pendiri' => trim($row[18] ?? ''),
                            'afiliasi_ormas' => trim($row[19] ?? ''),
                            'petugas_visitasi' => trim($row[20] ?? ''),
                            'raw_tanggal_visitasi' => $rawVisitasi,
                            'tanggal_visitasi' => parseDate($rawVisitasi),
                            'tanggal_verval_kab' => parseDate($row[22] ?? ''),
                            'tanggal_verval_prov' => parseDate($row[23] ?? ''),
                            'tanggal_verval_pusat' => parseDate($row[24] ?? ''),
                            'kec_id' => matchKecamatan(trim($row[6] ?? ''), $kecamatanList)
                        ];
                    } elseif ($mode === 'lpq') {
                        // OTOMATIS SUPPORT FORMAT SIKAP / EMIS LPQ KEMENAG:
                        // Format A (Sikap/EMIS): [0] NSLPQ, [1] Nama LPQ, [2] Jenjang (e.g. Taman Kanak-kanak Al-Qur`an (TKQ)), [3] Wilayah (MOJOWARNO - JOMBANG), [4] Tgl IJOP (05/11/2025)
                        // Format B (Standard Template): [0] No, [1] NSLPQ, [2] Nama LPQ, [3] Jenjang, [4] Alamat, [5] Kelurahan, [6] Kecamatan, [7] Status

                        $nslpq = '';
                        $nama = '';
                        $rawJenjang = '';
                        $wilayah = '';
                        $tglIjop = '';
                        $alamat = '';
                        $kelurahan = '';
                        $kecName = '';

                        if (is_numeric(trim($row[0] ?? '')) && strlen(trim($row[0])) >= 10) {
                            // Format A: SIKAP / EMIS LPQ (Tanpa Kolom Nomor di paling kiri)
                            $nslpq = trim($row[0]);
                            $nama = trim($row[1] ?? '');
                            $rawJenjang = trim($row[2] ?? '');
                            $wilayah = trim($row[3] ?? '');
                            $tglIjop = parseDate(trim($row[4] ?? ''));
                        } else {
                            // Format B: Template Standard 8 Kolom
                            $nslpq = trim($row[1] ?? $row[0]);
                            $nama = trim($row[2] ?? $row[1]);
                            $rawJenjang = trim($row[3] ?? '');
                            $alamat = trim($row[4] ?? '');
                            $kelurahan = trim($row[5] ?? '');
                            $kecName = trim($row[6] ?? '');
                        }

                        if (empty($nslpq) || empty($nama)) continue;

                        // Extraksi Jenjang LPQ (TKQ, TPQ, TQA, Takhassus)
                        $jenjang = 'tpq';
                        $lowJen = strtolower($rawJenjang);
                        if (strpos($lowJen, 'tkq') !== false || strpos($lowJen, 'kanak') !== false) {
                            $jenjang = 'tkq';
                        } elseif (strpos($lowJen, 'tqa') !== false || strpos($lowJen, 'aliyah') !== false) {
                            $jenjang = 'tqa';
                        } elseif (strpos($lowJen, 'takhassus') !== false) {
                            $jenjang = 'pesantren_takhassus';
                        } elseif (strpos($lowJen, 'tpq') !== false || strpos($lowJen, 'taman pendidikan') !== false) {
                            $jenjang = 'tpq';
                        }

                        // Parse Wilayah jika berformat "KECAMATAN - KABUPATEN" (Contoh: MOJOWARNO - JOMBANG)
                        if (!empty($wilayah)) {
                            $wParts = explode('-', $wilayah);
                            $kecName = trim($wParts[0]);
                        }

                        $parsedRows[] = [
                            'nomor_statistik' => $nslpq,
                            'nama_lembaga' => $nama,
                            'jenjang_lpq' => $jenjang,
                            'raw_jenjang' => $rawJenjang,
                            'alamat' => $alamat ?: $wilayah,
                            'kelurahan' => $kelurahan,
                            'kecamatan' => $kecName,
                            'tgl_ijop' => $tglIjop,
                            'kec_id' => matchKecamatan($kecName, $kecamatanList) ?: matchKecamatan($alamat, $kecamatanList),
                            'status_lembaga' => 'aktif'
                        ];
                    } else {
                        // FORMAT MDT, PDF, SPM, PKPPS (EMIS / SIKAP): 
                        // [0] No, [1] Nomor Statistik, [2] Nama Lembaga, [3] Jenjang, [4] Alamat, [5] Nomor SK, [6] Tanggal SK, [7] Nomor Piagam, [8] Tanggal Piagam, [9] Nomor Hp
                        
                        $colOffset = 0;
                        if (is_numeric(trim($row[0] ?? '')) && strlen(trim($row[0] ?? '')) <= 4) {
                            // Row memuat nomor urut (1, 2, 3...) di col 0
                            $colOffset = 1;
                        }

                        $ns = trim($row[0 + $colOffset] ?? '');
                        $nama = trim($row[1 + $colOffset] ?? '');
                        $rawJenjang = trim($row[2 + $colOffset] ?? '');
                        $alamat = trim($row[3 + $colOffset] ?? '');
                        $noSk = trim($row[4 + $colOffset] ?? '');
                        $tglSk = parseDate(trim($row[5 + $colOffset] ?? ''));
                        $noPiagam = trim($row[6 + $colOffset] ?? '');
                        $tglPiagam = parseDate(trim($row[7 + $colOffset] ?? ''));
                        $noHp = trim($row[8 + $colOffset] ?? '');

                        if (empty($ns) || empty($nama)) continue;

                        $parsedRows[] = [
                            'nomor_statistik' => $ns,
                            'nama_lembaga' => $nama,
                            'jenjang' => $rawJenjang ?: ($portalMeta[$targetTarget]['jenjang'] ?? 'Nonformal Diniyah'),
                            'alamat' => $alamat,
                            'nomor_sk' => $noSk,
                            'tanggal_sk' => $tglSk,
                            'nomor_piagam' => $noPiagam,
                            'tanggal_piagam' => $tglPiagam,
                            'nomor_hp' => $noHp,
                            'kec_id' => matchKecamatan($alamat, $kecamatanList),
                            'status_lembaga' => 'aktif'
                        ];
                    }
                }

                $previewData = $parsedRows;
                $previewMode = $mode;
                $_SESSION['temp_import_data'] = $parsedRows;
                $_SESSION['temp_import_mode'] = $mode;
                $_SESSION['temp_import_target'] = $targetTarget;

                setToast("Preview terbaca! Silakan periksa " . count($parsedRows) . " data sebelum disimpan.", 'info', 'Preview Data Excel');
            }
        }
    }
}

// STEP 2: KONFIRMASI SIMPAN SETELAH PREVIEW
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_import'])) {
    if (!empty($_SESSION['temp_import_data']) && !empty($_SESSION['temp_import_mode'])) {
        $rows = $_SESSION['temp_import_data'];
        $mode = $_SESSION['temp_import_mode'];
        $targetPortal = $_SESSION['temp_import_target'] ?? $targetTarget;
        $importedCount = 0;

        foreach ($rows as $item) {
            if ($mode === 'ijop') {
                $nspp = !empty($item['nspp_baru']) ? $item['nspp_baru'] : $item['nspp_lama'];
                
                $stmt = $db->prepare("
                    INSERT INTO lembaga (nomor_statistik, jenis_portal, jenjang, nama_lembaga, alamat, kelurahan, kecamatan_id)
                    VALUES (:nspp, 'ponpes', 'Pesantren', :nama, :alamat, :kelurahan, :kec_id)
                    ON DUPLICATE KEY UPDATE nama_lembaga = VALUES(nama_lembaga), alamat = VALUES(alamat), kelurahan = VALUES(kelurahan), kecamatan_id = COALESCE(VALUES(kecamatan_id), kecamatan_id)
                ");
                $stmt->execute([':nspp' => $nspp, ':nama' => $item['nama_lembaga'], ':alamat' => $item['alamat'], ':kelurahan' => $item['kelurahan'], ':kec_id' => $item['kec_id']]);

                $lembagaId = $db->lastInsertId() ?: $db->query("SELECT id FROM lembaga WHERE nomor_statistik = '$nspp'")->fetchColumn();

                $stmtDetail = $db->prepare("
                    INSERT INTO ponpes_detail (lembaga_id, nspp_lama, nspp_baru, nama_pendiri, status_ijop)
                    VALUES (:lid, :nlama, :nbaru, :pendiri, :status_ijop)
                    ON DUPLICATE KEY UPDATE nspp_lama = VALUES(nspp_lama), nspp_baru = VALUES(nspp_baru), nama_pendiri = VALUES(nama_pendiri), status_ijop = VALUES(status_ijop)
                ");
                $stmtDetail->execute([':lid' => $lembagaId, ':nlama' => $item['nspp_lama'], ':nbaru' => $item['nspp_baru'], ':pendiri' => $item['nama_pendiri'], ':status_ijop' => $item['status_ijop']]);

                $importedCount++;
            } elseif ($mode === 'emis') {
                $nspp = $item['nspp_baru'];
                
                $stmt = $db->prepare("
                    INSERT INTO lembaga (nomor_statistik, jenis_portal, jenjang, nama_lembaga, alamat, kecamatan_id)
                    VALUES (:nspp, 'ponpes', 'Pesantren', :nama, :alamat, :kec_id)
                    ON DUPLICATE KEY UPDATE nama_lembaga = VALUES(nama_lembaga), alamat = VALUES(alamat), kecamatan_id = COALESCE(VALUES(kecamatan_id), kecamatan_id)
                ");
                $stmt->execute([':nspp' => $nspp, ':nama' => $item['nama_lembaga'], ':alamat' => $item['alamat'], ':kec_id' => $item['kec_id']]);

                $lembagaId = $db->lastInsertId() ?: $db->query("SELECT id FROM lembaga WHERE nomor_statistik = '$nspp'")->fetchColumn();

                $stmtDetail = $db->prepare("
                    INSERT INTO ponpes_detail (
                        lembaga_id, nspp_baru, status_pengajuan, tanggal_sk, nomor_sk, tanggal_pengajuan,
                        tahun_berdiri, nama_pendiri, status_lahan, nama_yayasan, npwp, nama_kyai, nik_kyai,
                        jenis_pesantren, jenis_pendiri, afiliasi_ormas, petugas_visitasi, tanggal_visitasi,
                        tanggal_verval_kab, tanggal_verval_prov, tanggal_verval_pusat, status_ijop
                    ) VALUES (
                        :lid, :nspp, :status_pengajuan, :tanggal_sk, :nomor_sk, :tanggal_pengajuan,
                        :tahun_berdiri, :nama_pendiri, :status_lahan, :nama_yayasan, :npwp, :nama_kyai, :nik_kyai,
                        :jenis_pesantren, :jenis_pendiri, :afiliasi_ormas, :petugas_visitasi, :tanggal_visitasi,
                        :tanggal_verval_kab, :tanggal_verval_prov, :tanggal_verval_pusat, 'aktif'
                    )
                    ON DUPLICATE KEY UPDATE
                        status_pengajuan = VALUES(status_pengajuan), tanggal_sk = VALUES(tanggal_sk), nomor_sk = VALUES(nomor_sk),
                        tanggal_pengajuan = VALUES(tanggal_pengajuan), tahun_berdiri = VALUES(tahun_berdiri), nama_pendiri = VALUES(nama_pendiri),
                        status_lahan = VALUES(status_lahan), nama_yayasan = VALUES(nama_yayasan), npwp = VALUES(npwp), nama_kyai = VALUES(nama_kyai),
                        nik_kyai = VALUES(nik_kyai), jenis_pesantren = VALUES(jenis_pesantren), jenis_pendiri = VALUES(jenis_pendiri),
                        afiliasi_ormas = VALUES(afiliasi_ormas), petugas_visitasi = VALUES(petugas_visitasi), tanggal_visitasi = VALUES(tanggal_visitasi),
                        tanggal_verval_kab = VALUES(tanggal_verval_kab), tanggal_verval_prov = VALUES(tanggal_verval_prov), tanggal_verval_pusat = VALUES(tanggal_verval_pusat),
                        status_ijop = 'aktif'
                ");

                $stmtDetail->execute([
                    ':lid' => $lembagaId,
                    ':nspp' => $nspp,
                    ':status_pengajuan' => $item['status_pengajuan'],
                    ':tanggal_sk' => $item['tanggal_sk'],
                    ':nomor_sk' => $item['nomor_sk'],
                    ':tanggal_pengajuan' => $item['tanggal_pengajuan'],
                    ':tahun_berdiri' => $item['tahun_berdiri'],
                    ':nama_pendiri' => $item['nama_pendiri'],
                    ':status_lahan' => $item['status_lahan'],
                    ':nama_yayasan' => $item['nama_yayasan'],
                    ':npwp' => $item['npwp'],
                    ':nama_kyai' => $item['nama_kyai'],
                    ':nik_kyai' => $item['nik_kyai'],
                    ':jenis_pesantren' => $item['jenis_pesantren'],
                    ':jenis_pendiri' => $item['jenis_pendiri'],
                    ':afiliasi_ormas' => $item['afiliasi_ormas'],
                    ':petugas_visitasi' => $item['petugas_visitasi'],
                    ':tanggal_visitasi' => $item['tanggal_visitasi'],
                    ':tanggal_verval_kab' => $item['tanggal_verval_kab'],
                    ':tanggal_verval_prov' => $item['tanggal_verval_prov'],
                    ':tanggal_verval_pusat' => $item['tanggal_verval_pusat']
                ]);

                $importedCount++;
            } elseif ($mode === 'lpq') {
                $nslpq = $item['nomor_statistik'];
                $stmt = $db->prepare("
                    INSERT INTO lembaga (nomor_statistik, jenis_portal, jenjang, nama_lembaga, alamat, kelurahan, kecamatan_id, status_lembaga)
                    VALUES (:ns, 'lpq', :jenjang, :nama, :alamat, :kelurahan, :kec_id, :status)
                    ON DUPLICATE KEY UPDATE nama_lembaga = VALUES(nama_lembaga), alamat = VALUES(alamat), kelurahan = VALUES(kelurahan), kecamatan_id = COALESCE(VALUES(kecamatan_id), kecamatan_id), status_lembaga = VALUES(status_lembaga)
                ");
                $stmt->execute([
                    ':ns' => $nslpq,
                    ':jenjang' => strtoupper($item['jenjang_lpq']),
                    ':nama' => $item['nama_lembaga'],
                    ':alamat' => $item['alamat'],
                    ':kelurahan' => $item['kelurahan'],
                    ':kec_id' => $item['kec_id'],
                    ':status' => $item['status_lembaga']
                ]);

                $lembagaId = $db->lastInsertId() ?: $db->query("SELECT id FROM lembaga WHERE nomor_statistik = '$nslpq'")->fetchColumn();

                $stmtDetail = $db->prepare("
                    INSERT INTO lpq_detail (lembaga_id, nslpq, jenjang_lpq)
                    VALUES (:lid, :nslpq, :jenjang)
                    ON DUPLICATE KEY UPDATE jenjang_lpq = VALUES(jenjang_lpq)
                ");
                $stmtDetail->execute([':lid' => $lembagaId, ':nslpq' => $nslpq, ':jenjang' => $item['jenjang_lpq']]);

                $importedCount++;
            } else {
                // Portal MDT, PDF, SPM, PKPPS
                $ns = $item['nomor_statistik'];
                $jenjangTarget = !empty($item['jenjang']) ? $item['jenjang'] : ($portalMeta[$targetPortal]['jenjang'] ?? 'Lembaga');

                $stmt = $db->prepare("
                    INSERT INTO lembaga (nomor_statistik, jenis_portal, jenjang, nama_lembaga, alamat, kecamatan_id, status_lembaga)
                    VALUES (:ns, :portal, :jenjang, :nama, :alamat, :kec_id, :status)
                    ON DUPLICATE KEY UPDATE jenis_portal = VALUES(jenis_portal), jenjang = VALUES(jenjang), nama_lembaga = VALUES(nama_lembaga), alamat = VALUES(alamat), kecamatan_id = COALESCE(VALUES(kecamatan_id), kecamatan_id), status_lembaga = VALUES(status_lembaga)
                ");
                $stmt->execute([
                    ':ns' => $ns,
                    ':portal' => $targetPortal,
                    ':jenjang' => $jenjangTarget,
                    ':nama' => $item['nama_lembaga'],
                    ':alamat' => $item['alamat'],
                    ':kec_id' => $item['kec_id'],
                    ':status' => $item['status_lembaga']
                ]);

                $lembagaId = $db->lastInsertId() ?: $db->query("SELECT id FROM lembaga WHERE nomor_statistik = '$ns'")->fetchColumn();

                if ($targetPortal === 'mdt' && $lembagaId) {
                    $stmtDetail = $db->prepare("
                        INSERT INTO mdt_detail (lembaga_id, nomor_sk, tanggal_sk, nomor_piagam, tanggal_piagam, nomor_hp)
                        VALUES (:lid, :nsk, :tsk, :npiagam, :tpiagam, :nhp)
                        ON DUPLICATE KEY UPDATE nomor_sk = VALUES(nomor_sk), tanggal_sk = VALUES(tanggal_sk), nomor_piagam = VALUES(nomor_piagam), tanggal_piagam = VALUES(tanggal_piagam), nomor_hp = VALUES(nomor_hp)
                    ");
                    $stmtDetail->execute([
                        ':lid' => $lembagaId,
                        ':nsk' => $item['nomor_sk'] ?? null,
                        ':tsk' => $item['tanggal_sk'] ?? null,
                        ':npiagam' => $item['nomor_piagam'] ?? null,
                        ':tpiagam' => $item['tanggal_piagam'] ?? null,
                        ':nhp' => $item['nomor_hp'] ?? null
                    ]);
                }

                $importedCount++;
            }
        }

        unset($_SESSION['temp_import_data']);
        unset($_SESSION['temp_import_mode']);
        unset($_SESSION['temp_import_target']);

        Audit::log('lembaga', 0, Auth::user()['id'], "import_excel_$targetPortal", null, ['count' => $importedCount]);
        $message = "Berhasil mengimpor & menyimpan $importedCount data {$portalMeta[$targetPortal]['title']} ke database!";
        setToast($message, 'success', 'Import Berhasil');
    }
}

require_once __DIR__ . '/../views/layout/header.php';
?>

<div class="max-w-5xl mx-auto glass-panel p-6 sm:p-8 rounded-3xl space-y-6">
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between pb-5 border-b border-[#E3E9E9] gap-4">
        <div>
            <div class="flex items-center gap-2.5">
                <span class="p-2 rounded-xl bg-[#EBF2F2] text-[#0D2B33] border border-[#D4E2E2]">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                </span>
                <h1 class="text-xl sm:text-2xl font-extrabold text-[#111C1F]">Import Data <?= htmlspecialchars($meta['title']) ?> (.xlsx)</h1>
            </div>
            <p class="text-xs text-[#5A6B70] mt-1.5 font-medium">Fitur Preview Hasil Parsing Berkas Excel Sebelum Disimpan ke Database</p>
        </div>
        
        <div class="flex items-center gap-2.5 flex-wrap">
            <?php if ($targetTarget === 'ponpes'): ?>
                <a href="index.php?page=download_template&type=ijop" title="Download Template Master IJOP 10 Kolom" class="btn-modern btn-secondary">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    <span>Template IJOP (10 Kolom)</span>
                </a>
                <a href="index.php?page=download_template&type=emis" title="Download Template Detail EMIS 25 Kolom" class="btn-modern btn-primary">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    <span>Template EMIS (25 Kolom)</span>
                </a>
            <?php else: ?>
                <a href="index.php?page=download_template&type=<?= $targetTarget ?>" title="Download Template Format Excel" class="btn-modern btn-primary">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    <span>Download Template Excel (.xlsx)</span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Navigation Tabs / Target Selector -->
    <div class="flex flex-wrap items-center gap-2 pb-4 text-xs border-b border-[#E3E9E9]">
        <span class="text-[#6F8287] font-semibold uppercase tracking-wider text-[10px] mr-1">Pilih Portal:</span>
        <?php foreach ($portalMeta as $pKey => $pVal): ?>
            <a href="index.php?page=import&target=<?= $pKey ?>" class="px-3.5 py-2 rounded-full font-semibold transition flex items-center gap-1.5 whitespace-nowrap <?= $targetTarget === $pKey ? 'bg-[#0D2B33] text-white shadow-sm' : 'bg-[#F3F6F6] text-[#44555A] border border-[#E3E9E9] hover:bg-[#EBF2F2] hover:text-[#0D2B33]' ?>">
                <?= htmlspecialchars($pVal['title']) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if ($message): ?>
        <div class="p-4 rounded-2xl bg-[#EBF5F2] border border-[#B5D6CE] text-[#0F6A58] text-sm flex items-center gap-3">
            <svg class="w-5 h-5 flex-shrink-0 text-[#0F6A58]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <div>
                <div class="font-bold"><?= htmlspecialchars($message) ?></div>
                <a href="index.php?page=<?= $meta['redirect'] ?>" class="text-xs text-[#0D2B33] underline font-semibold mt-1 inline-block">Lihat Hasil di Portal <?= htmlspecialchars($meta['title']) ?> &rarr;</a>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-sm flex items-center gap-3">
            <svg class="w-5 h-5 flex-shrink-0 text-rose-600" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            <div><?= htmlspecialchars($error) ?></div>
        </div>
    <?php endif; ?>

    <?php if (!$previewData): ?>
        <!-- FORM STEP 1: UPLOAD FILE -->
        <form method="POST" enctype="multipart/form-data" class="space-y-6">
            <input type="hidden" name="target_portal" value="<?= $targetTarget ?>">
            <div>
                <label class="block text-xs font-semibold text-[#111C1F] uppercase tracking-wider mb-2">Pilih Berkas Microsoft Excel (.xlsx)</label>
                <input type="file" name="file_import" accept=".xlsx" required class="w-full px-4 py-3.5 rounded-2xl bg-[#F7FAF9] border border-dashed border-[#9CB8BC] text-xs text-[#44555A] file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-[#0D2B33] file:text-white hover:file:bg-[#13434D] file:cursor-pointer transition">
                <p class="text-[11px] text-[#5A6B70] mt-2">*Sistem mendukung format <strong class="text-[#0D2B33]">Template Standard</strong> maupun <strong class="text-[#0D2B33]">Format Ekspor SIKAP / EMIS Kemenag</strong> secara otomatis.</p>
            </div>

            <button type="submit" class="btn-modern btn-primary w-full py-3.5 text-xs">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <span>Cek Preview &amp; Parse Data Excel</span>
            </button>
        </form>
    <?php else: ?>
        <!-- FORM STEP 2: PREVIEW DATA TABEL PARSED -->
        <div class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4 rounded-2xl bg-[#F3F7F7] border border-[#DCE5E5]">
                <div>
                    <div class="text-sm font-bold text-[#111C1F]">Preview Hasil Parsing Excel (Portal: <strong class="text-[#0F6A58]"><?= strtoupper($targetTarget) ?></strong>)</div>
                    <div class="text-xs text-[#5A6B70] mt-0.5">Total <strong class="text-[#0D2B33]"><?= count($previewData) ?> baris data</strong> terdeteksi. Periksa kesesuaian kolom di bawah ini.</div>
                </div>
                <div class="flex items-center gap-2.5">
                    <a href="index.php?page=import&target=<?= $targetTarget ?>" class="btn-modern btn-secondary">Batal</a>
                    <form method="POST">
                        <input type="hidden" name="confirm_import" value="1">
                        <button type="submit" class="btn-modern btn-primary">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            <span>Konfirmasi &amp; Simpan ke Database</span>
                        </button>
                    </form>
                </div>
            </div>

            <div class="glass-panel rounded-2xl border border-white/10 overflow-hidden max-h-[60vh] overflow-y-auto">
                <table class="w-full text-left text-xs text-slate-300">
                    <thead class="bg-emerald-950/90 text-emerald-200 uppercase tracking-wider font-semibold border-b border-white/10 sticky top-0">
                        <tr>
                            <th class="px-3 py-3">No</th>
                            <?php if ($previewMode === 'ijop'): ?>
                                <th class="px-3 py-3">NSPP Lama</th>
                                <th class="px-3 py-3">NSPP Baru</th>
                                <th class="px-3 py-3">Nama Pesantren</th>
                                <th class="px-3 py-3">Nama Pendiri</th>
                                <th class="px-3 py-3">Alamat</th>
                                <th class="px-3 py-3">Kelurahan</th>
                                <th class="px-3 py-3">Kecamatan</th>
                            <?php elseif ($previewMode === 'emis'): ?>
                                <th class="px-3 py-3">NSPP</th>
                                <th class="px-3 py-3">Nama Pesantren</th>
                                <th class="px-3 py-3">No SK</th>
                                <th class="px-3 py-3 text-emerald-400">Tanggal SK</th>
                                <th class="px-3 py-3">Alamat / Kec</th>
                            <?php elseif ($previewMode === 'lpq'): ?>
                                <th class="px-3 py-3">NSLPQ</th>
                                <th class="px-3 py-3">Nama LPQ</th>
                                <th class="px-3 py-3">Jenjang</th>
                                <th class="px-3 py-3">Wilayah</th>
                                <th class="px-3 py-3">Tgl. IJOP</th>
                                <th class="px-3 py-3">Data</th>
                                <th class="px-3 py-3">Detail</th>
                            <?php else: ?>
                                <th class="px-3 py-3">Nomor Statistik</th>
                                <th class="px-3 py-3">Nama Lembaga</th>
                                <th class="px-3 py-3">Jenjang</th>
                                <th class="px-3 py-3">Alamat</th>
                                <th class="px-3 py-3">Nomor SK</th>
                                <th class="px-3 py-3">Tanggal SK</th>
                                <th class="px-3 py-3">Nomor Piagam</th>
                                <th class="px-3 py-3">Tanggal Piagam</th>
                                <th class="px-3 py-3">Nomor Hp</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5 font-mono text-[11px]">
                        <?php foreach ($previewData as $idx => $r): ?>
                            <tr class="hover:bg-emerald-950/40">
                                <td class="px-3 py-2.5 text-slate-400"><?= $idx + 1 ?></td>
                                <?php if ($previewMode === 'ijop'): ?>
                                    <td class="px-3 py-2.5 text-slate-400"><?= htmlspecialchars($r['nspp_lama'] ?: '-') ?></td>
                                    <td class="px-3 py-2.5 font-bold text-emerald-400"><?= htmlspecialchars($r['nspp_baru'] ?: '-') ?></td>
                                    <td class="px-3 py-2.5 font-sans font-bold text-white"><?= htmlspecialchars($r['nama_lembaga']) ?></td>
                                    <td class="px-3 py-2.5 font-sans text-slate-300"><?= htmlspecialchars($r['nama_pendiri'] ?: '-') ?></td>
                                    <td class="px-3 py-2.5 font-sans text-slate-300"><?= htmlspecialchars($r['alamat'] ?: '-') ?></td>
                                    <td class="px-3 py-2.5 font-sans text-slate-300"><?= htmlspecialchars($r['kelurahan'] ?: '-') ?></td>
                                    <td class="px-3 py-2.5 font-sans text-emerald-300"><?= htmlspecialchars($r['kecamatan'] ?: '-') ?></td>
                                <?php elseif ($previewMode === 'emis'): ?>
                                    <td class="px-3 py-2.5 font-bold text-emerald-400"><?= htmlspecialchars($r['nspp_baru']) ?></td>
                                    <td class="px-3 py-2.5 font-sans font-bold text-white"><?= htmlspecialchars($r['nama_lembaga']) ?></td>
                                    <td class="px-3 py-2.5 text-slate-300"><?= htmlspecialchars($r['nomor_sk'] ?: '-') ?></td>
                                    <td class="px-3 py-2.5 bg-emerald-950/30">
                                        <?= $r['tanggal_sk'] ? htmlspecialchars($r['tanggal_sk']) : '<span class="text-amber-400/90 text-[10px] font-sans">-</span>' ?>
                                    </td>
                                    <td class="px-3 py-2.5 font-sans text-slate-300"><?= htmlspecialchars($r['alamat'] ?: '-') ?></td>
                                <?php elseif ($previewMode === 'lpq'): ?>
                                    <td class="px-3 py-2.5 font-bold text-emerald-400"><?= htmlspecialchars($r['nomor_statistik']) ?></td>
                                    <td class="px-3 py-2.5 font-sans font-bold text-white"><?= htmlspecialchars($r['nama_lembaga']) ?></td>
                                    <td class="px-3 py-2.5 font-sans text-cyan-300 font-semibold"><?= htmlspecialchars($r['raw_jenjang'] ?: strtoupper($r['jenjang_lpq'])) ?></td>
                                    <td class="px-3 py-2.5 font-sans text-slate-300"><?= htmlspecialchars($r['alamat'] ?: '-') ?></td>
                                    <td class="px-3 py-2.5 font-sans text-amber-300 font-bold"><?= $r['tgl_ijop'] ? htmlspecialchars($r['tgl_ijop']) : '-' ?></td>
                                    <td class="px-3 py-2.5 font-sans text-emerald-400 font-bold">Lengkap</td>
                                    <td class="px-3 py-2.5 font-sans text-slate-400">Detail</td>
                                <?php else: ?>
                                    <td class="px-3 py-2.5 font-bold text-emerald-400"><?= htmlspecialchars($r['nomor_statistik']) ?></td>
                                    <td class="px-3 py-2.5 font-sans font-bold text-white"><?= htmlspecialchars($r['nama_lembaga']) ?></td>
                                    <td class="px-3 py-2.5 font-sans text-cyan-300 font-semibold"><?= htmlspecialchars($r['jenjang'] ?: '-') ?></td>
                                    <td class="px-3 py-2.5 font-sans text-slate-300"><?= htmlspecialchars($r['alamat'] ?: '-') ?></td>
                                    <td class="px-3 py-2.5 font-sans text-slate-300"><?= htmlspecialchars($r['nomor_sk'] ?: '-') ?></td>
                                    <td class="px-3 py-2.5 font-sans text-amber-300 font-bold"><?= $r['tanggal_sk'] ? htmlspecialchars($r['tanggal_sk']) : '-' ?></td>
                                    <td class="px-3 py-2.5 font-sans text-slate-300"><?= htmlspecialchars($r['nomor_piagam'] ?: '-') ?></td>
                                    <td class="px-3 py-2.5 font-sans text-amber-300 font-bold"><?= $r['tanggal_piagam'] ? htmlspecialchars($r['tanggal_piagam']) : '-' ?></td>
                                    <td class="px-3 py-2.5 font-sans text-emerald-400 font-bold"><?= htmlspecialchars($r['nomor_hp'] ?: '-') ?></td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../views/layout/footer.php'; ?>
