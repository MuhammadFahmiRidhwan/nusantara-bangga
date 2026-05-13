<?php
session_start();
require_once __DIR__ . '/../includes/koneksi.php';

// ── AUTH CHECK ────────────────────────────────────────────────────────────────
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// ── HELPER ───────────────────────────────────────────────────────────────────
function e($v)
{
    return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8');
}
function pad($n)
{
    return str_pad($n, 2, '0', STR_PAD_LEFT);
}
function flash($msg, $type = 'success')
{
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
}
function getFlash()
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

// ── ACTIVE TAB ────────────────────────────────────────────────────────────────
$tab = $_GET['tab'] ?? 'dashboard';
$allowed_tabs = ['dashboard', 'lomba', 'peserta', 'event', 'admin'];
if (!in_array($tab, $allowed_tabs))
    $tab = 'dashboard';

// ══════════════════════════════════════════════════════════════════════════════
// POST HANDLERS (CRUD)
// ══════════════════════════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'lomba_create') {
        $stmt = $pdo->prepare("INSERT INTO lomba (nama_lomba,deskripsi,kuota,hadiah,min_usia,max_usia,tanggal,jam_mulai,status) VALUES (?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$_POST['nama_lomba'], $_POST['deskripsi'], $_POST['kuota'], $_POST['hadiah'], $_POST['min_usia'] ?: null, $_POST['max_usia'] ?: null, $_POST['tanggal'], $_POST['jam_mulai'], $_POST['status']]);
        flash('Lomba berhasil ditambahkan!');
        header('Location: admin.php?tab=lomba');
        exit;
    }
    if ($action === 'lomba_update') {
        $stmt = $pdo->prepare("UPDATE lomba SET nama_lomba=?,deskripsi=?,kuota=?,hadiah=?,min_usia=?,max_usia=?,tanggal=?,jam_mulai=?,status=? WHERE id=?");
        $stmt->execute([$_POST['nama_lomba'], $_POST['deskripsi'], $_POST['kuota'], $_POST['hadiah'], $_POST['min_usia'] ?: null, $_POST['max_usia'] ?: null, $_POST['tanggal'], $_POST['jam_mulai'], $_POST['status'], $_POST['id']]);
        flash('Lomba berhasil diperbarui!');
        header('Location: admin.php?tab=lomba');
        exit;
    }
    if ($action === 'lomba_delete') {
        $pdo->prepare("DELETE FROM lomba WHERE id=?")->execute([$_POST['id']]);
        flash('Lomba berhasil dihapus.', 'danger');
        header('Location: admin.php?tab=lomba');
        exit;
    }
    if ($action === 'peserta_update') {
        $stmt = $pdo->prepare("UPDATE peserta SET nama_lengkap=?,no_hp=?,usia=?,jenis_kelamin=?,asal_rt=?,asal_rw=?,alamat=?,status=?,nomor_urut=? WHERE id=?");
        $stmt->execute([$_POST['nama_lengkap'], $_POST['no_hp'], $_POST['usia'], $_POST['jenis_kelamin'], $_POST['asal_rt'], $_POST['asal_rw'], $_POST['alamat'], $_POST['status'], $_POST['nomor_urut'], $_POST['id']]);
        $pdo->prepare("UPDATE lomba SET terisi=(SELECT COUNT(*) FROM peserta WHERE lomba_id=? AND status!='gugur') WHERE id=?")->execute([$_POST['lomba_id'], $_POST['lomba_id']]);
        flash('Data peserta diperbarui!');
        header('Location: admin.php?tab=peserta');
        exit;
    }
    if ($action === 'peserta_delete') {
        $lombaId = $pdo->query("SELECT lomba_id FROM peserta WHERE id=" . (int) $_POST['id'])->fetchColumn();
        $pdo->prepare("DELETE FROM peserta WHERE id=?")->execute([$_POST['id']]);
        if ($lombaId)
            $pdo->prepare("UPDATE lomba SET terisi=(SELECT COUNT(*) FROM peserta WHERE lomba_id=? AND status!='gugur') WHERE id=?")->execute([$lombaId, $lombaId]);
        flash('Peserta berhasil dihapus.', 'danger');
        header('Location: admin.php?tab=peserta');
        exit;
    }
    if ($action === 'event_update') {
        $stmt = $pdo->prepare("UPDATE info_event SET nama_event=?,deskripsi=?,tahun=?,lokasi=?,email=?,no_wa=?,maps_embed=? WHERE id=1");
        $stmt->execute([$_POST['nama_event'], $_POST['deskripsi'], $_POST['tahun'], $_POST['lokasi'], $_POST['email'], $_POST['no_wa'], $_POST['maps_embed']]);
        flash('Info event berhasil diperbarui!');
        header('Location: admin.php?tab=event');
        exit;
    }
    if ($action === 'admin_create') {
        $hash = password_hash($_POST['password'], PASSWORD_BCRYPT);
        $pdo->prepare("INSERT INTO admin (username,password,nama) VALUES (?,?,?)")->execute([$_POST['username'], $hash, $_POST['nama']]);
        flash('Admin berhasil ditambahkan!');
        header('Location: admin.php?tab=admin');
        exit;
    }
    if ($action === 'admin_update') {
        if (!empty($_POST['password'])) {
            $hash = password_hash($_POST['password'], PASSWORD_BCRYPT);
            $pdo->prepare("UPDATE admin SET username=?,password=?,nama=? WHERE id=?")->execute([$_POST['username'], $hash, $_POST['nama'], $_POST['id']]);
        } else {
            $pdo->prepare("UPDATE admin SET username=?,nama=? WHERE id=?")->execute([$_POST['username'], $_POST['nama'], $_POST['id']]);
        }
        flash('Data admin diperbarui!');
        header('Location: admin.php?tab=admin');
        exit;
    }
    if ($action === 'admin_delete') {
        if ($_POST['id'] != $_SESSION['admin_id']) {
            $pdo->prepare("DELETE FROM admin WHERE id=?")->execute([$_POST['id']]);
            flash('Admin dihapus.', 'danger');
        } else {
            flash('Tidak bisa menghapus akun sendiri!', 'warning');
        }
        header('Location: admin.php?tab=admin');
        exit;
    }
    if ($action === 'logout') {
        session_destroy();
        header('Location: login.php');
        exit;
    }
}

// ── FETCH DATA ────────────────────────────────────────────────────────────────
$lombaList = $pdo->query("SELECT * FROM lomba ORDER BY jam_mulai ASC")->fetchAll();
$pesertaList = $pdo->query("SELECT p.*,l.nama_lomba FROM peserta p JOIN lomba l ON p.lomba_id=l.id ORDER BY p.created_at DESC")->fetchAll();
$adminList = $pdo->query("SELECT * FROM admin ORDER BY id ASC")->fetchAll();
$info = $pdo->query("SELECT * FROM info_event LIMIT 1")->fetch();

$totalLomba = count($lombaList);
$totalPeserta = $pdo->query("SELECT COUNT(*) FROM peserta WHERE status!='gugur'")->fetchColumn();
$totalHadir = $pdo->query("SELECT COUNT(*) FROM peserta WHERE status='hadir'")->fetchColumn();
$lombaAktif = $pdo->query("SELECT COUNT(*) FROM lomba WHERE status='buka'")->fetchColumn();

$editLomba = null;
$editPeserta = null;
$editAdmin = null;
if (isset($_GET['edit_lomba']))
    $editLomba = $pdo->query("SELECT * FROM lomba WHERE id=" . (int) $_GET['edit_lomba'])->fetch();
if (isset($_GET['edit_peserta']))
    $editPeserta = $pdo->query("SELECT * FROM peserta WHERE id=" . (int) $_GET['edit_peserta'])->fetch();
if (isset($_GET['edit_admin']))
    $editAdmin = $pdo->query("SELECT * FROM admin WHERE id=" . (int) $_GET['edit_admin'])->fetch();

$flash = getFlash();
$adminMe = $pdo->query("SELECT * FROM admin WHERE id=" . (int) $_SESSION['admin_id'])->fetch();
// ── PHP HELPER FUNCTIONS (output HTML) ───────────────────────────────────────
function form_input($label, $name, $value = '', $required = false, $type = 'text', $placeholder = '')
{
    $req = $required ? 'required' : '';
    $ph = $placeholder ? 'placeholder="' . htmlspecialchars($placeholder) . '"' : '';
    $val = 'value="' . htmlspecialchars($value ?? '') . '"';
    $inputType = $type === 'password' ? 'password' : $type;
    return '<div class="mb-5">
        <label class="block text-[0.7rem] font-bold uppercase tracking-widest text-navy mb-1.5">' . htmlspecialchars($label) . '</label>
        <input type="' . $inputType . '" name="' . htmlspecialchars($name) . '" ' . $val . ' ' . $req . ' ' . $ph . ' class="w-full px-3.5 py-2.5 border border-navy/20 bg-white text-[0.82rem] text-[#1a2e3b] outline-none transition-all duration-200 focus:border-sky focus:shadow-[0_0_0_3px_rgba(56,183,211,0.12)]" />
    </div>';
}

