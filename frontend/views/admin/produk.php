<?php
/**
 * Panel Manajemen Produk & Kategori KOPMA Mandiri Polinela
 * Proyek: KOPMA Multi-Unit Layanan
 */

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/backend/config/app.php';
require_once APP_PATH . '/models/ProdukModel.php';
require_once APP_PATH . '/controllers/produk_handler.php';

require_admin();

$pageTitle = 'Produk & Kategori';
$activePage = 'produk';
$currentUser = auth_user();
$adminId = (int)$currentUser['id'];

$produkModel = new ProdukModel();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    handle_produk_post($produkModel, $adminId);
}

$pageData = fetch_produk_page_data($produkModel, $_GET);
$tab             = $pageData['tab'];
$page            = $pageData['page'];
$offset          = $pageData['offset'];
$filter          = $pageData['filter'];
$hasActiveFilter = $pageData['hasActiveFilter'];
$produkList      = $pageData['produkList'];
$totalProduk     = $pageData['totalProduk'];
$totalPages      = $pageData['totalPages'];
$categories      = $pageData['categories'];
$units           = $pageData['units'];

require_once VIEWS_PATH . '/layouts/header.php';
require_once VIEWS_PATH . '/layouts/sidebar_admin.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="fw-semibold mb-1">Katalog Produk &amp; Kategori</h4>
        <p class="text-muted small mb-0">Kelola produk, stok per unit usaha, dan kategori resmi KOPMA Polinela.</p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahKategori">
            <i class="bi bi-folder-plus me-1"></i> Tambah Kategori
        </button>
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahProduk">
            <i class="bi bi-plus-lg me-1"></i> Tambah Produk Baru
        </button>
    </div>
</div>

<!-- NAV TABS -->
<ul class="nav nav-pills mb-4">
    <li class="nav-item">
        <a class="nav-link <?= ($tab === 'produk') ? 'active' : '' ?>" href="<?= BASE_URL ?>/frontend/views/admin/produk.php?tab=produk">
            <i class="bi bi-box-seam me-1"></i> Daftar Produk (<?= $totalProduk ?>)
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= ($tab === 'kategori') ? 'active' : '' ?>" href="<?= BASE_URL ?>/frontend/views/admin/produk.php?tab=kategori">
            <i class="bi bi-tags me-1"></i> Master Kategori (<?= count($categories) ?>)
        </a>
    </li>
</ul>

