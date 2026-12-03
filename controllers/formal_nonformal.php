<?php
// Shared Controller untuk MDT, PDF, SPM, PKPPS

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Audit.php';

$db = Database::getInstance();
$user = Auth::user();
$role = Auth::role();

$page = $_GET['page'] ?? 'mdt';
$allowedPages = ['mdt', 'pdf', 'spm', 'pkpps'];
if (!in_array($page, $allowedPages)) {
    $page = 'mdt';
}

$pageTitles = [
    'mdt' => ['title' => 'Madrasah Diniyah Takmiliyah (MDT)', 'icon' => '🏫', 'jenjang' => 'Nonformal Diniyah'],
    'pdf' => ['title' => 'Pendidikan Diniyah Formal (PDF)', 'icon' => '🎓', 'jenjang' => 'Diniyah Formal'],
    'spm' => ['title' => 'Satuan Pendidikan Muadalah (SPM)', 'icon' => '📜', 'jenjang' => 'Muadalah'],
    'pkpps' => ['title' => 'Pendidikan Kesetaraan Pesantren (PKPPS)', 'icon' => '📚', 'jenjang' => 'Kesetaraan'],
];

$info = $pageTitles[$page];
$message = '';
$error = '';

// Handle Create / Update / Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user && in_array($role, ['super_admin', 'operator_lembaga'])) {
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $id = intval($_POST['id'] ?? 0);
        $ns = trim($_POST['nomor_statistik'] ?? '');
        $nama = trim($_POST['nama_lembaga'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');
        $kelurahan = trim($_POST['kelurahan'] ?? '');
        $kecId = intval($_POST['kecamatan_id'] ?? 0);

        if (!empty($ns) && !empty($nama)) {
            if ($action === 'create' && $role === 'super_admin') {
                $stmt = $db->prepare("
                    INSERT INTO lembaga (nomor_statistik, jenis_portal, jenjang, nama_lembaga, alamat, kelurahan, kecamatan_id)
                    VALUES (:ns, :portal, :jenjang, :nama, :alamat, :kelurahan, :kec_id)
                ");
                $stmt->execute([
                    ':ns' => $ns,
                    ':portal' => $page,
                    ':jenjang' => $info['jenjang'],
                    ':nama' => $nama,
                    ':alamat' => $alamat,
                    ':kelurahan' => $kelurahan,
                    ':kec_id' => $kecId ?: null
                ]);
                Audit::log('lembaga', $db->lastInsertId(), $user['id'], "create_$page", null, $_POST);
                $message = "Berhasil menambahkan data {$info['title']} baru!";
            } elseif ($action === 'update') {
                $stmt = $db->prepare("
                    UPDATE lembaga SET nomor_statistik = :ns, nama_lembaga = :nama, alamat = :alamat, kelurahan = :kelurahan, kecamatan_id = :kec_id
                    WHERE id = :id AND jenis_portal = :portal
                ");
                $stmt->execute([
                    ':ns' => $ns,
                    ':nama' => $nama,
                    ':alamat' => $alamat,
                    ':kelurahan' => $kelurahan,
                    ':kec_id' => $kecId ?: null,
                    ':id' => $id,
                    ':portal' => $page
                ]);
                Audit::log('lembaga', $id, $user['id'], "update_$page", null, $_POST);
                $message = "Berhasil memperbarui data {$info['title']}!";
            }
        } else {
            $error = 'Nomor Statistik dan Nama Lembaga wajib diisi!';
        }
    } elseif ($action === 'delete' && $role === 'super_admin') {
        $id = intval($_POST['id'] ?? 0);
        $stmt = $db->prepare("DELETE FROM lembaga WHERE id = :id AND jenis_portal = :portal");
        $stmt->execute([':id' => $id, ':portal' => $page]);
        Audit::log('lembaga', $id, $user['id'], "delete_$page");
        $message = "Berhasil menghapus data {$info['title']}!";
    }
}

// Fetch Data List
$search = trim($_GET['search'] ?? '');
$kecFilter = intval($_GET['kecamatan_id'] ?? 0);
$statusFilter = trim($_GET['status_lembaga'] ?? '');

if ($page === 'mdt') {
    $query = "
        SELECT l.*, k.nama_kecamatan, d.nomor_sk, d.tanggal_sk, d.nomor_piagam, d.tanggal_piagam, d.nomor_hp
        FROM lembaga l
        LEFT JOIN ref_kecamatan k ON l.kecamatan_id = k.id
        LEFT JOIN mdt_detail d ON l.id = d.lembaga_id
        WHERE l.jenis_portal = :portal
    ";
} else {
    $query = "
        SELECT l.*, k.nama_kecamatan
        FROM lembaga l
        LEFT JOIN ref_kecamatan k ON l.kecamatan_id = k.id
        WHERE l.jenis_portal = :portal
    ";
}

$params = [':portal' => $page];
if (!empty($search)) {
    $query .= " AND (l.nama_lembaga LIKE :s1 OR l.nomor_statistik LIKE :s2)";
    $like = '%' . $search . '%';
    $params[':s1'] = $like;
    $params[':s2'] = $like;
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
$lembagaList = $stmt->fetchAll();

$kecamatanList = $db->query("SELECT * FROM ref_kecamatan ORDER BY nama_kecamatan ASC")->fetchAll();

require_once __DIR__ . '/../views/layout/header.php';
?>

<div class="space-y-6">
    <div class="glass-panel p-6 sm:p-8 rounded-3xl border border-emerald-500/20 shadow-2xl flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2.5">
                <span class="p-2 rounded-xl bg-[#EBF2F2] text-[#0D2B33] border border-[#D4E2E2]">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-white">Portal <?= htmlspecialchars($info['title']) ?></h1>
            </div>
            <p class="text-xs sm:text-sm text-slate-300 mt-1">Data Lembaga, Nomor Statistik, &amp; Verifikasi Administrasi Seksi PD-Pontren</p>
        </div>

        <?php if ($role === 'super_admin'): ?>
            <div class="flex items-center gap-2.5 flex-wrap">
                <a href="index.php?page=import&target=<?= $page ?>" title="Import Berkas Excel <?= htmlspecialchars($info['title']) ?>" class="btn-modern btn-secondary">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    <span>Import Excel</span>
                </a>
                <button onclick="openModal('addModal')" title="Tambah Data Lembaga Baru" class="btn-modern btn-primary">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    <span>Tambah Lembaga</span>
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

    <!-- Filter & Search Bar -->
    <div class="glass-panel p-4 sm:p-5 rounded-2xl border border-white/10 flex flex-col md:flex-row items-center justify-between gap-4">
        <form method="GET" class="w-full flex items-center gap-2 sm:gap-3">
            <input type="hidden" name="page" value="<?= htmlspecialchars($page) ?>">
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari Nomor Statistik / Nama Lembaga..." class="w-full sm:w-72 px-4 py-2.5 rounded-xl bg-slate-900/90 border border-emerald-500/30 text-white text-xs focus:outline-none focus:border-emerald-400">
            
            <select name="kecamatan_id" class="w-full sm:w-56 px-4 py-2.5 rounded-xl bg-slate-900/90 border border-emerald-500/30 text-white text-xs focus:outline-none">
                <option value="0">-- Semua Kecamatan --</option>
                <?php foreach ($kecamatanList as $k): ?>
                    <option value="<?= $k['id'] ?>" <?= $kecFilter == $k['id'] ? 'selected' : '' ?>><?= htmlspecialchars($k['nama_kecamatan']) ?></option>
                <?php endforeach; ?>
            </select>

            <button type="submit" title="Filter Data" class="btn-modern btn-primary">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <span>Filter</span>
            </button>
        </form>

        <div class="text-xs text-slate-400 whitespace-nowrap">
            Total Terdata: <strong class="text-emerald-400 font-bold"><?= count($lembagaList) ?> Lembaga</strong>
        </div>
    </div>

    <!-- Data Table Icon Buttons -->
    <?php $canEditFormal = in_array($role, ['super_admin', 'operator_lembaga']); ?>
    <div class="glass-panel rounded-3xl border border-white/10 overflow-hidden shadow-2xl">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-300">
                <thead class="bg-emerald-950/80 text-emerald-200 uppercase tracking-wider font-semibold border-b border-white/10">
                    <tr>
                        <th class="px-3 py-3.5">No</th>
                        <th class="px-3 py-3.5">Nomor Statistik</th>
                        <th class="px-3 py-3.5">Nama Lembaga</th>
                        <?php if ($page === 'mdt'): ?>
                            <th class="px-3 py-3.5">Jenjang</th>
                            <th class="px-3 py-3.5">Alamat</th>
                            <th class="px-3 py-3.5">Nomor SK</th>
                            <th class="px-3 py-3.5">Tanggal SK</th>
                            <th class="px-3 py-3.5">Nomor Piagam</th>
                            <th class="px-3 py-3.5">Tanggal Piagam</th>
                            <th class="px-3 py-3.5">Nomor Hp</th>
                        <?php else: ?>
                            <th class="px-3 py-3.5">Alamat & Kelurahan</th>
                            <th class="px-3 py-3.5">Kecamatan</th>
                        <?php endif; ?>
                        <?php if ($canEditFormal): ?>
                            <th class="px-3 py-3.5 text-center">Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    <?php if (empty($lembagaList)): ?>
                        <tr>
                            <td colspan="<?= $page === 'mdt' ? ($canEditFormal ? '11' : '10') : ($canEditFormal ? '6' : '5') ?>" class="px-4 py-8 text-center text-slate-500">Belum ada data lembaga terdaftar.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($lembagaList as $idx => $l): ?>
                            <tr class="hover:bg-emerald-950/30 transition">
                                <td class="px-3 py-3 font-mono text-slate-400"><?= $idx + 1 ?></td>
                                <td class="px-3 py-3 font-mono font-bold text-emerald-400"><?= htmlspecialchars($l['nomor_statistik']) ?></td>
                                <td class="px-3 py-3 font-bold text-white"><?= htmlspecialchars($l['nama_lembaga']) ?></td>
                                <?php if ($page === 'mdt'): ?>
                                    <td class="px-3 py-3 font-semibold text-cyan-300"><?= htmlspecialchars($l['jenjang'] ?: '-') ?></td>
                                    <td class="px-3 py-3 text-slate-300"><?= htmlspecialchars($l['alamat'] ?: '-') ?></td>
                                    <td class="px-3 py-3 text-slate-300"><?= htmlspecialchars($l['nomor_sk'] ?: '-') ?></td>
                                    <td class="px-3 py-3 font-mono text-amber-300 font-bold"><?= $l['tanggal_sk'] ? htmlspecialchars($l['tanggal_sk']) : '-' ?></td>
                                    <td class="px-3 py-3 text-slate-300"><?= htmlspecialchars($l['nomor_piagam'] ?: '-') ?></td>
                                    <td class="px-3 py-3 font-mono text-amber-300 font-bold"><?= $l['tanggal_piagam'] ? htmlspecialchars($l['tanggal_piagam']) : '-' ?></td>
                                    <td class="px-3 py-3 font-mono text-emerald-400 font-bold"><?= htmlspecialchars($l['nomor_hp'] ?: '-') ?></td>
                                <?php else: ?>
                                    <td class="px-3 py-3">
                                        <div><?= htmlspecialchars($l['alamat'] ?: '-') ?></div>
                                        <div class="text-[10px] text-slate-400"><?= htmlspecialchars($l['kelurahan'] ?: '') ?></div>
                                    </td>
                                    <td class="px-3 py-3"><?= htmlspecialchars($l['nama_kecamatan'] ?: '-') ?></td>
                                <?php endif; ?>
                                <?php if ($canEditFormal): ?>
                                    <td class="px-3 py-3 text-center">
                                        <div class="flex items-center justify-center gap-2">
                                            <button type="button" onclick="editLembaga(<?= htmlspecialchars(json_encode($l), ENT_QUOTES, 'UTF-8') ?>)" title="Edit Profil Lembaga" class="btn-icon-circle">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                            </button>
                                            <?php if ($role === 'super_admin'): ?>
                                                <form method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data ini?')" class="inline">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="id" value="<?= $l['id'] ?>">
                                                    <button type="submit" title="Hapus Data Lembaga" class="btn-icon-circle btn-icon-circle-danger">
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

<!-- Modal Form -->
<div id="addModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-sm p-4">
    <div class="glass-panel w-full max-w-md p-6 rounded-3xl border border-emerald-500/30 shadow-2xl">
        <div class="flex items-center justify-between pb-3 mb-4 border-b border-white/10">
            <h3 id="modalTitle" class="text-lg font-extrabold text-white">Tambah Data Lembaga</h3>
            <button onclick="closeModal('addModal')" class="text-slate-400 hover:text-white text-xl font-bold">&times;</button>
        </div>

        <form method="POST" class="space-y-4">
            <input type="hidden" name="action" id="formAction" value="create">
            <input type="hidden" name="id" id="lembagaId" value="">

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Nomor Statistik</label>
                <input type="text" name="nomor_statistik" id="ns" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-emerald-500/30 text-white text-xs">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Nama Lembaga</label>
                <input type="text" name="nama_lembaga" id="nama" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-emerald-500/30 text-white text-xs">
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

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Kelurahan / Desa</label>
                <input type="text" name="kelurahan" id="kelurahan" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-emerald-500/30 text-white text-xs">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Alamat Lengkap</label>
                <textarea name="alamat" id="alamat" rows="2" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-emerald-500/30 text-white text-xs"></textarea>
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
    function editLembaga(l) {
        document.getElementById('modalTitle').innerText = 'Edit Data Lembaga';
        document.getElementById('formAction').value = 'update';
        document.getElementById('lembagaId').value = l.id;
        document.getElementById('ns').value = l.nomor_statistik || '';
        document.getElementById('nama').value = l.nama_lembaga || '';
        document.getElementById('kecId').value = l.kecamatan_id || '';
        document.getElementById('kelurahan').value = l.kelurahan || '';
        document.getElementById('alamat').value = l.alamat || '';
        openModal('addModal');
    }
</script>

<?php require_once __DIR__ . '/../views/layout/footer.php'; ?>
