<?php
/**
 * Halaman Pendaftaran Mandiri Anggota Mahasiswa (Konsumen)
 * Proyek: KOPMA Multi-Unit Layanan
 */

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/backend/config/app.php';
require_once APP_PATH . '/models/AnggotaModel.php';

// Jika sudah login, alihkan langsung ke dashboard
require_guest();

$old = [
    'nim'           => '',
    'nama_lengkap'  => '',
    'username'      => '',
    'email'         => '',
    'jurusan'       => '',
    'program_studi' => '',
    'no_hp'         => '',
    'alamat'        => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        set_flash('danger', 'Sesi formulir kedaluwarsa atau tidak valid. Silakan coba lagi.');
        header('Location: ' . BASE_URL . '/frontend/views/auth/register.php');
        exit;
    }

    $old = [
        'nim'           => trim($_POST['nim'] ?? ''),
        'nama_lengkap'  => trim($_POST['nama_lengkap'] ?? ''),
        'username'      => trim($_POST['username'] ?? ''),
        'email'         => trim($_POST['email'] ?? ''),
        'jurusan'       => trim($_POST['jurusan'] ?? ''),
        'program_studi' => trim($_POST['program_studi'] ?? ''),
        'no_hp'         => trim($_POST['no_hp'] ?? ''),
        'alamat'        => trim($_POST['alamat'] ?? '')
    ];

    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';

    if (
        $old['nim'] === '' ||
        $old['nama_lengkap'] === '' ||
        $old['username'] === '' ||
        $old['email'] === '' ||
        $old['jurusan'] === '' ||
        $old['program_studi'] === '' ||
        $old['no_hp'] === '' ||
        $password === ''
    ) {
        set_flash('danger', 'Seluruh kolom bertanda wajib (*) harus diisi.');
    } elseif (!preg_match('/^[a-zA-Z0-9_.-]{4,30}$/', $old['username'])) {
        set_flash('danger', 'Username harus 4 sampai 30 karakter (huruf, angka, titik, garis bawah, atau tanda hubung).');
    } elseif (!preg_match('/^[0-9+\-\s]{8,20}$/', $old['no_hp'])) {
        set_flash('danger', 'Nomor HP tidak valid. Gunakan minimal 8 digit angka.');
    } elseif (strlen($password) < 6) {
        set_flash('danger', 'Kata sandi minimal terdiri dari 6 karakter.');
    } elseif ($password !== $passwordConfirm) {
        set_flash('danger', 'Konfirmasi kata sandi tidak cocok.');
    } else {
        $anggotaModel = new AnggotaModel();
        $res = $anggotaModel->createMember([
            'nim'                  => $old['nim'],
            'nama_lengkap'         => $old['nama_lengkap'],
            'username'             => $old['username'],
            'email'                => $old['email'],
            'jurusan'              => $old['jurusan'],
            'program_studi'        => $old['program_studi'],
            'no_hp'                => $old['no_hp'],
            'alamat'               => $old['alamat'] !== '' ? $old['alamat'] : null,
            'password'             => $password,
            'wajib_ganti_password' => 0
        ], 0);

        if ($res['status']) {
            set_flash(
                'success',
                'Pendaftaran berhasil! Nomor KTA Anda: ' . htmlspecialchars($res['nomor_anggota']) . '. Silakan masuk dengan akun yang baru dibuat.'
            );
            header('Location: ' . BASE_URL . '/frontend/views/auth/login.php');
            exit;
        }

        set_flash('danger', $res['pesan']);
    }
}