<?php if ($tab === 'produk'): ?>
    <!-- TAB 1: DAFTAR PRODUK -->
    <div class="card mb-4">
        <div class="card-body p-3">
            <form method="GET"
                  action="<?= BASE_URL ?>/frontend/views/admin/produk.php"
                  class="row g-2"
                  data-skeleton-target="#produkSkeleton"
                  data-skeleton-hide="#produkTableWrap">
                <input type="hidden" name="tab" value="produk">
                <div class="col-md-5">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-body-secondary"><i class="bi bi-search"></i></span>
                        <input aria-label="Cari kode atau nama produk..." type="text" name="cari" class="form-control" placeholder="Cari kode atau nama produk..." value="<?= htmlspecialchars($filter['cari']) ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <select aria-label="Kategori Id" name="kategori_id" class="form-select form-select-sm">
                        <option value="">Semua Kategori</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int)$cat['id'] ?>" <?= ($filter['kategori_id'] == (int)$cat['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars((string)$cat['nama_kategori']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select aria-label="Is Aktif" name="is_aktif" class="form-select form-select-sm">
                        <option value="">Semua Status</option>
                        <?php foreach (KOPMA_STATUS_PRODUK_OPTIONS as $stVal => $stLabel): ?>
                            <option value="<?= htmlspecialchars((string)$stVal) ?>" <?= ($filter['is_aktif'] === (string)$stVal) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($stLabel) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-primary btn-sm w-100">Filter</button>
                    <a href="<?= BASE_URL ?>/frontend/views/admin/produk.php"
                       class="btn btn-outline-secondary btn-sm"
                       title="Reset"
                       data-skeleton-target="#produkSkeleton"
                       data-skeleton-hide="#produkTableWrap"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <!-- SKELETON LOADER TABEL PRODUK (AKTIF SAAT FILTER / PAGINATION) -->
    <div id="produkSkeleton" class="card d-none" aria-hidden="true">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-3" style="width: 50px;">No</th>
                        <th>Produk</th>
                        <th>Kategori</th>
                        <th class="text-end">Harga Beli (HPP)</th>
                        <th class="text-end">Harga Umum</th>
                        <th class="text-end">Harga Anggota</th>
                        <th class="text-center">Total Stok</th>
                        <th>Sebaran Unit Usaha</th>
                        <th class="text-center">Status</th>
                        <th class="text-center pe-3">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php for ($sk = 0; $sk < 5; $sk++): ?>
                    <tr>
                        <td class="ps-3"><span class="skeleton skeleton-line" style="width: 20px;"></span></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="skeleton skeleton-avatar"></span>
                                <div class="flex-grow-1 min-w-0">
                                    <span class="skeleton skeleton-line mb-2" style="width: 150px;"></span>
                                    <span class="skeleton skeleton-line" style="width: 96px; height: 10px;"></span>
                                </div>
                            </div>
                        </td>
                        <td><span class="skeleton skeleton-line" style="width: 88px;"></span></td>
                        <td><span class="skeleton skeleton-line ms-auto" style="width: 72px;"></span></td>
                        <td><span class="skeleton skeleton-line ms-auto" style="width: 72px;"></span></td>
                        <td><span class="skeleton skeleton-line ms-auto" style="width: 80px;"></span></td>
                        <td><span class="skeleton skeleton-line mx-auto" style="width: 48px;"></span></td>
                        <td><span class="skeleton skeleton-line" style="width: 140px;"></span></td>
                        <td><span class="skeleton skeleton-line mx-auto" style="width: 56px;"></span></td>
                        <td class="pe-3"><span class="skeleton skeleton-line mx-auto" style="width: 64px;"></span></td>
                    </tr>
                    <?php endfor; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div id="produkTableWrap" class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-3" style="width: 50px;">No</th>
                        <th>Produk</th>
                        <th>Kategori</th>
                        <th class="text-end">Harga Beli (HPP)</th>
                        <th class="text-end">Harga Umum</th>
                        <th class="text-end">Harga Anggota</th>
                        <th class="text-center">Total Stok</th>
                        <th>Sebaran Unit Usaha</th>
                        <th class="text-center">Status</th>
                        <th class="text-center pe-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="small">
                    <?php if (empty($produkList)): ?>
                        <tr>
                            <td colspan="10" class="p-0 border-0">
                                <?= render_empty_state([
                                    'icon'            => $hasActiveFilter ? 'bi-search' : 'bi-box-seam',
                                    'title'           => $hasActiveFilter ? 'Produk tidak ditemukan' : 'Belum ada produk terdaftar',
                                    'desc'            => $hasActiveFilter
                                        ? 'Tidak ada produk yang cocok dengan kata kunci atau filter status yang Anda pilih.'
                                        : 'Tambahkan produk pertama untuk mulai mengelola harga dan stok di setiap unit usaha.',
                                    'cta_label'       => $hasActiveFilter ? 'Reset Filter' : 'Tambah Produk Baru',
                                    'cta_icon'        => $hasActiveFilter ? 'bi-arrow-counterclockwise' : 'bi-plus-lg',
                                    'cta_class'       => $hasActiveFilter ? 'btn btn-outline-secondary btn-sm' : 'btn btn-primary btn-sm',
                                    'cta_href'        => $hasActiveFilter ? BASE_URL . '/frontend/views/admin/produk.php' : '',
                                    'cta_modal'       => $hasActiveFilter ? '' : '#modalTambahProduk',
                                    'skeleton_target' => '#produkSkeleton',
                                    'skeleton_hide'   => '#produkTableWrap',
                                ]) ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($produkList as $idx => $p): ?>
                            <tr>
                                <td class="ps-3 text-muted"><?= $offset + $idx + 1 ?></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2 min-w-0">
                                        <?= render_product_thumb($p['foto'] ?? null, (string)$p['nama_produk']) ?>
                                        <div class="produk-title-wrap">
                                            <span class="fw-semibold text-body d-block text-wrap-anywhere"><?= htmlspecialchars((string)$p['nama_produk']) ?></span>
                                            <span class="text-muted small d-block text-wrap-anywhere"><span class="font-monospace"><?= htmlspecialchars((string)$p['kode_produk']) ?></span> &bull; <?= htmlspecialchars((string)$p['satuan']) ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-body-secondary text-wrap-anywhere"><?= htmlspecialchars((string)($p['nama_kategori'] ?? 'Tanpa Kategori')) ?></td>
                                <td class="text-end tabular-nums text-muted"><?= format_rupiah($p['harga_beli']) ?></td>
                                <td class="text-end tabular-nums fw-semibold text-body"><?= format_rupiah($p['harga_jual_umum']) ?></td>
                                <td class="text-end tabular-nums fw-bold text-success">
                                    <?= format_rupiah($p['harga_jual_anggota']) ?>
                                    <small class="d-block text-success-emphasis fw-normal">Hemat <?= format_rupiah((float)$p['harga_jual_umum'] - (float)$p['harga_jual_anggota']) ?></small>
                                </td>
                                <td class="text-center">
                                    <?= render_produk_stok_badge((int)$p['total_stok'], (int)$p['stok_minimum']) ?>
                                </td>
                                <td>
                                    <div class="unit-stock-list tabular-nums">
                                        <?php foreach ($p['stok_units'] as $su): ?>
                                            <span class="unit-stock-item" title="<?= htmlspecialchars((string)$su['nama_unit']) ?>">
                                                <?= htmlspecialchars(str_replace('UNIT-', '', (string)$su['kode_unit'])) ?>: <strong><?= (int)$su['stok'] ?></strong>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="badge <?= ((int)$p['is_aktif'] === 1) ? 'badge-soft-success' : 'bg-secondary-subtle text-secondary' ?>">
                                        <?= ((int)$p['is_aktif'] === 1) ? 'Aktif' : 'Nonaktif' ?>
                                    </span>
                                </td>
                                <td class="text-center pe-3">
                                    <div class="d-inline-flex gap-1">
                                        <button type="button"
                                                class="btn btn-outline-secondary btn-sm js-edit-produk"
                                                title="Edit Produk"
                                                data-produk="<?= encode_json_attr($p) ?>">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <form method="POST"
                                              action="<?= BASE_URL ?>/frontend/views/admin/produk.php"
                                              class="d-inline js-confirm-submit"
                                              data-confirm-title="Hapus Produk?"
                                              data-confirm-text="Produk '<?= htmlspecialchars((string)$p['nama_produk'], ENT_QUOTES, 'UTF-8') ?>' akan dinonaktifkan dan diarsipkan.">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="hapus_produk">
                                            <input type="hidden" name="produk_id" value="<?= (int)$p['id'] ?>">
                                            <button type="submit" class="btn btn-ghost-danger btn-sm" title="Hapus"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <div class="card-footer bg-transparent d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
                <small class="text-muted tabular-nums">Menampilkan <?= count($produkList) ?> dari total <?= $totalProduk ?> produk</small>
                <ul class="pagination pagination-sm mb-0 flex-wrap">
                    <?php
                    $baseQuery = [
                        'tab'         => 'produk',
                        'cari'        => $filter['cari'],
                        'kategori_id' => $filter['kategori_id'],
                        'is_aktif'    => $filter['is_aktif'],
                    ];
                    for ($i = 1; $i <= $totalPages; $i++):
                        $pageUrl = BASE_URL . '/frontend/views/admin/produk.php?' . http_build_query(array_merge($baseQuery, ['page' => $i]));
                    ?>
                        <li class="page-item <?= ($page === $i) ? 'active' : '' ?>">
                            <a class="page-link"
                               href="<?= htmlspecialchars($pageUrl) ?>"
                               data-skeleton-target="#produkSkeleton"
                               data-skeleton-hide="#produkTableWrap"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>

