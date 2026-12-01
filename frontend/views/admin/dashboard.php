<?php
/**
 * Dashboard Administrator (Data Nyata Database + Grafik Chart.js)
 * Proyek: KOPMA Multi-Unit Layanan
 */

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/backend/config/app.php';
require_once APP_PATH . '/models/DashboardModel.php';

// Pastikan hanya role Admin yang dapat mengakses
require_admin();

$pageTitle = 'Dashboard Administrator';
$activePage = 'dashboard';
$user = auth_user();

$dashboardModel = new DashboardModel();
$stats = $dashboardModel->getAdminStats();
$chart7Days = $dashboardModel->getSalesChartLast7Days();
$payComp = $dashboardModel->getPaymentMethodComposition();
$salesByUnit = $dashboardModel->getSalesByUnitUsaha();
$recentTrx = $dashboardModel->getRecentTransactions(5);
$criticalStock = $dashboardModel->getCriticalStockList(5);
$auditLogs = $dashboardModel->getRecentAuditLogs(5);

require_once VIEWS_PATH . '/layouts/header.php';
require_once VIEWS_PATH . '/layouts/sidebar_admin.php';
?>

<!-- HEADER DASHBOARD ADMIN -->
<div class="row mb-4">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h4 class="fw-semibold mb-1">Dashboard Administrator</h4>
                <p class="text-muted small mb-0">Ringkasan performa penjualan POS, pergerakan stok, pesanan anggota, dan laporan keuangan koperasi.</p>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge badge-soft-primary px-3 py-2">
                    <i class="bi bi-calendar3 me-1"></i> <?= date('d F Y') ?>
                </span>
                <a href="<?= BASE_URL ?>/frontend/views/admin/pos.php" class="btn btn-primary btn-sm">
                    <i class="bi bi-cart4 me-1"></i> Buka Kasir / POS
                </a>
            </div>
        </div>
    </div>
</div>

<!-- ALERT STATUS OPERASIONAL SHIFT KASIR & PENDING ACTION -->
<?php if (!empty($stats['shift_aktif'])): ?>
<div class="card mb-4">
    <div class="card-body py-3 px-4 d-flex align-items-center justify-content-between flex-wrap gap-3">
        <div class="d-flex align-items-center gap-3">
            <span class="badge badge-soft-success">Shift Aktif</span>
            <div>
                <div class="fw-semibold text-body">
                    <?= htmlspecialchars($stats['shift_aktif']['nomor_shift']) ?> &bull; <?= htmlspecialchars($stats['shift_aktif']['nama_unit']) ?>
                </div>
                <div class="small text-muted tabular-nums">
                    Kasir: <?= htmlspecialchars($stats['shift_aktif']['kasir_nama']) ?> &bull; Dibuka <?= format_tanggal($stats['shift_aktif']['waktu_buka']) ?> &bull; Kas Awal <?= format_rupiah($stats['shift_aktif']['saldo_awal_kas']) ?>
                </div>
            </div>
        </div>
        <a href="<?= BASE_URL ?>/frontend/views/admin/pos.php" class="btn btn-outline-secondary btn-sm">
            Buka Mesin POS &rarr;
        </a>
    </div>
</div>
<?php endif; ?>

