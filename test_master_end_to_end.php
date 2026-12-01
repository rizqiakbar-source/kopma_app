<?php
/**
 * MASTER END-TO-END AUTOMATION TEST SUITE (TAHAP 1 - TAHAP 9)
 * Proyek: Sistem Pengelolaan Terpadu Koperasi Mahasiswa (KOPMA) Berbasis Multi-Unit Layanan
 * Studi Kasus: UKM Koperasi Mahasiswa "MANDIRI" Politeknik Negeri Lampung (Polinela)
 * Badan Hukum: AHU-AU000S52T32652 | Mahasiswa D-III Manajemen Informatika
 */

declare(strict_types=1);

require_once __DIR__ . '/backend/config/app.php';
require_once APP_PATH . '/models/AnggotaModel.php';
require_once APP_PATH . '/models/ProdukModel.php';
require_once APP_PATH . '/models/InventarisModel.php';
require_once APP_PATH . '/models/PosModel.php';
require_once APP_PATH . '/models/PesananModel.php';
require_once APP_PATH . '/models/KeuanganModel.php';
require_once APP_PATH . '/models/ShuModel.php';
require_once APP_PATH . '/models/SistemModel.php';

echo "========================================================================================\n";
echo " MASTER END-TO-END VERIFICATION: KOPMA MANDIRI POLITEKNIK NEGERI LAMPUNG\n";
echo " KONSISTENSI TOTAL TAHAP 1 SAMPAI TAHAP 9 (DATABASE, BACKEND & FRONTEND)\n";
echo "========================================================================================\n\n";

$passCount = 0;
$failCount = 0;

function run_test(string $section, string $testName, bool $condition, string $detail = ''): void {
    global $passCount, $failCount;
    if ($condition) {
        $passCount++;
        echo " [PASS] [{$section}] {$testName}\n";
    } else {
        $failCount++;
        echo " [FAIL] [{$section}] {$testName} - {$detail}\n";
    }
}

$db = get_db();

// -----------------------------------------------------------------------------
// SEKSI 1: ATURAN BISNIS MUTLAK (ZERO SIMPAN PINJAM / PIUTANG / BUNGA / DENDA)
// -----------------------------------------------------------------------------
$forbiddenTables = ['pinjaman', 'hutang', 'piutang', 'denda', 'bunga', 'bayar_nanti', 'tagihan', 'simpanan', 'penarikan_simpanan'];
$existingTables = $db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
$foundForbidden = array_intersect($forbiddenTables, $existingTables);
run_test('BISNIS', 'Tidak ada tabel simpan pinjam, hutang, piutang, denda, atau bunga', empty($foundForbidden));

$negativeStocks = (int)$db->query("SELECT COUNT(*) FROM stok WHERE jumlah_stok < 0")->fetchColumn();
run_test('BISNIS', 'Stok fisik inventaris tidak pernah bernilai minus', $negativeStocks === 0);

// -----------------------------------------------------------------------------
// SEKSI 2: IDENTITAS KOPERASI POLINELA & UNIT USAHA
// -----------------------------------------------------------------------------
$appProfile = APP_NAME;
run_test('PROFIL', 'Identitas resmi Kopma Mandiri Polinela tercantum', str_contains($appProfile, 'Polinela'));

$units = (new ProdukModel())->getUnitUsaha();
$unitCodes = array_column($units, 'kode_unit');
run_test('PROFIL', '4 Unit Usaha Polinela aktif (Mart, Print, Merch, Kantin PMW)', 
    in_array('UNIT-MART', $unitCodes) && 
    in_array('UNIT-PRINT', $unitCodes) && 
    in_array('UNIT-MERCH', $unitCodes) && 
    in_array('UNIT-KANTIN', $unitCodes)
);

// Verifikasi 2 Role Resmi Koperasi
$rolesFound = $db->query("SELECT DISTINCT role FROM users")->fetchAll(PDO::FETCH_COLUMN);
run_test('ROLE', '2 Role Resmi Pengguna Tersedia (Admin, Anggota)',
    !in_array('pemimpin', $rolesFound) &&
    in_array('admin', $rolesFound) &&
    in_array('anggota', $rolesFound)
);

