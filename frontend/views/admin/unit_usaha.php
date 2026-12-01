<?php
/**
 * Panel Manajemen Multi-Unit Usaha KOPMA Mandiri Polinela
 * Proyek: KOPMA Multi-Unit Layanan
 */

require_once dirname(__DIR__, 3) . '/backend/config/app.php';
require_once APP_PATH . '/models/ProdukModel.php';

require_admin();

$pageTitle = 'Unit Usaha Koperasi';
$activePage = 'unit_usaha';
$currentUser = auth_user();
$adminId = (int)$currentUser['id'];

$produkModel = new ProdukModel();

// Handle Form Submissions (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'tambah_unit') {
        $res = $produkModel->createUnitUsaha($_POST);
        set_flash($res['status'] ? 'success' : 'danger', $res['pesan']);
        header('Location: ' . BASE_URL . '/frontend/views/admin/unit_usaha.php');
        exit;
    }

    if ($action === 'edit_unit') {
        $id = (int)($_POST['unit_id'] ?? 0);
        $res = $produkModel->updateUnitUsaha($id, $_POST);
        set_flash($res['status'] ? 'success' : 'danger', $res['pesan']);
        header('Location: ' . BASE_URL . '/frontend/views/admin/unit_usaha.php');
        exit;
    }
}

$units = $produkModel->getUnitUsahaList();

require_once VIEWS_PATH . '/layouts/header.php';
require_once VIEWS_PATH . '/layouts/sidebar_admin.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Manajemen Multi-Unit Layanan Usaha</h4>
        <p class="text-muted small mb-0">Pengaturan sentral gerai retail, jasa percetakan, konveksi kampus, dan gerai PMW KOPMA Mandiri Polinela.</p>
    </div>
    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahUnit">
        <i class="bi bi-shop me-1"></i> + Tambah Unit Usaha Baru
    </button>
</div>

