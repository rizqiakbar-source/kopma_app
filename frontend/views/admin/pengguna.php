<?php
/**
 * Modul Manajemen Pengguna (Users)
 * Proyek: KOPMA Multi-Unit Layanan
 */

require_once dirname(__DIR__, 3) . '/backend/config/app.php';
require_once APP_PATH . '/models/AnggotaModel.php';

require_admin();

$pageTitle = 'Manajemen Pengguna';
$activePage = 'pengguna';
$adminUser = auth_user();
$adminId = (int)$adminUser['id'];

$anggotaModel = new AnggotaModel();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        set_flash('danger', 'Token CSRF tidak valid.');
        header('Location: ' . BASE_URL . '/frontend/views/admin/pengguna.php');
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'tambah_admin') {
        $username = trim($_POST['username'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role     = 'admin';

        if (empty($username) || empty($email) || empty($password)) {
            set_flash('danger', 'Semua kolom pendaftaran admin wajib diisi.');
        } else {
            $res = $anggotaModel->createAdminUser($username, $email, $password, $adminId, $role);
            if ($res['status']) {
                set_flash('success', $res['pesan']);
            } else {
                set_flash('danger', $res['pesan']);
            }
        }
        header('Location: ' . BASE_URL . '/frontend/views/admin/pengguna.php');
        exit;

    } elseif ($action === 'reset_password') {
        $targetUserId = (int)($_POST['user_id'] ?? 0);
        $newPassword  = $_POST['new_password'] ?? '';

        if ($targetUserId <= 0 || empty($newPassword)) {
            set_flash('danger', 'Kata sandi baru tidak boleh kosong.');
        } else {
            $res = $anggotaModel->resetPassword($targetUserId, $newPassword, $adminId);
            set_flash('success', $res['pesan']);
        }
        header('Location: ' . BASE_URL . '/frontend/views/admin/pengguna.php');
        exit;

    } elseif ($action === 'toggle_status') {
        $targetUserId = (int)($_POST['user_id'] ?? 0);
        $res = $anggotaModel->toggleUserStatus($targetUserId, $adminId);
        if ($res['status']) {
            set_flash('success', $res['pesan']);
        } else {
            set_flash('danger', $res['pesan']);
        }
        header('Location: ' . BASE_URL . '/frontend/views/admin/pengguna.php');
        exit;
    }
}

$filter = [
    'search' => trim($_GET['search'] ?? ''),
    'role'   => trim($_GET['role'] ?? '')
];

$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$users = $anggotaModel->getUsers($filter, $limit, $offset);

require_once VIEWS_PATH . '/layouts/header.php';
require_once VIEWS_PATH . '/layouts/sidebar_admin.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h3 class="fw-bold mb-1">Manajemen Pengguna Sistem</h3>
                <p class="text-muted mb-0">Kelola akun administrator, reset password, dan pantau status akun pengguna sistem.</p>
            </div>
            <button type="button" class="btn btn-primary px-3 py-2 shadow-sm rounded-pill" data-bs-toggle="modal" data-bs-target="#modalTambahAdmin">
                <i class="bi bi-shield-plus me-1"></i> Tambah Administrator
            </button>
        </div>
    </div>
</div>

<!-- FILTER PENCARIAN -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-body p-3">
        <form method="GET" action="<?= BASE_URL ?>/frontend/views/admin/pengguna.php" class="row g-2 align-items-center">
            <div class="col-md-6">
                <div class="input-group">
                    <span class="input-group-text bg-body-tertiary border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input aria-label="Cari username, email, atau nama..." type="text" name="search" class="form-control border-start-0" placeholder="Cari username, email, atau nama..." value="<?= htmlspecialchars($filter['search']) ?>">
                </div>
            </div>
            <div class="col-md-3">
                <select aria-label="Role" name="role" class="form-select">
                    <option value="">-- Semua Role --</option>
                    <option value="admin" <?= ($filter['role'] === 'admin') ? 'selected' : '' ?>>Administrator</option>
                    <option value="anggota" <?= ($filter['role'] === 'anggota') ? 'selected' : '' ?>>Konsumen / Anggota</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-secondary flex-grow-1">Filter</button>
                <a href="<?= BASE_URL ?>/frontend/views/admin/pengguna.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- TABEL PENGGUNA -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Pengguna</th>
                        <th>Email</th>
                        <th>Peran (Role)</th>
                        <th>Status</th>
                        <th>Terdaftar</th>
                        <th class="text-center pe-3">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">Data pengguna tidak ditemukan.</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($users as $u): ?>
                    <tr>
                        <td class="ps-3">
                            <div class="fw-bold text-dark"><?= htmlspecialchars($u['username']) ?></div>
                            <?php if (!empty($u['nama_lengkap'])): ?>
                                <div class="text-muted" style="font-size: 0.75rem;">
                                    <?= htmlspecialchars($u['nama_lengkap']) ?> (<?= htmlspecialchars($u['nomor_anggota']) ?>)
                                </div>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($u['email']) ?></td>
                        <td>
                            <?php if ($u['role'] === 'admin'): ?>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                                    <i class="bi bi-person-badge-fill me-1"></i> Admin
                                </span>
                            <?php else: ?>
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                    <i class="bi bi-person me-1"></i> Anggota
                                </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($u['status'] === 'aktif'): ?>
                                <span class="badge bg-success-subtle text-success">Aktif</span>
                            <?php else: ?>
                                <span class="badge bg-danger-subtle text-danger">Nonaktif</span>
                            <?php endif; ?>
                        </td>
                        <td><?= format_tanggal($u['created_at'], false) ?></td>
                        <td class="text-center pe-3">
                            <div class="btn-group">
                                <!-- Reset Password Trigger -->
                                <button type="button" class="btn btn-outline-warning btn-sm btn-reset-pwd" 
                                    data-id="<?= $u['id'] ?>"
                                    data-username="<?= htmlspecialchars($u['username']) ?>"
                                    title="Reset Password">
                                    <i class="bi bi-key"></i>
                                </button>
                                <?php if ($u['id'] !== $adminId): ?>
                                <!-- Toggle Status Form -->
                                <form method="POST" action="<?= BASE_URL ?>/frontend/views/admin/pengguna.php" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin mengubah status aktif/nonaktif akun ini?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                    <button type="submit" class="btn btn-outline-<?= ($u['status'] === 'aktif') ? 'danger' : 'success' ?> btn-sm" title="<?= ($u['status'] === 'aktif') ? 'Nonaktifkan' : 'Aktifkan' ?>">
                                        <i class="bi bi-power"></i>
                                    </button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL TAMBAH ADMIN -->
<div class="modal fade" id="modalTambahAdmin" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="<?= BASE_URL ?>/frontend/views/admin/pengguna.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="tambah_admin">

                <div class="modal-header modal-header-kopma">
                    <h6 class="modal-title fw-semibold">
                        <i class="bi bi-shield-plus me-2 text-primary"></i> Tambah Administrator Baru
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="addAdminUsername" class="form-label small fw-semibold">Nama Pengguna (Username) <span class="text-danger">*</span></label>
                        <input id="addAdminUsername" type="text" name="username" class="form-control" autocomplete="username" placeholder="Contoh: admin_mart" required>
                    </div>
                    <div class="mb-3">
                        <label for="addAdminEmail" class="form-label small fw-semibold">Alamat Email <span class="text-danger">*</span></label>
                        <input id="addAdminEmail" type="email" name="email" class="form-control" autocomplete="email" placeholder="admin@polinela.ac.id" required>
                    </div>
                    <div class="mb-3">
                        <label for="addAdminRole" class="form-label small fw-semibold">Peran / Role Pengguna <span class="text-danger">*</span></label>
                        <select id="addAdminRole" name="role" class="form-select" required>
                            <option value="admin">Administrator (Pengelola Operasional, Kasir POS &amp; Keuangan)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="addAdminPassword" class="form-label small fw-semibold">Kata Sandi Awal <span class="text-danger">*</span></label>
                        <input id="addAdminPassword" autocomplete="new-password" type="password" name="password" class="form-control" minlength="6" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4">Daftarkan Admin</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL RESET PASSWORD -->
<div class="modal fade" id="modalResetPassword" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="<?= BASE_URL ?>/frontend/views/admin/pengguna.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="user_id" id="resetUserId">

                <div class="modal-header modal-header-kopma">
                    <h6 class="modal-title fw-semibold">
                        <i class="bi bi-key me-2 text-warning"></i> Reset Kata Sandi Pengguna
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="small text-muted mb-3">
                        Anda akan mereset kata sandi akun <strong id="resetUsernameText" class="text-body">-</strong>. Pengguna akan diwajibkan mengganti kata sandinya saat pertama kali masuk kembali.
                    </p>
                    <div class="mb-3">
                        <label for="resetNewPassword" class="form-label small fw-semibold">Kata Sandi Baru <span class="text-danger">*</span></label>
                        <input id="resetNewPassword" type="text" name="new_password" class="form-control font-monospace" autocomplete="new-password" value="kopma12345" required>
                        <small class="text-muted">Default: <code>kopma12345</code> (bisa Anda ubah)</small>
                    </div>
                </div>
                <div class="modal-footer bg-body-secondary">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4">Reset Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const resetBtns = document.querySelectorAll('.btn-reset-pwd');
    resetBtns.forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('resetUserId').value = this.dataset.id;
            document.getElementById('resetUsernameText').innerText = this.dataset.username;
            const modal = new bootstrap.Modal(document.getElementById('modalResetPassword'));
            modal.show();
        });
    });
});
</script>

<?php require_once VIEWS_PATH . '/layouts/footer.php'; ?>

