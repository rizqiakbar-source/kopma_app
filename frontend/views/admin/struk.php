<?php
/**
 * Cetak Struk Pembayaran Kasir POS KOPMA Mandiri Polinela
 * Proyek: KOPMA Multi-Unit Layanan
 */

require_once dirname(__DIR__, 3) . '/backend/config/app.php';
require_once APP_PATH . '/models/PosModel.php';

require_auth();

$id = (int)($_GET['id'] ?? 0);
$posModel = new PosModel();
$trx = $posModel->getDetailTransaksi($id);

if (!$trx) {
    die("Transaksi tidak ditemukan.");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk <?= htmlspecialchars($trx['nomor_transaksi']) ?></title>
    <style>
        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: 12px;
            color: #000;
            background: #fff;
            margin: 0;
            padding: 10px;
        }
        .struk-container {
            max-width: 320px;
            margin: 0 auto;
        }
        .text-center { text-align: center; }
        .text-end { text-align: right; }
        .fw-bold { font-weight: bold; }
        .divider {
            border-top: 1px dashed #000;
            margin: 6px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        td {
            padding: 2px 0;
            vertical-align: top;
        }
        @media print {
            .no-print { display: none; }
            body { padding: 0; }
        }
    </style>
</head>
<body onload="window.print()">

<div class="struk-container">
    <div class="text-center">
        <h3 style="margin: 0; font-size: 15px; font-weight: bold;">KOPMA MANDIRI POLINELA</h3>
        <p style="margin: 2px 0; font-size: 10px;">Politeknik Negeri Lampung</p>
        <p style="margin: 2px 0; font-size: 9px;">Lantai Dasar Gedung GSG Polinela, Bandar Lampung</p>
        <p style="margin: 2px 0; font-size: 9px;">Badan Hukum: No. AHU-AU000S52T32652</p>
    </div>

    <div class="divider"></div>

    <table>
        <tr>
            <td>No. TRX</td>
            <td class="text-end fw-bold"><?= htmlspecialchars($trx['nomor_transaksi']) ?></td>
        </tr>
        <tr>
            <td>Waktu</td>
            <td class="text-end"><?= date('d/m/Y H:i', strtotime($trx['tanggal_transaksi'])) ?></td>
        </tr>
        <tr>
            <td>Unit</td>
            <td class="text-end"><?= htmlspecialchars($trx['nama_unit']) ?></td>
        </tr>
        <tr>
            <td>Kasir</td>
            <td class="text-end"><?= htmlspecialchars($trx['nama_kasir']) ?></td>
        </tr>
        <tr>
            <td>Pembeli</td>
            <td class="text-end fw-bold">
                <?= !empty($trx['nama_anggota']) ? htmlspecialchars($trx['nama_anggota']) . ' (Anggota)' : 'Pelanggan Umum' ?>
            </td>
        </tr>
    </table>

    <div class="divider"></div>

    <table>
        <thead>
            <tr>
                <th style="text-align: left;">Item</th>
                <th class="text-center" style="width: 30px;">Qty</th>
                <th class="text-end" style="width: 60px;">Harga</th>
                <th class="text-end" style="width: 70px;">Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($trx['items'] as $it): ?>
                <tr>
                    <td colspan="4" style="font-weight: bold;"><?= htmlspecialchars($it['nama_produk']) ?></td>
                </tr>
                <tr>
                    <td></td>
                    <td class="text-center"><?= (int)$it['jumlah'] ?></td>
                    <td class="text-end"><?= number_format((float)$it['harga_satuan']) ?></td>
                    <td class="text-end fw-bold"><?= number_format((float)$it['subtotal']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="divider"></div>

    <table>
        <tr>
            <td class="fw-bold">TOTAL BELANJA</td>
            <td class="text-end fw-bold" style="font-size: 13px;"><?= format_rupiah($trx['total_akhir']) ?></td>
        </tr>
        <tr>
            <td>Metode Bayar</td>
            <td class="text-end text-capitalize"><?= str_replace('_', ' ', $trx['metode_pembayaran']) ?></td>
        </tr>
        <tr>
            <td>Jumlah Bayar</td>
            <td class="text-end"><?= format_rupiah($trx['jumlah_diterima']) ?></td>
        </tr>
        <tr>
            <td>Kembalian</td>
            <td class="text-end fw-bold"><?= format_rupiah($trx['kembalian']) ?></td>
        </tr>
    </table>

    <div class="divider"></div>

    <div class="text-center" style="font-size: 10px; margin-top: 8px;">
        <p style="margin: 2px 0;">Terima Kasih Telah Berbelanja!</p>
        <p style="margin: 2px 0;">Dari Mahasiswa, Oleh Mahasiswa, Untuk Mahasiswa</p>
        <p style="margin: 2px 0; font-size: 9px;">Koperasi Mahasiswa Mandiri Polinela</p>
    </div>

    <div class="no-print text-center" style="margin-top: 15px;">
        <button onclick="window.print()" style="padding: 5px 12px; font-size: 12px; cursor: pointer;">Cetak Ulang</button>
        <button onclick="window.close()" style="padding: 5px 12px; font-size: 12px; cursor: pointer;">Tutup</button>
    </div>
</div>

</body>
</html>

