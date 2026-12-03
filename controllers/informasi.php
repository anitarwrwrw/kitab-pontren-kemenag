<?php
// Modul Informasi Rutin & Non-Rutin Seksi PD-Pontren

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Audit.php';

$db = Database::getInstance();
$user = Auth::user();
$role = Auth::role();

$message = '';
$error = '';

// Handle Create / Delete Informasi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $role === 'super_admin') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $judul = trim($_POST['judul'] ?? '');
        $kategori = $_POST['kategori'] ?? 'rutin';
        $jenisPortal = $_POST['jenis_portal'] ?? 'semua';
        $isi = trim($_POST['isi'] ?? '');

        if (!empty($judul) && !empty($isi)) {
            $stmt = $db->prepare("
                INSERT INTO informasi (judul, kategori, jenis_portal, isi, dibuat_oleh)
                VALUES (:judul, :kategori, :portal, :isi, :user_id)
            ");
            $stmt->execute([
                ':judul' => $judul,
                ':kategori' => $kategori,
                ':portal' => $jenisPortal,
                ':isi' => $isi,
                ':user_id' => $user['id']
            ]);
            Audit::log('informasi', $db->lastInsertId(), $user['id'], 'create_informasi');
            $message = 'Berhasil menerbitkan pengumuman/informasi baru!';
        }
    } elseif ($action === 'delete') {
        $id = intval($_POST['id'] ?? 0);
        $stmt = $db->prepare("DELETE FROM informasi WHERE id = :id");
        $stmt->execute([':id' => $id]);
        Audit::log('informasi', $id, $user['id'], 'delete_informasi');
        $message = 'Berhasil menghapus pengumuman!';
    }
}

// Fetch Pengumuman List
$kategoriFilter = $_GET['kategori'] ?? '';
$query = "
    SELECT i.*, u.nama as pembuat
    FROM informasi i
    LEFT JOIN users u ON i.dibuat_oleh = u.id
    WHERE 1=1
";

$params = [];
if (!empty($kategoriFilter)) {
    $query .= " AND i.kategori = :kategori";
    $params[':kategori'] = $kategoriFilter;
}

$query .= " ORDER BY i.id DESC";
$stmt = $db->prepare($query);
$stmt->execute($params);
$informasiList = $stmt->fetchAll();

require_once __DIR__ . '/../views/layout/header.php';
?>

