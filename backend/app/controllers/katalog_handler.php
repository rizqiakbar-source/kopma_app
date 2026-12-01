<?php
/**
 * Handler Request & Data Fetching untuk Halaman Katalog Belanja Anggota
 */

declare(strict_types=1);

/**
 * Tangani checkout mandiri anggota pada anggota/katalog.php.
 */
function handle_katalog_post(PesananModel $pesananModel, int $anggotaId): void
{
    validate_csrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action !== 'checkout_mandiri') {
        return;
    }

    $unitId = (int)($_POST['unit_usaha_id'] ?? 1);
    $metode = (string)($_POST['metode_pembayaran'] ?? 'tunai');
    $catatan = trim((string)($_POST['catatan'] ?? ''));
    $rawItems = json_decode((string)($_POST['cart_json'] ?? '[]'), true);

    $upload = upload_file_kopma($_FILES['bukti_transfer'] ?? [], 'bukti_transfer', 'bukti', KOPMA_ALLOWED_BUKTI_EXT);
    if (!$upload['status']) {
        set_flash('danger', $upload['pesan'] ?? 'Format bukti transfer tidak didukung.');
        header('Location: ' . BASE_URL . '/frontend/views/anggota/katalog.php');
        exit;
    }

    $items = [];
    if (is_array($rawItems)) {
        foreach ($rawItems as $it) {
            if (!is_array($it)) {
                continue;
            }
            $pid = (int)($it['id'] ?? 0);
            $qty = max(1, (int)($it['qty'] ?? 1));
            if ($pid > 0) {
                $items[] = [
                    'produk_id' => $pid,
                    'jumlah'    => $qty,
                ];
            }
        }
    }

    $res = $pesananModel->createPesanan($anggotaId, $unitId, $items, $metode, $upload['path'], $catatan);
    set_flash($res['status'] ? 'success' : 'danger', $res['pesan']);
    header('Location: ' . BASE_URL . '/frontend/views/anggota/pesanan.php');
    exit;
}

/**
 * Ambil data katalog, filter unit/kategori, dan informasi rekening transfer.
 *
 * @return array{
 *   unitId: int,
 *   catId: int,
 *   cari: string,
 *   hasKatalogFilter: bool,
 *   daftarProduk: array<int, array<string, mixed>>,
 *   categories: array<int, array<string, mixed>>,
 *   units: array<int, array<string, mixed>>,
 *   rekeningInfo: string
 * }
 */
function fetch_katalog_page_data(ProdukModel $produkModel, SistemModel $sistemModel, array $query): array
{
    $unitId = max(0, (int)($query['unit_id'] ?? 0));
    $catId = max(0, (int)($query['kategori_id'] ?? 0));
    $cari = trim((string)($query['cari'] ?? ''));

    $filter = ['is_aktif' => 1];
    if ($unitId > 0) {
        $filter['unit_id'] = $unitId;
    }
    if ($catId > 0) {
        $filter['kategori_id'] = $catId;
    }
    if ($cari !== '') {
        $filter['cari'] = $cari;
    }

    $daftarProduk = $produkModel->getProdukList($filter, KOPMA_KATALOG_LIMIT, 0);
    foreach ($daftarProduk as &$pr) {
        $hargaUmum = (float)($pr['harga_jual_umum'] ?? 0);
        $hargaAnggota = (float)($pr['harga_jual_anggota'] ?? 0);
        $pr['hemat_nominal'] = max(0.0, $hargaUmum - $hargaAnggota);
    }
    unset($pr);

    return [
        'unitId'           => $unitId,
        'catId'            => $catId,
        'cari'             => $cari,
        'hasKatalogFilter' => ($unitId > 0 || $catId > 0 || $cari !== ''),
        'daftarProduk'     => $daftarProduk,
        'categories'       => $produkModel->getCategories(),
        'units'            => $produkModel->getUnitUsahaList(),
        'rekeningInfo'     => $sistemModel->getPengaturanValue('rekening_transfer', KOPMA_DEFAULT_REKENING),
    ];
}

