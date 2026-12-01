<?php
/**
 * Halaman Ubah Password Pengguna
 * Proyek: KOPMA Multi-Unit Layanan
 */

require_once dirname(__DIR__, 3) . '/backend/config/app.php';

require_auth();

$user = auth_user();
$userId = (int)$user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        set_flash('danger', 'Token keamanan formulir tidak valid. Silakan coba lagi.');
        header('Location: ' . BASE_URL . '/frontend/views/auth/ganti_password.php');
        exit;
    }

    $passLama = $_POST['password_lama'] ?? '';
    $passBaru = $_POST['password_baru'] ?? '';
    $passKonf = $_POST['password_konfirmasi'] ?? '';

    if (empty($passLama) || empty($passBaru) || empty($passKonf)) {
        set_flash('danger', 'Semua kolom kata sandi wajib diisi.');
    } elseif (strlen($passBaru) < 6) {
        set_flash('danger', 'Kata sandi baru minimal harus terdiri dari 6 karakter.');
    } elseif ($passBaru !== $passKonf) {
        set_flash('danger', 'Konfirmasi kata sandi baru tidak cocok.');
    } else {
        $db = get_db();
        $stmt = $db->prepare("SELECT password FROM users WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $userId]);
        $row = $stmt->fetch();

        if ($row && password_verify($passLama, $row['password'])) {
            $newHash = password_hash($passBaru, PASSWORD_BCRYPT);
            $update = $db->prepare("
                UPDATE users 
                SET password = :password, wajib_ganti_password = 0, updated_at = NOW() 
                WHERE id = :id
            ");
            $update->execute([':password' => $newHash, ':id' => $userId]);

            // Perbarui status sesi
            $_SESSION['wajib_ganti_password'] = 0;

            // Catat log aktivitas
            log_activity(
                $userId,
                'UBAH_PASSWORD',
                'users',
                (string)$userId,
                null,
                ['status' => 'sukses']
            );

            set_flash('success', 'Kata sandi Anda berhasil diperbarui.');

            if (is_admin()) {
                header('Location: ' . BASE_URL . '/frontend/views/admin/dashboard.php');
                exit;
            } else {
                header('Location: ' . BASE_URL . '/frontend/views/anggota/dashboard.php');
                exit;
            }
        } else {
            set_flash('danger', 'Kata sandi lama yang Anda masukkan tidak sesuai.');
        }
    }
}

$pageTitle = 'Ubah Kata Sandi';
require_once VIEWS_PATH . '/layouts/header.php';
if (is_admin()) {
    require_once VIEWS_PATH . '/layouts/sidebar_admin.php';
} else {
    require_once VIEWS_PATH . '/layouts/navbar_anggota.php';
}
?>

<div class="container-fluid py-3">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-5">
            <div class="card">
                <div class="card-header modal-header-kopma py-3">
                    <h5 class="card-title mb-0 fw-semibold">
                        <i class="bi bi-shield-lock me-2 text-primary"></i> Ubah Kata Sandi Akun
                    </h5>
                </div>
                <div class="card-body p-4">
                    <p class="text-muted small mb-4">
                        Gunakan kombinasi kata sandi yang kuat untuk menjaga keamanan akun dan transaksi koperasi Anda.
                    </p>

                    <form method="POST" action="<?= BASE_URL ?>/frontend/views/auth/ganti_password.php">
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label for="password_lama" class="form-label small fw-semibold">Kata Sandi Saat Ini</label>
                            <input type="password" name="password_lama" id="password_lama" class="form-control" autocomplete="current-password" required autofocus>
                        </div>

                        <div class="mb-3">
                            <label for="password_baru" class="form-label small fw-semibold">Kata Sandi Baru (Min. 6 Karakter)</label>
                            <input type="password" name="password_baru" id="password_baru" class="form-control" autocomplete="new-password" minlength="6" required>
                        </div>

                        <div class="mb-4">
                            <label for="password_konfirmasi" class="form-label small fw-semibold">Ulangi Kata Sandi Baru</label>
                            <input type="password" name="password_konfirmasi" id="password_konfirmasi" class="form-control" autocomplete="new-password" minlength="6" required>
                        </div>

                        <div class="d-flex justify-content-between align-items-center">
                            <a href="<?= is_admin() ? BASE_URL . '/frontend/views/admin/dashboard.php' : BASE_URL . '/frontend/views/anggota/dashboard.php' ?>" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left me-1"></i> Batal
                            </a>
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bi bi-check-lg me-1"></i> Simpan Kata Sandi
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once VIEWS_PATH . '/layouts/footer.php'; ?>

