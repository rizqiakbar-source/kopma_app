<?php
/**
 * View Cetak Laporan Keuangan Resmi KOPMA Mandiri Polinela (Format Cetak / PDF-ready)
 * Proyek: KOPMA Multi-Unit Layanan
 */

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/backend/config/app.php';
require_once APP_PATH . '/middleware/auth_middleware.php';
require_once APP_PATH . '/models/KeuanganModel.php';

require_admin();

$keuanganModel = new KeuanganModel();
$tab        = $_GET['tab'] ?? 'laba_rugi';
$tglMulai   = $_GET['tgl_mulai'] ?? date('Y-01-01');
$tglSelesai = $_GET['tgl_selesai'] ?? date('Y-m-d');
$sampaiTgl  = $_GET['sampai_tgl'] ?? date('Y-m-d');
$akunId     = (int)($_GET['akun_id'] ?? 1);

$judulDokumen = 'Laporan Keuangan';
if ($tab === 'laba_rugi') {
    $judulDokumen = 'LAPORAN LABA RUGI KOMPREHENSIF';
    $data = $keuanganModel->getLaporanLabaRugi($tglMulai, $tglSelesai);
} elseif ($tab === 'neraca') {
    $judulDokumen = 'LAPORAN POSISI KEUANGAN (NERACA)';
    $data = $keuanganModel->getNeraca($sampaiTgl);
} elseif ($tab === 'neraca_saldo') {
    $judulDokumen = 'NERACA SALDO (TRIAL BALANCE)';
    $data = $keuanganModel->getNeracaSaldo($sampaiTgl);
} elseif ($tab === 'buku_besar') {
    $judulDokumen = 'BUKU BESAR (GENERAL LEDGER)';
    $data = $keuanganModel->getBukuBesar($akunId, $tglMulai, $tglSelesai);
} else {
    $judulDokumen = 'BUKU JURNAL UMUM';
    $data = $keuanganModel->getJurnalList(['tanggal_mulai' => $tglMulai, 'tanggal_selesai' => $tglSelesai], 200, 0);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($judulDokumen) ?> - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #212529;
            background: #fff;
            font-size: 13px;
        }
        .header-kop {
            border-bottom: 3px double #0d3b66;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }
        .table-print th, .table-print td {
            padding: 6px 8px;
            border-color: #dee2e6;
        }
        .signature-box {
            margin-top: 50px;
            page-break-inside: avoid;
        }
        @media print {
            .no-print { display: none !important; }
            body { font-size: 11pt; }
            @page {
                size: A4 portrait;
                margin: 15mm 15mm 15mm 15mm;
            }
        }
    </style>
</head>
<body class="p-4">
    <!-- TOMBOL AKSI CETAK -->
    <div class="no-print mb-4 d-flex justify-content-between align-items-center p-3 bg-light border rounded">
        <div>
            <strong>Mode Cetak Dokumen Keuangan</strong>
            <div class="text-muted small">Pastikan orientasi halaman dan margin sesuai standar A4.</div>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-primary btn-sm">
                Cetak Sekarang / Simpan PDF
            </button>
            <button onclick="window.close()" class="btn btn-secondary btn-sm">
                Tutup Halaman
            </button>
        </div>
    </div>

    <!-- KOP RESMI POLINELA -->
    <div class="header-kop text-center">
        <h4 class="fw-bold mb-0 text-uppercase" style="color: #0d3b66; letter-spacing: 0.5px;">
            KOPERASI MAHASISWA "MANDIRI" POLITEKNIK NEGERI LAMPUNG
        </h4>
        <div class="small fw-semibold text-secondary">
            BADAN HUKUM NOMOR: AHU-AU000S52T32652
        </div>
        <div class="small text-muted">
            Lantai Dasar Gedung Serba Guna (GSG) Polinela, Jl. Soekarno Hatta No. 10, Rajabasa, Bandar Lampung 35144
        </div>
    </div>

    <!-- JUDUL DOKUMEN -->
    <div class="text-center mb-4">
        <h5 class="fw-bold mb-1 text-decoration-underline"><?= htmlspecialchars($judulDokumen) ?></h5>
        <?php if ($tab === 'laba_rugi' || $tab === 'jurnal' || $tab === 'buku_besar'): ?>
            <div class="small text-muted">Periode: <?= htmlspecialchars($tglMulai) ?> s/d <?= htmlspecialchars($tglSelesai) ?></div>
        <?php else: ?>
            <div class="small text-muted">Posisi per Tanggal: <?= htmlspecialchars($sampaiTgl) ?></div>
        <?php endif; ?>
    </div>

    <!-- KONTEN TAB: LABA RUGI -->
    <?php if ($tab === 'laba_rugi'): ?>
        <table class="table table-bordered table-print mb-4">
            <thead class="table-light">
                <tr class="fw-bold">
                    <th style="width: 120px;">KODE</th>
                    <th>URAIAN AKUN KEUANGAN</th>
                    <th class="text-end" style="width: 180px;">JUMLAH (RP)</th>
                </tr>
            </thead>
            <tbody>
                <tr class="table-light fw-bold">
                    <td colspan="3">1. PENDAPATAN OPERASIONAL & PENJUALAN</td>
                </tr>
                <?php foreach ($data['pendapatan'] as $p): ?>
                    <tr>
                        <td class="font-monospace text-center"><?= htmlspecialchars($p['kode_akun']) ?></td>
                        <td class="ps-3"><?= htmlspecialchars($p['nama_akun']) ?></td>
                        <td class="text-end font-monospace"><?= format_rupiah((float)$p['total']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr class="fw-bold">
                    <td colspan="2" class="text-end">TOTAL PENDAPATAN:</td>
                    <td class="text-end font-monospace text-success"><?= format_rupiah($data['total_pendapatan']) ?></td>
                </tr>

                <tr class="table-light fw-bold">
                    <td colspan="3">2. HARGA POKOK PENJUALAN (HPP)</td>
                </tr>
                <?php foreach ($data['hpp'] as $h): ?>
                    <tr>
                        <td class="font-monospace text-center"><?= htmlspecialchars($h['kode_akun']) ?></td>
                        <td class="ps-3"><?= htmlspecialchars($h['nama_akun']) ?></td>
                        <td class="text-end font-monospace"><?= format_rupiah((float)$h['total']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr class="fw-bold">
                    <td colspan="2" class="text-end">TOTAL HPP:</td>
                    <td class="text-end font-monospace text-danger">(<?= format_rupiah($data['total_hpp']) ?>)</td>
                </tr>

                <tr class="table-warning fw-bold fs-6">
                    <td colspan="2">LABA KOTOR:</td>
                    <td class="text-end font-monospace"><?= format_rupiah($data['laba_kotor']) ?></td>
                </tr>

                <tr class="table-light fw-bold">
                    <td colspan="3">3. BEBAN OPERASIONAL KOPERASI</td>
                </tr>
                <?php foreach ($data['beban'] as $b): ?>
                    <tr>
                        <td class="font-monospace text-center"><?= htmlspecialchars($b['kode_akun']) ?></td>
                        <td class="ps-3"><?= htmlspecialchars($b['nama_akun']) ?></td>
                        <td class="text-end font-monospace"><?= format_rupiah((float)$b['total']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr class="fw-bold">
                    <td colspan="2" class="text-end">TOTAL BEBAN OPERASIONAL:</td>
                    <td class="text-end font-monospace text-danger">(<?= format_rupiah($data['total_beban']) ?>)</td>
                </tr>

                <tr class="table-success fw-bold fs-5">
                    <td colspan="2">SISA HASIL USAHA (LABA BERSIH BERJALAN):</td>
                    <td class="text-end font-monospace text-primary"><?= format_rupiah($data['laba_bersih']) ?></td>
                </tr>
            </tbody>
        </table>
    <?php endif; ?>

    <!-- KONTEN TAB: NERACA -->
    <?php if ($tab === 'neraca'): ?>
        <div class="row">
            <div class="col-6">
                <table class="table table-bordered table-print">
                    <thead class="table-light">
                        <tr class="fw-bold text-center">
                            <th colspan="2">AKTIVA / ASET</th>
                            <th style="width: 130px;">SALDO (RP)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($data['aset'] as $as): ?>
                            <tr>
                                <td style="width: 70px;" class="font-monospace text-center"><?= htmlspecialchars($as['kode_akun']) ?></td>
                                <td><?= htmlspecialchars($as['nama_akun']) ?></td>
                                <td class="text-end font-monospace"><?= format_rupiah((float)$as['total']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="table-light fw-bold font-monospace">
                        <tr>
                            <td colspan="2">TOTAL ASET:</td>
                            <td class="text-end"><?= format_rupiah($data['total_aset']) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="col-6">
                <table class="table table-bordered table-print">
                    <thead class="table-light">
                        <tr class="fw-bold text-center">
                            <th colspan="2">PASIVA (KEWAJIBAN & EKUITAS)</th>
                            <th style="width: 130px;">SALDO (RP)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="table-light fw-bold"><td colspan="3">KEWAJIBAN LANCAR</td></tr>
                        <?php foreach ($data['kewajiban'] as $kw): ?>
                            <tr>
                                <td style="width: 70px;" class="font-monospace text-center"><?= htmlspecialchars($kw['kode_akun']) ?></td>
                                <td><?= htmlspecialchars($kw['nama_akun']) ?></td>
                                <td class="text-end font-monospace"><?= format_rupiah((float)$kw['total']) ?></td>
                            </tr>
                        <?php endforeach; ?>

                        <tr class="table-light fw-bold"><td colspan="3">EKUITAS KOPERASI</td></tr>
                        <?php foreach ($data['ekuitas'] as $ek): ?>
                            <tr>
                                <td class="font-monospace text-center"><?= htmlspecialchars($ek['kode_akun']) ?></td>
                                <td><?= htmlspecialchars($ek['nama_akun']) ?></td>
                                <td class="text-end font-monospace"><?= format_rupiah((float)$ek['total']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr>
                            <td class="font-monospace text-center">3-3001</td>
                            <td>SHU Tahun Berjalan</td>
                            <td class="text-end font-monospace"><?= format_rupiah($data['laba_berjalan']) ?></td>
                        </tr>
                    </tbody>
                    <tfoot class="table-light fw-bold font-monospace">
                        <tr>
                            <td colspan="2">TOTAL PASIVA:</td>
                            <td class="text-end"><?= format_rupiah($data['total_pasiva']) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <!-- TANDA TANGAN RESMI -->
    <div class="row signature-box text-center">
        <div class="col-6">
            <p class="mb-5">Mengetahui,<br><strong>Ketua UKM KOPMA Mandiri Polinela</strong></p>
            <p class="fw-bold mb-0 text-decoration-underline">( Ahmad Fauzi )</p>
            <small class="text-muted">NIM. 23753001</small>
        </div>
        <div class="col-6">
            <p class="mb-5">Bandar Lampung, <?= date('d F Y') ?><br><strong>Bendahara Koperasi</strong></p>
            <p class="fw-bold mb-0 text-decoration-underline">( Siti Rahmawati )</p>
            <small class="text-muted">NIM. 23753028</small>
        </div>
    </div>
</body>
</html>
