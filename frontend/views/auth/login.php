<?php
/**
 * Halaman Masuk / Login Sistem (2 Role: Admin & Anggota)
 * Proyek: KOPMA Multi-Unit Layanan
 */

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/backend/config/app.php';

// Jika sudah login, alihkan langsung ke dashboard
require_guest();

$error = '';
$ip = get_client_ip();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Validasi CSRF Token
    if (!csrf_verify()) {
        set_flash('danger', 'Sesi formulir kedaluwarsa atau tidak valid. Silakan coba lagi.');
        header('Location: ' . BASE_URL . '/frontend/views/auth/login.php');
        exit;
    }

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        set_flash('danger', 'Username dan password wajib diisi.');
    } else {
        // 2. Cek Pembatasan Percobaan Login (Anti-Brute Force)
        if (is_login_throttled($ip, $username)) {
            set_flash('danger', 'Terlalu banyak percobaan gagal. Akun Anda dikunci sementara selama 15 menit.');
        } else {
            // 3. Cari Pengguna di Database
            $db = get_db();
            $stmt = $db->prepare("
                SELECT id, username, email, password, role, status, wajib_ganti_password 
                FROM users 
                WHERE (username = :u1 OR email = :u2)
                LIMIT 1
            ");
            $stmt->execute([':u1' => $username, ':u2' => $username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                // Cek status keaktifan akun
                if ($user['status'] !== 'aktif') {
                    record_login_attempt($ip, $username, false);
                    set_flash('danger', 'Akun Anda saat ini berstatus nonaktif. Silakan hubungi admin koperasi.');
                } else {
                    // Login Berhasil
                    record_login_attempt($ip, $username, true);
                    login($user);

                    set_flash('success', 'Selamat datang kembali, ' . htmlspecialchars($user['username']) . '!');

                    if ($user['role'] === 'admin') {
                        header('Location: ' . BASE_URL . '/frontend/views/admin/dashboard.php');
                        exit;
                    } else {
                        header('Location: ' . BASE_URL . '/frontend/views/anggota/dashboard.php');
                        exit;
                    }
                }
            } else {
                // Login Gagal
                record_login_attempt($ip, $username, false);
                set_flash('danger', 'Nama pengguna atau kata sandi yang Anda masukkan salah.');
            }
        }
    }
}

$pageTitle = 'Masuk ke Sistem';
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> | <?= APP_NAME ?></title>
    
    <?= csrf_meta() ?>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.10.8/dist/sweetalert2.min.css" rel="stylesheet">
    <?php $loginCssVer = @filemtime(ASSETS_PATH . '/css/app.css') ?: time(); ?>
    <link href="<?= ASSETS_URL ?>/css/app.css?v=<?= $loginCssVer ?>" rel="stylesheet">
    <style>
        body {
            background-color: #0b132b;
            background-image: radial-gradient(circle at 50% 0%, #1c2541 0%, #0b132b 75%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
        }
        .login-card {
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 12px;
            box-shadow: 0 20px 40px -12px rgba(0, 0, 0, 0.45);
            background: var(--kopma-surface);
            overflow: hidden;
            max-width: 430px;
            width: 100%;
        }
        .login-header {
            background-color: #0b132b;
            color: #ffffff;
            padding: 28px 32px 24px;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }
        .login-header h5 {
            color: #ffffff;
        }
        .login-header .brand-icon {
            width: 48px;
            height: 48px;
            margin: 0 auto 12px;
            border-radius: 10px;
            background-color: #1c2541;
            border: 1px solid rgba(197, 155, 39, 0.45);
            color: #c59b27;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        .login-body {
            padding: 24px 32px 32px;
        }
        .demo-account-btn {
            background-color: var(--kopma-border-subtle);
            border: 1px solid var(--kopma-border-color);
            color: var(--kopma-text-main);
            border-radius: 6px;
            padding: 6px 10px;
            font-size: 0.78rem;
            font-weight: 500;
            transition: background-color 140ms ease, border-color 140ms ease;
        }
        .demo-account-btn:hover {
            background-color: var(--kopma-surface);
            border-color: #c59b27;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <!-- HEADER KARTU LOGIN -->
        <div class="login-header">
            <div class="brand-icon">
                <i class="bi bi-shield-check"></i>
            </div>
            <h5 class="fw-semibold mb-1"><?= APP_NAME ?></h5>
            <p class="text-white-50 small mb-0"><?= APP_TAGLINE ?></p>
        </div>

        <!-- FORMULIR MASUK -->
        <div class="login-body">
            <?= render_flash() ?>

            <form id="formLogin" method="POST" action="<?= BASE_URL ?>/frontend/views/auth/login.php" autocomplete="off">
                <?= csrf_field() ?>

                <div class="mb-3">
                    <label for="username" class="form-label small fw-medium">Nama Pengguna / Email</label>
                    <input type="text" name="username" id="username" class="form-control" autocomplete="username" placeholder="admin atau NIM mahasiswa" required autofocus value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label small fw-medium">Kata Sandi</label>
                    <div class="input-group">
                        <input type="password" name="password" id="password" class="form-control border-end-0" autocomplete="current-password" placeholder="Masukkan kata sandi" required>
                        <button type="button" class="input-group-text bg-transparent border-start-0 text-muted" id="btnTogglePassword" aria-label="Lihat kata sandi">
                            <i class="bi bi-eye" id="iconEye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" id="btnSubmitLogin" class="btn btn-primary w-100 py-2 fw-medium mb-3">
                    Masuk ke Sistem
                </button>
            </form>

            <div class="text-center mb-3">
                <span class="text-muted small">Belum punya akun anggota?</span>
                <a href="<?= BASE_URL ?>/frontend/views/auth/register.php" class="small fw-semibold text-decoration-none ms-1" id="linkRegisterPage">
                    Daftar Mandiri
                </a>
            </div>

            <!-- KOTAK BANTUAN INFORMASI AKUN DEMO (RINGKAS 1-BARIS) -->
            <div class="pt-3 border-top">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-medium text-muted" style="font-size: 0.75rem;">Akses Demo Cepat</span>
                    <span class="text-muted" style="font-size: 0.72rem;">1-Klik</span>
                </div>

                <div class="row g-2">
                    <?php
                    $demoAccounts = [
                        ['user' => 'admin',  'pass' => 'admin123',   'title' => 'Administrator',      'short' => 'Admin',   'icon' => 'bi-person-badge', 'desc' => 'Kasir POS, Stok, Laporan & Keuangan'],
                        ['user' => 'mhs001', 'pass' => 'anggota123', 'title' => 'Konsumen / Anggota', 'short' => 'Anggota', 'icon' => 'bi-person',       'desc' => 'KTA QR, Katalog & Pre-Order'],
                    ];
                    foreach ($demoAccounts as $acc):
                    ?>
                        <div class="col-6">
                            <button type="button"
                                    class="btn demo-account-btn w-100 d-flex align-items-center justify-content-center gap-1 js-demo-login"
                                    title="<?= htmlspecialchars($acc['title'] . ': ' . $acc['desc']) ?>"
                                    data-user="<?= htmlspecialchars($acc['user']) ?>"
                                    data-pass="<?= htmlspecialchars($acc['pass']) ?>"
                                    data-role="<?= htmlspecialchars($acc['title']) ?>">
                                <i class="bi <?= htmlspecialchars($acc['icon']) ?> text-muted"></i>
                                <span><?= htmlspecialchars($acc['short']) ?></span>
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- SCRIPT TOGGLE LIHAT PASSWORD & 1-CLICK DEMO LOGIN -->
    <script>
        document.getElementById('btnTogglePassword').addEventListener('click', function () {
            const pwd = document.getElementById('password');
            const icon = document.getElementById('iconEye');
            if (pwd.type === 'password') {
                pwd.type = 'text';
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            } else {
                pwd.type = 'password';
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        });

        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.js-demo-login');
            if (!btn) return;
            fillDemoLogin(btn.dataset.user || '', btn.dataset.pass || '', btn.dataset.role || '');
        });

        function fillDemoLogin(username, password, roleName) {
            const userInput = document.getElementById('username');
            const passInput = document.getElementById('password');
            const form = document.getElementById('formLogin');
            if (!userInput || !passInput || !form) return;

            userInput.value = username;
            passInput.value = password;

            userInput.classList.add('is-valid');
            passInput.classList.add('is-valid');

            setTimeout(() => {
                userInput.classList.remove('is-valid');
                passInput.classList.remove('is-valid');
            }, 1800);

            const submitBtn = document.getElementById('btnSubmitLogin');
            if (submitBtn) {
                submitBtn.focus();
            }

            if (typeof Swal !== 'undefined') {
                const confirmColor = (typeof KOPMA_THEME !== 'undefined') ? KOPMA_THEME.PRIMARY_INK : '#09090b';
                const cancelColor = (typeof KOPMA_THEME !== 'undefined') ? KOPMA_THEME.MUTED : '#64748b';
                Swal.fire({
                    title: `Akun ${escapeHtml(roleName)} Dipilih`,
                    html: `Kredensial berhasil disematkan:<br><code class="fs-6 fw-bold text-primary">${escapeHtml(username)}</code> / <code class="fs-6 fw-bold text-success">${escapeHtml(password)}</code>`,
                    icon: 'success',
                    showCancelButton: true,
                    confirmButtonColor: confirmColor,
                    cancelButtonColor: cancelColor,
                    confirmButtonText: '<i class="bi bi-box-arrow-in-right me-1"></i> Langsung Masuk Sekarang',
                    cancelButtonText: 'Tinjau / Edit Dulu',
                    timer: 4500,
                    timerProgressBar: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            }
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.10.8/dist/sweetalert2.all.min.js"></script>
    <?php $loginJsVer = @filemtime(ASSETS_PATH . '/js/app.js') ?: time(); ?>
    <script src="<?= ASSETS_URL ?>/js/app.js?v=<?= $loginJsVer ?>"></script>
</body>
</html>

