<?php
/**
 * Dashboard Portal Mandiri Anggota (Data Nyata Database + Grafik Chart.js)
 * Proyek: KOPMA Multi-Unit Layanan
 */

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/backend/config/app.php';
require_once APP_PATH . '/models/DashboardModel.php';

// Pastikan hanya role Anggota yang dapat mengakses
require_anggota();

$pageTitle = 'Portal Mandiri Anggota';
$activePage = 'dashboard';
$user = auth_user();
$anggota = $user['anggota'] ?? [];
$anggotaId = (int)($anggota['id'] ?? 0);

$dashboardModel = new DashboardModel();
$mStats = $dashboardModel->getMemberStats($anggotaId);
$recentTrx = $dashboardModel->getMemberRecentTransactions($anggotaId, 5);
$recentOrders = $dashboardModel->getMemberRecentOrders($anggotaId, 5);
$monthlySpending = $dashboardModel->getMemberMonthlySpending($anggotaId, (int)date('Y'));
$announcements = $dashboardModel->getActiveAnnouncements(3);

require_once VIEWS_PATH . '/layouts/header.php';
require_once VIEWS_PATH . '/layouts/navbar_anggota.php';
?>

<!-- BANNER PROFIL ANGGOTA & KTA DIGITAL RINGKAS -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card bg-navy overflow-hidden">
            <div class="card-body p-4">
                <div class="row align-items-center g-4">
                    <div class="col-md-8">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-3 bg-white text-dark kta-surface-keep d-flex align-items-center justify-content-center flex-shrink-0" style="width: 56px; height: 56px; font-size: 1.5rem; font-weight: 700; border: 2px solid #c59b27;">
                                <?= strtoupper(substr($anggota['nama_lengkap'] ?? $user['username'], 0, 1)) ?>
                            </div>
                            <div>
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <h4 class="fw-semibold mb-0 text-white"><?= htmlspecialchars($anggota['nama_lengkap'] ?? $user['username']) ?></h4>
                                    <span class="badge bg-success text-white">Anggota Aktif</span>
                                </div>
                                <div class="text-white-50 small">
                                    NIM <span class="font-monospace text-white"><?= htmlspecialchars($anggota['nim'] ?? '-') ?></span> &bull;
                                    <?= htmlspecialchars($anggota['program_studi'] ?? 'Manajemen Informatika') ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <div class="d-inline-flex flex-column align-items-md-end gap-2">
                            <div class="text-white-50 small">Nomor KTA: <span class="font-monospace fw-semibold" style="color: #e5c158;"><?= htmlspecialchars($anggota['nomor_anggota'] ?? 'KOPMA-2026-0001') ?></span></div>
                            <a href="<?= BASE_URL ?>/frontend/views/anggota/kta.php" class="btn btn-accent btn-sm">
                                <i class="bi bi-qr-code-scan me-2"></i>Tampilkan KTA Digital
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- KARTU RINGKASAN KEANGGOTAAN & PARTISIPASI BELANJA -->
<div class="row g-4 mb-4">
    <?= render_stat_card([
        'label'     => 'Belanja Tahun ' . date('Y'),
        'value'     => format_rupiah($mStats['total_belanja_tahun']),
        'icon'      => 'bi-bag-check',
        'meta_left' => (int)$mStats['jumlah_belanja_kali'] . 'x Transaksi Selesai',
    ]) ?>

    <?= render_stat_card([
        'label'           => 'Status Diskon Member',
        'value'           => 'Aktif',
        'value_class'     => 'text-success',
        'icon'            => 'bi-tags',
        'meta_left'       => 'Harga khusus 4 unit',
        'meta_right_html' => '<a href="' . htmlspecialchars(BASE_URL . '/frontend/views/anggota/katalog.php') . '" class="text-decoration-none fw-medium">Belanja &rarr;</a>',
    ]) ?>

    <?= render_stat_card([
        'label'           => 'Pesanan Aktif',
        'value'           => (int)$mStats['pesanan_aktif'] . ' Pesanan',
        'icon'            => 'bi-box-seam',
        'meta_left'       => 'Siap ambil / diproses',
        'meta_right_html' => '<a href="' . htmlspecialchars(BASE_URL . '/frontend/views/anggota/pesanan.php') . '" class="text-decoration-none fw-medium">Lacak &rarr;</a>',
    ]) ?>

    <?= render_stat_card([
        'label'           => 'SHU Jasa Usaha',
        'value'           => format_rupiah($mStats['shu_terakhir']),
        'icon'            => 'bi-pie-chart',
        'meta_left'       => '100% Partisipasi Belanja',
        'meta_right_html' => '<a href="' . htmlspecialchars(BASE_URL . '/frontend/views/anggota/shu.php') . '" class="text-decoration-none fw-medium">Rincian &rarr;</a>',
    ]) ?>
