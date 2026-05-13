<?php
session_start();
require_once __DIR__ . '/includes/koneksi.php';

$pageTitle = 'Beranda';

$lomba = $pdo->query("SELECT * FROM lomba WHERE status = 'buka' ORDER BY jam_mulai ASC")->fetchAll();
$jadwal = $pdo->query("SELECT * FROM lomba ORDER BY jam_mulai ASC")->fetchAll();
$info = $pdo->query("SELECT * FROM info_event LIMIT 1")->fetch();
$totalPeserta = $pdo->query("SELECT COUNT(*) FROM peserta WHERE status != 'gugur'")->fetchColumn();
$totalLomba = $pdo->query("SELECT COUNT(*) FROM lomba WHERE status = 'buka'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <link rel="icon" type="image/png" href="logo.png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= $info['nama_event'] ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        navy: '#1b5177',
                        'navy-dark': '#0e3a5c',
                        'navy-mid': '#164060',
                        sky: '#38b7d3',
                        'sky-light': '#7ed4e6',
                        cream: '#fdf8f3',
                        merah: '#CE1126',
                    },
                    keyframes: {
                        floatAnim: {
                            '0%,100%': { transform: 'translateY(0) rotate(0deg)' },
                            '50%': { transform: 'translateY(-18px) rotate(8deg)' },
                        },
                        pulse2: {
                            '0%': { boxShadow: '0 0 0 0 rgba(34,197,94,0.4)' },
                            '70%': { boxShadow: '0 0 0 8px rgba(34,197,94,0)' },
                            '100%': { boxShadow: '0 0 0 0 rgba(34,197,94,0)' },
                        },
                        blink: {
                            '0%,100%': { opacity: '1' },
                            '50%': { opacity: '0' },
                        },
                        lineGrow: {
                            to: { transform: 'scaleX(1)' },
                        },
                        testiFade: {
                            from: { opacity: '0', transform: 'translateY(8px)' },
                            to: { opacity: '1', transform: 'translateY(0)' },
                        },
                        sweepIn: {
                            to: { transform: 'translateX(0)' },
                        },
                    },
                    animation: {
                        floatAnim: 'floatAnim 7s ease-in-out infinite',
                        pulse2: 'pulse2 2s infinite',
                        blink: 'blink 1s step-end infinite',
                        lineGrow: 'lineGrow 0.9s ease forwards',
                        testiFade: 'testiFade 0.35s ease',
                    },
                }
            }
        }
    </script>

    <style>
        html {
            scroll-behavior: smooth;
            overflow-x: hidden;
        }

        body {
            overflow-x: hidden;
        }

        /* Scrollbar */
        ::-webkit-scrollbar {
            width: 5px;
        }

        ::-webkit-scrollbar-track {
            background: #fdf8f3;
        }

        ::-webkit-scrollbar-thumb {
            background: #38b7d3;
            border-radius: 3px;
        }

        /* Batik + grid overlay on hero */
        .hero-bg {
            background: linear-gradient(135deg, #0e3a5c 0%, #164060 45%, #1d6b8a 100%);
            position: relative;
        }

        .hero-bg::before {
            content: '';
            position: absolute;
            inset: 0;
            pointer-events: none;
            background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none'%3E%3Cg fill='%2338b7d3' fill-opacity='0.06'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }

        .hero-bg::after {
            content: '';
            position: absolute;
            inset: 0;
            pointer-events: none;
            background-image:
                linear-gradient(rgba(56, 183, 211, 0.04) 1px, transparent 1px),
                linear-gradient(90deg, rgba(56, 183, 211, 0.04) 1px, transparent 1px);
            background-size: 60px 60px;
        }

        /* Sweep button */
        .sweep-btn {
            display: inline-block;
            position: relative;
            overflow: hidden;
            cursor: pointer;
            background: #1b5177;
            border: 1px solid #38b7d3;
            transition: border-color 0.3s;
        }

        .sweep-btn::before {
            content: '';
            position: absolute;
            inset: 0;
            background: #38b7d3;
            transform: translateX(-102%);
            transition: transform 0.4s cubic-bezier(0.77, 0, 0.175, 1);
        }

        .sweep-btn:hover::before {
            transform: translateX(0);
        }

        .sweep-inner {
            position: relative;
            display: block;
            color: white;
            font-weight: 700;
            font-size: 0.75rem;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            text-decoration: none;
            transition: color 0.3s;
        }

        .sweep-btn:hover .sweep-inner {
            color: #0e3a5c;
        }

        /* Navbar */
        #navbar {
            position: fixed;
            top: 16px;
            left: 32px;
            right: 32px;
            z-index: 999;

            background: transparent;

            border-radius: 14px;

            transition:
                background 0.3s ease,
                box-shadow 0.3s ease,
                backdrop-filter 0.3s ease,
                border-radius 0.3s ease,
                top 0.3s ease,
                left 0.3s ease,
                right 0.3s ease;
        }

        #navbar.scrolled {
            background: rgba(14, 58, 92, 0.88);
            backdrop-filter: blur(14px);

            box-shadow: 0 8px 24px rgba(14, 58, 92, 0.25);

            border-bottom-left-radius: 18px;
            border-bottom-right-radius: 18px;
            border-top-left-radius: 0;
            border-top-right-radius: 0;

            top: 0;
        }

        .nav-link {
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: rgba(255, 255, 255, 0.75);
            text-decoration: none;
            position: relative;
            padding-bottom: 4px;
            transition: color 0.2s;
        }

        .nav-link::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 1px;
            background: #38b7d3;
            transform: scaleX(0);
            transition: transform 0.3s;
        }

        .nav-link:hover {
            color: white;
        }

        .nav-link:hover::after {
            transform: scaleX(1);
        }

        /* Lomba card */
        .lomba-card {
            background: white;
            border: 1px solid rgba(27, 81, 119, 0.14);
            transition: background 0.3s, transform 0.3s, box-shadow 0.3s, border-color 0.3s;
            position: relative;
            overflow: hidden;
        }

        .lomba-card::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 3px;
            background: linear-gradient(to bottom, #1b5177, #38b7d3);
            transform: scaleY(0);
            transform-origin: top;
            transition: transform 0.35s ease;
        }

        .lomba-card:hover {
            background: #f0f9fc;
            border-color: #38b7d3;
            transform: translateY(-4px);
            box-shadow: 0 12px 40px rgba(56, 183, 211, 0.18);
        }

        .lomba-card:hover::before {
            transform: scaleY(1);
        }

        /* Quota bar */
        .quota-bar {
            height: 3px;
            background: rgba(27, 81, 119, 0.1);
            border-radius: 99px;
            overflow: hidden;
        }

        .quota-fill {
            height: 100%;
            border-radius: 99px;
            transition: width 1.2s ease;
        }

        /* Jadwal row */
        .jadwal-row {
            transition: background 0.2s;
            border-bottom: 1px solid rgba(27, 81, 119, 0.14);
        }

        .jadwal-row:last-child {
            border-bottom: none;
        }

        .jadwal-row:hover {
            background: #f0f9fc;
        }

        .jadwal-row:hover .jadwal-lomba-name {
            color: #38b7d3;
        }

        /* Badge */
        .badge {
            display: inline-block;
            padding: 0.2rem 0.65rem;
            font-size: 0.6rem;
            font-weight: 700;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            border-radius: 0;
        }

        .badge-buka {
            background: rgba(56, 183, 211, 0.12);
            color: #1b5177;
            border: 1px solid rgba(56, 183, 211, 0.3);
        }

        .badge-tutup {
            background: rgba(206, 17, 38, 0.08);
            color: #CE1126;
            border: 1px solid rgba(206, 17, 38, 0.2);
        }

        .badge-selesai {
            background: rgba(27, 81, 119, 0.08);
            color: #1b5177;
            border: 1px solid rgba(27, 81, 119, 0.14);
        }

        /* Step card */
        .step-card {
            border: 1px solid rgba(27, 81, 119, 0.14);
            background: white;
            padding: 1.75rem;
            text-align: center;
            position: relative;
            transition: border-color 0.3s, box-shadow 0.3s, transform 0.3s;
        }

        .step-card::before {
            content: '';
            position: absolute;
            top: -1px;
            left: -1px;
            width: 10px;
            height: 10px;
            border-color: #38b7d3;
            border-style: solid;
            border-width: 2px 0 0 2px;
        }

        .step-card::after {
            content: '';
            position: absolute;
            bottom: -1px;
            right: -1px;
            width: 10px;
            height: 10px;
            border-color: #38b7d3;
            border-style: solid;
            border-width: 0 2px 2px 0;
        }

        .step-card:hover {
            border-color: #38b7d3;
            box-shadow: 0 8px 32px rgba(56, 183, 211, 0.14);
            transform: translateY(-4px);
        }

        /* Contact item */
        .contact-icon-box {
            width: 2.5rem;
            height: 2.5rem;
            flex-shrink: 0;
            border: 1px solid rgba(27, 81, 119, 0.14);
            background: rgba(56, 183, 211, 0.06);
            display: flex;
            align-items: center;
            justify-content: center;
            transition: border-color 0.3s, background 0.3s;
        }

        .contact-item:hover .contact-icon-box {
            border-color: #38b7d3;
            background: rgba(56, 183, 211, 0.12);
        }

        /* Stat item */
        .stat-item {
            padding: 2.5rem;
            border-bottom: 1px solid rgba(27, 81, 119, 0.14);
            border-right: 1px solid rgba(27, 81, 119, 0.14);
            transition: background 0.2s;
        }

        .stat-item:hover {
            background: #f7fbfd;
        }

        /* Reveal line */
        .reveal-line {
            height: 1px;
            background: linear-gradient(to right, transparent, rgba(27, 81, 119, 0.14), transparent);
            transform-origin: left;
            transform: scaleX(0);
        }

        .reveal-line.animated {
            animation: lineGrow 0.9s ease forwards;
        }

        /* Pulse dot */
        .pulse-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #22c55e;
            display: inline-block;
            animation: pulse2 2s infinite;
        }

        /* Float shape */
        .float-shape {
            position: absolute;
            border-radius: 50%;
            background: rgba(56, 183, 211, 0.07);
            animation: floatAnim 7s ease-in-out infinite;
            pointer-events: none;
        }

        /* Countdown box */
        .countdown-box {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.12);
            backdrop-filter: blur(6px);
            padding: 0.75rem 1.25rem;
            text-align: center;
            min-width: 72px;
        }

        /* Cursor blink */
        .cursor {
            animation: blink 1s step-end infinite;
            color: #38b7d3;
        }

        /* Mobile menu */
        #mobileMenu {
            display: none;
        }

        #mobileMenu.open {
            display: flex;
        }

        /* Footer bg */
        .footer-bg {
            background: #0e3a5c;
            background-image: url("data:image/svg+xml,%3Csvg width='80' height='80' xmlns='http://www.w3.org/2000/svg'%3E%3Ccircle cx='40' cy='40' r='32' fill='none' stroke='rgba(56,183,211,0.05)' stroke-width='1'/%3E%3Ccircle cx='40' cy='40' r='18' fill='none' stroke='rgba(56,183,211,0.04)' stroke-width='1'/%3E%3C/svg%3E");
        }

        /* Poster card */
        .poster-card {
            transition: transform 0.4s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.4s;
        }

        .poster-card:hover {
            transform: translateY(-8px) rotate(1deg) scale(1.02);
            box-shadow: 0 32px 80px rgba(14, 58, 92, 0.35);
        }
    </style>
