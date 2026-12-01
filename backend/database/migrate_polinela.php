<?php
/**
 * Migrasi & Sinkronisasi Data Otentik KOPMA Mandiri Polinela
 * Proyek: KOPMA Multi-Unit Layanan
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';

$db = get_db();

echo "Mulai sinkronisasi data KOPMA Mandiri Polinela...\n";

// 1. Update Pengaturan
$settings = [
    'nama_koperasi'   => 'Koperasi Mahasiswa Mandiri Politeknik Negeri Lampung (KOPMA Polinela)',
    'badan_hukum'     => 'No. AHU-AU000S52T32652',
    'alamat_koperasi' => 'Lantai Dasar Gedung Serba Guna (GSG) Politeknik Negeri Lampung, Jl. Soekarno Hatta No. 10, Rajabasa, Bandar Lampung 35144',
    'no_telepon'      => '0721-703995',
    'email_koperasi'  => 'kopma@polinela.ac.id'
];

foreach ($settings as $k => $v) {
    $stmt = $db->prepare("INSERT INTO pengaturan (kunci, nilai) VALUES (:k, :v) ON DUPLICATE KEY UPDATE nilai = :v2");
    $stmt->execute([':k' => $k, ':v' => $v, ':v2' => $v]);
}
echo "[OK] Pengaturan KOPMA Polinela diperbarui.\n";

// 2. Unit Usaha Resmi Polinela
$units = [
    [
        'kode'   => 'UNIT-MART',
        'nama'   => 'Kopma Mart & Retail GSG',
        'jenis'  => 'barang',
        'lokasi' => 'Lantai Dasar Gedung GSG Polinela',
        'pj'     => 'Divisi Usaha Retail'
    ],
    [
        'kode'   => 'UNIT-PRINT',
        'nama'   => 'Percetakan & Fotokopi GSG',
        'jenis'  => 'jasa',
        'lokasi' => 'Lantai Dasar Gedung GSG Polinela (Sayap Barat)',
        'pj'     => 'Divisi Jasa Percetakan'
    ],
    [
        'kode'   => 'UNIT-MERCH',
        'nama'   => 'Konveksi & Merchandise Polinela',
        'jenis'  => 'barang',
        'lokasi' => 'Lantai Dasar Gedung GSG Polinela',
        'pj'     => 'Divisi Konveksi & Atribut'
    ],
    [
        'kode'   => 'UNIT-KANTIN',
        'nama'   => 'Kantin & Gerai Wirausaha Mahasiswa (PMW)',
        'jenis'  => 'barang',
        'lokasi' => 'Pusat Kantin Mahasiswa Polinela',
        'pj'     => 'Divisi Kuliner & PMW'
    ]
];

foreach ($units as $u) {
    $stmt = $db->prepare("
        INSERT INTO unit_usaha (kode_unit, nama_unit, jenis_usaha, lokasi, penanggung_jawab, is_aktif)
        VALUES (:k, :n, :j, :l, :p, 1)
        ON DUPLICATE KEY UPDATE nama_unit = :n2, jenis_usaha = :j2, lokasi = :l2, penanggung_jawab = :p2
    ");
    $stmt->execute([
        ':k'  => $u['kode'],
        ':n'  => $u['nama'],
        ':j'  => $u['jenis'],
        ':l'  => $u['lokasi'],
        ':p'  => $u['pj'],
        ':n2' => $u['nama'],
        ':j2' => $u['jenis'],
        ':l2' => $u['lokasi'],
        ':p2' => $u['pj']
    ]);
}
echo "[OK] 4 Unit Usaha KOPMA Mandiri Polinela tersinkronisasi.\n";

// Ambil ID Unit Usaha
$unitMap = [];
foreach ($db->query("SELECT kode_unit, id FROM unit_usaha") as $row) {
    $unitMap[$row['kode_unit']] = (int)$row['id'];
}

// 3. Kategori Produk
$categories = [
    ['KAT-ATK', 'Alat Tulis Kantor & Kuliah', 'Perlengkapan tulis, binder, modul, dan kebutuhan praktikum mahasiswa'],
    ['KAT-MAKAN', 'Makanan & Minuman', 'Snack, roti, minuman dingin, dan konsumsi harian mahasiswa'],
    ['KAT-PRINT', 'Jasa Percetakan & Fotokopi', 'Cetak jilid skripsi/laporan PKL/TA, makalah, print warna, dan fotokopi'],
    ['KAT-MERCH', 'Merchandise & Atribut Kampus', 'Jas almamater, lanyard, kaos ormawa, jaket angkatan, dan pin Polinela'],
    ['KAT-PMW', 'Produk Wirausaha Mahasiswa', 'Kemitraan produk kreatif dan olahan inovatif karya mahasiswa PMW Polinela']
];

foreach ($categories as $cat) {
    $stmt = $db->prepare("
        INSERT INTO kategori (kode_kategori, nama_kategori, deskripsi, is_deleted)
        VALUES (:k, :n, :d, 0)
        ON DUPLICATE KEY UPDATE nama_kategori = :n2, deskripsi = :d2, is_deleted = 0
    ");
    $stmt->execute([
        ':k'  => $cat[0],
        ':n'  => $cat[1],
        ':d'  => $cat[2],
        ':n2' => $cat[1],
        ':d2' => $cat[2]
    ]);
}
echo "[OK] Kategori produk tersinkronisasi.\n";

$catMap = [];
foreach ($db->query("SELECT kode_kategori, id FROM kategori") as $row) {
    $catMap[$row['kode_kategori']] = (int)$row['id'];
}

// 4. Produk Khas Polinela
$products = [
    [
        'kode'          => 'BRG-ATK-001',
        'kategori_id'   => $catMap['KAT-ATK'],
        'nama'          => 'Buku Tulis Spiral A5 Polinela',
        'deskripsi'     => 'Buku catatan bersampul logo resmi Politeknik Negeri Lampung, isi 100 lembar bergaris.',
        'satuan'        => 'buku',
        'harga_beli'    => 8000.00,
        'harga_umum'    => 12000.00,
        'harga_anggota' => 10000.00,
        'stok_min'      => 10,
        'stok_per_unit' => [
            $unitMap['UNIT-MART'] => 45,
            $unitMap['UNIT-PRINT'] => 15
        ]
    ],
    [
        'kode'          => 'BRG-ATK-002',
        'kategori_id'   => $catMap['KAT-ATK'],
        'nama'          => 'Kertas HVS A4 70gr (Rim)',
        'deskripsi'     => 'Kertas HVS putih standar penyusunan laporan praktikum dan Tugas Akhir mahasiswa Polinela.',
        'satuan'        => 'rim',
        'harga_beli'    => 45000.00,
        'harga_umum'    => 54000.00,
        'harga_anggota' => 50000.00,
        'stok_min'      => 5,
        'stok_per_unit' => [
            $unitMap['UNIT-MART'] => 20,
            $unitMap['UNIT-PRINT'] => 30
        ]
    ],
    [
        'kode'          => 'JSA-PRINT-001',
        'kategori_id'   => $catMap['KAT-PRINT'],
        'nama'          => 'Jilid Hardcover Laporan PKL/TA Polinela',
        'deskripsi'     => 'Jilid hardcover warna hijau toska standar perpustakaan Polinela dengan tinta emas logo emboss.',
        'satuan'        => 'eksemplar',
        'harga_beli'    => 25000.00,
        'harga_umum'    => 40000.00,
        'harga_anggota' => 35000.00,
        'stok_min'      => 10,
        'stok_per_unit' => [
            $unitMap['UNIT-PRINT'] => 999
        ]
    ],
    [
        'kode'          => 'JSA-PRINT-002',
        'kategori_id'   => $catMap['KAT-PRINT'],
        'nama'          => 'Print Warna Laser A4',
        'deskripsi'     => 'Pencetakan dokumen warna beresolusi tinggi untuk laporan praktikum jurusan.',
        'satuan'        => 'lembar',
        'harga_beli'    => 500.00,
        'harga_umum'    => 1500.00,
        'harga_anggota' => 1000.00,
        'stok_min'      => 50,
        'stok_per_unit' => [
            $unitMap['UNIT-PRINT'] => 2500
        ]
    ],
    [
        'kode'          => 'BRG-MERCH-001',
        'kategori_id'   => $catMap['KAT-MERCH'],
        'nama'          => 'Lanyard & Holder ID Card Polinela',
        'deskripsi'     => 'Tali gantungan ID Card / KTA dengan rajutan logo Politeknik Negeri Lampung dan stopper magnetik.',
        'satuan'        => 'pcs',
        'harga_beli'    => 12000.00,
        'harga_umum'    => 20000.00,
        'harga_anggota' => 17500.00,
        'stok_min'      => 15,
        'stok_per_unit' => [
            $unitMap['UNIT-MART'] => 35,
            $unitMap['UNIT-MERCH'] => 50
        ]
    ],
    [
        'kode'          => 'BRG-MERCH-002',
        'kategori_id'   => $catMap['KAT-MERCH'],
        'nama'          => 'Kaos Polo Eksklusif Polinela',
        'deskripsi'     => 'Bahan katun lacoste premium dengan bordir komputer logo Polinela dan Kopma Mandiri di lengan.',
        'satuan'        => 'pcs',
        'harga_beli'    => 70000.00,
        'harga_umum'    => 95000.00,
        'harga_anggota' => 85000.00,
        'stok_min'      => 5,
        'stok_per_unit' => [
            $unitMap['UNIT-MERCH'] => 25
        ]
    ],
    [
        'kode'          => 'BRG-PMW-001',
        'kategori_id'   => $catMap['KAT-PMW'],
        'nama'          => 'Keripik Pisang Cokelat Khas Lampung (PMW)',
        'deskripsi'     => 'Camilan keripik pisang kepok aneka rasa hasil karya wirausaha mandiri mahasiswa Polinela binaan PMW.',
        'satuan'        => 'bungkus',
        'harga_beli'    => 10000.00,
        'harga_umum'    => 15000.00,
        'harga_anggota' => 13000.00,
        'stok_min'      => 10,
        'stok_per_unit' => [
            $unitMap['UNIT-MART'] => 30,
            $unitMap['UNIT-KANTIN'] => 25
        ]
    ],
    [
        'kode'          => 'BRG-PMW-002',
        'kategori_id'   => $catMap['KAT-PMW'],
        'nama'          => 'Kopi Robusta Lampung Kemasan 150gr (PMW)',
        'deskripsi'     => 'Kopi bubuk robusta petik merah asli perkebunan Lampung, diroasting dan dikemas oleh mahasiswa binaan CCED.',
        'satuan'        => 'kemasan',
        'harga_beli'    => 18000.00,
        'harga_umum'    => 25000.00,
        'harga_anggota' => 22000.00,
        'stok_min'      => 8,
        'stok_per_unit' => [
            $unitMap['UNIT-MART'] => 20,
            $unitMap['UNIT-KANTIN'] => 15
        ]
    ]
];

foreach ($products as $p) {
    // Cek atau buat produk
    $stmtP = $db->prepare("SELECT id FROM produk WHERE kode_produk = :kode");
    $stmtP->execute([':kode' => $p['kode']]);
    $prodId = $stmtP->fetchColumn();

    if ($prodId) {
        $stmtUp = $db->prepare("
            UPDATE produk SET 
                kategori_id = :cat, nama_produk = :nama, deskripsi = :desk, satuan = :sat,
                harga_beli = :beli, harga_jual_umum = :umum, harga_jual_anggota = :ang,
                stok_minimum = :min, is_aktif = 1, is_deleted = 0
            WHERE id = :id
        ");
        $stmtUp->execute([
            ':cat'  => $p['kategori_id'],
            ':nama' => $p['nama'],
            ':desk' => $p['deskripsi'],
            ':sat'  => $p['satuan'],
            ':beli' => $p['harga_beli'],
            ':umum' => $p['harga_umum'],
            ':ang'  => $p['harga_anggota'],
            ':min'  => $p['stok_min'],
            ':id'   => $prodId
        ]);
    } else {
        $stmtIn = $db->prepare("
            INSERT INTO produk (
                kategori_id, kode_produk, nama_produk, deskripsi, satuan,
                harga_beli, harga_jual_umum, harga_jual_anggota, stok_minimum, is_aktif, is_deleted, created_at
            ) VALUES (
                :cat, :kode, :nama, :desk, :sat,
                :beli, :umum, :ang, :min, 1, 0, NOW()
            )
        ");
        $stmtIn->execute([
            ':cat'  => $p['kategori_id'],
            ':kode' => $p['kode'],
            ':nama' => $p['nama'],
            ':desk' => $p['deskripsi'],
            ':sat'  => $p['satuan'],
            ':beli' => $p['harga_beli'],
            ':umum' => $p['harga_umum'],
            ':ang'  => $p['harga_anggota'],
            ':min'  => $p['stok_min']
        ]);
        $prodId = (int)$db->lastInsertId();
    }

    // Stok per unit usaha
    foreach ($p['stok_per_unit'] as $unitId => $stk) {
        $stmtS = $db->prepare("
            INSERT INTO stok (produk_id, unit_usaha_id, jumlah_stok, updated_at)
            VALUES (:pid, :uid, :stk, NOW())
            ON DUPLICATE KEY UPDATE jumlah_stok = :stk2, updated_at = NOW()
        ");
        $stmtS->execute([
            ':pid'  => $prodId,
            ':uid'  => $unitId,
            ':stk'  => $stk,
            ':stk2' => $stk
        ]);
    }
}
echo "[OK] Produk & Stok Multi-Unit otentik Polinela berhasil disinkronisasi.\n";

// 5. Tambah Supplier Lokal Lampung
$suppliers = [
    [
        'kode'    => 'SUP-001',
        'nama'    => 'CV Mitra Grafika Lampung',
        'telepon' => '0721-789012',
        'email'   => 'mitragrafika@lampung.co.id',
        'alamat'  => 'Jl. ZA Pagar Alam No. 88, Gedong Meneng, Bandar Lampung'
    ],
    [
        'kode'    => 'SUP-002',
        'nama'    => 'UD Berkah Wirausaha Tani Polinela',
        'telepon' => '081377889900',
        'email'   => 'berkahpmw@polinela.ac.id',
        'alamat'  => 'Kompleks Inkubator Bisnis Kampus Polinela, Rajabasa'
    ],
    [
        'kode'    => 'SUP-003',
        'nama'    => 'PT Lampung Stationery Perkasa',
        'telepon' => '0721-256345',
        'email'   => 'sales@lampungatk.com',
        'alamat'  => 'Jl. Raden Intan No. 45, Tanjung Karang, Bandar Lampung'
    ]
];

foreach ($suppliers as $sup) {
    $stmtSup = $db->prepare("
        INSERT INTO supplier (kode_supplier, nama_supplier, no_telepon, email, alamat, is_aktif)
        VALUES (:k, :n, :t, :e, :a, 1)
        ON DUPLICATE KEY UPDATE nama_supplier = :n2, no_telepon = :t2, email = :e2, alamat = :a2
    ");
    $stmtSup->execute([
        ':k'  => $sup['kode'],
        ':n'  => $sup['nama'],
        ':t'  => $sup['telepon'],
        ':e'  => $sup['email'],
        ':a'  => $sup['alamat'],
        ':n2' => $sup['nama'],
        ':t2' => $sup['telepon'],
        ':e2' => $sup['email'],
        ':a2' => $sup['alamat']
    ]);
}
echo "[OK] Master supplier lokal Lampung tersinkronisasi.\n";

echo "\n>>> Sinkronisasi Data Otentik KOPMA Mandiri Polinela Selesai! <<<\n";

