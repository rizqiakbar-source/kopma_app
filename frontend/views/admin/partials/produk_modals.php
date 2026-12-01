<?php
/**
 * Sub-Komponen Modal Manajemen Produk & Kategori
 * Digunakan oleh: frontend/views/admin/produk.php
 */

declare(strict_types=1);
?>
<!-- MODAL TAMBAH PRODUK -->
<div class="modal fade" id="modalTambahProduk" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="<?= BASE_URL ?>/frontend/views/admin/produk.php" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="tambah_produk">
                <div class="modal-header modal-header-kopma">
                    <h6 class="modal-title fw-semibold"><i class="bi bi-box-seam me-2"></i>Tambah Produk Baru</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Kode Produk / Barcode</label>
                            <input aria-label="Kode Produk / Barcode" type="text" name="kode_produk" class="form-control font-monospace" placeholder="Contoh: BRG-ATK-001 (Kosong = otomatis)">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Kategori <span class="text-danger">*</span></label>
                            <select aria-label="Kategori" name="kategori_id" class="form-select" required>
                                <option value="">Pilih kategori</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= (int)$cat['id'] ?>"><?= htmlspecialchars((string)$cat['nama_kategori']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-8">
                            <label class="form-label small fw-semibold">Nama Produk <span class="text-danger">*</span></label>
                            <input aria-label="Nama Produk" type="text" name="nama_produk" class="form-control" required placeholder="Contoh: Buku Tulis Spiral Polinela A5">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Satuan Barang <span class="text-danger">*</span></label>
                            <input aria-label="Satuan Barang" type="text" name="satuan" class="form-control" required value="<?= htmlspecialchars(KOPMA_DEFAULT_SATUAN) ?>" placeholder="pcs, rim, buku, lembar">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Harga Beli / HPP (Rp) <span class="text-danger">*</span></label>
                            <input aria-label="Harga Beli / HPP (Rp)" type="number" step="100" name="harga_beli" class="form-control tabular-nums" required placeholder="0">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Harga Jual Umum (Rp) <span class="text-danger">*</span></label>
                            <input aria-label="Harga Jual Umum (Rp)" type="number" step="100" name="harga_jual_umum" class="form-control tabular-nums fw-semibold" required placeholder="0">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Harga Khusus Anggota (Rp) <span class="text-danger">*</span></label>
                            <input aria-label="Harga Khusus Anggota (Rp)" type="number" step="100" name="harga_jual_anggota" class="form-control tabular-nums text-success fw-bold" required placeholder="0">
                            <div class="form-text">Harga khusus untuk anggota aktif.</div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Stok Minimum Peringatan</label>
                            <input aria-label="Stok Minimum Peringatan" type="number" name="stok_minimum" class="form-control" value="<?= (int)KOPMA_DEFAULT_STOK_MIN ?>" min="1">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Upload Foto Produk</label>
                            <input aria-label="Upload Foto Produk" type="file" name="foto" class="form-control" accept="<?= htmlspecialchars(KOPMA_ACCEPT_PRODUK_IMAGE) ?>">
                        </div>

                        <div class="col-12">
                            <div class="bg-body-secondary p-3 rounded border">
                                <label class="form-label small fw-bold text-navy mb-2"><i class="bi bi-shop me-1"></i>Alokasi Stok Awal per Unit Usaha</label>
                                <div class="row g-2">
                                    <?php foreach ($units as $u): ?>
                                        <div class="col-md-6">
                                            <div class="input-group input-group-sm">
                                                <span class="input-group-text bg-body-tertiary unit-stok-label text-wrap-anywhere"><?= htmlspecialchars((string)$u['nama_unit']) ?></span>
                                                <input aria-label="Stok Unit" type="number" name="stok_unit[<?= (int)$u['id'] ?>]" class="form-control text-end tabular-nums" value="0" min="0">
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold">Deskripsi / Spesifikasi Produk</label>
                            <textarea aria-label="Deskripsi / Spesifikasi Produk" name="deskripsi" class="form-control" rows="2" placeholder="Keterangan bahan atau spesifikasi produk..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-body-secondary py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4">Simpan Produk</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL EDIT PRODUK -->
