<?php
/**
 * Panel Manajemen Stok, Kartu Stok & Stok Opname KOPMA Mandiri Polinela
 * Proyek: KOPMA Multi-Unit Layanan
 */

require_once dirname(__DIR__, 3) . '/backend/config/app.php';
require_once APP_PATH . '/models/InventarisModel.php';
require_once APP_PATH . '/models/ProdukModel.php';

require_admin();

$pageTitle = 'Stok & Inventaris';
$activePage = 'stok';
$currentUser = auth_user();
$adminId = (int)$currentUser['id'];

$inventarisModel = new InventarisModel();
$produkModel = new ProdukModel();

// Handle Form Submissions (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'proses_opname') {
        $produkId  = (int)($_POST['produk_id'] ?? 0);
        $unitId    = (int)($_POST['unit_usaha_id'] ?? 0);
        $stokFisik = (int)($_POST['stok_fisik'] ?? 0);
        $alasan    = trim($_POST['alasan'] ?? 'Pengecekan rutin stok fisik akhir periode');

        $res = $inventarisModel->recordStokOpname($produkId, $unitId, $stokFisik, $alasan, $adminId);
        set_flash($res['status'] ? 'success' : 'danger', $res['pesan']);
        header('Location: ' . BASE_URL . '/frontend/views/admin/stok.php?tab=opname');
        exit;
    }
}

$tab = $_GET['tab'] ?? 'stok';
$unitFilter = (int)($_GET['unit_id'] ?? 0);
$catFilter  = (int)($_GET['kategori_id'] ?? 0);
$cari       = trim($_GET['cari'] ?? '');

$units = $produkModel->getUnitUsahaList();
$categories = $produkModel->getCategories();
$stokList = $inventarisModel->getStokList($unitFilter, $cari, $catFilter);

// Total nilai persediaan
$totalNilaiPersediaan = 0.00;
$totalDefisitKritis = 0;
foreach ($stokList as $stk) {
    $totalNilaiPersediaan += (float)$stk['total_nilai_persediaan'];
    if ($stk['status_stok'] === 'kritis' || $stk['status_stok'] === 'habis') {
        $totalDefisitKritis++;
    }
}

// Data Kartu Stok (jika ada produk yang dipilih)
$selectedProdukId = (int)($_GET['produk_id'] ?? ($stokList[0]['produk_id'] ?? 0));
$selectedUnitId = (int)($_GET['unit_kartu_id'] ?? 0);
$kartuStokList = [];
if ($selectedProdukId > 0) {
    $kartuStokList = $inventarisModel->getKartuStok($selectedProdukId, $selectedUnitId, 50);
}

// Riwayat Opname
$riwayatOpname = $inventarisModel->getRiwayatOpname(30);

require_once VIEWS_PATH . '/layouts/header.php';
require_once VIEWS_PATH . '/layouts/sidebar_admin.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Manajemen Stok & Kartu Inventaris</h4>
        <p class="text-muted small mb-0">Pemantauan persediaan real-time, audit kartu stok mutasi, dan verifikasi stok opname fisik.</p>
    </div>
    <button type="button" class="btn btn-warning btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#modalInputOpname">
        <i class="bi bi-clipboard-check me-1"></i> Form Stok Opname Fisik
    </button>
</div>

<!-- KARTU METRIK RINGKASAN STOK -->
<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card card-stat h-100">
            <div class="card-body">
                <span class="small text-muted fw-medium">Total Nilai Aset Persediaan</span>
                <h4 class="fw-semibold my-1 text-body tabular-nums"><?= format_rupiah($totalNilaiPersediaan) ?></h4>
                <small class="text-muted">Akumulasi HPP barang di seluruh unit</small>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-stat h-100">
            <div class="card-body">
                <span class="small text-muted fw-medium">Peringatan Stok Kritis / Habis</span>
                <h4 class="fw-semibold text-warning-emphasis my-1 tabular-nums"><?= $totalDefisitKritis ?> Item</h4>
                <small class="text-muted">Perlu restock pengadaan segera</small>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-stat h-100">
            <div class="card-body">
                <span class="small text-muted fw-medium">Sebaran Gerai Unit Usaha</span>
                <h4 class="fw-semibold text-success my-1 tabular-nums"><?= count($units) ?> Unit Aktif</h4>
                <small class="text-muted">Kopma Mart, Print GSG, Konveksi, Kantin PMW</small>
            </div>
        </div>
    </div>
</div>