<?php else: ?>
    <!-- TAB 2: MASTER KATEGORI -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0">Daftar Kategori Produk</h6>
                    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahKategori">
                        <i class="bi bi-plus-circle me-1"></i> Tambah Kategori
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-3">Kode</th>
                                <th>Nama Kategori</th>
                                <th>Deskripsi</th>
                                <th class="text-center">Jumlah Produk</th>
                                <th class="text-center pe-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            <?php if (empty($categories)): ?>
                                <tr>
                                    <td colspan="5" class="p-0 border-0">
                                        <?= render_empty_state([
                                            'icon'      => 'bi-tags',
                                            'title'     => 'Belum ada kategori produk',
                                            'desc'      => 'Buat kategori terlebih dahulu untuk mengelompokkan barang dan layanan KOPMA.',
                                            'cta_label' => 'Tambah Kategori',
                                            'cta_icon'  => 'bi-plus-lg',
                                            'cta_class' => 'btn btn-primary btn-sm',
                                            'cta_modal' => '#modalTambahKategori',
                                        ]) ?>
                                    </td>
                                </tr>
                            <?php else: ?>
                            <?php foreach ($categories as $cat): ?>
                                <tr>
                                    <td class="ps-3 font-monospace fw-semibold text-body"><?= htmlspecialchars((string)$cat['kode_kategori']) ?></td>
                                    <td class="fw-semibold text-body text-wrap-anywhere"><?= htmlspecialchars((string)$cat['nama_kategori']) ?></td>
                                    <td class="text-muted text-wrap-anywhere"><?= htmlspecialchars((string)($cat['deskripsi'] ?? '-')) ?></td>
                                    <td class="text-center">
                                        <span class="badge badge-soft-primary tabular-nums px-2"><?= (int)$cat['total_produk'] ?> Item</span>
                                    </td>
                                    <td class="text-center pe-3">
                                        <form method="POST"
                                              action="<?= BASE_URL ?>/frontend/views/admin/produk.php"
                                              class="d-inline js-confirm-submit"
                                              data-confirm-title="Hapus Kategori?"
                                              data-confirm-text="Kategori '<?= htmlspecialchars((string)$cat['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>' akan dihapus permanen.">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="hapus_kategori">
                                            <input type="hidden" name="kategori_id" value="<?= (int)$cat['id'] ?>">
                                            <button type="submit" class="btn btn-ghost-danger btn-sm" <?= ((int)$cat['total_produk'] > 0) ? 'disabled title="Kategori masih memiliki produk"' : '' ?>>
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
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
<?php endif; ?>

<?php
require_once __DIR__ . '/partials/produk_modals.php';
require_once VIEWS_PATH . '/layouts/footer.php';
?>