</div>

<!-- BARIS GRAFIK & KEUNTUNGAN ANGGOTA -->
<div class="row g-4 mb-4">
    <!-- GRAFIK 1: Pengeluaran Belanja per Bulan -->
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="mb-0 fw-semibold">Riwayat Belanja Bulanan <?= date('Y') ?></h6>
                    <small class="text-muted fw-normal">Akumulasi belanja di KOPMA Mart, Percetakan, Merch &amp; Kantin</small>
                </div>
                <a href="<?= BASE_URL ?>/frontend/views/anggota/katalog.php" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-cart-plus me-1"></i> Belanja Lagi
                </a>
            </div>
            <div class="card-body">
                <div class="chart-host" style="height: 270px;">
                    <?= render_chart_skeleton('bar', [35, 68, 45, 82, 58, 74]) ?>
                    <canvas id="chartBelanjaBulanan"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- PANEL KANAN: MANFAAT KEANGGOTAAN KOPMA -->
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">
                <h6 class="mb-0 fw-semibold">Hak &amp; Manfaat Anggota</h6>
                <small class="text-muted fw-normal">Keuntungan KTA Resmi KOPMA Polinela</small>
            </div>
            <div class="card-body d-flex flex-column justify-content-between gap-4">
                <div class="d-flex flex-column gap-3">
                    <div class="d-flex align-items-start gap-3">
                        <span class="badge badge-soft-primary p-2"><i class="bi bi-percent"></i></span>
                        <div>
                            <div class="fw-semibold small">Harga Khusus Anggota</div>
                            <div class="text-muted small">Potongan harga langsung di kasir POS dan pre-order.</div>
                        </div>
                    </div>
                    <div class="d-flex align-items-start gap-3">
                        <span class="badge badge-soft-primary p-2"><i class="bi bi-qr-code"></i></span>
                        <div>
                            <div class="fw-semibold small">KTA Digital Terverifikasi</div>
                            <div class="text-muted small">Tunjukkan QR Code di kasir unit tanpa kartu fisik.</div>
                        </div>
                    </div>
                    <div class="d-flex align-items-start gap-3">
                        <span class="badge badge-soft-primary p-2"><i class="bi bi-pie-chart"></i></span>
                        <div>
                            <div class="fw-semibold small">SHU Jasa Usaha Tahunan</div>
                            <div class="text-muted small">Pembagian SHU proporsional sesuai total belanja Anda.</div>
                        </div>
                    </div>
                </div>
                <a href="<?= BASE_URL ?>/frontend/views/anggota/kta.php" class="btn btn-outline-secondary btn-sm w-100">
                    <i class="bi bi-credit-card me-1"></i> Buka Kartu Anggota (KTA)
                </a>
            </div>
        </div>
    </div>
</div>

