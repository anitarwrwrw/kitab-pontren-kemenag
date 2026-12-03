<?php
// Modul Pengelolaan User & Akun Lembaga / Koordinator

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Audit.php';

Auth::requireRole(['super_admin']);

$db = Database::getInstance();
$message = '';
$error = '';

// Handle Create / Update / Delete User Account
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $id = intval($_POST['id'] ?? 0);
        $nama = trim($_POST['nama'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $role = $_POST['role'] ?? 'operator_lembaga';
        $lembagaId = intval($_POST['lembaga_id'] ?? 0);
        $kecId = intval($_POST['kecamatan_id'] ?? 0);

        if (!empty($nama) && !empty($username)) {
            if ($action === 'create') {
                if (empty($password)) {
                    $error = 'Password wajib diisi untuk akun baru!';
                } else {
                    $hash = password_hash($password, PASSWORD_BCRYPT);
                    $stmt = $db->prepare("
                        INSERT INTO users (nama, username, password, role, lembaga_id, kecamatan_id)
                        VALUES (:nama, :username, :password, :role, :lembaga_id, :kec_id)
                    ");
                    try {
                        $stmt->execute([
                            ':nama' => $nama,
                            ':username' => $username,
                            ':password' => $hash,
                            ':role' => $role,
                            ':lembaga_id' => $lembagaId ?: null,
                            ':kec_id' => $kecId ?: null
                        ]);
                        Audit::log('users', $db->lastInsertId(), Auth::user()['id'], 'create_user', null, $_POST);
                        $message = 'Berhasil membuat akun user pengguna baru!';
                    } catch (PDOException $e) {
                        $error = 'Username sudah digunakan oleh pengguna lain!';
                    }
                }
            } elseif ($action === 'update') {
                if (!empty($password)) {
                    $hash = password_hash($password, PASSWORD_BCRYPT);
                    $stmt = $db->prepare("
                        UPDATE users SET nama = :nama, username = :username, password = :password, role = :role, lembaga_id = :lembaga_id, kecamatan_id = :kec_id
                        WHERE id = :id
                    ");
                    $params = [':nama' => $nama, ':username' => $username, ':password' => $hash, ':role' => $role, ':lembaga_id' => $lembagaId ?: null, ':kec_id' => $kecId ?: null, ':id' => $id];
                } else {
                    $stmt = $db->prepare("
                        UPDATE users SET nama = :nama, username = :username, role = :role, lembaga_id = :lembaga_id, kecamatan_id = :kec_id
                        WHERE id = :id
                    ");
                    $params = [':nama' => $nama, ':username' => $username, ':role' => $role, ':lembaga_id' => $lembagaId ?: null, ':kec_id' => $kecId ?: null, ':id' => $id];
                }
                try {
                    $stmt->execute($params);
                    Audit::log('users', $id, Auth::user()['id'], 'update_user', null, $_POST);
                    $message = 'Berhasil memperbarui data akun user!';
                } catch (PDOException $e) {
                    $error = 'Username sudah digunakan!';
                }
            }
        }
    } elseif ($action === 'delete') {
        $id = intval($_POST['id'] ?? 0);
        if ($id !== Auth::user()['id']) {
            $stmt = $db->prepare("DELETE FROM users WHERE id = :id");
            $stmt->execute([':id' => $id]);
            Audit::log('users', $id, Auth::user()['id'], 'delete_user');
            $message = 'Berhasil menghapus akun user!';
        } else {
            $error = 'Tidak bisa menghapus akun Anda sendiri yang sedang aktif!';
        }
    }
}

// Fetch Users Data
$search = trim($_GET['search'] ?? '');
$roleFilter = trim($_GET['role'] ?? '');

$query = "
    SELECT u.*, l.nama_lembaga, k.nama_kecamatan
    FROM users u
    LEFT JOIN lembaga l ON u.lembaga_id = l.id
    LEFT JOIN ref_kecamatan k ON u.kecamatan_id = k.id
    WHERE 1=1
";

$params = [];
if (!empty($search)) {
    $query .= " AND (u.nama LIKE :s1 OR u.username LIKE :s2)";
    $like = '%' . $search . '%';
    $params[':s1'] = $like;
    $params[':s2'] = $like;
}
if (!empty($roleFilter)) {
    $query .= " AND u.role = :role";
    $params[':role'] = $roleFilter;
}

$query .= " ORDER BY u.id DESC";
$stmt = $db->prepare($query);
$stmt->execute($params);
$userList = $stmt->fetchAll();

$lembagaList = $db->query("SELECT id, nomor_statistik, nama_lembaga FROM lembaga ORDER BY nama_lembaga ASC")->fetchAll();
$kecamatanList = $db->query("SELECT id, nama_kecamatan FROM ref_kecamatan ORDER BY nama_kecamatan ASC")->fetchAll();

require_once __DIR__ . '/../views/layout/header.php';
?>

<div class="space-y-6">
    <div class="glass-panel p-6 sm:p-8 rounded-3xl border border-emerald-500/20 shadow-2xl flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2.5">
                <span class="p-2 rounded-xl bg-[#EBF2F2] text-[#0D2B33] border border-[#D4E2E2]">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-white">Manajemen Akun Pengguna</h1>
            </div>
            <p class="text-xs sm:text-sm text-slate-300 mt-1">Kelola Akun Admin, Pimpinan, Operator Lembaga, dan Koordinator Kecamatan/Kabupaten</p>
        </div>

        <button onclick="openModal('addModal')" title="Tambah Akun Pengguna Baru" class="btn-modern btn-primary">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            <span>Tambah Akun User</span>
        </button>
    </div>

    <?php if ($message): ?>
        <div class="p-4 rounded-2xl bg-[#EBF5F2] border border-[#B5D6CE] text-[#0F6A58] text-sm flex items-center gap-3">
            <svg class="w-5 h-5 flex-shrink-0 text-[#0F6A58]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <div><?= htmlspecialchars($message) ?></div>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-sm flex items-center gap-3">
            <svg class="w-5 h-5 flex-shrink-0 text-rose-600" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            <div><?= htmlspecialchars($error) ?></div>
        </div>
    <?php endif; ?>

    <!-- Table Users -->
    <div class="glass-panel rounded-3xl border border-white/10 overflow-hidden shadow-2xl">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-300">
                <thead class="bg-emerald-950/80 text-emerald-200 uppercase tracking-wider font-semibold border-b border-white/10">
                    <tr>
                        <th class="px-4 py-3.5">No</th>
                        <th class="px-4 py-3.5">Nama Pengguna</th>
                        <th class="px-4 py-3.5">Username</th>
                        <th class="px-4 py-3.5">Role / Wewenang</th>
                        <th class="px-4 py-3.5">Afiliasi Lembaga / Wilayah</th>
                        <th class="px-4 py-3.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    <?php foreach ($userList as $idx => $u): ?>
                        <tr class="hover:bg-emerald-950/30 transition">
                            <td class="px-4 py-3.5 font-mono text-slate-400"><?= $idx + 1 ?></td>
                            <td class="px-4 py-3.5 font-bold text-white"><?= htmlspecialchars($u['nama']) ?></td>
                            <td class="px-4 py-3.5 font-mono text-emerald-400"><?= htmlspecialchars($u['username']) ?></td>
                            <td class="px-4 py-3.5">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-300 border border-emerald-500/30">
                                    <?= strtoupper($u['role']) ?>
                                </span>
                            </td>
                            <td class="px-4 py-3.5">
                                <?php if ($u['nama_lembaga']): ?>
                                    <span class="text-slate-200"><?= htmlspecialchars($u['nama_lembaga']) ?></span>
                                <?php elseif ($u['nama_kecamatan']): ?>
                                    <span class="text-amber-300 font-semibold">Kec. <?= htmlspecialchars($u['nama_kecamatan']) ?></span>
                                <?php else: ?>
                                    <span class="text-slate-500">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                <?php $canDeleteUser = ($u['role'] !== 'super_admin' && $u['id'] !== Auth::user()['id']); ?>
                                <button type="button" onclick="toggleUserMenu(event, this, <?= htmlspecialchars(json_encode($u), ENT_QUOTES, 'UTF-8') ?>, <?= $canDeleteUser ? 'true' : 'false' ?>)" title="Opsi Akun" class="btn-icon-circle">
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12 7a1.5 1.5 0 110-3 1.5 1.5 0 010 3zm0 6.5a1.5 1.5 0 110-3 1.5 1.5 0 010 3zm0 6.5a1.5 1.5 0 110-3 1.5 1.5 0 010 3z"/></svg>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Form User -->
<div id="addModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-sm p-4">
    <div class="glass-panel w-full max-w-lg p-6 rounded-3xl border border-emerald-500/30 shadow-2xl">
        <div class="flex items-center justify-between pb-3 mb-4 border-b border-white/10">
            <h3 id="modalTitle" class="text-lg font-extrabold text-white">Tambah Akun Pengguna</h3>
            <button onclick="closeModal('addModal')" class="text-slate-400 hover:text-white text-xl font-bold">&times;</button>
        </div>

        <form method="POST" class="space-y-4">
            <input type="hidden" name="action" id="formAction" value="create">
            <input type="hidden" name="id" id="userId" value="">

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Nama Lengkap</label>
                <input type="text" name="nama" id="nama" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-emerald-500/30 text-white text-xs">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Username Login</label>
                    <input type="text" name="username" id="username" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-emerald-500/30 text-white text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Password</label>
                    <input type="password" name="password" id="password" placeholder="Isi password baru..." class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-emerald-500/30 text-white text-xs">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Role / Hak Akses</label>
                <select name="role" id="role" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-emerald-500/30 text-white text-xs">
                    <option value="super_admin">Super Admin (Akses Penuh)</option>
                    <option value="admin">Admin FKPQ (Edit Data LPQ)</option>
                    <option value="pimpinan">Pimpinan / Kepala Kasi</option>
                    <option value="koordinator_kecamatan">Koordinator Kecamatan (Verval LPQ)</option>
                    <option value="koordinator_kabupaten">Koordinator Kabupaten</option>
                    <option value="operator_lembaga" selected>Operator Lembaga Mandiri (1:1)</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Terikat Lembaga (Khusus Operator)</label>
                <select name="lembaga_id" id="lembagaId" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-emerald-500/30 text-white text-xs">
                    <option value="">-- Pilih Lembaga --</option>
                    <?php foreach ($lembagaList as $l): ?>
                        <option value="<?= $l['id'] ?>"><?= htmlspecialchars($l['nama_lembaga']) ?> (<?= $l['nomor_statistik'] ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Cakupan Kecamatan (Khusus Koordinator)</label>
                <select name="kecamatan_id" id="kecId" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-emerald-500/30 text-white text-xs">
                    <option value="">-- Pilih Kecamatan --</option>
                    <?php foreach ($kecamatanList as $k): ?>
                        <option value="<?= $k['id'] ?>"><?= htmlspecialchars($k['nama_kecamatan']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="pt-3 flex justify-end gap-3">
                <button type="button" onclick="closeModal('addModal')" class="btn-modern btn-secondary">Batal</button>
                <button type="submit" class="btn-modern btn-primary">Simpan Akun</button>
            </div>
        </form>
    </div>
</div>

<!-- Floating 3-Dot Action Menu -->
<div id="userActionMenu" class="hidden fixed z-50 w-36 bg-white rounded-xl border border-[#E3E9E9] shadow-xl py-1.5 text-xs">
    <button type="button" id="menuEditBtn" class="w-full px-3.5 py-2 text-left text-[#111C1F] hover:bg-[#F3F7F7] flex items-center gap-2 font-medium transition">
        <svg class="w-3.5 h-3.5 text-[#1E5662]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
        <span>Edit</span>
    </button>
    <form id="menuDeleteForm" method="POST" onsubmit="return confirm('Hapus akun pengguna ini?')" class="hidden">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" id="menuDeleteId" value="">
        <button type="submit" class="w-full px-3.5 py-2 text-left text-[#BE123C] hover:bg-rose-50 flex items-center gap-2 font-medium transition">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
            <span>Hapus</span>
        </button>
    </form>
</div>

<script>
    function openModal(id) { document.getElementById(id).classList.remove('hidden'); }
    function closeModal(id) { document.getElementById(id).classList.add('hidden'); }
    function editUser(u) {
        document.getElementById('modalTitle').innerText = 'Edit Akun User';
        document.getElementById('formAction').value = 'update';
        document.getElementById('userId').value = u.id;
        document.getElementById('nama').value = u.nama || '';
        document.getElementById('username').value = u.username || '';
        document.getElementById('role').value = u.role || 'operator_lembaga';
        document.getElementById('lembagaId').value = u.lembaga_id || '';
        document.getElementById('kecId').value = u.kecamatan_id || '';
        openModal('addModal');
    }

    let activeMenuBtn = null;
    const actionMenu = document.getElementById('userActionMenu');
    const menuEditBtn = document.getElementById('menuEditBtn');
    const menuDeleteForm = document.getElementById('menuDeleteForm');
    const menuDeleteId = document.getElementById('menuDeleteId');

    function hideUserMenu() {
        actionMenu.classList.add('hidden');
        activeMenuBtn = null;
    }

    function toggleUserMenu(e, btn, user, canDelete) {
        e.stopPropagation();
        if (activeMenuBtn === btn && !actionMenu.classList.contains('hidden')) {
            hideUserMenu();
            return;
        }
        activeMenuBtn = btn;

        menuEditBtn.onclick = function() {
            hideUserMenu();
            editUser(user);
        };

        if (canDelete) {
            menuDeleteId.value = user.id;
            menuDeleteForm.classList.remove('hidden');
        } else {
            menuDeleteForm.classList.add('hidden');
        }

        actionMenu.classList.remove('hidden');
        const rect = btn.getBoundingClientRect();
        const menuW = actionMenu.offsetWidth || 144;
        const menuH = actionMenu.offsetHeight || 80;
        const left = Math.max(8, rect.right - menuW);
        const top = (rect.bottom + menuH + 8 > window.innerHeight) ? (rect.top - menuH - 6) : (rect.bottom + 6);

        actionMenu.style.left = left + 'px';
        actionMenu.style.top = top + 'px';
    }

    document.addEventListener('click', function(e) {
        if (!actionMenu.contains(e.target)) hideUserMenu();
    });
    window.addEventListener('scroll', hideUserMenu, true);
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') hideUserMenu();
    });
</script>

<?php require_once __DIR__ . '/../views/layout/footer.php'; ?>
