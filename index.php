<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/Audit.php';

$page = $_GET['page'] ?? 'home';

switch ($page) {
    case 'home':
        require_once __DIR__ . '/views/home.php';
        break;

    case 'ponpes':
        require_once __DIR__ . '/controllers/ponpes.php';
        break;

    case 'lpq':
        require_once __DIR__ . '/controllers/lpq.php';
        break;

    case 'mdt':
    case 'pdf':
    case 'spm':
    case 'pkpps':
        require_once __DIR__ . '/controllers/formal_nonformal.php';
        break;

    case 'import':
        require_once __DIR__ . '/controllers/import.php';
        break;

    case 'download_template':
        require_once __DIR__ . '/controllers/download_template.php';
        break;

    case 'users':
        require_once __DIR__ . '/controllers/users.php';
        break;

    case 'informasi':
        require_once __DIR__ . '/controllers/informasi.php';
        break;

    case 'login':
        if (Auth::check()) {
            header("Location: index.php?page=home");
            exit;
        }

        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = trim($_POST['username'] ?? '');
            $password = trim($_POST['password'] ?? '');

            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT * FROM users WHERE username = :username");
            $stmt->execute([':username' => $username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                Auth::login($user);
                header("Location: index.php?page=home");
                exit;
            } else {
                $error = 'Username atau password salah!';
            }
        }
        ?>
        <?php require_once __DIR__ . '/views/layout/header.php'; ?>
        <div class="clinika-login-surface flex-1 flex items-center justify-center p-4 sm:p-8">
            <div class="w-full max-w-4xl bg-white rounded-3xl p-3 sm:p-4 shadow-2xl grid grid-cols-1 md:grid-cols-12 gap-2">
                <!-- Left Panel: Deep Teal + Motif -->
                <div class="md:col-span-6 clinika-login-surface rounded-2xl p-7 sm:p-9 text-white flex flex-col justify-between gap-8">
                    <div class="space-y-4">
                        <div class="inline-flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-lg bg-white/15 border border-white/20 flex items-center justify-center font-bold text-xs">KP</div>
                            <span class="font-semibold text-sm tracking-tight text-white">Kitab PD-Pontren</span>
                        </div>

                        <div class="pt-2">
                            <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight uppercase leading-tight">Selamat Datang.</h2>
                            <p class="text-xs sm:text-sm text-white/75 mt-2 leading-relaxed">
                                Masuk untuk mengakses dashboard kontrol dan pengelolaan data lembaga pendidikan keagamaan Kab. Jombang.
                            </p>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div class="flex items-start gap-3.5">
                            <div class="w-9 h-9 rounded-xl bg-[#EBF2F2] text-[#0D2B33] flex items-center justify-center flex-shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V10l7-5 7 5v11M9 21v-6h6v6"/></svg>
                            </div>
                            <div>
                                <div class="text-xs font-semibold text-white">Data Lembaga Terpadu</div>
                                <div class="text-[11px] text-white/70 mt-0.5">Ponpes, LPQ, MDT, PDF, SPM, dan PKPPS dalam satu portal.</div>
                            </div>
                        </div>

                        <div class="flex items-start gap-3.5">
                            <div class="w-9 h-9 rounded-xl bg-[#EBF2F2] text-[#0D2B33] flex items-center justify-center flex-shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                            </div>
                            <div>
                                <div class="text-xs font-semibold text-white">Hak Akses Berjenjang</div>
                                <div class="text-[11px] text-white/70 mt-0.5">Pengelolaan sesuai peran Admin FKPQ, Pimpinan, dan Super Admin.</div>
                            </div>
                        </div>

                        <div class="flex items-start gap-3.5">
                            <div class="w-9 h-9 rounded-xl bg-[#EBF2F2] text-[#0D2B33] flex items-center justify-center flex-shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            </div>
                            <div>
                                <div class="text-xs font-semibold text-white">Transparansi &amp; Audit Log</div>
                                <div class="text-[11px] text-white/70 mt-0.5">Setiap perubahan data tercatat otomatis untuk akuntabilitas.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Panel: White Sign In Form -->
                <div class="md:col-span-6 p-6 sm:p-10 flex flex-col justify-center bg-white rounded-2xl">
                    <div class="mb-6 text-center">
                        <h3 class="text-2xl font-bold text-[#111C1F] tracking-tight leading-snug">
                            Masuk ke <span class="font-serif italic font-normal text-[#1E5662]">Kitab PD-Pontren</span>
                        </h3>
                        <p class="text-xs text-[#5A6B70] mt-1.5">Silakan masukkan username dan password akun Anda.</p>
                    </div>

                    <?php if ($error): ?>
                        <div class="mb-5 p-3.5 bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium rounded-xl">
                            <?= htmlspecialchars($error) ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-[#111C1F] mb-1.5">Username</label>
                            <input type="text" name="username" placeholder="Masukkan username Anda" required class="w-full px-4 py-3 rounded-xl bg-[#F3F6F6] border border-[#E3E9E9] text-sm text-[#111C1F] placeholder-[#8A9A9E] focus:outline-none focus:bg-white focus:border-[#1E5662] transition">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#111C1F] mb-1.5">Password</label>
                            <input type="password" name="password" placeholder="Masukkan password Anda" required class="w-full px-4 py-3 rounded-xl bg-[#F3F6F6] border border-[#E3E9E9] text-sm text-[#111C1F] placeholder-[#8A9A9E] focus:outline-none focus:bg-white focus:border-[#1E5662] transition">
                        </div>
                        <div class="pt-2">
                            <button type="submit" class="w-full py-3.5 px-6 rounded-full bg-[#0D2B33] hover:bg-[#13434D] text-white text-xs font-semibold transition inline-flex items-center justify-center gap-2">
                                <span>Masuk Sekarang</span>
                                <span>&#8599;</span>
                            </button>
                        </div>
                    </form>

                    <div class="mt-6 text-center">
                        <a href="index.php?page=home" class="text-xs text-[#5A6B70] hover:text-[#0D2B33] font-medium transition">
                            &larr; Kembali ke Beranda Publik
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php require_once __DIR__ . '/views/layout/footer.php'; ?>
        <?php
        break;

    case 'logout':
        Auth::logout();
        header("Location: index.php?page=home");
        exit;
        break;

    default:
        require_once __DIR__ . '/views/home.php';
        break;
}