function include_partial_badge($status, $label = null)
{
    if ($label === null)
        $label = ucfirst($status);
    $map = [
        'buka' => 'bg-green-500/10 text-green-700 border border-green-500/25',
        'tutup' => 'bg-merah/[0.08] text-merah border border-merah/20',
        'selesai' => 'bg-navy/[0.08] text-navy border border-navy/20',
        'terdaftar' => 'bg-sky/10 text-sky-700 border border-sky/30',
        'lolos' => 'bg-green-500/10 text-green-700 border border-green-500/25',
        'hadir' => 'bg-lime-500/10 text-lime-800 border border-lime-500/25',
        'gugur' => 'bg-red-500/[0.08] text-red-700 border border-red-500/20',
    ];
    $cls = $map[$status] ?? 'bg-gray-100 text-gray-600 border border-gray-200';
    echo '<span class="inline-flex items-center px-2 py-0.5 text-[0.6rem] font-bold uppercase tracking-wide ' . $cls . '">' . htmlspecialchars($label) . '</span>';
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <link rel="icon" type="image/png" href="../logo.png">
    <meta name="viewport" content="width=device-width,initial-scale=1.0" />
    <title>Admin Panel — Nusantara Bangga</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet" />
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
                    fontFamily: {
                        sans: ['Poppins', 'sans-serif'],
                    },
                    width: { sidebar: '260px' },
                    keyframes: {
                        pulse: {
                            '0%': { boxShadow: '0 0 0 0 rgba(34,197,94,0.4)' },
                            '70%': { boxShadow: '0 0 0 7px rgba(34,197,94,0)' },
                            '100%': { boxShadow: '0 0 0 0 rgba(34,197,94,0)' },
                        },
                    },
                    animation: {
                        pulse: 'pulse 2s infinite',
                    },
                }
            }
        }
    </script>
    <style type="text/tailwindcss">
        @layer base {
            *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
            html { scroll-behavior: smooth; }
        body { font-family: 'Poppins', sans-serif; }
            ::-webkit-scrollbar       { width: 4px; height: 4px; }
            ::-webkit-scrollbar-track { background: #f0f4f8; }
            ::-webkit-scrollbar-thumb { background: #38b7d3; border-radius: 3px; }
        }
        @layer utilities {
            /* Sidebar bg pattern */
            .sidebar-pattern {
                background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none'%3E%3Cg fill='%2338b7d3' fill-opacity='0.04'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
            }
            /* Stat card top accent */
            .stat-card-accent::before {
                content: '';
                position: absolute;
                top: 0; left: 0; right: 0;
                height: 3px;
                background: linear-gradient(to right, #1b5177, #38b7d3);
            }
            /* Quota bar fill */
            .quota-fill {
                height: 100%;
                border-radius: 9999px;
                background: #1b5177;
                transition: width 0.5s;
            }
            .quota-fill-danger { background: #CE1126; }
            /* Select arrow */
            .form-select {
                appearance: none;
                background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%231b5177' stroke-width='2'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E");
                background-repeat: no-repeat;
                background-position: right 0.75rem center;
                background-size: 1rem;
                padding-right: 2.5rem;
            }
            /* Pulse dot animation */
            .pulse-dot {
                width: 7px; height: 7px;
                border-radius: 50%;
                background: #22c55e;
                display: inline-block;
                animation: pulse 2s infinite;
            }
        }
    </style>
</head>

<body class="bg-[#f0f4f8] text-[#1a2e3b] overflow-x-hidden">

    <!-- ── CONFIRM DIALOG ──────────────────────────────────────────────────────── -->
    <div id="confirmOverlay"
        class="fixed inset-0 bg-navy-dark/55 backdrop-blur-md z-[300] hidden items-center justify-center p-4">
        <div class="bg-white max-w-sm w-full border-t-[3px] border-merah p-8 text-center">
            <svg class="w-10 h-10 mx-auto mb-3 text-merah" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                    d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
            </svg>
            <h3 class="font-black text-navy text-base mb-1">Konfirmasi Hapus</h3>
            <p class="text-gray-500 text-sm mb-5">Data yang dihapus tidak dapat dikembalikan. Yakin ingin melanjutkan?
            </p>
            <div class="flex gap-3 justify-center">
                <button onclick="closeConfirm()"
                    class="inline-flex items-center gap-1.5 px-4 py-2 text-[0.7rem] font-bold uppercase tracking-widest border border-navy/20 text-navy hover:border-sky hover:text-sky transition-colors duration-200 cursor-pointer">Batal</button>
                <form id="confirmForm" method="POST">
                    <input type="hidden" name="action" id="confirmAction" />
                    <input type="hidden" name="id" id="confirmId" />
                    <input type="hidden" name="lomba_id" id="confirmLombaId" />
                    <button type="submit"
                        class="inline-flex items-center gap-1.5 px-4 py-2 text-[0.7rem] font-bold uppercase tracking-widest bg-merah/10 text-merah border border-merah/25 hover:bg-merah hover:text-white transition-all duration-200 cursor-pointer">Ya,
                        Hapus</button>
                </form>
            </div>
        </div>
    </div>

    <!-- ── SIDEBAR OVERLAY (mobile) ───────────────────────────────────────────── -->
    <div id="sidebarOverlay" class="hidden fixed inset-0 bg-black/40 z-[99]" onclick="closeSidebar()"></div>

    <!-- ── SIDEBAR ─────────────────────────────────────────────────────────────── -->
    <aside id="sidebar"
        class="sidebar-pattern fixed top-0 left-0 bottom-0 w-[260px] bg-navy-dark flex flex-col border-r border-sky/10 overflow-y-auto z-[100] transition-transform duration-300 -translate-x-full md:translate-x-0">

        <!-- Logo -->
        <div class="px-6 pt-6 pb-4 border-b border-white/[0.07] flex items-center gap-3">
            <div
                class="w-9 h-9 rounded-[10px] bg-sky flex items-center justify-center text-white font-black text-sm flex-shrink-0">
                NB</div>
            <div>
                <p class="text-white font-black text-sm leading-none">Nusantara<span class="text-sky"> Bangga</span></p>
                <p class="text-[0.65rem] mt-0.5 text-white/35">Admin Panel</p>
            </div>
        </div>

        <!-- Nav -->
        <nav class="flex-1 py-4">
            <p class="px-5 py-2 text-[0.65rem] font-bold uppercase tracking-widest text-white/20">Menu Utama</p>
            <?php
            $navItems = [
                ['tab' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z', 'badge' => null],
                ['tab' => 'lomba', 'label' => 'Lomba', 'icon' => 'M16.5 18.75h-9m9 0a3 3 0 013 3h-15a3 3 0 013-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.007 0H9.497m5.007 0a7.454 7.454 0 01-.982-3.172M9.497 14.25a7.454 7.454 0 00.981-3.172M5.25 4.236c-.982.143-1.954.317-2.916.52A6.003 6.003 0 007.73 9.728M5.25 4.236V4.5c0 2.108.966 3.99 2.48 5.228M5.25 4.236V2.721C7.456 2.41 9.71 2.25 12 2.25c2.291 0 4.545.16 6.75.47v1.516M7.73 9.728a6.726 6.726 0 002.748 1.35m8.272-6.842V4.5c0 2.108-.966 3.99-2.48 5.228m2.48-5.492a46.32 46.32 0 012.916.52 6.003 6.003 0 01-5.395 4.972m0 0a6.726 6.726 0 01-2.749 1.35m0 0a6.772 6.772 0 01-3.044 0', 'badge' => $totalLomba],
                ['tab' => 'peserta', 'label' => 'Peserta', 'icon' => 'M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z', 'badge' => $totalPeserta],
                ['tab' => 'event', 'label' => 'Info Event', 'icon' => 'M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z', 'badge' => null],
                ['tab' => 'admin', 'label' => 'Admin', 'icon' => 'M17.982 18.725A7.488 7.488 0 0012 15.75a7.488 7.488 0 00-5.982 2.975m11.963 0a9 9 0 10-11.963 0m11.963 0A8.966 8.966 0 0112 21a8.966 8.966 0 01-5.982-2.275M15 9.75a3 3 0 11-6 0 3 3 0 016 0z', 'badge' => null],
            ];
            foreach ($navItems as $n):
                $active = $tab === $n['tab'];
                ?>
                <a href="admin.php?tab=<?= $n['tab'] ?>"
                    class="flex items-center gap-3 px-5 py-3 text-[0.75rem] font-bold uppercase tracking-widest no-underline border-l-2 transition-all duration-200 <?= $active ? 'text-white bg-sky/[0.12] border-l-sky' : 'text-white/55 border-l-transparent hover:text-white/90 hover:bg-sky/[0.07] hover:border-l-sky/30' ?>">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="<?= $n['icon'] ?>" />
                    </svg>
                    <?= $n['label'] ?>
                    <?php if ($n['badge']): ?>
                        <span
                            class="ml-auto bg-sky text-navy-dark text-[0.6rem] font-black px-2 py-0.5 rounded-full"><?= $n['badge'] ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>

            <div class="mx-4 my-4 h-px bg-gradient-to-r from-transparent via-navy/20 to-transparent"></div>
            <p class="px-5 py-2 text-[0.65rem] font-bold uppercase tracking-widest text-white/20">Sistem</p>

            <a href="/index.php" target="_blank"
                class="flex items-center gap-3 px-5 py-3 text-[0.75rem] font-bold uppercase tracking-widest no-underline border-l-2 border-l-transparent text-white/55 transition-all duration-200 hover:text-white/90 hover:bg-sky/[0.07] hover:border-l-sky/30">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                </svg>
                Lihat Website
            </a>
            <form method="POST" style="display:contents;">
                <input type="hidden" name="action" value="logout" />
                <button type="submit"
                    class="flex items-center gap-3 w-full px-5 py-3 text-[0.75rem] font-bold uppercase tracking-widest border-l-2 border-l-transparent text-white/55 bg-transparent border-0 cursor-pointer transition-all duration-200 hover:text-white/90 hover:bg-sky/[0.07] hover:border-l-sky/30">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                    </svg>
                    Logout
                </button>
            </form>
        </nav>

        <!-- Admin info -->
        <div class="p-4 border-t border-white/[0.07] flex items-center gap-3">
            <div
                class="w-8 h-8 rounded-lg bg-sky flex items-center justify-center text-navy-dark font-black text-xs flex-shrink-0">
                <?= strtoupper(substr($adminMe['nama'] ?? 'A', 0, 1)) ?>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-white text-xs font-bold truncate"><?= e($adminMe['nama'] ?? '') ?></p>
                <p class="text-white/35 text-xs truncate">@<?= e($adminMe['username'] ?? '') ?></p>
            </div>
            <span class="pulse-dot"></span>
        </div>
    </aside>

    <!-- ── MAIN ─────────────────────────────────────────────────────────────────── -->
    <div id="main" class="md:ml-[260px] min-h-screen flex flex-col">

        <!-- TOPBAR -->
        <div
            class="bg-white border-b border-navy/[0.14] px-4 md:px-8 py-4 flex items-center justify-between sticky top-0 z-50">
            <div class="flex items-center gap-3">
                <!-- Mobile toggle -->
                <button onclick="toggleSidebar()"
                    class="md:hidden flex items-center justify-center w-9 h-9 border border-navy/20 text-navy cursor-pointer bg-transparent hover:border-sky hover:text-sky transition-colors duration-200">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
                <div>
                    <p class="text-[0.65rem] text-gray-400 uppercase tracking-widest">Admin Panel</p>
                    <p class="font-bold text-navy text-sm capitalize">
                        <?= $tab === 'dashboard' ? 'Dashboard' : ucfirst($tab) ?>
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <span class="text-xs text-gray-400 hidden sm:block"><?= date('d M Y') ?></span>
            </div>
        </div>

        <!-- CONTENT -->
        <div class="p-4 md:p-8 flex-1">

            <?php if ($flash): ?>
                <div class="flash-msg flex items-center gap-2 px-5 py-3.5 border-l-[3px] mb-6 text-[0.8rem] font-semibold
            <?php if ($flash['type'] === 'success')
                echo 'bg-green-500/[0.08] border-green-500 text-green-700';
            elseif ($flash['type'] === 'danger')
                echo 'bg-merah/[0.08] border-merah text-merah';
            else
                echo 'bg-amber-400/10 border-amber-400 text-amber-800'; ?>">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="<?= $flash['type'] === 'success' ? 'M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z' : 'M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z' ?>" />
                    </svg>
                    <?= e($flash['msg']) ?>
                </div>
            <?php endif; ?>

            <?php /* ══════════════════════ DASHBOARD ══════════════════════ */ ?>
            <?php if ($tab === 'dashboard'): ?>

                <div class="flex items-end justify-between flex-wrap gap-4 mb-7">
                    <div>
                        <h1 class="font-display font-black text-[1.6rem] text-navy leading-tight">Dashboard</h1>
                        <p class="text-[0.75rem] text-gray-400 uppercase tracking-widest mt-1">Ringkasan data event HUT RI
                        </p>
                    </div>
                </div>

                <!-- Stats grid -->
                <div class="grid grid-cols-[repeat(auto-fill,minmax(200px,1fr))] gap-4 mb-8">
                    <?php
                    $cards = [
                        ['val' => $totalLomba, 'label' => 'Total Lomba', 'sub' => $lombaAktif . ' aktif', 'icon' => 'M16.5 18.75h-9m9 0a3 3 0 013 3h-15a3 3 0 013-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.007 0H9.497m5.007 0a7.454 7.454 0 01-.982-3.172M9.497 14.25a7.454 7.454 0 00.981-3.172M5.25 4.236c-.982.143-1.954.317-2.916.52A6.003 6.003 0 007.73 9.728M5.25 4.236V4.5c0 2.108.966 3.99 2.48 5.228M5.25 4.236V2.721C7.456 2.41 9.71 2.25 12 2.25c2.291 0 4.545.16 6.75.47v1.516M7.73 9.728a6.726 6.726 0 002.748 1.35m8.272-6.842V4.5c0 2.108-.966 3.99-2.48 5.228m2.48-5.492a46.32 46.32 0 012.916.52 6.003 6.003 0 01-5.395 4.972m0 0a6.726 6.726 0 01-2.749 1.35m0 0a6.772 6.772 0 01-3.044 0'],
                        ['val' => $totalPeserta, 'label' => 'Peserta Terdaftar', 'sub' => 'Aktif (non-gugur)', 'icon' => 'M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z'],
                        ['val' => $totalHadir, 'label' => 'Peserta Hadir', 'sub' => 'Status hadir', 'icon' => 'M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
                        ['val' => $lombaAktif, 'label' => 'Lomba Buka', 'sub' => 'Pendaftaran aktif', 'icon' => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z'],
                    ];
                    foreach ($cards as $c):
                        ?>
                        <div
                            class="stat-card-accent relative bg-white border border-navy/[0.14] p-6 overflow-hidden transition-all duration-300 hover:shadow-[0_8px_32px_rgba(27,81,119,0.1)] hover:-translate-y-0.5">
                            <div class="flex items-start justify-between mb-4">
                                <div class="w-10 h-10 rounded-lg bg-sky/10 flex items-center justify-center">
                                    <svg class="w-[1.1rem] h-[1.1rem] text-sky" fill="none" viewBox="0 0 24 24"
                                        stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                            d="<?= $c['icon'] ?>" />
                                    </svg>
                                </div>
                                <span class="text-xs text-gray-400"><?= $c['sub'] ?></span>
                            </div>
                            <p class="font-display font-black text-3xl text-navy"><?= $c['val'] ?></p>
                            <p class="text-[0.7rem] font-bold uppercase tracking-widest text-sky mt-1"><?= $c['label'] ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Kuota Lomba -->
                <div class="bg-white border border-navy/[0.14] overflow-hidden mb-6">
                    <div class="px-5 py-3.5 border-b border-navy/[0.14] flex items-center justify-between bg-sky/[0.03]">
                        <span class="text-[0.7rem] font-bold uppercase tracking-[0.12em] text-navy">Kuota Lomba</span>
                        <a href="admin.php?tab=lomba"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-[0.62rem] font-bold uppercase tracking-widest border border-navy/20 text-navy no-underline hover:border-sky hover:text-sky transition-colors duration-200">Kelola
                            Lomba</a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse">
                            <thead>
                                <tr>
                                    <?php foreach (['#', 'Nama Lomba', 'Waktu', 'Kuota', 'Terisi', 'Progress', 'Hadiah', 'Status'] as $h): ?>
                                        <th
                                            class="text-left px-4 py-3 text-[0.65rem] font-bold uppercase tracking-widest text-sky bg-sky/[0.06] border-b border-navy/[0.14] whitespace-nowrap">
                                            <?= $h ?>
                                        </th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($lombaList as $i => $l):
                                    $persen = $l['kuota'] > 0 ? round(($l['terisi'] / $l['kuota']) * 100) : 0; ?>
                                    <tr class="hover:[&>td]:bg-[#f8fffe] transition-colors duration-150">
                                        <td class="px-4 py-3.5 border-b border-navy/[0.14] text-gray-400 font-mono text-xs">
                                            <?= pad($i + 1) ?>
                                        </td>
                                        <td class="px-4 py-3.5 border-b border-navy/[0.14] font-semibold text-navy text-sm">
                                            <?= e($l['nama_lomba']) ?>
                                        </td>
                                        <td class="px-4 py-3.5 border-b border-navy/[0.14] text-gray-400 text-sm">
                                            <?= $l['jam_mulai'] ? substr($l['jam_mulai'], 0, 5) : '--' ?> WIB
                                        </td>
                                        <td class="px-4 py-3.5 border-b border-navy/[0.14] text-sm"><?= $l['kuota'] ?></td>
                                        <td class="px-4 py-3.5 border-b border-navy/[0.14] text-sm"><?= $l['terisi'] ?></td>
                                        <td class="px-4 py-3.5 border-b border-navy/[0.14] min-w-[100px]">
                                            <div class="h-1 bg-navy/[0.08] rounded-full overflow-hidden min-w-[60px]">
                                                <div class="quota-fill <?= $persen >= 90 ? 'quota-fill-danger' : '' ?>"
                                                    style="width:<?= $persen ?>%"></div>
                                            </div>
                                            <span class="text-xs text-gray-400 mt-0.5 block"><?= $persen ?>%</span>
                                        </td>
                                        <td class="px-4 py-3.5 border-b border-navy/[0.14] text-sm">
                                            <?= e($l['hadiah'] ?? '-') ?>
                                        </td>
                                        <td class="px-4 py-3.5 border-b border-navy/[0.14]">
                                            <?php include_partial_badge($l['status']); ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Recent peserta -->
                <div class="bg-white border border-navy/[0.14] overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-navy/[0.14] flex items-center justify-between bg-sky/[0.03]">
                        <span class="text-[0.7rem] font-bold uppercase tracking-[0.12em] text-navy">Peserta Terbaru</span>
                        <a href="admin.php?tab=peserta"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-[0.62rem] font-bold uppercase tracking-widest border border-navy/20 text-navy no-underline hover:border-sky hover:text-sky transition-colors duration-200">Lihat
                            Semua</a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse">
                            <thead>
                                <tr>
                                    <?php foreach (['#', 'Nama', 'Lomba', 'RT/RW', 'Status', 'Daftar'] as $h): ?>
                                        <th
                                            class="text-left px-4 py-3 text-[0.65rem] font-bold uppercase tracking-widest text-sky bg-sky/[0.06] border-b border-navy/[0.14] whitespace-nowrap">
                                            <?= $h ?>
                                        </th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_slice($pesertaList, 0, 8) as $i => $p): ?>
                                    <tr class="hover:[&>td]:bg-[#f8fffe] transition-colors duration-150">
                                        <td class="px-4 py-3.5 border-b border-navy/[0.14] text-gray-400 font-mono text-xs">
                                            <?= pad($i + 1) ?>
                                        </td>
                                        <td class="px-4 py-3.5 border-b border-navy/[0.14] font-semibold text-navy text-sm">
                                            <?= e($p['nama_lengkap']) ?>
                                        </td>
                                        <td class="px-4 py-3.5 border-b border-navy/[0.14] text-sm"><?= e($p['nama_lomba']) ?>
                                        </td>
                                        <td class="px-4 py-3.5 border-b border-navy/[0.14] text-gray-400 text-sm">RT
                                            <?= e($p['asal_rt']) ?>/RW <?= e($p['asal_rw']) ?>
                                        </td>
                                        <td class="px-4 py-3.5 border-b border-navy/[0.14]">
                                            <?php include_partial_badge($p['status']); ?>
                                        </td>
                                        <td class="px-4 py-3.5 border-b border-navy/[0.14] text-gray-400 text-xs">
                                            <?= date('d M Y', strtotime($p['created_at'])) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <?php /* ══════════════════════ LOMBA ══════════════════════ */ ?>
            <?php elseif ($tab === 'lomba'): ?>

                <div class="flex items-end justify-between flex-wrap gap-4 mb-7">
                    <div>
                        <h1 class="font-display font-black text-[1.6rem] text-navy leading-tight">Kelola Lomba</h1>
                        <p class="text-[0.75rem] text-gray-400 uppercase tracking-widest mt-1"><?= count($lombaList) ?>
                            kategori terdaftar</p>
                    </div>
                    <button onclick="openModal('modalLomba')"
                        class="inline-flex items-center gap-1.5 px-4 py-2.5 text-[0.7rem] font-bold uppercase tracking-widest bg-navy text-white cursor-pointer border-0 hover:bg-sky hover:text-navy-dark transition-all duration-200">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        Tambah Lomba
                    </button>
                </div>

                <?php if ($editLomba): ?>
                    <div class="bg-white border border-navy/[0.14] overflow-hidden mb-6 border-t-[3px] border-t-sky">
                        <div class="px-5 py-3.5 border-b border-navy/[0.14] flex items-center justify-between bg-sky/[0.03]">
                            <span class="text-[0.7rem] font-bold uppercase tracking-[0.12em] text-navy">Edit Lomba:
                                <?= e($editLomba['nama_lomba']) ?></span>
                            <a href="admin.php?tab=lomba"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-[0.62rem] font-bold uppercase tracking-widest border border-navy/20 text-navy no-underline hover:border-sky hover:text-sky transition-colors duration-200">Batal</a>
                        </div>
                        <div class="p-6">
                            <form method="POST">
                                <input type="hidden" name="action" value="lomba_update" />
                                <input type="hidden" name="id" value="<?= $editLomba['id'] ?>" />
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <?php echo form_input('Nama Lomba', 'nama_lomba', $editLomba['nama_lomba'], true); ?>
                                    <?php echo form_input('Hadiah', 'hadiah', $editLomba['hadiah']); ?>
                                </div>
                                <div class="mb-5">
                                    <label
                                        class="block text-[0.7rem] font-bold uppercase tracking-widest text-navy mb-1.5">Deskripsi</label>
                                    <textarea name="deskripsi"
                                        class="w-full px-3.5 py-2.5 border border-navy/20 bg-white text-[0.82rem]  text-[#1a2e3b] outline-none transition-all duration-200 focus:border-sky focus:shadow-[0_0_0_3px_rgba(56,183,211,0.12)] resize-y min-h-[80px]"><?= e($editLomba['deskripsi']) ?></textarea>
                                </div>
                                <div class="grid grid-cols-[repeat(auto-fill,minmax(200px,1fr))] gap-4">
                                    <?php echo form_input('Kuota', 'kuota', $editLomba['kuota'], true, 'number'); ?>
                                    <?php echo form_input('Min Usia', 'min_usia', $editLomba['min_usia'], false, 'number'); ?>
                                    <?php echo form_input('Max Usia', 'max_usia', $editLomba['max_usia'], false, 'number'); ?>
                                    <?php echo form_input('Tanggal', 'tanggal', $editLomba['tanggal'], false, 'date'); ?>
                                    <?php echo form_input('Jam Mulai', 'jam_mulai', substr($editLomba['jam_mulai'], 0, 5), false, 'time'); ?>
                                    <div class="mb-5">
                                        <label
                                            class="block text-[0.7rem] font-bold uppercase tracking-widest text-navy mb-1.5">Status</label>
                                        <select name="status"
                                            class="form-select w-full px-3.5 py-2.5 border border-navy/20 bg-white text-[0.82rem]  text-[#1a2e3b] outline-none transition-all duration-200 focus:border-sky focus:shadow-[0_0_0_3px_rgba(56,183,211,0.12)]">
                                            <?php foreach (['buka', 'tutup', 'selesai'] as $s): ?>
                                                <option value="<?= $s ?>" <?= $editLomba['status'] === $s ? 'selected' : '' ?>>
                                                    <?= ucfirst($s) ?>
                                                </option><?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="flex gap-3 justify-end mt-2">
                                    <a href="admin.php?tab=lomba"
                                        class="inline-flex items-center gap-1.5 px-4 py-2 text-[0.7rem] font-bold uppercase tracking-widest border border-navy/20 text-navy no-underline hover:border-sky hover:text-sky transition-colors duration-200">Batal</a>
                                    <button type="submit"
                                        class="inline-flex items-center gap-1.5 px-4 py-2 text-[0.7rem] font-bold uppercase tracking-widest bg-navy text-white cursor-pointer border-0 hover:bg-sky hover:text-navy-dark transition-all duration-200">Simpan
                                        Perubahan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="bg-white border border-navy/[0.14] overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-navy/[0.14] bg-sky/[0.03]">
                        <span class="text-[0.7rem] font-bold uppercase tracking-[0.12em] text-navy">Daftar Lomba</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse">
                            <thead>
                                <tr>
                                    <?php foreach (['#', 'Nama Lomba', 'Waktu', 'Kuota', 'Hadiah', 'Usia', 'Status', 'Aksi'] as $h): ?>
                                        <th
                                            class="text-left px-4 py-3 text-[0.65rem] font-bold uppercase tracking-widest text-sky bg-sky/[0.06] border-b border-navy/[0.14] whitespace-nowrap">
                                            <?= $h ?>
                                        </th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($lombaList)): ?>
                                    <tr>
                                        <td colspan="8">
                                            <div class="py-12 text-center text-gray-400"><svg
                                                    class="w-12 h-12 mx-auto mb-4 text-gray-300" fill="none" viewBox="0 0 24 24"
                                                    stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                                        d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
                                                </svg>Belum ada lomba</div>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($lombaList as $i => $l):
                                        $persen = $l['kuota'] > 0 ? round(($l['terisi'] / $l['kuota']) * 100) : 0; ?>
                                        <tr class="hover:[&>td]:bg-[#f8fffe] transition-colors duration-150">
                                            <td class="px-4 py-3.5 border-b border-navy/[0.14] text-gray-400 font-mono text-xs">
                                                <?= pad($i + 1) ?>
                                            </td>
                                            <td class="px-4 py-3.5 border-b border-navy/[0.14]">
                                                <p class="font-semibold text-navy text-sm"><?= e($l['nama_lomba']) ?></p>
                                                <p class="text-xs text-gray-400 mt-0.5">
                                                    <?= mb_strimwidth($l['deskripsi'] ?? '', 0, 50, '…') ?>
                                                </p>
                                            </td>
                                            <td class="px-4 py-3.5 border-b border-navy/[0.14]">
                                                <p class="font-bold text-navy text-sm">
                                                    <?= $l['jam_mulai'] ? substr($l['jam_mulai'], 0, 5) : '--' ?>
                                                </p>
                                                <p class="text-xs text-gray-400">
                                                    <?= $l['tanggal'] ? date('d M Y', strtotime($l['tanggal'])) : '-' ?>
                                                </p>
                                            </td>
                                            <td class="px-4 py-3.5 border-b border-navy/[0.14]">
                                                <p class="text-sm font-bold text-navy"><?= $l['terisi'] ?>/<?= $l['kuota'] ?></p>
                                                <div class="h-1 bg-navy/[0.08] rounded-full overflow-hidden mt-1 w-20">
                                                    <div class="quota-fill <?= $persen >= 90 ? 'quota-fill-danger' : '' ?>"
                                                        style="width:<?= $persen ?>%"></div>
                                                </div>
                                            </td>
                                            <td class="px-4 py-3.5 border-b border-navy/[0.14] text-sm">
                                                <?= e($l['hadiah'] ?? '-') ?>
                                            </td>
                                            <td class="px-4 py-3.5 border-b border-navy/[0.14] text-xs text-gray-500">
                                                <?= $l['min_usia'] ?? '*' ?>–<?= $l['max_usia'] ?? '*' ?> th
                                            </td>
                                            <td class="px-4 py-3.5 border-b border-navy/[0.14]">
                                                <?php include_partial_badge($l['status']); ?>
                                            </td>
                                            <td class="px-4 py-3.5 border-b border-navy/[0.14]">
                                                <div class="flex gap-1.5 flex-wrap">
                                                    <a href="admin.php?tab=lomba&edit_lomba=<?= $l['id'] ?>"
                                                        class="inline-flex items-center justify-center w-8 h-8 border border-navy/20 text-navy no-underline hover:border-sky hover:text-sky transition-colors duration-200"
                                                        title="Edit">
                                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"
                                                            stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                                d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125" />
                                                        </svg>
                                                    </a>
                                                    <button onclick="confirmDelete('lomba_delete','<?= $l['id'] ?>')"
                                                        class="inline-flex items-center justify-center w-8 h-8 bg-merah/10 text-merah border border-merah/25 cursor-pointer hover:bg-merah hover:text-white transition-all duration-200"
                                                        title="Hapus">
                                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"
                                                            stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                                d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                                        </svg>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- MODAL TAMBAH LOMBA -->
                <div id="modalLomba"
                    class="fixed inset-0 bg-navy-dark/50 backdrop-blur z-[200] flex items-center justify-center p-4 opacity-0 pointer-events-none transition-opacity duration-250">
                    <div
                        class="bg-white max-w-xl w-full max-h-[90vh] overflow-y-auto border-t-[3px] border-sky shadow-[0_24px_80px_rgba(14,58,92,0.25)] translate-y-5 transition-transform duration-250">
                        <div class="px-6 py-5 border-b border-navy/[0.14] flex items-center justify-between">
                            <h3 class="font-display font-black text-navy">Tambah Lomba Baru</h3>
                            <button onclick="closeModal('modalLomba')"
                                class="inline-flex items-center justify-center w-8 h-8 border border-navy/20 text-navy cursor-pointer bg-transparent hover:border-sky hover:text-sky transition-colors duration-200">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                        <form method="POST">
                            <input type="hidden" name="action" value="lomba_create" />
                            <div class="p-6">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <?php echo form_input('Nama Lomba *', 'nama_lomba', '', true, 'text', 'cth. Balap Karung'); ?>
                                    <?php echo form_input('Hadiah', 'hadiah', '', false, 'text', 'cth. Rp 300.000'); ?>
                                </div>
                                <div class="mb-5">
                                    <label
                                        class="block text-[0.7rem] font-bold uppercase tracking-widest text-navy mb-1.5">Deskripsi</label>
                                    <textarea name="deskripsi" placeholder="Deskripsi singkat lomba..."
                                        class="w-full px-3.5 py-2.5 border border-navy/20 bg-white text-[0.82rem]  text-[#1a2e3b] outline-none transition-all duration-200 focus:border-sky focus:shadow-[0_0_0_3px_rgba(56,183,211,0.12)] resize-y min-h-[80px]"></textarea>
                                </div>
                                <div class="grid grid-cols-[repeat(auto-fill,minmax(160px,1fr))] gap-4">
                                    <?php echo form_input('Kuota *', 'kuota', '30', true, 'number'); ?>
                                    <?php echo form_input('Min Usia', 'min_usia', '', false, 'number', 'cth. 7'); ?>
                                    <?php echo form_input('Max Usia', 'max_usia', '', false, 'number', 'cth. 99'); ?>
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <?php echo form_input('Tanggal', 'tanggal', '2025-08-17', false, 'date'); ?>
                                    <?php echo form_input('Jam Mulai', 'jam_mulai', '08:00', false, 'time'); ?>
                                </div>
                                <div class="mb-5">
                                    <label
                                        class="block text-[0.7rem] font-bold uppercase tracking-widest text-navy mb-1.5">Status</label>
                                    <select name="status"
                                        class="form-select w-full px-3.5 py-2.5 border border-navy/20 bg-white text-[0.82rem]  text-[#1a2e3b] outline-none transition-all duration-200 focus:border-sky focus:shadow-[0_0_0_3px_rgba(56,183,211,0.12)]">
                                        <option value="buka">Buka</option>
                                        <option value="tutup">Tutup</option>
                                        <option value="selesai">Selesai</option>
                                    </select>
                                </div>
                            </div>
                            <div class="px-6 py-4 border-t border-navy/[0.14] flex gap-3 justify-end">
                                <button type="button" onclick="closeModal('modalLomba')"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 text-[0.7rem] font-bold uppercase tracking-widest border border-navy/20 text-navy cursor-pointer bg-transparent hover:border-sky hover:text-sky transition-colors duration-200">Batal</button>
                                <button type="submit"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 text-[0.7rem] font-bold uppercase tracking-widest bg-navy text-white cursor-pointer border-0 hover:bg-sky hover:text-navy-dark transition-all duration-200">Simpan
                                    Lomba</button>
                            </div>
                        </form>
                    </div>
                </div>

                <?php /* ══════════════════════ PESERTA ══════════════════════ */ ?>
            <?php elseif ($tab === 'peserta'): ?>

                <div class="flex items-end justify-between flex-wrap gap-4 mb-7">
                    <div>
                        <h1 class="font-display font-black text-[1.6rem] text-navy leading-tight">Kelola Peserta</h1>
                        <p class="text-[0.75rem] text-gray-400 uppercase tracking-widest mt-1"><?= count($pesertaList) ?>
                            peserta total</p>
                    </div>
                    <form method="GET" class="flex gap-2 items-center">
                        <input type="hidden" name="tab" value="peserta" />
                        <select name="filter_lomba" onchange="this.form.submit()"
                            class="form-select px-3 py-2 text-[0.75rem] border border-navy/20 bg-white text-[#1a2e3b] outline-none focus:border-sky transition-colors duration-200">
                            <option value="">Semua Lomba</option>
                            <?php foreach ($lombaList as $lo): ?>
                                <option value="<?= $lo['id'] ?>" <?= ($_GET['filter_lomba'] ?? '') == $lo['id'] ? 'selected' : '' ?>>
                                    <?= e($lo['nama_lomba']) ?>
                                </option><?php endforeach; ?>
                        </select>
                    </form>
                </div>

                <?php
                $filteredPeserta = $pesertaList;
                if (!empty($_GET['filter_lomba']))
                    $filteredPeserta = array_filter($pesertaList, fn($p) => $p['lomba_id'] == $_GET['filter_lomba']);
                ?>

                <?php if ($editPeserta): ?>
                    <div class="bg-white border-t-[3px] border-t-sky border border-navy/[0.14] overflow-hidden mb-6">
                        <div class="px-5 py-3.5 border-b border-navy/[0.14] flex items-center justify-between bg-sky/[0.03]">
                            <span class="text-[0.7rem] font-bold uppercase tracking-[0.12em] text-navy">Edit Peserta:
                                <?= e($editPeserta['nama_lengkap']) ?></span>
                            <a href="admin.php?tab=peserta"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-[0.62rem] font-bold uppercase tracking-widest border border-navy/20 text-navy no-underline hover:border-sky hover:text-sky transition-colors duration-200">Batal</a>
                        </div>
                        <div class="p-6">
                            <form method="POST">
                                <input type="hidden" name="action" value="peserta_update" />
                                <input type="hidden" name="id" value="<?= $editPeserta['id'] ?>" />
                                <input type="hidden" name="lomba_id" value="<?= $editPeserta['lomba_id'] ?>" />
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <?php echo form_input('Nama Lengkap', 'nama_lengkap', $editPeserta['nama_lengkap'], true); ?>
                                    <?php echo form_input('No HP', 'no_hp', $editPeserta['no_hp']); ?>
                                    <?php echo form_input('Usia', 'usia', $editPeserta['usia'], false, 'number'); ?>
                                    <div class="mb-5">
                                        <label
                                            class="block text-[0.7rem] font-bold uppercase tracking-widest text-navy mb-1.5">Jenis
                                            Kelamin</label>
                                        <select name="jenis_kelamin"
                                            class="form-select w-full px-3.5 py-2.5 border border-navy/20 bg-white text-[0.82rem]  text-[#1a2e3b] outline-none transition-all duration-200 focus:border-sky focus:shadow-[0_0_0_3px_rgba(56,183,211,0.12)]">
                                            <option value="L" <?= $editPeserta['jenis_kelamin'] === 'L' ? 'selected' : '' ?>>
                                                Laki-laki
                                            </option>
                                            <option value="P" <?= $editPeserta['jenis_kelamin'] === 'P' ? 'selected' : '' ?>>
                                                Perempuan
                                            </option>
                                        </select>
                                    </div>
                                    <?php echo form_input('Asal RT', 'asal_rt', $editPeserta['asal_rt']); ?>
                                    <?php echo form_input('Asal RW', 'asal_rw', $editPeserta['asal_rw']); ?>
                                    <?php echo form_input('Nomor Urut', 'nomor_urut', $editPeserta['nomor_urut'], false, 'number'); ?>
                                    <div class="mb-5">
                                        <label
                                            class="block text-[0.7rem] font-bold uppercase tracking-widest text-navy mb-1.5">Status</label>
                                        <select name="status"
                                            class="form-select w-full px-3.5 py-2.5 border border-navy/20 bg-white text-[0.82rem]  text-[#1a2e3b] outline-none transition-all duration-200 focus:border-sky focus:shadow-[0_0_0_3px_rgba(56,183,211,0.12)]">
                                            <?php foreach (['terdaftar', 'lolos', 'gugur', 'hadir'] as $s): ?>
                                                <option value="<?= $s ?>" <?= $editPeserta['status'] === $s ? 'selected' : '' ?>>
                                                    <?= ucfirst($s) ?>
                                                </option><?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="mb-5">
                                    <label
                                        class="block text-[0.7rem] font-bold uppercase tracking-widest text-navy mb-1.5">Alamat</label>
                                    <textarea name="alamat"
                                        class="w-full px-3.5 py-2.5 border border-navy/20 bg-white text-[0.82rem]  text-[#1a2e3b] outline-none transition-all duration-200 focus:border-sky focus:shadow-[0_0_0_3px_rgba(56,183,211,0.12)] resize-y min-h-[80px]"><?= e($editPeserta['alamat']) ?></textarea>
                                </div>
                                <div class="flex gap-3 justify-end mt-2">
                                    <a href="admin.php?tab=peserta"
                                        class="inline-flex items-center gap-1.5 px-4 py-2 text-[0.7rem] font-bold uppercase tracking-widest border border-navy/20 text-navy no-underline hover:border-sky hover:text-sky transition-colors duration-200">Batal</a>
                                    <button type="submit"
                                        class="inline-flex items-center gap-1.5 px-4 py-2 text-[0.7rem] font-bold uppercase tracking-widest bg-navy text-white cursor-pointer border-0 hover:bg-sky hover:text-navy-dark transition-all duration-200">Simpan
                                        Perubahan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="bg-white border border-navy/[0.14] overflow-hidden">
                    <div
                        class="px-5 py-3.5 border-b border-navy/[0.14] flex items-center justify-between flex-wrap gap-3 bg-sky/[0.03]">
                        <span
                            class="text-[0.7rem] font-bold uppercase tracking-[0.12em] text-navy"><?= count($filteredPeserta) ?>
                            Peserta Ditemukan</span>
                        <div class="flex gap-1.5 flex-wrap">
                            <?php
                            $statusGroups = ['terdaftar' => 0, 'lolos' => 0, 'hadir' => 0, 'gugur' => 0];
                            foreach ($filteredPeserta as $p)
                                $statusGroups[$p['status']]++;
                            foreach ($statusGroups as $st => $count):
                                ?>
                                <?php include_partial_badge($st, ucfirst($st) . ': ' . $count); ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse">
                            <thead>
                                <tr>
                                    <?php foreach (['#', 'Nama', 'Lomba', 'HP', 'Usia/JK', 'RT/RW', 'No Urut', 'Status', 'Daftar', 'Aksi'] as $h): ?>
                                        <th
                                            class="text-left px-4 py-3 text-[0.65rem] font-bold uppercase tracking-widest text-sky bg-sky/[0.06] border-b border-navy/[0.14] whitespace-nowrap">
                                            <?= $h ?>
                                        </th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($filteredPeserta)): ?>
                                    <tr>
                                        <td colspan="10">
                                            <div class="py-12 text-center text-gray-400">
                                                <svg class="w-12 h-12 mx-auto mb-4 text-gray-300" fill="none"
                                                    viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                                        d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                                                </svg>Belum ada peserta
                                            </div>
                                        </td>
                                    </tr>
                                <?php else:
                                    $idx = 0;
                                    foreach ($filteredPeserta as $p):
                                        $idx++; ?>
                                        <tr class="hover:[&>td]:bg-[#f8fffe] transition-colors duration-150">
                                            <td class="px-4 py-3.5 border-b border-navy/[0.14] text-gray-400 font-mono text-xs">
                                                <?= pad($idx) ?>
                                            </td>
                                            <td class="px-4 py-3.5 border-b border-navy/[0.14]">
                                                <p class="font-semibold text-navy text-sm"><?= e($p['nama_lengkap']) ?></p>
                                                <p class="text-xs text-gray-400"><?= e($p['alamat'] ?? '') ?></p>
                                            </td>
                                            <td class="px-4 py-3.5 border-b border-navy/[0.14] text-sm"><?= e($p['nama_lomba']) ?>
                                            </td>
                                            <td class="px-4 py-3.5 border-b border-navy/[0.14] text-xs text-gray-500">
                                                <?= e($p['no_hp']) ?>
                                            </td>
                                            <td class="px-4 py-3.5 border-b border-navy/[0.14] text-sm"><?= $p['usia'] ?> th /
                                                <?= $p['jenis_kelamin'] === 'L' ? 'L' : 'P' ?>
                                            </td>
                                            <td class="px-4 py-3.5 border-b border-navy/[0.14] text-xs text-gray-500">RT
                                                <?= e($p['asal_rt']) ?> / RW <?= e($p['asal_rw']) ?>
                                            </td>
                                            <td class="px-4 py-3.5 border-b border-navy/[0.14] font-bold text-navy text-center">
                                                <?= $p['nomor_urut'] ?? '-' ?>
                                            </td>
                                            <td class="px-4 py-3.5 border-b border-navy/[0.14]">
                                                <?php include_partial_badge($p['status']); ?>
                                            </td>
                                            <td class="px-4 py-3.5 border-b border-navy/[0.14] text-xs text-gray-400">
                                                <?= date('d/m/y H:i', strtotime($p['created_at'])) ?>
                                            </td>
                                            <td class="px-4 py-3.5 border-b border-navy/[0.14]">
                                                <div class="flex gap-1.5">
                                                    <a href="admin.php?tab=peserta&edit_peserta=<?= $p['id'] ?>"
                                                        class="inline-flex items-center justify-center w-8 h-8 border border-navy/20 text-navy no-underline hover:border-sky hover:text-sky transition-colors duration-200"
                                                        title="Edit">
                                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"
                                                            stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                                d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125" />
                                                        </svg>
                                                    </a>
                                                    <button
                                                        onclick="confirmDelete('peserta_delete','<?= $p['id'] ?>','<?= $p['lomba_id'] ?>')"
                                                        class="inline-flex items-center justify-center w-8 h-8 bg-merah/10 text-merah border border-merah/25 cursor-pointer hover:bg-merah hover:text-white transition-all duration-200"
                                                        title="Hapus">
                                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"
                                                            stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                                d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                                        </svg>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <?php /* ══════════════════════ INFO EVENT ══════════════════════ */ ?>
            <?php elseif ($tab === 'event'): ?>

                <div class="flex items-end justify-between flex-wrap gap-4 mb-7">
                    <div>
                        <h1 class="font-display font-black text-[1.6rem] text-navy leading-tight">Info Event</h1>
                        <p class="text-[0.75rem] text-gray-400 uppercase tracking-widest mt-1">Pengaturan informasi event
                            publik</p>
                    </div>
                </div>

                <div class="bg-white border border-navy/[0.14] overflow-hidden max-w-2xl border-t-[3px] border-t-sky">
                    <div class="px-5 py-3.5 border-b border-navy/[0.14] bg-sky/[0.03]">
                        <span class="text-[0.7rem] font-bold uppercase tracking-[0.12em] text-navy">Edit Info Event</span>
                    </div>
                    <div class="p-6">
                        <form method="POST">
                            <input type="hidden" name="action" value="event_update" />
                            <?php echo form_input('Nama Event *', 'nama_event', $info['nama_event'] ?? '', true); ?>
                            <div class="mb-5">
                                <label
                                    class="block text-[0.7rem] font-bold uppercase tracking-widest text-navy mb-1.5">Deskripsi</label>
                                <textarea name="deskripsi"
                                    class="w-full px-3.5 py-2.5 border border-navy/20 bg-white text-[0.82rem]  text-[#1a2e3b] outline-none transition-all duration-200 focus:border-sky focus:shadow-[0_0_0_3px_rgba(56,183,211,0.12)] resize-y min-h-[100px]"><?= e($info['deskripsi'] ?? '') ?></textarea>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <?php echo form_input('Tahun', 'tahun', $info['tahun'] ?? date('Y'), false, 'number'); ?>
                                <?php echo form_input('Lokasi', 'lokasi', $info['lokasi'] ?? ''); ?>
                                <?php echo form_input('Email Kontak', 'email', $info['email'] ?? '', false, 'email'); ?>
                                <?php echo form_input('No WhatsApp', 'no_wa', $info['no_wa'] ?? '', false, 'text', 'cth. 085712345678'); ?>
                            </div>
                            <div class="mb-5">
                                <label
                                    class="block text-[0.7rem] font-bold uppercase tracking-widest text-navy mb-1.5">Google
                                    Maps Embed URL</label>
                                <textarea name="maps_embed" placeholder="https://www.google.com/maps/embed?pb=..."
                                    class="w-full px-3.5 py-2.5 border border-navy/20 bg-white text-[0.82rem]  text-[#1a2e3b] outline-none transition-all duration-200 focus:border-sky focus:shadow-[0_0_0_3px_rgba(56,183,211,0.12)] resize-y min-h-[80px]"><?= e($info['maps_embed'] ?? '') ?></textarea>
                                <p class="text-xs text-gray-400 mt-1">Salin dari Google Maps → Bagikan → Sematkan Peta → URL
                                    iframe</p>
                            </div>
                            <div class="flex justify-end">
                                <button type="submit"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 text-[0.7rem] font-bold uppercase tracking-widest bg-navy text-white cursor-pointer border-0 hover:bg-sky hover:text-navy-dark transition-all duration-200">Simpan
                                    Info Event</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="bg-white border border-navy/[0.14] overflow-hidden max-w-2xl mt-4">
                    <div class="px-5 py-3.5 border-b border-navy/[0.14] bg-sky/[0.03]">
                        <span class="text-[0.7rem] font-bold uppercase tracking-[0.12em] text-navy">Preview Info
                            Event</span>
                    </div>
                    <div class="p-6">
                        <div class="bg-sky/[0.06] border border-navy/[0.14] p-5">
                            <p class="text-[0.65rem] font-bold uppercase tracking-widest text-sky mb-1">Nama Event</p>
                            <p class="text-navy font-black text-lg mb-3"><?= e($info['nama_event'] ?? '-') ?></p>
                            <p class="text-[0.65rem] font-bold uppercase tracking-widest text-sky mb-1">Deskripsi</p>
                            <p class="text-gray-600 text-sm mb-3"><?= e($info['deskripsi'] ?? '-') ?></p>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <p class="text-[0.65rem] font-bold uppercase tracking-widest text-sky mb-1">Lokasi</p>
                                    <p class="text-gray-700 text-sm"><?= e($info['lokasi'] ?? '-') ?></p>
                                </div>
                                <div>
                                    <p class="text-[0.65rem] font-bold uppercase tracking-widest text-sky mb-1">Kontak</p>
                                    <p class="text-gray-700 text-sm"><?= e($info['email'] ?? '-') ?></p>
                                    <p class="text-gray-700 text-sm"><?= e($info['no_wa'] ?? '-') ?></p>
                                </div>
                            </div>
                        </div>
                        <?php if (!empty($info['maps_embed'])): ?>
                            <div class="mt-4 border border-navy/[0.14] overflow-hidden">
                                <iframe src="<?= e($info['maps_embed']) ?>" width="100%" height="220"
                                    style="border:0;display:block;" loading="lazy"></iframe>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <?php /* ══════════════════════ ADMIN ══════════════════════ */ ?>
            <?php elseif ($tab === 'admin'): ?>

                <div class="flex items-end justify-between flex-wrap gap-4 mb-7">
                    <div>
                        <h1 class="font-display font-black text-[1.6rem] text-navy leading-tight">Kelola Admin</h1>
                        <p class="text-[0.75rem] text-gray-400 uppercase tracking-widest mt-1"><?= count($adminList) ?> akun
                            admin</p>
                    </div>
                    <button onclick="openModal('modalAdmin')"
                        class="inline-flex items-center gap-1.5 px-4 py-2.5 text-[0.7rem] font-bold uppercase tracking-widest bg-navy text-white cursor-pointer border-0 hover:bg-sky hover:text-navy-dark transition-all duration-200">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        Tambah Admin
                    </button>
                </div>

                <div
                    class="bg-amber-400/10 border border-amber-400/25 border-l-[3px] border-l-amber-400 px-5 py-3.5 mb-6 text-[0.8rem] font-semibold text-amber-800 flex items-center gap-2">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.008v.008H12v-.008z" />
                    </svg>
                    <span><strong>Perhatian:</strong> Anda tidak dapat menghapus akun admin yang sedang aktif (akun Anda
                        sendiri).</span>
                </div>

                <?php if ($editAdmin): ?>
                    <div class="bg-white border-t-[3px] border-t-sky border border-navy/[0.14] overflow-hidden mb-6 max-w-lg">
                        <div class="px-5 py-3.5 border-b border-navy/[0.14] flex items-center justify-between bg-sky/[0.03]">
                            <span class="text-[0.7rem] font-bold uppercase tracking-[0.12em] text-navy">Edit Admin:
                                <?= e($editAdmin['username']) ?></span>
                            <a href="admin.php?tab=admin"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-[0.62rem] font-bold uppercase tracking-widest border border-navy/20 text-navy no-underline hover:border-sky hover:text-sky transition-colors duration-200">Batal</a>
                        </div>
                        <div class="p-6">
                            <form method="POST">
                                <input type="hidden" name="action" value="admin_update" />
                                <input type="hidden" name="id" value="<?= $editAdmin['id'] ?>" />
                                <?php echo form_input('Nama', 'nama', $editAdmin['nama'], true); ?>
                                <?php echo form_input('Username', 'username', $editAdmin['username'], true); ?>
                                <div class="mb-5">
                                    <label
                                        class="block text-[0.7rem] font-bold uppercase tracking-widest text-navy mb-1.5">Password
                                        Baru <span class="text-gray-400 font-normal normal-case">(kosongkan jika tidak
                                            diubah)</span></label>
                                    <input type="password" name="password" placeholder="Password baru..."
                                        class="w-full px-3.5 py-2.5 border border-navy/20 bg-white text-[0.82rem]  text-[#1a2e3b] outline-none transition-all duration-200 focus:border-sky focus:shadow-[0_0_0_3px_rgba(56,183,211,0.12)]" />
                                </div>
                                <div class="flex gap-3 justify-end">
                                    <a href="admin.php?tab=admin"
                                        class="inline-flex items-center gap-1.5 px-4 py-2 text-[0.7rem] font-bold uppercase tracking-widest border border-navy/20 text-navy no-underline hover:border-sky hover:text-sky transition-colors duration-200">Batal</a>
                                    <button type="submit"
                                        class="inline-flex items-center gap-1.5 px-4 py-2 text-[0.7rem] font-bold uppercase tracking-widest bg-navy text-white cursor-pointer border-0 hover:bg-sky hover:text-navy-dark transition-all duration-200">Simpan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="bg-white border border-navy/[0.14] overflow-hidden max-w-2xl">
                    <div class="px-5 py-3.5 border-b border-navy/[0.14] bg-sky/[0.03]">
                        <span class="text-[0.7rem] font-bold uppercase tracking-[0.12em] text-navy">Daftar Admin</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse">
                            <thead>
                                <tr>
                                    <?php foreach (['#', 'Nama', 'Username', 'Dibuat', 'Aksi'] as $h): ?>
                                        <th
                                            class="text-left px-4 py-3 text-[0.65rem] font-bold uppercase tracking-widest text-sky bg-sky/[0.06] border-b border-navy/[0.14] whitespace-nowrap">
                                            <?= $h ?>
                                        </th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($adminList as $i => $a): ?>
                                    <tr class="hover:[&>td]:bg-[#f8fffe] transition-colors duration-150">
                                        <td class="px-4 py-3.5 border-b border-navy/[0.14] text-gray-400 font-mono text-xs">
                                            <?= pad($i + 1) ?>
                                        </td>
                                        <td class="px-4 py-3.5 border-b border-navy/[0.14]">
                                            <div class="flex items-center gap-2.5">
                                                <div
                                                    class="w-7 h-7 rounded-md bg-sky flex items-center justify-center text-navy-dark font-black text-[0.65rem] flex-shrink-0">
                                                    <?= strtoupper(substr($a['nama'] ?? 'A', 0, 1)) ?>
                                                </div>
                                                <div>
                                                    <p class="font-semibold text-navy text-sm"><?= e($a['nama']) ?></p>
                                                    <?php if ($a['id'] == $_SESSION['admin_id']): ?>
                                                        <span
                                                            class="inline-flex items-center px-1.5 py-0.5 text-[0.55rem] font-bold uppercase tracking-wide bg-green-500/10 text-green-700 border border-green-500/25">Anda</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3.5 border-b border-navy/[0.14] text-sm text-gray-600">
                                            @<?= e($a['username']) ?></td>
                                        <td class="px-4 py-3.5 border-b border-navy/[0.14] text-xs text-gray-400">
                                            <?= date('d M Y', strtotime($a['created_at'])) ?>
                                        </td>
                                        <td class="px-4 py-3.5 border-b border-navy/[0.14]">
                                            <div class="flex gap-1.5">
                                                <a href="admin.php?tab=admin&edit_admin=<?= $a['id'] ?>"
                                                    class="inline-flex items-center justify-center w-8 h-8 border border-navy/20 text-navy no-underline hover:border-sky hover:text-sky transition-colors duration-200"
                                                    title="Edit">
                                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"
                                                        stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                            d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125" />
                                                    </svg>
                                                </a>
                                                <?php if ($a['id'] != $_SESSION['admin_id']): ?>
                                                    <button onclick="confirmDelete('admin_delete','<?= $a['id'] ?>')"
                                                        class="inline-flex items-center justify-center w-8 h-8 bg-merah/10 text-merah border border-merah/25 cursor-pointer hover:bg-merah hover:text-white transition-all duration-200"
                                                        title="Hapus">
                                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"
                                                            stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                                d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                                        </svg>
                                                    </button>
                                                <?php else: ?>
                                                    <button disabled
                                                        class="inline-flex items-center justify-center w-8 h-8 border border-navy/20 text-navy/30 cursor-not-allowed"
                                                        title="Tidak bisa menghapus akun sendiri">
                                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"
                                                            stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                                d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                                                        </svg>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- MODAL TAMBAH ADMIN -->
                <div id="modalAdmin"
                    class="fixed inset-0 bg-navy-dark/50 backdrop-blur z-[200] flex items-center justify-center p-4 opacity-0 pointer-events-none transition-opacity duration-250">
                    <div
                        class="bg-white max-w-md w-full max-h-[90vh] overflow-y-auto border-t-[3px] border-sky shadow-[0_24px_80px_rgba(14,58,92,0.25)] translate-y-5 transition-transform duration-250">
                        <div class="px-6 py-5 border-b border-navy/[0.14] flex items-center justify-between">
                            <h3 class="font-display font-black text-navy">Tambah Admin Baru</h3>
                            <button onclick="closeModal('modalAdmin')"
                                class="inline-flex items-center justify-center w-8 h-8 border border-navy/20 text-navy cursor-pointer bg-transparent hover:border-sky hover:text-sky transition-colors duration-200">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                        <form method="POST">
                            <input type="hidden" name="action" value="admin_create" />
                            <div class="p-6">
                                <?php echo form_input('Nama Lengkap *', 'nama', '', true, 'text', 'cth. Panitia HUT RI'); ?>
                                <?php echo form_input('Username *', 'username', '', true, 'text', 'cth. admin2'); ?>
                                <?php echo form_input('Password *', 'password', '', true, 'password', 'Min. 8 karakter'); ?>
                            </div>
                            <div class="px-6 py-4 border-t border-navy/[0.14] flex gap-3 justify-end">
                                <button type="button" onclick="closeModal('modalAdmin')"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 text-[0.7rem] font-bold uppercase tracking-widest border border-navy/20 text-navy cursor-pointer bg-transparent hover:border-sky hover:text-sky transition-colors duration-200">Batal</button>
                                <button type="submit"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 text-[0.7rem] font-bold uppercase tracking-widest bg-navy text-white cursor-pointer border-0 hover:bg-sky hover:text-navy-dark transition-all duration-200">Buat
                                    Admin</button>
                            </div>
                        </form>
                    </div>
                </div>

            <?php endif; ?>

        </div><!-- /content -->
    </div><!-- /main -->

    <script>
        // MODAL
        function openModal(id) {
            const el = document.getElementById(id);
            el.classList.remove('opacity-0', 'pointer-events-none');
            el.classList.add('opacity-100');
            el.querySelector('.translate-y-5')?.classList.remove('translate-y-5');
            document.body.style.overflow = 'hidden';
        }
        function closeModal(id) {
            const el = document.getElementById(id);
            el.classList.add('opacity-0', 'pointer-events-none');
            el.classList.remove('opacity-100');
            document.body.style.overflow = '';
        }
        document.querySelectorAll('[id^="modal"]').forEach(el => {
            el.addEventListener('click', e => { if (e.target === el) closeModal(el.id); });
        });

        // CONFIRM DELETE
        function confirmDelete(action, id, lombaId = '') {
            document.getElementById('confirmAction').value = action;
            document.getElementById('confirmId').value = id;
            document.getElementById('confirmLombaId').value = lombaId;
            const overlay = document.getElementById('confirmOverlay');
            overlay.classList.remove('hidden');
            overlay.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }
        function closeConfirm() {
            const overlay = document.getElementById('confirmOverlay');
            overlay.classList.add('hidden');
            overlay.classList.remove('flex');
            document.body.style.overflow = '';
        }
        document.getElementById('confirmOverlay').addEventListener('click', e => {
            if (e.target === document.getElementById('confirmOverlay')) closeConfirm();
        });

        // ESC key
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') {
                document.querySelectorAll('[id^="modal"]').forEach(el => {
                    if (!el.classList.contains('opacity-0')) closeModal(el.id);
                });
                closeConfirm();
            }
        });

        // SIDEBAR MOBILE
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('-translate-x-full');
            document.getElementById('sidebar').classList.toggle('translate-x-0');
            document.getElementById('sidebarOverlay').classList.toggle('hidden');
            document.getElementById('sidebarOverlay').classList.toggle('block');
        }
        function closeSidebar() {
            document.getElementById('sidebar').classList.add('-translate-x-full');
            document.getElementById('sidebar').classList.remove('translate-x-0');
            document.getElementById('sidebarOverlay').classList.add('hidden');
            document.getElementById('sidebarOverlay').classList.remove('block');
        }

        // Auto-open modal
        <?php if (isset($_GET['add'])): ?>
            openModal('modal<?= ucfirst($_GET['add']) ?>');
        <?php endif; ?>

        // Flash auto-dismiss
        const flash = document.querySelector('.flash-msg');
        if (flash) {
            setTimeout(() => {
                flash.style.transition = 'opacity 0.5s';
                flash.style.opacity = '0';
                setTimeout(() => flash.remove(), 500);
            }, 4000);
        }
    </script>
</body>

</html>