<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Audit.php';

$db = Database::getInstance();
$user = Auth::user();
$role = Auth::role();

$message = '';
$error = '';

// Handle CRUD Actions (Create / Update / Single Delete / Bulk Selected Delete / Delete All)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user && in_array($role, ['super_admin', 'operator_lembaga'])) {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create' || $action === 'update') {
        $id = intval($_POST['id'] ?? 0);
        $nspp = trim($_POST['nomor_statistik'] ?? '');
        $nsppLama = trim($_POST['nspp_lama'] ?? '');
        $nama = trim($_POST['nama_lembaga'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');
        $kelurahan = trim($_POST['kelurahan'] ?? '');
        $kecId = intval($_POST['kecamatan_id'] ?? 0);

        $statusIjop = $_POST['status_ijop'] ?? 'aktif';
        $tglBerakhir = !empty($_POST['tanggal_ijop_berakhir']) ? $_POST['tanggal_ijop_berakhir'] : null;

        $pendiri = trim($_POST['nama_pendiri'] ?? '');
        $kyai = trim($_POST['nama_kyai'] ?? '');
        $nik = trim($_POST['nik_kyai'] ?? '');
        $yayasan = trim($_POST['nama_yayasan'] ?? '');
        $npwp = trim($_POST['npwp'] ?? '');
        $thn = trim($_POST['tahun_berdiri'] ?? '');
        $statusLahan = trim($_POST['status_lahan'] ?? '');
        $jenisPesantren = trim($_POST['jenis_pesantren'] ?? '');
        $jenisPendiri = trim($_POST['jenis_pendiri'] ?? '');
        $afiliasiOrmas = trim($_POST['afiliasi_ormas'] ?? '');

        if (!empty($nspp) && !empty($nama)) {
            if ($action === 'create' && $role === 'super_admin') {
                $stmt = $db->prepare("
                    INSERT INTO lembaga (nomor_statistik, jenis_portal, jenjang, nama_lembaga, alamat, kelurahan, kecamatan_id)
                    VALUES (:nspp, 'ponpes', 'Pesantren', :nama, :alamat, :kelurahan, :kec_id)
                ");
                $stmt->execute([':nspp' => $nspp, ':nama' => $nama, ':alamat' => $alamat, ':kelurahan' => $kelurahan, ':kec_id' => $kecId ?: null]);
                $lid = $db->lastInsertId();

                $stmtDetail = $db->prepare("
                    INSERT INTO ponpes_detail (
                        lembaga_id, nspp_lama, nspp_baru, status_ijop, tanggal_ijop_berakhir, nama_pendiri, nama_kyai, nik_kyai, nama_yayasan, npwp, tahun_berdiri,
                        status_lahan, jenis_pesantren, jenis_pendiri, afiliasi_ormas
                    ) VALUES (
                        :lid, :nlama, :nbaru, :sijop, :tijop, :pendiri, :kyai, :nik, :yayasan, :npwp, :thn,
                        :lahan, :jpes, :jpen, :ormas
                    )
                ");
                $stmtDetail->execute([
                    ':lid' => $lid, ':nlama' => $nsppLama, ':nbaru' => $nspp, ':sijop' => $statusIjop, ':tijop' => $tglBerakhir,
                    ':pendiri' => $pendiri, ':kyai' => $kyai, ':nik' => $nik, ':yayasan' => $yayasan, ':npwp' => $npwp,
                    ':thn' => $thn, ':lahan' => $statusLahan, ':jpes' => $jenisPesantren, ':jpen' => $jenisPendiri, ':ormas' => $afiliasiOrmas
                ]);

                Audit::log('lembaga', $lid, $user['id'], 'create_ponpes', null, $_POST);
                $message = 'Berhasil menambahkan data Pesantren baru!';
            } elseif ($action === 'update') {
                $stmt = $db->prepare("
                    UPDATE lembaga SET nama_lembaga = :nama, alamat = :alamat, kelurahan = :kelurahan, kecamatan_id = :kec_id
                    WHERE id = :id AND jenis_portal = 'ponpes'
                ");
                $stmt->execute([':nama' => $nama, ':alamat' => $alamat, ':kelurahan' => $kelurahan, ':kec_id' => $kecId ?: null, ':id' => $id]);

                $stmtDetail = $db->prepare("
                    UPDATE ponpes_detail SET
                        nspp_lama = :nlama, status_ijop = :sijop, tanggal_ijop_berakhir = :tijop, nama_pendiri = :pendiri, nama_kyai = :kyai, nik_kyai = :nik, nama_yayasan = :yayasan,
                        npwp = :npwp, tahun_berdiri = :thn, status_lahan = :lahan, jenis_pesantren = :jpes,
                        jenis_pendiri = :jpen, afiliasi_ormas = :ormas
                    WHERE lembaga_id = :id
                ");
                $stmtDetail->execute([
                    ':nlama' => $nsppLama, ':sijop' => $statusIjop, ':tijop' => $tglBerakhir, ':pendiri' => $pendiri, ':kyai' => $kyai, ':nik' => $nik, ':yayasan' => $yayasan,
                    ':npwp' => $npwp, ':thn' => $thn, ':lahan' => $statusLahan, ':jpes' => $jenisPesantren,
                    ':jpen' => $jenisPendiri, ':ormas' => $afiliasiOrmas, ':id' => $id
                ]);

                Audit::log('lembaga', $id, $user['id'], 'update_ponpes', null, $_POST);
                $message = 'Berhasil memperbarui profil Pesantren!';
            }
        } else {
            $error = 'NSPP dan Nama Lembaga wajib diisi!';
        }
    } elseif ($action === 'delete' && $role === 'super_admin') {
        $id = intval($_POST['id'] ?? 0);
        $stmt = $db->prepare("DELETE FROM lembaga WHERE id = :id AND jenis_portal = 'ponpes'");
        $stmt->execute([':id' => $id]);
        Audit::log('lembaga', $id, $user['id'], 'delete_ponpes');
        $message = 'Berhasil menghapus data Pesantren!';
    } elseif ($action === 'bulk_delete' && $role === 'super_admin') {
        $selectedIds = $_POST['selected_ids'] ?? [];
        if (!empty($selectedIds) && is_array($selectedIds)) {
            $cleanIds = array_map('intval', $selectedIds);
            $inClause = implode(',', $cleanIds);
            $db->exec("DELETE FROM lembaga WHERE id IN ($inClause) AND jenis_portal = 'ponpes'");
            Audit::log('lembaga', 0, $user['id'], 'bulk_delete_ponpes', null, ['ids' => $cleanIds]);
            $message = 'Berhasil menghapus ' . count($cleanIds) . ' data Pesantren yang dipilih!';
        } else {
            $error = 'Pilih minimal satu data pesantren yang ingin dihapus!';
        }
    } elseif ($action === 'delete_all' && $role === 'super_admin') {
        $db->exec("DELETE FROM lembaga WHERE jenis_portal = 'ponpes'");
        Audit::log('lembaga', 0, $user['id'], 'delete_all_ponpes');
        $message = 'Berhasil menghapus SELURUH data Pesantren!';
    }
}

// Search & Filter
$search = trim($_GET['search'] ?? '');
$kecFilter = intval($_GET['kecamatan_id'] ?? 0);
$statusFilter = trim($_GET['status_ijop'] ?? '');

$db->exec("UPDATE ponpes_detail SET status_ijop = 'kadaluarsa' WHERE tanggal_ijop_berakhir IS NOT NULL AND tanggal_ijop_berakhir < CURDATE() AND status_ijop = 'aktif'");

$query = "
    SELECT l.*, pd.*, k.nama_kecamatan
    FROM lembaga l
    LEFT JOIN ponpes_detail pd ON l.id = pd.lembaga_id
    LEFT JOIN ref_kecamatan k ON l.kecamatan_id = k.id
    WHERE l.jenis_portal = 'ponpes'
";

$params = [];
if (!empty($search)) {
    $query .= " AND (l.nama_lembaga LIKE :s1 OR l.nomor_statistik LIKE :s2 OR pd.nspp_lama LIKE :s3 OR pd.nama_kyai LIKE :s4 OR pd.nama_yayasan LIKE :s5)";
    $like = '%' . $search . '%';
    $params[':s1'] = $like;
    $params[':s2'] = $like;
    $params[':s3'] = $like;
    $params[':s4'] = $like;
    $params[':s5'] = $like;
}
if ($kecFilter > 0) {
    $query .= " AND l.kecamatan_id = :kec_id";
    $params[':kec_id'] = $kecFilter;
}
if (!empty($statusFilter)) {
    if ($statusFilter === 'tidak_aktif') {
        $query .= " AND pd.status_ijop IN ('kadaluarsa', 'belum_ijop')";
    } else {
        $query .= " AND pd.status_ijop = :status_ijop";
        $params[':status_ijop'] = $statusFilter;
    }
}

$query .= " ORDER BY l.id DESC";
$stmt = $db->prepare($query);
$stmt->execute($params);
$ponpesList = $stmt->fetchAll();

$countsIJOP = [
    'aktif' => $db->query("SELECT COUNT(*) FROM ponpes_detail pd JOIN lembaga l ON pd.lembaga_id = l.id WHERE l.jenis_portal = 'ponpes' AND (pd.status_ijop = 'aktif' OR pd.status_ijop IS NULL)")->fetchColumn() ?: 0,
    'kadaluarsa' => $db->query("SELECT COUNT(*) FROM ponpes_detail pd JOIN lembaga l ON pd.lembaga_id = l.id WHERE l.jenis_portal = 'ponpes' AND pd.status_ijop = 'kadaluarsa'")->fetchColumn() ?: 0,
    'belum_ijop' => $db->query("SELECT COUNT(*) FROM ponpes_detail pd JOIN lembaga l ON pd.lembaga_id = l.id WHERE l.jenis_portal = 'ponpes' AND pd.status_ijop = 'belum_ijop'")->fetchColumn() ?: 0,
];

$kecamatanList = $db->query("SELECT * FROM ref_kecamatan ORDER BY nama_kecamatan ASC")->fetchAll();

require_once __DIR__ . '/../views/layout/header.php';
?>

<div class="space-y-6">
    <div class="glass-panel p-6 sm:p-8 rounded-3xl border border-emerald-500/20 shadow-2xl flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2.5">
                <span class="p-2 rounded-xl bg-white/10 text-teal-200 border border-white/15">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V10l7-5 7 5v11M9 21v-6h6v6"/></svg>
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-white">Portal Master IJOP Pondok Pesantren</h1>
            </div>
            <p class="text-xs sm:text-sm text-slate-300 mt-1">Data Legalitas Master IJOP Pesantren & Monitoring Status Berijop (Aktif / Kadaluarsa / Belum IJOP)</p>
        </div>

        <?php if ($role === 'super_admin'): ?>
            <div class="flex items-center gap-2.5 flex-wrap">
                <a href="index.php?page=import" title="Import Berkas Excel" class="btn-modern btn-secondary">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    <span>Import Excel</span>
                </a>
                <button onclick="openModal('addModal')" title="Tambah Pondok Pesantren Baru" class="btn-modern btn-primary">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    <span>Tambah Ponpes</span>
                </button>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($message): ?>
        <div class="p-4 rounded-2xl bg-emerald-950/80 border border-emerald-500/40 text-emerald-300 text-sm flex items-center gap-3">
            <svg class="w-5 h-5 flex-shrink-0 text-emerald-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <div><?= htmlspecialchars($message) ?></div>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="p-4 rounded-2xl bg-rose-950/80 border border-rose-800/40 text-rose-300 text-sm flex items-center gap-3">
            <svg class="w-5 h-5 flex-shrink-0 text-rose-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            <div><?= htmlspecialchars($error) ?></div>
        </div>
    <?php endif; ?>

    <!-- Status IJOP Metric Badges Filter -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <a href="index.php?page=ponpes&status_ijop=aktif" class="glass-panel p-4 rounded-2xl border border-emerald-500/30 flex items-center justify-between hover:border-emerald-500/60 transition <?= $statusFilter === 'aktif' ? 'bg-emerald-950/80 ring-2 ring-emerald-500/50' : '' ?>">
            <div class="flex items-center gap-3">
                <span class="p-2.5 rounded-xl bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
                <div>
                    <div class="text-xs font-bold text-white">Ber-IJOP (Aktif)</div>
                    <div class="text-[10px] text-emerald-400">Legalitas Berlaku</div>
                </div>
            </div>
            <span class="text-xl font-black text-emerald-400 font-mono"><?= number_format($countsIJOP['aktif']) ?></span>
        </a>

        <a href="index.php?page=ponpes&status_ijop=kadaluarsa" class="glass-panel p-4 rounded-2xl border border-rose-500/30 flex items-center justify-between hover:border-rose-500/60 transition <?= $statusFilter === 'kadaluarsa' ? 'bg-rose-950/80 ring-2 ring-rose-500/50' : '' ?>">
            <div class="flex items-center gap-3">
                <span class="p-2.5 rounded-xl bg-rose-500/10 text-rose-400 border border-rose-500/20">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                </span>
                <div>
                    <div class="text-xs font-bold text-white">IJOP Kadaluarsa / Mati</div>
                    <div class="text-[10px] text-rose-400">Perlu Perpanjangan SK</div>
                </div>
            </div>
            <span class="text-xl font-black text-rose-400 font-mono"><?= number_format($countsIJOP['kadaluarsa']) ?></span>
        </a>

        <a href="index.php?page=ponpes&status_ijop=belum_ijop" class="glass-panel p-4 rounded-2xl border border-amber-500/30 flex items-center justify-between hover:border-amber-500/60 transition <?= $statusFilter === 'belum_ijop' ? 'bg-amber-950/80 ring-2 ring-amber-500/50' : '' ?>">
            <div class="flex items-center gap-3">
                <span class="p-2.5 rounded-xl bg-amber-500/10 text-amber-400 border border-amber-500/20">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
                <div>
                    <div class="text-xs font-bold text-white">Belum Ber-IJOP</div>
                    <div class="text-[10px] text-amber-400">Proses Pengajuan</div>
                </div>
            </div>
            <span class="text-xl font-black text-amber-400 font-mono"><?= number_format($countsIJOP['belum_ijop']) ?></span>
        </a>
    </div>

    <!-- Filter & Bulk Delete Action Toolbar -->
    <div class="glass-panel p-4 sm:p-5 rounded-2xl border border-white/10 flex flex-col md:flex-row items-center justify-between gap-4">
        <form method="GET" class="w-full flex flex-wrap items-center gap-2 sm:gap-3">
            <input type="hidden" name="page" value="ponpes">
            <?php if (!empty($statusFilter)): ?>
                <input type="hidden" name="status_ijop" value="<?= htmlspecialchars($statusFilter) ?>">
            <?php endif; ?>
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari NSPP, Pesantren, Pendiri, Kyai..." class="w-full sm:w-72 px-4 py-2.5 rounded-xl bg-slate-900/90 border border-emerald-500/30 text-white text-xs focus:outline-none focus:border-emerald-400">
            
            <select name="kecamatan_id" class="w-full sm:w-52 px-3 py-2.5 rounded-xl bg-slate-900/90 border border-emerald-500/30 text-white text-xs focus:outline-none">
                <option value="0">-- Semua Kecamatan --</option>
                <?php foreach ($kecamatanList as $k): ?>
                    <option value="<?= $k['id'] ?>" <?= $kecFilter == $k['id'] ? 'selected' : '' ?>><?= htmlspecialchars($k['nama_kecamatan']) ?></option>
                <?php endforeach; ?>
            </select>

            <button type="submit" title="Cari & Filter Data" class="btn-modern btn-primary">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <span>Filter</span>
            </button>
            <?php if (!empty($statusFilter) || !empty($search) || $kecFilter > 0): ?>
                <a href="index.php?page=ponpes" class="btn-modern btn-secondary">Reset</a>
            <?php endif; ?>
        </form>

        <?php if ($role === 'super_admin' && !empty($ponpesList)): ?>
            <!-- Admin Bulk Delete Buttons -->
            <div class="flex items-center gap-2.5 w-full md:w-auto justify-end">
                <button type="button" onclick="submitBulkDelete()" title="Hapus Data Pesantren Yang Dicentang" class="btn-modern btn-danger-ghost">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    <span>Hapus Terpilih</span>
                </button>
                <form method="POST" onsubmit="return confirm('PERINGATAN! Apakah Anda yakin ingin menghapus SELURUH data Pondok Pesantren di database?')" class="inline">
                    <input type="hidden" name="action" value="delete_all">
                    <button type="submit" title="Hapus Semuanya" class="btn-modern btn-danger">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        <span>Hapus Semua</span>
                    </button>
                </form>
            </div>
        <?php endif; ?>
    </div>

    <!-- Master IJOP Table dengan Checkbox Bulk Action -->
    <form id="bulkDeleteForm" method="POST">
        <input type="hidden" name="action" value="bulk_delete">
        <div class="glass-panel rounded-3xl border border-white/10 overflow-hidden shadow-2xl">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-300 min-w-[1000px]">
                    <thead class="bg-emerald-950/80 text-emerald-200 uppercase tracking-wider font-semibold border-b border-white/10">
                        <tr>
                            <?php if ($role === 'super_admin'): ?>
                                <th class="px-3 py-3.5 text-center w-10">
                                    <input type="checkbox" id="selectAll" onclick="toggleSelectAll(this)" class="rounded bg-slate-900 border-emerald-500/40 text-emerald-600 focus:ring-0">
                                </th>
                            <?php endif; ?>
                            <th class="px-3 py-3.5 text-center">No</th>
                            <th class="px-3 py-3.5 text-center">Status IJOP</th>
                            <th class="px-4 py-3.5">NSPP Lama</th>
                            <th class="px-4 py-3.5">NSPP Baru</th>
                            <th class="px-4 py-3.5">Nama Pesantren</th>
                            <th class="px-4 py-3.5">Nama Pendiri</th>
                            <th class="px-4 py-3.5">Alamat Lengkap</th>
                            <th class="px-4 py-3.5">Kecamatan</th>
                            <th class="px-4 py-3.5 text-center">Aksi & Detail</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5">
                        <?php if (empty($ponpesList)): ?>
                            <tr>
                                <td colspan="<?= $role === 'super_admin' ? 10 : 9 ?>" class="px-4 py-8 text-center text-slate-500">Belum ada data IJOP Pondok Pesantren terdaftar.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($ponpesList as $idx => $p): ?>
                                <tr class="hover:bg-emerald-950/30 transition">
                                    <?php if ($role === 'super_admin'): ?>
                                        <td class="px-3 py-3.5 text-center">
                                            <input type="checkbox" name="selected_ids[]" value="<?= $p['id'] ?>" class="item-checkbox rounded bg-slate-900 border-emerald-500/40 text-emerald-600 focus:ring-0">
                                        </td>
                                    <?php endif; ?>
                                    <td class="px-3 py-3.5 text-center font-mono text-slate-400"><?= $idx + 1 ?></td>
                                    <td class="px-3 py-3.5 text-center whitespace-nowrap">
                                        <?php 
                                            $s = $p['status_ijop'] ?: 'aktif'; 
                                            if ($s === 'aktif'): 
                                        ?>
                                            <span title="Status IJOP: Aktif" class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-emerald-500/15 text-emerald-400 border border-emerald-500/30">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            </span>
                                        <?php elseif ($s === 'kadaluarsa'): ?>
                                            <span title="Status IJOP: Kadaluarsa / Mati" class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-rose-500/15 text-rose-400 border border-rose-500/30">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                            </span>
                                        <?php else: ?>
                                            <span title="Status IJOP: Belum Ber-IJOP" class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-amber-500/15 text-amber-400 border border-amber-500/30">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-3.5 font-mono text-slate-400"><?= htmlspecialchars($p['nspp_lama'] ?: '-') ?></td>
                                    <td class="px-4 py-3.5 font-mono font-bold text-emerald-400"><?= htmlspecialchars($p['nomor_statistik']) ?></td>
                                    <td class="px-4 py-3.5 font-bold text-white"><?= htmlspecialchars($p['nama_lembaga']) ?></td>
                                    <td class="px-4 py-3.5 text-slate-300"><?= htmlspecialchars($p['nama_pendiri'] ?: '-') ?></td>
                                    <td class="px-4 py-3.5 text-slate-300">
                                        <div><?= htmlspecialchars($p['alamat'] ?: '-') ?></div>
                                        <div class="text-[10px] text-slate-400"><?= htmlspecialchars($p['kelurahan'] ?: '') ?></div>
                                    </td>
                                    <td class="px-4 py-3.5 text-emerald-300 font-medium"><?= htmlspecialchars($p['nama_kecamatan'] ?: '-') ?></td>
                                    <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                        <div class="flex items-center justify-center gap-2">
                                            <button type="button" onclick="viewDetail(<?= htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8') ?>)" title="Lihat Detail EMIS 25 Fields Berelasi" class="btn-icon-circle">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            </button>

                                            <?php if (in_array($role, ['super_admin', 'operator_lembaga'])): ?>
                                                <button type="button" onclick="editPonpes(<?= htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8') ?>)" title="Edit Profil Pesantren" class="btn-icon-circle">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </form>
</div>

<!-- Modal 1: Detail Pesantren Complete (25 Fields EMIS Berelasi) -->
<div id="detailModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/75 backdrop-blur-md p-4">
    <div class="glass-panel w-full max-w-4xl p-6 sm:p-8 rounded-3xl border border-emerald-500/30 shadow-2xl max-h-[90vh] overflow-y-auto space-y-6">
        <div class="flex items-center justify-between pb-4 border-b border-white/10">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center text-xl">📜</div>
                <div>
                    <h3 id="detNama" class="text-xl font-extrabold text-white">Detail Pesantren</h3>
                    <p class="text-xs text-emerald-400 font-mono mt-0.5">NSPP BARU: <span id="detNspp" class="font-bold"></span> | NSPP LAMA: <span id="detNsppLama" class="text-slate-300"></span></p>
                </div>
            </div>
            <button onclick="closeModal('detailModal')" class="text-slate-400 hover:text-white text-2xl font-bold">&times;</button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs text-slate-300">
            <div class="glass-panel p-5 rounded-2xl border border-white/10 space-y-3">
                <div class="text-xs font-extrabold text-amber-400 uppercase tracking-wider pb-2 border-b border-white/10 flex items-center gap-1.5">
                    <span>👤</span> Pengasuh, Pendiri, & Yayasan
                </div>
                <div class="grid grid-cols-3 gap-2"><span class="text-slate-400">Nama Kyai:</span><span id="detKyai" class="col-span-2 font-bold text-white"></span></div>
                <div class="grid grid-cols-3 gap-2"><span class="text-slate-400">NIK Kyai:</span><span id="detNik" class="col-span-2 font-mono text-emerald-400"></span></div>
                <div class="grid grid-cols-3 gap-2"><span class="text-slate-400">Pendiri:</span><span id="detPendiri" class="col-span-2 text-slate-200"></span></div>
                <div class="grid grid-cols-3 gap-2"><span class="text-slate-400">Yayasan:</span><span id="detYayasan" class="col-span-2 text-slate-200"></span></div>
                <div class="grid grid-cols-3 gap-2"><span class="text-slate-400">NPWP:</span><span id="detNpwp" class="col-span-2 font-mono text-slate-300"></span></div>
                <div class="grid grid-cols-3 gap-2"><span class="text-slate-400">Afiliasi Ormas:</span><span id="detOrmas" class="col-span-2 font-bold text-amber-300"></span></div>
            </div>

            <div class="glass-panel p-5 rounded-2xl border border-white/10 space-y-3">
                <div class="text-xs font-extrabold text-cyan-400 uppercase tracking-wider pb-2 border-b border-white/10 flex items-center gap-1.5">
                    <span>📋</span> Legalitas SK & Timeline Verval EMIS
                </div>
                <div class="grid grid-cols-3 gap-2"><span class="text-slate-400">Status SK:</span><span id="detStatusSK" class="col-span-2 font-bold text-emerald-300"></span></div>
                <div class="grid grid-cols-3 gap-2"><span class="text-slate-400">Nomor SK:</span><span id="detNoSK" class="col-span-2 font-mono text-slate-200"></span></div>
                <div class="grid grid-cols-3 gap-2"><span class="text-slate-400">Tanggal SK:</span><span id="detTglSK" class="col-span-2 text-slate-300"></span></div>
                <div class="grid grid-cols-3 gap-2"><span class="text-slate-400">Visitasi:</span><span id="detVisitasi" class="col-span-2 text-slate-300"></span></div>
                <div class="grid grid-cols-3 gap-2"><span class="text-slate-400">Verval Kab/Prov:</span><span id="detVerval" class="col-span-2 text-slate-300"></span></div>
                <div class="grid grid-cols-3 gap-2"><span class="text-slate-400">Verval Pusat:</span><span id="detVervalPusat" class="col-span-2 font-semibold text-emerald-400"></span></div>
            </div>
        </div>

        <div class="glass-panel p-5 rounded-2xl border border-white/10 space-y-3 text-xs">
            <div class="text-xs font-extrabold text-emerald-400 uppercase tracking-wider pb-2 border-b border-white/10 flex items-center gap-1.5">
                <span>📍</span> Wilayah Lokasi & Karakteristik Pesantren
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-slate-300">
                <div><strong>Alamat Lengkap:</strong> <span id="detAlamat" class="text-white"></span></div>
                <div><strong>Kelurahan / Kecamatan:</strong> <span id="detWilayah" class="text-emerald-300"></span></div>
                <div><strong>Tahun Berdiri / Lahan:</strong> <span id="detThnLahan" class="text-slate-200"></span></div>
                <div><strong>Jenis Pesantren / Pendiri:</strong> <span id="detJenis" class="text-slate-200"></span></div>
            </div>
        </div>

        <div class="flex justify-end pt-2">
            <button onclick="closeModal('detailModal')" class="btn-modern btn-secondary">Tutup</button>
        </div>
    </div>
</div>

<!-- Modal 2: Form Tambah / Edit Data Pesantren -->
<div id="addModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-sm p-4">
    <div class="glass-panel w-full max-w-3xl p-6 sm:p-8 rounded-3xl border border-emerald-500/30 shadow-2xl max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-white/10">
            <h3 id="modalTitle" class="text-lg font-extrabold text-white">Tambah Pondok Pesantren</h3>
            <button onclick="closeModal('addModal')" class="text-slate-400 hover:text-white text-xl font-bold">&times;</button>
        </div>

        <form method="POST" class="space-y-4">
            <input type="hidden" name="action" id="formAction" value="create">
            <input type="hidden" name="id" id="ponpesId" value="">

            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Status IJOP</label>
                    <select name="status_ijop" id="statusIjop" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-emerald-500/30 text-white text-xs">
                        <option value="aktif">Aktif</option>
                        <option value="kadaluarsa">Kadaluarsa / Mati</option>
                        <option value="belum_ijop">Belum IJOP</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">NSPP Baru</label>
                    <input type="text" name="nomor_statistik" id="nspp" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-emerald-500/30 text-white text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">NSPP Lama</label>
                    <input type="text" name="nspp_lama" id="nsppLama" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-emerald-500/30 text-white text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Tgl IJOP Berakhir</label>
                    <input type="date" name="tanggal_ijop_berakhir" id="tglBerakhir" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-emerald-500/30 text-white text-xs">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Nama Pesantren</label>
                <input type="text" name="nama_lembaga" id="nama" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-emerald-500/30 text-white text-xs">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Nama Kyai / Pengasuh</label>
                    <input type="text" name="nama_kyai" id="kyai" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-emerald-500/30 text-white text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">NIK Kyai</label>
                    <input type="text" name="nik_kyai" id="nik" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-emerald-500/30 text-white text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Nama Pendiri</label>
                    <input type="text" name="nama_pendiri" id="pendiri" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-emerald-500/30 text-white text-xs">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Nama Yayasan</label>
                    <input type="text" name="nama_yayasan" id="yayasan" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-emerald-500/30 text-white text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">NPWP Yayasan</label>
                    <input type="text" name="npwp" id="npwp" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-emerald-500/30 text-white text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Afiliasi Ormas</label>
                    <input type="text" name="afiliasi_ormas" id="ormas" placeholder="NAHDLATUL ULAMA (NU)" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-emerald-500/30 text-white text-xs">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Tahun Berdiri</label>
                    <input type="text" name="tahun_berdiri" id="thn" placeholder="2021" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-emerald-500/30 text-white text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Status Lahan</label>
                    <input type="text" name="status_lahan" id="lahan" placeholder="Hak Milik Lembaga" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-emerald-500/30 text-white text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Jenis Pesantren</label>
                    <input type="text" name="jenis_pesantren" id="jpes" placeholder="pesantren_induk" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-emerald-500/30 text-white text-xs">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Kelurahan / Desa</label>
                    <input type="text" name="kelurahan" id="kelurahan" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-emerald-500/30 text-white text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Jenis Pendiri</label>
                    <input type="text" name="jenis_pendiri" id="jpen" placeholder="Yayasan" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-emerald-500/30 text-white text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Kecamatan</label>
                    <select name="kecamatan_id" id="kecId" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-emerald-500/30 text-white text-xs">
                        <option value="">-- Pilih Kecamatan --</option>
                        <?php foreach ($kecamatanList as $k): ?>
                            <option value="<?= $k['id'] ?>"><?= htmlspecialchars($k['nama_kecamatan']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Alamat Lengkap</label>
                <textarea name="alamat" id="alamat" rows="2" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-emerald-500/30 text-white text-xs"></textarea>
            </div>

            <div class="pt-4 flex justify-end gap-3">
                <button type="button" onclick="closeModal('addModal')" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-semibold">❌ Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shadow-lg">💾 Simpan Data</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openModal(id) { document.getElementById(id).classList.remove('hidden'); }
    function closeModal(id) { document.getElementById(id).classList.add('hidden'); }

    function toggleSelectAll(master) {
        const checkboxes = document.querySelectorAll('.item-checkbox');
        checkboxes.forEach(cb => cb.checked = master.checked);
    }

    function submitBulkDelete() {
        const checked = document.querySelectorAll('.item-checkbox:checked');
        if (checked.length === 0) {
            alert('Silakan centang minimal satu data pesantren yang ingin dihapus!');
            return;
        }
        if (confirm('Apakah Anda yakin ingin menghapus ' + checked.length + ' data pesantren yang dicentang?')) {
            document.getElementById('bulkDeleteForm').submit();
        }
    }

    function formatDate(d) {
        if (!d || d === '1970-01-01' || d === '0000-00-00') return '-';
        return d;
    }

    function viewDetail(p) {
        document.getElementById('detNama').innerText = p.nama_lembaga || '-';
        document.getElementById('detNspp').innerText = p.nomor_statistik || '-';
        document.getElementById('detNsppLama').innerText = p.nspp_lama || '-';
        document.getElementById('detKyai').innerText = p.nama_kyai || '-';
        document.getElementById('detNik').innerText = p.nik_kyai || '-';
        document.getElementById('detPendiri').innerText = p.nama_pendiri || '-';
        document.getElementById('detYayasan').innerText = p.nama_yayasan || '-';
        document.getElementById('detNpwp').innerText = p.npwp || '-';
        document.getElementById('detOrmas').innerText = p.afiliasi_ormas || '-';

        document.getElementById('detStatusSK').innerText = (p.status_pengajuan || 'Proses Selesai') + ' (' + (p.status_ijop ? p.status_ijop.toUpperCase() : 'AKTIF') + ')';
        document.getElementById('detNoSK').innerText = p.nomor_sk || '-';
        document.getElementById('detTglSK').innerText = formatDate(p.tanggal_sk);
        
        var visDate = formatDate(p.tanggal_visitasi);
        document.getElementById('detVisitasi').innerText = (p.petugas_visitasi || '-') + (visDate !== '-' ? ' (' + visDate + ')' : '');
        
        var kabDate = formatDate(p.tanggal_verval_kab);
        var provDate = formatDate(p.tanggal_verval_prov);
        document.getElementById('detVerval').innerText = 'Kab: ' + kabDate + ' | Prov: ' + provDate;
        document.getElementById('detVervalPusat').innerText = formatDate(p.tanggal_verval_pusat);

        document.getElementById('detAlamat').innerText = p.alamat || '-';
        document.getElementById('detWilayah').innerText = (p.kelurahan ? p.kelurahan + ', ' : '') + (p.nama_kecamatan ? 'Kec. ' + p.nama_kecamatan : '-');
        document.getElementById('detThnLahan').innerText = (p.tahun_berdiri || '-') + ' / ' + (p.status_lahan || 'Hak Milik Lembaga');
        document.getElementById('detJenis').innerText = (p.jenis_pesantren || 'pesantren_induk') + ' / ' + (p.jenis_pendiri || 'Yayasan');

        openModal('detailModal');
    }

    function editPonpes(p) {
        document.getElementById('modalTitle').innerText = 'Edit Profile Ponpes';
        document.getElementById('formAction').value = 'update';
        document.getElementById('ponpesId').value = p.id;
        document.getElementById('statusIjop').value = p.status_ijop || 'aktif';
        document.getElementById('tglBerakhir').value = p.tanggal_ijop_berakhir || '';
        document.getElementById('nspp').value = p.nomor_statistik || '';
        document.getElementById('nsppLama').value = p.nspp_lama || '';
        document.getElementById('nspp').readOnly = true;
        document.getElementById('nama').value = p.nama_lembaga || '';
        document.getElementById('kyai').value = p.nama_kyai || '';
        document.getElementById('nik').value = p.nik_kyai || '';
        document.getElementById('pendiri').value = p.nama_pendiri || '';
        document.getElementById('yayasan').value = p.nama_yayasan || '';
        document.getElementById('npwp').value = p.npwp || '';
        document.getElementById('ormas').value = p.afiliasi_ormas || '';
        document.getElementById('thn').value = p.tahun_berdiri || '';
        document.getElementById('lahan').value = p.status_lahan || '';
        document.getElementById('jpes').value = p.jenis_pesantren || '';
        document.getElementById('jpen').value = p.jenis_pendiri || '';
        document.getElementById('kelurahan').value = p.kelurahan || '';
        document.getElementById('kecId').value = p.kecamatan_id || '';
        document.getElementById('alamat').value = p.alamat || '';
        openModal('addModal');
    }
</script>

<?php require_once __DIR__ . '/../views/layout/footer.php'; ?>
