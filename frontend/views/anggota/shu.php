<?php
/**
 * View Transparansi Perhitungan SHU untuk Anggota Mahasiswa
 * Proyek: KOPMA Multi-Unit Layanan (UKM Kopma Mandiri Polinela)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/backend/config/app.php';
require_once APP_PATH . '/middleware/auth_middleware.php';
require_once APP_PATH . '/models/ShuModel.php';

require_anggota();

$currentUser = auth_user();
$anggota = $currentUser['anggota'] ?? null;

if (!$anggota) {
    header('Location: ' . BASE_URL . '/frontend/views/auth/login.php');
    exit;
}

$shuModel = new ShuModel();
$shuDetail = $shuModel->getShuAnggotaDetail((int)$anggota['id']);
$riwayatShu = $shuModel->getRiwayatShuAnggota((int)$anggota['id']);

$pageTitle = 'Transparansi Sisa Hasil Usaha (SHU)';
$activePage = 'shu';

include dirname(__DIR__) . '/layouts/header.php';
include dirname(__DIR__) . '/layouts/navbar_anggota.php';
?>

<div class="container-fluid px-3 px-md-4 py-4">
    <!-- FLASH MESSAGE -->
    <?php render_flash(); ?>

    <!-- HEADER TITLE -->
    <div class="mb-4">
        <h4 class="fw-bold mb-1">
            <i class="bi bi-pie-chart-fill text-warning me-2"></i>Transparansi Perhitungan Sisa Hasil Usaha (SHU)
        </h4>
        <p class="text-muted small mb-0">
            Koperasi Mahasiswa "MANDIRI" Politeknik Negeri Lampung. Pembagian laba bersih secara adil, transparan, dan dapat diaudit secara matematis.
        </p>
    </div>

    <!-- PENJELASAN RUMUS STATUTORI KOPERASI -->
    <div class="card mb-4">
        <div class="card-body p-4">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <h6 class="fw-semibold mb-2">
                        <i class="bi bi-calculator me-2 text-primary"></i>Rumus Standar Pembagian SHU UU Perkoperasian
                    </h6>
                    <p class="small mb-3 text-muted">
                        Sesuai ketetapan KOPMA Mandiri Polinela (tanpa simpan pinjam), SHU bagian anggota dibagikan 100% berdasarkan partisipasi belanja nyata di seluruh unit usaha:
                    </p>
                    <div class="p-3 bg-body-secondary rounded border">
                        <div class="fw-semibold text-primary small mb-1">Rumus Jasa Usaha (100% Partisipasi Belanja Unit KOPMA)</div>
                        <code class="text-body small d-block">
                            Jasa Usaha = (Transaksi Belanja Anda / Total Belanja Seluruh Anggota) &times; Alokasi Jasa Anggota Koperasi
                        </code>
                    </div>
                </div>
                <div class="col-lg-4 text-center border-start d-none d-lg-block">
                    <i class="bi bi-shield-check fs-1 text-primary mb-2 d-block"></i>
                    <h6 class="fw-semibold mb-1">100% Transparan &amp; Adil</h6>
                    <small class="text-muted">Makin sering berbelanja di Kopma Mart, Percetakan, Konveksi, dan Kantin Polinela, makin besar SHU yang Anda peroleh.</small>
                </div>
            </div>
        </div>
    </div>

    <?php if ($shuDetail): ?>
        <!-- CARD PEROLEHAN SHU ANGGOTA SAAT INI -->
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="fw-semibold mb-0">
                    <i class="bi bi-wallet2 text-success me-2"></i>Perolehan SHU Anda (<?= htmlspecialchars($shuDetail['nama_periode']) ?>)
                </h6>
                <span class="badge <?= $shuDetail['status'] === 'final' ? 'badge-soft-success' : 'badge-soft-warning' ?>">
                    <?= $shuDetail['status'] === 'final' ? 'Telah Difinalisasi' : 'Kalkulasi Berjalan (Simulasi)' ?>
                </span>
            </div>
            <div class="card-body">
                <div class="row g-4 mb-4">
                    <div class="col-12">
                        <div class="p-3 border rounded bg-body-secondary h-100">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-semibold text-body"><i class="bi bi-cart-check me-1 text-primary"></i> Rincian Jasa Usaha (Partisipasi Belanja Anggota)</span>
                                <span class="badge badge-soft-primary">100% Jasa Anggota</span>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm table-borderless mb-0 small">
                                    <tr>
                                        <td class="text-muted">Total Belanja Anda di Unit KOPMA:</td>
                                        <td class="text-end tabular-nums fw-semibold"><?= format_rupiah((float)$shuDetail['transaksi_anggota']) ?></td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted">Total Belanja Seluruh Anggota:</td>
                                        <td class="text-end tabular-nums"><?= format_rupiah((float)$shuDetail['total_transaksi_koperasi']) ?></td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted">Porsi Partisipasi Belanja:</td>
                                        <td class="text-end tabular-nums">
                                            <?= ($shuDetail['total_transaksi_koperasi'] > 0) ? round(($shuDetail['transaksi_anggota'] / $shuDetail['total_transaksi_koperasi']) * 100, 3) : 0 ?>%
                                        </td>
                                    </tr>
                                    <tr class="border-top">
                                        <td class="fw-semibold text-body">Hasil Jasa Usaha Anda:</td>
                                        <td class="text-end tabular-nums fw-bold text-primary fs-6">
                                            <?= format_rupiah((float)$shuDetail['shu_jasa_transaksi']) ?>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- TOTAL SHU KESELURUHAN -->
                <div class="p-3 rounded-3 bg-success bg-opacity-10 border border-success d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <div>
                        <div class="text-success fw-bold fs-6 mb-1">
                            <i class="bi bi-cash-stack me-1"></i> TOTAL SHU YANG ANDA TERIMA:
                        </div>
                        <div class="small text-muted">
                            Status Pencairan: 
                            <?php if ($shuDetail['status_pencairan'] === 'cair_tunai' || $shuDetail['status_pencairan'] === 'transfer'): ?>
                                <span class="text-success fw-semibold"><i class="bi bi-check-circle-fill"></i> Dapat dicairkan tunai / transfer di Sekretariat KOPMA GSG Polinela</span>
                            <?php else: ?>
                                <span class="text-secondary"><i class="bi bi-hourglass-split"></i> Belum cair (menunggu finalisasi RAT)</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="text-md-end">
                        <div class="fs-4 fw-bold text-success font-monospace">
                            <?= format_rupiah((float)$shuDetail['total_shu_diterima']) ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body text-center py-5">
                <i class="bi bi-info-circle display-4 text-muted mb-2 d-block"></i>
                <h6 class="fw-bold">Belum Ada Data SHU untuk Tahun Buku Berjalan</h6>
                <p class="text-muted small mb-0">
                    Perhitungan SHU resmi akan disimulasikan oleh pengurus dan disahkan melalui Rapat Anggota Tahunan (RAT) Kopma Polinela.
                </p>
            </div>
        </div>
    <?php endif; ?>

    <!-- TABEL RIWAYAT SHU TAHUN SEBELUMNYA -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3 border-bottom">
            <h6 class="fw-bold mb-0">
                <i class="bi bi-clock-history text-secondary me-1"></i> Riwayat Pembagian SHU Anda
            </h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle table-sm mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Periode Buku</th>
                            <th class="text-end">Total Belanja Anda</th>
                            <th class="text-end">Jasa Usaha (Rp)</th>
                            <th class="text-end">Total Diterima (Rp)</th>
                            <th class="text-center">Status Pencairan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($riwayatShu)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">Belum ada riwayat SHU sebelumnya.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($riwayatShu as $r): ?>
                                <tr>
                                    <td class="fw-semibold"><?= htmlspecialchars($r['nama_periode']) ?></td>
                                    <td class="text-end font-monospace"><?= format_rupiah((float)$r['transaksi_anggota']) ?></td>
                                    <td class="text-end font-monospace"><?= format_rupiah((float)$r['shu_jasa_transaksi']) ?></td>
                                    <td class="text-end font-monospace fw-bold text-success"><?= format_rupiah((float)$r['total_shu_diterima']) ?></td>
                                    <td class="text-center">
                                        <?php if ($r['status_pencairan'] === 'cair_tunai' || $r['status_pencairan'] === 'transfer'): ?>
                                            <span class="badge bg-success small"><i class="bi bi-check2"></i> Siap Cair Tunai</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary small">Belum Cair</span>
                                        <?php endif; ?>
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

<?php
include dirname(__DIR__) . '/layouts/footer.php';
?>
