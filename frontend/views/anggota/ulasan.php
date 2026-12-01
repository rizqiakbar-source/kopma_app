<?php
/**
 * View Layanan Pengaduan & Ulasan Anggota Mahasiswa
 * Proyek: KOPMA Multi-Unit Layanan (UKM Kopma Mandiri Polinela)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/backend/config/app.php';
require_once APP_PATH . '/middleware/auth_middleware.php';
require_once APP_PATH . '/models/SistemModel.php';
require_once APP_PATH . '/models/ProdukModel.php';

require_anggota();

$currentUser = auth_user();
$anggota = $currentUser['anggota'] ?? null;

if (!$anggota) {
    header('Location: ' . BASE_URL . '/frontend/views/auth/login.php');
    exit;
}

$sistemModel = new SistemModel();
$produkModel = new ProdukModel();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify_post();
    $action = $_POST['action'] ?? '';

    if ($action === 'kirim_ulasan') {
        $res = $sistemModel->kirimUlasan((int)$anggota['id'], $_POST);
        set_flash($res['status'] ? 'success' : 'danger', $res['pesan']);
        header('Location: ' . BASE_URL . '/frontend/views/anggota/ulasan.php');
        exit;
    }
}

$units = $produkModel->getUnitUsaha();
$ulasanList = $sistemModel->getUlasanAnggota((int)$anggota['id']);

$pageTitle = 'Layanan Pengaduan & Saran';
$activePage = 'ulasan';

include dirname(__DIR__) . '/layouts/header.php';
include dirname(__DIR__) . '/layouts/navbar_anggota.php';
?>

<div class="container-fluid px-3 px-md-4 py-4">
    <?php render_flash(); ?>

    <div class="mb-4">
        <h4 class="fw-bold mb-1">
            <i class="bi bi-chat-dots-fill text-warning me-2"></i>Layanan Aspirasi, Ulasan & Pengaduan
        </h4>
        <p class="text-muted small mb-0">
            Sampaikan kritik, saran, maupun pengaduan mengenai layanan Kopma Mart, Percetakan GSG, Kantin PMW, dan Konveksi Polinela.
        </p>
    </div>

    <div class="row g-4">
        <!-- FORM KIRIM PENGADUAN -->
        <div class="col-lg-5">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-pencil-square text-primary me-1"></i> Tulis Aspirasi / Pengaduan Baru
                    </h6>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="kirim_ulasan">

                        <div class="mb-3">
                            <label for="ulasanTipe" class="form-label small fw-semibold">Kategori Aspirasi <span class="text-danger">*</span></label>
                            <select id="ulasanTipe" name="tipe" class="form-select form-select-sm" required>
                                <option value="pengaduan_layanan">Pengaduan Layanan / Keluhan</option>
                                <option value="ulasan_produk">Ulasan Produk / Kualitas Barang</option>
                                <option value="saran">Kritik & Saran Pembangunan Koperasi</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="ulasanUnit" class="form-label small fw-semibold">Unit Usaha Terkait</label>
                            <select id="ulasanUnit" name="unit_usaha_id" class="form-select form-select-sm">
                                <option value="">-- Layanan Umum KOPMA Polinela --</option>
                                <?php foreach ($units as $u): ?>
                                    <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['nama_unit']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="ulasanRating" class="form-label small fw-semibold">Penilaian Kepuasan (Rating)</label>
                            <select id="ulasanRating" name="rating" class="form-select form-select-sm">
                                <option value="5">★★★★★ Sangat Puas (5 Bintang)</option>
                                <option value="4">★★★★☆ Puas (4 Bintang)</option>
                                <option value="3">★★★☆☆ Cukup (3 Bintang)</option>
                                <option value="2">★★☆☆☆ Kurang (2 Bintang)</option>
                                <option value="1">★☆☆☆☆ Sangat Kecewa (1 Bintang)</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="ulasanIsi" class="form-label small fw-semibold">Isi Pesan / Uraian Masalah <span class="text-danger">*</span></label>
                            <textarea id="ulasanIsi" name="isi" rows="4" class="form-control form-control-sm" placeholder="Jelaskan secara runtut saran, kritik, atau kendala yang Anda alami..." required></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary btn-sm w-100">
                            <i class="bi bi-send-fill me-1"></i> Kirim Aspirasi ke Pengurus
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- RIWAYAT ASPIRASI & TANGGAPAN -->
        <div class="col-lg-7">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-clock-history text-secondary me-1"></i> Riwayat Pengaduan & Tanggapan Pengurus
                    </h6>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($ulasanList)): ?>
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-chat-square-text fs-2 d-block mb-1"></i>
                            <small>Anda belum memiliki riwayat pengaduan atau ulasan.</small>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($ulasanList as $ul): ?>
                                <div class="list-group-item p-3">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="badge bg-light text-dark border">
                                            <?= str_replace('_', ' ', ucfirst($ul['tipe'])) ?>
                                        </span>
                                        <span class="badge bg-<?= $ul['status'] === 'selesai' ? 'success' : ($ul['status'] === 'ditanggapi' ? 'info text-dark' : 'warning text-dark') ?>">
                                            <?= ucfirst($ul['status']) ?>
                                        </span>
                                    </div>
                                    <div class="small text-muted mb-2">
                                        <?= htmlspecialchars($ul['created_at']) ?> 
                                        <?= !empty($ul['nama_unit']) ? ' • Unit: ' . htmlspecialchars($ul['nama_unit']) : '' ?>
                                    </div>
                                    <p class="mb-2 small text-dark"><?= nl2br(htmlspecialchars($ul['isi'])) ?></p>

                                    <?php if (!empty($ul['tanggapan'])): ?>
                                        <div class="p-2 bg-light rounded border-start border-3 border-primary small mt-2">
                                            <div class="fw-semibold text-primary mb-1">
                                                <i class="bi bi-reply-fill"></i> Jawaban Pengurus (<?= htmlspecialchars($ul['nama_penanggap'] ?? 'Admin') ?>):
                                            </div>
                                            <div class="text-secondary"><?= nl2br(htmlspecialchars($ul['tanggapan'])) ?></div>
                                        </div>
                                    <?php else: ?>
                                        <small class="text-muted fst-italic">Menunggu tanggapan dari tim pengurus KOPMA...</small>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
include dirname(__DIR__) . '/layouts/footer.php';
?>
