<?php
/**
 * View Panel Manajemen Pengumuman Koperasi (Admin)
 * Proyek: KOPMA Multi-Unit Layanan (UKM Kopma Mandiri Polinela)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/backend/config/app.php';
require_once APP_PATH . '/middleware/auth_middleware.php';
require_once APP_PATH . '/models/SistemModel.php';

require_admin();

$currentUser = auth_user();
$sistemModel = new SistemModel();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify_post();
    $action = $_POST['action'] ?? '';

    if ($action === 'tambah') {
        $res = $sistemModel->tambahPengumuman($_POST, (int)$currentUser['id']);
        set_flash($res['status'] ? 'success' : 'danger', $res['pesan']);
        header('Location: ' . BASE_URL . '/frontend/views/admin/pengumuman.php');
        exit;
    }

    if ($action === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);
        $res = $sistemModel->hapusPengumuman($id, (int)$currentUser['id']);
        set_flash($res['status'] ? 'success' : 'danger', $res['pesan']);
        header('Location: ' . BASE_URL . '/frontend/views/admin/pengumuman.php');
        exit;
    }
}

$pengumumanList = $sistemModel->getPengumuman('semua', false);

$pageTitle = 'Manajemen Pengumuman';
$activePage = 'pengumuman';

include dirname(__DIR__) . '/layouts/header.php';
include dirname(__DIR__) . '/layouts/sidebar_admin.php';
?>

<div class="container-fluid px-3 px-md-4 py-4">
    <?php render_flash(); ?>

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">
                <i class="bi bi-megaphone-fill text-primary me-2"></i>Papan Pengumuman & Informasi
            </h4>
            <p class="text-muted small mb-0">Publikasi pengumuman resmi UKM KOPMA Mandiri Polinela kepada seluruh anggota.</p>
        </div>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambahPengumuman">
            <i class="bi bi-plus-circle me-1"></i> Buat Pengumuman Baru
        </button>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 140px;">Waktu</th>
                            <th>Judul Pengumuman</th>
                            <th>Target Penerima</th>
                            <th>Status</th>
                            <th>Penulis</th>
                            <th class="text-center" style="width: 100px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($pengumumanList)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">Belum ada pengumuman yang dipublikasikan.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($pengumumanList as $p): ?>
                                <tr>
                                    <td class="small text-muted"><?= htmlspecialchars($p['created_at']) ?></td>
                                    <td>
                                        <div class="fw-bold"><?= htmlspecialchars($p['judul']) ?></div>
                                        <div class="small text-muted text-truncate" style="max-width: 450px;">
                                            <?= nl2br(htmlspecialchars($p['isi'])) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border">
                                            <?= ucfirst($p['target_role']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ((int)$p['is_aktif'] === 1): ?>
                                            <span class="badge bg-success">Aktif</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Nonaktif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small text-muted"><?= htmlspecialchars($p['pembuat'] ?? 'Admin') ?></td>
                                    <td class="text-center">
                                        <form method="POST" onsubmit="return confirm('Hapus pengumuman ini?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="hapus">
                                            <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- MODAL TAMBAH PENGUMUMAN -->
<div class="modal fade" id="modalTambahPengumuman" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="tambah">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Buat Pengumuman Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Judul Pengumuman <span class="text-danger">*</span></label>
                        <input aria-label="Judul Pengumuman" type="text" name="judul" class="form-control form-control-sm" placeholder="Contoh: Jadwal Pembagian SHU Tahun Buku 2026" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Target Penerima</label>
                        <select aria-label="Target Penerima" name="target_role" class="form-select form-select-sm">
                            <option value="semua">Semua (Admin & Anggota)</option>
                            <option value="anggota">Khusus Anggota Mahasiswa</option>
                            <option value="admin">Khusus Internal Pengurus / Admin</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Isi Pengumuman <span class="text-danger">*</span></label>
                        <textarea aria-label="Isi Pengumuman" name="isi" rows="5" class="form-control form-control-sm" placeholder="Tuliskan isi pengumuman lengkap..." required></textarea>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_aktif" id="chkAktif" checked>
                        <label class="form-check-label small" for="chkAktif">Langsung Publikasikan (Aktif)</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm">Publikasikan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
include dirname(__DIR__) . '/layouts/footer.php';
?>