<!-- NAV TABS -->
<ul class="nav nav-pills mb-4">
    <li class="nav-item">
        <a class="nav-link <?= ($tab === 'stok') ? 'active' : '' ?>" href="<?= BASE_URL ?>/frontend/views/admin/stok.php?tab=stok">
            <i class="bi bi-boxes me-1"></i> Persediaan Multi-Unit (<?= count($stokList) ?> Baris)
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= ($tab === 'kartu') ? 'active' : '' ?>" href="<?= BASE_URL ?>/frontend/views/admin/stok.php?tab=kartu">
            <i class="bi bi-journal-text me-1"></i> Kartu Stok Mutasi Riil
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= ($tab === 'opname') ? 'active' : '' ?>" href="<?= BASE_URL ?>/frontend/views/admin/stok.php?tab=opname">
            <i class="bi bi-clipboard2-check me-1"></i> Riwayat Stok Opname (<?= count($riwayatOpname) ?>)
        </a>
    </li>
</ul>

<?php if ($tab === 'stok'): ?>
    <!-- TAB 1: PERSEDIAAN MULTI-UNIT -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body p-3">
            <form method="GET" action="<?= BASE_URL ?>/frontend/views/admin/stok.php" class="row g-2">
                <input type="hidden" name="tab" value="stok">
                <div class="col-md-4">
                    <input aria-label="Cari nama atau kode produk..." type="text" name="cari" class="form-control form-control-sm" placeholder="Cari nama atau kode produk..." value="<?= htmlspecialchars($cari) ?>">
                </div>
                <div class="col-md-3">
                    <select aria-label="Unit Id" name="unit_id" class="form-select form-select-sm">
                        <option value="">-- Semua Unit Usaha --</option>
                        <?php foreach ($units as $u): ?>
                            <option value="<?= $u['id'] ?>" <?= ($unitFilter == $u['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($u['nama_unit']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <select aria-label="Kategori Id" name="kategori_id" class="form-select form-select-sm">
                        <option value="">-- Semua Kategori --</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= ($catFilter == $c['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['nama_kategori']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-primary btn-sm w-100">Filter</button>
                    <a href="<?= BASE_URL ?>/frontend/views/admin/stok.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small">
                    <tr>
                        <th class="ps-3">Unit Usaha</th>
                        <th>Kode & Produk</th>
                        <th>Kategori</th>
                        <th class="text-end">HPP Satuan</th>
                        <th class="text-center">Jumlah Stok</th>
                        <th class="text-center">Stok Min</th>
                        <th class="text-end">Nilai Persediaan</th>
                        <th class="text-center">Status</th>
                        <th class="text-center pe-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="small">
                    <?php if (empty($stokList)): ?>
                        <tr><td colspan="9" class="text-center py-4 text-muted">Tidak ada data persediaan sesuai filter.</td></tr>
                    <?php else: ?>
                        <?php foreach ($stokList as $stk): ?>
                            <tr>
                                <td class="ps-3">
                                    <span class="badge bg-light text-navy border font-monospace"><?= htmlspecialchars($stk['kode_unit']) ?></span>
                                    <small class="d-block text-muted" style="font-size: 0.72rem;"><?= htmlspecialchars($stk['nama_unit']) ?></small>
                                </td>
                                <td>
                                    <span class="fw-bold text-dark d-block"><?= htmlspecialchars($stk['nama_produk']) ?></span>
                                    <span class="font-monospace text-muted" style="font-size: 0.75rem;"><?= htmlspecialchars($stk['kode_produk']) ?> &bull; <?= htmlspecialchars($stk['satuan']) ?></span>
                                </td>
                                <td><span class="badge bg-light text-secondary border"><?= htmlspecialchars($stk['nama_kategori'] ?? '-') ?></span></td>
                                <td class="text-end font-monospace text-muted"><?= format_rupiah($stk['harga_beli']) ?></td>
                                <td class="text-center font-monospace fs-6 fw-bold">
                                    <?= number_format((float)$stk['jumlah_stok']) ?>
                                </td>
                                <td class="text-center font-monospace text-muted"><?= (int)$stk['stok_minimum'] ?></td>
                                <td class="text-end font-monospace fw-semibold text-primary">
                                    <?= format_rupiah($stk['total_nilai_persediaan']) ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($stk['status_stok'] === 'habis'): ?>
                                        <span class="badge bg-danger">Habis</span>
                                    <?php elseif ($stk['status_stok'] === 'kritis'): ?>
                                        <span class="badge bg-warning text-dark"><i class="bi bi-exclamation-triangle me-1"></i>Kritis</span>
                                    <?php else: ?>
                                        <span class="badge bg-success-subtle text-success border border-success">Aman</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center pe-3">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?= BASE_URL ?>/frontend/views/admin/stok.php?tab=kartu&produk_id=<?= $stk['produk_id'] ?>&unit_kartu_id=<?= $stk['unit_id'] ?>" class="btn btn-outline-primary btn-sm" title="Lihat Kartu Stok">
                                            <i class="bi bi-journal-text me-1"></i> Kartu
                                        </a>
                                        <button type="button" class="btn btn-outline-warning btn-sm" title="Opname Cepat" onclick='isiModalOpname(<?= $stk['produk_id'] ?>, <?= $stk['unit_id'] ?>, <?= $stk['jumlah_stok'] ?>, "<?= htmlspecialchars($stk['nama_produk']) ?>", "<?= htmlspecialchars($stk['nama_unit']) ?>")'>
                                            <i class="bi bi-clipboard-check"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php elseif ($tab === 'kartu'): ?>
    <!-- TAB 2: KARTU STOK MUTASI RIIL -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <form method="GET" action="<?= BASE_URL ?>/frontend/views/admin/stok.php" class="row g-2 align-items-center">
                <input type="hidden" name="tab" value="kartu">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold mb-1">Pilih Produk:</label>
                    <select aria-label="Pilih Produk:" name="produk_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <?php foreach ($stokList as $stk): ?>
                            <option value="<?= $stk['produk_id'] ?>" <?= ($selectedProdukId == $stk['produk_id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($stk['nama_produk']) ?> (<?= htmlspecialchars($stk['kode_produk']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Filter Unit Usaha:</label>
                    <select aria-label="Filter Unit Usaha:" name="unit_kartu_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">-- Semua Unit Usaha --</option>
                        <?php foreach ($units as $u): ?>
                            <option value="<?= $u['id'] ?>" <?= ($selectedUnitId == $u['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($u['nama_unit']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 text-end mt-auto">
                    <button type="submit" class="btn btn-primary btn-sm w-100">Buka Kartu</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0">Buku Mutasi Kartu Stok (Double-Entry Verification)</h6>
            <small class="text-muted">Menampilkan 50 mutasi historis terakhir</small>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small">
                    <tr>
                        <th class="ps-3">Waktu Mutasi</th>
                        <th>Unit Usaha</th>
                        <th>No. Referensi</th>
                        <th class="text-center">Tipe Mutasi</th>
                        <th class="text-end">Stok Awal</th>
                        <th class="text-end">Perubahan</th>
                        <th class="text-end">Stok Akhir</th>
                        <th class="text-end">HPP Satuan</th>
                        <th>Keterangan / Transaksi</th>
                        <th class="pe-3">Petugas</th>
                    </tr>
                </thead>
                <tbody class="small font-monospace">
                    <?php if (empty($kartuStokList)): ?>
                        <tr><td colspan="10" class="text-center py-4 text-muted font-sans-serif">Belum ada mutasi historis kartu stok untuk produk ini.</td></tr>
                    <?php else: ?>
                        <?php foreach ($kartuStokList as $ks): ?>
                            <tr>
                                <td class="ps-3 text-muted"><?= date('d/m/Y H:i', strtotime($ks['tanggal'])) ?></td>
                                <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($ks['nama_unit']) ?></span></td>
                                <td class="fw-bold text-primary"><?= htmlspecialchars($ks['nomor_referensi']) ?></td>
                                <td class="text-center">
                                    <?php if ($ks['tipe_mutasi'] === 'masuk'): ?>
                                        <span class="badge bg-success-subtle text-success border border-success">MASUK (+)</span>
                                    <?php elseif ($ks['tipe_mutasi'] === 'keluar'): ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger">KELUAR (-)</span>
                                    <?php else: ?>
                                        <span class="badge bg-info-subtle text-info border border-info">OPNAME (&plusmn;)</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-muted"><?= (int)$ks['stok_awal'] ?></td>
                                <td class="text-end fw-bold <?= ($ks['tipe_mutasi'] === 'masuk') ? 'text-success' : (($ks['tipe_mutasi'] === 'keluar') ? 'text-danger' : 'text-primary') ?>">
                                    <?= ($ks['tipe_mutasi'] === 'masuk') ? '+' : (($ks['tipe_mutasi'] === 'keluar') ? '-' : '') ?><?= (int)$ks['jumlah'] ?>
                                </td>
                                <td class="text-end fw-bold text-dark"><?= (int)$ks['stok_akhir'] ?></td>
                                <td class="text-end text-muted"><?= format_rupiah($ks['hpp_satuan']) ?></td>
                                <td class="font-sans-serif text-dark small"><?= htmlspecialchars($ks['keterangan'] ?? '-') ?></td>
                                <td class="pe-3 font-sans-serif text-muted small"><?= htmlspecialchars($ks['nama_petugas'] ?? 'Sistem') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php else: ?>
    <!-- TAB 3: RIWAYAT STOK OPNAME -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h6 class="fw-bold mb-0">Riwayat Berita Acara Stok Opname Fisik</h6>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small">
                    <tr>
                        <th class="ps-3">No. Opname</th>
                        <th>Tanggal</th>
                        <th>Unit Usaha</th>
                        <th>Nama Produk</th>
                        <th class="text-end">Stok Sistem</th>
                        <th class="text-end">Stok Fisik</th>
                        <th class="text-center">Selisih Fisik</th>
                        <th class="text-end">Nilai Selisih (Rp)</th>
                        <th>Alasan & Catatan</th>
                        <th class="pe-3">Pemeriksa</th>
                    </tr>
                </thead>
                <tbody class="small font-monospace">
                    <?php if (empty($riwayatOpname)): ?>
                        <tr><td colspan="10" class="text-center py-4 text-muted font-sans-serif">Belum ada riwayat stok opname.</td></tr>
                    <?php else: ?>
                        <?php foreach ($riwayatOpname as $ro): ?>
                            <tr>
                                <td class="ps-3 fw-bold text-primary"><?= htmlspecialchars($ro['nomor_opname']) ?></td>
                                <td class="text-muted"><?= format_tanggal($ro['tanggal_opname']) ?></td>
                                <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($ro['nama_unit']) ?></span></td>
                                <td class="font-sans-serif fw-semibold text-dark"><?= htmlspecialchars($ro['nama_produk']) ?></td>
                                <td class="text-end text-muted"><?= (int)$ro['stok_sistem'] ?></td>
                                <td class="text-end fw-bold text-dark"><?= (int)$ro['stok_fisik'] ?></td>
                                <td class="text-center">
                                    <?php if ($ro['selisih'] == 0): ?>
                                        <span class="badge bg-success-subtle text-success border border-success">Cocok (0)</span>
                                    <?php elseif ($ro['selisih'] < 0): ?>
                                        <span class="badge bg-danger text-white">Defisit (<?= $ro['selisih'] ?>)</span>
                                    <?php else: ?>
                                        <span class="badge bg-primary text-white">Surplus (+<?= $ro['selisih'] ?>)</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end fw-bold text-dark"><?= format_rupiah($ro['nilai_selisih']) ?></td>
                                <td class="font-sans-serif text-muted small"><?= htmlspecialchars($ro['alasan']) ?></td>
                                <td class="pe-3 font-sans-serif text-muted small"><?= htmlspecialchars($ro['nama_petugas'] ?? 'Admin') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<!-- MODAL INPUT STOK OPNAME -->
<div class="modal fade" id="modalInputOpname" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="<?= BASE_URL ?>/frontend/views/admin/stok.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="proses_opname">
                <div class="modal-header modal-header-kopma">
                    <h6 class="modal-title fw-semibold"><i class="bi bi-clipboard2-check me-2 text-primary"></i>Formulir Stok Opname Fisik</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Pilih Produk <span class="text-danger">*</span></label>
                        <select name="produk_id" id="opn_produk_id" class="form-select" required>
                            <option value="">-- Pilih Produk --</option>
                            <?php foreach ($stokList as $stk): ?>
                                <option value="<?= $stk['produk_id'] ?>">
                                    <?= htmlspecialchars($stk['nama_produk']) ?> (<?= htmlspecialchars($stk['kode_produk']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Unit Usaha <span class="text-danger">*</span></label>
                        <select name="unit_usaha_id" id="opn_unit_id" class="form-select" required>
                            <?php foreach ($units as $u): ?>
                                <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['nama_unit']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Jumlah Stok Fisik Riil (Hasil Penghitungan) <span class="text-danger">*</span></label>
                        <input type="number" name="stok_fisik" id="opn_stok_fisik" class="form-control font-monospace fs-5 fw-bold text-center" min="0" required placeholder="0">
                        <div class="form-text small">Masukkan jumlah fisik nyata yang dihitung di rak/etalase. Sistem akan membandingkan dengan saldo sistem dan otomatis membukukan selisihnya.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Alasan / Catatan Berita Acara Opname</label>
                        <textarea aria-label="Alasan / Catatan Berita Acara Opname" name="alasan" class="form-control" rows="2" placeholder="Contoh: Selisih 1 pcs rusak akibat tersenggol saat penataan rak"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-body-secondary py-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4">Konfirmasi Penyesuaian Stok</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function isiModalOpname(pid, uid, sistem, namaP, namaU) {
    document.getElementById('opn_produk_id').value = pid;
    document.getElementById('opn_unit_id').value = uid;
    document.getElementById('opn_stok_fisik').value = sistem;

    var modal = new bootstrap.Modal(document.getElementById('modalInputOpname'));
    modal.show();
}
</script>

<?php require_once VIEWS_PATH . '/layouts/footer.php'; ?>

