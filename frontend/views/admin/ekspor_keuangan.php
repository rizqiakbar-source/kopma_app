<?php
/**
 * Ekspor Data Keuangan ke CSV/Excel
 * Proyek: KOPMA Multi-Unit Layanan (UKM Kopma Mandiri Polinela)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/backend/config/app.php';
require_once APP_PATH . '/middleware/auth_middleware.php';
require_once APP_PATH . '/models/KeuanganModel.php';

require_admin();

$keuanganModel = new KeuanganModel();
$tab        = $_GET['tab'] ?? 'jurnal';
$tglMulai   = $_GET['tgl_mulai'] ?? date('Y-01-01');
$tglSelesai = $_GET['tgl_selesai'] ?? date('Y-m-d');
$sampaiTgl  = $_GET['sampai_tgl'] ?? date('Y-m-d');
$akunId     = (int)($_GET['akun_id'] ?? 1);

$filename = "laporan_keuangan_{$tab}_" . date('Ymd_His') . ".csv";

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');

// UTF-8 BOM agar Excel membaca karakter khusus dengan benar
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

if ($tab === 'jurnal') {
    fputcsv($output, ['No. Jurnal', 'Tanggal', 'Sumber Transaksi', 'No. Referensi', 'Keterangan Header', 'Kode Akun', 'Nama Akun', 'Posisi', 'Jumlah', 'Memo Baris']);
    $jurnalList = $keuanganModel->getJurnalList(['tanggal_mulai' => $tglMulai, 'tanggal_selesai' => $tglSelesai], 500, 0);
    foreach ($jurnalList as $jrn) {
        foreach ($jrn['details'] as $dtl) {
            fputcsv($output, [
                $jrn['nomor_jurnal'],
                $jrn['tanggal'],
                $jrn['sumber_transaksi'],
                $jrn['nomor_referensi'],
                $jrn['keterangan'],
                $dtl['kode_akun'],
                $dtl['nama_akun'],
                strtoupper($dtl['posisi']),
                $dtl['jumlah'],
                $dtl['memo'] ?? ''
            ]);
        }
    }
} elseif ($tab === 'buku_besar') {
    $bb = $keuanganModel->getBukuBesar($akunId, $tglMulai, $tglSelesai);
    fputcsv($output, ['Akun:', ($bb['akun']['kode_akun'] ?? '') . ' - ' . ($bb['akun']['nama_akun'] ?? '')]);
    fputcsv($output, ['Periode:', "{$tglMulai} s/d {$tglSelesai}"]);
    fputcsv($output, ['Saldo Awal:', $bb['saldo_awal'] ?? 0]);
    fputcsv($output, []);
    fputcsv($output, ['Tanggal', 'No. Jurnal', 'No. Referensi', 'Keterangan', 'Debit', 'Kredit', 'Saldo Berjalan']);

    foreach ($bb['mutasi'] ?? [] as $m) {
        fputcsv($output, [
            $m['tanggal'],
            $m['nomor_jurnal'],
            $m['nomor_referensi'],
            $m['keterangan'],
            $m['debit'],
            $m['kredit'],
            $m['saldo_berjalan']
        ]);
    }
    fputcsv($output, []);
    fputcsv($output, ['SALDO AKHIR:', '', '', '', '', '', $bb['saldo_akhir'] ?? 0]);
} elseif ($tab === 'neraca_saldo') {
    $ns = $keuanganModel->getNeracaSaldo($sampaiTgl);
    fputcsv($output, ['Neraca Saldo per Tanggal:', $sampaiTgl]);
    fputcsv($output, []);
    fputcsv($output, ['Kode Akun', 'Nama Akun', 'Kategori Akun', 'Saldo Normal', 'Debit', 'Kredit']);
    foreach ($ns['items'] as $item) {
        fputcsv($output, [
            $item['kode_akun'],
            $item['nama_akun'],
            $item['kategori_akun'],
            $item['saldo_normal'],
            $item['debit'],
            $item['kredit']
        ]);
    }
    fputcsv($output, []);
    fputcsv($output, ['TOTAL', '', '', '', $ns['total_debit'], $ns['total_kredit']]);
    fputcsv($output, ['STATUS SEIMBANG:', $ns['is_balance'] ? 'YA (BALANCE)' : 'TIDAK (SELISIH)']);
} elseif ($tab === 'laba_rugi') {
    $lr = $keuanganModel->getLaporanLabaRugi($tglMulai, $tglSelesai);
    fputcsv($output, ['Laporan Laba Rugi Komprehensif Periode:', "{$tglMulai} s/d {$tglSelesai}"]);
    fputcsv($output, []);
    fputcsv($output, ['Kelompok', 'Kode Akun', 'Nama Akun', 'Nominal']);
    foreach ($lr['pendapatan'] as $row) {
        fputcsv($output, ['Pendapatan', $row['kode_akun'], $row['nama_akun'], $row['total']]);
    }
    fputcsv($output, ['Subtotal', '', 'Total Pendapatan', $lr['total_pendapatan']]);
    foreach ($lr['hpp'] as $row) {
        fputcsv($output, ['Harga Pokok Penjualan', $row['kode_akun'], $row['nama_akun'], $row['total']]);
    }
    fputcsv($output, ['Subtotal', '', 'Total HPP', $lr['total_hpp']]);
    fputcsv($output, ['Ringkasan', '', 'Laba Kotor', $lr['laba_kotor']]);
    foreach ($lr['beban'] as $row) {
        fputcsv($output, ['Beban Operasional', $row['kode_akun'], $row['nama_akun'], $row['total']]);
    }
    fputcsv($output, ['Subtotal', '', 'Total Beban Operasional', $lr['total_beban']]);
    fputcsv($output, ['LABA BERSIH', '', 'Sisa Hasil Usaha (Laba Bersih)', $lr['laba_bersih']]);
} elseif ($tab === 'neraca') {
    $nr = $keuanganModel->getNeraca($sampaiTgl);
    fputcsv($output, ['Laporan Posisi Keuangan (Neraca) per Tanggal:', $sampaiTgl]);
    fputcsv($output, []);
    fputcsv($output, ['Sisi', 'Kode Akun', 'Nama Akun', 'Saldo']);
    foreach ($nr['aset'] as $row) {
        fputcsv($output, ['Aset', $row['kode_akun'], $row['nama_akun'], $row['total']]);
    }
    fputcsv($output, ['TOTAL ASET', '', 'Total Aktiva / Aset', $nr['total_aset']]);
    foreach ($nr['kewajiban'] as $row) {
        fputcsv($output, ['Kewajiban', $row['kode_akun'], $row['nama_akun'], $row['total']]);
    }
    fputcsv($output, ['Subtotal Kewajiban', '', 'Total Kewajiban', $nr['total_kewajiban']]);
    foreach ($nr['ekuitas'] as $row) {
        fputcsv($output, ['Ekuitas', $row['kode_akun'], $row['nama_akun'], $row['total']]);
    }
    fputcsv($output, ['Ekuitas', '3-9999', 'Laba Tahun Berjalan (SHU Berjalan)', $nr['laba_berjalan']]);
    fputcsv($output, ['TOTAL PASIVA', '', 'Total Kewajiban + Ekuitas', $nr['total_pasiva']]);
    fputcsv($output, ['STATUS NERACA:', '', $nr['is_balance'] ? 'SEIMBANG (BALANCE)' : 'TIDAK SEIMBANG', '']);
} elseif ($tab === 'beban') {
    fputcsv($output, ['Nomor Beban', 'Tanggal', 'Unit Usaha', 'Kode Akun', 'Nama Beban', 'Dibayar Dari', 'Jumlah', 'Keterangan', 'Petugas']);
    $beban = $keuanganModel->getBebanList(500);
    foreach ($beban as $b) {
        fputcsv($output, [
            $b['nomor_beban'],
            $b['tanggal'],
            $b['nama_unit'] ?? 'Umum',
            $b['kode_akun'],
            $b['nama_beban'],
            $b['nama_kas'],
            $b['jumlah'],
            $b['keterangan'],
            $b['nama_petugas'] ?? '-'
        ]);
    }
}

fclose($output);
exit;

