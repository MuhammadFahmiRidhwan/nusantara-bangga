<?php
session_start();
require_once __DIR__ . '/../includes/koneksi.php';

// Already logged in
if (isAdmin()) {
    redirect('admin.php');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}
function isAdmin(): bool
{
    return isset($_SESSION['admin_id']);
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_nama'] = $admin['nama'];
            header('Location: admin.php');
            exit;
        } else {
            $error = 'Username atau password salah.';
        }
    } else {
        $error = 'Harap isi username dan password.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <link rel="icon" type="image/png" href="../logo.png">
    <meta name="viewport" content="width=device-width,initial-scale=1.0" />
    <title>Login Admin — Nusantara Bangga</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        navy: {
                            DEFAULT: '#1b5177',
                            dark: '#0e3a5c',
                            mid: '#164060',
                        },
                        sky: {
                            brand: '#38b7d3',
                            light: '#7ed4e6',
                        },
                        merah: '#CE1126',
                    },
                    fontFamily: {
                        display: ['Poppins', 'sans-serif'],
                        body: ['Poppins', 'sans-serif'],
                    },
                    keyframes: {
                        slideUp: {
                            '0%': { transform: 'translateY(40px)', opacity: '0' },
                            '100%': { transform: 'translateY(0)', opacity: '1' },
                        },
                        slideInLeft: {
                            '0%': { transform: 'translateX(-102%)' },
                            '100%': { transform: 'translateX(0)' },
                        },
                    },
                    animation: {
                        slideUp: 'slideUp 0.5s cubic-bezier(0.34,1.56,0.64,1) both',
                    },
                },
            },
        }
    </script>
    <style type="text/tailwindcss">
        @layer utilities {
            .bg-pattern::before {
                content: '';
                position: absolute;
                inset: 0;
                pointer-events: none;
                background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none'%3E%3Cg fill='%2338b7d3' fill-opacity='0.06'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
            }
            .btn-login::before {
                content: '';
                position: absolute;
                inset: 0;
                background: #38b7d3;
                transform: translateX(-102%);
                transition: transform 0.4s cubic-bezier(0.77,0,0.175,1);
            }
            .btn-login:hover::before {
                transform: translateX(0);
            }
            .btn-login:hover {
                color: #0e3a5c;
            }
        }
    </style>
</head>

<body class="font-body bg-navy-dark min-h-screen flex items-center justify-center overflow-hidden">

    <!-- Background -->
    <div class="fixed inset-0 bg-gradient-to-br from-navy-dark via-navy-mid to-[#1d6b8a] bg-pattern"></div>

    <!-- Decorative large text -->
    <div
        class="fixed right-[-2rem] bottom-[-2rem] font-display italic font-black text-[clamp(200px,40vw,360px)] text-sky-brand/[0.05] pointer-events-none select-none leading-none">
        RI</div>

    <!-- Card -->
    <div
        class="relative z-10 bg-white w-full max-w-[420px] border-t-4 border-sky-brand shadow-[0_32px_80px_rgba(0,0,0,0.25)] animate-slideUp mx-4">

        <!-- Header -->
        <div class="bg-gradient-to-br from-navy-dark to-navy-mid px-8 pt-8 pb-6">
            <div class="flex items-center gap-3 mb-5">
                <div
                    class="w-9 h-9 rounded-[10px] bg-sky-brand flex items-center justify-center text-white font-black text-sm flex-shrink-0">
                    NB
                </div>
                <div>
                    <p class="text-white font-black text-base leading-tight">
                        Nusantara <span class="text-sky-brand">Bangga</span>
                    </p>
                    <p class="text-white/40 text-[0.65rem] uppercase tracking-widest">Admin Panel</p>
                </div>
            </div>
            <h1 class="text-white font-display text-[1.75rem] font-black leading-tight">
                Selamat<br>Datang
            </h1>
            <p class="text-white/50 text-[0.78rem] mt-2">Masuk untuk mengelola event HUT RI</p>
        </div>

        <!-- Form -->
        <div class="px-8 py-8">

            <?php if ($error): ?>
                <div
                    class="bg-merah/[0.07] border border-merah/20 border-l-[3px] border-l-merah px-4 py-3 mb-5 flex items-center gap-2 text-[0.8rem] font-semibold text-merah">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" class="w-4 h-4 flex-shrink-0">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                    </svg>
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-5">
                    <label class="block text-[0.68rem] font-bold uppercase tracking-[0.1em] text-navy mb-1.5">
                        Username
                    </label>
                    <input type="text" name="username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                        required autocomplete="username" placeholder="Masukkan username..."
                        class="w-full px-3.5 py-[0.7rem] border border-navy/20 bg-white text-[0.85rem] font-body text-[#1a2e3b] outline-none transition-all duration-200 focus:border-sky-brand focus:shadow-[0_0_0_3px_rgba(56,183,211,0.12)]" />
                </div>

                <div class="mb-7">
                    <label class="block text-[0.68rem] font-bold uppercase tracking-[0.1em] text-navy mb-1.5">
                        Password
                    </label>
                    <input type="password" name="password" required autocomplete="current-password"
                        placeholder="Masukkan password..."
                        class="w-full px-3.5 py-[0.7rem] border border-navy/20 bg-white text-[0.85rem] font-body text-[#1a2e3b] outline-none transition-all duration-200 focus:border-sky-brand focus:shadow-[0_0_0_3px_rgba(56,183,211,0.12)]" />
                </div>

                <button type="submit"
                    class="btn-login relative w-full py-3.5 bg-navy text-white border-none cursor-pointer text-[0.75rem] font-bold uppercase tracking-[0.14em] font-body overflow-hidden transition-colors duration-300">
                    <span class="relative">Masuk ke Dashboard</span>
                </button>
            </form>

            <div class="text-center mt-5">
                <a href="/index.php"
                    class="text-[0.72rem] text-navy/50 no-underline uppercase tracking-widest font-bold transition-colors duration-200 hover:text-sky-brand">
                    &larr; Kembali ke Website
                </a>
            </div>
        </div>
    </div>
</body>

</html>