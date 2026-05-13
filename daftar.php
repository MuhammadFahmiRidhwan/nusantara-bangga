<?php
session_start();
require_once __DIR__ . '/includes/koneksi.php';

$info = $pdo->query("SELECT * FROM info_event LIMIT 1")->fetch();
$selectedLombaId = isset($_GET['lomba_id']) ? (int) $_GET['lomba_id'] : null;
$lombaList = $pdo->query("SELECT * FROM lomba WHERE status = 'buka' ORDER BY jam_mulai ASC")->fetchAll();

$success = false;
$serverErr = null;
$nomorUrut = null;
$namaLomba = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lomba_id = (int) ($_POST['lomba_id'] ?? 0);
    $nama = trim($_POST['nama_lengkap'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $usia = (int) ($_POST['usia'] ?? 0);
    $jk = $_POST['jenis_kelamin'] ?? '';
    $rt = trim($_POST['asal_rt'] ?? '');
    $rw = trim($_POST['asal_rw'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');

    if (!$lomba_id || !$nama || !$no_hp || !$usia || !$jk) {
        $serverErr = 'Mohon lengkapi semua kolom yang wajib diisi.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM lomba WHERE id = ? AND status = 'buka'");
        $stmt->execute([$lomba_id]);
        $lombaData = $stmt->fetch();

        if (!$lombaData)
            $serverErr = 'Lomba tidak ditemukan atau sudah ditutup.';
        elseif ($lombaData['terisi'] >= $lombaData['kuota'])
            $serverErr = 'Maaf, kuota untuk lomba ini sudah penuh.';
        elseif ($lombaData['min_usia'] && $usia < $lombaData['min_usia'])
            $serverErr = "Usia minimum lomba ini {$lombaData['min_usia']} tahun.";
        elseif ($lombaData['max_usia'] && $usia > $lombaData['max_usia'])
            $serverErr = "Usia maksimum lomba ini {$lombaData['max_usia']} tahun.";
        else {
            $nomorStmt = $pdo->prepare("SELECT COALESCE(MAX(nomor_urut),0)+1 FROM peserta WHERE lomba_id = ?");
            $nomorStmt->execute([$lomba_id]);
            $nomorBaru = $nomorStmt->fetchColumn();

            $ins = $pdo->prepare("INSERT INTO peserta (lomba_id,nama_lengkap,no_hp,usia,jenis_kelamin,asal_rt,asal_rw,alamat,nomor_urut) VALUES (?,?,?,?,?,?,?,?,?)");
            $ins->execute([$lomba_id, $nama, $no_hp, $usia, $jk, $rt, $rw, $alamat, $nomorBaru]);
            $pdo->prepare("UPDATE lomba SET terisi = terisi+1 WHERE id = ?")->execute([$lomba_id]);

            $success = true;
            $nomorUrut = $nomorBaru;
            $namaLomba = $lombaData['nama_lomba'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <link rel="icon" type="image/png" href="logo.png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Daftar Lomba — <?= htmlspecialchars($info['nama_event'] ?? 'Nusantara Bangga') ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap"
        rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        navy: '#1b5177', 'navy-dark': '#0e3a5c', 'navy-mid': '#164060',
                        sky: '#38b7d3', 'sky-light': '#7ed4e6', cream: '#fdf8f3', merah: '#CE1126',
                    }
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
            font-family: 'Poppins', sans-serif;
        }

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


        /* Hero */
        .page-hero {
            background: linear-gradient(135deg, #0e3a5c 0%, #164060 50%, #1d6b8a 100%);
            position: relative;
            overflow: hidden;
        }

        .page-hero::before {
            content: '';
            position: absolute;
            inset: 0;
            pointer-events: none;
            background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none'%3E%3Cg fill='%2338b7d3' fill-opacity='0.06'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }

        .page-hero::after {
            content: '';
            position: absolute;
            inset: 0;
            pointer-events: none;
            background-image: linear-gradient(rgba(56, 183, 211, .04) 1px, transparent 1px), linear-gradient(90deg, rgba(56, 183, 211, .04) 1px, transparent 1px);
            background-size: 60px 60px;
        }

        @keyframes floatAnim {

            0%,
            100% {
                transform: translateY(0) rotate(0deg)
            }

            50% {
                transform: translateY(-18px) rotate(8deg)
            }
        }

        .float-shape {
            position: absolute;
            border-radius: 50%;
            background: rgba(56, 183, 211, .07);
            animation: floatAnim 7s ease-in-out infinite;
            pointer-events: none;
        }

        /* Sweep btn */
        .sweep-btn {
            display: inline-block;
            position: relative;
            overflow: hidden;
            cursor: pointer;
            background: #1b5177;
            border: 1px solid #38b7d3;
            transition: border-color .3s;
        }

        .sweep-btn::before {
            content: '';
            position: absolute;
            inset: 0;
            background: #38b7d3;
            transform: translateX(-102%);
            transition: transform .4s cubic-bezier(.77, 0, .175, 1);
        }

        .sweep-btn:hover::before {
            transform: translateX(0);
        }

        .sweep-inner {
            position: relative;
            display: block;
            color: white;
            font-weight: 700;
            font-size: .75rem;
            letter-spacing: .12em;
            text-transform: uppercase;
            text-decoration: none;
            transition: color .3s;
        }

        .sweep-btn:hover .sweep-inner {
            color: #0e3a5c;
        }

        /* Lomba card */
        .lomba-radio {
            display: none;
        }

        .lomba-card-select {
            border: 1.5px solid rgba(27, 81, 119, .14);
            background: white;
            cursor: pointer;
            transition: border-color .25s, transform .25s, box-shadow .25s, background .25s;
            position: relative;
            overflow: hidden;
            display: block;
        }

        .lomba-card-select::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 3px;
            background: linear-gradient(to bottom, #1b5177, #38b7d3);
            transform: scaleY(0);
            transform-origin: top;
            transition: transform .3s ease;
        }

        .lomba-card-select:hover {
            border-color: rgba(56, 183, 211, .5);
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(56, 183, 211, .12);
        }

        .lomba-card-select:hover::before {
            transform: scaleY(1);
        }

        .lomba-card-select.selected {
            border-color: #38b7d3;
            background: #f0f9fc;
            box-shadow: 0 0 0 3px rgba(56, 183, 211, .15);
        }

        .lomba-card-select.selected::before {
            transform: scaleY(1);
        }

        .lomba-card-select.penuh {
            opacity: .45;
            cursor: not-allowed;
            pointer-events: none;
        }

        /* Form inputs */
        .form-input {
            width: 100%;
            background: white;
            border: 1.5px solid rgba(27, 81, 119, .18);
            padding: .875rem 1rem;
            font-size: .875rem;
            font-family: 'Poppins', sans-serif;
            color: #1b5177;
            outline: none;
            transition: border-color .25s, box-shadow .25s;
            border-radius: 0;
        }

        .form-input:focus {
            border-color: #38b7d3;
            box-shadow: 0 0 0 3px rgba(56, 183, 211, .12);
        }

        .form-input::placeholder {
            color: #9ca3af;
        }

        .form-label {
            display: block;
            font-size: .65rem;
            font-weight: 700;
            letter-spacing: .12em;
            text-transform: uppercase;
            color: #1b5177;
            margin-bottom: .5rem;
        }

        .form-label span {
            color: #CE1126;
        }

        /* Gender toggle */
        .gender-radio {
            display: none;
        }

        .gender-btn {
            flex: 1;
            border: 1.5px solid rgba(27, 81, 119, .18);
            padding: .75rem;
            text-align: center;
            font-size: .72rem;
            font-weight: 700;
            letter-spacing: .1em;
            text-transform: uppercase;
            color: #9ca3af;
            cursor: pointer;
            transition: all .2s;
            background: white;
            display: block;
        }

        .gender-btn:hover {
            border-color: #38b7d3;
            color: #1b5177;
        }

        .gender-radio:checked+.gender-btn {
            background: #1b5177;
            color: white;
            border-color: #1b5177;
        }

        /* Step indicator pill */
        .step-pill {
            display: flex;
            align-items: center;
            background: white;
            border: 1px solid rgba(27, 81, 119, .12);
            padding: .35rem .4rem;
            width: fit-content;
        }

        .step-item {
            display: flex;
            align-items: center;
            gap: .5rem;
            padding: .35rem .75rem;
            font-size: .62rem;
            font-weight: 700;
            letter-spacing: .1em;
            text-transform: uppercase;
            color: rgba(27, 81, 119, .3);
            transition: all .3s;
            white-space: nowrap;
        }

        .step-item .step-num {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            border: 1.5px solid rgba(27, 81, 119, .2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: .58rem;
            font-weight: 800;
            flex-shrink: 0;
            transition: all .3s;
        }

        .step-item.active {
            color: #1b5177;
        }

        .step-item.active .step-num {
            border-color: #38b7d3;
            color: #38b7d3;
            background: rgba(56, 183, 211, .08);
        }

        .step-item.done {
            color: rgba(27, 81, 119, .45);
        }

        .step-item.done .step-num {
            background: #1b5177;
            border-color: #1b5177;
            color: white;
        }

        .step-separator {
            width: 24px;
            height: 1px;
            background: rgba(27, 81, 119, .12);
            flex-shrink: 0;
            transition: background .3s;
        }

        .step-separator.done {
            background: rgba(27, 81, 119, .35);
        }

        /* Quota bar */
        .quota-bar {
            height: 2px;
            background: rgba(27, 81, 119, .1);
            border-radius: 99px;
            overflow: hidden;
        }

        .quota-fill {
            height: 100%;
            border-radius: 99px;
        }

        /* Badge */
        .badge {
            display: inline-block;
            padding: .2rem .65rem;
            font-size: .58rem;
            font-weight: 700;
            letter-spacing: .1em;
            text-transform: uppercase;
            border-radius: 0;
        }

        .badge-buka {
            background: rgba(56, 183, 211, .12);
            color: #1b5177;
            border: 1px solid rgba(56, 183, 211, .3);
        }

        .badge-penuh {
            background: rgba(206, 17, 38, .08);
            color: #CE1126;
            border: 1px solid rgba(206, 17, 38, .2);
        }

        /* Form sections */
        .form-section {
            display: none;
        }

        .form-section.active {
            display: block;
        }

        /* Toast (in-form) */
        .toast-msg {
            display: flex;
            align-items: flex-start;
            gap: .75rem;
            border-left: 3px solid;
            padding: .85rem 1.1rem;
            font-size: .78rem;
            font-weight: 600;
            margin-bottom: 1.25rem;
            position: relative;
        }

        .toast-error {
            background: rgba(206, 17, 38, .06);
            border-color: #CE1126;
            color: #b91c1c;
        }

        .toast-warning {
            background: rgba(234, 179, 8, .08);
            border-color: #ca8a04;
            color: #92400e;
        }

        .toast-success {
            background: rgba(34, 197, 94, .06);
            border-color: #16a34a;
            color: #15803d;
        }

        .toast-close {
            position: absolute;
            right: .75rem;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            opacity: .45;
            font-size: .7rem;
            background: none;
            border: none;
            padding: 0;
            transition: opacity .2s;
        }

        .toast-close:hover {
            opacity: 1;
        }

        /* Review rows */
        .review-row {
            display: flex;
            gap: 1rem;
            padding: .7rem 0;
            border-bottom: 1px solid rgba(27, 81, 119, .07);
        }

        .review-row:last-child {
            border-bottom: none;
        }

        .review-label {
            font-size: .6rem;
            font-weight: 700;
            letter-spacing: .1em;
            text-transform: uppercase;
            color: #9ca3af;
            flex-shrink: 0;
            width: 90px;
            padding-top: .15rem;
        }

        .review-val {
            font-size: .85rem;
            font-weight: 600;
            color: #1b5177;
            flex: 1;
        }

        /* Sidebar card */
        .sidebar-card {
            background: white;
            border: 1px solid rgba(27, 81, 119, .1);
            padding: 1.4rem;
        }

        .sidebar-title {
            font-size: .6rem;
            font-weight: 700;
            letter-spacing: .14em;
            text-transform: uppercase;
            color: #38b7d3;
            margin-bottom: 1rem;
            display: block;
        }

        /* Lomba chip */
        .lomba-chip {
            display: inline-flex;
            align-items: center;
            gap: .6rem;
            background: rgba(56, 183, 211, .08);
            border: 1px solid rgba(56, 183, 211, .25);
            padding: .45rem .9rem;
            font-size: .7rem;
            font-weight: 700;
            letter-spacing: .07em;
            color: #1b5177;
        }

        .lomba-chip-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #38b7d3;
            flex-shrink: 0;
        }

        /* Buttons */
        .btn-secondary {
            padding: .875rem 1.75rem;
            font-size: .7rem;
            font-weight: 700;
            letter-spacing: .12em;
            text-transform: uppercase;
            border: 1.5px solid rgba(27, 81, 119, .2);
            color: #1b5177;
            background: white;
            cursor: pointer;
            transition: all .25s;
        }

        .btn-secondary:hover {
            border-color: #38b7d3;
            color: #38b7d3;
        }

        /* Consent */
        .checkbox-wrap {
            display: flex;
            align-items: flex-start;
            gap: .85rem;
            cursor: pointer;
            border: 1.5px solid rgba(27, 81, 119, .15);
            background: white;
            padding: 1rem 1.1rem;
            transition: border-color .25s, background .25s;
        }

        .checkbox-wrap:has(input:checked) {
            border-color: #38b7d3;
            background: #f0f9fc;
        }

        .checkbox-wrap input[type="checkbox"] {
            width: 16px;
            height: 16px;
            flex-shrink: 0;
            accent-color: #1b5177;
            margin-top: 2px;
            cursor: pointer;
        }

        .checkbox-wrap span {
            font-size: .78rem;
            color: #1b5177;
            line-height: 1.6;
        }

        /* Success */
        .success-card {
            background: white;
            border: 1px solid rgba(27, 81, 119, .12);
            position: relative;
            overflow: hidden;
        }

        .success-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(to right, #1b5177, #38b7d3);
        }

        .nomor-badge {
            background: linear-gradient(135deg, #1b5177, #0e3a5c);
            border: 1px solid rgba(56, 183, 211, .25);
            color: white;
            text-align: center;
            padding: 2rem;
            position: relative;
            overflow: hidden;
        }

        .nomor-badge::after {
            content: '';
            position: absolute;
            inset: 0;
            background-image: url("data:image/svg+xml,%3Csvg width='40' height='40' viewBox='0 0 40 40' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='%2338b7d3' fill-opacity='0.07'%3E%3Cpath d='M24 22v-2h-2v2h-2v2h2v2h2v-2h2v-2h-2z'/%3E%3C/g%3E%3C/svg%3E");
        }

        @keyframes confettiFall {
            0% {
                transform: translateY(-10px) rotate(0deg);
                opacity: 1
            }

            100% {
                transform: translateY(260px) rotate(720deg);
                opacity: 0
            }
        }

        .confetti-piece {
            position: absolute;
            animation: confettiFall linear forwards;
        }
    </style>
</head>

<body class="bg-cream text-navy">

    <!-- PAGE HERO -->
    <section class="page-hero pt-12 pb-20 relative">
        <div class="float-shape" style="width:180px;height:180px;top:5%;right:5%;animation-delay:0s;"></div>
        <div class="float-shape" style="width:80px;height:80px;bottom:10%;left:3%;animation-delay:2s;"></div>
        <div class="absolute right-[-1rem] top-1/2 -translate-y-1/2 pointer-events-none select-none text-sky/[0.05] font-black italic leading-none"
            style="font-size:clamp(120px,18vw,240px);">81</div>

        <div class="max-w-7xl mx-auto px-6 relative z-10">
            <div class="flex items-center gap-2 mb-5">
                <a href="index.php"
                    class="text-sky/60 text-xs font-bold uppercase tracking-widest hover:text-sky transition-colors">Beranda</a>
                <span class="text-sky/30 text-xs">/</span>
                <span class="text-white/50 text-xs font-bold uppercase tracking-widest">Pendaftaran</span>
            </div>
            <h1 class="text-5xl lg:text-7xl font-black text-white leading-none tracking-tight mb-4">
                Daftar<br><span class="text-sky">Lomba</span>
            </h1>
            <p class="text-white/55 text-sm max-w-xs leading-relaxed">Isi formulir, langsung dapat nomor peserta.
                Gratis!</p>
        </div>

        <div class="absolute bottom-0 left-0 right-0" style="line-height:0;">
            <svg viewBox="0 0 1440 80" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none">
                <path d="M0,40 C240,80 480,0 720,40 C960,80 1200,0 1440,40 L1440,80 L0,80 Z" fill="#fdf8f3" />
            </svg>
        </div>
    </section>

    <!-- MAIN -->
    <section class="py-16 bg-cream min-h-screen">
        <div class="max-w-5xl mx-auto px-6">

            <?php if ($success): ?>

                <!-- ══ SUCCESS ══ -->
                <div id="successCard" class="success-card max-w-xl mx-auto overflow-hidden">
                    <div id="confettiArea" class="relative h-2 overflow-visible"></div>
                    <div class="p-10 lg:p-14">
                        <div class="flex justify-center mb-8">
                            <div
                                class="w-20 h-20 rounded-full border-2 border-sky flex items-center justify-center bg-sky/5 relative">
                                <svg class="w-9 h-9 text-sky" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M5 13l4 4L19 7" />
                                </svg>
                                <div
                                    class="absolute -top-1 -right-1 w-4 h-4 rounded-full bg-green-500 border-2 border-white">
                                </div>
                            </div>
                        </div>
                        <h2 class="text-3xl font-black text-navy text-center mb-2">Pendaftaran Berhasil!</h2>
                        <p class="text-gray-400 text-sm text-center mb-10">Selamat! Kamu sudah terdaftar sebagai peserta.
                        </p>

                        <div class="nomor-badge mb-8 relative z-10">
                            <p class="text-sky/70 text-xs font-bold uppercase tracking-widest mb-2">Nomor Peserta</p>
                            <div class="text-7xl font-black text-white leading-none mb-2 relative z-10">
                                <?= str_pad($nomorUrut, 3, '0', STR_PAD_LEFT) ?>
                            </div>
                            <p class="text-white/55 text-xs uppercase tracking-widest relative z-10">
                                <?= htmlspecialchars($namaLomba) ?>
                            </p>
                        </div>

                        <div class="border border-sky/20 bg-sky/5 p-5 mb-8 space-y-3">
                            <p class="text-xs font-bold uppercase tracking-widest text-sky mb-3">Informasi Penting</p>
                            <?php foreach ([
                                'Simpan nomor peserta sebagai bukti pendaftaran',
                                'Hadir 15 menit sebelum lomba di ' . htmlspecialchars($info['lokasi']),
                                'Info lebih lanjut hubungi ' . htmlspecialchars($info['no_wa']),
                            ] as $tip): ?>
                                <div class="flex items-start gap-2.5">
                                    <svg class="w-4 h-4 text-sky mt-0.5 shrink-0" fill="none" viewBox="0 0 24 24"
                                        stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <p class="text-navy/80 text-xs"><?= $tip ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="flex gap-3 flex-wrap">
                            <a href="daftar.php" class="sweep-btn flex-1"><span
                                    class="sweep-inner px-6 py-3.5 block text-center">Daftar Lomba Lain</span></a>
                            <a href="index.php" class="btn-secondary flex-1 text-center">Kembali ke Beranda</a>
                        </div>
                    </div>
                </div>

            <?php else: ?>

                <!-- ══ FORM ══ -->

                <!-- Step indicator -->
                <div class="mb-10" id="stepPill">
                    <div class="step-pill">
                        <div class="step-item active" id="si-1">
                            <div class="step-num" id="sn-1">1</div><span class="hidden sm:inline">Pilih Lomba</span>
                        </div>
                        <div class="step-separator" id="sep-1"></div>
                        <div class="step-item" id="si-2">
                            <div class="step-num" id="sn-2">2</div><span class="hidden sm:inline">Data Diri</span>
                        </div>
                        <div class="step-separator" id="sep-2"></div>
                        <div class="step-item" id="si-3">
                            <div class="step-num" id="sn-3">3</div><span class="hidden sm:inline">Konfirmasi</span>
                        </div>
                    </div>
                </div>

                <!-- Toast container (in-form) -->
                <div id="toast-area"></div>

                <?php if ($serverErr): ?>
                    <div class="toast-msg toast-error" id="server-err-msg">
                        <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span><?= htmlspecialchars($serverErr) ?></span>
                        <button class="toast-close" onclick="dismissToast(this.parentElement)">✕</button>
                    </div>
                <?php endif; ?>

                <form method="POST" id="mainForm" novalidate>

                    <!-- ─── STEP 1 : Pilih Lomba ─── -->
                    <div class="form-section active" id="section1">
                        <div class="mb-8">
                            <p class="text-xs font-bold uppercase tracking-widest text-sky mb-1">Langkah 1 dari 3</p>
                            <h2 class="text-3xl font-black text-navy leading-tight">Pilih kategori<br>lomba</h2>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-8">
                            <?php foreach ($lombaList as $i => $l):
                                $persen = $l['kuota'] > 0 ? round(($l['terisi'] / $l['kuota']) * 100) : 0;
                                $sisa = $l['kuota'] - $l['terisi'];
                                $isPenuh = $sisa <= 0;
                                $isSelected = ($selectedLombaId == $l['id']);
                                $fillColor = $persen >= 90 ? '#CE1126' : '#1b5177';
                                ?>
                                <label
                                    class="lomba-card-select p-5 <?= $isPenuh ? 'penuh' : '' ?> <?= $isSelected ? 'selected' : '' ?>">
                                    <input type="radio" name="lomba_id" class="lomba-radio" value="<?= $l['id'] ?>"
                                        <?= $isSelected ? 'checked' : '' ?>         <?= $isPenuh ? 'disabled' : '' ?>
                                        onchange="onLombaChange(this, <?= htmlspecialchars(json_encode($l)) ?>)">
                                    <div class="flex items-start justify-between mb-3">
                                        <span
                                            class="text-xs font-black text-sky/35 tracking-widest"><?= str_pad($i + 1, 2, '0', STR_PAD_LEFT) ?></span>
                                        <?= $isPenuh
                                            ? '<span class="badge badge-penuh">Penuh</span>'
                                            : '<span class="badge badge-buka">' . $sisa . ' sisa</span>' ?>
                                    </div>
                                    <h3 class="font-black text-navy text-lg mb-1 leading-tight">
                                        <?= htmlspecialchars($l['nama_lomba']) ?>
                                    </h3>
                                    <p class="text-gray-500 text-xs mb-3 leading-relaxed">
                                        <?= htmlspecialchars($l['deskripsi'] ?? '') ?>
                                    </p>
                                    <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-gray-400 mb-3">
                                        <?php if ($l['jam_mulai']): ?>
                                            <span class="flex items-center gap-1">
                                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                                <?= substr($l['jam_mulai'], 0, 5) ?> WIB
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($l['min_usia']): ?>
                                            <span class="flex items-center gap-1">
                                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                                </svg>
                                                <?= $l['min_usia'] ?>+ tahun
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($l['hadiah']): ?>
                                            <span class="flex items-center gap-1 text-navy font-semibold">
                                                Hadiah
                                                <?= htmlspecialchars($l['hadiah']) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="quota-bar">
                                        <div class="quota-fill" style="width:<?= $persen ?>%;background:<?= $fillColor ?>;">
                                        </div>
                                    </div>
                                </label>
                            <?php endforeach; ?>
                        </div>

                        <!-- Selected chip -->
                        <div id="selectedChip" class="<?= $selectedLombaId ? '' : 'hidden' ?> mb-8">
                            <div class="lomba-chip">
                                <div class="lomba-chip-dot"></div>
                                <span>Dipilih: <strong id="chipName"><?php
                                if ($selectedLombaId) {
                                    foreach ($lombaList as $l) {
                                        if ($l['id'] == $selectedLombaId) {
                                            echo htmlspecialchars($l['nama_lomba']);
                                            break;
                                        }
                                    }
                                }
                                ?></strong></span>
                            </div>
                        </div>

                        <button type="button" onclick="goStep(2)" class="sweep-btn">
                            <span class="sweep-inner px-10 py-4">Lanjut → Data Diri</span>
                        </button>
                    </div>

                    <!-- ─── STEP 2 : Data Diri ─── -->
                    <div class="form-section" id="section2">
                        <div class="mb-8">
                            <div class="lomba-chip mb-5">
                                <div class="lomba-chip-dot"></div>
                                <span>Lomba: <strong id="s2-chip">—</strong></span>
                                <button type="button" onclick="goStep(1)"
                                    class="ml-3 text-sky/55 hover:text-sky text-xs font-bold transition-colors">Ganti</button>
                            </div>
                            <p class="text-xs font-bold uppercase tracking-widest text-sky mb-1">Langkah 2 dari 3</p>
                            <h2 class="text-3xl font-black text-navy leading-tight">Isi data<br>dirimu</h2>
                        </div>

                        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                            <!-- Fields -->
                            <div class="lg:col-span-2 space-y-5">
                                <div>
                                    <label class="form-label">Nama Lengkap <span>*</span></label>
                                    <input type="text" name="nama_lengkap" id="f-nama" class="form-input"
                                        placeholder="Contoh: Nahmier Davis"
                                        value="<?= htmlspecialchars($_POST['nama_lengkap'] ?? '') ?>">
                                </div>
                                <div>
                                    <label class="form-label">Nomor HP / WhatsApp <span>*</span></label>
                                    <input type="tel" name="no_hp" id="f-hp" class="form-input"
                                        placeholder="Contoh: 08123456789"
                                        value="<?= htmlspecialchars($_POST['no_hp'] ?? '') ?>">
                                    <p class="text-xs text-gray-400 mt-1.5">Hanya angka, tanpa tanda + atau spasi.</p>
                                </div>
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="form-label">Usia (Tahun) <span>*</span></label>
                                        <input type="number" name="usia" id="f-usia" class="form-input" placeholder="23"
                                            min="1" max="120" value="<?= htmlspecialchars($_POST['usia'] ?? '') ?>">
                                    </div>
                                    <div>
                                        <label class="form-label">Jenis Kelamin <span>*</span></label>
                                        <div class="flex gap-0">
                                            <input type="radio" name="jenis_kelamin" value="L" id="jkL" class="gender-radio"
                                                <?= (($_POST['jenis_kelamin'] ?? '') === 'L') ? 'checked' : '' ?>>
                                            <label for="jkL" class="gender-btn"><span class="text-2xl leading-none">♂</span>
                                                Laki</label>
                                            <input type="radio" name="jenis_kelamin" value="P" id="jkP" class="gender-radio"
                                                <?= (($_POST['jenis_kelamin'] ?? '') === 'P') ? 'checked' : '' ?>>
                                            <label for="jkP" class="gender-btn"><span class="text-2xl leading-none">♀</span>
                                                Perempuan</label>
                                        </div>
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="form-label">RT</label>
                                        <input type="text" name="asal_rt" id="f-rt" class="form-input" placeholder="001"
                                            value="<?= htmlspecialchars($_POST['asal_rt'] ?? '') ?>" maxlength="5">
                                    </div>
                                    <div>
                                        <label class="form-label">RW</label>
                                        <input type="text" name="asal_rw" id="f-rw" class="form-input" placeholder="005"
                                            value="<?= htmlspecialchars($_POST['asal_rw'] ?? '') ?>" maxlength="5">
                                    </div>
                                </div>
                                <div>
                                    <label class="form-label">Alamat Lengkap</label>
                                    <textarea name="alamat" id="f-alamat" class="form-input resize-none" rows="3"
                                        placeholder="Jl. / Blok / No rumah..."><?= htmlspecialchars($_POST['alamat'] ?? '') ?></textarea>
                                </div>
                            </div>

                            <!-- Sidebar -->
                            <div class="lg:col-span-1">
                                <div class="sidebar-card sticky top-28">
                                    <span class="sidebar-title">Ringkasan</span>
                                    <div class="pb-4 mb-4 border-b border-navy/10">
                                        <p class="text-xs text-gray-400 mb-0.5">Lomba dipilih</p>
                                        <p class="font-black text-navy text-base leading-tight" id="s2-sum-nama">—</p>
                                        <p class="text-xs text-gray-400 mt-1" id="s2-sum-jam">—</p>
                                        <p class="text-xs text-sky font-semibold mt-0.5" id="s2-sum-hadiah"></p>
                                    </div>
                                    <div class="space-y-2.5 text-xs text-gray-500">
                                        <div class="flex justify-between items-center">
                                            <span>Biaya daftar</span>
                                            <span class="font-bold text-green-600">GRATIS</span>
                                        </div>
                                        <div class="flex justify-between items-start gap-2">
                                            <span>Lokasi</span>
                                            <span
                                                class="font-semibold text-navy text-right"><?= htmlspecialchars($info['lokasi']) ?></span>
                                        </div>
                                        <div class="flex justify-between items-center">
                                            <span>Tanggal</span>
                                            <span class="font-semibold text-navy">17 Agustus 2026</span>
                                        </div>
                                    </div>
                                    <div class="mt-5 pt-4 border-t border-navy/10">
                                        <p class="text-xs text-gray-400">Ada pertanyaan?</p>
                                        <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $info['no_wa']) ?>"
                                            target="_blank"
                                            class="text-sky font-semibold text-xs hover:underline"><?= htmlspecialchars($info['no_wa']) ?></a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="flex gap-3 mt-8">
                            <button type="button" onclick="goStep(1)" class="btn-secondary">← Kembali</button>
                            <button type="button" onclick="goStep(3)" class="sweep-btn">
                                <span class="sweep-inner px-10 py-4">Lanjut → Konfirmasi</span>
                            </button>
                        </div>
                    </div>

                    <!-- ─── STEP 3 : Konfirmasi ─── -->
                    <div class="form-section" id="section3">
                        <div class="mb-8">
                            <div class="lomba-chip mb-5">
                                <div class="lomba-chip-dot"></div>
                                <span>Lomba: <strong id="s3-chip">—</strong></span>
                                <button type="button" onclick="goStep(1)"
                                    class="ml-3 text-sky/55 hover:text-sky text-xs font-bold transition-colors">Ganti</button>
                            </div>
                            <p class="text-xs font-bold uppercase tracking-widest text-sky mb-1">Langkah 3 dari 3</p>
                            <h2 class="text-3xl font-black text-navy leading-tight">Periksa &amp;<br>konfirmasi</h2>
                        </div>

                        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                            <div class="lg:col-span-2">
                                <!-- Review card -->
                                <div class="border border-navy/10 bg-white mb-6">
                                    <div
                                        class="px-5 py-3.5 border-b border-navy/10 bg-sky/5 flex items-center justify-between">
                                        <p class="text-xs font-bold uppercase tracking-widest text-sky">Data Pendaftaran</p>
                                        <button type="button" onclick="goStep(2)"
                                            class="text-xs font-bold uppercase tracking-widest text-gray-400 hover:text-sky transition-colors">Edit
                                            →</button>
                                    </div>
                                    <div class="px-5 py-2">
                                        <div class="review-row"><span class="review-label">Lomba</span><span
                                                class="review-val font-black" id="rv-lomba">—</span></div>
                                        <div class="review-row"><span class="review-label">Nama</span><span
                                                class="review-val" id="rv-nama">—</span></div>
                                        <div class="review-row"><span class="review-label">No HP</span><span
                                                class="review-val" id="rv-hp">—</span></div>
                                        <div class="review-row"><span class="review-label">Usia</span><span
                                                class="review-val" id="rv-usia">—</span></div>
                                        <div class="review-row"><span class="review-label">Kelamin</span><span
                                                class="review-val" id="rv-jk">—</span></div>
                                        <div class="review-row"><span class="review-label">RT / RW</span><span
                                                class="review-val" id="rv-rtrw">—</span></div>
                                        <div class="review-row"><span class="review-label">Alamat</span><span
                                                class="review-val" id="rv-alamat">—</span></div>
                                    </div>
                                </div>

                                <!-- Consent -->
                                <label class="checkbox-wrap mb-8 block">
                                    <input type="checkbox" id="setuju">
                                    <span>Saya menyatakan bahwa data yang diisi adalah benar dan bersedia mengikuti
                                        peraturan lomba pada acara <strong>HUT RI ke-81 Nusantara Bangga</strong>.</span>
                                </label>

                                <div class="flex gap-3 flex-wrap">
                                    <button type="button" onclick="goStep(2)" class="btn-secondary">← Kembali</button>
                                    <button type="submit" class="sweep-btn" id="submitBtn">
                                        <span class="sweep-inner px-10 py-4" id="submitLabel">Daftarkan Sekarang →</span>
                                    </button>
                                </div>
                            </div>

                            <!-- Sidebar step 3 -->
                            <div class="lg:col-span-1 space-y-4">
                                <div class="sidebar-card">
                                    <span class="sidebar-title">Jadwal Lomba</span>
                                    <div class="text-4xl font-black text-navy leading-none mb-1" id="s3-jam">—</div>
                                    <p class="text-xs text-gray-400">WIB · 17 Agustus 2026</p>
                                    <div class="h-px bg-navy/10 my-4"></div>
                                    <p class="text-xs text-gray-400 mb-1">Lokasi</p>
                                    <p class="text-navy text-sm font-semibold"><?= htmlspecialchars($info['lokasi']) ?></p>
                                </div>
                                <div class="sidebar-card">
                                    <span class="sidebar-title">Tips Hari-H</span>
                                    <ul class="space-y-2.5 text-xs text-gray-500">
                                        <li class="flex items-start gap-2"><span
                                                class="text-sky font-bold mt-0.5">→</span>Hadir 15 menit sebelum waktu lomba
                                        </li>
                                        <li class="flex items-start gap-2"><span
                                                class="text-sky font-bold mt-0.5">→</span>Kenakan pakaian nyaman dan
                                            bersepatu</li>
                                        <li class="flex items-start gap-2"><span
                                                class="text-sky font-bold mt-0.5">→</span>Tunjukkan nomor peserta ke panitia
                                        </li>
                                        <li class="flex items-start gap-2"><span
                                                class="text-sky font-bold mt-0.5">→</span>Semangat dan bersenang-senang!
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>

                </form>
            <?php endif; ?>

        </div>
    </section>

    <!-- FOOTER -->
    <footer style="background:#0e3a5c;" class="pt-16 pb-10 px-6 text-center">
        <div class="max-w-4xl mx-auto">
            <span class="text-white text-xl font-bold">Nusantara <span class="text-sky">Bangga</span></span>
            <div class="flex justify-center gap-6 mt-4 mb-6 text-xs">
                <a href="index.php#lomba" class="text-sky/70 hover:text-sky transition-colors">Lomba</a>
                <a href="index.php#jadwal" class="text-sky/70 hover:text-sky transition-colors">Jadwal</a>
                <a href="index.php#kontak" class="text-sky/70 hover:text-sky transition-colors">Kontak</a>
            </div>
            <div class="border-t border-white/10 pt-6 text-white/30 text-xs">
                &copy; 2026 Nusantara <span class="text-sky">Bangga</span> — Dengan semangat persatuan, kita bangun
                Indonesia yang maju.
            </div>
        </div>
    </footer>

    <script>

        // ── Data ──────────────────────────────────────────────────────────
        const lombaData = <?= json_encode(array_column($lombaList, null, 'id')) ?>;
        let currentStep = 1;
        let selectedLomba = null;

        // Pre-select from URL
        <?php if ($selectedLombaId): ?>
            window.addEventListener('DOMContentLoaded', () => {
                const pre = document.querySelector('input[name="lomba_id"]:checked');
                if (pre) { const d = lombaData[pre.value]; if (d) setSelectedLomba(d); }
            });
        <?php endif; ?>

        // ── Toast ─────────────────────────────────────────────────────────
        const ICONS = {
            error: '<svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
            warning: '<svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>',
            success: '<svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
        };

        function showToast(msg, type = 'error', duration = 4500) {
            const area = document.getElementById('toast-area');
            // Remove same-type toast
            area.querySelectorAll('.toast-msg').forEach(t => dismissToast(t));

            const el = document.createElement('div');
            el.className = `toast-msg toast-${type}`;
            el.innerHTML = `${ICONS[type]}<span>${msg}</span><button class="toast-close" onclick="dismissToast(this.parentElement)">✕</button>`;
            area.appendChild(el);
            gsap.fromTo(el, { opacity: 0, y: -10 }, { opacity: 1, y: 0, duration: .3, ease: 'power2.out' });

            if (duration > 0) setTimeout(() => { if (el.parentElement) dismissToast(el); }, duration);
        }

        function dismissToast(el) {
            if (!el || !el.parentElement) return;
            gsap.to(el, { opacity: 0, y: -8, duration: .2, onComplete: () => el.remove() });
        }

        // ── Lomba selection ───────────────────────────────────────────────
        function onLombaChange(radio, data) {
            setSelectedLomba(data);
            document.querySelectorAll('.lomba-card-select').forEach(c => c.classList.remove('selected'));
            radio.closest('.lomba-card-select').classList.add('selected');
            // Clear toast on selection
            document.getElementById('toast-area').querySelectorAll('.toast-msg').forEach(t => dismissToast(t));
        }

        function setSelectedLomba(data) {
            selectedLomba = data;
            const chip = document.getElementById('selectedChip');
            if (chip) { chip.classList.remove('hidden'); setText('chipName', data.nama_lomba); }
            setText('s2-chip', data.nama_lomba);
            setText('s2-sum-nama', data.nama_lomba);
            setText('s2-sum-jam', data.jam_mulai ? data.jam_mulai.substring(0, 5) + ' WIB' : '—');
            const h = document.getElementById('s2-sum-hadiah');
            if (h) h.textContent = data.hadiah ? 'Hadiah: ' + data.hadiah : '';
            setText('s3-chip', data.nama_lomba);
            setText('s3-jam', data.jam_mulai ? data.jam_mulai.substring(0, 5) : '—');
        }

        function setText(id, val) { const el = document.getElementById(id); if (el) el.textContent = val || '—'; }

        // ── Step navigation ───────────────────────────────────────────────
        function goStep(step) {
            // Validate before advancing
            if (step > currentStep) {
                if (currentStep === 1) {
                    if (!document.querySelector('input[name="lomba_id"]:checked')) {
                        showToast('Silakan pilih salah satu lomba terlebih dahulu.', 'warning');
                        gsap.to('#section1', { keyframes: { x: [0, -10, 10, -8, 8, -4, 4, -2, 2, 0] }, duration: .5 });
                        return;
                    }
                }
                if (currentStep === 2) {
                    const nama = document.getElementById('f-nama').value.trim();
                    const hp = document.getElementById('f-hp').value.trim();
                    const usia = document.getElementById('f-usia').value;
                    const jk = document.querySelector('input[name="jenis_kelamin"]:checked');

                    if (!nama || nama.length < 3) {
                        showToast('Nama lengkap minimal 3 karakter.', 'error');
                        document.getElementById('f-nama').focus();
                        return;
                    }
                    if (!hp || !/^[0-9]{8,16}$/.test(hp)) {
                        showToast('Nomor HP tidak valid. Masukkan 8–16 digit angka tanpa spasi.', 'error');
                        document.getElementById('f-hp').focus();
                        return;
                    }
                    if (!usia || parseInt(usia) < 1 || parseInt(usia) > 120) {
                        showToast('Usia tidak valid. Masukkan antara 1–120 tahun.', 'error');
                        document.getElementById('f-usia').focus();
                        return;
                    }
                    if (!jk) {
                        showToast('Pilih jenis kelamin terlebih dahulu.', 'warning');
                        return;
                    }
                }
            }

            if (step === 3) fillReview();

            const dir = step > currentStep ? 1 : -1;
            const out = document.getElementById('section' + currentStep);
            const inn = document.getElementById('section' + step);

            gsap.to(out, {
                opacity: 0, x: -28 * dir, duration: .2, ease: 'power1.in',
                onComplete: () => {
                    out.classList.remove('active');
                    inn.classList.add('active');
                    gsap.fromTo(inn, { opacity: 0, x: 28 * dir }, { opacity: 1, x: 0, duration: .3, ease: 'power2.out' });
                    document.getElementById('toast-area').querySelectorAll('.toast-msg').forEach(t => t.remove());
                }
            });

            currentStep = step;
            updateStepUI();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function fillReview() {
            const lombaId = document.querySelector('input[name="lomba_id"]:checked')?.value;
            const ld = lombaData[lombaId] || {};
            const jkV = document.querySelector('input[name="jenis_kelamin"]:checked')?.value;
            const rt = document.getElementById('f-rt').value || '—';
            const rw = document.getElementById('f-rw').value || '—';
            setText('rv-lomba', ld.nama_lomba);
            setText('rv-nama', document.getElementById('f-nama').value);
            setText('rv-hp', document.getElementById('f-hp').value);
            setText('rv-usia', document.getElementById('f-usia').value ? document.getElementById('f-usia').value + ' tahun' : '—');
            setText('rv-jk', jkV === 'L' ? 'Laki-laki' : jkV === 'P' ? 'Perempuan' : '—');
            setText('rv-rtrw', `RT ${rt} / RW ${rw}`);
            setText('rv-alamat', document.getElementById('f-alamat').value || '—');
            setText('s3-chip', ld.nama_lomba);
            setText('s3-jam', ld.jam_mulai ? ld.jam_mulai.substring(0, 5) : '—');
        }

        function updateStepUI() {
            [1, 2, 3].forEach(i => {
                const item = document.getElementById('si-' + i);
                const num = document.getElementById('sn-' + i);
                item.classList.remove('active', 'done');
                if (i < currentStep) { item.classList.add('done'); num.innerHTML = '✓'; }
                else if (i === currentStep) { item.classList.add('active'); num.textContent = i; }
                else { num.textContent = i; }
            });
            [1, 2].forEach(i => {
                const sep = document.getElementById('sep-' + i);
                if (sep) sep.classList.toggle('done', i < currentStep);
            });
        }

        // ── Submit guard ──────────────────────────────────────────────────
        document.getElementById('mainForm')?.addEventListener('submit', function (e) {
            if (!document.getElementById('setuju')?.checked) {
                e.preventDefault();
                showToast('Harap centang pernyataan persetujuan sebelum mendaftar.', 'warning', 5000);
                return;
            }
            const btn = document.getElementById('submitBtn');
            if (btn) {
                btn.disabled = true;
                document.getElementById('submitLabel').textContent = 'Memproses…';
            }
        });

        // ── GSAP entrance ─────────────────────────────────────────────────
        gsap.from('#stepPill', { y: 16, opacity: 0, duration: .5, delay: .1, ease: 'power2.out' });
        gsap.from('#section1', { y: 28, opacity: 0, duration: .6, delay: .2, ease: 'power3.out' });


        // ── Confetti ──────────────────────────────────────────────────────
        <?php if ($success): ?>
            window.addEventListener('DOMContentLoaded', () => {
                gsap.from('#successCard', { y: 40, opacity: 0, duration: .7, ease: 'power3.out' });
                const area = document.getElementById('confettiArea');
                const colors = ['#38b7d3', '#1b5177', '#CE1126', '#22c55e', '#fbbf24'];
                for (let i = 0; i < 32; i++) {
                    const el = document.createElement('div');
                    const size = 4 + Math.random() * 8;
                    el.className = 'confetti-piece';
                    el.style.cssText = `left:${Math.random() * 100}%;width:${size}px;height:${size}px;background:${colors[Math.floor(Math.random() * colors.length)]};border-radius:${Math.random() > .5 ? '50%' : '2px'};animation-duration:${1.4 + Math.random() * 2}s;animation-delay:${Math.random() * .7}s;`;
                    area.appendChild(el);
                }
            });
        <?php endif; ?>
    </script>
</body>

</html>