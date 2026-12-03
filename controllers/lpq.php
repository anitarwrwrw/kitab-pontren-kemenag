<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Audit.php';

$db = Database::getInstance();
$user = Auth::user();
$role = Auth::role();

$message = '';
$error = '';

$metodeMembacaOptions = [
    "Iqro'",
    "Qiroati",
    "Ummi",
    "Tilawati",
    "An-Nahdliyah",
    "Yanbu'a",
    "Baghdadiyah",
    "Al-Barqy",
    "Wafa",
    "QRQ (Quantum Reading Qur'an)",
    "Dirosa",
];

// Handle CRUD & Approval Workflow (Kecamatan -> Kabupaten)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user) {
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $id = intval($_POST['id'] ?? 0);
        $nslpq = trim($_POST['nomor_statistik'] ?? '');
        $nama = trim($_POST['nama_lembaga'] ?? '');
        $jenjangLpq = strtolower(trim($_POST['jenjang_lpq'] ?? 'tpq'));
        $metodeMembaca = trim($_POST['metode_membaca'] ?? '');
        if (!in_array($metodeMembaca, $metodeMembacaOptions, true)) {
            $metodeMembaca = null;
        }
        $alamat = trim($_POST['alamat'] ?? '');
        $kecId = intval($_POST['kecamatan_id'] ?? 0);
        $statusLembaga = $_POST['status_lembaga'] ?? 'aktif';

        if (!empty($nslpq) && !empty($nama)) {
            if ($action === 'create' && in_array($role, ['super_admin', 'operator_lembaga'])) {
                $stmt = $db->prepare("
                    INSERT INTO lembaga (nomor_statistik, jenis_portal, jenjang, nama_lembaga, alamat, kecamatan_id, status_lembaga)
                    VALUES (:nslpq, 'lpq', :jenjang, :nama, :alamat, :kec_id, :status)
                ");
                $stmt->execute([':nslpq' => $nslpq, ':jenjang' => strtoupper($jenjangLpq), ':nama' => $nama, ':alamat' => $alamat, ':kec_id' => $kecId ?: null, ':status' => $statusLembaga]);
                $lid = $db->lastInsertId();

                $stmtDetail = $db->prepare("
                    INSERT INTO lpq_detail (lembaga_id, nslpq, jenjang_lpq, metode_membaca)
                    VALUES (:lid, :nslpq, :jenjang, :metode)
                ");
                $stmtDetail->execute([':lid' => $lid, ':nslpq' => $nslpq, ':jenjang' => $jenjangLpq, ':metode' => $metodeMembaca]);

                Audit::log('lembaga', $lid, $user['id'], 'create_lpq', null, $_POST);
                $message = 'Berhasil menambahkan data LPQ baru!';
            } elseif ($action === 'update' && in_array($role, ['super_admin', 'admin', 'operator_lembaga'])) {
                $stmt = $db->prepare("
                    UPDATE lembaga SET nama_lembaga = :nama, alamat = :alamat, kecamatan_id = :kec_id, status_lembaga = :status
                    WHERE id = :id AND jenis_portal = 'lpq'
                ");
                $stmt->execute([':nama' => $nama, ':alamat' => $alamat, ':kec_id' => $kecId ?: null, ':status' => $statusLembaga, ':id' => $id]);

                $stmtDetail = $db->prepare("
                    INSERT INTO lpq_detail (lembaga_id, nslpq, jenjang_lpq, metode_membaca)
                    VALUES (:lid, :nslpq, :jenjang, :metode)
                    ON DUPLICATE KEY UPDATE jenjang_lpq = VALUES(jenjang_lpq), metode_membaca = VALUES(metode_membaca)
                ");
                $stmtDetail->execute([':lid' => $id, ':nslpq' => $nslpq, ':jenjang' => $jenjangLpq, ':metode' => $metodeMembaca]);

                Audit::log('lembaga', $id, $user['id'], 'update_lpq', null, $_POST);
                $message = 'Berhasil memperbarui data LPQ!';
            }
        }
    } elseif ($action === 'delete' && $role === 'super_admin') {
        $id = intval($_POST['id'] ?? 0);
        $stmt = $db->prepare("DELETE FROM lembaga WHERE id = :id AND jenis_portal = 'lpq'");
        $stmt->execute([':id' => $id]);
        Audit::log('lembaga', $id, $user['id'], 'delete_lpq');
        $message = 'Berhasil menghapus data LPQ!';
    }
}

// Search & Filter
$search = trim($_GET['search'] ?? '');
$jenjangFilter = trim($_GET['jenjang_lpq'] ?? '');
$kecFilter = intval($_GET['kecamatan_id'] ?? 0);
$statusFilter = trim($_GET['status_lembaga'] ?? '');

$query = "
    SELECT l.*, ld.*, k.nama_kecamatan
    FROM lembaga l
    LEFT JOIN lpq_detail ld ON l.id = ld.lembaga_id
    LEFT JOIN ref_kecamatan k ON l.kecamatan_id = k.id
    WHERE l.jenis_portal = 'lpq'
";

$params = [];
if (!empty($search)) {
    $query .= " AND (l.nama_lembaga LIKE :s1 OR l.nomor_statistik LIKE :s2)";
    $like = '%' . $search . '%';
    $params[':s1'] = $like;
    $params[':s2'] = $like;
}
if (!empty($jenjangFilter)) {
    $query .= " AND ld.jenjang_lpq = :jenjang";
    $params[':jenjang'] = $jenjangFilter;
}
if ($kecFilter > 0) {
    $query .= " AND l.kecamatan_id = :kec_id";
    $params[':kec_id'] = $kecFilter;
}
if ($statusFilter === 'aktif') {
    $query .= " AND l.status_lembaga IN ('aktif', 'aktif_dalam_catatan')";
} elseif ($statusFilter === 'tidak_aktif') {
    $query .= " AND l.status_lembaga = 'tidak_aktif'";
}

$query .= " ORDER BY l.id DESC";
$stmt = $db->prepare($query);
$stmt->execute($params);
$lpqList = $stmt->fetchAll();

$kecamatanList = $db->query("SELECT * FROM ref_kecamatan ORDER BY nama_kecamatan ASC")->fetchAll();

require_once __DIR__ . '/../views/layout/header.php';
?>

<div class="space-y-6">
    <!-- Header Page Title -->
    <div class="glass-panel p-6 sm:p-8 rounded-3xl border border-cyan-500/20 shadow-2xl flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2.5">
                <span class="p-2 rounded-xl bg-[#EBF2F2] text-[#0D2B33] border border-[#D4E2E2]">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-white">Portal LPQ (TKQ / TPQ / TQA / Takhassus)</h1>
            </div>
            <p class="text-xs sm:text-sm text-slate-300 mt-1">Lembaga Pendidikan Al-Qur'an terpadu dengan Verval Berjenjang Koordinator Kecamatan</p>
        </div>

        <?php if (in_array($role, ['super_admin', 'operator_lembaga'])): ?>
            <div class="flex items-center gap-2.5 flex-wrap">
                <?php if ($role === 'super_admin'): ?>
                    <a href="index.php?page=import&target=lpq" title="Import Berkas Excel LPQ" class="btn-modern btn-secondary">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                        <span>Import Excel</span>
                    </a>
                <?php endif; ?>
                <button onclick="openModal('addModal')" class="btn-modern btn-primary">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    <span>Tambah LPQ Baru</span>
                </button>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($message): ?>
        <div class="p-4 rounded-2xl bg-[#EBF5F2] border border-[#B5D6CE] text-[#0F6A58] text-sm flex items-center gap-3">
            <svg class="w-5 h-5 flex-shrink-0 text-[#0F6A58]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <div><?= htmlspecialchars($message) ?></div>
        </div>
    <?php endif; ?>

    <!-- Filter Bar -->
    <div class="glass-panel p-4 sm:p-5 rounded-2xl border border-white/10 flex flex-col md:flex-row items-center justify-between gap-4">
        <form method="GET" class="w-full flex flex-col sm:flex-row items-center gap-3">
            <input type="hidden" name="page" value="lpq">
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari NSLPQ, Nama LPQ/TPQ..." class="w-full sm:w-64 px-4 py-2.5 rounded-xl bg-slate-900/90 border border-cyan-500/30 text-white text-xs focus:outline-none focus:border-cyan-400">
            
            <select name="jenjang_lpq" class="w-full sm:w-44 px-4 py-2.5 rounded-xl bg-slate-900/90 border border-cyan-500/30 text-white text-xs focus:outline-none">
                <option value="">-- Semua Jenjang --</option>
                <option value="tkq" <?= $jenjangFilter == 'tkq' ? 'selected' : '' ?>>TKQ</option>
                <option value="tpq" <?= $jenjangFilter == 'tpq' ? 'selected' : '' ?>>TPQ</option>
                <option value="tqa" <?= $jenjangFilter == 'tqa' ? 'selected' : '' ?>>TQA</option>
                <option value="pesantren_takhassus" <?= $jenjangFilter == 'pesantren_takhassus' ? 'selected' : '' ?>>Takhassus Al-Qur'an</option>
            </select>

            <select name="kecamatan_id" class="w-full sm:w-48 px-4 py-2.5 rounded-xl bg-slate-900/90 border border-cyan-500/30 text-white text-xs focus:outline-none">
                <option value="0">-- Semua Kecamatan --</option>
                <?php foreach ($kecamatanList as $k): ?>
                    <option value="<?= $k['id'] ?>" <?= $kecFilter == $k['id'] ? 'selected' : '' ?>><?= htmlspecialchars($k['nama_kecamatan']) ?></option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="btn-modern btn-primary w-full sm:w-auto">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <span>Filter</span>
            </button>
        </form>
    </div>

    <!-- Data Table LPQ -->
    <?php $canEditLpq = in_array($role, ['super_admin', 'admin', 'operator_lembaga']); ?>
    <div class="glass-panel rounded-3xl border border-white/10 overflow-hidden shadow-2xl">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-300">
                <thead class="bg-cyan-950/80 text-cyan-200 uppercase tracking-wider font-semibold border-b border-white/10">
                    <tr>
                        <th class="px-4 py-3.5">No</th>
                        <th class="px-4 py-3.5">NSLPQ</th>
                        <th class="px-4 py-3.5">Nama LPQ</th>
                        <th class="px-4 py-3.5">Jenjang</th>
                        <th class="px-4 py-3.5">Metode Membaca</th>
                        <th class="px-4 py-3.5">Kecamatan</th>
                        <th class="px-4 py-3.5">Status Lembaga</th>
                        <?php if ($canEditLpq): ?>
                            <th class="px-4 py-3.5 text-center">Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    <?php if (empty($lpqList)): ?>
                        <tr>
                            <td colspan="<?= $canEditLpq ? 8 : 7 ?>" class="px-4 py-8 text-center text-slate-500">Belum ada data LPQ yang terdaftar.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($lpqList as $idx => $l): ?>
                            <tr class="hover:bg-cyan-950/30 transition">
                                <td class="px-4 py-3.5 font-mono text-slate-400"><?= $idx + 1 ?></td>
                                <td class="px-4 py-3.5 font-mono font-bold text-cyan-400"><?= htmlspecialchars($l['nomor_statistik']) ?></td>
                                <td class="px-4 py-3.5 font-bold text-white"><?= htmlspecialchars($l['nama_lembaga']) ?></td>
                                <td class="px-4 py-3.5"><span class="uppercase font-semibold text-cyan-300"><?= htmlspecialchars($l['jenjang_lpq'] ?: 'TPQ') ?></span></td>
                                <td class="px-4 py-3.5 text-slate-200"><?= htmlspecialchars($l['metode_membaca'] ?: '-') ?></td>
                                <td class="px-4 py-3.5"><?= htmlspecialchars($l['nama_kecamatan'] ?: '-') ?></td>
                                <td class="px-4 py-3.5">
                                    <?php if ($l['status_lembaga'] === 'aktif'): ?>
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-semibold bg-emerald-500/10 text-emerald-300 border border-emerald-500/30">Aktif</span>
                                    <?php elseif ($l['status_lembaga'] === 'aktif_dalam_catatan'): ?>
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-semibold bg-amber-500/10 text-amber-300 border border-amber-500/30">Aktif Dalam Catatan</span>
                                    <?php else: ?>
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-semibold bg-rose-500/10 text-rose-300 border border-rose-500/30">Tidak Aktif</span>
                                    <?php endif; ?>
                                </td>
                                <?php if ($canEditLpq): ?>
                                    <td class="px-4 py-3.5 text-center">
                                        <div class="flex items-center justify-center gap-2">
                                            <button type="button" onclick="editLpq(<?= htmlspecialchars(json_encode($l), ENT_QUOTES, 'UTF-8') ?>)" title="Edit Data LPQ" class="btn-icon-circle">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                            </button>
                                            <?php if ($role === 'super_admin'): ?>
                                                <form method="POST" onsubmit="return confirm('Hapus data LPQ ini?')" class="inline">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="id" value="<?= $l['id'] ?>">
                                                    <button type="submit" title="Hapus Data LPQ" class="btn-icon-circle btn-icon-circle-danger">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Form LPQ -->
<div id="addModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-sm p-4">
    <div class="glass-panel w-full max-w-lg p-6 rounded-3xl border border-cyan-500/30 shadow-2xl">
        <div class="flex items-center justify-between pb-3 mb-4 border-b border-white/10">
            <h3 id="modalTitle" class="text-lg font-extrabold text-white">Tambah Data LPQ</h3>
            <button onclick="closeModal('addModal')" class="text-slate-400 hover:text-white text-xl font-bold">&times;</button>
        </div>

        <form method="POST" class="space-y-4">
            <input type="hidden" name="action" id="formAction" value="create">
            <input type="hidden" name="id" id="lpqId" value="">

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">NSLPQ (Nomor Statistik LPQ)</label>
                <input type="text" name="nomor_statistik" id="nslpq" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-cyan-500/30 text-white text-xs">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Nama LPQ / TPQ</label>
                <input type="text" name="nama_lembaga" id="nama" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-cyan-500/30 text-white text-xs">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Jenjang LPQ</label>
                    <select name="jenjang_lpq" id="jenjangLpq" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-cyan-500/30 text-white text-xs">
                        <option value="tkq">TKQ</option>
                        <option value="tpq" selected>TPQ</option>
                        <option value="tqa">TQA</option>
                        <option value="pesantren_takhassus">Takhassus Al-Qur'an</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Status LPQ</label>
                    <select name="status_lembaga" id="statusLembaga" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-cyan-500/30 text-white text-xs">
                        <option value="aktif">Aktif</option>
                        <option value="aktif_dalam_catatan">Aktif Dalam Catatan</option>
                        <option value="tidak_aktif">Tidak Aktif</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Metode Membaca (Dasar &amp; Tajwid)</label>
                <select name="metode_membaca" id="metodeMembaca" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-cyan-500/30 text-white text-xs">
                    <option value="">-- Pilih Metode Membaca --</option>
                    <?php foreach ($metodeMembacaOptions as $opt): ?>
                        <option value="<?= htmlspecialchars($opt, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($opt) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Kecamatan</label>
                <select name="kecamatan_id" id="kecId" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-cyan-500/30 text-white text-xs">
                    <option value="">-- Pilih Kecamatan --</option>
                    <?php foreach ($kecamatanList as $k): ?>
                        <option value="<?= $k['id'] ?>"><?= htmlspecialchars($k['nama_kecamatan']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Alamat LPQ</label>
                <textarea name="alamat" id="alamat" rows="2" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-cyan-500/30 text-white text-xs"></textarea>
            </div>

            <div class="pt-3 flex justify-end gap-3">
                <button type="button" onclick="closeModal('addModal')" class="btn-modern btn-secondary">Batal</button>
                <button type="submit" class="btn-modern btn-primary">Simpan Data</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openModal(id) { document.getElementById(id).classList.remove('hidden'); }
    function closeModal(id) { document.getElementById(id).classList.add('hidden'); }
    function editLpq(l) {
        document.getElementById('modalTitle').innerText = 'Edit Data LPQ';
        document.getElementById('formAction').value = 'update';
        document.getElementById('lpqId').value = l.id;
        document.getElementById('nslpq').value = l.nomor_statistik || '';
        document.getElementById('nslpq').readOnly = true;
        document.getElementById('nama').value = l.nama_lembaga || '';
        document.getElementById('jenjangLpq').value = l.jenjang_lpq || 'tpq';
        document.getElementById('metodeMembaca').value = l.metode_membaca || '';
        document.getElementById('statusLembaga').value = l.status_lembaga || 'aktif';
        document.getElementById('kecId').value = l.kecamatan_id || '';
        document.getElementById('alamat').value = l.alamat || '';
        openModal('addModal');
    }
</script>

<?php require_once __DIR__ . '/../views/layout/footer.php'; ?>
