<?php
/**
 * Panel Riwayat Transaksi Kasir POS & Manajemen Pesanan Online KOPMA Mandiri Polinela
 * Proyek: KOPMA Multi-Unit Layanan
 */

require_once dirname(__DIR__, 3) . '/backend/config/app.php';
require_once APP_PATH . '/models/PosModel.php';
require_once APP_PATH . '/models/ProdukModel.php';
require_once APP_PATH . '/models/PesananModel.php';

require_admin();

$tab = (($_GET['tab'] ?? 'pos') === 'pesanan') ? 'pesanan' : 'pos';
$pageTitle = $tab === 'pesanan' ? 'Pesanan Mandiri Anggota' : 'Riwayat Transaksi';
$activePage = $tab === 'pesanan' ? 'pesanan_admin' : 'transaksi';
$currentUser = auth_user();
$adminId = (int)$currentUser['id'];

$posModel = new PosModel();
$produkModel = new ProdukModel();
$pesananModel = new PesananModel();

// Handle POST Retur Penjualan POS & Update Status Pesanan Online
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'proses_retur') {
        $trxId   = (int)($_POST['transaksi_id'] ?? 0);
        $prodId  = (int)($_POST['produk_id'] ?? 0);
        $jml     = (int)($_POST['jumlah'] ?? 0);
        $alasan  = trim($_POST['alasan'] ?? 'Barang cacat/rusak/salah beli');
        $metode  = $_POST['metode_pengembalian'] ?? 'tunai';

        $res = $posModel->prosesReturPenjualan($trxId, $prodId, $jml, $alasan, $metode, $adminId);
        set_flash($res['status'] ? 'success' : 'danger', $res['pesan']);
        header('Location: ' . BASE_URL . '/frontend/views/admin/transaksi.php?tab=pos');
        exit;
    }

    if ($action === 'update_status_pesanan') {
        $pesananId = (int)($_POST['pesanan_id'] ?? 0);
        $newStatus = trim((string)($_POST['status_pesanan'] ?? ''));

        $res = $pesananModel->updateStatusPesanan($pesananId, $newStatus, $adminId);
        if ($res['status']) {
            log_activity($adminId, 'UPDATE_STATUS_PESANAN', 'pesanan', (string)$pesananId, null, ['status_baru' => $newStatus]);
        }
        set_flash($res['status'] ? 'success' : 'danger', $res['pesan']);
        header('Location: ' . BASE_URL . '/frontend/views/admin/transaksi.php?tab=pesanan');
        exit;
    }
}

$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;
$pendingOrderCount = $pesananModel->countDaftarPesananAdmin(['status' => 'menunggu']);

$units = $produkModel->getUnitUsahaList();

if ($tab === 'pesanan') {
    $filterOrd = [
        'unit_id' => !empty($_GET['unit_id']) ? (int)$_GET['unit_id'] : 0,
        'status'  => trim((string)($_GET['status'] ?? '')),
        'cari'    => trim((string)($_GET['cari'] ?? '')),
    ];
    $pesananList = $pesananModel->getDaftarPesananAdmin($filterOrd, $limit, $offset);
    $totalPesanan = $pesananModel->countDaftarPesananAdmin($filterOrd);
    $totalPages = max(1, (int)ceil($totalPesanan / $limit));
} else {
    $filter = [
        'unit_usaha_id' => !empty($_GET['unit_id']) ? (int)$_GET['unit_id'] : '',
        'tanggal'       => $_GET['tanggal'] ?? '',
        'cari'          => trim($_GET['cari'] ?? '')
    ];
    $transaksiList = $posModel->getRiwayatTransaksi($filter, $limit, $offset);
    $totalTrx = $posModel->countRiwayatTransaksi($filter);
    $totalPages = max(1, (int)ceil($totalTrx / $limit));
}

