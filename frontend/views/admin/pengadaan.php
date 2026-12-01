<?php
/**
 * Panel Pengadaan Barang & Master Supplier KOPMA Mandiri Polinela
 * Proyek: KOPMA Multi-Unit Layanan
 */

require_once dirname(__DIR__, 3) . '/backend/config/app.php';
require_once APP_PATH . '/models/InventarisModel.php';
require_once APP_PATH . '/models/ProdukModel.php';

require_admin();

$pageTitle = 'Pengadaan & Supplier';
$activePage = 'pengadaan';
$currentUser = auth_user();
$adminId = (int)$currentUser['id'];

$inventarisModel = new InventarisModel();
$produkModel = new ProdukModel();

// Handle Form Submissions (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'tambah_supplier') {
        $res = $inventarisModel->createSupplier($_POST);
        set_flash($res['status'] ? 'success' : 'danger', $res['pesan']);
        header('Location: ' . BASE_URL . '/frontend/views/admin/pengadaan.php?tab=supplier');
        exit;
    }

    if ($action === 'edit_supplier') {
        $id = (int)($_POST['supplier_id'] ?? 0);
        $res = $inventarisModel->updateSupplier($id, $_POST);
        set_flash($res['status'] ? 'success' : 'danger', $res['pesan']);
        header('Location: ' . BASE_URL . '/frontend/views/admin/pengadaan.php?tab=supplier');
        exit;
    }

    if ($action === 'proses_pengadaan') {
        $header = [
            'supplier_id'       => (int)($_POST['supplier_id'] ?? 0),
            'unit_usaha_id'     => (int)($_POST['unit_usaha_id'] ?? 0),
            'tanggal_pengadaan' => $_POST['tanggal_pengadaan'] ?? date('Y-m-d'),
            'catatan'           => trim($_POST['catatan'] ?? '')
        ];

        // Format items dari input dinamis
        $items = [];
        $prodIds = $_POST['item_produk_id'] ?? [];
        $jumlahs = $_POST['item_jumlah'] ?? [];
        $hargas  = $_POST['item_harga'] ?? [];

        foreach ($prodIds as $i => $pid) {
            $pid = (int)$pid;
            $jml = (int)($jumlahs[$i] ?? 0);
            $hrg = (float)($hargas[$i] ?? 0);
            if ($pid > 0 && $jml > 0) {
                $items[] = [
                    'produk_id'    => $pid,
                    'jumlah'       => $jml,
                    'harga_satuan' => $hrg
                ];
            }
        }

        $res = $inventarisModel->createPengadaan($header, $items, $adminId);
        set_flash($res['status'] ? 'success' : 'danger', $res['pesan']);
        header('Location: ' . BASE_URL . '/frontend/views/admin/pengadaan.php?tab=pengadaan');
        exit;
    }
}

$tab = $_GET['tab'] ?? 'pengadaan';

$suppliers = $inventarisModel->getSuppliers();
$riwayatPengadaan = $inventarisModel->getRiwayatPengadaan(40);
$units = $produkModel->getUnitUsahaList();
$produkList = $produkModel->getProdukList([], 100, 0);

require_once VIEWS_PATH . '/layouts/header.php';
require_once VIEWS_PATH . '/layouts/sidebar_admin.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Pengadaan Barang & Manajemen Supplier</h4>
        <p class="text-muted small mb-0">Rantai pasok persediaan, pemesanan ke distributor lokal, dan pencatatan stok masuk otomatis.</p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahSupplier">
            <i class="bi bi-person-plus me-1"></i> Tambah Supplier Baru
        </button>
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalBuatPengadaan">
            <i class="bi bi-cart-plus me-1"></i> + Buat Pengadaan Barang Masuk
        </button>
    </div>
</div>

<!-- NAV TABS -->
<ul class="nav nav-pills mb-4">
    <li class="nav-item">
        <a class="nav-link <?= ($tab === 'pengadaan') ? 'active' : '' ?>" href="<?= BASE_URL ?>/frontend/views/admin/pengadaan.php?tab=pengadaan">
            <i class="bi bi-truck me-1"></i> Riwayat Pengadaan Barang (<?= count($riwayatPengadaan) ?>)
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= ($tab === 'supplier') ? 'active' : '' ?>" href="<?= BASE_URL ?>/frontend/views/admin/pengadaan.php?tab=supplier">
            <i class="bi bi-building me-1"></i> Mitra Supplier (<?= count($suppliers) ?>)
        </a>
    </li>
</ul>

