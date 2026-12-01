<?php
/**
 * Sistem Kasir (Point of Sale / POS) Multi-Unit KOPMA Mandiri Polinela
 * Proyek: KOPMA Multi-Unit Layanan
 */

require_once dirname(__DIR__, 3) . '/backend/config/app.php';
require_once APP_PATH . '/models/PosModel.php';
require_once APP_PATH . '/models/ProdukModel.php';
require_once APP_PATH . '/models/AnggotaModel.php';

require_admin();

$pageTitle = 'Kasir / POS Multi-Unit';
$activePage = 'pos';
$currentUser = auth_user();
$adminId = (int)$currentUser['id'];

$posModel = new PosModel();
$produkModel = new ProdukModel();
$anggotaModel = new AnggotaModel();

// Unit Usaha Terpilih (Default: Unit 1 Mart)
$unitList = $produkModel->getUnitUsahaList();
$selectedUnitId = (int)($_GET['unit_id'] ?? ($unitList[0]['id'] ?? 1));

// Shift Kasir Aktif
$activeShift = $posModel->getActiveShift($adminId, $selectedUnitId);

// Handle POST Transaksi / Shift
$checkoutResult = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'buka_shift') {
        $kasAwal = (float)($_POST['saldo_awal_kas'] ?? 0.00);
        $res = $posModel->bukaShift($adminId, $selectedUnitId, $kasAwal);
        set_flash($res['status'] ? 'success' : 'danger', $res['pesan']);
        header('Location: ' . BASE_URL . '/frontend/views/admin/pos.php?unit_id=' . $selectedUnitId);
        exit;
    }

    if ($action === 'tutup_shift') {
        $shiftId = (int)($_POST['shift_id'] ?? 0);
        $kasFisik = (float)($_POST['saldo_akhir_fisik'] ?? 0.00);
        $catatan = trim($_POST['catatan'] ?? '');
        $res = $posModel->tutupShift($shiftId, $kasFisik, $catatan, $adminId);
        set_flash($res['status'] ? 'success' : 'danger', $res['pesan']);
        header('Location: ' . BASE_URL . '/frontend/views/admin/pos.php?unit_id=' . $selectedUnitId);
        exit;
    }

    if ($action === 'checkout') {
        $rawItems = json_decode($_POST['items_json'] ?? '[]', true);
        $items = [];
        foreach ($rawItems as $it) {
            $items[] = [
                'produk_id' => (int)$it['id'],
                'jumlah'    => (int)$it['qty']
            ];
        }

        $checkoutData = [
            'unit_usaha_id'     => $selectedUnitId,
            'anggota_id'        => !empty($_POST['anggota_id']) ? (int)$_POST['anggota_id'] : null,
            'metode_pembayaran' => $_POST['metode_pembayaran'] ?? 'tunai',
            'jumlah_diterima'   => (float)($_POST['jumlah_diterima'] ?? 0.00),
            'items'             => $items
        ];

        $checkoutResult = $posModel->prosesCheckout($checkoutData, $adminId);
        if ($checkoutResult['status']) {
            set_flash('success', $checkoutResult['pesan']);
        } else {
            set_flash('danger', $checkoutResult['pesan']);
        }
    }
}

// Ambil Katalog Produk untuk Unit Terpilih
$catId = (int)($_GET['kategori_id'] ?? 0);
$cari = trim($_GET['cari'] ?? '');
$filterProd = ['is_aktif' => 1];
if ($catId > 0) $filterProd['kategori_id'] = $catId;
if (!empty($cari)) $filterProd['cari'] = $cari;

$daftarProduk = $produkModel->getProdukList($filterProd, 100, 0);
$categories = $produkModel->getCategories();

// Daftar Anggota untuk Pencarian Pembeli
$anggotaList = $anggotaModel->getMembers(['status' => 'aktif'], 100, 0);

require_once VIEWS_PATH . '/layouts/header.php';
require_once VIEWS_PATH . '/layouts/sidebar_admin.php';
?>