require_once VIEWS_PATH . '/layouts/header.php';
require_once VIEWS_PATH . '/layouts/sidebar_admin.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Riwayat Transaksi &amp; Pesanan Online</h4>
        <p class="text-muted small mb-0">Arsip transaksi kasir POS multi-unit serta verifikasi pembayaran dan pemrosesan pesanan mandiri anggota.</p>
    </div>
    <a href="<?= BASE_URL ?>/frontend/views/admin/pos.php" class="btn btn-primary btn-sm">
        <i class="bi bi-cart4 me-1"></i> Buka Kasir / POS
    </a>
</div>

<ul class="nav nav-pills mb-4">
    <li class="nav-item">
        <a class="nav-link <?= ($tab === 'pos') ? 'active' : '' ?>" href="<?= BASE_URL ?>/frontend/views/admin/transaksi.php?tab=pos">
            <i class="bi bi-receipt-cutoff me-1"></i> Transaksi Kasir POS
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= ($tab === 'pesanan') ? 'active' : '' ?>" href="<?= BASE_URL ?>/frontend/views/admin/transaksi.php?tab=pesanan">
            <i class="bi bi-bag-check me-1"></i> Pesanan Online Anggota
            <?php if ($pendingOrderCount > 0): ?>
                <span class="badge bg-warning text-dark ms-1 tabular-nums"><?= $pendingOrderCount ?></span>
            <?php endif; ?>
        </a>
    </li>
</ul>