<?php if ($tab === 'pengadaan'): ?>
    <!-- TAB 1: RIWAYAT PENGADAAN -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h6 class="fw-bold mb-0">Daftar Dokumen Pengadaan & Penerimaan Stok</h6>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small">
                    <tr>
                        <th class="ps-3">No. Pengadaan (PO)</th>
                        <th>Tanggal</th>
                        <th>Mitra Supplier</th>
                        <th>Tujuan Unit Usaha</th>
                        <th class="text-center">Item Produk</th>
                        <th class="text-end">Total Biaya (HPP)</th>
                        <th class="text-center">Status</th>
                        <th>Catatan</th>
                        <th class="text-center pe-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="small font-monospace">
                    <?php if (empty($riwayatPengadaan)): ?>
                        <tr><td colspan="9" class="text-center py-4 text-muted font-sans-serif">Belum ada dokumen pengadaan barang.</td></tr>
                    <?php else: ?>
                        <?php foreach ($riwayatPengadaan as $po): ?>
                            <tr>
                                <td class="ps-3 fw-bold text-primary"><?= htmlspecialchars($po['nomor_pengadaan']) ?></td>
                                <td class="text-muted"><?= format_tanggal($po['tanggal_pengadaan']) ?></td>
                                <td class="font-sans-serif fw-bold text-dark"><?= htmlspecialchars($po['nama_supplier']) ?></td>
                                <td><span class="badge bg-light text-navy border font-sans-serif"><?= htmlspecialchars($po['nama_unit']) ?></span></td>
                                <td class="text-center font-sans-serif">
                                    <span class="badge bg-secondary-subtle text-secondary border"><?= $po['total_item'] ?> Macam</span>
                                </td>
                                <td class="text-end fw-bold text-dark"><?= format_rupiah($po['total_biaya']) ?></td>
                                <td class="text-center font-sans-serif">
                                    <span class="badge bg-success-subtle text-success border border-success">
                                        <i class="bi bi-check-circle me-1"></i>Diterima (Stok Masuk)
                                    </span>
                                </td>
                                <td class="font-sans-serif text-muted small"><?= htmlspecialchars($po['catatan'] ?: '-') ?></td>
                                <td class="text-center pe-3 font-sans-serif">
                                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="lihatDetailPO(<?= $po['id'] ?>, '<?= $po['nomor_pengadaan'] ?>')">
                                        <i class="bi bi-eye me-1"></i> Rincian
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php else: ?>
    <!-- TAB 2: MASTER SUPPLIER -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h6 class="fw-bold mb-0">Daftar Mitra Rekanan Distributor & Supplier</h6>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small">
                    <tr>
                        <th class="ps-3">Kode</th>
                        <th>Nama Supplier</th>
                        <th>Kontak Person</th>
                        <th>No. Telepon / WA</th>
                        <th>Email</th>
                        <th>Alamat</th>
                        <th class="text-center">Total PO</th>
                        <th class="text-center pe-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="small">
                    <?php foreach ($suppliers as $s): ?>
                        <tr>
                            <td class="ps-3 font-monospace fw-bold text-primary"><?= htmlspecialchars($s['kode_supplier']) ?></td>
                            <td class="fw-bold text-dark"><?= htmlspecialchars($s['nama_supplier']) ?></td>
                            <td class="text-muted"><?= htmlspecialchars($s['kontak_person'] ?: '-') ?></td>
                            <td class="font-monospace text-dark"><?= htmlspecialchars($s['no_telepon']) ?></td>
                            <td class="text-muted"><?= htmlspecialchars($s['email'] ?: '-') ?></td>
                            <td class="text-muted small" style="max-width: 250px;"><?= htmlspecialchars($s['alamat'] ?: '-') ?></td>
                            <td class="text-center">
                                <span class="badge bg-light text-primary border"><?= $s['total_pengadaan'] ?> Kali</span>
                            </td>
                            <td class="text-center pe-3">
                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick='bukaModalEditSupplier(<?= json_encode($s) ?>)'>
                                    <i class="bi bi-pencil"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<!-- MODAL BUAT PENGADAAN BARU -->