<!-- KARTU METRIK UTAMA REAL DATA -->
<div class="row g-4 mb-4">
    <?= render_stat_card([
        'label'           => 'Omzet Bulan Ini',
        'value'           => format_rupiah($stats['omzet_bulan_ini']),
        'icon'            => 'bi-cash-stack',
        'meta_left'       => format_angka($stats['total_transaksi_bulan_ini']) . ' Transaksi',
        'meta_right_html' => '<span class="text-success fw-medium tabular-nums">Laba ' . htmlspecialchars(format_rupiah($stats['laba_kotor_bulan_ini'])) . '</span>',
    ]) ?>

    <?= render_stat_card([
        'label'           => 'Omzet Hari Ini',
        'value'           => format_rupiah($stats['omzet_hari_ini']),
        'icon'            => 'bi-shop',
        'meta_left'       => 'Penjualan Kasir Unit',
        'meta_right_html' => '<a href="' . htmlspecialchars(BASE_URL . '/frontend/views/admin/transaksi.php?tab=pesanan') . '" class="badge badge-soft-success text-decoration-none tabular-nums">' . (int)$stats['pesanan_menunggu'] . ' Pesanan &rarr;</a>',
    ]) ?>

    <?= render_stat_card([
        'label'           => 'Anggota Aktif',
        'value'           => format_angka($stats['total_anggota']) . ' Mahasiswa',
        'icon'            => 'bi-people',
        'meta_left'       => 'KTA Digital Terbit',
        'meta_right_html' => '<a href="' . htmlspecialchars(BASE_URL . '/frontend/views/admin/anggota.php') . '" class="text-decoration-none fw-medium">Kelola &rarr;</a>',
    ]) ?>

    <?= render_stat_card([
        'label'           => 'Stok Kritis',
        'value'           => format_angka($stats['total_stok_kritis']) . ' Item',
        'value_class'     => ((int)$stats['total_stok_kritis'] > 0) ? 'text-warning-emphasis' : 'text-success',
        'icon'            => 'bi-exclamation-triangle',
        'meta_left'       => 'Dari ' . format_angka($stats['total_produk']) . ' produk',
        'meta_right_html' => ((int)$stats['total_stok_kritis'] > 0)
            ? '<span class="badge badge-soft-warning">Perlu Restock</span>'
            : '<span class="badge badge-soft-success">Aman</span>',
    ]) ?>
</div>

<!-- BARIS GRAFIK STATISTIK (CHART.JS) -->
<div class="row g-4 mb-4">
    <!-- GRAFIK 1: Tren Penjualan 7 Hari Terakhir -->
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="mb-0 fw-semibold">Tren Penjualan 7 Hari Terakhir</h6>
                    <small class="text-muted fw-normal">Fluktuasi pendapatan omzet bersih harian</small>
                </div>
                <span class="badge badge-soft-primary px-2 py-1">
                    7 Hari Terakhir
                </span>
            </div>
            <div class="card-body">
                <div class="chart-host" style="height: 290px;">
                    <?= render_chart_skeleton('bar', [38, 62, 48, 76, 54, 88, 70]) ?>
                    <canvas id="chartPenjualan7Hari"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- GRAFIK 2: Metode Pembayaran Penjualan -->
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">
                <h6 class="mb-0 fw-semibold">Metode Pembayaran POS</h6>
                <small class="text-muted fw-normal">Proporsi Tunai vs Transfer / QRIS</small>
            </div>
            <div class="card-body d-flex flex-column align-items-center justify-content-center">
                <div class="chart-host" style="height: 210px; width: 100%;">
                    <?= render_chart_skeleton('doughnut') ?>
                    <canvas id="chartKomposisiBayar"></canvas>
                </div>
                <div class="w-100 mt-4 pt-3 border-top small">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted"><i class="bi bi-circle-fill me-2" style="color: #0b132b;"></i>Tunai (Cash)</span>
                        <strong class="tabular-nums text-body"><?= format_rupiah($payComp['tunai']) ?></strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted"><i class="bi bi-circle-fill me-2" style="color: #047857;"></i>Transfer / QRIS</span>
                        <strong class="tabular-nums text-body"><?= format_rupiah($payComp['qris']) ?></strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- BARIS KEDUA: UNIT USAHA, TRANSAKSI TERAKHIR, & STOK KRITIS -->
