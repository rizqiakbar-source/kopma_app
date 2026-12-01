<?php
/**
 * Sub-Komponen Tombol Keranjang & Offcanvas Checkout Mandiri Anggota
 * Digunakan oleh: frontend/views/anggota/katalog.php
 */

declare(strict_types=1);
?>
<!-- FLOATING CART BUTTON (DESKTOP BOTTOM RIGHT) -->
<button type="button" class="btn btn-primary rounded-pill position-fixed bottom-0 end-0 m-3 m-md-4 px-3 py-2 d-none d-md-flex align-items-center gap-2 z-3" style="min-height: 44px; box-shadow: var(--kopma-modal-shadow);" data-bs-toggle="offcanvas" data-bs-target="#offcanvasCart">
    <i class="bi bi-bag-check fs-5"></i>
    <span class="fw-medium">Keranjang</span>
    <span class="badge bg-white text-dark kta-surface-keep rounded-pill tabular-nums" id="cartCountBadge">0</span>
</button>

<!-- OFFCANVAS KERANJANG BELANJA -->
<div class="offcanvas offcanvas-end offcanvas-cart" tabindex="-1" id="offcanvasCart" aria-labelledby="offcanvasCartLabel">
    <div class="offcanvas-header modal-header-kopma">
        <h6 class="offcanvas-title fw-semibold" id="offcanvasCartLabel"><i class="bi bi-bag-check me-2"></i>Keranjang Belanja Mandiri</h6>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column justify-content-between p-3">
        <div class="flex-grow-1 overflow-auto mb-3" id="cartListContainer">
            <div id="cartEmptyState">
                <?= render_empty_state([
                    'icon'        => 'bi-bag',
                    'title'       => 'Keranjang belanja kosong',
                    'desc'        => 'Tambahkan produk dari katalog untuk mulai membuat pesanan mandiri.',
                    'compact'     => true,
                    'cta_label'   => 'Jelajahi Katalog',
                    'cta_dismiss' => 'offcanvas',
                ]) ?>
            </div>
            <ul class="list-group list-group-flush small" id="cartItemList"></ul>
        </div>

        <!-- CHECKOUT AREA -->
        <div class="border-top pt-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="text-muted small">Subtotal:</span>
                <span class="fw-bold tabular-nums" id="cartSubtotal">Rp 0</span>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="fw-bold text-navy fs-6">Total Pembayaran:</span>
                <span class="fs-4 fw-bold tabular-nums text-navy" id="cartTotal">Rp 0</span>
            </div>

            <!-- FORM CHECKOUT MANDIRI -->
            <form method="POST" action="<?= BASE_URL ?>/frontend/views/anggota/katalog.php" enctype="multipart/form-data" id="formCheckoutMandiri" onsubmit="return validateCheckoutMandiri()">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="checkout_mandiri">
                <input type="hidden" name="cart_json" id="hiddenCartJson" value="">

                <div class="mb-2">
                    <label for="cartUnitUsaha" class="form-label small fw-semibold mb-1">Ambil Pesanan di Gerai Unit:</label>
                    <select id="cartUnitUsaha" name="unit_usaha_id" class="form-select form-select-sm" required>
                        <?php foreach ($units as $u): ?>
                            <option value="<?= (int)$u['id'] ?>" <?= ($unitId > 0 && $unitId == (int)$u['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars((string)$u['nama_unit']) ?> (<?= htmlspecialchars((string)$u['lokasi']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-2">
                    <label for="cartMetodeBayar" class="form-label small fw-semibold mb-1">Metode Pembayaran:</label>
                    <select name="metode_pembayaran" id="cartMetodeBayar" class="form-select form-select-sm" onchange="checkMetodeCart(this.value)" required>
                        <?php foreach (KOPMA_METODE_BAYAR_OPTIONS as $mVal => $mLabel): ?>
                            <option value="<?= htmlspecialchars($mVal) ?>"><?= htmlspecialchars($mLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div id="cartBoxQris" class="mb-2 bg-body-secondary p-2 rounded border" style="display: none;">
                    <label for="cartBuktiTransfer" class="form-label small fw-semibold mb-1">Unggah Bukti Transfer / QRIS:</label>
                    <input type="file" id="cartBuktiTransfer" name="bukti_transfer" class="form-control form-control-sm" accept="<?= htmlspecialchars(KOPMA_ACCEPT_BUKTI_TRANSFER) ?>">
                    <div class="form-text">Transfer ke: <strong><?= htmlspecialchars($rekeningInfo) ?></strong></div>
                </div>

                <div class="mb-3">
                    <label for="cartCatatan" class="form-label small fw-semibold mb-1">Catatan Pesanan (Opsional):</label>
                    <input type="text" id="cartCatatan" name="catatan" class="form-control form-control-sm" placeholder="Contoh: Pengambilan jam istirahat kuliah">
                </div>

                <button type="submit" class="btn btn-primary w-100 fw-medium py-2" id="btnSubmitCart" disabled>
                    <i class="bi bi-check-circle me-1"></i> Kirim Pesanan Sekarang
                </button>
            </form>
        </div>
    </div>
</div>