<?php if ($tab === 'pesanan'): ?>
    <!-- FILTER PESANAN ONLINE -->
    <div class="card mb-4">
        <div class="card-body p-3">
            <form method="GET" action="<?= BASE_URL ?>/frontend/views/admin/transaksi.php" class="row g-2">
                <input type="hidden" name="tab" value="pesanan">
                <div class="col-md-4">
                    <input type="text" name="cari" aria-label="Cari nomor pesanan, kode ambil, atau anggota" class="form-control form-control-sm" placeholder="Cari No. ORD, AMBIL-..., nama, atau NIM..." value="<?= htmlspecialchars($filterOrd['cari']) ?>">
                </div>
                <div class="col-md-3">
                    <select name="unit_id" aria-label="Filter unit pengambilan" class="form-select form-select-sm">
                        <option value="">-- Semua Unit Usaha --</option>
                        <?php foreach ($units as $u): ?>
                            <option value="<?= (int)$u['id'] ?>" <?= ($filterOrd['unit_id'] == (int)$u['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars((string)$u['nama_unit']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="status" aria-label="Filter status pesanan" class="form-select form-select-sm">
                        <option value="">-- Semua Status --</option>
                        <option value="menunggu" <?= ($filterOrd['status'] === 'menunggu') ? 'selected' : '' ?>>Menunggu Verifikasi</option>
                        <option value="diproses" <?= ($filterOrd['status'] === 'diproses') ? 'selected' : '' ?>>Sedang Diproses</option>
                        <option value="siap_diambil" <?= ($filterOrd['status'] === 'siap_diambil') ? 'selected' : '' ?>>Siap Diambil</option>
                        <option value="selesai" <?= ($filterOrd['status'] === 'selesai') ? 'selected' : '' ?>>Selesai</option>
                        <option value="dibatalkan" <?= ($filterOrd['status'] === 'dibatalkan') ? 'selected' : '' ?>>Dibatalkan</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-primary btn-sm w-100">Filter</button>
                    <a href="<?= BASE_URL ?>/frontend/views/admin/transaksi.php?tab=pesanan" class="btn btn-outline-secondary btn-sm" aria-label="Reset filter pesanan"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <!-- TABEL PESANAN ONLINE ANGGOTA -->
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="small">
                    <tr>
                        <th class="ps-3">Pesanan &amp; Kode Ambil</th>
                        <th>Pemesan</th>
                        <th>Unit Pengambilan</th>
                        <th>Rincian Item</th>
                        <th>Pembayaran</th>
                        <th class="text-end">Total</th>
                        <th class="text-center">Status</th>
                        <th class="text-end pe-3">Verifikasi &amp; Aksi</th>
                    </tr>
                </thead>
                <tbody class="small">
                    <?php if (empty($pesananList)): ?>
                        <tr><td colspan="8" class="text-center py-4 text-muted">Belum ada pesanan mandiri anggota yang sesuai filter.</td></tr>
                    <?php else: ?>
                        <?php foreach ($pesananList as $pes):
                            $itemsOrd = $pesananModel->getDetailPesanan((int)$pes['id']);
                            $st = (string)$pes['status_pesanan'];
                            $verif = (string)($pes['status_verifikasi'] ?? 'menunggu');
                        ?>
                            <tr>
                                <td class="ps-3">
                                    <span class="fw-bold font-monospace text-primary d-block"><?= htmlspecialchars((string)$pes['nomor_pesanan']) ?></span>
                                    <span class="badge bg-body-secondary text-body border font-monospace mt-1"><?= htmlspecialchars((string)$pes['kode_pengambilan']) ?></span>
                                    <small class="d-block text-muted mt-1"><?= date('d/m/Y H:i', strtotime((string)$pes['tanggal_pesanan'])) ?></small>
                                </td>
                                <td>
                                    <strong class="d-block"><?= htmlspecialchars((string)$pes['nama_anggota']) ?></strong>
                                    <small class="text-muted">NIM: <?= htmlspecialchars((string)$pes['nim']) ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-body-secondary text-body border"><?= htmlspecialchars((string)$pes['nama_unit']) ?></span>
                                </td>
                                <td>
                                    <?php foreach ($itemsOrd as $it): ?>
                                        <div class="text-truncate" style="max-width: 220px;">
                                            <?= htmlspecialchars((string)$it['nama_produk']) ?> &times; <?= (int)$it['jumlah'] ?>
                                        </div>
                                    <?php endforeach; ?>
                                    <?php if (!empty($pes['catatan'])): ?>
                                        <small class="text-muted d-block mt-1"><i class="bi bi-chat-left-text me-1"></i><?= htmlspecialchars((string)$pes['catatan']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?= ($pes['metode_pembayaran'] === 'tunai') ? 'badge-soft-primary' : 'badge-soft-info' ?> text-capitalize">
                                        <?= htmlspecialchars(str_replace('_', ' ', (string)$pes['metode_pembayaran'])) ?>
                                    </span>
                                    <small class="d-block mt-1 text-muted">Bayar: <strong><?= htmlspecialchars($verif) ?></strong></small>
                                    <?php if (!empty($pes['bukti_transfer'])): ?>
                                        <button type="button"
                                                class="btn btn-outline-secondary btn-sm py-0 px-2 mt-1"
                                                onclick="lihatBuktiTransfer('<?= htmlspecialchars(get_upload_url((string)$pes['bukti_transfer']), ENT_QUOTES) ?>', '<?= htmlspecialchars((string)$pes['nomor_pesanan'], ENT_QUOTES) ?>')">
                                            <i class="bi bi-image me-1"></i> Bukti
                                        </button>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end fw-bold tabular-nums"><?= format_rupiah($pes['total_akhir']) ?></td>
                                <td class="text-center">
                                    <?php if ($st === 'menunggu'): ?>
                                        <span class="badge badge-soft-warning">Menunggu</span>
                                    <?php elseif ($st === 'diproses'): ?>
                                        <span class="badge badge-soft-info">Diproses</span>
                                    <?php elseif ($st === 'siap_diambil'): ?>
                                        <span class="badge bg-primary text-white">Siap Diambil</span>
                                    <?php elseif ($st === 'selesai'): ?>
                                        <span class="badge badge-soft-success">Selesai</span>
                                    <?php else: ?>
                                        <span class="badge badge-soft-danger">Dibatalkan</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-3">
                                    <?php if (in_array($st, ['menunggu', 'diproses', 'siap_diambil'], true)): ?>
                                        <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                            <?php if ($st === 'menunggu'): ?>
                                                <form method="POST" action="<?= BASE_URL ?>/frontend/views/admin/transaksi.php?tab=pesanan" class="d-inline">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="update_status_pesanan">
                                                    <input type="hidden" name="pesanan_id" value="<?= (int)$pes['id'] ?>">
                                                    <input type="hidden" name="status_pesanan" value="diproses">
                                                    <button type="submit" class="btn btn-primary btn-sm">Verifikasi &amp; Proses</button>
                                                </form>
                                            <?php elseif ($st === 'diproses'): ?>
                                                <form method="POST" action="<?= BASE_URL ?>/frontend/views/admin/transaksi.php?tab=pesanan" class="d-inline">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="update_status_pesanan">
                                                    <input type="hidden" name="pesanan_id" value="<?= (int)$pes['id'] ?>">
                                                    <input type="hidden" name="status_pesanan" value="siap_diambil">
                                                    <button type="submit" class="btn btn-primary btn-sm">Siap Diambil</button>
                                                </form>
                                            <?php elseif ($st === 'siap_diambil'): ?>
                                                <form method="POST" action="<?= BASE_URL ?>/frontend/views/admin/transaksi.php?tab=pesanan" class="d-inline">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="update_status_pesanan">
                                                    <input type="hidden" name="pesanan_id" value="<?= (int)$pes['id'] ?>">
                                                    <input type="hidden" name="status_pesanan" value="selesai">
                                                    <button type="submit" class="btn btn-success btn-sm">Selesaikan &amp; Potong Stok</button>
                                                </form>
                                            <?php endif; ?>

                                            <form method="POST" action="<?= BASE_URL ?>/frontend/views/admin/transaksi.php?tab=pesanan" class="d-inline" onsubmit="return confirm('Batalkan pesanan ini?');">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="update_status_pesanan">
                                                <input type="hidden" name="pesanan_id" value="<?= (int)$pes['id'] ?>">
                                                <input type="hidden" name="status_pesanan" value="dibatalkan">
                                                <button type="submit" class="btn btn-outline-danger btn-sm">Batalkan</button>
                                            </form>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted small">Terkunci</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <div class="card-footer d-flex justify-content-between align-items-center py-2">
                <small class="text-muted">Menampilkan <?= count($pesananList) ?> dari total <?= $totalPesanan ?> pesanan</small>
                <ul class="pagination pagination-sm mb-0">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?= ($page == $i) ? 'active' : '' ?>">
                            <a class="page-link" href="<?= BASE_URL ?>/frontend/views/admin/transaksi.php?tab=pesanan&page=<?= $i ?>&unit_id=<?= (int)$filterOrd['unit_id'] ?>&status=<?= urlencode($filterOrd['status']) ?>&cari=<?= urlencode($filterOrd['cari']) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>

    <!-- MODAL PRATINJAU BUKTI TRANSFER -->
    <div class="modal fade" id="modalBuktiTransfer" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header modal-header-kopma">
                    <h6 class="modal-title fw-semibold" id="modalBuktiTitle">Bukti Pembayaran</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center p-4">
                    <img id="modalBuktiImg" src="" alt="Bukti Transfer" class="img-fluid rounded border" style="max-height: 420px;">
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <!-- FILTER TRANSAKSI POS -->
    <div class="card mb-4">
        <div class="card-body p-3">
            <form method="GET" action="<?= BASE_URL ?>/frontend/views/admin/transaksi.php" class="row g-2">
                <input type="hidden" name="tab" value="pos">
                <div class="col-md-4">
                    <input type="text" name="cari" aria-label="Cari nomor transaksi, nama, atau NIM" class="form-control form-control-sm" placeholder="Cari No. TRX, nama anggota, atau NIM..." value="<?= htmlspecialchars($filter['cari']) ?>">
                </div>
                <div class="col-md-3">
                    <select name="unit_id" aria-label="Filter unit usaha" class="form-select form-select-sm">
                        <option value="">-- Semua Unit Usaha --</option>
                        <?php foreach ($units as $u): ?>
                            <option value="<?= $u['id'] ?>" <?= ($filter['unit_usaha_id'] == $u['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($u['nama_unit']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <input type="date" name="tanggal" aria-label="Filter tanggal transaksi" class="form-control form-control-sm" value="<?= htmlspecialchars($filter['tanggal']) ?>">
                </div>
                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-primary btn-sm w-100">Filter</button>
                    <a href="<?= BASE_URL ?>/frontend/views/admin/transaksi.php?tab=pos" class="btn btn-outline-secondary btn-sm" aria-label="Reset filter transaksi"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <!-- TABEL TRANSAKSI POS -->
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="small">
                    <tr>
                        <th class="ps-3">No. Transaksi</th>
                        <th>Waktu</th>
                        <th>Unit Usaha</th>
                        <th>Pelanggan</th>
                        <th>Metode Bayar</th>
                        <th class="text-center">Item</th>
                        <th class="text-end">Total Belanja</th>
                        <th>Kasir</th>
                        <th class="text-center pe-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="small font-monospace">
                    <?php if (empty($transaksiList)): ?>
                        <tr><td colspan="9" class="text-center py-4 text-muted font-sans-serif">Belum ada data transaksi yang sesuai filter.</td></tr>
                    <?php else: ?>
                        <?php foreach ($transaksiList as $t): ?>
                            <tr>
                                <td class="ps-3 fw-bold text-primary"><?= htmlspecialchars($t['nomor_transaksi']) ?></td>
                                <td class="text-muted"><?= date('d/m/Y H:i', strtotime($t['tanggal_transaksi'])) ?></td>
                                <td><span class="badge bg-body-secondary text-body border font-sans-serif"><?= htmlspecialchars($t['nama_unit']) ?></span></td>
                                <td class="font-sans-serif">
                                    <?php if (!empty($t['nama_anggota'])): ?>
                                        <strong class="d-block"><?= htmlspecialchars($t['nama_anggota']) ?></strong>
                                        <small class="text-success fw-semibold">NIM: <?= htmlspecialchars($t['nim']) ?></small>
                                    <?php else: ?>
                                        <span class="text-muted">Pelanggan Umum</span>
                                    <?php endif; ?>
                                </td>
                                <td class="font-sans-serif">
                                    <?php if ($t['metode_pembayaran'] === 'tunai'): ?>
                                        <span class="badge badge-soft-primary">Tunai</span>
                                    <?php else: ?>
                                        <span class="badge badge-soft-info">Transfer / QRIS</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center font-sans-serif">
                                    <span class="badge bg-body-secondary text-secondary border"><?= $t['total_item'] ?> Macam</span>
                                </td>
                                <td class="text-end fw-bold tabular-nums fs-6"><?= format_rupiah($t['total_akhir']) ?></td>
                                <td class="font-sans-serif text-muted small"><?= htmlspecialchars($t['nama_kasir']) ?></td>
                                <td class="text-center pe-3 font-sans-serif">
                                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="lihatStruk(<?= $t['id'] ?>)">
                                        <i class="bi bi-printer me-1"></i> Struk
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <div class="card-footer d-flex justify-content-between align-items-center py-2">
                <small class="text-muted">Menampilkan <?= count($transaksiList) ?> dari total <?= $totalTrx ?> transaksi</small>
                <ul class="pagination pagination-sm mb-0">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?= ($page == $i) ? 'active' : '' ?>">
                            <a class="page-link" href="<?= BASE_URL ?>/frontend/views/admin/transaksi.php?tab=pos&page=<?= $i ?>&unit_id=<?= $filter['unit_usaha_id'] ?>&tanggal=<?= $filter['tanggal'] ?>&cari=<?= urlencode($filter['cari']) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<script>
function lihatStruk(id) {
    window.open('<?= BASE_URL ?>/frontend/views/admin/struk.php?id=' + id, '_blank', 'width=450,height=600');
}

function lihatBuktiTransfer(url, nomorPesanan) {
    const img = document.getElementById('modalBuktiImg');
    const title = document.getElementById('modalBuktiTitle');
    if (img && title) {
        img.src = url;
        title.textContent = 'Bukti Pembayaran - ' + nomorPesanan;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalBuktiTransfer')).show();
    }
}
</script>

<?php require_once VIEWS_PATH . '/layouts/footer.php'; ?>