<div class="row g-4 mb-4">
    <!-- GRAFIK 3: Distribusi Penjualan per Unit Usaha -->
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header">
                <h6 class="mb-0 fw-semibold">Kontribusi Omzet per Unit Usaha</h6>
                <small class="text-muted fw-normal">Performa Multi-Unit (Mart, Percetakan, Merch, Kantin)</small>
            </div>
            <div class="card-body">
                <div class="chart-host" style="height: 240px;">
                    <?= render_chart_skeleton('bar', [72, 46, 60, 84]) ?>
                    <canvas id="chartUnitUsaha"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- TABEL 1: 5 Transaksi Terakhir -->
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="mb-0 fw-semibold">Transaksi Penjualan Terakhir</h6>
                    <small class="text-muted fw-normal">Data transaksi langsung dari kasir POS</small>
                </div>
                <a href="<?= BASE_URL ?>/frontend/views/admin/transaksi.php" class="btn btn-outline-secondary btn-sm">
                    Lihat Semua
                </a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>No. Transaksi</th>
                                <th>Unit Usaha</th>
                                <th>Pembeli</th>
                                <th>Total Akhir</th>
                                <th>Metode</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            <?php if (empty($recentTrx)): ?>
                            <tr>
                                <td colspan="6" class="p-0 border-0">
                                    <?= render_empty_state([
                                        'icon'      => 'bi-receipt',
                                        'title'     => 'Belum ada transaksi POS',
                                        'desc'      => 'Transaksi penjualan kasir yang selesai akan tampil di sini secara otomatis.',
                                        'compact'   => true,
                                        'cta_label' => 'Buka Kasir POS',
                                        'cta_href'  => BASE_URL . '/frontend/views/admin/pos.php',
                                    ]) ?>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($recentTrx as $trx): ?>
                            <tr>
                                <td>
                                    <span class="fw-medium text-body font-monospace"><?= htmlspecialchars($trx['nomor_transaksi']) ?></span>
                                    <div class="text-muted small"><?= format_tanggal($trx['tanggal_transaksi'], true) ?></div>
                                </td>
                                <td class="text-body-secondary">
                                    <?= htmlspecialchars($trx['nama_unit']) ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($trx['nama_anggota'] ?? 'Umum (Non-Anggota)') ?>
                                </td>
                                <td class="fw-semibold text-body tabular-nums">
                                    <?= format_rupiah($trx['total_akhir']) ?>
                                </td>
                                <td>
                                    <span class="badge badge-soft-primary">
                                        <?= strtoupper(str_replace('_', ' ', $trx['metode_pembayaran'] ?? 'TUNAI')) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($trx['status_transaksi'] === 'selesai'): ?>
                                        <span class="badge badge-soft-success">Selesai</span>
                                    <?php else: ?>
                                        <span class="badge badge-soft-danger">Dibatalkan</span>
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
</div>