<div class="space-y-6">
    <div class="glass-panel p-6 sm:p-8 rounded-3xl border border-emerald-500/20 shadow-2xl flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2.5">
                <span class="p-2 rounded-xl bg-[#EBF2F2] text-[#0D2B33] border border-[#D4E2E2]">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-white">Informasi &amp; Pengumuman</h1>
            </div>
            <p class="text-xs sm:text-sm text-slate-300 mt-1">Pemberitahuan Rutin &amp; Non-Rutin Seksi PD-Pontren Kemenag Kabupaten Jombang</p>
        </div>

        <?php if ($role === 'super_admin'): ?>
            <button onclick="openModal('addModal')" title="Terbitkan Pengumuman Baru" class="btn-modern btn-primary">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                <span>Terbitkan Informasi</span>
            </button>
        <?php endif; ?>
    </div>

    <?php if ($message): ?>
        <div class="p-4 rounded-2xl bg-[#EBF5F2] border border-[#B5D6CE] text-[#0F6A58] text-sm flex items-center gap-3">
            <svg class="w-5 h-5 flex-shrink-0 text-[#0F6A58]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <div><?= htmlspecialchars($message) ?></div>
        </div>
    <?php endif; ?>

    <!-- Filter Tabs -->
    <div class="flex flex-wrap items-center gap-2">
        <a href="index.php?page=informasi" class="px-4 py-2 rounded-full text-xs font-semibold transition <?= empty($kategoriFilter) ? 'bg-[#0D2B33] text-white shadow-sm' : 'bg-white text-[#44555A] border border-[#E3E9E9] hover:bg-[#EBF2F2]' ?>">Semua Informasi</a>
        <a href="index.php?page=informasi&kategori=rutin" class="px-4 py-2 rounded-full text-xs font-semibold transition <?= $kategoriFilter === 'rutin' ? 'bg-[#0D2B33] text-white shadow-sm' : 'bg-white text-[#44555A] border border-[#E3E9E9] hover:bg-[#EBF2F2]' ?>">Rutin</a>
        <a href="index.php?page=informasi&kategori=non_rutin" class="px-4 py-2 rounded-full text-xs font-semibold transition <?= $kategoriFilter === 'non_rutin' ? 'bg-[#0D2B33] text-white shadow-sm' : 'bg-white text-[#44555A] border border-[#E3E9E9] hover:bg-[#EBF2F2]' ?>">Non-Rutin</a>
    </div>

    <!-- Feed List Informasi -->
    <div class="space-y-4">
        <?php if (empty($informasiList)): ?>
            <div class="glass-panel p-8 text-center text-slate-500 rounded-3xl">Belum ada pengumuman yang diterbitkan.</div>
        <?php else: ?>
            <?php foreach ($informasiList as $info): ?>
                <div class="glass-panel p-6 rounded-3xl border border-white/10 space-y-3 relative">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <?php if ($info['kategori'] === 'rutin'): ?>
                                <span class="px-3 py-1 rounded-full text-[10px] font-extrabold bg-amber-500/10 text-amber-300 border border-amber-500/30">INFORMASI RUTIN</span>
                            <?php else: ?>
                                <span class="px-3 py-1 rounded-full text-[10px] font-extrabold bg-rose-500/10 text-rose-300 border border-rose-500/30">PENTING / NON-RUTIN</span>
                            <?php endif; ?>
                            <span class="text-xs text-slate-400 font-mono">Diterbitkan oleh: <strong class="text-emerald-400"><?= htmlspecialchars($info['pembuat'] ?: 'Admin') ?></strong> | <?= date('d M Y, H:i', strtotime($info['created_at'])) ?></span>
                        </div>

                        <?php if ($role === 'super_admin'): ?>
                            <form method="POST" onsubmit="return confirm('Hapus informasi ini?')" class="inline">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $info['id'] ?>">
                                <button type="submit" title="Hapus Informasi" class="btn-icon-circle btn-icon-circle-danger">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <h2 class="text-lg font-bold text-white"><?= htmlspecialchars($info['judul']) ?></h2>
                    <div class="text-xs sm:text-sm text-slate-300 leading-relaxed whitespace-pre-line"><?= htmlspecialchars($info['isi']) ?></div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Form Add Informasi -->
<div id="addModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-sm p-4">
    <div class="glass-panel w-full max-w-lg p-6 rounded-3xl border border-emerald-500/30 shadow-2xl">
        <div class="flex items-center justify-between pb-3 mb-4 border-b border-white/10">
            <h3 class="text-lg font-extrabold text-white">Terbitkan Informasi Baru</h3>
            <button onclick="closeModal('addModal')" class="text-slate-400 hover:text-white text-xl font-bold">&times;</button>
        </div>

        <form method="POST" class="space-y-4">
            <input type="hidden" name="action" value="create">

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Judul Pengumuman</label>
                <input type="text" name="judul" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-emerald-500/30 text-white text-xs">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Kategori Informasi</label>
                    <select name="kategori" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-emerald-500/30 text-white text-xs">
                        <option value="rutin">Rutin (Berkala)</option>
                        <option value="non_rutin">Non-Rutin (Insidental)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Sasaran Portal</label>
                    <select name="jenis_portal" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-emerald-500/30 text-white text-xs">
                        <option value="semua">Semua Lembaga</option>
                        <option value="ponpes">Khusus Ponpes</option>
                        <option value="lpq">Khusus LPQ / TPQ</option>
                        <option value="mdt">Khusus MDT</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Isi Pesan / Pengumuman</label>
                <textarea name="isi" rows="4" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-emerald-500/30 text-white text-xs"></textarea>
            </div>

            <div class="pt-3 flex justify-end gap-3">
                <button type="button" onclick="closeModal('addModal')" class="btn-modern btn-secondary">Batal</button>
                <button type="submit" class="btn-modern btn-primary">Terbitkan</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openModal(id) { document.getElementById(id).classList.remove('hidden'); }
    function closeModal(id) { document.getElementById(id).classList.add('hidden'); }
</script>

<?php require_once __DIR__ . '/../views/layout/footer.php'; ?>
