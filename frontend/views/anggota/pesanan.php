<?php
/**
 * Riwayat Pesanan Saya & Kode Pengambilan KOPMA Mandiri Polinela
 * Proyek: KOPMA Multi-Unit Layanan
 */

require_once dirname(__DIR__, 3) . '/backend/config/app.php';
require_once APP_PATH . '/models/PesananModel.php';
require_once APP_PATH . '/helpers/qrcode_helper.php';

require_anggota();

$pageTitle = 'Pesanan Saya';
$activePage = 'pesanan';
$currentUser = auth_user();
$anggota = $currentUser['anggota'] ?? [];
$anggotaId = (int)($anggota['id'] ?? 0);

$pesananModel = new PesananModel();
$statusFilter = $_GET['status'] ?? '';

$pesananList = $pesananModel->getPesananByAnggota($anggotaId, $statusFilter);

require_once VIEWS_PATH . '/layouts/header.php';
require_once VIEWS_PATH . '/layouts/navbar_anggota.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1 text-navy">Pesanan Saya</h4>
        <p class="text-muted small mb-0">Pantau status pesanan belanja mandiri dan gunakan Kode Pengambilan saat mengambil barang di gerai unit KOPMA Polinela.</p>
    </div>
    <a href="<?= BASE_URL ?>/frontend/views/anggota/katalog.php" class="btn btn-primary btn-sm">
        <i class="bi bi-grid me-1"></i> Buka Katalog Belanja
    </a>
</div>

<!-- FILTER STATUS TABS -->
<ul class="nav nav-pills mb-4">
    <li class="nav-item">
        <a class="nav-link <?= empty($statusFilter) ? 'active' : '' ?>" href="<?= BASE_URL ?>/frontend/views/anggota/pesanan.php">
            Semua Pesanan
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= ($statusFilter === 'menunggu') ? 'active' : '' ?>" href="<?= BASE_URL ?>/frontend/views/anggota/pesanan.php?status=menunggu">
            Menunggu Verifikasi
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= ($statusFilter === 'diproses') ? 'active' : '' ?>" href="<?= BASE_URL ?>/frontend/views/anggota/pesanan.php?status=diproses">
            Diproses
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= ($statusFilter === 'siap_diambil') ? 'active' : '' ?>" href="<?= BASE_URL ?>/frontend/views/anggota/pesanan.php?status=siap_diambil">
            Siap Diambil
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= ($statusFilter === 'selesai') ? 'active' : '' ?>" href="<?= BASE_URL ?>/frontend/views/anggota/pesanan.php?status=selesai">
            Selesai
        </a>
    </li>
</ul>

<!-- DAFTAR KARTU PESANAN -->
<div class="row g-3">
    <?php if (empty($pesananList)): ?>
        <div class="col-12">
            <div class="card">
                <div class="empty-state">
                    <div class="empty-state-icon"><i class="bi bi-bag"></i></div>
                    <div class="empty-state-title">Belum Ada Pesanan</div>
                    <p class="empty-state-desc">Anda belum memiliki riwayat pesanan dengan status ini.</p>
                    <a href="<?= BASE_URL ?>/frontend/views/anggota/katalog.php" class="btn btn-primary btn-sm">
                        Mulai Belanja di Katalog
                    </a>
                </div>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($pesananList as $pes): 
            $items = $pesananModel->getDetailPesanan((int)$pes['id']);
            $qrDataUri = generate_qr_data_uri($pes['kode_pengambilan']);
        ?>
            <div class="col-lg-6">
                <div class="card h-100 overflow-hidden">
                    <div class="card-header py-3 d-flex justify-content-between align-items-center">
                        <div>
                            <span class="fw-bold font-monospace text-primary"><?= htmlspecialchars($pes['nomor_pesanan']) ?></span>
                            <small class="d-block text-muted" style="font-size: 0.72rem;"><?= date('d M Y, H:i', strtotime($pes['tanggal_pesanan'])) ?> WIB</small>
                        </div>
                        <div>
                            <?php if ($pes['status_pesanan'] === 'menunggu'): ?>
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning">Menunggu</span>
                            <?php elseif ($pes['status_pesanan'] === 'diproses'): ?>
                                <span class="badge bg-info-subtle text-info border border-info">Sedang Disiapkan</span>
                            <?php elseif ($pes['status_pesanan'] === 'siap_diambil'): ?>
                                <span class="badge bg-primary text-white"><i class="bi bi-bag-check me-1"></i>Siap Diambil</span>
                            <?php elseif ($pes['status_pesanan'] === 'selesai'): ?>
                                <span class="badge bg-success-subtle text-success border border-success"><i class="bi bi-check-circle me-1"></i>Selesai</span>
                            <?php else: ?>
                                <span class="badge bg-danger-subtle text-danger border border-danger">Dibatalkan</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="card-body p-3">
                        <!-- BOX KODE PENGAMBILAN & QR -->
                        <div class="bg-primary-subtle p-3 rounded-3 mb-3 border border-primary-subtle d-flex align-items-center justify-content-between gap-2">
                            <div>
                                <small class="text-primary fw-semibold d-block text-uppercase" style="font-size: 0.72rem;">Kode Pengambilan Kasir</small>
                                <span class="fs-4 fw-bold tabular-nums text-body"><?= htmlspecialchars($pes['kode_pengambilan']) ?></span>
                                <small class="d-block text-muted">
                                    <i class="bi bi-shop me-1"></i>Gerai: <strong><?= htmlspecialchars($pes['nama_unit']) ?></strong>
                                </small>
                            </div>
                            <div class="text-center flex-shrink-0">
                                <img src="<?= $qrDataUri ?>" alt="QR" class="rounded border p-1 bg-white kta-surface-keep" style="width: 70px; height: 70px;">
                                <small class="d-block text-muted" style="font-size: 0.65rem;">Scan Kasir</small>
                            </div>
                        </div>

                        <!-- RINCIAN BARANG -->
                        <div class="mb-3">
                            <h6 class="small fw-semibold text-body mb-2"><i class="bi bi-box-seam me-1 text-muted"></i>Item Pesanan</h6>
                            <ul class="list-group list-group-flush small">
                                <?php foreach ($items as $it): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-1 gap-2">
                                        <div class="min-w-0">
                                            <span class="text-body fw-semibold d-block text-truncate"><?= htmlspecialchars($it['nama_produk']) ?></span>
                                            <small class="text-muted tabular-nums d-block">@<?= format_rupiah((float)$it['harga_satuan']) ?> x <?= $it['jumlah'] ?> <?= htmlspecialchars($it['satuan']) ?></small>
                                        </div>
                                        <span class="fw-semibold tabular-nums text-body flex-shrink-0"><?= format_rupiah((float)$it['subtotal']) ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>

                        <!-- TOTAL & PEMBAYARAN -->
                        <div class="bg-body-secondary p-2 rounded small d-flex justify-content-between align-items-center">
                            <div>
                                <span class="text-muted d-block" style="font-size: 0.72rem;">Metode Bayar</span>
                                <span class="fw-semibold text-capitalize text-body">
                                    <i class="bi bi-credit-card me-1 text-primary"></i><?= str_replace('_', ' ', $pes['metode_pembayaran']) ?>
                                </span>
                            </div>
                            <div class="text-end">
                                <span class="text-muted d-block" style="font-size: 0.72rem;">Total Belanja</span>
                                <span class="fs-6 fw-bold tabular-nums text-primary"><?= format_rupiah($pes['total_akhir']) ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once VIEWS_PATH . '/layouts/footer.php'; ?>