<!-- BARIS KETIGA: DAFTAR STOK KRITIS & LOG AKTIVITAS -->
<div class="row g-4">
    <!-- TABEL 2: Produk Stok Kritis -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="mb-0 fw-semibold">Peringatan Stok Kritis</h6>
                    <small class="text-muted fw-normal">Daftar produk yang stoknya menyentuh batas minimum</small>
                </div>
                <a href="<?= BASE_URL ?>/frontend/views/admin/pengadaan.php" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i> Buat PO
                </a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th>Unit Usaha</th>
                                <th class="text-center">Sisa Stok</th>
                                <th class="text-center">Batas Min</th>
                                <th class="text-center">Defisit</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($criticalStock)): ?>
                            <tr>
                                <td colspan="5" class="p-0 border-0">
                                    <?= render_empty_state([
                                        'icon'       => 'bi-check2-circle',
                                        'icon_class' => 'text-success',
                                        'title'      => 'Seluruh stok dalam kondisi aman',
                                        'desc'       => 'Tidak ada produk yang menyentuh atau berada di bawah batas stok minimum.',
                                        'compact'    => true,
                                        'cta_label'  => 'Kelola Stok Unit',
                                        'cta_href'   => BASE_URL . '/frontend/views/admin/stok.php',
                                    ]) ?>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($criticalStock as $cs): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold text-wrap-anywhere"><?= htmlspecialchars($cs['nama_produk']) ?></div>
                                    <div class="text-muted small text-wrap-anywhere"><?= htmlspecialchars($cs['kode_produk']) ?> | <?= htmlspecialchars($cs['nama_kategori']) ?></div>
                                </td>
                                <td><?= htmlspecialchars($cs['nama_unit']) ?></td>
                                <td class="text-center">
                                    <span class="badge badge-soft-danger tabular-nums px-2"><?= $cs['stok_saat_ini'] ?> <?= $cs['satuan'] ?></span>
                                </td>
                                <td class="text-center text-muted"><?= $cs['stok_minimum'] ?> <?= $cs['satuan'] ?></td>
                                <td class="text-center fw-bold text-danger">
                                    -<?= $cs['defisit_stok'] ?>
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

    <!-- LOG AKTIVITAS AUDIT -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="mb-0 fw-semibold">Riwayat Aktivitas Sistem</h6>
                    <small class="text-muted fw-normal">Catatan perubahan data dan transaksi operasional</small>
                </div>
                <a href="<?= BASE_URL ?>/frontend/views/admin/audit.php" class="btn btn-outline-secondary btn-sm">
                    Lihat Log
                </a>
            </div>
            <div class="card-body">
                <ul class="list-group list-group-flush small">
                    <?php if (empty($auditLogs)): ?>
                        <li class="list-group-item border-0 p-0">
                            <?= render_empty_state([
                                'icon'      => 'bi-shield-check',
                                'title'     => 'Belum ada aktivitas tercatat',
                                'desc'      => 'Perubahan data produk, stok, dan pengaturan sistem akan terekam di sini.',
                                'compact'   => true,
                                'cta_label' => 'Buka Log Audit',
                                'cta_href'  => BASE_URL . '/frontend/views/admin/audit.php',
                            ]) ?>
                        </li>
                    <?php else: ?>
                    <?php foreach ($auditLogs as $log): ?>
                    <li class="list-group-item px-0 py-2 d-flex flex-wrap justify-content-between align-items-start gap-2">
                        <div class="min-w-0 flex-grow-1 text-wrap-anywhere">
                            <span class="badge badge-soft-primary me-1 font-monospace">
                                <?= htmlspecialchars($log['tipe_aktivitas']) ?>
                            </span>
                            <span class="fw-semibold"><?= htmlspecialchars($log['username'] ?? 'Sistem') ?></span>
                            <span class="text-muted">pada modul</span> <code><?= htmlspecialchars($log['modul']) ?></code>
                            <?php if (!empty($log['data_id'])): ?>
                                <span class="badge badge-soft-primary">#<?= htmlspecialchars($log['data_id']) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="text-muted small flex-shrink-0">
                            <?= format_tanggal($log['created_at'], true) ?>
                        </div>
                    </li>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- INISIALISASI GRAFIK CHART.JS -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    initKopmaChart('chartPenjualan7Hari', {
        type: 'line',
        data: {
            labels: <?= json_encode($chart7Days['labels']) ?>,
            datasets: [{
                label: 'Pendapatan Omzet (Rp)',
                data: <?= json_encode($chart7Days['omzet']) ?>,
                borderColor: KOPMA_THEME.ACCENT,
                backgroundColor: KOPMA_THEME.ACCENT_FILL,
                borderWidth: 2,
                fill: true,
                tension: 0.35,
                pointBackgroundColor: KOPMA_THEME.ACCENT,
                pointBorderColor: '#ffffff',
                pointBorderWidth: 2,
                pointRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (ctx) => 'Omzet: ' + formatRupiah(ctx.raw)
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

    initKopmaChart('chartKomposisiBayar', {
        type: 'doughnut',
        data: {
            labels: ['Tunai (Cash)', 'Transfer / QRIS'],
            datasets: [{
                data: [<?= (float)$payComp['tunai'] ?>, <?= (float)$payComp['qris'] ?>],
                backgroundColor: KOPMA_THEME.DOUGHNUT_PALETTE,
                borderWidth: 0,
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (ctx) => ctx.label + ': ' + formatRupiah(ctx.raw)
                    }
                }
            },
            cutout: '68%'
        }
    });

    initKopmaChart('chartUnitUsaha', {
        type: 'bar',
        data: {
            labels: <?= json_encode($salesByUnit['labels']) ?>,
            datasets: [{
                label: 'Omzet',
                data: <?= json_encode($salesByUnit['data']) ?>,
                backgroundColor: KOPMA_THEME.CHART_PALETTE,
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
                        label: (ctx) => 'Total: ' + formatRupiah(ctx.raw)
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