<div class="modal fade" id="modalEditProduk" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="<?= BASE_URL ?>/frontend/views/admin/produk.php" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="edit_produk">
                <input type="hidden" name="produk_id" id="edit_produk_id">
                <div class="modal-header modal-header-kopma">
                    <h6 class="modal-title fw-semibold"><i class="bi bi-pencil-square me-2"></i>Ubah Data Produk</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Kode Produk</label>
                            <input type="text" id="edit_kode_produk" class="form-control font-monospace bg-body-secondary" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Kategori</label>
                            <select name="kategori_id" id="edit_kategori_id" class="form-select" required>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= (int)$cat['id'] ?>"><?= htmlspecialchars((string)$cat['nama_kategori']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold">Nama Produk</label>
                            <input type="text" name="nama_produk" id="edit_nama_produk" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Satuan</label>
                            <input type="text" name="satuan" id="edit_satuan" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">HPP Beli (Rp)</label>
                            <input type="number" step="100" name="harga_beli" id="edit_harga_beli" class="form-control tabular-nums" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Harga Umum (Rp)</label>
                            <input type="number" step="100" name="harga_jual_umum" id="edit_harga_jual_umum" class="form-control tabular-nums" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Harga Anggota (Rp)</label>
                            <input type="number" step="100" name="harga_jual_anggota" id="edit_harga_jual_anggota" class="form-control tabular-nums text-success fw-bold" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Stok Minimum Peringatan</label>
                            <input type="number" name="stok_minimum" id="edit_stok_minimum" class="form-control" min="1">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Status Penjualan</label>
                            <select name="is_aktif" id="edit_is_aktif" class="form-select">
                                <?php foreach (KOPMA_STATUS_PRODUK_OPTIONS as $stVal => $stLabel): ?>
                                    <option value="<?= htmlspecialchars((string)$stVal) ?>"><?= htmlspecialchars($stLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Ganti Foto Produk (Kosongkan jika tidak diubah)</label>
                            <input aria-label="Ganti Foto Produk (Kosongkan jika tidak diubah)" type="file" name="foto" class="form-control" accept="<?= htmlspecialchars(KOPMA_ACCEPT_PRODUK_IMAGE) ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Deskripsi</label>
                            <textarea name="deskripsi" id="edit_deskripsi" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-body-secondary py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL TAMBAH KATEGORI -->
<div class="modal fade" id="modalTambahKategori" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="<?= BASE_URL ?>/frontend/views/admin/produk.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="tambah_kategori">
                <div class="modal-header modal-header-kopma">
                    <h6 class="modal-title fw-semibold"><i class="bi bi-folder-plus me-2"></i>Tambah Kategori Produk</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Kode Kategori</label>
                        <input aria-label="Kode Kategori" type="text" name="kode_kategori" class="form-control font-monospace" placeholder="Contoh: KAT-ATK (Kosong = otomatis)">
                        <div class="form-text">Opsional. Jika dikosongkan, kode dibuat otomatis.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Kategori <span class="text-danger">*</span></label>
                        <input aria-label="Nama Kategori" type="text" name="nama_kategori" class="form-control" required placeholder="Contoh: Buku & ATK">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Deskripsi</label>
                        <textarea aria-label="Deskripsi" name="deskripsi" class="form-control" rows="3" placeholder="Keterangan kategori..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-body-secondary py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4">Simpan Kategori</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('click', function (e) {
    const btn = e.target.closest('.js-edit-produk');
    if (!btn) return;
    try {
        const produk = JSON.parse(btn.dataset.produk || '{}');
        if (produk && produk.id) {
            bukaModalEdit(produk);
        }
    } catch (err) {
        console.error('Gagal membaca data produk:', err);
    }
});

function setFieldVal(id, value) {
    const el = document.getElementById(id);
    if (el) {
        el.value = value ?? '';
    }
}

function bukaModalEdit(p) {
    setFieldVal('edit_produk_id', p.id);
    setFieldVal('edit_kode_produk', p.kode_produk);
    setFieldVal('edit_nama_produk', p.nama_produk);
    setFieldVal('edit_kategori_id', p.kategori_id);
    setFieldVal('edit_satuan', p.satuan);
    setFieldVal('edit_harga_beli', p.harga_beli);
    setFieldVal('edit_harga_jual_umum', p.harga_jual_umum);
    setFieldVal('edit_harga_jual_anggota', p.harga_jual_anggota);
    setFieldVal('edit_stok_minimum', p.stok_minimum);
    setFieldVal('edit_is_aktif', p.is_aktif);
    setFieldVal('edit_deskripsi', p.deskripsi || '');

    const modalEl = document.getElementById('modalEditProduk');
    if (modalEl && typeof bootstrap !== 'undefined') {
        new bootstrap.Modal(modalEl).show();
    }
}
</script>