<!-- TOP BAR POS & PILIHAN UNIT -->
<div class="card mb-3">
    <div class="card-body p-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="d-flex align-items-start gap-3 min-w-0 flex-grow-1">
            <div class="bg-primary text-white p-2 rounded-3 flex-shrink-0">
                <i class="bi bi-cart4 fs-4"></i>
            </div>
            <div class="min-w-0 flex-grow-1">
                <h5 class="fw-bold mb-1">Kasir / POS KOPMA Polinela</h5>
                <small class="text-muted d-block mb-1">Unit Layanan:</small>
                <div class="d-flex flex-wrap gap-1" role="group" aria-label="Pilih Unit Layanan POS">
                    <?php foreach ($unitList as $u): ?>
                        <a href="<?= BASE_URL ?>/frontend/views/admin/pos.php?unit_id=<?= $u['id'] ?>" class="btn btn-sm btn-<?= ($selectedUnitId == $u['id']) ? 'primary' : 'outline-secondary' ?>">
                            <?= htmlspecialchars($u['nama_unit']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <?php if ($activeShift): ?>
                <span class="badge bg-success-subtle text-success border border-success p-2 small">
                    <i class="bi bi-person-check me-1"></i> Shift Aktif: <strong><?= htmlspecialchars($activeShift['nomor_shift']) ?></strong> (Kas Awal: <?= format_rupiah($activeShift['saldo_awal_kas']) ?>)
                </span>
                <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#modalTutupShift">
                    <i class="bi bi-door-closed me-1"></i> Tutup Shift Kasir
                </button>
            <?php else: ?>
                <span class="badge bg-danger-subtle text-danger border border-danger p-2 small">
                    <i class="bi bi-exclamation-octagon me-1"></i> Kasir Belum Buka Shift
                </span>
                <button type="button" class="btn btn-success btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#modalBukaShift">
                    <i class="bi bi-door-open me-1"></i> Buka Shift Kasir
                </button>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if (!$activeShift): ?>
    <div class="alert alert-warning border-warning d-flex align-items-center p-3 mb-4 rounded-3 shadow-sm">
        <i class="bi bi-exclamation-triangle-fill fs-3 text-warning me-3"></i>
        <div>
            <strong class="d-block">Shift Kasir Sedang Tertutup</strong>
            Silakan klik tombol <strong>"Buka Shift Kasir"</strong> dan masukkan modal kas awal untuk mulai melayani transaksi penjualan hari ini.
        </div>
    </div>
<?php endif; ?>

<!-- AREA UTAMA KASIR (2 KOLOM) -->
<div class="row g-3">
    <!-- KOLOM KIRI: KATALOG PRODUK -->
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header py-3">
                <div class="row g-2 align-items-center">
                    <div class="col-md-7">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-body-secondary"><i class="bi bi-search"></i></span>
                            <input type="text" id="posSearchInput" aria-label="Cari produk atau scan barcode" class="form-control" placeholder="Ketik nama produk atau scan barcode..." onkeyup="filterKatalogPOS()">
                        </div>
                    </div>
                    <div class="col-md-5">
                        <select id="posCatSelect" aria-label="Filter kategori produk POS" class="form-select form-select-sm" onchange="filterKategoriPOS(this.value)">
                            <option value="">-- Semua Kategori --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['nama_kategori']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            <div class="card-body p-3" style="max-height: 580px; overflow-y: auto;">
                <div class="row g-2" id="gridKatalogPOS">
                    <?php foreach ($daftarProduk as $pr): 
                        // Dapatkan stok di unit yang aktif
                        $stkUnit = 0;
                        foreach ($pr['stok_units'] as $su) {
                            if ($su['unit_id'] == $selectedUnitId) $stkUnit = (int)$su['stok'];
                        }
                    ?>
                        <div class="col-6 col-md-4 col-xl-3 item-kartu-pos" data-cat="<?= $pr['kategori_id'] ?>" data-nama="<?= strtolower($pr['nama_produk'] . ' ' . $pr['kode_produk']) ?>">
                            <div class="card h-100 border text-center p-2 card-produk-pos <?= ($stkUnit <= 0) ? 'opacity-50' : 'cursor-pointer' ?>" 
                                 onclick='tambahItemBelanja(<?= json_encode($pr) ?>, <?= $stkUnit ?>)'>
                                
                                <div class="d-flex justify-content-start mb-1">
                                    <span class="badge <?= ($stkUnit <= 0) ? 'bg-danger' : 'bg-primary-subtle text-primary border' ?>" style="font-size: 0.65rem;">
                                        Stok: <?= $stkUnit ?>
                                    </span>
                                </div>

                                <div class="my-1 d-flex justify-content-center align-items-center" style="height: 56px;">
                                    <?php if (!empty($pr['foto'])): ?>
                                        <img src="<?= htmlspecialchars(get_upload_url($pr['foto'])) ?>" alt="<?= htmlspecialchars($pr['nama_produk']) ?>" style="max-height: 58px; max-width: 100%; object-fit: contain;">
                                    <?php else: ?>
                                        <i class="bi bi-box-seam text-secondary fs-1"></i>
                                    <?php endif; ?>
                                </div>

                                <div class="fw-semibold small text-truncate text-body" title="<?= htmlspecialchars($pr['nama_produk']) ?>">
                                    <?= htmlspecialchars($pr['nama_produk']) ?>
                                </div>
                                <div class="font-monospace text-muted" style="font-size: 0.7rem;"><?= htmlspecialchars($pr['kode_produk']) ?></div>
                                
                                <div class="mt-1 pt-1 border-top">
                                    <span class="d-block fw-bold text-navy small font-monospace"><?= format_rupiah($pr['harga_jual_umum']) ?></span>
                                    <span class="text-success fw-semibold" style="font-size: 0.68rem;">Anggota: <?= format_rupiah($pr['harga_jual_anggota']) ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- KOLOM KANAN: KERANJANG BELANJA & PEMBAYARAN -->
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <span class="fw-semibold small"><i class="bi bi-receipt me-2 text-primary"></i>Keranjang Kasir</span>
                <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 0.75rem;" onclick="resetKeranjang()">
                    <i class="bi bi-trash me-1"></i> Reset
                </button>
            </div>

            <div class="card-body p-3 d-flex flex-column justify-content-between">
                <!-- PEMILIH PELANGGAN: UMUM VS ANGGOTA -->
                <div class="mb-3 bg-body-secondary p-2 rounded border">
                    <label for="pembeliSelect" class="form-label small fw-semibold text-body mb-1"><i class="bi bi-person-badge me-1"></i>Data Pembeli:</label>
                    <div class="d-flex gap-2">
                        <select id="pembeliSelect" class="form-select form-select-sm" onchange="gantiTipePembeli(this.value)">
                            <option value="0" data-nama="Pembeli Umum" data-sukarela="0">Pelanggan Umum (Harga Standar)</option>
                            <optgroup label="Anggota KOPMA Terdaftar (Harga Diskon Khusus)">
                                <?php foreach ($anggotaList as $ang): ?>
                                    <option value="<?= $ang['id'] ?>" data-nama="<?= htmlspecialchars($ang['nama_lengkap']) ?>" data-nim="<?= htmlspecialchars($ang['nim']) ?>">
                                        <?= htmlspecialchars($ang['nama_lengkap']) ?> (NIM: <?= htmlspecialchars($ang['nim']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        </select>
                    </div>
                    <div id="badgeStatusAnggota" class="mt-1 small" style="display: none;">
                        <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Anggota KOPMA: Diskon Aktif</span>
                    </div>
                </div>

                <!-- TABEL ITEM KERANJANG -->
                <div class="flex-grow-1 overflow-auto mb-3" style="max-height: 220px;">
                    <table class="table table-sm align-middle mb-0" id="tabelKeranjangPOS">
                        <thead class="small">
                            <tr>
                                <th>Item</th>
                                <th class="text-center" style="width: 80px;">Qty</th>
                                <th class="text-end" style="width: 85px;">Subtotal</th>
                                <th style="width: 30px;"></th>
                            </tr>
                        </thead>
                        <tbody id="tbodyKeranjangPOS" class="small">
                            <tr id="emptyRowKeranjang">
                                <td colspan="4" class="text-center py-4 text-muted">Belum ada barang di keranjang. Silakan klik produk di sebelah kiri.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- KALKULASI TOTAL & PEMBAYARAN -->
                <div class="border-top pt-2">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-muted small">Subtotal:</span>
                        <span class="fw-bold font-monospace" id="posSubtotal">Rp 0</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted small">Potongan Diskon Anggota:</span>
                        <span class="text-success font-monospace" id="posHemat">Rp 0</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center bg-body-secondary p-2 rounded mb-3">
                        <span class="fw-semibold text-body">TOTAL BELANJA:</span>
                        <span class="fs-4 fw-bold tabular-nums text-primary" id="posTotalAkhir">Rp 0</span>
                    </div>

                    <!-- FORM SUBMIT CHECKOUT -->
                    <form method="POST" action="<?= BASE_URL ?>/frontend/views/admin/pos.php?unit_id=<?= $selectedUnitId ?>" id="formPOSCheckout" onsubmit="return validasiCheckoutPOS()">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="checkout">
                        <input type="hidden" name="anggota_id" id="hiddenAnggotaId" value="">
                        <input type="hidden" name="items_json" id="hiddenItemsJson" value="">

                        <!-- METODE PEMBAYARAN (TUNAI & QRIS) -->
                        <div class="mb-2">
                            <span class="form-label small fw-semibold mb-1 d-block">Metode Pembayaran:</span>
                            <div class="btn-group btn-group-sm w-100" role="group" aria-label="Metode Pembayaran">
                                <input type="radio" class="btn-check" name="metode_pembayaran" id="payTunai" value="tunai" checked onchange="ubahMetodeBayar('tunai')">
                                <label class="btn btn-outline-primary" for="payTunai"><i class="bi bi-cash me-1"></i>Tunai</label>

                                <input type="radio" class="btn-check" name="metode_pembayaran" id="payQris" value="transfer_qris" onchange="ubahMetodeBayar('transfer_qris')">
                                <label class="btn btn-outline-primary" for="payQris"><i class="bi bi-qr-code me-1"></i>Transfer / QRIS</label>
                            </div>
                        </div>

                        <!-- INPUT UANG DITERIMA & KEMBALIAN (JIKA TUNAI) -->
                        <div id="boxBayarTunai" class="mb-3">
                            <div class="row g-2">
                                <div class="col-6">
                                    <label for="inputUangDiterima" class="form-label small fw-semibold mb-1">Uang Diterima (Rp):</label>
                                    <input type="number" step="1000" name="jumlah_diterima" id="inputUangDiterima" class="form-control form-control-sm font-monospace fw-bold" placeholder="0" oninput="hitungKembalian()">
                                </div>
                                <div class="col-6">
                                    <label for="inputKembalian" class="form-label small fw-semibold mb-1">Kembalian (Rp):</label>
                                    <input type="text" id="inputKembalian" class="form-control form-control-sm tabular-nums fw-bold bg-body-secondary text-success" readonly value="Rp 0">
                                </div>
                            </div>
                            <div class="d-flex gap-1 mt-2">
                                <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 0.72rem;" onclick="isiUangPas()">Uang Pas</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 0.72rem;" onclick="tambahUang(10000)">+10k</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 0.72rem;" onclick="tambahUang(20000)">+20k</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 0.72rem;" onclick="tambahUang(50000)">+50k</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 0.72rem;" onclick="tambahUang(100000)">+100k</button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 fw-bold py-2 shadow-sm" id="btnProsesBayar" <?= (!$activeShift) ? 'disabled' : '' ?>>
                            <i class="bi bi-printer me-1"></i> Bayar & Cetak Struk
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL BUKA SHIFT -->
<div class="modal fade" id="modalBukaShift" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="<?= BASE_URL ?>/frontend/views/admin/pos.php?unit_id=<?= $selectedUnitId ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="buka_shift">
                <div class="modal-header modal-header-kopma">
                    <h6 class="modal-title fw-semibold"><i class="bi bi-door-open me-2 text-success"></i>Buka Shift Kasir Baru</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="posSaldoAwalKas" class="form-label small fw-semibold">Saldo Kas Awal / Modal Kembalian (Rp) <span class="text-danger">*</span></label>
                        <input id="posSaldoAwalKas" type="number" step="1000" name="saldo_awal_kas" class="form-control tabular-nums fs-5 fw-bold text-center" value="100000" required>
                        <div class="form-text small">Masukkan jumlah uang fisik pecahan kecil di laci kasir saat shift dibuka.</div>
                    </div>
                </div>
                <div class="modal-footer bg-body-secondary py-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4">Konfirmasi Buka Shift</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL TUTUP SHIFT -->
<div class="modal fade" id="modalTutupShift" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="<?= BASE_URL ?>/frontend/views/admin/pos.php?unit_id=<?= $selectedUnitId ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="tutup_shift">
                <input type="hidden" name="shift_id" value="<?= $activeShift['id'] ?? 0 ?>">
                <div class="modal-header modal-header-kopma">
                    <h6 class="modal-title fw-semibold"><i class="bi bi-door-closed me-2 text-danger"></i>Tutup Shift Kasir</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="posSaldoAkhirFisik" class="form-label small fw-semibold">Jumlah Uang Kas Fisik Nyata di Laci (Rp) <span class="text-danger">*</span></label>
                        <input id="posSaldoAkhirFisik" type="number" step="100" name="saldo_akhir_fisik" class="form-control tabular-nums fs-5 fw-bold text-center" required placeholder="0">
                        <div class="form-text small">Hitung seluruh uang fisik tunai di kasir. Sistem akan membandingkan dengan catatan sistem dan membukukan selisihnya.</div>
                    </div>
                    <div class="mb-3">
                        <label for="posCatatanTutup" class="form-label small fw-semibold">Catatan Tutup Shift</label>
                        <textarea id="posCatatanTutup" name="catatan" class="form-control form-control-sm" rows="2" placeholder="Keterangan penyerahan kas ke bendahara..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-body-secondary py-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger btn-sm px-4">Tutup Shift Sekarang</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// STATE KERANJANG BELANJA
let keranjang = [];
let isAnggota = false;

function filterKatalogPOS() {
    let q = document.getElementById('posSearchInput').value.toLowerCase();
    let cards = document.querySelectorAll('.item-kartu-pos');
    cards.forEach(c => {
        let text = c.getAttribute('data-nama');
        c.style.display = text.includes(q) ? '' : 'none';
    });
}

function filterKategoriPOS(catId) {
    let cards = document.querySelectorAll('.item-kartu-pos');
    cards.forEach(c => {
        let cCat = c.getAttribute('data-cat');
        if (!catId || cCat === catId) {
            c.style.display = '';
        } else {
            c.style.display = 'none';
        }
    });
}

function gantiTipePembeli(val) {
    isAnggota = (parseInt(val) > 0);
    document.getElementById('hiddenAnggotaId').value = isAnggota ? val : '';
    document.getElementById('badgeStatusAnggota').style.display = isAnggota ? 'block' : 'none';
    renderKeranjang();
}

function tambahItemBelanja(prod, maxStok) {
    if (maxStok <= 0) {
        alert('Stok barang habis di unit usaha ini.');
        return;
    }

    let existing = keranjang.find(x => x.id === prod.id);
    if (existing) {
        if (existing.qty + 1 > maxStok) {
            alert('Jumlah melebihi stok yang tersedia (' + maxStok + ').');
            return;
        }
        existing.qty++;
    } else {
        keranjang.push({
            id: prod.id,
            kode: prod.kode_produk,
            nama: prod.nama_produk,
            satuan: prod.satuan,
            hrgUmum: parseFloat(prod.harga_jual_umum),
            hrgAnggota: parseFloat(prod.harga_jual_anggota),
            maxStok: maxStok,
            qty: 1
        });
    }
    renderKeranjang();
}

function ubahQty(id, delta) {
    let item = keranjang.find(x => x.id === id);
    if (item) {
        let newQty = item.qty + delta;
        if (newQty <= 0) {
            hapusItem(id);
        } else if (newQty > item.maxStok) {
            alert('Maksimal stok tersedia: ' + item.maxStok);
        } else {
            item.qty = newQty;
            renderKeranjang();
        }
    }
}

function hapusItem(id) {
    keranjang = keranjang.filter(x => x.id !== id);
    renderKeranjang();
}

function resetKeranjang() {
    keranjang = [];
    renderKeranjang();
}

function renderKeranjang() {
    let tbody = document.getElementById('tbodyKeranjangPOS');
    if (keranjang.length === 0) {
        tbody.innerHTML = '<tr id="emptyRowKeranjang"><td colspan="4" class="text-center py-4 text-muted">Belum ada barang di keranjang.</td></tr>';
        document.getElementById('posSubtotal').innerText = 'Rp 0';
        document.getElementById('posHemat').innerText = 'Rp 0';
        document.getElementById('posTotalAkhir').innerText = 'Rp 0';
        document.getElementById('hiddenItemsJson').value = '[]';
        return;
    }

    let html = '';
    let totalNormal = 0;
    let totalBayar = 0;

    keranjang.forEach(it => {
        let hrgPilih = isAnggota ? it.hrgAnggota : it.hrgUmum;
        let subNormal = it.qty * it.hrgUmum;
        let subPilih = it.qty * hrgPilih;
        totalNormal += subNormal;
        totalBayar += subPilih;

        html += `
            <tr>
                <td>
                    <div class="fw-semibold text-body text-truncate" style="max-width: 140px;">${it.nama}</div>
                    <span class="text-muted tabular-nums" style="font-size: 0.72rem;">@Rp ${hrgPilih.toLocaleString('id-ID')}</span>
                </td>
                <td class="text-center">
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-secondary py-0 px-1" onclick="ubahQty(${it.id}, -1)">-</button>
                        <span class="btn btn-body-secondary py-0 px-2 fw-bold tabular-nums">${it.qty}</span>
                        <button type="button" class="btn btn-outline-secondary py-0 px-1" onclick="ubahQty(${it.id}, 1)">+</button>
                    </div>
                </td>
                <td class="text-end tabular-nums fw-semibold text-body">
                    Rp ${subPilih.toLocaleString('id-ID')}
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-link text-danger p-0" onclick="hapusItem(${it.id})"><i class="bi bi-x-circle"></i></button>
                </td>
            </tr>
        `;
    });

    tbody.innerHTML = html;
    let hemat = totalNormal - totalBayar;
    document.getElementById('posSubtotal').innerText = 'Rp ' + totalNormal.toLocaleString('id-ID');
    document.getElementById('posHemat').innerText = 'Rp ' + hemat.toLocaleString('id-ID');
    document.getElementById('posTotalAkhir').innerText = 'Rp ' + totalBayar.toLocaleString('id-ID');
    document.getElementById('hiddenItemsJson').value = JSON.stringify(keranjang);

    hitungKembalian();
}

function ubahMetodeBayar(m) {
    let box = document.getElementById('boxBayarTunai');
    if (m === 'tunai') {
        box.style.display = 'block';
    } else {
        box.style.display = 'none';
    }
}

function hitungKembalian() {
    let totalText = document.getElementById('posTotalAkhir').innerText.replace(/[^0-9]/g, '');
    let total = parseFloat(totalText) || 0;
    let diterima = parseFloat(document.getElementById('inputUangDiterima').value) || 0;
    let kembali = diterima - total;
    if (kembali >= 0) {
        document.getElementById('inputKembalian').value = 'Rp ' + kembali.toLocaleString('id-ID');
    } else {
        document.getElementById('inputKembalian').value = 'Kurang Rp ' + Math.abs(kembali).toLocaleString('id-ID');
    }
}

function isiUangPas() {
    let totalText = document.getElementById('posTotalAkhir').innerText.replace(/[^0-9]/g, '');
    let total = parseFloat(totalText) || 0;
    document.getElementById('inputUangDiterima').value = total;
    hitungKembalian();
}

function tambahUang(nominal) {
    let cur = parseFloat(document.getElementById('inputUangDiterima').value) || 0;
    document.getElementById('inputUangDiterima').value = cur + nominal;
    hitungKembalian();
}

function validasiCheckoutPOS() {
    if (keranjang.length === 0) {
        alert('Keranjang kasir masih kosong.');
        return false;
    }
    let metode = document.querySelector('input[name="metode_pembayaran"]:checked').value;
    if (metode === 'tunai') {
        let totalText = document.getElementById('posTotalAkhir').innerText.replace(/[^0-9]/g, '');
        let total = parseFloat(totalText) || 0;
        let diterima = parseFloat(document.getElementById('inputUangDiterima').value) || 0;
        if (diterima < total) {
            alert('Uang yang diterima kurang dari total belanja.');
            return false;
        }
    }
    return true;
}
</script>

<?php require_once VIEWS_PATH . '/layouts/footer.php'; ?>

