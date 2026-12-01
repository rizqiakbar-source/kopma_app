<?php
/**
 * Reset Database & Upload Demo ke Kondisi Bersih (CLI Only)
 * Proyek: KOPMA Multi-Unit Layanan
 * Penggunaan: c:\xampp\php\php.exe backend/database/reset_demo.php
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Akses ditolak. Skrip reset hanya dapat dijalankan melalui CLI.\n");
}

$rootPath = dirname(__DIR__, 2);
$sqlPath  = __DIR__ . DIRECTORY_SEPARATOR . 'database.sql';

if (!is_file($sqlPath)) {
    fwrite(STDERR, "File database.sql tidak ditemukan di: {$sqlPath}\n");
    exit(1);
}

// Muat app.php sebelum output apa pun agar session_start() di config tidak memicu warning CLI
require_once $rootPath . '/backend/config/app.php';
require_once APP_PATH . '/helpers/qrcode_helper.php';
require_once APP_PATH . '/models/SistemModel.php';
require_once APP_PATH . '/models/KeuanganModel.php';

$mysqlBin = is_file('C:\\xampp\\mysql\\bin\\mysql.exe') ? 'C:\\xampp\\mysql\\bin\\mysql.exe' : 'mysql';
$cmd = sprintf('"%s" -h 127.0.0.1 -P 3306 -u root < "%s" 2>&1', $mysqlBin, $sqlPath);

echo "1. Mengimpor baseline database.sql ke db_kopma...\n";
$output = [];
$exitCode = 0;
exec($cmd, $output, $exitCode);
if ($exitCode !== 0) {
    fwrite(STDERR, "Gagal mengimpor database.sql:\n" . implode("\n", $output) . "\n");
    exit(1);
}

echo "2. Membersihkan file unggahan uji coba (qrcode, bukti_transfer, profil)...\n";
$cleanDirs = [
    ASSETS_PATH . '/uploads/qrcode',
    ASSETS_PATH . '/uploads/bukti_transfer',
    ASSETS_PATH . '/uploads/profil',
];

$removedFiles = 0;
foreach ($cleanDirs as $dir) {
    if (!is_dir($dir)) {
        continue;
    }
    foreach (glob($dir . '/*') ?: [] as $filePath) {
        $base = basename($filePath);
        if (is_file($filePath) && $base !== '.gitkeep' && $base !== '.htaccess') {
            if (@unlink($filePath)) {
                $removedFiles++;
            }
        }
    }
}
echo "   File uji coba dihapus: {$removedFiles}\n";

echo "3. Membuat QR KTA resmi untuk anggota awal KOPMA-2026-0001...\n";
$db = get_db();
$nomorAwal = 'KOPMA-2026-0001';
$verifyUrl = BASE_URL . '/verifikasi_kta.php?no=' . urlencode($nomorAwal);
$qrPath = generate_and_save_member_qr($nomorAwal, $verifyUrl);
$stmtQr = $db->prepare("UPDATE anggota SET qr_code_path = :qr WHERE nomor_anggota = :no");
$stmtQr->execute([':qr' => $qrPath, ':no' => $nomorAwal]);

echo "4. Verifikasi ringkas jumlah data & integritas sistem...\n";
foreach (['users', 'anggota', 'produk', 'stok', 'kartu_stok', 'transaksi', 'pesanan', 'pengadaan', 'jurnal', 'aktivitas_log'] as $tbl) {
    $cnt = (int)$db->query("SELECT COUNT(*) FROM `{$tbl}`")->fetchColumn();
    echo sprintf("   - %-14s: %d\n", $tbl, $cnt);
}

$sistem = new SistemModel();
$consistency = $sistem->checkConsistency();
echo "   - Konsistensi 4 Pilar: " . (!empty($consistency['all_passed']) ? 'PASS' : 'FAIL') . "\n";

$keu = new KeuanganModel();
$today = date('Y-m-d');
$neracaSaldo = $keu->getNeracaSaldo($today);
$neraca = $keu->getNeraca($today);
echo "   - Neraca Saldo Balance: " . (!empty($neracaSaldo['is_balance']) ? 'PASS' : 'FAIL')
    . " (Debit=" . ($neracaSaldo['total_debit'] ?? 0) . ", Kredit=" . ($neracaSaldo['total_kredit'] ?? 0) . ")\n";
echo "   - Neraca Aktiva vs Pasiva: " . (!empty($neraca['is_balance']) ? 'PASS' : 'FAIL')
    . " (Aktiva=" . ($neraca['total_aset'] ?? 0) . ", Pasiva=" . ($neraca['total_pasiva'] ?? 0) . ")\n";

if (empty($consistency['all_passed']) || empty($neracaSaldo['is_balance']) || empty($neraca['is_balance'])) {
    fwrite(STDERR, "Peringatan: Ada pemeriksaan integritas yang gagal.\n");
    exit(1);
}

echo "\n[SUKSES] Database db_kopma dan aset demo berhasil direset ke kondisi bersih.\n";
