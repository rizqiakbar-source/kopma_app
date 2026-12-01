<?php
/**
 * View Panel Rapat Anggota Tahunan (RAT) Koperasi (Admin)
 * Proyek: KOPMA Multi-Unit Layanan (UKM Kopma Mandiri Polinela)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/backend/config/app.php';
require_once APP_PATH . '/middleware/auth_middleware.php';
require_once APP_PATH . '/models/SistemModel.php';
require_once APP_PATH . '/models/KeuanganModel.php';

require_admin();

$currentUser = auth_user();
$sistemModel = new SistemModel();
$keuanganModel = new KeuanganModel();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify_post();
    $action = $_POST['action'] ?? '';

    if ($action === 'tambah') {
        $res = $sistemModel->tambahRat($_POST, (int)$currentUser['id']);
        set_flash($res['status'] ? 'success' : 'danger', $res['pesan']);
        header('Location: ' . BASE_URL . '/frontend/views/admin/rat.php');
        exit;
    }
}

$ratList = $sistemModel->getRatList();
$periodes = $keuanganModel->getPeriodeBuku();

$pageTitle = 'Agenda & Dokumentasi RAT';
$activePage = 'rat';

include dirname(__DIR__) . '/layouts/header.php';
include dirname(__DIR__) . '/layouts/sidebar_admin.php';
?>

<div class="container-fluid px-3 px-md-4 py-4">
    <?php render_flash(); ?>

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">
                <i class="bi bi-calendar-event-fill text-primary me-2"></i>Rapat Anggota Tahunan (RAT)
            </h4>
            <p class="text-muted small mb-0">Forum kekuasaan tertinggi Koperasi Mahasiswa "MANDIRI" Politeknik Negeri Lampung.</p>
        </div>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambahRat">
            <i class="bi bi-plus-circle me-1"></i> Jadwalkan RAT Baru
        </button>
    </div>

    <div class="row g-4">
        <?php if (empty($ratList)): ?>
            <div class="col-12">
                <div class="card shadow-sm border-0 py-5 text-center text-muted">
                    <i class="bi bi-calendar-x fs-1 mb-2"></i>
                    <h6>Belum ada agenda RAT yang tercatat.</h6>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($ratList as $r): ?>
                <div class="col-lg-6">
                    <div class="card shadow-sm border-0 h-100">
                        <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                            <div>
                                <span class="badge bg-primary mb-1"><?= htmlspecialchars($r['nama_periode']) ?></span>
                                <h6 class="fw-bold mb-0 text-dark"><?= htmlspecialchars($r['judul_rat']) ?></h6>
                            </div>
                            <span class="badge bg-<?= $r['status'] === 'selesai' ? 'success' : ($r['status'] === 'berlangsung' ? 'warning text-dark' : 'secondary') ?>">
                                <?= ucfirst($r['status']) ?>
                            </span>
                        </div>
                        <div class="card-body">
                            <div class="row g-2 mb-3 small">
                                <div class="col-6">
                                    <div class="text-muted"><i class="bi bi-calendar3 me-1"></i> Tanggal:</div>
                                    <span class="fw-semibold"><?= htmlspecialchars($r['tanggal_pelaksanaan']) ?></span>
                                </div>
                                <div class="col-6">
                                    <div class="text-muted"><i class="bi bi-clock me-1"></i> Waktu:</div>
                                    <span class="fw-semibold"><?= htmlspecialchars(substr($r['waktu_mulai'], 0, 5)) ?> WIB</span>
                                </div>
                                <div class="col-12">
                                    <div class="text-muted"><i class="bi bi-geo-alt me-1"></i> Tempat:</div>
                                    <span class="fw-semibold"><?= htmlspecialchars($r['tempat']) ?></span>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="small fw-semibold text-secondary">Agenda Rapat:</label>
                                <div class="p-2 bg-light rounded small" style="white-space: pre-line;">
                                    <?= htmlspecialchars($r['agenda']) ?>
                                </div>
                            </div>

                            <?php if (!empty($r['notulen_hasil'])): ?>
                                <div>
                                    <label class="small fw-semibold text-success">Keputusan & Notulen RAT:</label>
                                    <div class="p-2 bg-success bg-opacity-10 border border-success-subtle rounded small" style="white-space: pre-line;">
                                        <?= htmlspecialchars($r['notulen_hasil']) ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- MODAL TAMBAH RAT -->
<div class="modal fade" id="modalTambahRat" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="tambah">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Jadwalkan RAT Koperasi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Tahun Buku / Periode <span class="text-danger">*</span></label>
                        <select aria-label="Tahun Buku / Periode" name="periode_id" class="form-select form-select-sm" required>
                            <?php foreach ($periodes as $p): ?>
                                <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nama_periode']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Judul RAT <span class="text-danger">*</span></label>
                        <input aria-label="Judul RAT" type="text" name="judul_rat" class="form-control form-control-sm" placeholder="Contoh: Rapat Anggota Tahunan (RAT) XXXI Tahun Buku 2026" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Tanggal Pelaksanaan <span class="text-danger">*</span></label>
                            <input aria-label="Tanggal Pelaksanaan" type="date" name="tanggal_pelaksanaan" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Waktu Mulai <span class="text-danger">*</span></label>
                            <input aria-label="Waktu Mulai" type="time" name="waktu_mulai" class="form-control form-control-sm" value="09:00" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Tempat Pelaksanaan <span class="text-danger">*</span></label>
                        <input aria-label="Tempat Pelaksanaan" type="text" name="tempat" class="form-control form-control-sm" value="Lantai Dasar Gedung Serba Guna (GSG) Politeknik Negeri Lampung" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Agenda Rapat <span class="text-danger">*</span></label>
                        <textarea aria-label="Agenda Rapat" name="agenda" rows="4" class="form-control form-control-sm" placeholder="1. Laporan Pertanggungjawaban Pengurus & Pengawas&#10;2. Pengesahan Laporan Keuangan & Pembagian SHU&#10;3. Rencana Kerja & Anggaran Pendapatan Belanja Koperasi (RAPBK)" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Status Awal</label>
                        <select aria-label="Status Awal" name="status" class="form-select form-select-sm">
                            <option value="rencana">Direncanakan</option>
                            <option value="berlangsung">Sedang Berlangsung</option>
                            <option value="selesai">Selesai</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm">Simpan Jadwal RAT</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
include dirname(__DIR__) . '/layouts/footer.php';
?>
