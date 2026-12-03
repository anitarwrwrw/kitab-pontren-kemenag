<?php
$user = Auth::user();

// JIKA SUDAH LOGIN: Tampilkan Halaman Dashboard Utama Kontrol & Analytic
if ($user) {
    $role = $user['role'];
    $db = Database::getInstance();

    // Hitung Total Data Real
    $counts = [
        'ponpes' => $db->query("SELECT COUNT(*) FROM lembaga WHERE jenis_portal = 'ponpes'")->fetchColumn() ?: 0,
        'lpq' => $db->query("SELECT COUNT(*) FROM lembaga WHERE jenis_portal = 'lpq'")->fetchColumn() ?: 0,
        'mdt' => $db->query("SELECT COUNT(*) FROM lembaga WHERE jenis_portal = 'mdt'")->fetchColumn() ?: 0,
        'pdf' => $db->query("SELECT COUNT(*) FROM lembaga WHERE jenis_portal = 'pdf'")->fetchColumn() ?: 0,
        'spm' => $db->query("SELECT COUNT(*) FROM lembaga WHERE jenis_portal = 'spm'")->fetchColumn() ?: 0,
        'pkpps' => $db->query("SELECT COUNT(*) FROM lembaga WHERE jenis_portal = 'pkpps'")->fetchColumn() ?: 0,
    ];

    $totalSemua = array_sum($counts);

    // Ambil Data Audit Log Terbaru
    $auditLogs = $db->query("
        SELECT a.*, u.nama as nama_user, u.role
        FROM audit_log a
        LEFT JOIN users u ON a.user_id = u.id
        ORDER BY a.id DESC LIMIT 5
    ")->fetchAll();

    require_once __DIR__ . '/layout/header.php';
    ?>
    <div class="space-y-8 max-w-7xl mx-auto">
        <!-- Dashboard Welcome Banner -->
        <div class="editorial-card p-6 sm:p-8 rounded-2xl flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 text-[11px] font-semibold text-[#1E5662] bg-[#EBF2F2] rounded-full mb-3">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#1E5662]"></span>
                    Dashboard Kontrol Informasi &amp; Transparansi
                </div>
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-[#111C1F]">
                    Selamat Datang, <span class="font-serif italic font-normal text-[#1E5662]"><?= htmlspecialchars($user['nama']) ?></span>
                </h1>
                <p class="text-xs sm:text-sm text-[#5A6B70] mt-1">Seksi Pendidikan Diniyah dan Pondok Pesantren — Kemenag Kabupaten Jombang</p>
            </div>
            
            <?php if ($role === 'super_admin'): ?>
                <div class="flex items-center gap-3 flex-wrap">
                    <a href="index.php?page=import" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-[#0D2B33] hover:bg-[#13434D] text-white text-xs font-semibold transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                        Import Excel (.xlsx)
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <!-- Metric Analytic Dashboard Summary -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
            <div class="editorial-card p-5 rounded-2xl flex flex-col justify-between">
                <div class="text-xs font-medium text-[#5A6B70]">Total Semua Lembaga</div>
                <div class="text-2xl sm:text-3xl font-bold text-[#111C1F] mt-2 tabular-nums"><?= number_format($totalSemua) ?></div>
                <div class="text-[11px] text-[#1E5662] mt-1.5 font-medium">Terverifikasi Sistem</div>
            </div>
            <div class="editorial-card p-5 rounded-2xl flex flex-col justify-between">
                <div class="text-xs font-medium text-[#5A6B70]">Pondok Pesantren</div>
                <div class="text-2xl sm:text-3xl font-bold text-[#0D2B33] mt-2 tabular-nums"><?= number_format($counts['ponpes']) ?></div>
                <div class="text-[11px] text-[#5A6B70] mt-1.5">Status Legalitas IJOP</div>
            </div>
            <div class="editorial-card p-5 rounded-2xl flex flex-col justify-between">
                <div class="text-xs font-medium text-[#5A6B70]">LPQ (TPQ / TKQ)</div>
                <div class="text-2xl sm:text-3xl font-bold text-[#1E5662] mt-2 tabular-nums"><?= number_format($counts['lpq']) ?></div>
                <div class="text-[11px] text-[#5A6B70] mt-1.5">Lembaga Al-Qur'an</div>
            </div>
            <div class="editorial-card p-5 rounded-2xl flex flex-col justify-between">
                <div class="text-xs font-medium text-[#5A6B70]">Madrasah Diniyah (MDT)</div>
                <div class="text-2xl sm:text-3xl font-bold text-[#3B737E] mt-2 tabular-nums"><?= number_format($counts['mdt']) ?></div>
                <div class="text-[11px] text-[#5A6B70] mt-1.5">Ula, Wustha, Ulya</div>
            </div>
        </div>

        <!-- Direct Control & Audit Trail Table -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left: Portal Quick Action List -->
            <div class="lg:col-span-2 editorial-card p-6 rounded-2xl space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-[#E3E9E9]">
                    <h3 class="text-base font-bold text-[#111C1F]">Akses Cepat Portal Lembaga</h3>
                    <span class="text-xs text-[#5A6B70]">Pilih klasifikasi di bawah ini</span>
                </div>

                <div class="divide-y divide-[#EEF2F2]">
                    <a href="index.php?page=ponpes" class="py-3.5 px-2 hover:bg-[#F7F8F7] rounded-xl flex items-center justify-between transition group">
                        <div class="flex items-center gap-4">
                            <span class="text-xs font-mono text-[#6F8287] w-5">01</span>
                            <div>
                                <div class="text-sm font-semibold text-[#111C1F] group-hover:text-[#1E5662] transition">Pondok Pesantren (Ponpes)</div>
                                <div class="text-xs text-[#5A6B70]">Kelola NSPP, Kiai, Yayasan, &amp; Profil Pesantren</div>
                            </div>
                        </div>
                        <span class="text-xs font-semibold text-[#0D2B33] font-mono tabular-nums"><?= number_format($counts['ponpes']) ?> &rarr;</span>
                    </a>

                    <a href="index.php?page=lpq" class="py-3.5 px-2 hover:bg-[#F7F8F7] rounded-xl flex items-center justify-between transition group">
                        <div class="flex items-center gap-4">
                            <span class="text-xs font-mono text-[#6F8287] w-5">02</span>
                            <div>
                                <div class="text-sm font-semibold text-[#111C1F] group-hover:text-[#1E5662] transition">LPQ (TKQ / TPQ / TQA)</div>
                                <div class="text-xs text-[#5A6B70]">Lembaga Pendidikan Al-Qur'an &amp; Metode Membaca</div>
                            </div>
                        </div>
                        <span class="text-xs font-semibold text-[#0D2B33] font-mono tabular-nums"><?= number_format($counts['lpq']) ?> &rarr;</span>
                    </a>

                    <a href="index.php?page=mdt" class="py-3.5 px-2 hover:bg-[#F7F8F7] rounded-xl flex items-center justify-between transition group">
                        <div class="flex items-center gap-4">
                            <span class="text-xs font-mono text-[#6F8287] w-5">03</span>
                            <div>
                                <div class="text-sm font-semibold text-[#111C1F] group-hover:text-[#1E5662] transition">Madrasah Diniyah Takmiliyah (MDT)</div>
                                <div class="text-xs text-[#5A6B70]">Pengelolaan MDT Ula, Wustha, &amp; Ulya</div>
                            </div>
                        </div>
                        <span class="text-xs font-semibold text-[#0D2B33] font-mono tabular-nums"><?= number_format($counts['mdt']) ?> &rarr;</span>
                    </a>

                    <div class="grid grid-cols-3 gap-3 pt-4">
                        <a href="index.php?page=pdf" class="p-3.5 rounded-xl bg-[#F7F8F7] border border-[#E3E9E9] hover:border-[#9CB8BC] text-center transition">
                            <div class="text-xs font-bold text-[#111C1F]">PDF</div>
                            <div class="text-[11px] text-[#5A6B70] mt-1 tabular-nums"><?= number_format($counts['pdf']) ?> Data</div>
                        </a>
                        <a href="index.php?page=spm" class="p-3.5 rounded-xl bg-[#F7F8F7] border border-[#E3E9E9] hover:border-[#9CB8BC] text-center transition">
                            <div class="text-xs font-bold text-[#111C1F]">SPM</div>
                            <div class="text-[11px] text-[#5A6B70] mt-1 tabular-nums"><?= number_format($counts['spm']) ?> Data</div>
                        </a>
                        <a href="index.php?page=pkpps" class="p-3.5 rounded-xl bg-[#F7F8F7] border border-[#E3E9E9] hover:border-[#9CB8BC] text-center transition">
                            <div class="text-xs font-bold text-[#111C1F]">PKPPS</div>
                            <div class="text-[11px] text-[#5A6B70] mt-1 tabular-nums"><?= number_format($counts['pkpps']) ?> Data</div>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Right: System Audit Activity Log -->
            <div class="editorial-card p-6 rounded-2xl space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-[#E3E9E9]">
                    <h3 class="text-base font-bold text-[#111C1F]">Aktivitas Terkini</h3>
                    <span class="text-[10px] text-[#1E5662] bg-[#EBF2F2] px-2.5 py-1 rounded-full font-semibold">AUDIT LOG</span>
                </div>

                <div class="space-y-3">
                    <?php if (empty($auditLogs)): ?>
                        <div class="text-xs text-[#5A6B70] py-6 text-center">Belum ada riwayat aktivitas.</div>
                    <?php else: ?>
                        <?php foreach ($auditLogs as $log): ?>
                            <div class="p-3.5 rounded-xl bg-[#F7F8F7] border border-[#E3E9E9] space-y-1">
                                <div class="flex items-center justify-between text-[11px]">
                                    <span class="font-semibold text-[#0D2B33]"><?= htmlspecialchars($log['nama_user'] ?: 'System') ?></span>
                                    <span class="text-[#6F8287] font-mono text-[10px]"><?= date('d/m H:i', strtotime($log['timestamp'])) ?></span>
                                </div>
                                <div class="text-xs text-[#111C1F] font-medium"><?= htmlspecialchars(str_replace('_', ' ', strtoupper($log['aksi']))) ?></div>
                                <div class="text-[11px] text-[#5A6B70]">Tabel: <span class="font-mono text-[#1E5662]"><?= htmlspecialchars($log['tabel']) ?></span> (ID: <?= $log['record_id'] ?>)</div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php
    require_once __DIR__ . '/layout/footer.php';
    exit;
}

// JIKA BELUM LOGIN: Tampilkan Landing Page Publik Card Klasifikasi
$db = Database::getInstance();

$counts = [
    'ponpes' => $db->query("SELECT COUNT(*) FROM lembaga WHERE jenis_portal = 'ponpes'")->fetchColumn() ?: 0,
    'lpq' => $db->query("SELECT COUNT(*) FROM lembaga WHERE jenis_portal = 'lpq'")->fetchColumn() ?: 0,
    'mdt' => $db->query("SELECT COUNT(*) FROM lembaga WHERE jenis_portal = 'mdt'")->fetchColumn() ?: 0,
    'pdf' => $db->query("SELECT COUNT(*) FROM lembaga WHERE jenis_portal = 'pdf'")->fetchColumn() ?: 0,
    'spm' => $db->query("SELECT COUNT(*) FROM lembaga WHERE jenis_portal = 'spm'")->fetchColumn() ?: 0,
    'pkpps' => $db->query("SELECT COUNT(*) FROM lembaga WHERE jenis_portal = 'pkpps'")->fetchColumn() ?: 0,
];
$totalSemua = array_sum($counts);

$aktifPonpes = (int) ($db->query("SELECT COUNT(*) FROM lembaga l LEFT JOIN ponpes_detail pd ON l.id = pd.lembaga_id WHERE l.jenis_portal = 'ponpes' AND (pd.status_ijop = 'aktif' OR pd.status_ijop IS NULL)")->fetchColumn() ?: 0);
$statusStats = [
    'ponpes' => [
        'aktif' => $aktifPonpes,
        'tidak_aktif' => max(0, (int) $counts['ponpes'] - $aktifPonpes),
    ],
];
$stmtStats = $db->query("
    SELECT jenis_portal,
           SUM(CASE WHEN status_lembaga IN ('aktif', 'aktif_dalam_catatan') THEN 1 ELSE 0 END) AS aktif,
           SUM(CASE WHEN status_lembaga = 'tidak_aktif' THEN 1 ELSE 0 END) AS tidak_aktif
    FROM lembaga
    WHERE jenis_portal != 'ponpes'
    GROUP BY jenis_portal
");
foreach ($stmtStats->fetchAll() as $row) {
    $statusStats[$row['jenis_portal']] = [
        'aktif' => (int) $row['aktif'],
        'tidak_aktif' => (int) $row['tidak_aktif'],
    ];
}

require_once __DIR__ . '/layout/header.php';
?>

<!-- Public Landing Hero with Clinika Deep Teal Gradient -->
<section class="clinika-hero-gradient text-white pt-12 pb-20 sm:pt-16 sm:pb-28 px-4 sm:px-8">
    <div class="max-w-7xl mx-auto grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
        <div class="lg:col-span-7 space-y-6">
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 text-[11px] font-medium tracking-wide text-white/90 bg-white/10 rounded-full border border-white/15">
                <span class="w-1.5 h-1.5 rounded-full bg-white/80"></span>
                Kemenag Kabupaten Jombang
            </div>

            <h1 class="text-4xl sm:text-5xl lg:text-6xl font-bold tracking-tight leading-[1.08] text-white">
                Transparansi data yang
                <span class="font-serif italic font-normal text-white/95 block sm:inline">terpercaya.</span>
            </h1>

            <p class="text-white/80 text-sm sm:text-base leading-relaxed max-w-xl font-normal">
                Sistem Informasi Kontrol Administrasi &amp; Transparansi Berkala Pendidikan Diniyah dan Pondok Pesantren di wilayah Kantor Kementerian Agama Kabupaten Jombang.
            </p>

            <div class="flex flex-wrap items-center gap-3 pt-2">
                <a href="#portal-klasifikasi" class="inline-flex items-center gap-3 pl-5 pr-2 py-2 rounded-full bg-white text-[#0D2B33] text-xs font-semibold hover:bg-[#EBF2F2] transition">
                    Jelajahi Portal Data
                    <span class="w-7 h-7 rounded-full bg-[#0D2B33] text-white flex items-center justify-center text-xs">&rarr;</span>
                </a>
                <a href="index.php?page=informasi" class="inline-flex items-center px-5 py-3 rounded-full bg-white/10 hover:bg-white/20 text-white border border-white/20 text-xs font-medium transition">
                    Lihat Pengumuman
                </a>
            </div>
        </div>

        <div class="lg:col-span-5 flex lg:justify-end">
            <div class="w-full max-w-md rounded-2xl bg-[#0D2B33]/55 border border-white/15 backdrop-blur-md p-6 space-y-4">
                <div class="flex items-center justify-between text-[11px] uppercase tracking-widest text-white/65 font-semibold">
                    <span>Enam Portal Terpadu</span>
                    <span class="font-mono"><?= number_format($totalSemua) ?> Lembaga</span>
                </div>
                <p class="text-base font-medium text-white leading-snug">
                    Data legalitas, statistik, dan profil lembaga pendidikan keagamaan yang dapat diakses terbuka oleh masyarakat.
                </p>
                <div class="flex flex-wrap gap-2 pt-1">
                    <a href="index.php?page=ponpes" class="px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-xs text-white/90 transition">Pondok Pesantren</a>
                    <a href="index.php?page=lpq" class="px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-xs text-white/90 transition">LPQ / TPQ</a>
                    <a href="index.php?page=mdt" class="px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-xs text-white/90 transition">Madrasah Diniyah</a>
                    <a href="index.php?page=pdf" class="px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-xs text-white/90 transition">PDF</a>
                    <a href="index.php?page=spm" class="px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-xs text-white/90 transition">Muadalah</a>
                    <a href="index.php?page=pkpps" class="px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-xs text-white/90 transition">PKPPS</a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Public Portal Classification Cards -->
<section id="portal-klasifikasi" class="max-w-7xl mx-auto px-4 sm:px-8 pb-16 -mt-6">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8">
        <div>
            <div class="text-[11px] font-semibold uppercase tracking-widest text-[#3B737E] mb-2">&bull; Layanan Data Publik</div>
            <h2 class="text-2xl sm:text-4xl font-bold tracking-tight text-[#111C1F]">
                Enam klasifikasi lembaga, <span class="font-serif italic font-normal text-[#1E5662]">terstruktur.</span>
            </h2>
        </div>
        <p class="text-xs sm:text-sm text-[#5A6B70] max-w-sm">
            Pilih klasifikasi lembaga di bawah ini untuk melihat data statistik, alamat, dan status legalitas secara terbuka.
        </p>
    </div>

    <?php
    $portalCards = [
        ['num' => '01', 'key' => 'ponpes', 'title' => 'Pondok Pesantren', 'desc' => "Data NSPP, Pendiri, Kyai, Yayasan, Legalitas IJOP, &amp; EMIS.", 'param' => 'status_ijop'],
        ['num' => '02', 'key' => 'lpq', 'title' => 'LPQ (TKQ / TPQ / TQA)', 'desc' => "Lembaga Pendidikan Al-Qur'an, Metode Membaca, &amp; Status Catatan.", 'param' => 'status_lembaga'],
        ['num' => '03', 'key' => 'mdt', 'title' => 'Madrasah Diniyah (MDT)', 'desc' => "Madrasah Diniyah Takmiliyah jenjang Ula, Wustha, dan Ulya.", 'param' => 'status_lembaga'],
        ['num' => '04', 'key' => 'pdf', 'title' => 'Diniyah Formal (PDF)', 'desc' => "Pendidikan Keagamaan Islam Formal berbasis pesantren.", 'param' => 'status_lembaga'],
        ['num' => '05', 'key' => 'spm', 'title' => 'Muadalah (SPM)', 'desc' => "Satuan Pendidikan Muadalah Pesantren yang terdata resmi.", 'param' => 'status_lembaga'],
        ['num' => '06', 'key' => 'pkpps', 'title' => 'Kesetaraan (PKPPS)', 'desc' => "Pendidikan Kesetaraan pada Pondok Pesantren Salafiyah.", 'param' => 'status_lembaga'],
    ];
    ?>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        <?php foreach ($portalCards as $card):
            $key = $card['key'];
            $total = (int) ($counts[$key] ?? 0);
            $aktif = (int) ($statusStats[$key]['aktif'] ?? 0);
            $tidakAktif = (int) ($statusStats[$key]['tidak_aktif'] ?? 0);
            $pctAktif = $total > 0 ? round(($aktif / $total) * 100) : 0;
            $pctTidakAktif = $total > 0 ? (100 - $pctAktif) : 0;
            $aktifUrl = "index.php?page={$key}&{$card['param']}=aktif";
            $tidakAktifUrl = "index.php?page={$key}&{$card['param']}=tidak_aktif";
        ?>
            <div class="group editorial-card rounded-2xl p-6 flex flex-col justify-between">
                <a href="index.php?page=<?= $key ?>" class="block">
                    <div class="flex items-center justify-between mb-5">
                        <span class="text-xs font-mono text-[#6F8287]"><?= $card['num'] ?></span>
                        <span class="w-8 h-8 rounded-full bg-[#EFF4F4] text-[#0D2B33] group-hover:bg-[#0D2B33] group-hover:text-white flex items-center justify-center text-xs transition">&rarr;</span>
                    </div>
                    <h3 class="text-lg font-bold text-[#111C1F] group-hover:text-[#1E5662] transition"><?= $card['title'] ?></h3>
                    <p class="text-xs text-[#5A6B70] mt-2 leading-relaxed"><?= $card['desc'] ?></p>
                </a>

                <div class="mt-6 pt-4 border-t border-[#EEF2F2] space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs text-[#5A6B70]">Total Terdata</span>
                        <span class="text-lg font-bold text-[#0D2B33] font-mono tabular-nums"><?= number_format($total) ?></span>
                    </div>

                    <!-- Horizontal Stacked Bar Chart (Clickable) -->
                    <div class="w-full h-2.5 rounded-full bg-[#EEF2F2] overflow-hidden flex" title="Klik batang diagram untuk melihat daftar lembaga">
                        <?php if ($total > 0): ?>
                            <?php if ($aktif > 0): ?>
                                <a href="<?= $aktifUrl ?>" style="width: <?= $pctAktif ?>%" class="h-full min-w-[6px] bg-[#1E5662] hover:bg-[#0D2B33] transition-colors" title="Aktif: <?= number_format($aktif) ?> lembaga (<?= $pctAktif ?>%) — Klik untuk lihat data"></a>
                            <?php endif; ?>
                            <?php if ($tidakAktif > 0): ?>
                                <a href="<?= $tidakAktifUrl ?>" style="width: <?= $pctTidakAktif ?>%" class="h-full min-w-[6px] bg-[#D97757] hover:bg-[#BE3A4B] transition-colors" title="Tidak Aktif: <?= number_format($tidakAktif) ?> lembaga (<?= $pctTidakAktif ?>%) — Klik untuk lihat data"></a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>

                    <div class="flex items-center justify-between text-[11px] font-medium">
                        <a href="<?= $aktifUrl ?>" class="inline-flex items-center gap-1.5 text-[#1E5662] hover:text-[#0D2B33] hover:underline transition">
                            <span class="w-2 h-2 rounded-full bg-[#1E5662]"></span>
                            <span>Aktif <?= $pctAktif ?>% <span class="text-[#6F8287] font-mono">(<?= number_format($aktif) ?>)</span></span>
                        </a>
                        <a href="<?= $tidakAktifUrl ?>" class="inline-flex items-center gap-1.5 text-[#B45339] hover:text-[#BE123C] hover:underline transition">
                            <span class="w-2 h-2 rounded-full bg-[#D97757]"></span>
                            <span>Tidak Aktif <?= $pctTidakAktif ?>% <span class="text-[#6F8287] font-mono">(<?= number_format($tidakAktif) ?>)</span></span>
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