<div class="modal fade" id="modalBuatPengadaan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="<?= BASE_URL ?>/frontend/views/admin/pengadaan.php" id="formPengadaan">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="proses_pengadaan">
                <div class="modal-header modal-header-kopma">
                    <h6 class="modal-title fw-semibold"><i class="bi bi-truck me-2 text-primary"></i>Pencatatan Dokumen Pengadaan Barang Masuk</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Pilih Mitra Supplier <span class="text-danger">*</span></label>
                            <select aria-label="Pilih Mitra Supplier" name="supplier_id" class="form-select form-select-sm" required>
                                <option value="">-- Pilih Rekanan Supplier --</option>
                                <?php foreach ($suppliers as $s): ?>
                                    <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['nama_supplier']) ?> (<?= htmlspecialchars($s['kode_supplier']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Unit Usaha Penerima <span class="text-danger">*</span></label>
                            <select aria-label="Unit Usaha Penerima" name="unit_usaha_id" class="form-select form-select-sm" required>
                                <?php foreach ($units as $u): ?>
                                    <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['nama_unit']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Tanggal Penerimaan</label>
                            <input aria-label="Tanggal Penerimaan" type="date" name="tanggal_pengadaan" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Catatan Pengadaan</label>
                            <input aria-label="Catatan Pengadaan" type="text" name="catatan" class="form-control form-control-sm" placeholder="Contoh: Pengadaan stok awal semester ganjil / restock modul praktikum">
                        </div>
                    </div>

                    <!-- TABEL INPUT ITEM BARANG DINAMIS -->
                    <div class="card border">
                        <div class="card-header bg-light py-2 d-flex justify-content-between align-items-center">
                            <span class="fw-bold small text-navy"><i class="bi bi-list-check me-1"></i>Rincian Item Produk Masuk</span>
                            <button type="button" class="btn btn-success btn-sm py-0 px-2" onclick="tambahBarisItem()">
                                <i class="bi bi-plus-lg me-1"></i> Tambah Item Baris
                            </button>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle mb-0" id="tabelItemPO">
                                <thead class="table-light small">
                                    <tr>
                                        <th>Produk KOPMA</th>
                                        <th style="width: 140px;">Jumlah Masuk</th>
                                        <th style="width: 200px;">Harga Beli Satuan (HPP)</th>
                                        <th style="width: 200px;" class="text-end">Subtotal (Rp)</th>
                                        <th style="width: 50px;" class="text-center">Hapus</th>
                                    </tr>
                                </thead>
                                <tbody id="tbodyItemPO">
                                    <!-- Baris 1 Default -->
                                    <tr class="baris-item">
                                        <td>
                                            <select aria-label="Item Produk Id" name="item_produk_id[]" class="form-select form-select-sm select-prod" required onchange="updateHargaProduk(this)">
                                                <option value="">-- Pilih Produk --</option>
                                                <?php foreach ($produkList as $pr): ?>
                                                    <option value="<?= $pr['id'] ?>" data-harga="<?= (float)$pr['harga_beli'] ?>">
                                                        <?= htmlspecialchars($pr['nama_produk']) ?> (<?= htmlspecialchars($pr['kode_produk']) ?>) - HPP: <?= format_rupiah($pr['harga_beli']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                        <td>
                                            <input aria-label="Item Jumlah" type="number" name="item_jumlah[]" class="form-control form-control-sm text-center input-jml" value="1" min="1" required oninput="hitungTotalPO()">
                                        </td>
                                        <td>
                                            <input aria-label="Item Harga" type="number" step="100" name="item_harga[]" class="form-control form-control-sm font-monospace text-end input-hrg" value="0" min="0" required oninput="hitungTotalPO()">
                                        </td>
                                        <td class="text-end font-monospace fw-bold subtotal-item">Rp 0</td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2" onclick="hapusBarisItem(this)"><i class="bi bi-x"></i></button>
                                        </td>
                                    </tr>
                                </tbody>
                                <tfoot>
                                    <tr class="table-light fw-bold">
                                        <td colspan="3" class="text-end">Total Biaya Pengadaan:</td>
                                        <td class="text-end font-monospace text-primary fs-6" id="totalNilaiPO">Rp 0</td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4 fw-bold">Simpan & Terima Stok Masuk</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL TAMBAH SUPPLIER -->
<div class="modal fade" id="modalTambahSupplier" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="<?= BASE_URL ?>/frontend/views/admin/pengadaan.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="tambah_supplier">
                <div class="modal-header modal-header-kopma">
                    <h6 class="modal-title fw-semibold"><i class="bi bi-building me-2 text-primary"></i>Daftarkan Rekanan Supplier Baru</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Perusahaan / Supplier <span class="text-danger">*</span></label>
                        <input aria-label="Nama Perusahaan / Supplier" type="text" name="nama_supplier" class="form-control form-control-sm" required placeholder="Contoh: CV Mitra Grafika Lampung">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Kontak Person / PIC</label>
                        <input aria-label="Kontak Person / PIC" type="text" name="kontak_person" class="form-control form-control-sm" placeholder="Nama sales / manajer supplier">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nomor Telepon / WhatsApp <span class="text-danger">*</span></label>
                        <input aria-label="Nomor Telepon / WhatsApp" type="text" name="no_telepon" class="form-control form-control-sm" required placeholder="Contoh: 08123456789">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email</label>
                        <input aria-label="Email" type="email" name="email" class="form-control form-control-sm" placeholder="sales@supplier.co.id">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Alamat Lengkap</label>
                        <textarea aria-label="Alamat Lengkap" name="alamat" class="form-control form-control-sm" rows="2" placeholder="Alamat gudang / kantor supplier..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4">Simpan Supplier</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL EDIT SUPPLIER -->
<div class="modal fade" id="modalEditSupplier" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="<?= BASE_URL ?>/frontend/views/admin/pengadaan.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="edit_supplier">
                <input type="hidden" name="supplier_id" id="edit_sup_id">
                <div class="modal-header modal-header-kopma">
                    <h6 class="modal-title fw-semibold"><i class="bi bi-pencil-square me-2 text-primary"></i>Ubah Data Supplier</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Perusahaan / Supplier <span class="text-danger">*</span></label>
                        <input type="text" name="nama_supplier" id="edit_sup_nama" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Kontak Person</label>
                        <input type="text" name="kontak_person" id="edit_sup_kontak" class="form-control form-control-sm">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">No. Telepon <span class="text-danger">*</span></label>
                        <input type="text" name="no_telepon" id="edit_sup_telp" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" name="email" id="edit_sup_email" class="form-control form-control-sm">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Alamat</label>
                        <textarea name="alamat" id="edit_sup_alamat" class="form-control form-control-sm" rows="2"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="is_aktif" id="edit_sup_aktif" class="form-select form-select-sm">
                            <option value="1">Aktif Rekanan</option>
                            <option value="0">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-body-secondary py-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function updateHargaProduk(selectEl) {
    var option = selectEl.options[selectEl.selectedIndex];
    var hrg = parseFloat(option.getAttribute('data-harga')) || 0;
    var row = selectEl.closest('tr');
    row.querySelector('.input-hrg').value = hrg;
    hitungTotalPO();
}

function hitungTotalPO() {
    var rows = document.querySelectorAll('.baris-item');
    var total = 0;
    rows.forEach(function(r) {
        var jml = parseFloat(r.querySelector('.input-jml').value) || 0;
        var hrg = parseFloat(r.querySelector('.input-hrg').value) || 0;
        var sub = jml * hrg;
        total += sub;
        r.querySelector('.subtotal-item').innerText = 'Rp ' + sub.toLocaleString('id-ID');
    });
    document.getElementById('totalNilaiPO').innerText = 'Rp ' + total.toLocaleString('id-ID');
}

function tambahBarisItem() {
    var tbody = document.getElementById('tbodyItemPO');
    var row1 = tbody.querySelector('.baris-item');
    var clone = row1.cloneNode(true);
    clone.querySelector('.input-jml').value = 1;
    clone.querySelector('.input-hrg').value = 0;
    clone.querySelector('.subtotal-item').innerText = 'Rp 0';
    clone.querySelector('.select-prod').selectedIndex = 0;
    tbody.appendChild(clone);
}

function hapusBarisItem(btn) {
    var rows = document.querySelectorAll('.baris-item');
    if (rows.length > 1) {
        btn.closest('tr').remove();
        hitungTotalPO();
    } else {
        alert('Minimal harus ada 1 item barang pengadaan.');
    }
}

function bukaModalEditSupplier(s) {
    document.getElementById('edit_sup_id').value = s.id;
    document.getElementById('edit_sup_nama').value = s.nama_supplier;
    document.getElementById('edit_sup_kontak').value = s.kontak_person || '';
    document.getElementById('edit_sup_telp').value = s.no_telepon;
    document.getElementById('edit_sup_email').value = s.email || '';
    document.getElementById('edit_sup_alamat').value = s.alamat || '';
    document.getElementById('edit_sup_aktif').value = s.is_aktif;

    var modal = new bootstrap.Modal(document.getElementById('modalEditSupplier'));
    modal.show();
}

function lihatDetailPO(id, no) {
    alert('Rincian item pengadaan ' + no + ' tercatat lengkap di basis data KOPMA.');
}
</script>

<?php require_once VIEWS_PATH . '/layouts/footer.php'; ?>

