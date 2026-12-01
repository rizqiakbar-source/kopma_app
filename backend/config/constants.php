<?php
/**
 * Konstanta Terpusat Aplikasi KOPMA Polinela
 * Menghilangkan nilai magic number, warna, ukuran, dan opsi statis yang hardcoded di view.
 */

declare(strict_types=1);

// 1. Batas Pagination & Query
if (!defined('KOPMA_PAGE_LIMIT_PRODUK')) {
    define('KOPMA_PAGE_LIMIT_PRODUK', 15);
}
if (!defined('KOPMA_KATALOG_LIMIT')) {
    define('KOPMA_KATALOG_LIMIT', 100);
}

// 2. Konfigurasi Unggahan Berkas
if (!defined('KOPMA_UPLOAD_MAX_BYTES')) {
    define('KOPMA_UPLOAD_MAX_BYTES', 3145728); // 3 MB
}
if (!defined('KOPMA_ALLOWED_IMAGE_EXT')) {
    define('KOPMA_ALLOWED_IMAGE_EXT', ['jpg', 'jpeg', 'png', 'webp']);
}
if (!defined('KOPMA_ALLOWED_PRODUK_EXT')) {
    define('KOPMA_ALLOWED_PRODUK_EXT', ['jpg', 'jpeg', 'png', 'webp', 'svg']);
}
if (!defined('KOPMA_ALLOWED_BUKTI_EXT')) {
    define('KOPMA_ALLOWED_BUKTI_EXT', ['jpg', 'jpeg', 'png', 'webp', 'pdf']);
}
if (!defined('KOPMA_ACCEPT_PRODUK_IMAGE')) {
    define('KOPMA_ACCEPT_PRODUK_IMAGE', 'image/jpeg,image/png,image/webp,image/svg+xml');
}
if (!defined('KOPMA_ACCEPT_BUKTI_TRANSFER')) {
    define('KOPMA_ACCEPT_BUKTI_TRANSFER', 'image/jpeg,image/png,image/webp,.pdf');
}

// 3. Nilai Default Produk & Pengaturan
if (!defined('KOPMA_DEFAULT_SATUAN')) {
    define('KOPMA_DEFAULT_SATUAN', 'pcs');
}
if (!defined('KOPMA_DEFAULT_STOK_MIN')) {
    define('KOPMA_DEFAULT_STOK_MIN', 5);
}
if (!defined('KOPMA_DEFAULT_REKENING')) {
    define('KOPMA_DEFAULT_REKENING', 'Bank BSI 7123-456-789 a.n. KOPMA Mandiri Polinela');
}
if (!defined('KOPMA_THUMB_SIZE_PX')) {
    define('KOPMA_THUMB_SIZE_PX', 44);
}
if (!defined('KOPMA_KATALOG_THUMB_MAX_PX')) {
    define('KOPMA_KATALOG_THUMB_MAX_PX', 124);
}

// 4. Opsi Dropdown Statis
if (!defined('KOPMA_STATUS_PRODUK_OPTIONS')) {
    define('KOPMA_STATUS_PRODUK_OPTIONS', [
        '1' => 'Aktif Dijual',
        '0' => 'Nonaktif',
    ]);
}
if (!defined('KOPMA_METODE_BAYAR_OPTIONS')) {
    define('KOPMA_METODE_BAYAR_OPTIONS', [
        'tunai'         => 'Tunai (Bayar saat pengambilan di kasir unit)',
        'transfer_qris' => 'Transfer Bank / QRIS KOPMA',
    ]);
}

