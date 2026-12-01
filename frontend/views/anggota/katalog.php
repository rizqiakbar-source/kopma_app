<?php
/**
 * Katalog Produk & Belanja Mandiri Anggota KOPMA Mandiri Polinela
 * Proyek: KOPMA Multi-Unit Layanan
 */

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/backend/config/app.php';
require_once APP_PATH . '/models/ProdukModel.php';
require_once APP_PATH . '/models/PesananModel.php';
require_once APP_PATH . '/models/SistemModel.php';
require_once APP_PATH . '/controllers/katalog_handler.php';

require_anggota();

$pageTitle = 'Katalog Produk & Belanja';
$activePage = 'katalog';
$currentUser = auth_user();
$anggota = $currentUser['anggota'] ?? [];
$anggotaId = (int)($anggota['id'] ?? 0);

$produkModel = new ProdukModel();
$pesananModel = new PesananModel();
$sistemModel = new SistemModel();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    handle_katalog_post($pesananModel, $anggotaId);
}

$katalogData      = fetch_katalog_page_data($produkModel, $sistemModel, $_GET);
$unitId           = $katalogData['unitId'];
$catId            = $katalogData['catId'];
$cari             = $katalogData['cari'];
$hasKatalogFilter = $katalogData['hasKatalogFilter'];
$daftarProduk     = $katalogData['daftarProduk'];
$categories       = $katalogData['categories'];
$units            = $katalogData['units'];
$rekeningInfo     = $katalogData['rekeningInfo'];

require_once VIEWS_PATH . '/layouts/header.php';
require_once VIEWS_PATH . '/layouts/navbar_anggota.php';
?>

<div class="row mb-4 align-items-center">
    <div class="col-md-8">
        <h4 class="fw-bold mb-1 text-navy">Katalog Produk &amp; Layanan Mandiri</h4>
        <p class="text-muted small mb-0">Pesan kebutuhan kuliah dan harian lebih hemat dengan harga anggota KOPMA Polinela.</p>
    </div>
    <div class="col-md-4 text-md-end mt-2 mt-md-0 d-flex align-items-center justify-content-between justify-content-md-end gap-2">
        <span class="badge badge-soft-success px-3 py-2">
            <i class="bi bi-patch-check-fill me-1"></i> Harga Anggota Aktif
        </span>
        <button type="button" class="btn btn-primary btn-sm rounded-pill d-inline-flex d-md-none align-items-center gap-2 px-3 py-2" data-bs-toggle="offcanvas" data-bs-target="#offcanvasCart">
            <i class="bi bi-bag-check"></i>
            <span class="fw-medium">Keranjang</span>
            <span class="badge bg-white text-dark kta-surface-keep rounded-pill tabular-nums" id="cartCountBadgeMobile">0</span>
        </button>
    </div>
</div>

