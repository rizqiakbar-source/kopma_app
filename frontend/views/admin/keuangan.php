<?php
/**
 * View Panel Manajemen Laporan Keuangan, Jurnal, dan Tutup Buku (Admin)
 * Proyek: KOPMA Multi-Unit Layanan (UKM Kopma Mandiri Polinela)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/backend/config/app.php';
require_once APP_PATH . '/middleware/auth_middleware.php';
require_once APP_PATH . '/models/KeuanganModel.php';
require_once APP_PATH . '/models/ProdukModel.php';

require_admin();

$currentUser = auth_user();
$keuanganModel = new KeuanganModel();
$produkModel = new ProdukModel();

// Handle POST Requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify_post();
    $action = $_POST['action'] ?? '';

    if ($action === 'catat_beban') {
        $res = $keuanganModel->catatBeban($_POST, (int)$currentUser['id']);
        set_flash($res['status'] ? 'success' : 'danger', $res['pesan']);
        header('Location: ' . BASE_URL . '/frontend/views/admin/keuangan.php?tab=beban');
        exit;
    }

    if ($action === 'tutup_buku') {
        $periodeId = (int)($_POST['periode_id'] ?? 0);
        $res = $keuanganModel->tutupBuku($periodeId, (int)$currentUser['id']);
        set_flash($res['status'] ? 'success' : 'danger', $res['pesan']);
        header('Location: ' . BASE_URL . '/frontend/views/admin/keuangan.php?tab=periode');
        exit;
    }
}

// Current Tab Selection
$tab = $_GET['tab'] ?? 'jurnal';
$pageTitle = 'Laporan Keuangan & Akuntansi';
$activePage = 'keuangan';

// Common Filter Dates
$tglMulai   = $_GET['tgl_mulai'] ?? date('Y-m-01');
$tglSelesai = $_GET['tgl_selesai'] ?? date('Y-m-d');
$sampaiTgl  = $_GET['sampai_tgl'] ?? date('Y-m-d');
$akunId     = (int)($_GET['akun_id'] ?? 0);
$cari       = trim($_GET['cari'] ?? '');
$sumber     = trim($_GET['sumber'] ?? '');

$accounts = $keuanganModel->getAccounts();
$units = $produkModel->getUnitUsaha();
$periodes = $keuanganModel->getPeriodeBuku();

// Data per Tab
if ($tab === 'jurnal') {
    $filterJurnal = [
        'tanggal_mulai'   => $tglMulai,
        'tanggal_selesai' => $tglSelesai,
        'sumber'          => $sumber,
        'cari'            => $cari
    ];
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = 25;
    $offset = ($page - 1) * $limit;
    $totalJurnal = $keuanganModel->countJurnalList($filterJurnal);
    $totalPages = max(1, (int)ceil($totalJurnal / $limit));
    $jurnalList = $keuanganModel->getJurnalList($filterJurnal, $limit, $offset);
} elseif ($tab === 'buku_besar') {
    if ($akunId === 0 && !empty($accounts)) {
        $akunId = (int)$accounts[0]['id'];
    }
    $bukuBesar = $akunId > 0 ? $keuanganModel->getBukuBesar($akunId, $tglMulai, $tglSelesai) : [];
} elseif ($tab === 'neraca_saldo') {
    $neracaSaldo = $keuanganModel->getNeracaSaldo($sampaiTgl);
} elseif ($tab === 'laba_rugi') {
    $labaRugi = $keuanganModel->getLaporanLabaRugi($tglMulai, $tglSelesai);
} elseif ($tab === 'neraca') {
    $neraca = $keuanganModel->getNeraca($sampaiTgl);
} elseif ($tab === 'beban') {
    $bebanList = $keuanganModel->getBebanList(50);
    $bebanAccounts = array_filter($accounts, fn($a) => str_starts_with($a['kode_akun'], '6-'));
    $kasAccounts = array_filter($accounts, fn($a) => in_array($a['kode_akun'], ['1-1010', '1-1020', '1-1030']));
}

include dirname(__DIR__) . '/layouts/header.php';
include dirname(__DIR__) . '/layouts/sidebar_admin.php';
?>

<div class="container-fluid px-3 px-md-4 py-4">
    <!-- FLASH MESSAGE -->
    <?php render_flash(); ?>

    <!-- HEADER TITLE & QUICK ACTIONS -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">
                <i class="bi bi-journal-bookmark-fill text-primary me-2"></i>Sistem Akuntansi & Laporan Keuangan
            </h4>
            <p class="text-muted small mb-0">
                Pembukuan double-entry otomatis Koperasi Mahasiswa "MANDIRI" Politeknik Negeri Lampung. Bebas sistem hutang/piutang/pinjaman.
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= BASE_URL ?>/frontend/views/admin/cetak_keuangan.php?tab=<?= htmlspecialchars($tab) ?>&tgl_mulai=<?= htmlspecialchars($tglMulai) ?>&tgl_selesai=<?= htmlspecialchars($tglSelesai) ?>&sampai_tgl=<?= htmlspecialchars($sampaiTgl) ?>&akun_id=<?= $akunId ?>" 
               target="_blank" class="btn btn-outline-secondary">
                <i class="bi bi-printer me-1"></i> Cetak Dokumen
            </a>
            <a href="<?= BASE_URL ?>/frontend/views/admin/ekspor_keuangan.php?tab=<?= htmlspecialchars($tab) ?>&tgl_mulai=<?= htmlspecialchars($tglMulai) ?>&tgl_selesai=<?= htmlspecialchars($tglSelesai) ?>&sampai_tgl=<?= htmlspecialchars($sampaiTgl) ?>&akun_id=<?= $akunId ?>" 
               class="btn btn-success">
                <i class="bi bi-file-earmark-excel me-1"></i> Ekspor CSV/Excel
            </a>
        </div>
    </div>

    <!-- NAVIGATION TABS -->
    <ul class="nav nav-pills nav-fill mb-4">
        <li class="nav-item">
            <a class="nav-link <?= ($tab === 'jurnal') ? 'active' : '' ?>" href="?tab=jurnal">
                <i class="bi bi-list-columns-reverse me-1"></i> Jurnal Umum
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= ($tab === 'buku_besar') ? 'active' : '' ?>" href="?tab=buku_besar">
                <i class="bi bi-book-half me-1"></i> Buku Besar
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= ($tab === 'neraca_saldo') ? 'active' : '' ?>" href="?tab=neraca_saldo">
                <i class="bi bi-calculator me-1"></i> Neraca Saldo
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= ($tab === 'laba_rugi') ? 'active' : '' ?>" href="?tab=laba_rugi">
                <i class="bi bi-graph-up-arrow me-1"></i> Laba Rugi
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= ($tab === 'neraca') ? 'active' : '' ?>" href="?tab=neraca">
                <i class="bi bi-scale me-1"></i> Neraca
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= ($tab === 'beban') ? 'active' : '' ?>" href="?tab=beban">
                <i class="bi bi-cash-coin me-1"></i> Beban Operasional
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= ($tab === 'periode') ? 'active' : '' ?>" href="?tab=periode">
                <i class="bi bi-lock-fill me-1"></i> Tutup Buku
            </a>
        </li>
    </ul>

    <!-- TAB 1: JURNAL UMUM -->
    <?php if ($tab === 'jurnal'): ?>
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                <form method="GET" class="row g-2 align-items-end mb-4">
                    <input type="hidden" name="tab" value="jurnal">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Tanggal Mulai</label>
                        <input aria-label="Tanggal Mulai" type="date" name="tgl_mulai" class="form-control form-control-sm" value="<?= htmlspecialchars($tglMulai) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Tanggal Selesai</label>
                        <input aria-label="Tanggal Selesai" type="date" name="tgl_selesai" class="form-control form-control-sm" value="<?= htmlspecialchars($tglSelesai) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Sumber Transaksi</label>
                        <select aria-label="Sumber Transaksi" name="sumber" class="form-select form-select-sm">
                            <option value="">-- Semua Sumber --</option>
                            <option value="Penjualan POS" <?= $sumber === 'Penjualan POS' ? 'selected' : '' ?>>Penjualan POS</option>
                            <option value="Pesanan Online" <?= $sumber === 'Pesanan Online' ? 'selected' : '' ?>>Pesanan Online</option>
                            <option value="Pengadaan Barang" <?= $sumber === 'Pengadaan Barang' ? 'selected' : '' ?>>Pengadaan Barang</option>
                            <option value="Beban Operasional" <?= $sumber === 'Beban Operasional' ? 'selected' : '' ?>>Beban Operasional</option>
                            <option value="Penyesuaian Stok" <?= $sumber === 'Penyesuaian Stok' ? 'selected' : '' ?>>Penyesuaian Stok</option>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm w-100">
                            <i class="bi bi-filter me-1"></i> Filter
                        </button>
                        <a href="?tab=jurnal" class="btn btn-light btn-sm">Reset</a>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-hover align-middle table-sm border">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 110px;">Tanggal</th>
                                <th style="width: 140px;">No. Jurnal</th>
                                <th style="width: 130px;">Sumber & Ref</th>
                                <th>Keterangan / Akun Rekening</th>
                                <th class="text-end" style="width: 130px;">Debit (Rp)</th>
                                <th class="text-end" style="width: 130px;">Kredit (Rp)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($jurnalList)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">
                                        <i class="bi bi-inbox fs-3 d-block mb-1"></i> Belum ada jurnal transaksi tercatat pada rentang waktu ini.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($jurnalList as $jrn): ?>
                                    <tr class="table-light border-top border-secondary-subtle">
                                        <td class="fw-semibold small"><?= htmlspecialchars($jrn['tanggal']) ?></td>
                                        <td>
                                            <span class="badge bg-secondary font-monospace"><?= htmlspecialchars($jrn['nomor_jurnal']) ?></span>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border"><?= htmlspecialchars($jrn['sumber_transaksi']) ?></span>
                                            <div class="small text-muted font-monospace"><?= htmlspecialchars($jrn['nomor_referensi']) ?></div>
                                        </td>
                                        <td colspan="3" class="fw-semibold">
                                            <?= htmlspecialchars($jrn['keterangan']) ?>
                                            <span class="text-muted fw-normal small ms-2">(Petugas: <?= htmlspecialchars($jrn['nama_pembuat'] ?? 'Sistem') ?>)</span>
                                        </td>
                                    </tr>
                                    <?php foreach ($jrn['details'] as $dtl): ?>
                                        <tr class="small">
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                            <td class="<?= $dtl['posisi'] === 'kredit' ? 'ps-4 text-muted' : 'ps-2' ?>">
                                                <span class="font-monospace text-primary fw-semibold me-1"><?= htmlspecialchars($dtl['kode_akun']) ?></span>
                                                <?= htmlspecialchars($dtl['nama_akun']) ?>
                                                <?php if (!empty($dtl['memo'])): ?>
                                                    <span class="text-muted fst-italic ms-1">(<?= htmlspecialchars($dtl['memo']) ?>)</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end font-monospace">
                                                <?= $dtl['posisi'] === 'debit' ? format_rupiah((float)$dtl['jumlah']) : '-' ?>
                                            </td>
                                            <td class="text-end font-monospace">
                                                <?= $dtl['posisi'] === 'kredit' ? format_rupiah((float)$dtl['jumlah']) : '-' ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- PAGINATION -->
                <?php if ($totalPages > 1): ?>
                    <nav class="mt-3">
                        <ul class="pagination pagination-sm justify-content-end mb-0">
                            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="?tab=jurnal&page=<?= $page - 1 ?>&tgl_mulai=<?= $tglMulai ?>&tgl_selesai=<?= $tglSelesai ?>&sumber=<?= $sumber ?>">«</a>
                            </li>
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                    <a class="page-link" href="?tab=jurnal&page=<?= $i ?>&tgl_mulai=<?= $tglMulai ?>&tgl_selesai=<?= $tglSelesai ?>&sumber=<?= $sumber ?>"><?= $i ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                                <a class="page-link" href="?tab=jurnal&page=<?= $page + 1 ?>&tgl_mulai=<?= $tglMulai ?>&tgl_selesai=<?= $tglSelesai ?>&sumber=<?= $sumber ?>">»</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- TAB 2: BUKU BESAR -->
    <?php if ($tab === 'buku_besar'): ?>
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                <form method="GET" class="row g-2 align-items-end mb-4">
                    <input type="hidden" name="tab" value="buku_besar">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Pilih Akun Rekening</label>
                        <select aria-label="Pilih Akun Rekening" name="akun_id" class="form-select form-select-sm" required>
                            <?php foreach ($accounts as $a): ?>
                                <option value="<?= $a['id'] ?>" <?= $akunId === (int)$a['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($a['kode_akun']) ?> - <?= htmlspecialchars($a['nama_akun']) ?> (<?= ucfirst($a['kategori_akun']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Tanggal Mulai</label>
                        <input aria-label="Tanggal Mulai" type="date" name="tgl_mulai" class="form-control form-control-sm" value="<?= htmlspecialchars($tglMulai) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Tanggal Selesai</label>
                        <input aria-label="Tanggal Selesai" type="date" name="tgl_selesai" class="form-control form-control-sm" value="<?= htmlspecialchars($tglSelesai) ?>">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary btn-sm w-100">
                            <i class="bi bi-search me-1"></i> Tampilkan
                        </button>
                    </div>
                </form>

                <?php if (!empty($bukuBesar)): ?>
                    <div class="alert alert-light border d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h5 class="mb-0 fw-bold text-primary">
                                <?= htmlspecialchars($bukuBesar['akun']['kode_akun']) ?> - <?= htmlspecialchars($bukuBesar['akun']['nama_akun']) ?>
                            </h5>
                            <small class="text-muted">
                                Kategori: <strong><?= ucfirst($bukuBesar['akun']['kategori_akun']) ?></strong> | 
                                Saldo Normal: <strong><?= ucfirst($bukuBesar['akun']['saldo_normal']) ?></strong>
                            </small>
                        </div>
                        <div class="text-end">
                            <div class="small text-muted">Saldo Awal per <?= htmlspecialchars($tglMulai) ?></div>
                            <span class="fs-6 fw-bold font-monospace"><?= format_rupiah((float)$bukuBesar['saldo_awal']) ?></span>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle table-sm">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 100px;">Tanggal</th>
                                    <th style="width: 140px;">No. Jurnal</th>
                                    <th style="width: 130px;">No. Referensi</th>
                                    <th>Keterangan</th>
                                    <th class="text-end" style="width: 130px;">Debit (Rp)</th>
                                    <th class="text-end" style="width: 130px;">Kredit (Rp)</th>
                                    <th class="text-end" style="width: 140px;">Saldo Akhir (Rp)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr class="table-light font-monospace small">
                                    <td colspan="4" class="text-center fst-italic">Saldo Awal Sebelum Periode</td>
                                    <td class="text-end">-</td>
                                    <td class="text-end">-</td>
                                    <td class="text-end fw-bold"><?= format_rupiah((float)$bukuBesar['saldo_awal']) ?></td>
                                </tr>
                                <?php if (empty($bukuBesar['mutasi'])): ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-3 text-muted">Tidak ada mutasi transaksi pada periode ini.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($bukuBesar['mutasi'] as $m): ?>
                                        <tr class="small">
                                            <td><?= htmlspecialchars($m['tanggal']) ?></td>
                                            <td class="font-monospace"><?= htmlspecialchars($m['nomor_jurnal']) ?></td>
                                            <td class="font-monospace text-muted"><?= htmlspecialchars($m['nomor_referensi']) ?></td>
                                            <td><?= htmlspecialchars($m['keterangan']) ?></td>
                                            <td class="text-end font-monospace"><?= $m['debit'] > 0 ? format_rupiah($m['debit']) : '-' ?></td>
                                            <td class="text-end font-monospace"><?= $m['kredit'] > 0 ? format_rupiah($m['kredit']) : '-' ?></td>
                                            <td class="text-end font-monospace fw-semibold"><?= format_rupiah($m['saldo_berjalan']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                            <tfoot class="table-light fw-bold font-monospace">
                                <tr>
                                    <td colspan="6" class="text-end">SALDO AKHIR PER <?= htmlspecialchars($tglSelesai) ?>:</td>
                                    <td class="text-end text-primary fs-6"><?= format_rupiah((float)$bukuBesar['saldo_akhir']) ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- TAB 3: NERACA SALDO -->
    <?php if ($tab === 'neraca_saldo'): ?>
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                <form method="GET" class="row g-2 align-items-end mb-4">
                    <input type="hidden" name="tab" value="neraca_saldo">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Posisi Saldo per Tanggal</label>
                        <input aria-label="Posisi Saldo per Tanggal" type="date" name="sampai_tgl" class="form-control form-control-sm" value="<?= htmlspecialchars($sampaiTgl) ?>">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary btn-sm w-100">
                            <i class="bi bi-filter me-1"></i> Tampilkan
                        </button>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <?php if ($neracaSaldo['is_balance']): ?>
                            <span class="badge bg-success fs-6 py-2 px-3">
                                <i class="bi bi-check-circle-fill me-1"></i> DEBIT = KREDIT (SEIMBANG)
                            </span>
                        <?php else: ?>
                            <span class="badge bg-danger fs-6 py-2 px-3">
                                <i class="bi bi-exclamation-triangle-fill me-1"></i> SELISIH (TIDAK SEIMBANG)
                            </span>
                        <?php endif; ?>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle table-sm">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 120px;">Kode Akun</th>
                                <th>Nama Akun Rekening</th>
                                <th style="width: 140px;">Kategori</th>
                                <th style="width: 120px;">Saldo Normal</th>
                                <th class="text-end" style="width: 150px;">Debit (Rp)</th>
                                <th class="text-end" style="width: 150px;">Kredit (Rp)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($neracaSaldo['items'] as $it): ?>
                                <tr class="small">
                                    <td class="font-monospace fw-semibold text-primary"><?= htmlspecialchars($it['kode_akun']) ?></td>
                                    <td><?= htmlspecialchars($it['nama_akun']) ?></td>
                                    <td><span class="badge bg-light text-dark border"><?= ucfirst($it['kategori_akun']) ?></span></td>
                                    <td class="text-muted"><?= ucfirst($it['saldo_normal']) ?></td>
                                    <td class="text-end font-monospace"><?= $it['debit'] > 0 ? format_rupiah($it['debit']) : '-' ?></td>
                                    <td class="text-end font-monospace"><?= $it['kredit'] > 0 ? format_rupiah($it['kredit']) : '-' ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-light fw-bold font-monospace">
                            <tr>
                                <td colspan="4" class="text-end">TOTAL KESELURUHAN:</td>
                                <td class="text-end text-primary"><?= format_rupiah($neracaSaldo['total_debit']) ?></td>
                                <td class="text-end text-primary"><?= format_rupiah($neracaSaldo['total_kredit']) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- TAB 4: LAPORAN LABA RUGI -->
    <?php if ($tab === 'laba_rugi'): ?>
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                <form method="GET" class="row g-2 align-items-end mb-4">
                    <input type="hidden" name="tab" value="laba_rugi">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Tanggal Mulai</label>
                        <input aria-label="Tanggal Mulai" type="date" name="tgl_mulai" class="form-control form-control-sm" value="<?= htmlspecialchars($tglMulai) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Tanggal Selesai</label>
                        <input aria-label="Tanggal Selesai" type="date" name="tgl_selesai" class="form-control form-control-sm" value="<?= htmlspecialchars($tglSelesai) ?>">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary btn-sm w-100">
                            <i class="bi bi-filter me-1"></i> Hitung
                        </button>
                    </div>
                </form>

                <div class="p-3 border rounded-3 bg-light mb-4">
                    <div class="text-center mb-3">
                        <h5 class="fw-bold mb-0">LAPORAN LABA RUGI KOMPREHENSIF</h5>
                        <p class="text-muted small mb-0">Koperasi Mahasiswa "MANDIRI" Politeknik Negeri Lampung</p>
                        <small class="text-secondary">Periode: <?= htmlspecialchars($tglMulai) ?> s/d <?= htmlspecialchars($tglSelesai) ?></small>
                    </div>

                    <table class="table table-sm table-borderless align-middle mb-0">
                        <!-- PENDAPATAN -->
                        <tr class="table-primary text-primary fw-bold">
                            <th colspan="2">1. PENDAPATAN OPERASIONAL & PENJUALAN</th>
                            <th class="text-end" style="width: 180px;">JUMLAH (RP)</th>
                        </tr>
                        <?php foreach ($labaRugi['pendapatan'] as $p): ?>
                            <tr>
                                <td style="width: 120px;" class="font-monospace ps-3"><?= htmlspecialchars($p['kode_akun']) ?></td>
                                <td><?= htmlspecialchars($p['nama_akun']) ?></td>
                                <td class="text-end font-monospace"><?= format_rupiah((float)$p['total']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="fw-bold border-top">
                            <td colspan="2" class="text-end">TOTAL PENDAPATAN:</td>
                            <td class="text-end text-success font-monospace"><?= format_rupiah($labaRugi['total_pendapatan']) ?></td>
                        </tr>

                        <!-- HPP -->
                        <tr class="table-secondary fw-bold">
                            <th colspan="2">2. HARGA POKOK PENJUALAN (HPP)</th>
                            <th class="text-end">JUMLAH (RP)</th>
                        </tr>
                        <?php foreach ($labaRugi['hpp'] as $h): ?>
                            <tr>
                                <td class="font-monospace ps-3"><?= htmlspecialchars($h['kode_akun']) ?></td>
                                <td><?= htmlspecialchars($h['nama_akun']) ?></td>
                                <td class="text-end font-monospace"><?= format_rupiah((float)$h['total']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="fw-bold border-top">
                            <td colspan="2" class="text-end">TOTAL HARGA POKOK PENJUALAN:</td>
                            <td class="text-end text-danger font-monospace">(<?= format_rupiah($labaRugi['total_hpp']) ?>)</td>
                        </tr>

                        <!-- LABA KOTOR -->
                        <tr class="table-info fw-bold fs-6 border-top border-bottom">
                            <td colspan="2">LABA KOTOR OPERASIONAL:</td>
                            <td class="text-end font-monospace text-primary"><?= format_rupiah($labaRugi['laba_kotor']) ?></td>
                        </tr>

                        <!-- BEBAN OPERASIONAL -->
                        <tr class="table-secondary fw-bold">
                            <th colspan="2">3. BEBAN OPERASIONAL KOPERASI</th>
                            <th class="text-end">JUMLAH (RP)</th>
                        </tr>
                        <?php foreach ($labaRugi['beban'] as $b): ?>
                            <tr>
                                <td class="font-monospace ps-3"><?= htmlspecialchars($b['kode_akun']) ?></td>
                                <td><?= htmlspecialchars($b['nama_akun']) ?></td>
                                <td class="text-end font-monospace"><?= format_rupiah((float)$b['total']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="fw-bold border-top">
                            <td colspan="2" class="text-end">TOTAL BEBAN OPERASIONAL:</td>
                            <td class="text-end text-danger font-monospace">(<?= format_rupiah($labaRugi['total_beban']) ?>)</td>
                        </tr>

                        <!-- LABA BERSIH -->
                        <tr class="table-success fw-bold fs-5 border-top border-2 border-dark">
                            <td colspan="2">SISA HASIL USAHA (LABA BERSIH BERJALAN):</td>
                            <td class="text-end font-monospace <?= $labaRugi['laba_bersih'] >= 0 ? 'text-success' : 'text-danger' ?>">
                                <?= format_rupiah($labaRugi['laba_bersih']) ?>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- TAB 5: LAPORAN NERACA -->
    <?php if ($tab === 'neraca'): ?>
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                <form method="GET" class="row g-2 align-items-end mb-4">
                    <input type="hidden" name="tab" value="neraca">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Posisi Neraca per Tanggal</label>
                        <input aria-label="Posisi Neraca per Tanggal" type="date" name="sampai_tgl" class="form-control form-control-sm" value="<?= htmlspecialchars($sampaiTgl) ?>">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary btn-sm w-100">
                            <i class="bi bi-filter me-1"></i> Tampilkan
                        </button>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <?php if ($neraca['is_balance']): ?>
                            <span class="badge bg-success fs-6 py-2 px-3">
                                <i class="bi bi-check-circle-fill me-1"></i> ASET = PASIVA (SEIMBANG)
                            </span>
                        <?php else: ?>
                            <span class="badge bg-danger fs-6 py-2 px-3">
                                <i class="bi bi-exclamation-triangle-fill me-1"></i> SELISIH (TIDAK SEIMBANG)
                            </span>
                        <?php endif; ?>
                    </div>
                </form>

                <div class="row g-4">
                    <!-- SISI KIRI: ASET / AKTIVA -->
                    <div class="col-lg-6">
                        <div class="card h-100">
                            <div class="card-header modal-header-kopma fw-semibold">
                                <i class="bi bi-wallet2 me-2 text-primary"></i> AKTIVA / ASET
                            </div>
                            <div class="card-body p-0">
                                <table class="table table-sm table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="width: 100px;">Kode</th>
                                            <th>Nama Akun</th>
                                            <th class="text-end" style="width: 140px;">Saldo (Rp)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($neraca['aset'] as $as): ?>
                                            <tr>
                                                <td class="font-monospace text-primary"><?= htmlspecialchars($as['kode_akun']) ?></td>
                                                <td><?= htmlspecialchars($as['nama_akun']) ?></td>
                                                <td class="text-end font-monospace"><?= format_rupiah((float)$as['total']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot class="table-primary fw-bold font-monospace">
                                        <tr>
                                            <td colspan="2">TOTAL ASET:</td>
                                            <td class="text-end fs-6"><?= format_rupiah($neraca['total_aset']) ?></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- SISI KANAN: PASIVA (KEWAJIBAN + EKUITAS) -->
                    <div class="col-lg-6">
                        <div class="card h-100 border">
                            <div class="card-header bg-secondary text-white fw-bold">
                                <i class="bi bi-bank me-1"></i> PASIVA (KEWAJIBAN & EKUITAS)
                            </div>
                            <div class="card-body p-0">
                                <table class="table table-sm table-hover mb-0">
                                    <thead class="table-light">
                                        <tr class="table-warning fw-bold">
                                            <th colspan="2">1. KEWAJIBAN LANCAR</th>
                                            <th class="text-end" style="width: 140px;">JUMLAH (RP)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($neraca['kewajiban'] as $kw): ?>
                                            <tr>
                                                <td style="width: 100px;" class="font-monospace"><?= htmlspecialchars($kw['kode_akun']) ?></td>
                                                <td><?= htmlspecialchars($kw['nama_akun']) ?></td>
                                                <td class="text-end font-monospace"><?= format_rupiah((float)$kw['total']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <tr class="fw-bold border-top">
                                            <td colspan="2" class="text-end small">Subtotal Kewajiban:</td>
                                            <td class="text-end font-monospace"><?= format_rupiah($neraca['total_kewajiban']) ?></td>
                                        </tr>
                                    </tbody>

                                    <thead class="table-light">
                                        <tr class="table-info fw-bold">
                                            <th colspan="2">2. EKUITAS / MODAL KOPERASI</th>
                                            <th class="text-end">JUMLAH (RP)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($neraca['ekuitas'] as $ek): ?>
                                            <tr>
                                                <td class="font-monospace"><?= htmlspecialchars($ek['kode_akun']) ?></td>
                                                <td><?= htmlspecialchars($ek['nama_akun']) ?></td>
                                                <td class="text-end font-monospace"><?= format_rupiah((float)$ek['total']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <tr>
                                            <td class="font-monospace text-success">3-3001</td>
                                            <td class="text-success fw-semibold">Sisa Hasil Usaha Tahun Berjalan</td>
                                            <td class="text-end font-monospace text-success fw-semibold"><?= format_rupiah($neraca['laba_berjalan']) ?></td>
                                        </tr>
                                        <tr class="fw-bold border-top">
                                            <td colspan="2" class="text-end small">Subtotal Ekuitas:</td>
                                            <td class="text-end font-monospace"><?= format_rupiah($neraca['total_ekuitas']) ?></td>
                                        </tr>
                                    </tbody>

                                    <tfoot class="table-secondary fw-bold font-monospace">
                                        <tr>
                                            <td colspan="2">TOTAL PASIVA (KEWAJIBAN + EKUITAS):</td>
                                            <td class="text-end fs-6"><?= format_rupiah($neraca['total_pasiva']) ?></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- TAB 6: BEBAN OPERASIONAL -->
    <?php if ($tab === 'beban'): ?>
        <div class="row g-4">
            <!-- FORM PENCATATAN BEBAN -->
            <div class="col-lg-4">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white py-3 border-bottom">
                        <h6 class="fw-bold mb-0">
                            <i class="bi bi-plus-circle text-primary me-1"></i> Catat Beban Operasional
                        </h6>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="catat_beban">

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Jenis Beban / Akun <span class="text-danger">*</span></label>
                                <select aria-label="Jenis Beban / Akun" name="akun_id" class="form-select form-select-sm" required>
                                    <option value="">-- Pilih Akun Beban --</option>
                                    <?php foreach ($bebanAccounts as $ba): ?>
                                        <option value="<?= $ba['id'] ?>">
                                            <?= htmlspecialchars($ba['kode_akun']) ?> - <?= htmlspecialchars($ba['nama_akun']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Dibayar Dari Kas / Rekening <span class="text-danger">*</span></label>
                                <select aria-label="Dibayar Dari Kas / Rekening" name="dibayar_dari_akun_id" class="form-select form-select-sm" required>
                                    <?php foreach ($kasAccounts as $ka): ?>
                                        <option value="<?= $ka['id'] ?>">
                                            <?= htmlspecialchars($ka['kode_akun']) ?> - <?= htmlspecialchars($ka['nama_akun']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Unit Usaha Terkait</label>
                                <select aria-label="Unit Usaha Terkait" name="unit_usaha_id" class="form-select form-select-sm">
                                    <option value="">-- Umum / Koperasi Mandiri Polinela --</option>
                                    <?php foreach ($units as $u): ?>
                                        <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['nama_unit']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Tanggal Beban <span class="text-danger">*</span></label>
                                <input aria-label="Tanggal Beban" type="date" name="tanggal" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Nominal Beban (Rp) <span class="text-danger">*</span></label>
                                <input aria-label="Nominal Beban (Rp)" type="number" name="jumlah" class="form-control form-control-sm" min="1000" step="500" placeholder="Contoh: 150000" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Keterangan / Keperluan <span class="text-danger">*</span></label>
                                <textarea aria-label="Keterangan / Keperluan" name="keterangan" class="form-control form-control-sm" rows="3" placeholder="Contoh: Pembelian toner printer fotokopi GSG" required></textarea>
                            </div>

                            <button type="submit" class="btn btn-primary btn-sm w-100">
                                <i class="bi bi-check-circle me-1"></i> Catat & Jurnal Otomatis
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- RIWAYAT BEBAN OPERASIONAL -->
            <div class="col-lg-8">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0">
                            <i class="bi bi-clock-history text-secondary me-1"></i> Daftar Beban Operasional Terkini
                        </h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle table-sm mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 100px;">Tanggal</th>
                                        <th style="width: 130px;">No. Beban</th>
                                        <th>Akun & Keterangan</th>
                                        <th style="width: 130px;">Unit</th>
                                        <th class="text-end" style="width: 130px;">Jumlah (Rp)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($bebanList)): ?>
                                        <tr>
                                            <td colspan="5" class="text-center py-4 text-muted">Belum ada catatan beban operasional.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($bebanList as $bb): ?>
                                            <tr>
                                                <td class="small"><?= htmlspecialchars($bb['tanggal']) ?></td>
                                                <td><span class="badge bg-light text-dark border font-monospace"><?= htmlspecialchars($bb['nomor_beban']) ?></span></td>
                                                <td>
                                                    <div class="fw-semibold small text-primary"><?= htmlspecialchars($bb['kode_akun']) ?> - <?= htmlspecialchars($bb['nama_beban']) ?></div>
                                                    <div class="small text-muted"><?= htmlspecialchars($bb['keterangan']) ?></div>
                                                    <div class="small text-secondary fst-italic">Sumber: <?= htmlspecialchars($bb['nama_kas']) ?></div>
                                                </td>
                                                <td class="small text-muted"><?= htmlspecialchars($bb['nama_unit'] ?? 'Umum') ?></td>
                                                <td class="text-end font-monospace fw-semibold text-danger"><?= format_rupiah((float)$bb['jumlah']) ?></td>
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
    <?php endif; ?>

    <!-- TAB 7: PERIODE & TUTUP BUKU -->
    <?php if ($tab === 'periode'): ?>
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h6 class="fw-bold mb-0">
                    <i class="bi bi-lock-fill text-warning me-1"></i> Manajemen Periode Buku & Tutup Buku Tahunan
                </h6>
            </div>
            <div class="card-body">
                <div class="alert alert-info border-0 shadow-sm d-flex align-items-center mb-4">
                    <i class="bi bi-info-circle-fill fs-3 me-3"></i>
                    <div>
                        <strong>Ketentuan Tutup Buku Periode:</strong>
                        <p class="mb-0 small">
                            Setelah periode buku ditutup, seluruh transaksi keuangan, penjualan, dan mutasi pada periode tersebut akan 
                            <strong>dikunci permanen</strong> demi integritas laporan audit. Sistem akan secara otomatis menginisialisasi 
                            periode buku baru untuk tahun berikutnya.
                        </p>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Kode Periode</th>
                                <th>Nama Periode</th>
                                <th>Tanggal Mulai</th>
                                <th>Tanggal Selesai</th>
                                <th>Status Periode</th>
                                <th>Tanggal Tutup</th>
                                <th class="text-center" style="width: 150px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($periodes as $prd): ?>
                                <tr>
                                    <td class="font-monospace fw-semibold"><?= htmlspecialchars($prd['kode_periode']) ?></td>
                                    <td><?= htmlspecialchars($prd['nama_periode']) ?></td>
                                    <td><?= htmlspecialchars($prd['tanggal_mulai']) ?></td>
                                    <td><?= htmlspecialchars($prd['tanggal_selesai']) ?></td>
                                    <td>
                                        <?php if ((int)$prd['is_ditutup'] === 1): ?>
                                            <span class="badge bg-secondary">
                                                <i class="bi bi-lock-fill me-1"></i> DITUTUP / TERKUNCI
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-success">
                                                <i class="bi bi-unlock-fill me-1"></i> AKTIF BERJALAN
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small text-muted"><?= htmlspecialchars($prd['tanggal_tutup'] ?? '-') ?></td>
                                    <td class="text-center">
                                        <?php if ((int)$prd['is_ditutup'] === 0): ?>
                                            <form method="POST" onsubmit="return confirm('PERINGATAN AUDIT: Apakah Anda yakin ingin melakukan Tutup Buku untuk periode <?= htmlspecialchars($prd['nama_periode']) ?>? Semua transaksi periode ini akan dikunci!');">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="tutup_buku">
                                                <input type="hidden" name="periode_id" value="<?= $prd['id'] ?>">
                                                <button type="submit" class="btn btn-danger btn-sm">
                                                    <i class="bi bi-lock me-1"></i> Tutup Buku
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-muted small"><i class="bi bi-check2-all"></i> Terkunci</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
include dirname(__DIR__) . '/layouts/footer.php';
?>