<!-- KARTU GRID UNIT USAHA -->
<div class="row g-3 mb-4">
    <?php foreach ($units as $u): ?>
        <div class="col-md-6 col-xl-3">
            <div class="card h-100 border-0 shadow-sm border-top border-4 <?= ($u['jenis_usaha'] === 'jasa') ? 'border-info' : 'border-primary' ?>">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="badge bg-light text-primary border font-monospace"><?= htmlspecialchars($u['kode_unit']) ?></span>
                        <span class="badge bg-<?= ($u['is_aktif'] == 1) ? 'success' : 'secondary' ?>">
                            <?= ($u['is_aktif'] == 1) ? 'Operasional Aktif' : 'Nonaktif' ?>
                        </span>
                    </div>
                    <h6 class="fw-bold text-navy mb-1"><?= htmlspecialchars($u['nama_unit']) ?></h6>
                    <div class="text-muted small mb-3">
                        <i class="bi bi-geo-alt me-1 text-danger"></i><?= htmlspecialchars($u['lokasi'] ?: 'Kampus Polinela') ?>
                    </div>

                    <div class="bg-light p-2 rounded small mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Jenis Usaha:</span>
                            <span class="fw-semibold text-capitalize text-dark"><?= htmlspecialchars($u['jenis_usaha']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Item Terdaftar:</span>
                            <span class="fw-bold text-primary"><?= (int)$u['total_item_produk'] ?> Produk</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Total Stok Fisik:</span>
                            <span class="fw-bold text-success"><?= number_format((float)$u['total_unit_stok']) ?> Unit</span>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted text-truncate" style="max-width: 140px;">
                            <i class="bi bi-person-badge me-1"></i><?= htmlspecialchars($u['penanggung_jawab'] ?: 'Koordinator Unit') ?>
                        </small>
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick='bukaModalEditUnit(<?= json_encode($u) ?>)'>
                            <i class="bi bi-pencil me-1"></i> Edit
                        </button>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- TABEL DETAIL UNIT USAHA -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h6 class="fw-bold mb-0">Rincian Legalitas & Penanggung Jawab Unit</h6>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th class="ps-3">Kode Unit</th>
                    <th>Nama Unit Usaha</th>
                    <th>Bidang</th>
                    <th>Lokasi Operasional</th>
                    <th>Koordinator / Penanggung Jawab</th>
                    <th class="text-center">Status</th>
                    <th class="text-center pe-3">Aksi</th>
                </tr>
            </thead>
            <tbody class="small">
                <?php foreach ($units as $u): ?>
                    <tr>
                        <td class="ps-3 font-monospace fw-bold text-primary"><?= htmlspecialchars($u['kode_unit']) ?></td>
                        <td class="fw-bold text-dark"><?= htmlspecialchars($u['nama_unit']) ?></td>
                        <td>
                            <span class="badge bg-<?= ($u['jenis_usaha'] === 'jasa') ? 'info-subtle text-info border border-info' : 'primary-subtle text-primary border border-primary' ?>">
                                <?= ucfirst($u['jenis_usaha']) ?>
                            </span>
                        </td>
                        <td class="text-muted"><?= htmlspecialchars($u['lokasi'] ?: '-') ?></td>
                        <td class="fw-semibold text-secondary"><?= htmlspecialchars($u['penanggung_jawab'] ?: '-') ?></td>
                        <td class="text-center">
                            <span class="badge bg-<?= ($u['is_aktif'] == 1) ? 'success' : 'secondary' ?>">
                                <?= ($u['is_aktif'] == 1) ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                        </td>
                        <td class="text-center pe-3">
                            <button type="button" class="btn btn-outline-secondary btn-sm" onclick='bukaModalEditUnit(<?= json_encode($u) ?>)'>
                                <i class="bi bi-pencil"></i> Edit
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL TAMBAH UNIT -->
<div class="modal fade" id="modalTambahUnit" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="<?= BASE_URL ?>/frontend/views/admin/unit_usaha.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="tambah_unit">
                <div class="modal-header modal-header-kopma">
                    <h6 class="modal-title fw-semibold"><i class="bi bi-shop me-2 text-primary"></i>Tambah Unit Usaha KOPMA Baru</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Kode Unit Usaha</label>
                        <input aria-label="Kode Unit Usaha" type="text" name="kode_unit" class="form-control form-control-sm font-monospace" placeholder="Contoh: UNIT-KANTIN (Kosongkan = Otomatis)">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Unit Usaha <span class="text-danger">*</span></label>
                        <input aria-label="Nama Unit Usaha" type="text" name="nama_unit" class="form-control form-control-sm" required placeholder="Contoh: Kopma Mart & Retail GSG">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Jenis Usaha</label>
                        <select aria-label="Jenis Usaha" name="jenis_usaha" class="form-select form-select-sm">
                            <option value="barang">Barang (Retail / Perdagangan Fisik)</option>
                            <option value="jasa">Jasa (Fotokopi / Percetakan / Rental)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Lokasi Operasional</label>
                        <input aria-label="Lokasi Operasional" type="text" name="lokasi" class="form-control form-control-sm" placeholder="Contoh: Lantai Dasar GSG Polinela">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Penanggung Jawab / Koordinator</label>
                        <input aria-label="Penanggung Jawab / Koordinator" type="text" name="penanggung_jawab" class="form-control form-control-sm" placeholder="Contoh: Divisi Usaha Retail Mahasiswa">
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4">Simpan Unit Usaha</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL EDIT UNIT -->
<div class="modal fade" id="modalEditUnit" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="<?= BASE_URL ?>/frontend/views/admin/unit_usaha.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="edit_unit">
                <input type="hidden" name="unit_id" id="edit_unit_id">
                <div class="modal-header modal-header-kopma">
                    <h6 class="modal-title fw-semibold"><i class="bi bi-pencil-square me-2 text-primary"></i>Ubah Unit Usaha</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Kode Unit</label>
                        <input type="text" id="edit_unit_kode" class="form-control form-control-sm font-monospace bg-body-secondary" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Unit Usaha <span class="text-danger">*</span></label>
                        <input type="text" name="nama_unit" id="edit_unit_nama" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Jenis Usaha</label>
                        <select name="jenis_usaha" id="edit_unit_jenis" class="form-select form-select-sm">
                            <option value="barang">Barang (Retail / Perdagangan Fisik)</option>
                            <option value="jasa">Jasa (Fotokopi / Percetakan / Rental)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Lokasi Operasional</label>
                        <input type="text" name="lokasi" id="edit_unit_lokasi" class="form-control form-control-sm">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Penanggung Jawab</label>
                        <input type="text" name="penanggung_jawab" id="edit_unit_pj" class="form-control form-control-sm">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Status Operasional</label>
                        <select name="is_aktif" id="edit_unit_aktif" class="form-select form-select-sm">
                            <option value="1">Aktif Operasional</option>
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
function bukaModalEditUnit(u) {
    document.getElementById('edit_unit_id').value = u.id;
    document.getElementById('edit_unit_kode').value = u.kode_unit;
    document.getElementById('edit_unit_nama').value = u.nama_unit;
    document.getElementById('edit_unit_jenis').value = u.jenis_usaha;
    document.getElementById('edit_unit_lokasi').value = u.lokasi || '';
    document.getElementById('edit_unit_pj').value = u.penanggung_jawab || '';
    document.getElementById('edit_unit_aktif').value = u.is_aktif;

    var modal = new bootstrap.Modal(document.getElementById('modalEditUnit'));
    modal.show();
}
</script>

<?php require_once VIEWS_PATH . '/layouts/footer.php'; ?>