$pageTitle = 'Daftar Anggota Baru';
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
    <?php $registerCssVer = @filemtime(ASSETS_PATH . '/css/app.css') ?: time(); ?>
    <link href="<?= ASSETS_URL ?>/css/app.css?v=<?= $registerCssVer ?>" rel="stylesheet">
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
        .register-card {
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 12px;
            box-shadow: 0 20px 40px -12px rgba(0, 0, 0, 0.45);
            background: var(--kopma-surface);
            overflow: hidden;
            max-width: 600px;
            width: 100%;
        }
        .register-header {
            background-color: #0b132b;
            color: #ffffff;
            padding: 24px 32px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }
        .register-header h5 {
            color: #ffffff;
        }
        .register-header .brand-icon {
            width: 44px;
            height: 44px;
            margin: 0 auto 10px;
            border-radius: 10px;
            background-color: #1c2541;
            border: 1px solid rgba(197, 155, 39, 0.45);
            color: #c59b27;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.35rem;
        }
        .register-body {
            padding: 24px 32px 28px;
        }
        @media (max-width: 575.98px) {
            .register-header,
            .register-body {
                padding-left: 20px;
                padding-right: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="register-card">
        <div class="register-header">
            <div class="brand-icon">
                <i class="bi bi-person-badge"></i>
            </div>
            <h5 class="fw-semibold mb-1">Pendaftaran Anggota Mahasiswa</h5>
            <p class="text-white-50 small mb-0"><?= APP_NAME ?> | KTA Digital &amp; Portal Belanja</p>
        </div>

        <div class="register-body">
            <?= render_flash() ?>

            <form method="POST" action="" id="formRegister" novalidate>
                <?= csrf_field() ?>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="nim" class="form-label fw-medium small">NIM <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="nim" name="nim"
                               value="<?= htmlspecialchars($old['nim']) ?>"
                               autocomplete="off" placeholder="Contoh: 23753001" required>
                    </div>
                    <div class="col-md-6">
                        <label for="username" class="form-label fw-medium small">Username <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="username" name="username"
                               value="<?= htmlspecialchars($old['username']) ?>"
                               autocomplete="username" placeholder="Contoh: siti_rahma" required>
                    </div>

                    <div class="col-12">
                        <label for="nama_lengkap" class="form-label fw-medium small">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap"
                               value="<?= htmlspecialchars($old['nama_lengkap']) ?>"
                               autocomplete="name" placeholder="Nama lengkap sesuai KTM" required>
                    </div>

                    <div class="col-md-6">
                        <label for="email" class="form-label fw-medium small">Email Kampus / Aktif <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" id="email" name="email"
                               value="<?= htmlspecialchars($old['email']) ?>"
                               autocomplete="email" placeholder="nama@polinela.ac.id" required>
                    </div>
                    <div class="col-md-6">
                        <label for="no_hp" class="form-label fw-medium small">No. HP / WhatsApp <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="no_hp" name="no_hp"
                               value="<?= htmlspecialchars($old['no_hp']) ?>"
                               autocomplete="tel" placeholder="081234567890" required>
                    </div>

                    <div class="col-md-6">
                        <label for="jurusan" class="form-label fw-medium small">Jurusan <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="jurusan" name="jurusan" list="listJurusan"
                               value="<?= htmlspecialchars($old['jurusan']) ?>"
                               placeholder="Teknologi Informasi" required>
                        <datalist id="listJurusan">
                            <option value="Teknologi Informasi">
                            <option value="Ekonomi dan Bisnis">
                            <option value="Budidaya Tanaman Pangan">
                            <option value="Budidaya Tanaman Perkebunan">
                            <option value="Teknologi Pertanian">
                            <option value="Peternakan">
                        </datalist>
                    </div>
                    <div class="col-md-6">
                        <label for="program_studi" class="form-label fw-medium small">Program Studi <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="program_studi" name="program_studi"
                               value="<?= htmlspecialchars($old['program_studi']) ?>"
                               placeholder="D-III Manajemen Informatika" required>
                    </div>

                    <div class="col-12">
                        <label for="alamat" class="form-label fw-medium small">Alamat Domisili</label>
                        <input type="text" class="form-control" id="alamat" name="alamat"
                               value="<?= htmlspecialchars($old['alamat']) ?>"
                               placeholder="Alamat kos atau rumah (opsional)">
                    </div>

                    <div class="col-md-6">
                        <label for="password" class="form-label fw-medium small">Kata Sandi <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="password" name="password"
                                   autocomplete="new-password" placeholder="Minimal 6 karakter" required>
                            <button class="btn btn-outline-secondary js-toggle-pwd" type="button" data-target="password" aria-label="Tampilkan kata sandi">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="password_confirm" class="form-label fw-medium small">Ulangi Kata Sandi <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="password_confirm" name="password_confirm"
                                   autocomplete="new-password" placeholder="Ketik ulang kata sandi" required>
                            <button class="btn btn-outline-secondary js-toggle-pwd" type="button" data-target="password_confirm" aria-label="Tampilkan konfirmasi kata sandi">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <button type="submit" id="btnSubmitRegister" class="btn btn-primary w-100 py-2 fw-medium mt-4 mb-3">
                    <i class="bi bi-check2-circle me-1"></i> Daftar &amp; Terbitkan KTA Digital
                </button>
            </form>

            <div class="text-center pt-2 border-top">
                <span class="text-muted small">Sudah terdaftar sebagai anggota?</span>
                <a href="<?= BASE_URL ?>/frontend/views/auth/login.php" class="small fw-semibold text-decoration-none ms-1" id="linkBackToLogin">
                    Masuk di sini
                </a>
            </div>
        </div>
    </div>

    <script>
        document.querySelectorAll('.js-toggle-pwd').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const input = document.getElementById(btn.dataset.target || '');
                const icon = btn.querySelector('i');
                if (!input || !icon) return;
                if (input.type === 'password') {
                    input.type = 'text';
                    icon.classList.remove('bi-eye');
                    icon.classList.add('bi-eye-slash');
                } else {
                    input.type = 'password';
                    icon.classList.remove('bi-eye-slash');
                    icon.classList.add('bi-eye');
                }
            });
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <?php $regJsVer = @filemtime(ASSETS_PATH . '/js/app.js') ?: time(); ?>
    <script src="<?= ASSETS_URL ?>/js/app.js?v=<?= $regJsVer ?>"></script>
</body>
</html>