</head>

<body class="bg-cream text-navy overflow-x-hidden" style="font-family: 'Poppins', sans-serif;">

    <!-- ═══════ NAVBAR ═══════ -->
    <nav id="navbar" class="fixed top-4 left-8 right-8 z-[999] transition-all duration-300">
        <div class="max-w-7xl mx-auto px-6 py-5 flex items-center justify-between">
            <a href="#" class="flex items-center gap-3 group">
                <div class="w-9 h-9 rounded-xl bg-sky flex items-center justify-center text-white font-black text-base">
                    NB</div>
                <span class="font-black text-white text-lg tracking-tight">
                    Nusantara <span class="text-sky">Bangga</span>
                </span>
            </a>
            <div class="hidden md:flex items-center gap-8">
                <a href="#lomba" class="nav-link">Lomba</a>
                <a href="#jadwal" class="nav-link">Jadwal</a>
                <a href="#tentang" class="nav-link">Tentang</a>
                <a href="#kontak" class="nav-link">Kontak</a>
                <a href="daftar.php" class="sweep-btn">
                    <span class="sweep-inner px-5 py-2.5">Daftar Lomba</span>
                </a>
            </div>
            <button onclick="toggleMobileMenu()" class="md:hidden text-white p-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>
        </div>
        <div id="mobileMenu" class="flex-col bg-navy-dark border-t border-white/10 px-6 py-4 gap-4">
            <a href="#lomba" class="nav-link py-1">Lomba</a>
            <a href="#jadwal" class="nav-link py-1">Jadwal</a>
            <a href="#tentang" class="nav-link py-1">Tentang</a>
            <a href="#kontak" class="nav-link py-1">Kontak</a>
            <a href="daftar.php" class="sweep-btn self-start mt-1">
                <span class="sweep-inner px-5 py-2.5">Daftar Lomba</span>
            </a>
        </div>
    </nav>

    <!-- ═══════ HERO ═══════ -->
    <section id="hero" class="hero-bg relative min-h-screen flex items-end pb-28 pt-40 overflow-hidden">
        <div class="absolute left-12 top-40 bottom-40 w-px bg-gradient-to-b from-transparent via-sky/25 to-transparent">
        </div>

        <div class="float-shape" style="width:200px;height:200px;top:8%;left:4%;animation-delay:0s;"></div>
        <div class="float-shape" style="width:100px;height:100px;top:65%;left:1%;animation-delay:2.5s;"></div>
        <div class="float-shape" style="width:150px;height:150px;top:12%;right:6%;animation-delay:1.2s;"></div>
        <div class="float-shape" style="width:70px;height:70px;bottom:12%;right:4%;animation-delay:3.5s;"></div>

        <div class="absolute inset-0 pointer-events-none overflow-hidden">
            <svg class="absolute left-6 top-1/3 opacity-20" width="100" height="65" viewBox="0 0 100 65" fill="none">
                <path d="M12 42 Q22 12 44 22 Q54 5 70 26 Q86 15 86 36 Q96 42 86 52 Q66 65 34 58 Q6 58 12 42Z"
                    fill="none" stroke="white" stroke-width="1.5" />
            </svg>
            <svg class="absolute right-10 top-1/4 opacity-15" width="80" height="55" viewBox="0 0 80 55" fill="none">
                <path d="M8 35 Q18 8 36 18 Q45 4 58 22 Q72 12 72 30 Q80 36 72 45 Q55 55 26 50 Q4 50 8 35Z" fill="none"
                    stroke="#38b7d3" stroke-width="1.5" />
            </svg>
        </div>

        <div class="absolute right-[-2rem] top-1/2 -translate-y-1/2 pointer-events-none select-none text-sky/[0.06] font-black italic leading-none"
            style="font-size:clamp(180px,26vw,360px);">81</div>

        <div class="relative z-10 max-w-7xl mx-auto w-full px-6 flex flex-col lg:flex-row items-center gap-12">
            <div class="flex-1">
                <div id="h-badge" class="flex items-center gap-3 mb-6">
                    <span class="pulse-dot"></span>
                    <p class="text-white text-xs font-bold uppercase tracking-widest">HUT Republik Indonesia Ke-81</p>
                </div>
                <h1 id="h-title"
                    class="max-w-lg -ml-[2px] text-5xl sm:text-6xl lg:text-8xl font-black leading-[0.88] tracking-[-0.01em] text-white mb-8">
                    Nusantara
                    <span class="text-sky">Bangga</span>
                </h1>
                <div id="h-tw" class="mb-10 max-w-lg">
                    <p class="text-lg text-white leading-relaxed font-light">
                        <span id="typewriter"></span><span class="cursor">|</span>
                    </p>
                </div>
                <div id="h-cd" class="flex gap-3 mb-10 flex-wrap">
                    <div class="countdown-box">
                        <div class="text-3xl font-black text-white" id="cd-days">--</div>
                        <div class="text-white/50 text-xs uppercase tracking-widest mt-1">Hari</div>
                    </div>
                    <div class="countdown-box">
                        <div class="text-3xl font-black text-white" id="cd-hours">--</div>
                        <div class="text-white/50 text-xs uppercase tracking-widest mt-1">Jam</div>
                    </div>
                    <div class="countdown-box">
                        <div class="text-3xl font-black text-white" id="cd-mins">--</div>
                        <div class="text-white/50 text-xs uppercase tracking-widest mt-1">Menit</div>
                    </div>
                    <div class="countdown-box">
                        <div class="text-3xl font-black text-white" id="cd-secs">--</div>
                        <div class="text-white/50 text-xs uppercase tracking-widest mt-1">Detik</div>
                    </div>
                </div>
                <div id="h-cta" class="flex flex-wrap gap-4 items-center mb-16">

                    <a href="#lomba" class="sweep-btn">
                        <span class="sweep-inner px-8 py-4 text-sm">
                            Daftar Lomba
                        </span>
                    </a>
                    <a href="#jadwal" class="
                        relative inline-flex items-center gap-0
                        px-6 py-4 text-xs font-bold uppercase tracking-widest
                        text-sky-light
                        border border-white/15
                        hover:text-white
                        hover:border-sky
                        hover:gap-3
                        transition-all duration-300
                        group
                    ">
                        <span>Lihat Jadwal</span>
                        <svg xmlns="http://www.w3.org/2000/svg"
                            class="w-0 h-3.5 overflow-hidden group-hover:w-3.5 transition-all duration-300" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">

                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                        </svg>

                    </a>

                </div>
                <div id="h-stats">
                    <div class="h-px reveal-line mb-8" id="stats-line"></div>
                    <div class="grid grid-cols-3 gap-6 max-w-sm">
                        <div>
                            <p class="text-3xl font-black text-white leading-none"><?= $totalLomba ?></p>
                            <p class="text-sky text-xs font-bold uppercase tracking-widest mt-1">Lomba Aktif</p>
                        </div>
                        <div>
                            <p class="text-3xl font-black text-white leading-none"><?= $totalPeserta ?></p>
                            <p class="text-sky text-xs font-bold uppercase tracking-widest mt-1">Peserta</p>
                        </div>
                        <div>
                            <p class="text-3xl font-black text-white leading-none">17/8</p>
                            <p class="text-sky text-xs font-bold uppercase tracking-widest mt-1">Hari-H</p>
                        </div>
                    </div>
                </div>
            </div>


            <div class="flex-1 flex justify-center lg:justify-end poster-img-wrap">
                <div class="relative">
                    <!-- Glow effect behind poster -->
                    <div class="absolute inset-0 rounded-2xl blur-3xl opacity-30"
                        style="background:radial-gradient(ellipse,#38b7d3,transparent 70%);transform:scale(1.15);">
                    </div>
                    <!-- Decorative border frame -->
                    <div class="absolute -inset-3 rounded-2xl border border-sky/20"></div>
                    <div class="absolute -inset-6 rounded-2xl border border-sky/10"></div>
                    <img src="DESAIN.png" alt="Poster HUT RI ke-81 Nusantara Bangga"
                        class="poster-card relative z-10 rounded-xl object-cover shadow-2xl"
                        style="max-width:340px;width:100%;aspect-ratio:4/5;" />
                    <!-- Badge overlay -->
                    <div
                        class="absolute top-4 left-4 z-20 bg-navy-dark/80 backdrop-blur border border-sky/30 px-3 py-1.5">
                        <span class="text-sky text-xs font-bold uppercase tracking-widest">17 Agustus 2026</span>
                    </div>
                </div>
            </div>

        </div>

        <div class="absolute bottom-0 left-0 right-0" style="line-height:0;">
            <svg viewBox="0 0 1440 120" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none">
                <path
                    d="M0,60 C120,20 240,100 360,60 C480,20 600,100 720,60 C840,20 960,100 1080,60 C1200,20 1320,100 1440,60 L1440,120 L0,120 Z"
                    fill="#fdf8f3" />
            </svg>
        </div>
    </section>

    <!-- ═══════ POSTER SECTION ═══════ -->


    <!-- ═══════ LOMBA ═══════ -->
    <section id="lomba" class="relative py-28 bg-white border-t border-navy/10">
        <div class="max-w-7xl mx-auto px-6">
            <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-6 mb-12">
                <div class="lomba-header">
                    <p class="text-xs font-bold uppercase tracking-widest mb-3 text-sky">Kategori Lomba</p>
                    <h2 class="text-4xl lg:text-5xl font-black leading-tight text-navy tracking-tight">
                        Pilih lomba<br>favoritmu
                    </h2>
                </div>
                <p class="text-gray-500 text-sm leading-relaxed max-w-xs lomba-sub">
                    Tersedia <?= count($lomba) ?> kategori lomba untuk semua usia. Gratis, seru, dan berhadiah!
                </p>
            </div>
            <div class="h-px reveal-line mb-10 lomba-rl"></div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <?php foreach ($lomba as $i => $l):
                    $persen = $l['kuota'] > 0 ? round(($l['terisi'] / $l['kuota']) * 100) : 0;
                    $sisaKuota = $l['kuota'] - $l['terisi'];
                    $fillColor = $persen >= 90 ? '#CE1126' : '#1b5177';
                    ?>
                    <div class="lomba-card p-6 flex flex-col gap-4 lomba-item">
                        <span class="text-xs font-black text-sky/40 tracking-widest"><?= $i + 1 ?></span>
                        <h3 class="text-xl font-black text-navy leading-tight"><?= $l['nama_lomba'] ?></h3>
                        <p class="text-gray-500 text-xs leading-relaxed flex-1"><?= $l['deskripsi'] ?? '' ?></p>
                        <?php if ($l['hadiah']): ?>
                            <div class="flex items-center gap-1.5">
                                <div class="text-navy text-xs font-bold">Hadiah</div>
                                <span class="text-navy text-xs font-bold"><?= $l['hadiah'] ?></span>
                            </div>
                        <?php endif; ?>
                        <div>
                            <div class="flex justify-between items-center mb-1.5">
                                <span class="text-xs text-gray-400 uppercase tracking-widest">Kuota</span>
                                <span class="text-xs font-bold text-navy"><?= $l['terisi'] ?>/<?= $l['kuota'] ?></span>
                            </div>
                            <div class="quota-bar">
                                <div class="quota-fill" style="width:<?= $persen ?>%;background:<?= $fillColor ?>;"></div>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-gray-400">
                            <?php if ($l['min_usia'] || $l['max_usia']): ?>
                                <span>Usia <?= $l['min_usia'] ?>+ th</span>
                            <?php endif; ?>
                            <?php if ($l['jam_mulai']): ?>
                                <span><?= substr($l['jam_mulai'], 0, 5) ?> WIB</span>
                            <?php endif; ?>
                        </div>
                        <?php if ($l['status'] === 'buka' && $sisaKuota > 0): ?>
                            <a href="daftar.php?lomba_id=<?= $l['id'] ?>" class="sweep-btn mt-1">
                                <span class="sweep-inner px-4 py-2.5 tracking-widest">Daftar</span>
                            </a>
                        <?php else: ?>
                            <span
                                class="inline-block mt-1 px-4 py-2.5 text-xs font-bold uppercase tracking-widest text-gray-400 border border-gray-200 text-center">
                                <?= $sisaKuota <= 0 ? 'Kuota Penuh' : 'Ditutup' ?>
                            </span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ═══════ JADWAL ═══════ -->
    <section id="jadwal" class="relative py-28 border-t border-navy/10 bg-sky/5">
        <div class="max-w-7xl mx-auto px-6">
            <div class="mb-12 jadwal-header">
                <p class="text-xs font-bold uppercase tracking-widest mb-3 text-sky">Jadwal Acara</p>
                <h2 class="text-4xl lg:text-5xl font-black leading-tight text-navy tracking-tight">
                    Rangkaian<br>17 Agustus 2026
                </h2>
            </div>
            <div class="h-px reveal-line mb-10 jadwal-rl"></div>
            <div class="border border-gray-200/60 bg-white">
                <div class="grid grid-cols-12 px-6 py-3 border-b border-gray-200/60 bg-sky/5">
                    <span class="col-span-1 text-xs font-bold uppercase tracking-widest text-sky">No</span>
                    <span class="col-span-3 text-xs font-bold uppercase tracking-widest text-sky">Waktu</span>
                    <span class="col-span-4 text-xs font-bold uppercase tracking-widest text-sky">Lomba</span>
                    <span class="col-span-2 text-xs font-bold uppercase tracking-widest text-sky">Kuota</span>
                    <span class="col-span-2 text-xs font-bold uppercase tracking-widest text-sky">Status</span>
                </div>
                <?php foreach ($jadwal as $i => $j): ?>
                    <div class="jadwal-row grid grid-cols-12 px-6 py-4">
                        <span class="col-span-1 text-gray-400 text-xs font-mono self-center"><?= $i + 1 ?></span>
                        <div class="col-span-3 self-center">
                            <span
                                class="text-navy text-sm font-bold"><?= $j['jam_mulai'] ? substr($j['jam_mulai'], 0, 5) : '--:--' ?></span>
                            <span class="text-gray-400 text-xs ml-1">WIB</span>
                        </div>
                        <div class="col-span-4 self-center">
                            <p class="jadwal-lomba-name text-navy text-sm font-semibold transition-colors">
                                <?= $j['nama_lomba'] ?>
                            </p>
                            <?php if ($j['hadiah']): ?>
                                <p class="text-gray-400 text-xs mt-0.5"><?= $j['hadiah'] ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="col-span-2 self-center">
                            <span class="text-navy text-xs"><?= $j['terisi'] ?>/<?= $j['kuota'] ?></span>
                        </div>
                        <div class="col-span-2 self-center">
                            <span class="badge badge-<?= $j['status'] ?>"><?= ucfirst($j['status']) ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ═══════ TENTANG ═══════ -->
    <section id="tentang" class="relative py-28 border-t border-navy/10 bg-white">
        <div class="max-w-7xl mx-auto px-6">
            <div class="grid grid-cols-1 lg:grid-cols-2 border border-gray-200/60">
                <div class="p-10 lg:p-16 border-b lg:border-b-0 lg:border-r border-gray-200/60 tentang-left">
                    <p class="text-xs font-bold uppercase tracking-widest mb-3 text-sky">Tentang Event</p>
                    <h2 class="text-4xl lg:text-5xl font-black leading-tight text-navy tracking-tight mb-8">
                        Merdeka,<br>Bersatu,<br>Berkontribusi.
                    </h2>
                    <div class="h-px mb-8 max-w-[160px]" style="background:linear-gradient(to right,#1b5177,#38b7d3);">
                    </div>
                    <p class="text-gray-600 leading-relaxed text-sm mb-8"><?= $info['deskripsi'] ?></p>
                    <p class="text-gray-500 text-sm mb-2">
                        <span class="text-navy font-semibold">Lokasi:</span> <?= $info['lokasi'] ?>
                    </p>
                    <p class="text-gray-500 text-sm mb-8">
                        <span class="text-navy font-semibold">Kontak:</span> <?= $info['email'] ?>
                    </p>
                    <a href="#lomba" class="sweep-btn"><span class="sweep-inner px-6 py-3">Ikut Lomba
                            Sekarang</span></a>
                </div>
                <div class="grid grid-cols-2 tentang-right">
                    <?php
                    $stats = [
                        ['value' => count($jadwal), 'label' => 'Kategori Lomba'],
                        ['value' => $totalPeserta, 'label' => 'Peserta Terdaftar'],
                        ['value' => '17/8', 'label' => 'Tanggal Pelaksanaan'],
                        ['value' => 'Gratis', 'label' => 'Biaya Pendaftaran'],
                    ];
                    foreach ($stats as $si => $s): ?>
                        <div class="stat-item flex flex-col gap-2">
                            <span class="text-5xl font-black text-navy leading-none"><?= $s['value'] ?></span>
                            <span class="text-xs text-sky font-bold uppercase tracking-widest"><?= $s['label'] ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- ═══════ CARA DAFTAR ═══════ -->
    <section id="cara-daftar" class="py-24 px-6 border-t border-navy/10 bg-sky/5">
        <div class="max-w-6xl mx-auto">
            <div class="text-center mb-14">
                <p class="text-xs font-bold uppercase tracking-widest mb-3 text-sky">Mudah dan Gratis</p>
                <h2 class="text-4xl font-black text-navy">Cara Daftar</h2>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 items-stretch">
                <?php
                $steps = [
                    ['num' => '01', 'icon' => 'M2.25 12s3.75-7.5 9.75-7.5S21.75 12 21.75 12s-3.75 7.5-9.75 7.5S2.25 12 2.25 12z M12 9a3 3 0 100 6 3 3 0 000-6z', 'title' => 'Pilih Lomba', 'desc' => 'Lihat daftar lomba dan pilih yang sesuai usia dan minatmu'],
                    ['num' => '02', 'icon' => 'M16.5 3.75h-9A2.25 2.25 0 005.25 6v12a2.25 2.25 0 002.25 2.25h9A2.25 2.25 0 0018.75 18V6a2.25 2.25 0 00-2.25-2.25z M8.25 8.25h7.5M8.25 12h7.5M8.25 15.75h4.5', 'title' => 'Isi Formulir', 'desc' => 'Lengkapi data diri seperti nama, usia, dan asal RT/RW'],
                    ['num' => '03', 'icon' => 'M9 12.75l2.25 2.25L15 9.75 M21 12a9 9 0 11-18 0 9 9 0 0118 0z', 'title' => 'Konfirmasi', 'desc' => 'Terima nomor urut peserta via halaman web'],
                    ['num' => '04', 'icon' => 'M12 3v3m0 12v3m9-9h-3M6 12H3m15.364 6.364l-2.121-2.121M8.757 8.757 6.636 6.636m12.728 0-2.121 2.121M8.757 15.243l-2.121 2.121', 'title' => 'Hadir dan Menang!', 'desc' => 'Datang ke lokasi sesuai jadwal dan raih hadiahnya!'],
                ];
                foreach ($steps as $s): ?>
                    <div class="step-card cara-item flex flex-col items-center text-center h-full">
                        <div class="mb-4 w-12 h-12 flex items-center justify-center rounded-xl bg-sky/10 mx-auto shrink-0">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-sky" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                    d="<?= $s['icon'] ?>" />
                            </svg>
                        </div>
                        <h3 class="text-navy font-bold text-lg mb-2" style="min-height:48px;"><?= $s['title'] ?></h3>
                        <p class="text-gray-600 text-xs leading-relaxed flex-1"><?= $s['desc'] ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ═══════ KONTAK ═══════ -->
    <section id="kontak" class="relative py-28 bg-sky/5">
        <div class="max-w-7xl mx-auto px-6">
            <div class="grid grid-cols-1 lg:grid-cols-5">
                <div
                    class="lg:col-span-2 p-10 lg:p-14 border-b lg:border-b-0 lg:border-r border-gray-200/60 bg-white kontak-left">
                    <p class="text-xs font-bold uppercase tracking-widest mb-3 text-sky">Kontak</p>
                    <h2 class="text-4xl font-black leading-tight text-navy tracking-tight mb-8">Hubungi<br>kami</h2>
                    <div class="h-px mb-10 max-w-[120px]" style="background:linear-gradient(to right,#1b5177,#38b7d3);">
                    </div>

                    <!-- Email - klik langsung ke Gmail -->
                    <a href="mailto:<?= $info['email'] ?>"
                        class="flex gap-4 items-start contact-item mb-7 cursor-pointer group no-underline">
                        <div class="contact-icon-box">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                                stroke="currentColor" class="w-4 h-4 text-sky">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-xs font-bold uppercase tracking-widest text-sky mb-1">Email</p>
                            <p class="text-navy text-sm font-medium group-hover:text-sky transition-colors">
                                <?= $info['email'] ?>
                            </p>
                        </div>
                    </a>

                    <!-- Lokasi -->
                    <div class="flex gap-4 items-start contact-item mb-7 cursor-default group">
                        <div class="contact-icon-box">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                                stroke="currentColor" class="w-4 h-4 text-sky">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0zM19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-xs font-bold uppercase tracking-widest text-sky mb-1">Lokasi</p>
                            <p class="text-navy text-sm font-medium"><?= $info['lokasi'] ?></p>
                        </div>
                    </div>

                    <!-- WhatsApp - klik langsung ke WA -->
                    <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $info['no_wa']) ?>" target="_blank"
                        rel="noopener noreferrer"
                        class="flex gap-4 items-start contact-item mb-7 cursor-pointer group no-underline">
                        <div class="contact-icon-box">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                                stroke="currentColor" class="w-4 h-4 text-sky">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-xs font-bold uppercase tracking-widest text-sky mb-1">WhatsApp</p>
                            <p class="text-navy text-sm font-medium group-hover:text-sky transition-colors">
                                +<?= $info['no_wa'] ?></p>
                        </div>
                    </a>
                </div>

                <div class="lg:col-span-3 bg-white" style="min-height:380px;">
                    <?php if (!empty($info['maps_embed'])): ?>
                        <iframe src="<?= $info['maps_embed'] ?>" width="100%" height="100%"
                            style="border:0;display:block;min-height:380px;" allowfullscreen loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade" title="Lokasi Event"></iframe>
                    <?php else: ?>
                        <div class="w-full h-full flex items-center justify-center bg-sky/5" style="min-height:380px;">
                            <div class="text-center">
                                <div class="w-16 h-16 rounded-full mx-auto mb-4 flex items-center justify-center bg-sky/10">
                                    <svg class="w-8 h-8 text-sky" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                            d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0zM19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                                    </svg>
                                </div>
                                <p class="text-gray-400 text-sm"><?= $info['lokasi'] ?></p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- ═══════ FOOTER ═══════ -->
    <footer class="footer-bg pt-24 pb-12 px-6 text-center relative -mt-20">
        <div class="absolute top-0 left-0 w-full overflow-hidden leading-none rotate-180">
            <svg viewBox="0 0 1440 120" preserveAspectRatio="none" class="block w-full -mb-px" style="height:120px;">
                <path
                    d="M0,60 C120,20 240,100 360,60 C480,20 600,100 720,60 C840,20 960,100 1080,60 C1200,20 1320,100 1440,60 L1440,120 L0,120 Z"
                    fill="#e0f2fe" />
            </svg>
        </div>
        <div class="max-w-4xl mx-auto relative z-10">
            <div class="flex items-center justify-center gap-3 mb-4">
                <span class="text-white text-xl font-bold">Nusantara <span class="text-sky">Bangga</span></span>
            </div>
            <div class="flex justify-center gap-6 mb-6 text-xs">
                <a href="#lomba" class="text-sky/70 hover:text-sky transition-colors">Lomba</a>
                <a href="#jadwal" class="text-sky/70 hover:text-sky transition-colors">Jadwal</a>
                <a href="#tentang" class="text-sky/70 hover:text-sky transition-colors">Tentang</a>
                <a href="#kontak" class="text-sky/70 hover:text-sky transition-colors">Kontak</a>
            </div>
            <div class="border-t border-white/10 pt-6 text-white/30 text-xs">
                2026 Nusantara <span class="text-sky">Bangga</span> &mdash; Dengan semangat persatuan, kita bangun
                Indonesia yang maju.
            </div>
        </div>
    </footer>

    <script>
        gsap.registerPlugin(ScrollTrigger);

        // Hero entrance
        const heroTl = gsap.timeline({ defaults: { ease: 'power3.out' } });
        heroTl
            .from('#h-badge', { y: 24, opacity: 0, duration: 0.6 })
            .from('#h-title', { y: 44, opacity: 0, duration: 0.7 }, '-=0.3')
            .from('#h-tw', { y: 20, opacity: 0, duration: 0.5 }, '-=0.3')
            .from('#h-cd', { y: 20, opacity: 0, duration: 0.5 }, '-=0.2')
            .from('#h-cta', { y: 20, opacity: 0, duration: 0.5 }, '-=0.2')
            .from('#h-stats', { y: 20, opacity: 0, duration: 0.5 }, '-=0.1');

        // Reveal lines on scroll
        document.querySelectorAll('.reveal-line').forEach(el => {
            ScrollTrigger.create({
                trigger: el, start: 'top 85%',
                onEnter: () => el.classList.add('animated')
            });
        });

        setTimeout(() => {
            const sl = document.getElementById('stats-line');
            if (sl) { sl.style.background = 'linear-gradient(to right, transparent, rgba(56,183,211,0.2), transparent)'; sl.style.transform = 'scaleX(1)'; }
        }, 1400);

        gsap.from('.lomba-item', {
            scrollTrigger: { trigger: '#lomba', start: 'top 70%' },
            y: 40, opacity: 0, duration: 0.65, ease: 'power3.out', stagger: 0.07
        });
        gsap.from('.lomba-header, .lomba-sub', {
            scrollTrigger: { trigger: '#lomba', start: 'top 80%' },
            y: 25, opacity: 0, duration: 0.7, ease: 'power3.out', stagger: 0.12
        });
        gsap.from('.jadwal-row', {
            scrollTrigger: { trigger: '#jadwal', start: 'top 70%' },
            x: -20, opacity: 0, duration: 0.5, ease: 'power2.out', stagger: 0.05
        });
        gsap.from('.jadwal-header', {
            scrollTrigger: { trigger: '#jadwal', start: 'top 80%' },
            y: 25, opacity: 0, duration: 0.7
        });
        gsap.from('.tentang-left', {
            scrollTrigger: { trigger: '#tentang', start: 'top 75%' },
            x: -50, opacity: 0, duration: 0.9, ease: 'power3.out'
        });
        gsap.from('.tentang-right', {
            scrollTrigger: { trigger: '#tentang', start: 'top 75%' },
            x: 50, opacity: 0, duration: 0.9, ease: 'power3.out', delay: 0.15
        });
        gsap.from('.cara-item', {
            scrollTrigger: { trigger: '#cara-daftar', start: 'top 75%' },
            y: 35, opacity: 0, duration: 0.6, ease: 'power3.out', stagger: 0.1
        });
        gsap.from('.kontak-left', {
            scrollTrigger: { trigger: '#kontak', start: 'top 80%' },
            x: -40, opacity: 0, duration: 0.8, ease: 'power3.out'
        });
        gsap.from('.poster-img-wrap', {
            scrollTrigger: { trigger: '.poster-img-wrap', start: 'top 80%' },
            x: 50, opacity: 0, duration: 0.9, ease: 'power3.out', delay: 0.15
        });

        document.querySelectorAll('.quota-fill').forEach(el => {
            const targetW = el.style.width;
            el.style.width = '0%';
            ScrollTrigger.create({
                trigger: el, start: 'top 90%',
                onEnter: () => { el.style.width = targetW; }
            });
        });
        gsap.from('.stat-item', {
            scrollTrigger: { trigger: '#tentang', start: 'top 65%' },
            y: 30, opacity: 0, duration: 0.6, ease: 'power2.out', stagger: 0.1
        });

        // Navbar scroll
        const navbar = document.getElementById('navbar');
        window.addEventListener('scroll', () => {
            if (window.scrollY > 40) navbar.classList.add('scrolled');
            else navbar.classList.remove('scrolled');
        });

        // Countdown
        const targetDate = Date.parse('2026-08-17T08:00:00');
        function updateCountdown() {
            const diff = targetDate - new Date();
            if (diff <= 0) { ['cd-days', 'cd-hours', 'cd-mins', 'cd-secs'].forEach(id => document.getElementById(id).textContent = '00'); return; }
            const pad2 = n => String(Math.floor(n)).padStart(2, '0');
            document.getElementById('cd-days').textContent = pad2(diff / 86400000);
            document.getElementById('cd-hours').textContent = pad2((diff % 86400000) / 3600000);
            document.getElementById('cd-mins').textContent = pad2((diff % 3600000) / 60000);
            document.getElementById('cd-secs').textContent = pad2((diff % 60000) / 1000);
        }
        updateCountdown();
        setInterval(updateCountdown, 1000);

        // Typewriter
        const tw = ['Rayakan kemerdekaan bersama warga.', 'Daftar lomba 17 Agustus gratis.', 'Menangkan hadiah menarik untuk RT/RW.'];
        let ti = 0, ci = 0, del = false;
        const twEl = document.getElementById('typewriter');
        function type() {
            const cur = tw[ti];
            if (!del) { twEl.textContent = cur.slice(0, ci + 1); ci++; if (ci === cur.length) { del = true; setTimeout(type, 2000); return; } }
            else { twEl.textContent = cur.slice(0, ci - 1); ci--; if (ci === 0) { del = false; ti = (ti + 1) % tw.length; } }
            setTimeout(type, del ? 28 : 55);
        }
        type();

        // Mobile menu
        function toggleMobileMenu() { document.getElementById('mobileMenu').classList.toggle('open'); }
        document.querySelectorAll('#mobileMenu a').forEach(a => {
            a.addEventListener('click', () => document.getElementById('mobileMenu').classList.remove('open'));
        });
    </script>
</body>

</html>