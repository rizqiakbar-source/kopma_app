<?php
/**
 * View Panel Cek Konsistensi & Integritas Basis Data (Admin)
 * Proyek: KOPMA Multi-Unit Layanan (UKM Kopma Mandiri Polinela)
 * Nilai Plus Mata Kuliah: Pemrograman Basis Data (D-III Manajemen Informatika)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/backend/config/app.php';
require_once APP_PATH . '/middleware/auth_middleware.php';
require_once APP_PATH . '/models/SistemModel.php';

require_admin();

$sistemModel = new SistemModel();
$report = $sistemModel->checkConsistency();

$pageTitle = 'Cek Konsistensi Basis Data';
$activePage = 'konsistensi';

include dirname(__DIR__) . '/layouts/header.php';
include dirname(__DIR__) . '/layouts/sidebar_admin.php';
?>

<div class="container-fluid px-3 px-md-4 py-4">
    <!-- HEADER TITLE & AUDIT STATUS -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">
                <i class="bi bi-check2-all text-primary me-2"></i>Audit Konsistensi & Integritas Basis Data
            </h4>
            <p class="text-muted small mb-0">
                Pemeriksaan otomatis 4 Pilar Integritas Data Relasional Koperasi Mahasiswa "MANDIRI" Politeknik Negeri Lampung.
            </p>
        </div>
        <div>
            <?php if ($report['all_passed']): ?>
                <span class="badge bg-success fs-6 py-2 px-3 shadow-sm">
                    <i class="bi bi-shield-check me-1"></i> 100% KONSISTEN & SEIMBANG
                </span>
            <?php else: ?>
                <span class="badge bg-danger fs-6 py-2 px-3 shadow-sm">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> DITEMUKAN ANOMALI DATA
                </span>
            <?php endif; ?>
        </div>
    </div>

    <!-- 4 PILAR AUDIT CARDS -->
    <div class="row g-4 mb-4">
        <!-- PILAR 1: DOUBLE-ENTRY BALANCE -->
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <span class="badge bg-light text-primary border mb-1">Pilar 1: Akuntansi Double-Entry</span>
                            <h6 class="fw-bold mb-0"><?= htmlspecialchars($report['jurnal']['nama']) ?></h6>
                        </div>
                        <span class="badge bg-<?= $report['jurnal']['is_valid'] ? 'success' : 'danger' ?> fs-6">
                            <?= $report['jurnal']['is_valid'] ? 'SEIMBANG' : 'SELISIH' ?>
                        </span>
                    </div>
                    <p class="small text-muted mb-3"><?= htmlspecialchars($report['jurnal']['keterangan']) ?></p>

                    <div class="p-3 bg-light rounded-3">
                        <div class="row text-center">
                            <div class="col-4 border-end">
                                <small class="text-muted d-block">Total Debit</small>
                                <strong class="font-monospace text-primary"><?= format_rupiah($report['jurnal']['total_debit']) ?></strong>
                            </div>
                            <div class="col-4 border-end">
                                <small class="text-muted d-block">Total Kredit</small>
                                <strong class="font-monospace text-primary"><?= format_rupiah($report['jurnal']['total_kredit']) ?></strong>
                            </div>
                            <div class="col-4">
                                <small class="text-muted d-block">Selisih</small>
                                <strong class="font-monospace <?= $report['jurnal']['is_valid'] ? 'text-success' : 'text-danger' ?>">
                                    <?= format_rupiah($report['jurnal']['selisih']) ?>
                                </strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- PILAR 2: STOK FISIK VS KARTU STOK -->
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <span class="badge bg-light text-primary border mb-1">Pilar 2: Inventaris Multi-Unit</span>
                            <h6 class="fw-bold mb-0"><?= htmlspecialchars($report['stok']['nama']) ?></h6>
                        </div>
                        <span class="badge bg-<?= $report['stok']['is_valid'] ? 'success' : 'danger' ?> fs-6">
                            <?= $report['stok']['is_valid'] ? 'MATCH 100%' : 'MISMATCH' ?>
                        </span>
                    </div>
                    <p class="small text-muted mb-3"><?= htmlspecialchars($report['stok']['keterangan']) ?></p>

                    <div class="p-3 bg-light rounded-3">
                        <div class="row text-center">
                            <div class="col-6 border-end">
                                <small class="text-muted d-block">Item Produk Diperiksa</small>
                                <strong class="fs-5 text-dark"><?= $report['stok']['total_item'] ?> Item</strong>
                            </div>
                            <div class="col-6">
                                <small class="text-muted d-block">Ketidaksesuaian (Mismatch)</small>
                                <strong class="fs-5 <?= $report['stok']['is_valid'] ? 'text-success' : 'text-danger' ?>">
                                    <?= $report['stok']['mismatch'] ?> Anomali
                                </strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- PILAR 3: TRANSAKSI POS & PEMBAYARAN LUNAS -->
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <span class="badge bg-light text-primary border mb-1">Pilar 3: Kepatuhan Nol Piutang</span>
                            <h6 class="fw-bold mb-0"><?= htmlspecialchars($report['pembayaran']['nama']) ?></h6>
                        </div>
                        <span class="badge bg-<?= $report['pembayaran']['is_valid'] ? 'success' : 'danger' ?> fs-6">
                            <?= $report['pembayaran']['is_valid'] ? 'AKURAT 100%' : 'SELISIH' ?>
                        </span>
                    </div>
                    <p class="small text-muted mb-3"><?= htmlspecialchars($report['pembayaran']['keterangan']) ?></p>

                    <div class="p-3 bg-light rounded-3">
                        <div class="row text-center">
                            <div class="col-6 border-end">
                                <small class="text-muted d-block">Transaksi Diperiksa</small>
                                <strong class="fs-5 text-dark"><?= $report['pembayaran']['total_periksa'] ?> Transaksi</strong>
                            </div>
                            <div class="col-6">
                                <small class="text-muted d-block">Ketidaksesuaian (Mismatch)</small>
                                <strong class="fs-5 <?= $report['pembayaran']['is_valid'] ? 'text-success' : 'text-danger' ?>">
                                    <?= $report['pembayaran']['mismatch'] ?> Anomali
                                </strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- PILAR 4: DISTRIBUSI SHU VS ALOKASI -->
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <span class="badge bg-light text-primary border mb-1">Pilar 4: Transparansi SHU</span>
                            <h6 class="fw-bold mb-0"><?= htmlspecialchars($report['shu']['nama']) ?></h6>
                        </div>
                        <span class="badge bg-<?= $report['shu']['is_valid'] ? 'success' : 'danger' ?> fs-6">
                            <?= $report['shu']['is_valid'] ? 'TERDISTRIBUSI PAS' : 'SELISIH' ?>
                        </span>
                    </div>
                    <p class="small text-muted mb-3"><?= htmlspecialchars($report['shu']['keterangan']) ?></p>

                    <div class="p-3 bg-light rounded-3">
                        <div class="row text-center">
                            <div class="col-6 border-end">
                                <small class="text-muted d-block">Tahun Buku Final</small>
                                <strong class="fs-5 text-dark"><?= $report['shu']['total_periode'] ?> Periode</strong>
                            </div>
                            <div class="col-6">
                                <small class="text-muted d-block">Selisih Alokasi SHU</small>
                                <strong class="fs-5 <?= $report['shu']['is_valid'] ? 'text-success' : 'text-danger' ?>">
                                    <?= $report['shu']['mismatch'] ?> Anomali
                                </strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- PENJELASAN TEKNIS AKADEMIK -->
    <div class="card shadow-sm border-0 bg-light">
        <div class="card-body p-4">
            <h6 class="fw-bold text-dark mb-2">
                <i class="bi bi-info-circle text-primary me-2"></i>Catatan Arsitektur Basis Data (D-III Manajemen Informatika Polinela):
            </h6>
            <ul class="small text-muted mb-0 ps-3">
                <li>Sistem menerapkan <strong>Database Triggers</strong> (`trg_cegah_stok_negatif`, `trg_audit_simpanan`) untuk mencegah anomali langsung di level engine MySQL.</li>
                <li>Konkurensi transaksi dijaga dengan klausa <strong>SELECT ... FOR UPDATE</strong> dalam blok `beginTransaction()` untuk mencegah kondisi balapan (*race conditions*).</li>
                <li>Seluruh relasi foreign key memakai opsi <strong>ON DELETE RESTRICT</strong> guna menjamin tidak adanya penghapusan data induk yang merusak integritas referensial.</li>
                <li>Semua data keuangan dihitung secara mutlak memakai tipe data presisi tinggi <strong>DECIMAL(15,2)</strong>, bukan aproksimasi floating point.</li>
            </ul>
        </div>
    </div>
</div>

<?php
include dirname(__DIR__) . '/layouts/footer.php';
?>