<!-- FILTER BAR -->
<div class="card mb-4">
    <div class="card-body p-3">
        <form method="GET"
              action="<?= BASE_URL ?>/frontend/views/anggota/katalog.php"
              class="row g-2 align-items-center"
              data-skeleton-target="#katalogSkeleton"
              data-skeleton-hide="#katalogGrid">
            <div class="col-md-4">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-body-secondary"><i class="bi bi-search"></i></span>
                    <input type="text" name="cari" aria-label="Cari produk katalog" class="form-control" placeholder="Cari buku, modul, ATK, jas almamater, kuliner PMW..." value="<?= htmlspecialchars($cari) ?>">
                </div>
            </div>
            <div class="col-md-3">
                <select name="unit_id" aria-label="Filter unit layanan" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="0">Semua Unit Layanan</option>
                    <?php foreach ($units as $u): ?>
                        <option value="<?= (int)$u['id'] ?>" <?= ($unitId == (int)$u['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars((string)$u['nama_unit']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <select name="kategori_id" aria-label="Filter kategori produk" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int)$cat['id'] ?>" <?= ($catId == (int)$cat['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars((string)$cat['nama_kategori']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm w-100">Cari</button>
                <a href="<?= BASE_URL ?>/frontend/views/anggota/katalog.php"
                   class="btn btn-outline-secondary btn-sm"
                   title="Reset"
                   data-skeleton-target="#katalogSkeleton"
                   data-skeleton-hide="#katalogGrid"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- SKELETON LOADER KATALOG (AKTIF SAAT FILTER / PENCARIAN) -->
<div id="katalogSkeleton" class="row g-4 mb-4 katalog-grid d-none" aria-hidden="true">
    <?php for ($sk = 0; $sk < 8; $sk++): ?>
        <div class="col-6 col-md-4 col-xl-3 min-w-0">
            <div class="card h-100 overflow-hidden">
                <div class="skeleton skeleton-thumb"></div>
                <div class="card-body p-4 d-flex flex-column justify-content-between gap-3">
                    <div>
                        <span class="skeleton skeleton-line mb-2" style="width: 55%;"></span>
                        <span class="skeleton skeleton-line-lg mb-2" style="width: 90%;"></span>
                        <span class="skeleton skeleton-line mb-1" style="width: 100%;"></span>
                        <span class="skeleton skeleton-line" style="width: 72%;"></span>
                    </div>
                    <div>
                        <span class="skeleton skeleton-line-lg mb-3" style="width: 48%;"></span>
                        <span class="skeleton skeleton-btn"></span>
                    </div>
                </div>
            </div>
        </div>
    <?php endfor; ?>
</div>

<!-- GRID PRODUK -->
<div id="katalogGrid" class="row g-4 mb-4 katalog-grid">
    <?php if (empty($daftarProduk)): ?>
        <div class="col-12">
            <div class="card">
                <?= render_empty_state([
                    'icon'            => $hasKatalogFilter ? 'bi-search' : 'bi-bag',
                    'title'           => $hasKatalogFilter ? 'Produk tidak ditemukan' : 'Katalog masih kosong',
                    'desc'            => $hasKatalogFilter
                        ? 'Tidak ada produk yang sesuai dengan kata kunci, unit layanan, atau kategori yang dipilih.'
                        : 'Produk aktif KOPMA Mandiri Polinela belum tersedia saat ini.',
                    'cta_label'       => $hasKatalogFilter ? 'Tampilkan Semua Produk' : 'Kembali ke Beranda',
                    'cta_icon'        => $hasKatalogFilter ? 'bi-arrow-counterclockwise' : '',
                    'cta_href'        => $hasKatalogFilter
                        ? BASE_URL . '/frontend/views/anggota/katalog.php'
                        : BASE_URL . '/frontend/views/anggota/dashboard.php',
                    'skeleton_target' => $hasKatalogFilter ? '#katalogSkeleton' : '',
                    'skeleton_hide'   => $hasKatalogFilter ? '#katalogGrid' : '',
                ]) ?>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($daftarProduk as $pr):
            $hemat = (float)($pr['hemat_nominal'] ?? 0);
            $cartPayload = [
                'id'                 => (int)$pr['id'],
                'nama_produk'        => (string)$pr['nama_produk'],
                'kode_produk'        => (string)$pr['kode_produk'],
                'harga_jual_anggota' => (float)$pr['harga_jual_anggota'],
            ];
        ?>
            <div class="col-12 col-sm-6 col-md-4 col-xl-3 min-w-0">
                <div class="card card-katalog h-100 overflow-hidden d-flex flex-column justify-content-between min-w-0">
                    <div class="katalog-thumb p-3 d-flex flex-column justify-content-between <?= !empty($pr['foto']) ? 'is-loading' : '' ?>">
                        <div class="d-flex justify-content-end mb-2" style="min-height: 22px;">
                            <?php if ($hemat > 0): ?>
                                <span class="badge bg-danger tabular-nums">
                                    Hemat <?= format_rupiah($hemat) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="text-center d-flex align-items-center justify-content-center flex-grow-1">
                            <?php if (!empty($pr['foto'])): ?>
                                <img src="<?= htmlspecialchars(get_upload_url((string)$pr['foto'])) ?>"
                                     alt="<?= htmlspecialchars((string)$pr['nama_produk']) ?>"
                                     width="<?= (int)KOPMA_KATALOG_THUMB_MAX_PX ?>"
                                     height="<?= (int)KOPMA_KATALOG_THUMB_MAX_PX ?>"
                                     loading="lazy"
                                     onload="this.closest('.katalog-thumb').classList.remove('is-loading')"
                                     onerror="this.closest('.katalog-thumb').classList.remove('is-loading')"
                                     style="max-height: <?= (int)KOPMA_KATALOG_THUMB_MAX_PX ?>px; max-width: 100%; object-fit: contain;">
                            <?php else: ?>
                                <i class="bi bi-box-seam text-secondary fs-1"></i>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="card-body p-3 p-md-4 d-flex flex-column justify-content-between min-w-0">
                        <div class="min-w-0">
                            <div class="small text-muted mb-1 text-truncate">
                                <?= htmlspecialchars((string)($pr['nama_kategori'] ?? 'KOPMA')) ?> &bull; <?= htmlspecialchars((string)($pr['satuan'] ?? KOPMA_DEFAULT_SATUAN)) ?>
                            </div>
                            <h6 class="fw-semibold text-body mb-2 text-truncate" title="<?= htmlspecialchars((string)$pr['nama_produk']) ?>">
                                <?= htmlspecialchars((string)$pr['nama_produk']) ?>
                            </h6>
                            <?php if (!empty($pr['deskripsi'])): ?>
                                <p class="text-muted small mb-3 line-clamp-2 text-wrap-anywhere">
                                    <?= htmlspecialchars((string)$pr['deskripsi']) ?>
                                </p>
                            <?php endif; ?>
                        </div>

                        <div class="pt-2 min-w-0">
                            <div class="d-flex flex-wrap align-items-baseline gap-1 gap-sm-2 mb-3">
                                <span class="fs-5 fw-semibold text-body tabular-nums"><?= format_rupiah($pr['harga_jual_anggota']) ?></span>
                                <?php if ($hemat > 0): ?>
                                    <span class="small text-muted text-decoration-line-through tabular-nums"><?= format_rupiah($pr['harga_jual_umum']) ?></span>
                                <?php endif; ?>
                            </div>

                            <button type="button"
                                    class="btn btn-outline-secondary btn-sm w-100 fw-medium js-add-cart"
                                    data-produk="<?= encode_json_attr($cartPayload) ?>">
                                <i class="bi bi-cart-plus me-1"></i> Masukkan Keranjang
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/partials/katalog_cart_offcanvas.php'; ?>

<script>
const KATALOG_CONFIG = Object.freeze({
    STORAGE_KEY: 'kopma_cart_anggota_<?= $anggotaId ?>',
    EMPTY_WARNING: 'Keranjang belanja masih kosong.',
    ADDED_SUFFIX: ' ditambahkan ke keranjang'
});

let cart = [];

function loadCartFromStorage() {
    try {
        const saved = localStorage.getItem(KATALOG_CONFIG.STORAGE_KEY);
        const parsed = saved ? JSON.parse(saved) : [];
        if (Array.isArray(parsed)) {
            cart = parsed.filter(it => it && Number(it.id) > 0 && Number(it.qty) > 0);
        }
    } catch (err) {
        cart = [];
    }
    renderCart();
}

function saveCartToStorage() {
    try {
        localStorage.setItem(KATALOG_CONFIG.STORAGE_KEY, JSON.stringify(cart));
    } catch (err) {
        // Abaikan jika storage diblokir browser
    }
}

document.addEventListener('DOMContentLoaded', loadCartFromStorage);

document.addEventListener('click', function (e) {
    const btn = e.target.closest('.js-add-cart');
    if (!btn) return;
    try {
        const produk = JSON.parse(btn.dataset.produk || '{}');
        if (produk && produk.id) {
            tambahKeKeranjang(produk);
        }
    } catch (err) {
        console.error('Gagal memuat data produk:', err);
    }
});

function tambahKeKeranjang(p) {
    const prodId = Number(p.id) || 0;
    if (prodId <= 0) return;

    const exist = cart.find(x => Number(x.id) === prodId);
    if (exist) {
        exist.qty += 1;
    } else {
        cart.push({
            id: prodId,
            nama: String(p.nama_produk || ''),
            kode: String(p.kode_produk || ''),
            harga: Number(p.harga_jual_anggota) || 0,
            qty: 1
        });
    }
    saveCartToStorage();
    renderCart();
    tampilToast('success', String(p.nama_produk || 'Produk') + KATALOG_CONFIG.ADDED_SUFFIX);
}

function updateCartQty(id, delta) {
    const item = cart.find(x => Number(x.id) === Number(id));
    if (!item) return;
    item.qty = (Number(item.qty) || 0) + Number(delta);
    if (item.qty <= 0) {
        cart = cart.filter(x => Number(x.id) !== Number(id));
    }
    saveCartToStorage();
    renderCart();
}

function removeCartItem(id) {
    cart = cart.filter(x => Number(x.id) !== Number(id));
    saveCartToStorage();
    renderCart();
}

function renderCart() {
    const listEl = document.getElementById('cartItemList');
    const emptyEl = document.getElementById('cartEmptyState');
    const badge = document.getElementById('cartCountBadge');
    const badgeMobile = document.getElementById('cartCountBadgeMobile');
    const btnSubmit = document.getElementById('btnSubmitCart');
    const subEl = document.getElementById('cartSubtotal');
    const totEl = document.getElementById('cartTotal');
    const jsonEl = document.getElementById('hiddenCartJson');
    if (!listEl || !emptyEl || !badge || !btnSubmit || !subEl || !totEl || !jsonEl) return;

    const totalQty = cart.reduce((acc, x) => acc + (Number(x.qty) || 0), 0);
    badge.innerText = String(totalQty);
    if (badgeMobile) badgeMobile.innerText = String(totalQty);

    if (cart.length === 0) {
        emptyEl.style.display = 'block';
        listEl.innerHTML = '';
        subEl.innerText = 'Rp 0';
        totEl.innerText = 'Rp 0';
        jsonEl.value = '[]';
        btnSubmit.disabled = true;
        return;
    }

    emptyEl.style.display = 'none';
    btnSubmit.disabled = false;

    let html = '';
    let total = 0;

    cart.forEach(it => {
        const qty = Number(it.qty) || 0;
        const harga = Number(it.harga) || 0;
        const sub = qty * harga;
        total += sub;
        const safeNama = escapeHtml(it.nama);
        html += `
            <li class="list-group-item d-flex justify-content-between align-items-center gap-2 px-0 py-2">
                <div class="flex-grow-1 min-w-0">
                    <strong class="d-block text-truncate text-body">${safeNama}</strong>
                    <small class="text-muted tabular-nums">@Rp ${harga.toLocaleString('id-ID')}</small>
                </div>
                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-secondary py-0 px-2" onclick="updateCartQty(${Number(it.id)}, -1)" aria-label="Kurangi jumlah">-</button>
                        <span class="btn btn-body-secondary py-0 px-2 fw-bold tabular-nums">${qty}</span>
                        <button type="button" class="btn btn-outline-secondary py-0 px-2" onclick="updateCartQty(${Number(it.id)}, 1)" aria-label="Tambah jumlah">+</button>
                    </div>
                    <span class="fw-semibold tabular-nums text-body text-end" style="min-width: 72px;">Rp ${sub.toLocaleString('id-ID')}</span>
                    <button type="button" class="btn btn-ghost-danger btn-sm p-1" onclick="removeCartItem(${Number(it.id)})" aria-label="Hapus item"><i class="bi bi-trash"></i></button>
                </div>
            </li>
        `;
    });

    listEl.innerHTML = html;
    const formattedTotal = 'Rp ' + total.toLocaleString('id-ID');
    subEl.innerText = formattedTotal;
    totEl.innerText = formattedTotal;
    jsonEl.value = JSON.stringify(cart);
}

function checkMetodeCart(m) {
    const box = document.getElementById('cartBoxQris');
    if (box) {
        box.style.display = (m === 'transfer_qris') ? 'block' : 'none';
    }
}

function validateCheckoutMandiri() {
    if (cart.length === 0) {
        tampilToast('warning', KATALOG_CONFIG.EMPTY_WARNING);
        return false;
    }
    try {
        localStorage.removeItem(KATALOG_CONFIG.STORAGE_KEY);
    } catch (err) {}
    return true;
}
</script>

<?php require_once VIEWS_PATH . '/layouts/footer.php'; ?>
