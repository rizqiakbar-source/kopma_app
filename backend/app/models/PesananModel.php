<?php
/**
 * Model Pemesanan Mandiri Anggota & Pre-Order KOPMA Mandiri Polinela
 * Proyek: KOPMA Multi-Unit Layanan
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/app.php';

class PesananModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = get_db();
    }

    /**
     * Buat Pesanan Baru oleh Anggota (Melalui Portal Mandiri)
     */
    public function createPesanan(int $anggotaId, int $unitId, array $items, string $metodeBayar, ?string $buktiTransfer = null, ?string $catatan = ''): array
    {
        if ($anggotaId <= 0 || $unitId <= 0 || empty($items)) {
            return ['status' => false, 'pesan' => 'Pilih unit usaha dan minimal 1 produk pesanan.'];
        }

        $this->db->beginTransaction();
        try {
            // Hitung total dengan harga khusus anggota
            $totalHarga = 0.00;
            $itemDetails = [];

            foreach ($items as $it) {
                $pid = (int)($it['produk_id'] ?? 0);
                $qty = max(1, (int)($it['jumlah'] ?? 1));

                $stmtP = $this->db->prepare("SELECT id, nama_produk, kode_produk, harga_jual_anggota, harga_beli FROM produk WHERE id = :pid AND is_deleted = 0");
                $stmtP->execute([':pid' => $pid]);
                $prod = $stmtP->fetch();

                if (!$prod) {
                    $this->db->rollBack();
                    return ['status' => false, 'pesan' => "Produk ID {$pid} tidak valid atau telah dihapus."];
                }

                $stmtCekStk = $this->db->prepare("SELECT jumlah_stok FROM stok WHERE produk_id = :pid AND unit_usaha_id = :uid FOR UPDATE");
                $stmtCekStk->execute([':pid' => $pid, ':uid' => $unitId]);
                $stkTersedia = (int)($stmtCekStk->fetchColumn() ?: 0);
                if ($stkTersedia < $qty) {
                    $this->db->rollBack();
                    return ['status' => false, 'pesan' => "Stok {$prod['nama_produk']} di unit layanan yang dipilih tidak mencukupi (tersisa {$stkTersedia})."];
                }

                $hrg = (float)$prod['harga_jual_anggota'];
                $sub = $qty * $hrg;
                $totalHarga += $sub;

                $itemDetails[] = [
                    'produk_id'    => $pid,
                    'nama_produk'  => $prod['nama_produk'],
                    'jumlah'       => $qty,
                    'harga_satuan' => $hrg,
                    'subtotal'     => $sub
                ];
            }

            if (!in_array($metodeBayar, ['tunai', 'transfer_qris'], true)) {
                $metodeBayar = 'tunai';
            }

            // Generate Nomor Pesanan ORD-YYYYMMDD-XXXX
            $curPeriod = date('Ymd');
            $stmtNum = $this->db->prepare("SELECT awalan, panjang_angka, angka_terakhir, periode_terakhir FROM penomoran WHERE kode = 'PESANAN' FOR UPDATE");
            $stmtNum->execute();
            $numRow = $stmtNum->fetch();

            $lastPeriod = $numRow['periode_terakhir'] ?? $curPeriod;
            $lastNo     = (int)($numRow['angka_terakhir'] ?? 0);
            $panjang    = (int)($numRow['panjang_angka'] ?? 4);
            $prefix     = $numRow['awalan'] ?? 'ORD';

            $newNo = ($lastPeriod === $curPeriod) ? ($lastNo + 1) : 1;
            $lastPeriod = $curPeriod;

            $this->db->prepare("UPDATE penomoran SET angka_terakhir = :no, periode_terakhir = :prd WHERE kode = 'PESANAN'")
                ->execute([':no' => $newNo, ':prd' => $lastPeriod]);

            $nomorPesanan = sprintf('%s-%s-%s', $prefix, $lastPeriod, str_pad((string)$newNo, $panjang, '0', STR_PAD_LEFT));
            $kodeAmbil = 'AMBIL-' . strtoupper(bin2hex(random_bytes(3)));

            // Simpan Header Pesanan
            $stmtPes = $this->db->prepare("
                INSERT INTO pesanan (
                    nomor_pesanan, anggota_id, unit_usaha_id, tanggal_pesanan,
                    total_harga, diskon, total_akhir, metode_pembayaran,
                    status_pesanan, kode_pengambilan, catatan, created_at
                ) VALUES (
                    :no, :aid, :uid, NOW(),
                    :tot, 0.00, :tot_akhir, :metode,
                    'menunggu', :kode, :cat, NOW()
                )
            ");
            $stmtPes->execute([
                ':no'        => $nomorPesanan,
                ':aid'       => $anggotaId,
                ':uid'       => $unitId,
                ':tot'       => $totalHarga,
                ':tot_akhir' => $totalHarga,
                ':metode'    => $metodeBayar,
                ':kode'      => $kodeAmbil,
                ':cat'       => $catatan
            ]);
            $pesananId = (int)$this->db->lastInsertId();

            // Simpan Detail Item Pesanan
            $stmtDtl = $this->db->prepare("
                INSERT INTO detail_pesanan (pesanan_id, produk_id, jumlah, harga_satuan, subtotal)
                VALUES (:oid, :pid, :jml, :hrg, :sub)
            ");
            foreach ($itemDetails as $it) {
                $stmtDtl->execute([
                    ':oid' => $pesananId,
                    ':pid' => $it['produk_id'],
                    ':jml' => $it['jumlah'],
                    ':hrg' => $it['harga_satuan'],
                    ':sub' => $it['subtotal']
                ]);
            }

            // Simpan Data Pembayaran Pesanan
            $statusVerif = 'menunggu';
            $stmtPay = $this->db->prepare("
                INSERT INTO pembayaran (
                    nomor_pembayaran, pesanan_id, metode_pembayaran,
                    jumlah_bayar, jumlah_diterima, kembalian, bukti_transfer,
                    status_verifikasi, created_at
                ) VALUES (
                    :no, :oid, :metode,
                    :bayar, :terima, 0.00, :bukti,
                    :status, NOW()
                )
            ");
            $noPay = 'PAY-ORD-' . date('Ymd') . '-' . substr($nomorPesanan, -4);
            $stmtPay->execute([
                ':no'     => $noPay,
                ':oid'    => $pesananId,
                ':metode' => $metodeBayar,
                ':bayar'  => $totalHarga,
                ':terima' => $totalHarga,
                ':bukti'  => $buktiTransfer,
                ':status' => $statusVerif
            ]);

            // Notifikasi ke sistem
            $this->db->prepare("
                INSERT INTO notifikasi (user_id, judul, pesan, tautan, is_dibaca, created_at)
                VALUES (1, 'Pesanan Belanja Baru Masuk', :msg, 'frontend/views/admin/transaksi.php?tab=pesanan', 0, NOW())
            ")->execute([':msg' => "Pesanan baru {$nomorPesanan} senilai " . format_rupiah($totalHarga) . " telah dibuat oleh anggota."]);

            $this->db->commit();
            return [
                'status'           => true,
                'pesan'            => "Pesanan {$nomorPesanan} berhasil dibuat. Simpan Kode Pengambilan: {$kodeAmbil} untuk ditunjukkan ke kasir saat mengambil pesanan.",
                'pesanan_id'       => $pesananId,
                'nomor_pesanan'    => $nomorPesanan,
                'kode_pengambilan' => $kodeAmbil,
                'total_akhir'      => $totalHarga
            ];
        } catch (\Throwable $e) {
            $this->db->rollBack();
            return ['status' => false, 'pesan' => 'Gagal membuat pesanan: ' . $e->getMessage()];
        }
    }

    /**
     * Dapatkan daftar pesanan untuk anggota login
     */
    public function getPesananByAnggota(int $anggotaId, string $status = ''): array
    {
        $where = ['p.anggota_id = :aid'];
        $params = [':aid' => $anggotaId];

        if (!empty($status)) {
            $where[] = 'p.status_pesanan = :st';
            $params[':st'] = $status;
        }

        $sql = "
            SELECT 
                p.*,
                u.nama_unit, u.kode_unit,
                COUNT(dp.id) AS total_item,
                pay.bukti_transfer, pay.status_verifikasi
            FROM pesanan p
            JOIN unit_usaha u ON p.unit_usaha_id = u.id
            LEFT JOIN detail_pesanan dp ON p.id = dp.pesanan_id
            LEFT JOIN pembayaran pay ON p.id = pay.pesanan_id
            WHERE " . implode(' AND ', $where) . "
            GROUP BY p.id
            ORDER BY p.id DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Dapatkan daftar seluruh pesanan untuk Admin
     */
    public function getDaftarPesananAdmin(array $filter = [], int $limit = 30, int $offset = 0): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filter['status'])) {
            $where[] = 'p.status_pesanan = :st';
            $params[':st'] = $filter['status'];
        }

        if (!empty($filter['unit_id'])) {
            $where[] = 'p.unit_usaha_id = :uid';
            $params[':uid'] = (int)$filter['unit_id'];
        }

        if (!empty($filter['cari'])) {
            $where[] = '(p.nomor_pesanan LIKE :q OR p.kode_pengambilan LIKE :q2 OR a.nama_lengkap LIKE :q3 OR a.nim LIKE :q4)';
            $params[':q']  = "%{$filter['cari']}%";
            $params[':q2'] = "%{$filter['cari']}%";
            $params[':q3'] = "%{$filter['cari']}%";
            $params[':q4'] = "%{$filter['cari']}%";
        }

        $sql = "
            SELECT 
                p.*,
                u.nama_unit, u.kode_unit,
                a.nama_lengkap AS nama_anggota, a.nomor_anggota, a.nim,
                pay.bukti_transfer, pay.status_verifikasi,
                COUNT(dp.id) AS total_item
            FROM pesanan p
            JOIN unit_usaha u ON p.unit_usaha_id = u.id
            JOIN anggota a ON p.anggota_id = a.id
            LEFT JOIN detail_pesanan dp ON p.id = dp.pesanan_id
            LEFT JOIN pembayaran pay ON p.id = pay.pesanan_id
            WHERE " . implode(' AND ', $where) . "
            GROUP BY p.id
            ORDER BY p.id DESC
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

    /**
     * Hitung total pesanan admin untuk pagination dan badge notifikasi
     */
    public function countDaftarPesananAdmin(array $filter = []): int
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filter['status'])) {
            $where[] = 'p.status_pesanan = :st';
            $params[':st'] = $filter['status'];
        }

        if (!empty($filter['unit_id'])) {
            $where[] = 'p.unit_usaha_id = :uid';
            $params[':uid'] = (int)$filter['unit_id'];
        }

        if (!empty($filter['cari'])) {
            $where[] = '(p.nomor_pesanan LIKE :q OR p.kode_pengambilan LIKE :q2 OR a.nama_lengkap LIKE :q3 OR a.nim LIKE :q4)';
            $params[':q']  = "%{$filter['cari']}%";
            $params[':q2'] = "%{$filter['cari']}%";
            $params[':q3'] = "%{$filter['cari']}%";
            $params[':q4'] = "%{$filter['cari']}%";
        }

        $sql = "
            SELECT COUNT(*)
            FROM pesanan p
            JOIN anggota a ON p.anggota_id = a.id
            WHERE " . implode(' AND ', $where);

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Update Status Pesanan oleh Admin (diproses, siap diambil, selesai, dibatalkan)
     */
    public function updateStatusPesanan(int $pesananId, string $status, int $petugasId): array
    {
        $allowedStatuses = ['menunggu', 'diproses', 'siap_diambil', 'selesai', 'dibatalkan'];
        if (!in_array($status, $allowedStatuses, true)) {
            return ['status' => false, 'pesan' => 'Status pesanan tidak valid.'];
        }

        $stmt = $this->db->prepare("SELECT * FROM pesanan WHERE id = :id");
        $stmt->execute([':id' => $pesananId]);
        $pes = $stmt->fetch();

        if (!$pes) {
            return ['status' => false, 'pesan' => 'Pesanan tidak ditemukan.'];
        }

        if (in_array($pes['status_pesanan'], ['selesai', 'dibatalkan'], true)) {
            return ['status' => false, 'pesan' => 'Pesanan yang sudah selesai atau dibatalkan tidak dapat diubah lagi.'];
        }

        $this->db->beginTransaction();
        try {
            $this->db->prepare("UPDATE pesanan SET status_pesanan = :st WHERE id = :id")
                ->execute([':st' => $status, ':id' => $pesananId]);

            if (in_array($status, ['diproses', 'siap_diambil', 'selesai'], true)) {
                $this->db->prepare("
                    UPDATE pembayaran
                    SET status_verifikasi = 'terverifikasi',
                        diverifikasi_oleh = :uid,
                        waktu_verifikasi = COALESCE(waktu_verifikasi, NOW())
                    WHERE pesanan_id = :pid
                ")->execute([':uid' => $petugasId, ':pid' => $pesananId]);
            } elseif ($status === 'dibatalkan') {
                $this->db->prepare("
                    UPDATE pembayaran
                    SET status_verifikasi = 'ditolak',
                        diverifikasi_oleh = :uid,
                        waktu_verifikasi = NOW()
                    WHERE pesanan_id = :pid
                ")->execute([':uid' => $petugasId, ':pid' => $pesananId]);
            }

            // Jika pesanan selesai (barang diserahkan ke anggota):
            if ($status === 'selesai' && $pes['status_pesanan'] !== 'selesai') {
                // Potong stok produk di unit usaha terkait dan catat kartu stok
                $items = $this->db->query("SELECT produk_id, jumlah, harga_satuan FROM detail_pesanan WHERE pesanan_id = {$pesananId}")->fetchAll();
                foreach ($items as $it) {
                    $pid = (int)$it['produk_id'];
                    $qty = (int)$it['jumlah'];

                    $stmtStk = $this->db->prepare("SELECT jumlah_stok, p.harga_beli, p.nama_produk FROM stok s JOIN produk p ON s.produk_id = p.id WHERE s.produk_id = :pid AND s.unit_usaha_id = :uid FOR UPDATE");
                    $stmtStk->execute([':pid' => $pid, ':uid' => $pes['unit_usaha_id']]);
                    $rowStk = $stmtStk->fetch();

                    $stkAwal = $rowStk ? (int)$rowStk['jumlah_stok'] : 0;
                    if ($stkAwal < $qty) {
                        $this->db->rollBack();
                        $namaProd = $rowStk['nama_produk'] ?? "ID {$pid}";
                        return ['status' => false, 'pesan' => "Stok {$namaProd} di unit terkait tidak mencukupi (tersisa {$stkAwal})."];
                    }
                    $stkAkhir = $stkAwal - $qty;
                    $hpp = $rowStk ? (float)$rowStk['harga_beli'] : 0.00;

                    $this->db->prepare("UPDATE stok SET jumlah_stok = :stk, updated_at = NOW() WHERE produk_id = :pid AND unit_usaha_id = :uid")
                        ->execute([':stk' => $stkAkhir, ':pid' => $pid, ':uid' => $pes['unit_usaha_id']]);

                    $this->db->prepare("
                        INSERT INTO kartu_stok (
                            produk_id, unit_usaha_id, tipe_mutasi, jumlah,
                            stok_awal, stok_akhir, hpp_satuan, nomor_referensi, keterangan, created_by
                        ) VALUES (
                            :pid, :uid, 'keluar', :jml,
                            :awal, :akhir, :hpp, :ref, :ket, :by
                        )
                    ")->execute([
                        ':pid'   => $pid,
                        ':uid'   => $pes['unit_usaha_id'],
                        ':jml'   => $qty,
                        ':awal'  => $stkAwal,
                        ':akhir' => $stkAkhir,
                        ':hpp'   => $hpp,
                        ':ref'   => $pes['nomor_pesanan'],
                        ':ket'   => "Penyerahan Barang Pre-Order No. {$pes['nomor_pesanan']}",
                        ':by'    => $petugasId
                    ]);
                }
            }

            $this->db->commit();
            return ['status' => true, 'pesan' => "Status pesanan {$pes['nomor_pesanan']} berhasil diubah menjadi '" . ucfirst(str_replace('_', ' ', $status)) . "'."];
        } catch (\Throwable $e) {
            $this->db->rollBack();
            return ['status' => false, 'pesan' => 'Gagal mengubah status pesanan: ' . $e->getMessage()];
        }
    }

    /**
     * Dapatkan detail rincian item pesanan
     */
    public function getDetailPesanan(int $pesananId): array
    {
        $stmt = $this->db->prepare("
            SELECT 
                dp.*,
                pr.nama_produk, pr.kode_produk, pr.satuan
            FROM detail_pesanan dp
            JOIN produk pr ON dp.produk_id = pr.id
            WHERE dp.pesanan_id = :id
            ORDER BY dp.id ASC
        ");
        $stmt->execute([':id' => $pesananId]);
        return $stmt->fetchAll();
    }
}
