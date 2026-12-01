<?php
/**
 * View Panel Manajemen Ulasan & Pengaduan Layanan (Admin)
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

    if ($action === 'tanggapi') {
        $ulasanId  = (int)($_POST['ulasan_id'] ?? 0);
        $tanggapan = trim($_POST['tanggapan'] ?? '');
        $status    = trim($_POST['status'] ?? 'ditanggapi');
        $res = $sistemModel->tanggapiUlasan($ulasanId, $tanggapan, $status, (int)$currentUser['id']);
        set_flash($res['status'] ? 'success' : 'danger', $res['pesan']);
        header('Location: ' . BASE_URL . '/frontend/views/admin/ulasan.php');
        exit;
    }
}

$statusFilter = $_GET['status'] ?? '';
$tipeFilter   = $_GET['tipe'] ?? '';
$ulasanList = $sistemModel->getUlasanList([
    'status' => $statusFilter,
    'tipe'   => $tipeFilter
]);

$pageTitle = 'Ulasan & Pengaduan Anggota';
$activePage = 'ulasan';

include dirname(__DIR__) . '/layouts/header.php';
include dirname(__DIR__) . '/layouts/sidebar_admin.php';
?>

<div class="container-fluid px-3 px-md-4 py-4">
    <?php render_flash(); ?>

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">
                <i class="bi bi-chat-heart-fill text-primary me-2"></i>Ulasan, Kritik & Pengaduan Anggota
            </h4>
            <p class="text-muted small mb-0">Layanan pengaduan terpadu mahasiswa untuk unit Kopma Mart, Percetakan, Kantin PMW Polinela.</p>
        </div>
        <form method="GET" class="d-flex gap-2">
            <select aria-label="Status" name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">-- Semua Status --</option>
                <option value="menunggu" <?= $statusFilter === 'menunggu' ? 'selected' : '' ?>>Menunggu Tanggapan</option>
                <option value="ditanggapi" <?= $statusFilter === 'ditanggapi' ? 'selected' : '' ?>>Ditanggapi</option>
                <option value="selesai" <?= $statusFilter === 'selesai' ? 'selected' : '' ?>>Selesai</option>
            </select>
            <select aria-label="Tipe" name="tipe" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">-- Semua Kategori --</option>
                <option value="pengaduan_layanan" <?= $tipeFilter === 'pengaduan_layanan' ? 'selected' : '' ?>>Pengaduan Layanan</option>
                <option value="ulasan_produk" <?= $tipeFilter === 'ulasan_produk' ? 'selected' : '' ?>>Ulasan Produk</option>
                <option value="saran" <?= $tipeFilter === 'saran' ? 'selected' : '' ?>>Kritik & Saran</option>
            </select>
        </form>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 130px;">Waktu</th>
                            <th style="width: 140px;">Kategori</th>
                            <th>Anggota Mahasiswa</th>
                            <th>Isi Ulasan / Pengaduan</th>
                            <th>Status & Tanggapan</th>
                            <th class="text-center" style="width: 110px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($ulasanList)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">Belum ada data ulasan atau pengaduan.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($ulasanList as $u): ?>
                                <tr>
                                    <td class="small text-muted"><?= htmlspecialchars($u['created_at']) ?></td>
                                    <td>
                                        <span class="badge bg-light text-dark border">
                                            <?= str_replace('_', ' ', ucfirst($u['tipe'])) ?>
                                        </span>
                                        <?php if (!empty($u['nama_unit'])): ?>
                                            <div class="small text-muted"><?= htmlspecialchars($u['nama_unit']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-primary"><?= htmlspecialchars($u['nama_anggota']) ?></div>
                                        <small class="text-muted">NIM: <?= htmlspecialchars($u['nim']) ?></small>
                                    </td>
                                    <td>
                                        <?php if (!empty($u['rating'])): ?>
                                            <div class="text-warning small mb-1">
                                                <?= str_repeat('★', (int)$u['rating']) . str_repeat('☆', 5 - (int)$u['rating']) ?>
                                            </div>
                                        <?php endif; ?>
                                        <div class="small"><?= nl2br(htmlspecialchars($u['isi'])) ?></div>
                                    </td>
                                    <td>
                                        <?php if ($u['status'] === 'selesai'): ?>
                                            <span class="badge bg-success mb-1">Selesai</span>
                                        <?php elseif ($u['status'] === 'ditanggapi'): ?>
                                            <span class="badge bg-info text-dark mb-1">Ditanggapi</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark mb-1">Menunggu</span>
                                        <?php endif; ?>
                                        <?php if (!empty($u['tanggapan'])): ?>
                                            <div class="small text-muted fst-italic border-start border-2 border-primary ps-2 mt-1">
                                                <?= htmlspecialchars($u['tanggapan']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-outline-primary btn-sm" 
                                                data-bs-toggle="modal" data-bs-target="#modalTanggapi<?= $u['id'] ?>">
                                            <i class="bi bi-reply-fill"></i> Tanggapi
                                        </button>
                                    </td>
                                </tr>

                                <!-- MODAL TANGGAPI -->
                                <div class="modal fade" id="modalTanggapi<?= $u['id'] ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <form method="POST">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="tanggapi">
                                                <input type="hidden" name="ulasan_id" value="<?= $u['id'] ?>">
                                                <div class="modal-header">
                                                    <h6 class="modal-title fw-bold">Tanggapi Ulasan/Pengaduan</h6>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-3 p-2 bg-light rounded small">
                                                        <strong>Dari:</strong> <?= htmlspecialchars($u['nama_anggota']) ?> (NIM <?= htmlspecialchars($u['nim']) ?>)<br>
                                                        <strong>Pesan:</strong> <?= htmlspecialchars($u['isi']) ?>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-semibold">Status Pengaduan</label>
                                                        <select aria-label="Status Pengaduan" name="status" class="form-select form-select-sm">
                                                            <option value="ditanggapi" <?= $u['status'] === 'ditanggapi' ? 'selected' : '' ?>>Ditanggapi (Sedang Diproses)</option>
                                                            <option value="selesai" <?= $u['status'] === 'selesai' ? 'selected' : '' ?>>Selesai (Solusi Tuntas)</option>
                                                            <option value="menunggu" <?= $u['status'] === 'menunggu' ? 'selected' : '' ?>>Menunggu</option>
                                                        </select>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-semibold">Tanggapan Pengurus <span class="text-danger">*</span></label>
                                                        <textarea aria-label="Tanggapan Pengurus" name="tanggapan" rows="4" class="form-control form-control-sm" placeholder="Tuliskan jawaban atau solusi pengurus..." required><?= htmlspecialchars($u['tanggapan'] ?? '') ?></textarea>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                                                    <button type="submit" class="btn btn-primary btn-sm">Kirim Tanggapan</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
include dirname(__DIR__) . '/layouts/footer.php';
?>
