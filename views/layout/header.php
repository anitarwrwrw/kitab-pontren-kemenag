<?php
$user = Auth::user();
$page = $_GET['page'] ?? 'home';
$isPublicHero = (!$user && in_array($page, ['home', 'login']));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Kitab PD-Pontren - Kemenag Kabupaten Jombang</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Tailwind CSS Production CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
                        serif: ['Instrument Serif', 'Georgia', 'serif'],
                    },
                    colors: {
                        tealbrand: {
                            950: '#092228',
                            900: '#0D2B33',
                            800: '#13434D',
                            700: '#1E5662',
                            500: '#3B737E',
                            300: '#9CB8BC',
                            100: '#EBF2F2',
                            50: '#F7F8F7',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #F7F8F7;
            color: #111C1F;
            -webkit-tap-highlight-color: transparent;
        }

        .clinika-hero-gradient {
            position: relative;
            overflow: hidden;
            background:
                radial-gradient(circle at 78% 28%, rgba(84, 146, 154, 0.42) 0%, rgba(13, 43, 51, 0) 55%),
                linear-gradient(180deg, #092228 0%, #103A44 42%, #3B737E 76%, #B4CDD0 94%, #F7F8F7 100%);
        }

        .clinika-hero-gradient::before {
            content: '';
            position: absolute;
            inset: 0;
            pointer-events: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='96' height='96' viewBox='0 0 96 96'%3E%3Cg fill='none' stroke='%23ffffff' stroke-opacity='0.085' stroke-width='0.9'%3E%3Crect x='24' y='24' width='48' height='48'/%3E%3Crect x='24' y='24' width='48' height='48' transform='rotate(45 48 48)'/%3E%3Ccircle cx='48' cy='48' r='10'/%3E%3Cpath d='M48 0v14M48 82v14M0 48h14M82 48h14'/%3E%3C/g%3E%3C/svg%3E");
            background-size: 96px 96px;
            -webkit-mask-image: linear-gradient(180deg, rgba(0, 0, 0, 0.95) 0%, rgba(0, 0, 0, 0.65) 58%, rgba(0, 0, 0, 0) 92%);
            mask-image: linear-gradient(180deg, rgba(0, 0, 0, 0.95) 0%, rgba(0, 0, 0, 0.65) 58%, rgba(0, 0, 0, 0) 92%);
        }

        .clinika-hero-gradient > * {
            position: relative;
            z-index: 1;
        }

        .clinika-login-surface {
            position: relative;
            overflow: hidden;
            background:
                radial-gradient(circle at 80% 18%, rgba(84, 146, 154, 0.38) 0%, rgba(13, 43, 51, 0) 52%),
                linear-gradient(145deg, #06181D 0%, #0D2B33 48%, #1C505B 100%);
        }

        .clinika-login-surface::before {
            content: '';
            position: absolute;
            inset: 0;
            pointer-events: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='96' height='96' viewBox='0 0 96 96'%3E%3Cg fill='none' stroke='%23ffffff' stroke-opacity='0.085' stroke-width='0.9'%3E%3Crect x='24' y='24' width='48' height='48'/%3E%3Crect x='24' y='24' width='48' height='48' transform='rotate(45 48 48)'/%3E%3Ccircle cx='48' cy='48' r='10'/%3E%3Cpath d='M48 0v14M48 82v14M0 48h14M82 48h14'/%3E%3C/g%3E%3C/svg%3E");
            background-size: 96px 96px;
        }

        .clinika-login-surface > * {
            position: relative;
            z-index: 1;
        }

        /* White Clean Cards with Green Hover Shadow */
        .glass-panel {
            background: #FFFFFF;
            color: #111C1F;
            border: 1px solid #E3E9E9;
            box-shadow: 0 2px 10px -2px rgba(13, 43, 51, 0.05);
            transition: border-color 0.22s ease, box-shadow 0.22s ease, transform 0.22s ease;
        }
        .glass-panel:hover {
            border-color: #86B3AD;
            box-shadow: 0 16px 34px -10px rgba(16, 94, 78, 0.22);
            transform: translateY(-2px);
        }

        /* High-contrast readable text, inputs, tables & buttons inside white .glass-panel */
        .glass-panel h1,
        .glass-panel h2,
        .glass-panel h3,
        .glass-panel td.text-white,
        .glass-panel div.text-white,
        .glass-panel span.text-white:not(.btn-modern):not(.btn-icon-circle) {
            color: #111C1F;
        }
        .glass-panel .text-slate-200,
        .glass-panel .text-slate-300 {
            color: #44555A;
        }
        .glass-panel .text-slate-400,
        .glass-panel .text-slate-500 {
            color: #6F8287;
        }
        .glass-panel .text-emerald-300,
        .glass-panel .text-emerald-400 {
            color: #0F6A58;
        }
        .glass-panel .text-cyan-300,
        .glass-panel .text-cyan-400 {
            color: #155E75;
        }
        .glass-panel .text-amber-300,
        .glass-panel .text-amber-400 {
            color: #B45309;
        }
        .glass-panel .text-rose-300,
        .glass-panel .text-rose-400 {
            color: #BE123C;
        }

        .glass-panel thead {
            background: #F3F7F7 !important;
            color: #0D2B33 !important;
            border-bottom: 1px solid #E3E9E9 !important;
        }
        .glass-panel tbody tr {
            border-color: #EEF2F2 !important;
        }
        .glass-panel tbody tr:hover {
            background: #F4F9F8 !important;
        }

        .glass-panel input:not([type="checkbox"]):not([type="radio"]):not([type="file"]),
        .glass-panel select,
        .glass-panel textarea {
            background: #F3F6F6 !important;
            border: 1px solid #DCE5E5 !important;
            color: #111C1F !important;
        }
        .glass-panel input:not([type="checkbox"]):not([type="radio"]):not([type="file"]):focus,
        .glass-panel select:focus,
        .glass-panel textarea:focus {
            background: #FFFFFF !important;
            border-color: #1E5662 !important;
        }

        .glass-panel .btn-secondary {
            background: #F3F6F6;
            color: #0D2B33;
            border: 1px solid #DCE5E5;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.9);
        }
        .glass-panel .btn-secondary:hover {
            background: #EBF2F2;
            border-color: #9CB8BC;
        }
        .glass-panel .bg-slate-800 {
            background: #EFF4F4 !important;
            color: #334155 !important;
        }
        .glass-panel .border-white\/10,
        .glass-panel .border-white\/5 {
            border-color: #E3E9E9 !important;
        }

        .editorial-card {
            background: #FFFFFF;
            border: 1px solid #E3E9E9;
            transition: border-color 0.22s ease, box-shadow 0.22s ease, transform 0.22s ease;
        }

        .editorial-card:hover {
            border-color: #86B3AD;
            box-shadow: 0 16px 34px -10px rgba(16, 94, 78, 0.22);
            transform: translateY(-2px);
        }

        .sidebar-slide {
            transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }

        /* Modern Pill CTA Buttons */
        .btn-modern {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            padding: 0.625rem 1.15rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            letter-spacing: -0.01em;
            line-height: 1;
            white-space: nowrap;
            transition: transform 0.18s ease, box-shadow 0.2s ease, background 0.2s ease, border-color 0.2s ease;
            cursor: pointer;
        }
        .btn-modern:active { transform: scale(0.97); }

        .btn-primary {
            background: linear-gradient(180deg, #1E636F 0%, #0F3D46 100%);
            color: #FFFFFF;
            border: 1px solid rgba(156, 184, 188, 0.38);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.24), 0 6px 16px -4px rgba(9, 34, 40, 0.45);
        }
        .btn-primary:hover {
            background: linear-gradient(180deg, #257380 0%, #134A54 100%);
            border-color: rgba(190, 218, 222, 0.55);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.3), 0 8px 20px -4px rgba(19, 74, 84, 0.55);
            transform: translateY(-1px);
        }

        .btn-secondary {
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.14) 0%, rgba(255, 255, 255, 0.06) 100%);
            color: #FFFFFF;
            border: 1px solid rgba(255, 255, 255, 0.24);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.2), 0 4px 12px -4px rgba(0, 0, 0, 0.3);
        }
        .btn-secondary:hover {
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.22) 0%, rgba(255, 255, 255, 0.1) 100%);
            border-color: rgba(255, 255, 255, 0.38);
            transform: translateY(-1px);
        }

        .btn-danger {
            background: linear-gradient(180deg, #C93B4E 0%, #922030 100%);
            color: #FFFFFF;
            border: 1px solid rgba(255, 190, 198, 0.3);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.22), 0 6px 16px -4px rgba(146, 32, 48, 0.45);
        }
        .btn-danger:hover {
            background: linear-gradient(180deg, #D94559 0%, #A32537 100%);
            border-color: rgba(255, 210, 216, 0.45);
            transform: translateY(-1px);
        }

        .btn-danger-ghost {
            background: linear-gradient(180deg, rgba(201, 59, 78, 0.18) 0%, rgba(146, 32, 48, 0.12) 100%);
            color: #FECDD3;
            border: 1px solid rgba(244, 114, 130, 0.35);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.12);
        }
        .btn-danger-ghost:hover {
            background: linear-gradient(180deg, rgba(201, 59, 78, 0.3) 0%, rgba(146, 32, 48, 0.22) 100%);
            border-color: rgba(251, 160, 172, 0.55);
            transform: translateY(-1px);
        }

        /* Dark Circular Row Action Icon Buttons */
        .btn-icon-circle {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2.125rem;
            height: 2.125rem;
            border-radius: 9999px;
            background: #1E2428;
            color: #F1F5F9;
            border: 1px solid rgba(255, 255, 255, 0.12);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.28);
            transition: transform 0.16s ease, background 0.18s ease, border-color 0.18s ease, color 0.18s ease;
            cursor: pointer;
        }
        .btn-icon-circle:hover {
            background: #2B343A;
            color: #FFFFFF;
            border-color: rgba(255, 255, 255, 0.28);
            transform: translateY(-1px);
        }
        .btn-icon-circle:active {
            transform: scale(0.95);
        }
        .btn-icon-circle-danger:hover {
            background: #8E2231;
            color: #FFFFFF;
            border-color: rgba(254, 205, 211, 0.4);
        }
    </style>
