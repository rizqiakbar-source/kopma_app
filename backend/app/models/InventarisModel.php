<?php
/**
 * Model Pengelolaan Stok, Kartu Stok, Stok Opname, Supplier & Pengadaan Barang
 * Proyek: KOPMA Multi-Unit Layanan (UKM Kopma Mandiri Polinela)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/app.php';

class InventarisModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = get_db();
    }

    // =========================================================================
    // 1. STOK PER UNIT USAHA & KARTU STOK
    // =========================================================================

    /**
     * Dapatkan daftar stok per unit usaha dengan filter
     */
    public function getStokList(int $unitId = 0, string $cari = '', int $kategoriId = 0): array
    {
        $where = ['p.is_deleted = 0'];
        $params = [];

        if ($unitId > 0) {
            $where[] = 'u.id = :uid';
            $params[':uid'] = $unitId;
        }

        if ($kategoriId > 0) {
            $where[] = 'p.kategori_id = :cat';
            $params[':cat'] = $kategoriId;
        }

        if (!empty($cari)) {
            $where[] = '(p.nama_produk LIKE :q OR p.kode_produk LIKE :q2)';
            $params[':q']  = "%$cari%";
            $params[':q2'] = "%$cari%";
        }

        $sql = "
            SELECT 
                s.id AS stok_id, s.jumlah_stok, s.updated_at,
                p.id AS produk_id, p.kode_produk, p.nama_produk, p.satuan, p.stok_minimum,
                p.harga_beli, p.harga_jual_umum, p.harga_jual_anggota,
                k.nama_kategori,
                u.id AS unit_id, u.kode_unit, u.nama_unit,
                (s.jumlah_stok * p.harga_beli) AS total_nilai_persediaan,
                CASE 
                    WHEN s.jumlah_stok <= 0 THEN 'habis'
                    WHEN s.jumlah_stok <= p.stok_minimum THEN 'kritis'
                    ELSE 'aman'
                END AS status_stok
            FROM stok s
            JOIN produk p ON s.produk_id = p.id
            JOIN unit_usaha u ON s.unit_usaha_id = u.id
            LEFT JOIN kategori k ON p.kategori_id = k.id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY u.id ASC, status_stok DESC, p.nama_produk ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Dapatkan riwayat mutasi kartu stok untuk suatu produk
     */
    public function getKartuStok(int $produkId, int $unitId = 0, int $limit = 50): array
    {
        $where = ['ks.produk_id = :pid'];
        $params = [':pid' => $produkId];

        if ($unitId > 0) {
            $where[] = 'ks.unit_usaha_id = :uid';
            $params[':uid'] = $unitId;
        }

        $sql = "
            SELECT 
                ks.*,
                p.nama_produk, p.kode_produk, p.satuan,
                u.nama_unit, u.kode_unit,
                usr.username AS nama_petugas
            FROM kartu_stok ks
            JOIN produk p ON ks.produk_id = p.id
            JOIN unit_usaha u ON ks.unit_usaha_id = u.id
            LEFT JOIN users usr ON ks.created_by = usr.id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY ks.id DESC
            LIMIT :limit
        ";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // =========================================================================
    // 2. STOK OPNAME (FISIK VS SISTEM DENGAN JURNAL PENYESUAIAN)
    // =========================================================================

    /**
     * Proses Stok Opname Fisik
     */
    public function recordStokOpname(int $produkId, int $unitId, int $stokFisik, string $alasan, int $petugasId): array
    {
        if ($stokFisik < 0) {
            return ['status' => false, 'pesan' => 'Stok fisik tidak boleh bernilai negatif.'];
        }

        $this->db->beginTransaction();
        try {
            // Kunci baris stok untuk update
            $stmtStk = $this->db->prepare("
                SELECT s.id, s.jumlah_stok, p.harga_beli, p.nama_produk, p.kode_produk
                FROM stok s
                JOIN produk p ON s.produk_id = p.id
                WHERE s.produk_id = :pid AND s.unit_usaha_id = :uid
                FOR UPDATE
            ");
            $stmtStk->execute([':pid' => $produkId, ':uid' => $unitId]);
            $curr = $stmtStk->fetch();

            if (!$curr) {
                $this->db->rollBack();
                return ['status' => false, 'pesan' => 'Entri persediaan unit tidak ditemukan.'];
            }

            $stokSistem = (int)$curr['jumlah_stok'];
            $selisih = $stokFisik - $stokSistem;
            $hpp = (float)$curr['harga_beli'];
            $nilaiSelisih = abs($selisih) * $hpp;

            // Generate nomor opname OPN-YYYYMMDD-XXXX
            $curDate = date('Ymd');
            $stmtNum = $this->db->prepare("SELECT awalan, panjang_angka, angka_terakhir, periode_terakhir FROM penomoran WHERE kode = 'OPNAME' FOR UPDATE");
            $stmtNum->execute();
            $numRow = $stmtNum->fetch();

            $lastPeriod = $numRow['periode_terakhir'] ?? $curDate;
            $lastNo     = (int)($numRow['angka_terakhir'] ?? 0);
            $panjang    = (int)($numRow['panjang_angka'] ?? 4);
            $prefix     = $numRow['awalan'] ?? 'OPN';

            $newNo = ($lastPeriod === $curDate) ? ($lastNo + 1) : 1;
            $lastPeriod = $curDate;

            $this->db->prepare("UPDATE penomoran SET angka_terakhir = :no, periode_terakhir = :prd WHERE kode = 'OPNAME'")
                ->execute([':no' => $newNo, ':prd' => $lastPeriod]);

            $nomorOpname = sprintf('%s-%s-%s', $prefix, $lastPeriod, str_pad((string)$newNo, $panjang, '0', STR_PAD_LEFT));

            // Simpan riwayat stok opname
            $stmtOpn = $this->db->prepare("
                INSERT INTO stok_opname (
                    nomor_opname, unit_usaha_id, tanggal_opname, produk_id,
                    stok_sistem, stok_fisik, selisih, nilai_selisih,
                    alasan, status, petugas_id, disetujui_oleh, created_at
                ) VALUES (
                    :no, :uid, CURDATE(), :pid,
                    :sis, :fis, :sel, :nil,
                    :als, 'disetujui', :pet, :app, NOW()
                )
            ");
            $stmtOpn->execute([
                ':no'  => $nomorOpname,
                ':uid' => $unitId,
                ':pid' => $produkId,
                ':sis' => $stokSistem,
                ':fis' => $stokFisik,
                ':sel' => $selisih,
                ':nil' => $nilaiSelisih,
                ':als' => $alasan,
                ':pet' => $petugasId,
                ':app' => $petugasId
            ]);

            // Jika ada selisih, lakukan penyesuaian stok dan mutasi kartu stok
            if ($selisih !== 0) {
                // Update stok menjadi nilai fisik
                $this->db->prepare("UPDATE stok SET jumlah_stok = :fis, updated_at = NOW() WHERE produk_id = :pid AND unit_usaha_id = :uid")
                    ->execute([':fis' => $stokFisik, ':pid' => $produkId, ':uid' => $unitId]);

                // Catat di kartu stok
                $tipeMutasi = ($selisih > 0) ? 'penyesuaian' : 'keluar';
                $ketMutasi = "Penyesuaian Stok Opname {$nomorOpname}: Selisih {$selisih} (" . ($selisih > 0 ? 'Surplus' : 'Defisit') . ")";
                
                $this->db->prepare("
                    INSERT INTO kartu_stok (
                        produk_id, unit_usaha_id, tipe_mutasi, jumlah,
                        stok_awal, stok_akhir, hpp_satuan, nomor_referensi, keterangan, created_by
                    ) VALUES (
                        :pid, :uid, :tipe, :jml,
                        :awal, :akhir, :hpp, :ref, :ket, :by
                    )
                ")->execute([
                    ':pid'   => $produkId,
                    ':uid'   => $unitId,
                    ':tipe'  => $tipeMutasi,
                    ':jml'   => abs($selisih),
                    ':awal'  => $stokSistem,
                    ':akhir' => $stokFisik,
                    ':hpp'   => $hpp,
                    ':ref'   => $nomorOpname,
                    ':ket'   => $ketMutasi,
                    ':by'    => $petugasId
                ]);

                // Jurnal Double-Entry Penyesuaian Persediaan (jika ada nilai selisih)
                if ($nilaiSelisih > 0) {
                    $periode = $this->db->query("SELECT id FROM periode_buku WHERE is_ditutup = 0 ORDER BY id DESC LIMIT 1")->fetch();
                    if ($periode) {
                        $noJrn = 'JRN-' . date('Ymd') . '-OPN' . substr($nomorOpname, -4);
                        $this->db->prepare("
                            INSERT INTO jurnal (
                                nomor_jurnal, periode_id, tanggal, sumber_transaksi, nomor_referensi,
                                keterangan, total_debit, total_kredit, dibuat_oleh, created_at
                            ) VALUES (
                                :no, :prd, CURDATE(), 'Stok Opname', :ref,
                                :ket, :deb, :krd, :pid, NOW()
                            )
                        ")->execute([
                            ':no'  => $noJrn,
                            ':prd' => (int)$periode['id'],
                            ':ref' => $nomorOpname,
                            ':ket' => "Penyesuaian Persediaan Opname: {$curr['nama_produk']} ({$nomorOpname})",
                            ':deb' => $nilaiSelisih,
                            ':krd' => $nilaiSelisih,
                            ':pid' => $petugasId
                        ]);
                        $jurnalId = (int)$this->db->lastInsertId();

                        $akunPersediaan = $this->db->query("SELECT id FROM akun WHERE kode_akun = '1-1040' LIMIT 1")->fetch()['id'] ?? 4;
                        $akunBebanOperasional = $this->db->query("SELECT id FROM akun WHERE kode_akun = '6-1040' LIMIT 1")->fetch()['id'] ?? 19;

                        if ($selisih < 0) {
                            // Defisit/Hilang/Rusak: Beban Perlengkapan/Selisih (Debit) vs Persediaan (Kredit)
                            $this->db->prepare("INSERT INTO jurnal_detail (jurnal_id, akun_id, posisi, jumlah, memo) VALUES (?, ?, 'debit', ?, ?)")
                                ->execute([$jurnalId, $akunBebanOperasional, $nilaiSelisih, 'Beban Selisih Stok Opname Defisit']);
                            $this->db->prepare("INSERT INTO jurnal_detail (jurnal_id, akun_id, posisi, jumlah, memo) VALUES (?, ?, 'kredit', ?, ?)")
                                ->execute([$jurnalId, $akunPersediaan, $nilaiSelisih, 'Pengurangan Persediaan Opname']);
                        } else {
                            // Surplus/Lebih: Persediaan (Debit) vs Pendapatan Lain/Beban (Kredit)
                            $this->db->prepare("INSERT INTO jurnal_detail (jurnal_id, akun_id, posisi, jumlah, memo) VALUES (?, ?, 'debit', ?, ?)")
                                ->execute([$jurnalId, $akunPersediaan, $nilaiSelisih, 'Penambahan Persediaan Opname']);
                            $this->db->prepare("INSERT INTO jurnal_detail (jurnal_id, akun_id, posisi, jumlah, memo) VALUES (?, ?, 'kredit', ?, ?)")
                                ->execute([$jurnalId, $akunBebanOperasional, $nilaiSelisih, 'Penyesuaian Surplus Persediaan']);
                        }
                    }
                }
            }

            log_activity($petugasId, 'STOK_OPNAME', 'stok_opname', $nomorOpname, null, [
                'produk' => $curr['nama_produk'], 'sistem' => $stokSistem, 'fisik' => $stokFisik, 'selisih' => $selisih
            ]);

            $this->db->commit();
            return [
                'status'       => true,
                'pesan'        => "Stok opname berhasil disimpan dengan Nomor: {$nomorOpname}. Stok terkini: {$stokFisik} unit.",
                'nomor_opname' => $nomorOpname
            ];
        } catch (\Throwable $e) {
            $this->db->rollBack();
            return ['status' => false, 'pesan' => 'Gagal memproses stok opname: ' . $e->getMessage()];
        }
    }

    /**
     * Dapatkan riwayat opname
     */
    public function getRiwayatOpname(int $limit = 30): array
    {
        $stmt = $this->db->prepare("
            SELECT 
                so.*,
                p.nama_produk, p.kode_produk, p.satuan,
                u.nama_unit, u.kode_unit,
                usr.username AS nama_petugas
            FROM stok_opname so
            JOIN produk p ON so.produk_id = p.id
            JOIN unit_usaha u ON so.unit_usaha_id = u.id
            LEFT JOIN users usr ON so.petugas_id = usr.id
            ORDER BY so.id DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // =========================================================================
    // 3. MASTER SUPPLIER
    // =========================================================================

    public function getSuppliers(bool $activeOnly = false): array
    {
        $sql = "
            SELECT s.*, COUNT(p.id) AS total_pengadaan
            FROM supplier s
            LEFT JOIN pengadaan p ON s.id = p.supplier_id
        ";
        if ($activeOnly) {
            $sql .= " WHERE s.is_aktif = 1 ";
        }
        $sql .= " GROUP BY s.id ORDER BY s.nama_supplier ASC ";
        return $this->db->query($sql)->fetchAll();
    }

    public function createSupplier(array $data): array
    {
        $nama   = trim($data['nama_supplier'] ?? '');
        $kontak = trim($data['kontak_person'] ?? '');
        $telp   = trim($data['no_telepon'] ?? '');
        $email  = trim($data['email'] ?? '');
        $alamat = trim($data['alamat'] ?? '');

        if (empty($nama) || empty($telp)) {
            return ['status' => false, 'pesan' => 'Nama supplier dan nomor telepon wajib diisi.'];
        }

        $kode = 'SUP-' . strtoupper(bin2hex(random_bytes(2)));

        $stmt = $this->db->prepare("
            INSERT INTO supplier (kode_supplier, nama_supplier, kontak_person, no_telepon, email, alamat, is_aktif)
            VALUES (:k, :n, :kp, :t, :e, :a, 1)
        ");
        $stmt->execute([':k' => $kode, ':n' => $nama, ':kp' => $kontak, ':t' => $telp, ':e' => $email, ':a' => $alamat]);
        return ['status' => true, 'pesan' => "Supplier '{$nama}' berhasil didaftarkan."];
    }

    public function updateSupplier(int $id, array $data): array
    {
        $nama   = trim($data['nama_supplier'] ?? '');
        $kontak = trim($data['kontak_person'] ?? '');
        $telp   = trim($data['no_telepon'] ?? '');
        $email  = trim($data['email'] ?? '');
        $alamat = trim($data['alamat'] ?? '');
        $aktif  = isset($data['is_aktif']) ? (int)$data['is_aktif'] : 1;

        if (empty($nama) || empty($telp)) {
            return ['status' => false, 'pesan' => 'Nama supplier dan nomor telepon wajib diisi.'];
        }

        $stmt = $this->db->prepare("
            UPDATE supplier SET 
                nama_supplier = :n, kontak_person = :kp, no_telepon = :t, email = :e, alamat = :a, is_aktif = :akt
            WHERE id = :id
        ");
        $stmt->execute([':n' => $nama, ':kp' => $kontak, ':t' => $telp, ':e' => $email, ':a' => $alamat, ':akt' => $aktif, ':id' => $id]);
        return ['status' => true, 'pesan' => "Data supplier '{$nama}' berhasil diperbarui."];
    }

    // =========================================================================
    // 4. PENGADAAN BARANG (PURCHASE ORDER & PENERIMAAN STOK OTOMATIS)
    // =========================================================================

    /**
     * Catat Pengadaan Barang Baru & Penerimaan Stok Otomatis
     */
    public function createPengadaan(array $header, array $items, int $petugasId): array
    {
        $supplierId = (int)($header['supplier_id'] ?? 0);
        $unitId     = (int)($header['unit_usaha_id'] ?? 0);
        $tgl        = $header['tanggal_pengadaan'] ?? date('Y-m-d');
        $catatan    = trim($header['catatan'] ?? '');

        if ($supplierId <= 0 || $unitId <= 0 || empty($items)) {
            return ['status' => false, 'pesan' => 'Supplier, unit usaha tujuan, dan minimal 1 item produk pengadaan wajib diisi.'];
        }

        $this->db->beginTransaction();
        try {
            // Hitung total biaya
            $totalBiaya = 0.00;
            foreach ($items as $item) {
                $jml = max(1, (int)($item['jumlah'] ?? 0));
                $hrg = max(0.00, (float)($item['harga_satuan'] ?? 0));
                $totalBiaya += ($jml * $hrg);
            }

            // Generate Nomor Pengadaan PO-YYYYMMDD-XXXX
            $curPeriod = date('Ymd');
            $stmtNum = $this->db->prepare("SELECT awalan, panjang_angka, angka_terakhir, periode_terakhir FROM penomoran WHERE kode = 'PENGADAAN' FOR UPDATE");
            $stmtNum->execute();
            $numRow = $stmtNum->fetch();

            $lastPeriod = $numRow['periode_terakhir'] ?? $curPeriod;
            $lastNo     = (int)($numRow['angka_terakhir'] ?? 0);
            $panjang    = (int)($numRow['panjang_angka'] ?? 4);
            $prefix     = $numRow['awalan'] ?? 'PO';

            $newNo = ($lastPeriod === $curPeriod) ? ($lastNo + 1) : 1;
            $lastPeriod = $curPeriod;

            $this->db->prepare("UPDATE penomoran SET angka_terakhir = :no, periode_terakhir = :prd WHERE kode = 'PENGADAAN'")
                ->execute([':no' => $newNo, ':prd' => $lastPeriod]);

            $nomorPO = sprintf('%s-%s-%s', $prefix, $lastPeriod, str_pad((string)$newNo, $panjang, '0', STR_PAD_LEFT));

            // Simpan Header Pengadaan (Status langsung: 'diterima' karena barang langsung masuk fisik)
            $stmtHead = $this->db->prepare("
                INSERT INTO pengadaan (
                    nomor_pengadaan, supplier_id, unit_usaha_id, tanggal_pengadaan,
                    total_biaya, status, catatan, dibuat_oleh, created_at
                ) VALUES (
                    :no, :sup, :uid, :tgl,
                    :tot, 'diterima', :cat, :by, NOW()
                )
            ");
            $stmtHead->execute([
                ':no'  => $nomorPO,
                ':sup' => $supplierId,
                ':uid' => $unitId,
                ':tgl' => $tgl,
                ':tot' => $totalBiaya,
                ':cat' => $catatan,
                ':by'  => $petugasId
            ]);
            $pengadaanId = (int)$this->db->lastInsertId();

            // Simpan Detail Pengadaan, Update Stok & Kartu Stok
            $stmtDtl = $this->db->prepare("
                INSERT INTO detail_pengadaan (
                    pengadaan_id, produk_id, jumlah_dipesan, jumlah_diterima,
                    harga_satuan, subtotal, tanggal_kadaluarsa
                ) VALUES (
                    :po, :pid, :pesan, :terima,
                    :hrg, :sub, :exp
                )
            ");

            foreach ($items as $item) {
                $pid    = (int)$item['produk_id'];
                $jml    = max(1, (int)$item['jumlah']);
                $hrg    = (float)$item['harga_satuan'];
                $sub    = $jml * $hrg;
                $exp    = !empty($item['tanggal_kadaluarsa']) ? $item['tanggal_kadaluarsa'] : null;

                $stmtDtl->execute([
                    ':po'     => $pengadaanId,
                    ':pid'    => $pid,
                    ':pesan'  => $jml,
                    ':terima' => $jml,
                    ':hrg'    => $hrg,
                    ':sub'    => $sub,
                    ':exp'    => $exp
                ]);

                // Update Stok di Unit Usaha dengan SELECT FOR UPDATE
                $stmtCurrStk = $this->db->prepare("SELECT jumlah_stok FROM stok WHERE produk_id = :pid AND unit_usaha_id = :uid FOR UPDATE");
                $stmtCurrStk->execute([':pid' => $pid, ':uid' => $unitId]);
                $stkRow = $stmtCurrStk->fetch();

                $stkSebelum = $stkRow ? (int)$stkRow['jumlah_stok'] : 0;
                $stkSetelah = $stkSebelum + $jml;

                if ($stkRow) {
                    $this->db->prepare("UPDATE stok SET jumlah_stok = :stk, updated_at = NOW() WHERE produk_id = :pid AND unit_usaha_id = :uid")
                        ->execute([':stk' => $stkSetelah, ':pid' => $pid, ':uid' => $unitId]);
                } else {
                    $this->db->prepare("INSERT INTO stok (produk_id, unit_usaha_id, jumlah_stok, updated_at) VALUES (:pid, :uid, :stk, NOW())")
                        ->execute([':pid' => $pid, ':uid' => $unitId, ':stk' => $stkSetelah]);
                }

                // Catat Kartu Stok (Masuk Pembelian)
                $this->db->prepare("
                    INSERT INTO kartu_stok (
                        produk_id, unit_usaha_id, tipe_mutasi, jumlah,
                        stok_awal, stok_akhir, hpp_satuan, nomor_referensi, keterangan, created_by
                    ) VALUES (
                        :pid, :uid, 'masuk', :jml,
                        :awal, :akhir, :hpp, :ref, :ket, :by
                    )
                ")->execute([
                    ':pid'   => $pid,
                    ':uid'   => $unitId,
                    ':jml'   => $jml,
                    ':awal'  => $stkSebelum,
                    ':akhir' => $stkSetelah,
                    ':hpp'   => $hrg,
                    ':ref'   => $nomorPO,
                    ':ket'   => "Penerimaan Barang Masuk Pengadaan No. {$nomorPO}",
                    ':by'    => $petugasId
                ]);

                // Update HPP Rata-rata Bergerak di master produk jika berbeda
                $this->db->prepare("UPDATE produk SET harga_beli = :hrg WHERE id = :pid")
                    ->execute([':hrg' => $hrg, ':pid' => $pid]);
            }

            // Jurnal Double Entry Otomatis Pengadaan (Debit: Persediaan Barang Dagang 1-1040, Kredit: Kas Kasir/Bank 1-1010)
            if ($totalBiaya > 0) {
                $periode = $this->db->query("SELECT id FROM periode_buku WHERE is_ditutup = 0 ORDER BY id DESC LIMIT 1")->fetch();
                if ($periode) {
                    $noJrn = 'JRN-' . date('Ymd') . '-PO' . substr($nomorPO, -4);
                    $this->db->prepare("
                        INSERT INTO jurnal (
                            nomor_jurnal, periode_id, tanggal, sumber_transaksi, nomor_referensi,
                            keterangan, total_debit, total_kredit, dibuat_oleh, created_at
                        ) VALUES (
                            :no, :prd, CURDATE(), 'Pengadaan Barang', :ref,
                            :ket, :deb, :krd, :pid, NOW()
                        )
                    ")->execute([
                        ':no'  => $noJrn,
                        ':prd' => (int)$periode['id'],
                        ':ref' => $nomorPO,
                        ':ket' => "Pembelian Pengadaan Barang Masuk No. {$nomorPO}",
                        ':deb' => $totalBiaya,
                        ':krd' => $totalBiaya,
                        ':pid' => $petugasId
                    ]);
                    $jurnalId = (int)$this->db->lastInsertId();

                    $akunPersediaan = $this->db->query("SELECT id FROM akun WHERE kode_akun = '1-1040' LIMIT 1")->fetch()['id'] ?? 4;
                    $akunKas = $this->db->query("SELECT id FROM akun WHERE kode_akun = '1-1010' LIMIT 1")->fetch()['id'] ?? 1;

                    // Debit: Persediaan Barang Dagang
                    $this->db->prepare("INSERT INTO jurnal_detail (jurnal_id, akun_id, posisi, jumlah, memo) VALUES (?, ?, 'debit', ?, ?)")
                        ->execute([$jurnalId, $akunPersediaan, $totalBiaya, 'Penambahan Persediaan Barang Masuk']);

                    // Kredit: Kas Koperasi (Kasir Mart)
                    $this->db->prepare("INSERT INTO jurnal_detail (jurnal_id, akun_id, posisi, jumlah, memo) VALUES (?, ?, 'kredit', ?, ?)")
                        ->execute([$jurnalId, $akunKas, $totalBiaya, 'Pengeluaran Kas Pembelian Barang']);
                }
            }

            log_activity($petugasId, 'PENGADAAN_BARANG', 'pengadaan', $nomorPO, null, [
                'nomor' => $nomorPO, 'total_biaya' => $totalBiaya, 'item_count' => count($items)
            ]);

            $this->db->commit();
            return [
                'status'          => true,
                'pesan'           => "Pengadaan No. {$nomorPO} berhasil diproses. Stok barang telah otomatis bertambah.",
                'pengadaan_id'    => $pengadaanId,
                'nomor_pengadaan' => $nomorPO
            ];
        } catch (\Throwable $e) {
            $this->db->rollBack();
            return ['status' => false, 'pesan' => 'Gagal memproses pengadaan: ' . $e->getMessage()];
        }
    }

    /**
     * Dapatkan riwayat daftar pengadaan barang
     */
    public function getRiwayatPengadaan(int $limit = 30): array
    {
        $stmt = $this->db->prepare("
            SELECT 
                p.*,
                s.nama_supplier, s.kode_supplier,
                u.nama_unit, u.kode_unit,
                usr.username AS nama_pembuat,
                COUNT(dp.id) AS total_item
            FROM pengadaan p
            JOIN supplier s ON p.supplier_id = s.id
            JOIN unit_usaha u ON p.unit_usaha_id = u.id
            LEFT JOIN users usr ON p.dibuat_oleh = usr.id
            LEFT JOIN detail_pengadaan dp ON p.id = dp.pengadaan_id
            GROUP BY p.id
            ORDER BY p.id DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}