<!-- BARIS AKTIVITAS: TABEL RIWAYAT BELANJA POS & PESANAN SAYA -->
<div class="row g-4 mb-4">
    <!-- TABEL 1: 5 Transaksi POS Terakhir -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="mb-0 fw-semibold">Transaksi Kasir POS Terakhir</h6>
                    <small class="text-muted fw-normal">Catatan belanja langsung Anda di gerai</small>
                </div>
                <a href="<?= BASE_URL ?>/frontend/views/anggota/katalog.php" class="btn btn-outline-secondary btn-sm">
                    Katalog Produk
                </a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead>
                            <tr>
                                <th>No. Transaksi</th>
                                <th>Unit Layanan</th>
                                <th>Metode</th>
                                <th class="text-end">Total Belanja</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentTrx)): ?>
                            <tr>
                                <td colspan="4" class="p-0 border-0">
                                    <?= render_empty_state([
                                        'icon'      => 'bi-receipt',
                                        'title'     => 'Belum ada transaksi kasir',
                                        'desc'      => 'Riwayat belanja Anda di kasir unit KOPMA akan tercatat di sini.',
                                        'compact'   => true,
                                        'cta_label' => 'Lihat Katalog',
                                        'cta_href'  => BASE_URL . '/frontend/views/anggota/katalog.php',
                                    ]) ?>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($recentTrx as $trx): ?>
                            <tr>
                                <td>
                                    <span class="font-monospace fw-medium text-body"><?= htmlspecialchars($trx['nomor_transaksi']) ?></span>
                                    <div class="text-muted small"><?= format_tanggal($trx['tanggal_transaksi'], true) ?></div>
                                </td>
                                <td><?= htmlspecialchars($trx['nama_unit']) ?></td>
                                <td>
                                    <span class="badge badge-soft-primary">
                                        <?= $trx['metode_pembayaran'] === 'tunai' ? 'Tunai' : 'Transfer / QRIS' ?>
                                    </span>
                                </td>
                                <td class="text-end fw-semibold text-body tabular-nums">
                                    <?= format_rupiah($trx['total_akhir']) ?>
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

    <!-- TABEL 2: 5 Pesanan Mandiri Terakhir -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="mb-0 fw-semibold">Pesanan Mandiri Terakhir</h6>
                    <small class="text-muted fw-normal">Status pre-order &amp; kode pengambilan</small>
                </div>
                <a href="<?= BASE_URL ?>/frontend/views/anggota/pesanan.php" class="btn btn-outline-secondary btn-sm">
                    Semua Pesanan
                </a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead>
                            <tr>
                                <th>No. Pesanan</th>
                                <th>Unit Layanan</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th class="text-center">Kode Ambil</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentOrders)): ?>
                            <tr>
                                <td colspan="5" class="p-0 border-0">
                                    <?= render_empty_state([
                                        'icon'      => 'bi-bag',
                                        'title'     => 'Belum ada pesanan mandiri',
                                        'desc'      => 'Buat pesanan pre-order dari katalog untuk diambil di gerai unit KOPMA.',
                                        'compact'   => true,
                                        'cta_label' => 'Mulai Belanja',
                                        'cta_class' => 'btn btn-primary btn-sm',
                                        'cta_href'  => BASE_URL . '/frontend/views/anggota/katalog.php',
                                    ]) ?>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($recentOrders as $ord): ?>
                            <tr>
                                <td>
                                    <span class="font-monospace fw-medium"><?= htmlspecialchars($ord['nomor_pesanan']) ?></span>
                                    <div class="text-muted small"><?= format_tanggal($ord['tanggal_pesanan']) ?></div>
                                </td>
                                <td><?= htmlspecialchars($ord['nama_unit']) ?></td>
                                <td class="fw-semibold tabular-nums"><?= format_rupiah($ord['total_akhir']) ?></td>
                                <td>
                                    <?php
                                    $st = $ord['status_pesanan'];
                                    $badge = match($st) {
                                        'menunggu'     => 'badge-soft-warning',
                                        'diproses'     => 'badge-soft-primary',
                                        'siap_diambil' => 'badge-soft-primary fw-semibold',
                                        'selesai'      => 'badge-soft-success',
                                        default        => 'badge-soft-danger'
                                    };
                                    ?>
                                    <span class="badge <?= $badge ?> text-capitalize"><?= str_replace('_', ' ', $st) ?></span>
                                </td>
                                <td class="text-center">
                                    <span class="badge badge-soft-primary font-monospace px-2 py-1">
                                        <?= htmlspecialchars($ord['kode_pengambilan']) ?>
                                    </span>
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
</div>

<!-- PENGUMUMAN RESMI KOPERASI -->
<?php if (!empty($announcements)): ?>
<div class="card mb-4">
    <div class="card-header">
        <h6 class="mb-0 fw-semibold">Pengumuman &amp; Informasi Pengurus</h6>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <?php foreach ($announcements as $ann): ?>
            <div class="col-md-6 col-xl-4">
                <div class="p-3 rounded bg-body-secondary h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge badge-soft-primary">Informasi</span>
                            <small class="text-muted"><?= format_tanggal($ann['created_at'], false) ?></small>
                        </div>
                        <h6 class="fw-semibold text-body mb-1 text-wrap-anywhere"><?= htmlspecialchars($ann['judul']) ?></h6>
                        <p class="text-muted small mb-0 text-wrap-anywhere"><?= nl2br(htmlspecialchars($ann['isi'])) ?></p>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- INISIALISASI GRAFIK ANGGOTA CHART.JS -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    initKopmaChart('chartBelanjaBulanan', {
        type: 'bar',
        data: {
            labels: <?= json_encode($monthlySpending['labels']) ?>,
            datasets: [{
                label: 'Total Belanja (Rp)',
                data: <?= json_encode($monthlySpending['data']) ?>,
                backgroundColor: KOPMA_THEME.ACCENT,
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (ctx) => 'Pengeluaran: ' + formatRupiah(ctx.raw)
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { callback: formatChartAxisRupiah }
                }
            }
        }
    });
});
</script>

<?php require_once VIEWS_PATH . '/layouts/footer.php'; ?>