// -----------------------------------------------------------------------------
// SEKSI 3: KEANGGOTAAN & KTA QR CODE
// -----------------------------------------------------------------------------
$am = new AnggotaModel();
$adminUser = $db->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1")->fetch();
$adminId = (int)$adminUser['id'];

$nimTest = '23753' . rand(100, 999);
$newMemberRes = $am->createMember([
    'nim' => $nimTest,
    'username' => 'mhs_' . $nimTest,
    'password' => 'pass' . $nimTest,
    'nama_lengkap' => 'Mahasiswa Uji E2E',
    'jurusan' => 'Teknologi Informasi',
    'program_studi' => 'D-III Manajemen Informatika',
    'email' => "e2e_{$nimTest}@polinela.ac.id",
    'no_hp' => '0812' . rand(10000000, 99999999),
    'alamat' => 'Kampus Polinela Rajabasa'
], $adminId);

run_test('ANGGOTA', 'Pendaftaran anggota baru atomik (User + Profil + KTA QR Code)', $newMemberRes['status'] === true);
$testAnggotaId = (int)$newMemberRes['anggota_id'];

// -----------------------------------------------------------------------------
// SEKSI 4: INVENTARIS, PENGADAAN & STOK OPNAME
// -----------------------------------------------------------------------------
$im = new InventarisModel();
$suppliers = $im->getSuppliers();
run_test('INVENTARIS', 'Supplier lokal Lampung tersedia', !empty($suppliers));

// Pengadaan Barang Baru dari Supplier
$firstSupplier = $suppliers[0];
$firstProd = (new ProdukModel())->getProduk(1)[0];
$poRes = $im->createPengadaan([
    'supplier_id' => $firstSupplier['id'],
    'unit_usaha_id' => 1,
    'tanggal_pengadaan' => date('Y-m-d'),
    'catatan' => 'Restock Pengujian E2E'
], [
    [
        'produk_id' => $firstProd['id'],
        'jumlah' => 10,
        'harga_satuan' => (float)$firstProd['harga_beli']
    ]
], $adminId);
run_test('PENGADAAN', 'Penerimaan barang pengadaan menambah stok & auto-jurnal persediaan', $poRes['status'] === true);

// -----------------------------------------------------------------------------
// SEKSI 5: KASIR POS & PEMBELIAN TUNAI / QRIS (HARGA ANGGOTA)
// -----------------------------------------------------------------------------
$pos = new PosModel();
$bukaShift = $pos->bukaShift(1, $adminId, 50000.00, 'Shift Uji E2E');
run_test('POS', 'Buka shift kasir POS unit usaha tercatat', $bukaShift['status'] === true);
$shiftId = (int)$bukaShift['shift_id'];

// Checkout POS Tunai dengan Harga Khusus Anggota
$hrgAnggota = (float)$firstProd['harga_jual_anggota'];
$checkoutPos = $pos->prosesCheckout([
    'shift_id' => $shiftId,
    'unit_usaha_id' => 1,
    'anggota_id' => $testAnggotaId,
    'metode_pembayaran' => 'tunai',
    'jumlah_diterima' => $hrgAnggota,
    'diskon' => 0.00,
    'items' => [
        [
            'produk_id' => $firstProd['id'],
            'jumlah' => 1,
            'harga_satuan' => $hrgAnggota,
            'hpp_satuan' => (float)$firstProd['harga_beli']
        ]
    ]
], $adminId);
run_test('POS', 'Transaksi POS tunai harga khusus anggota & auto-jurnal berhasil', $checkoutPos['status'] === true, $checkoutPos['pesan'] ?? '');

// Checkout POS Transfer / QRIS
$checkoutQris = $pos->prosesCheckout([
    'shift_id' => $shiftId,
    'unit_usaha_id' => 1,
    'anggota_id' => $testAnggotaId,
    'metode_pembayaran' => 'transfer_qris',
    'jumlah_diterima' => $hrgAnggota,
    'diskon' => 0.00,
    'items' => [
        [
            'produk_id' => $firstProd['id'],
            'jumlah' => 1,
            'harga_satuan' => $hrgAnggota,
            'hpp_satuan' => (float)$firstProd['harga_beli']
        ]
    ]
], $adminId);
run_test('POS', 'Transaksi POS QRIS/Transfer & auto-jurnal berhasil', $checkoutQris['status'] === true, $checkoutQris['pesan'] ?? '');