</head>
<body class="bg-[#F7F8F7] text-[#111C1F] min-h-screen flex flex-col lg:flex-row relative overflow-x-hidden antialiased">

    <?php if ($user): ?>
        <!-- Overlay Backdrop for Mobile Sidebar -->
        <div id="sidebarOverlay" class="hidden fixed inset-0 bg-[#092228]/50 backdrop-blur-[2px] z-40 lg:hidden"></div>

        <!-- SIDEBAR KIRI -->
        <aside id="sidebar" class="sidebar-slide fixed lg:sticky top-0 left-0 z-50 h-screen w-72 bg-white border-r border-[#E3E9E9] flex flex-col justify-between -translate-x-full lg:translate-x-0 overflow-y-auto">
            <div>
                <div class="px-6 py-5 border-b border-[#E3E9E9] flex items-center justify-between">
                    <a href="index.php?page=home" class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-[#0D2B33] flex items-center justify-center font-bold text-white text-sm tracking-tight">
                            KP
                        </div>
                        <div>
                            <div class="font-bold text-sm tracking-tight text-[#111C1F] leading-none">Kitab PD-Pontren</div>
                            <div class="text-[11px] text-[#5A6B70] font-medium mt-1">Kemenag Kab. Jombang</div>
                        </div>
                    </a>
                    <button id="closeSidebarBtn" class="lg:hidden text-[#5A6B70] hover:text-[#111C1F] text-xl font-semibold">&times;</button>
                </div>

                <nav class="p-4 space-y-6 text-[13px]">
                    <div>
                        <div class="px-3 mb-2 text-[10px] font-bold text-[#6F8287] uppercase tracking-widest">Utama</div>
                        <div class="space-y-1">
                            <a href="index.php?page=home" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?= $page == 'home' ? 'bg-[#0D2B33] text-white font-semibold' : 'text-[#44555A] hover:bg-[#EFF4F4] hover:text-[#111C1F]' ?>">
                                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/></svg>
                                Dashboard
                            </a>
                            <a href="index.php?page=informasi" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?= $page == 'informasi' ? 'bg-[#0D2B33] text-white font-semibold' : 'text-[#44555A] hover:bg-[#EFF4F4] hover:text-[#111C1F]' ?>">
                                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
                                Informasi (Rutin/Non)
                            </a>
                        </div>
                    </div>

                    <div>
                        <div class="px-3 mb-2 text-[10px] font-bold text-[#6F8287] uppercase tracking-widest">Pesantren &amp; Nonformal</div>
                        <div class="space-y-1">
                            <a href="index.php?page=ponpes" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?= $page == 'ponpes' ? 'bg-[#0D2B33] text-white font-semibold' : 'text-[#44555A] hover:bg-[#EFF4F4] hover:text-[#111C1F]' ?>">
                                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V10l7-5 7 5v11M9 21v-6h6v6"/></svg>
                                Pondok Pesantren
                            </a>
                            <a href="index.php?page=lpq" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?= $page == 'lpq' ? 'bg-[#0D2B33] text-white font-semibold' : 'text-[#44555A] hover:bg-[#EFF4F4] hover:text-[#111C1F]' ?>">
                                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                LPQ (TPQ / TKQ)
                            </a>
                            <a href="index.php?page=mdt" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?= $page == 'mdt' ? 'bg-[#0D2B33] text-white font-semibold' : 'text-[#44555A] hover:bg-[#EFF4F4] hover:text-[#111C1F]' ?>">
                                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                Madrasah Diniyah (MDT)
                            </a>
                        </div>
                    </div>

                    <div>
                        <div class="px-3 mb-2 text-[10px] font-bold text-[#6F8287] uppercase tracking-widest">Keagamaan Formal</div>
                        <div class="space-y-1">
                            <a href="index.php?page=pdf" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?= $page == 'pdf' ? 'bg-[#0D2B33] text-white font-semibold' : 'text-[#44555A] hover:bg-[#EFF4F4] hover:text-[#111C1F]' ?>">
                                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/></svg>
                                Diniyah Formal (PDF)
                            </a>
                            <a href="index.php?page=spm" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?= $page == 'spm' ? 'bg-[#0D2B33] text-white font-semibold' : 'text-[#44555A] hover:bg-[#EFF4F4] hover:text-[#111C1F]' ?>">
                                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                Muadalah (SPM)
                            </a>
                            <a href="index.php?page=pkpps" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?= $page == 'pkpps' ? 'bg-[#0D2B33] text-white font-semibold' : 'text-[#44555A] hover:bg-[#EFF4F4] hover:text-[#111C1F]' ?>">
                                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2"/></svg>
                                Kesetaraan (PKPPS)
                            </a>
                        </div>
                    </div>

                    <?php if ($user['role'] === 'super_admin'): ?>
                        <div>
                            <div class="px-3 mb-2 text-[10px] font-bold text-[#6F8287] uppercase tracking-widest">Pengaturan Admin</div>
                            <div class="space-y-1">
                                <a href="index.php?page=users" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?= $page == 'users' ? 'bg-[#0D2B33] text-white font-semibold' : 'text-[#44555A] hover:bg-[#EFF4F4] hover:text-[#111C1F]' ?>">
                                    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    Manajemen Akun User
                                </a>
                                <a href="index.php?page=import" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition <?= $page == 'import' ? 'bg-[#0D2B33] text-white font-semibold' : 'text-[#0D2B33] bg-[#EBF2F2] hover:bg-[#DCE8E8] font-medium' ?>">
                                    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                                    Import Excel (.xlsx)
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                </nav>
            </div>

            <div class="p-4 border-t border-[#E3E9E9] bg-[#F7F8F7] flex items-center justify-between gap-2">
                <div class="truncate">
                    <div class="text-xs font-bold text-[#111C1F] truncate"><?= htmlspecialchars($user['nama']) ?></div>
                    <div class="text-[10px] text-[#3B737E] font-mono font-semibold"><?= strtoupper($user['role']) ?></div>
                </div>
                <a href="index.php?page=logout" class="px-3 py-1.5 rounded-lg bg-white text-[#9F2C2C] hover:bg-rose-50 border border-[#E3E9E9] text-xs font-semibold transition">
                    Logout
                </a>
            </div>
        </aside>
    <?php endif; ?>

    <!-- MAIN CONTENT AREA -->
    <div class="flex-1 flex flex-col min-w-0">
        <header class="sticky top-0 z-30 h-16 sm:h-20 px-4 sm:px-8 flex items-center justify-between transition-colors <?= $isPublicHero ? 'bg-[#092228]/95 border-b border-white/10 text-white backdrop-blur-md' : 'bg-white/95 border-b border-[#E3E9E9] text-[#111C1F] backdrop-blur-md' ?>">
            <div class="flex items-center gap-3">
                <?php if ($user): ?>
                    <button id="openSidebarBtn" class="lg:hidden p-2 rounded-xl bg-[#EFF4F4] border border-[#DCE5E5] text-[#111C1F]">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                    </button>
                    <span class="hidden sm:inline text-xs font-medium text-[#5A6B70]">Portal Administrasi Seksi PD-Pontren Kab. Jombang</span>
                <?php else: ?>
                    <a href="index.php?page=home" class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-full flex items-center justify-center font-bold text-xs <?= $isPublicHero ? 'bg-white/10 border border-white/25 text-white' : 'bg-[#0D2B33] text-white' ?>">KP</div>
                        <div>
                            <div class="font-bold text-sm sm:text-base tracking-tight <?= $isPublicHero ? 'text-white' : 'text-[#111C1F]' ?>">Kitab PD-Pontren</div>
                            <div class="text-[10px] <?= $isPublicHero ? 'text-white/60' : 'text-[#5A6B70]' ?> hidden sm:block">Kemenag Kabupaten Jombang</div>
                        </div>
                    </a>
                <?php endif; ?>
            </div>

            <?php if (!$user): ?>
                <nav class="hidden md:flex items-center gap-6 text-xs font-medium <?= $isPublicHero ? 'text-white/80' : 'text-[#5A6B70]' ?>">
                    <a href="index.php?page=ponpes" class="hover:<?= $isPublicHero ? 'text-white' : 'text-[#111C1F]' ?> transition">Ponpes</a>
                    <a href="index.php?page=lpq" class="hover:<?= $isPublicHero ? 'text-white' : 'text-[#111C1F]' ?> transition">LPQ</a>
                    <a href="index.php?page=mdt" class="hover:<?= $isPublicHero ? 'text-white' : 'text-[#111C1F]' ?> transition">MDT</a>
                    <a href="index.php?page=informasi" class="hover:<?= $isPublicHero ? 'text-white' : 'text-[#111C1F]' ?> transition">Informasi</a>
                </nav>
            <?php endif; ?>

            <div>
                <?php if (!$user && $page !== 'login'): ?>
                    <a href="index.php?page=login" class="inline-flex items-center gap-2 text-xs px-5 py-2.5 rounded-full font-semibold transition <?= $isPublicHero ? 'bg-white text-[#0D2B33] hover:bg-[#EBF2F2]' : 'bg-[#0D2B33] text-white hover:bg-[#13434D]' ?>">
                        Login User
                    </a>
                <?php endif; ?>
            </div>
        </header>

        <main class="flex-1 flex flex-col <?= $isPublicHero ? '' : 'px-4 sm:px-8 py-6 sm:py-8' ?>">
