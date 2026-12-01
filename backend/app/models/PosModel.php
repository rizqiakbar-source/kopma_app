<?php
/**
 * Model Kasir (POS), Manajemen Shift, Checkout Transaksi & Retur Penjualan
 * Proyek: KOPMA Multi-Unit Layanan (UKM Kopma Mandiri Polinela)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/app.php';

class PosModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = get_db();
    }

    // =========================================================================
    // 1. MANAJEMEN SHIFT KASIR
    // =========================================================================

    /**
     * Dapatkan shift kasir yang sedang aktif untuk kasir & unit tertentu
     */
    public function getActiveShift(int $kasirId, int $unitId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT s.*, u.nama_unit, u.kode_unit
            FROM shift_kasir s
            JOIN unit_usaha u ON s.unit_usaha_id = u.id
            WHERE s.kasir_id = :kid AND s.unit_usaha_id = :uid AND s.status = 'aktif'
            ORDER BY s.id DESC
            LIMIT 1
        ");
        $stmt->execute([':kid' => $kasirId, ':uid' => $unitId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Buka Shift Kasir Baru
     */
    public function bukaShift(int $kasirId, int $unitId, float $kasAwal): array
    {
        $active = $this->getActiveShift($kasirId, $unitId);
        if ($active) {
            return ['status' => false, 'pesan' => "Shift kasir '{$active['nomor_shift']}' sudah aktif untuk unit ini.", 'shift_id' => $active['id']];
        }

        $curPeriod = date('Ymd');
        $stmtNum = $this->db->prepare("SELECT awalan, panjang_angka, angka_terakhir, periode_terakhir FROM penomoran WHERE kode = 'SHIFT' FOR UPDATE");
        $stmtNum->execute();
        $numRow = $stmtNum->fetch();

        $lastPeriod = $numRow['periode_terakhir'] ?? $curPeriod;
        $lastNo     = (int)($numRow['angka_terakhir'] ?? 0);
        $panjang    = (int)($numRow['panjang_angka'] ?? 4);
        $prefix     = $numRow['awalan'] ?? 'SFT';

        $newNo = ($lastPeriod === $curPeriod) ? ($lastNo + 1) : 1;
        $lastPeriod = $curPeriod;

        $this->db->prepare("UPDATE penomoran SET angka_terakhir = :no, periode_terakhir = :prd WHERE kode = 'SHIFT'")
            ->execute([':no' => $newNo, ':prd' => $lastPeriod]);

        $noShift = sprintf('%s-%s-%s', $prefix, $lastPeriod, str_pad((string)$newNo, $panjang, '0', STR_PAD_LEFT));

        $stmt = $this->db->prepare("
            INSERT INTO shift_kasir (
                nomor_shift, kasir_id, unit_usaha_id, waktu_buka,
                saldo_awal_kas, total_penjualan_tunai, total_penjualan_nontunai,
                saldo_akhir_sistem, status
            ) VALUES (
                :no, :kid, :uid, NOW(),
                :awal, 0.00, 0.00,
                :sis, 'aktif'
            )
        ");
        $stmt->execute([
            ':no'   => $noShift,
            ':kid'  => $kasirId,
            ':uid'  => $unitId,
            ':awal' => $kasAwal,
            ':sis'  => $kasAwal
        ]);
        $shiftId = (int)$this->db->lastInsertId();

        log_activity($kasirId, 'BUKA_SHIFT', 'shift_kasir', $noShift, null, ['saldo_awal' => $kasAwal, 'unit_id' => $unitId]);

        return [
            'status'      => true,
            'pesan'       => "Shift kasir {$noShift} berhasil dibuka dengan kas awal " . format_rupiah($kasAwal),
            'shift_id'    => $shiftId,
            'nomor_shift' => $noShift
        ];
    }

    /**
     * Tutup Shift Kasir (Rekapitulasi Fisik vs Sistem)
     */
    public function tutupShift(int $shiftId, float $kasFisik, string $catatan, int $kasirId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM shift_kasir WHERE id = :id AND status = 'aktif' FOR UPDATE");
        $stmt->execute([':id' => $shiftId]);
        $shift = $stmt->fetch();

        if (!$shift) {
            return ['status' => false, 'pesan' => 'Shift kasir tidak ditemukan atau sudah ditutup sebelumnya.'];
        }

        $saldoSistem = (float)$shift['saldo_awal_kas'] + (float)$shift['total_penjualan_tunai'];
        $selisih = $kasFisik - $saldoSistem;

        $stmtUp = $this->db->prepare("
            UPDATE shift_kasir SET 
                waktu_tutup = NOW(),
                saldo_akhir_sistem = :sistem,
                saldo_akhir_fisik = :fisik,
                selisih_kas = :selisih,
                status = 'ditutup',
                catatan = :cat
            WHERE id = :id
        ");
        $stmtUp->execute([
            ':sistem'  => $saldoSistem,
            ':fisik'   => $kasFisik,
            ':selisih' => $selisih,
            ':cat'     => $catatan,
            ':id'      => $shiftId
        ]);

        log_activity($kasirId, 'TUTUP_SHIFT', 'shift_kasir', $shift['nomor_shift'], null, [
            'sistem' => $saldoSistem, 'fisik' => $kasFisik, 'selisih' => $selisih
        ]);

        return [
            'status'        => true,
            'pesan'         => "Shift {$shift['nomor_shift']} berhasil ditutup. Selisih kas: " . format_rupiah($selisih),
            'saldo_sistem'  => $saldoSistem,
            'saldo_fisik'   => $kasFisik,
            'selisih'       => $selisih
        ];
    }

    // =========================================================================
    // 2. CHECKOUT TRANSAKSI PENJUALAN KASIR / POS
    // =========================================================================

    /**
     * Proses Checkout Kasir Transaksi Penjualan (Atomik, Locking Stok FOR UPDATE, Double-Entry)
     */
    public function prosesCheckout(array $data, int $kasirId): array
    {
        $unitId      = (int)($data['unit_usaha_id'] ?? 0);
        $anggotaId   = !empty($data['anggota_id']) ? (int)$data['anggota_id'] : null;
        $items       = $data['items'] ?? [];
        $metodeBayar = $data['metode_pembayaran'] ?? 'tunai'; // tunai, transfer_qris, simpanan_sukarela
        $uangDiterima= (float)($data['jumlah_diterima'] ?? 0.00);

        if ($unitId <= 0 || empty($items)) {
            return ['status' => false, 'pesan' => 'Pilih unit usaha dan minimal 1 item produk belanjaan.'];
        }

        // Cek shift kasir aktif
        $activeShift = $this->getActiveShift($kasirId, $unitId);
        $shiftId = $activeShift ? (int)$activeShift['id'] : null;

        $this->db->beginTransaction();
        try {
            // 1. Kunci stok produk dan hitung subtotal serta HPP
            $subtotalBelanja = 0.00;
            $totalHpp = 0.00;
            $itemDetails = [];

            foreach ($items as $item) {
                $pid = (int)($item['produk_id'] ?? 0);
                $qty = max(1, (int)($item['jumlah'] ?? 1));

                // Kunci baris stok unit dengan SELECT FOR UPDATE
                $stmtStk = $this->db->prepare("
                    SELECT s.jumlah_stok, p.id, p.kode_produk, p.nama_produk, p.satuan,
                           p.harga_beli, p.harga_jual_umum, p.harga_jual_anggota
                    FROM stok s
                    JOIN produk p ON s.produk_id = p.id
                    WHERE s.produk_id = :pid AND s.unit_usaha_id = :uid
                    FOR UPDATE
                ");
                $stmtStk->execute([':pid' => $pid, ':uid' => $unitId]);
                $prod = $stmtStk->fetch();

                if (!$prod) {
                    $this->db->rollBack();
                    return ['status' => false, 'pesan' => "Produk ID {$pid} tidak ditemukan di unit usaha ini."];
                }

                $stkSaatIni = (int)$prod['jumlah_stok'];
                if ($stkSaatIni < $qty) {
                    $this->db->rollBack();
                    return [
                        'status' => false,
                        'pesan'  => "Stok produk '{$prod['nama_produk']}' tidak mencukupi (Tersedia: {$stkSaatIni}, Diminta: {$qty})."
                    ];
                }

                // Tentukan harga satuan (Harga Anggota jika terdaftar, sebaliknya Harga Umum)
                $hrgSatuan = ($anggotaId !== null && $anggotaId > 0) ? (float)$prod['harga_jual_anggota'] : (float)$prod['harga_jual_umum'];
                $hppSatuan = (float)$prod['harga_beli'];
                $subtotalItem = $qty * $hrgSatuan;
                $subtotalHppItem = $qty * $hppSatuan;

                $subtotalBelanja += $subtotalItem;
                $totalHpp += $subtotalHppItem;

                $itemDetails[] = [
                    'produk_id'    => $pid,
                    'nama_produk'  => $prod['nama_produk'],
                    'kode_produk'  => $prod['kode_produk'],
                    'satuan'       => $prod['satuan'],
                    'jumlah'       => $qty,
                    'harga_satuan' => $hrgSatuan,
                    'hpp_satuan'   => $hppSatuan,
                    'subtotal'     => $subtotalItem,
                    'subtotal_hpp' => $subtotalHppItem,
                    'stok_awal'    => $stkSaatIni,
                    'stok_akhir'   => $stkSaatIni - $qty
                ];
            }

            $diskon = 0.00;
            $totalAkhir = $subtotalBelanja - $diskon;

            // 2. Validasi Pembayaran Sesuai Aturan Koperasi (TANPA HUTANG / PIUTANG, HANYA TUNAI & QRIS)
            if ($metodeBayar === 'tunai') {
                if ($uangDiterima < $totalAkhir) {
                    $this->db->rollBack();
                    return [
                        'status' => false,
                        'pesan'  => "Uang tunai yang diterima kurang dari total belanja (Total: " . format_rupiah($totalAkhir) . ", Diterima: " . format_rupiah($uangDiterima) . ")."
                    ];
                }
                $kembalian = $uangDiterima - $totalAkhir;
            } else {
                // transfer_qris
                $metodeBayar = 'transfer_qris';
                $uangDiterima = $totalAkhir;
                $kembalian = 0.00;
            }

            // 3. Generate Nomor Transaksi Berurutan TRX-YYYYMMDD-XXXX
            $curPeriod = date('Ymd');
            $stmtNum = $this->db->prepare("SELECT awalan, panjang_angka, angka_terakhir, periode_terakhir FROM penomoran WHERE kode = 'TRANSAKSI' FOR UPDATE");
            $stmtNum->execute();
            $numRow = $stmtNum->fetch();

            $lastPeriod = $numRow['periode_terakhir'] ?? $curPeriod;
            $lastNo     = (int)($numRow['angka_terakhir'] ?? 0);
            $panjang    = (int)($numRow['panjang_angka'] ?? 4);
            $prefix     = $numRow['awalan'] ?? 'TRX';

            $newNo = ($lastPeriod === $curPeriod) ? ($lastNo + 1) : 1;
            $lastPeriod = $curPeriod;

            $this->db->prepare("UPDATE penomoran SET angka_terakhir = :no, periode_terakhir = :prd WHERE kode = 'TRANSAKSI'")
                ->execute([':no' => $newNo, ':prd' => $lastPeriod]);

            $nomorTrx = sprintf('%s-%s-%s', $prefix, $lastPeriod, str_pad((string)$newNo, $panjang, '0', STR_PAD_LEFT));

            // 4. Simpan Header Transaksi
            $stmtTrx = $this->db->prepare("
                INSERT INTO transaksi (
                    nomor_transaksi, unit_usaha_id, kasir_id, shift_id, anggota_id,
                    tanggal_transaksi, subtotal, diskon, total_akhir, total_hpp,
                    status_transaksi, created_at
                ) VALUES (
                    :no, :uid, :kid, :sft, :aid,
                    NOW(), :sub, :dis, :tot, :hpp,
                    'selesai', NOW()
                )
            ");
            $stmtTrx->execute([
                ':no'  => $nomorTrx,
                ':uid' => $unitId,
                ':kid' => $kasirId,
                ':sft' => $shiftId,
                ':aid' => $anggotaId,
                ':sub' => $subtotalBelanja,
                ':dis' => $diskon,
                ':tot' => $totalAkhir,
                ':hpp' => $totalHpp
            ]);
            $transaksiId = (int)$this->db->lastInsertId();

            // 5. Simpan Detail Transaksi & Kurangi Stok Fisik Multi-Unit
            $stmtDtl = $this->db->prepare("
                INSERT INTO detail_transaksi (
                    transaksi_id, produk_id, harga_satuan, hpp_satuan, jumlah, subtotal, subtotal_hpp
                ) VALUES (
                    :tid, :pid, :hrg, :hpp, :jml, :sub, :sub_hpp
                )
            ");

            $stmtUpStk = $this->db->prepare("UPDATE stok SET jumlah_stok = :stk, updated_at = NOW() WHERE produk_id = :pid AND unit_usaha_id = :uid");
            $stmtKartu = $this->db->prepare("
                INSERT INTO kartu_stok (
                    produk_id, unit_usaha_id, tipe_mutasi, jumlah,
                    stok_awal, stok_akhir, hpp_satuan, nomor_referensi, keterangan, created_by
                ) VALUES (
                    :pid, :uid, 'keluar', :jml,
                    :awal, :akhir, :hpp, :ref, :ket, :by
                )
            ");

            foreach ($itemDetails as $it) {
                $stmtDtl->execute([
                    ':tid'     => $transaksiId,
                    ':pid'     => $it['produk_id'],
                    ':hrg'     => $it['harga_satuan'],
                    ':hpp'     => $it['hpp_satuan'],
                    ':jml'     => $it['jumlah'],
                    ':sub'     => $it['subtotal'],
                    ':sub_hpp' => $it['subtotal_hpp']
                ]);

                // Update stok fisik
                $stmtUpStk->execute([
                    ':stk' => $it['stok_akhir'],
                    ':pid' => $it['produk_id'],
                    ':uid' => $unitId
                ]);

                // Catat mutasi kartu stok
                $stmtKartu->execute([
                    ':pid'   => $it['produk_id'],
                    ':uid'   => $unitId,
                    ':jml'   => $it['jumlah'],
                    ':awal'  => $it['stok_awal'],
                    ':akhir' => $it['stok_akhir'],
                    ':hpp'   => $it['hpp_satuan'],
                    ':ref'   => $nomorTrx,
                    ':ket'   => "Penjualan Kasir POS No. {$nomorTrx}",
                    ':by'    => $kasirId
                ]);
            }

            // 6. Simpan Data Pembayaran
            $stmtPay = $this->db->prepare("
                INSERT INTO pembayaran (
                    nomor_pembayaran, transaksi_id, metode_pembayaran,
                    jumlah_bayar, jumlah_diterima, kembalian, status_verifikasi, created_at
                ) VALUES (
                    :no, :tid, :metode,
                    :bayar, :terima, :kembali, 'terverifikasi', NOW()
                )
            ");
            $noPay = 'PAY-' . date('Ymd') . '-' . substr($nomorTrx, -4);
            $stmtPay->execute([
                ':no'      => $noPay,
                ':tid'     => $transaksiId,
                ':metode'  => $metodeBayar,
                ':bayar'   => $totalAkhir,
                ':terima'  => $uangDiterima,
                ':kembali' => $kembalian
            ]);

            // 7. Update Akumulasi Shift Kasir
            if ($shiftId) {
                if ($metodeBayar === 'tunai') {
                    $this->db->prepare("UPDATE shift_kasir SET total_penjualan_tunai = total_penjualan_tunai + :jml WHERE id = :sid")
                        ->execute([':jml' => $totalAkhir, ':sid' => $shiftId]);
                } else {
                    $this->db->prepare("UPDATE shift_kasir SET total_penjualan_nontunai = total_penjualan_nontunai + :jml WHERE id = :sid")
                        ->execute([':jml' => $totalAkhir, ':sid' => $shiftId]);
                }
            }

            // 8. Posting Jurnal Otomatis Double-Entry Penjualan & HPP
            $periode = $this->db->query("SELECT id FROM periode_buku WHERE is_ditutup = 0 ORDER BY id DESC LIMIT 1")->fetch();
            if ($periode) {
                $noJrn = 'JRN-TRX-' . date('YmdHis') . '-' . substr($nomorTrx, -4);
                $this->db->prepare("
                    INSERT INTO jurnal (
                        nomor_jurnal, periode_id, tanggal, sumber_transaksi, nomor_referensi,
                        keterangan, total_debit, total_kredit, dibuat_oleh, created_at
                    ) VALUES (
                        :no, :prd, CURDATE(), 'Penjualan Kasir POS', :ref,
                        :ket, :deb, :krd, :pid, NOW()
                    )
                ")->execute([
                    ':no'  => $noJrn,
                    ':prd' => (int)$periode['id'],
                    ':ref' => $nomorTrx,
                    ':ket' => "Penjualan Kasir POS No. {$nomorTrx}",
                    ':deb' => ($totalAkhir + $totalHpp),
                    ':krd' => ($totalAkhir + $totalHpp),
                    ':pid' => $kasirId
                ]);
                $jurnalId = (int)$this->db->lastInsertId();

                // Tentukan Akun Debit Pembayaran (Tunai -> Kas Mart/Percetakan, QRIS -> Kas Bank)
                if ($metodeBayar === 'tunai') {
                    $akunDebit = ($unitId == 2) ? 2 : 1; // 1-1020 Kas Percetakan atau 1-1010 Kas Mart
                } else {
                    $akunDebit = 3; // 1-1030 Kas Bank
                }

                // Akun Kredit Pendapatan
                $akunKreditPendapatan = ($unitId == 2) ? 13 : 12; // 4-1020 Pendapatan Jasa atau 4-1010 Pendapatan Mart

                // 1) Pengakuan Kas/Bank (Debit) vs Pendapatan Penjualan (Kredit)
                $this->db->prepare("INSERT INTO jurnal_detail (jurnal_id, akun_id, posisi, jumlah, memo) VALUES (?, ?, 'debit', ?, ?)")
                    ->execute([$jurnalId, $akunDebit, $totalAkhir, 'Penerimaan Pembayaran Penjualan']);
                $this->db->prepare("INSERT INTO jurnal_detail (jurnal_id, akun_id, posisi, jumlah, memo) VALUES (?, ?, 'kredit', ?, ?)")
                    ->execute([$jurnalId, $akunKreditPendapatan, $totalAkhir, 'Pendapatan Penjualan Produk']);

                // 2) Pengakuan Beban Pokok Penjualan HPP (Debit HPP vs Kredit Persediaan)
                if ($totalHpp > 0) {
                    $akunHpp = ($unitId == 2) ? 15 : 14; // 5-1020 atau 5-1010
                    $akunPersediaan = ($unitId == 2) ? 5 : 4; // 1-1050 atau 1-1040
                    $this->db->prepare("INSERT INTO jurnal_detail (jurnal_id, akun_id, posisi, jumlah, memo) VALUES (?, ?, 'debit', ?, ?)")
                        ->execute([$jurnalId, $akunHpp, $totalHpp, 'Beban Pokok Penjualan (HPP)']);
                    $this->db->prepare("INSERT INTO jurnal_detail (jurnal_id, akun_id, posisi, jumlah, memo) VALUES (?, ?, 'kredit', ?, ?)")
                        ->execute([$jurnalId, $akunPersediaan, $totalHpp, 'Pengurangan Persediaan Barang Terjual']);
                }
            }

            $this->db->commit();

            return [
                'status'          => true,
                'pesan'           => "Transaksi {$nomorTrx} berhasil diproses.",
                'transaksi_id'    => $transaksiId,
                'nomor_transaksi' => $nomorTrx,
                'total_akhir'     => $totalAkhir,
                'uang_diterima'   => $uangDiterima,
                'kembalian'       => $kembalian,
                'items'           => $itemDetails
            ];
        } catch (\Throwable $e) {
            $this->db->rollBack();
            return ['status' => false, 'pesan' => 'Terjadi kesalahan transaksi: ' . $e->getMessage()];
        }
    }

    // =========================================================================
    // 3. RETUR PENJUALAN
    // =========================================================================

    /**
     * Proses Retur Barang Penjualan
     */
    public function prosesReturPenjualan(int $transaksiId, int $produkId, int $jumlah, string $alasan, string $metodeKembali, int $petugasId): array
    {
        if ($jumlah <= 0) {
            return ['status' => false, 'pesan' => 'Jumlah barang retur harus lebih dari 0.'];
        }

        $this->db->beginTransaction();
        try {
            // Cek detail transaksi
            $stmtTrx = $this->db->prepare("
                SELECT t.id, t.nomor_transaksi, t.unit_usaha_id, t.anggota_id,
                       dt.harga_satuan, dt.hpp_satuan, dt.jumlah AS jumlah_beli
                FROM transaksi t
                JOIN detail_transaksi dt ON t.id = dt.transaksi_id
                WHERE t.id = :tid AND dt.produk_id = :pid
                FOR UPDATE
            ");
            $stmtTrx->execute([':tid' => $transaksiId, ':pid' => $produkId]);
            $item = $stmtTrx->fetch();

            if (!$item) {
                $this->db->rollBack();
                return ['status' => false, 'pesan' => 'Produk tidak ditemukan dalam transaksi tersebut.'];
            }

            if ($jumlah > (int)$item['jumlah_beli']) {
                $this->db->rollBack();
                return ['status' => false, 'pesan' => "Jumlah retur ({$jumlah}) melebihi jumlah pembelian ({$item['jumlah_beli']})."];
            }

            $totalRetur = $jumlah * (float)$item['harga_satuan'];
            $nomorRetur = 'RET-' . date('Ymd') . '-' . substr($item['nomor_transaksi'], -4);

            // Simpan catatan retur
            $stmtRet = $this->db->prepare("
                INSERT INTO retur_penjualan (
                    nomor_retur, transaksi_id, produk_id, jumlah,
                    harga_satuan, total_retur, metode_pengembalian, alasan, petugas_id, created_at
                ) VALUES (
                    :no, :tid, :pid, :jml,
                    :hrg, :tot, :metode, :als, :pet, NOW()
                )
            ");
            $stmtRet->execute([
                ':no'     => $nomorRetur,
                ':tid'    => $transaksiId,
                ':pid'    => $produkId,
                ':jml'    => $jumlah,
                ':hrg'    => $item['harga_satuan'],
                ':tot'    => $totalRetur,
                ':metode' => $metodeKembali,
                ':als'    => $alasan,
                ':pet'    => $petugasId
            ]);

            // Kembalikan stok produk ke unit usaha via FOR UPDATE
            $stmtStk = $this->db->prepare("SELECT jumlah_stok FROM stok WHERE produk_id = :pid AND unit_usaha_id = :uid FOR UPDATE");
            $stmtStk->execute([':pid' => $produkId, ':uid' => $item['unit_usaha_id']]);
            $stkAwal = (int)$stmtStk->fetchColumn();
            $stkAkhir = $stkAwal + $jumlah;

            $this->db->prepare("UPDATE stok SET jumlah_stok = :stk, updated_at = NOW() WHERE produk_id = :pid AND unit_usaha_id = :uid")
                ->execute([':stk' => $stkAkhir, ':pid' => $produkId, ':uid' => $item['unit_usaha_id']]);

            // Catat Kartu Stok (Masuk Retur)
            $this->db->prepare("
                INSERT INTO kartu_stok (
                    produk_id, unit_usaha_id, tipe_mutasi, jumlah,
                    stok_awal, stok_akhir, hpp_satuan, nomor_referensi, keterangan, created_by
                ) VALUES (
                    :pid, :uid, 'masuk', :jml,
                    :awal, :akhir, :hpp, :ref, :ket, :by
                )
            ")->execute([
                ':pid'   => $produkId,
                ':uid'   => $item['unit_usaha_id'],
                ':jml'   => $jumlah,
                ':awal'  => $stkAwal,
                ':akhir' => $stkAkhir,
                ':hpp'   => $item['hpp_satuan'],
                ':ref'   => $nomorRetur,
                ':ket'   => "Retur Penjualan Transaksi No. {$item['nomor_transaksi']}",
                ':by'    => $petugasId
            ]);

            // Jurnal Pembalik Retur Penjualan
            $periode = $this->db->query("SELECT id FROM periode_buku WHERE is_ditutup = 0 ORDER BY id DESC LIMIT 1")->fetch();
            if ($periode) {
                $noJrn = 'JRN-RET-' . date('YmdHis') . '-' . substr($nomorRetur, -4);
                $this->db->prepare("
                    INSERT INTO jurnal (
                        nomor_jurnal, periode_id, tanggal, sumber_transaksi, nomor_referensi,
                        keterangan, total_debit, total_kredit, dibuat_oleh, created_at
                    ) VALUES (
                        :no, :prd, CURDATE(), 'Retur Penjualan', :ref,
                        :ket, :deb, :krd, :pid, NOW()
                    )
                ")->execute([
                    ':no'  => $noJrn,
                    ':prd' => (int)$periode['id'],
                    ':ref' => $nomorRetur,
                    ':ket' => "Retur Penjualan Barang No. {$nomorRetur}",
                    ':deb' => $totalRetur,
                    ':krd' => $totalRetur,
                    ':pid' => $petugasId
                ]);
                $jurnalId = (int)$this->db->lastInsertId();

                $akunPendapatan = ($item['unit_usaha_id'] == 2) ? 13 : 12;
                $akunKas = ($metodeKembali === 'transfer_qris') ? 3 : 1;

                // Debit Pendapatan Penjualan (berkurang) vs Kredit Kas (keluar)
                $this->db->prepare("INSERT INTO jurnal_detail (jurnal_id, akun_id, posisi, jumlah, memo) VALUES (?, ?, 'debit', ?, ?)")
                    ->execute([$jurnalId, $akunPendapatan, $totalRetur, 'Pengurangan Pendapatan Retur']);
                $this->db->prepare("INSERT INTO jurnal_detail (jurnal_id, akun_id, posisi, jumlah, memo) VALUES (?, ?, 'kredit', ?, ?)")
                    ->execute([$jurnalId, $akunKas, $totalRetur, 'Pengembalian Uang Retur']);
            }

            $this->db->commit();
            return ['status' => true, 'pesan' => "Retur No. {$nomorRetur} sebesar " . format_rupiah($totalRetur) . " berhasil diproses. Stok barang telah dikembalikan."];
        } catch (\Throwable $e) {
            $this->db->rollBack();
            return ['status' => false, 'pesan' => 'Gagal memproses retur: ' . $e->getMessage()];
        }
    }

    // =========================================================================
    // 4. RIWAYAT TRANSAKSI PENJUALAN
    // =========================================================================

    public function getRiwayatTransaksi(array $filter = [], int $limit = 20, int $offset = 0): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filter['unit_usaha_id'])) {
            $where[] = 't.unit_usaha_id = :uid';
            $params[':uid'] = (int)$filter['unit_usaha_id'];
        }

        if (!empty($filter['tanggal'])) {
            $where[] = 'DATE(t.tanggal_transaksi) = :tgl';
            $params[':tgl'] = $filter['tanggal'];
        }

        if (!empty($filter['cari'])) {
            $where[] = '(t.nomor_transaksi LIKE :q OR a.nama_lengkap LIKE :q2 OR a.nim LIKE :q3)';
            $params[':q']  = "%{$filter['cari']}%";
            $params[':q2'] = "%{$filter['cari']}%";
            $params[':q3'] = "%{$filter['cari']}%";
        }

        $sql = "
            SELECT 
                t.*,
                u.nama_unit, u.kode_unit,
                a.nama_lengkap AS nama_anggota, a.nomor_anggota, a.nim,
                usr.username AS nama_kasir,
                p.metode_pembayaran, p.kembalian,
                COUNT(dt.id) AS total_item
            FROM transaksi t
            JOIN unit_usaha u ON t.unit_usaha_id = u.id
            JOIN users usr ON t.kasir_id = usr.id
            LEFT JOIN anggota a ON t.anggota_id = a.id
            LEFT JOIN pembayaran p ON t.id = p.transaksi_id
            LEFT JOIN detail_transaksi dt ON t.id = dt.transaksi_id
            WHERE " . implode(' AND ', $where) . "
            GROUP BY t.id
            ORDER BY t.id DESC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function countRiwayatTransaksi(array $filter = []): int
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filter['unit_usaha_id'])) {
            $where[] = 'unit_usaha_id = :uid';
            $params[':uid'] = (int)$filter['unit_usaha_id'];
        }

        if (!empty($filter['tanggal'])) {
            $where[] = 'DATE(tanggal_transaksi) = :tgl';
            $params[':tgl'] = $filter['tanggal'];
        }

        $sql = "SELECT COUNT(*) FROM transaksi WHERE " . implode(' AND ', $where);
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public function getDetailTransaksi(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT 
                t.*,
                u.nama_unit, u.kode_unit,
                a.nama_lengkap AS nama_anggota, a.nomor_anggota, a.nim,
                usr.username AS nama_kasir,
                p.metode_pembayaran, p.jumlah_bayar, p.jumlah_diterima, p.kembalian
            FROM transaksi t
            JOIN unit_usaha u ON t.unit_usaha_id = u.id
            JOIN users usr ON t.kasir_id = usr.id
            LEFT JOIN anggota a ON t.anggota_id = a.id
            LEFT JOIN pembayaran p ON t.id = p.transaksi_id
            WHERE t.id = :id
            LIMIT 1
        ");
        $stmt->execute([':id' => $id]);
        $trx = $stmt->fetch();
        if (!$trx) return null;

        $stmtDtl = $this->db->prepare("
            SELECT dt.*, pr.nama_produk, pr.kode_produk, pr.satuan
            FROM detail_transaksi dt
            JOIN produk pr ON dt.produk_id = pr.id
            WHERE dt.transaksi_id = :id
            ORDER BY dt.id ASC
        ");
        $stmtDtl->execute([':id' => $id]);
        $trx['items'] = $stmtDtl->fetchAll();

        return $trx;
    }
}