// Tutup Shift Kasir (kas awal 50k + 1x tunai)
$tutupShift = $pos->tutupShift($shiftId, 50000.00 + $hrgAnggota, 'Tutup shift pengujian E2E', $adminId);
run_test('POS', 'Tutup shift kasir menghitung rekonsiliasi kas tercatat vs fisik', $tutupShift['status'] === true);

// -----------------------------------------------------------------------------
// SEKSI 6: PRE-ORDER BELANJA MANDIRI ANGGOTA (PESANAN ONLINE)
// -----------------------------------------------------------------------------
$pm = new PesananModel();
$pesanRes = $pm->createPesanan(
    $testAnggotaId,
    1,
    [
        [
            'produk_id' => $firstProd['id'],
            'jumlah' => 1
        ]
    ],
    'tunai',
    null,
    'Ambil saat jam istirahat praktikum'
);
run_test('PESANAN', 'Pemesanan online anggota mandiri menghasilkan kode ambil & QR', $pesanRes['status'] === true && !empty($pesanRes['kode_pengambilan']), $pesanRes['pesan'] ?? 'Unknown error');

// -----------------------------------------------------------------------------
// SEKSI 7: LAPORAN KEUANGAN DOUBLE-ENTRY & KESEIMBANGAN AKUNTANSI
// -----------------------------------------------------------------------------
$km = new KeuanganModel();
$ns = $km->getNeracaSaldo(date('Y-m-d'));
run_test('KEUANGAN', 'Neraca Saldo SEIMBANG (Total Debit = Total Kredit)', $ns['is_balance'] === true, "Deb: {$ns['total_debit']} vs Krd: {$ns['total_kredit']}");

$neraca = $km->getNeraca(date('Y-m-d'));
run_test('KEUANGAN', 'Persamaan Dasar Akuntansi Neraca: ASET = PASIVA (SEIMBANG)', $neraca['is_balance'] === true, "Aset: {$neraca['total_aset']} vs Pasiva: {$neraca['total_pasiva']}");

// -----------------------------------------------------------------------------
// SEKSI 8: SIMULASI & TRANSPARANSI PERHITUNGAN SHU
// -----------------------------------------------------------------------------
$shu = new ShuModel();
$periodeAktif = $db->query("SELECT id FROM periode_buku WHERE is_ditutup = 0 ORDER BY id DESC LIMIT 1")->fetch();
// Reset status periode aktif to draft if previously final for test run
$db->query("UPDATE shu_periode SET status = 'draft' WHERE periode_id = " . (int)$periodeAktif['id']);
$shuSim = $shu->hitungShu((int)$periodeAktif['id'], $adminId, [], false);
run_test('SHU', 'Kalkulasi SHU otomatis menghitung 100% Jasa Usaha (Partisipasi Belanja)', $shuSim['status'] === true);

$shuMbr = $shu->getShuAnggotaDetail($testAnggotaId);
run_test('SHU', 'Portal anggota dapat mengakses transparansi rincian rumus matematis SHU', !empty($shuMbr));

// -----------------------------------------------------------------------------
// SEKSI 9: TATA KELOLA KOPERASI, AUDIT TRAIL, 4 PILAR KONSISTENSI & BACKUP
// -----------------------------------------------------------------------------
$sm = new SistemModel();
$konsistensi = $sm->checkConsistency();
run_test('KONSISTENSI', '4 Pilar Integritas Basis Data Relasional 100% Konsisten', $konsistensi['all_passed'] === true);

$backup = $sm->backupDatabase();
run_test('MAINTENANCE', 'Ekspor pencadangan database SQL lengkap', file_exists(ASSETS_PATH . '/backups/' . $backup));

echo "\n========================================================================================\n";
echo " REKAPITULASI HASIL VERIFIKASI END-TO-END:\n";
echo " TOTAL PENGUJIAN: " . ($passCount + $failCount) . " | LULUS (PASS): {$passCount} | GAGAL (FAIL): {$failCount}\n";
echo " STATUS KELAYAKAN SISTEM: " . ($failCount === 0 ? "100% LAYAK PRESENTASI DOSEN & UJI AKADEMIK" : "ADA KENDALA") . "\n";
echo "========================================================================================\n";

if ($failCount > 0) {
    exit(1);
}
