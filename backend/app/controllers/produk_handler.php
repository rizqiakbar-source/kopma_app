<?php
/**
 * Handler Request & Data Fetching untuk Halaman Manajemen Produk & Kategori Admin
 */

declare(strict_types=1);

/**
 * Tangani seluruh form POST pada admin/produk.php lalu redirect dengan flash message.
 */
function handle_produk_post(ProdukModel $produkModel, int $adminId): void
{
    validate_csrf();
    $action = (string)($_POST['action'] ?? '');
    $redirectProduk = BASE_URL . '/frontend/views/admin/produk.php';
    $redirectKategori = $redirectProduk . '?tab=kategori';

    if ($action === 'tambah_produk') {
        $data = [
            'nama_produk'        => trim((string)($_POST['nama_produk'] ?? '')),
            'kode_produk'        => trim((string)($_POST['kode_produk'] ?? '')),
            'kategori_id'        => (int)($_POST['kategori_id'] ?? 0),
            'satuan'             => trim((string)($_POST['satuan'] ?? KOPMA_DEFAULT_SATUAN)),
            'harga_beli'         => (float)($_POST['harga_beli'] ?? 0),
            'harga_jual_umum'    => (float)($_POST['harga_jual_umum'] ?? 0),
            'harga_jual_anggota' => (float)($_POST['harga_jual_anggota'] ?? 0),
            'stok_minimum'       => (int)($_POST['stok_minimum'] ?? KOPMA_DEFAULT_STOK_MIN),
            'deskripsi'          => trim((string)($_POST['deskripsi'] ?? '')),
            'stok_unit'          => is_array($_POST['stok_unit'] ?? null) ? $_POST['stok_unit'] : [],
        ];

        $upload = upload_file_kopma($_FILES['foto'] ?? [], 'produk', 'prod', KOPMA_ALLOWED_PRODUK_EXT);
        if (!$upload['status']) {
            set_flash('danger', $upload['pesan'] ?? 'Gagal mengunggah foto produk.');
            header('Location: ' . $redirectProduk);
            exit;
        }
        if (!empty($upload['path'])) {
            $data['foto'] = $upload['path'];
        }

        $res = $produkModel->createProduk($data, $adminId);
        set_flash($res['status'] ? 'success' : 'danger', $res['pesan']);
        header('Location: ' . $redirectProduk);
        exit;
    }

    if ($action === 'edit_produk') {
        $id = (int)($_POST['produk_id'] ?? 0);
        $data = [
            'nama_produk'        => trim((string)($_POST['nama_produk'] ?? '')),
            'kategori_id'        => (int)($_POST['kategori_id'] ?? 0),
            'satuan'             => trim((string)($_POST['satuan'] ?? KOPMA_DEFAULT_SATUAN)),
            'harga_beli'         => (float)($_POST['harga_beli'] ?? 0),
            'harga_jual_umum'    => (float)($_POST['harga_jual_umum'] ?? 0),
            'harga_jual_anggota' => (float)($_POST['harga_jual_anggota'] ?? 0),
            'stok_minimum'       => (int)($_POST['stok_minimum'] ?? KOPMA_DEFAULT_STOK_MIN),
            'deskripsi'          => trim((string)($_POST['deskripsi'] ?? '')),
            'is_aktif'           => (int)($_POST['is_aktif'] ?? 1),
        ];

        $upload = upload_file_kopma($_FILES['foto'] ?? [], 'produk', 'prod', KOPMA_ALLOWED_PRODUK_EXT);
        if (!$upload['status']) {
            set_flash('danger', $upload['pesan'] ?? 'Gagal mengunggah foto produk.');
            header('Location: ' . $redirectProduk);
            exit;
        }
        if (!empty($upload['path'])) {
            $data['foto'] = $upload['path'];
        }

        $res = $produkModel->updateProduk($id, $data, $adminId);
        set_flash($res['status'] ? 'success' : 'danger', $res['pesan']);
        header('Location: ' . $redirectProduk);
        exit;
    }

    if ($action === 'hapus_produk') {
        $id = (int)($_POST['produk_id'] ?? 0);
        $res = $produkModel->deleteProduk($id, $adminId);
        set_flash($res['status'] ? 'success' : 'danger', $res['pesan']);
        header('Location: ' . $redirectProduk);
        exit;
    }

    if ($action === 'tambah_kategori') {
        $res = $produkModel->createCategory($_POST);
        set_flash($res['status'] ? 'success' : 'danger', $res['pesan']);
        header('Location: ' . $redirectKategori);
        exit;
    }

    if ($action === 'edit_kategori') {
        $id = (int)($_POST['kategori_id'] ?? 0);
        $res = $produkModel->updateCategory($id, $_POST);
        set_flash($res['status'] ? 'success' : 'danger', $res['pesan']);
        header('Location: ' . $redirectKategori);
        exit;
    }

    if ($action === 'hapus_kategori') {
        $id = (int)($_POST['kategori_id'] ?? 0);
        $res = $produkModel->deleteCategory($id);
        set_flash($res['status'] ? 'success' : 'danger', $res['pesan']);
        header('Location: ' . $redirectKategori);
        exit;
    }
}

/**
 * Ambil data terstruktur, filter, dan pagination untuk halaman admin/produk.php.
 *
 * @return array{
 *   tab: string,
 *   page: int,
 *   limit: int,
 *   offset: int,
 *   filter: array{cari: string, kategori_id: int|string, is_aktif: string},
 *   hasActiveFilter: bool,
 *   produkList: array<int, array<string, mixed>>,
 *   totalProduk: int,
 *   totalPages: int,
 *   categories: array<int, array<string, mixed>>,
 *   units: array<int, array<string, mixed>>
 * }
 */
function fetch_produk_page_data(ProdukModel $produkModel, array $query): array
{
    $tab = ($query['tab'] ?? 'produk') === 'kategori' ? 'kategori' : 'produk';
    $page = max(1, (int)($query['page'] ?? 1));
    $limit = KOPMA_PAGE_LIMIT_PRODUK;
    $offset = ($page - 1) * $limit;

    $rawAktif = (string)($query['is_aktif'] ?? '');
    $filter = [
        'cari'        => trim((string)($query['cari'] ?? '')),
        'kategori_id' => !empty($query['kategori_id']) ? (int)$query['kategori_id'] : '',
        'is_aktif'    => in_array($rawAktif, ['0', '1'], true) ? $rawAktif : '',
    ];

    $produkList = $produkModel->getProdukList($filter, $limit, $offset);
    $totalProduk = $produkModel->countProduk($filter);
    $totalPages = (int)ceil($totalProduk / max(1, $limit));

    return [
        'tab'             => $tab,
        'page'            => $page,
        'limit'           => $limit,
        'offset'          => $offset,
        'filter'          => $filter,
        'hasActiveFilter' => ($filter['cari'] !== '' || $filter['kategori_id'] !== '' || $filter['is_aktif'] !== ''),
        'produkList'      => $produkList,
        'totalProduk'     => $totalProduk,
        'totalPages'      => $totalPages,
        'categories'      => $produkModel->getCategories(),
        'units'           => $produkModel->getUnitUsahaList(),
    ];
}

