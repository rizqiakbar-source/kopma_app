<?php
/**
 * Model Data Dashboard Admin & Anggota
 * Proyek: KOPMA Multi-Unit Layanan
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/database.php';

class DashboardModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = get_db();
    }

    /**
     * Dapatkan ringkasan metrik statistik utama untuk Dashboard Administrator
     */
    public function getAdminStats(): array
    {
        // 1. Total Anggota Aktif
        $qAnggota = $this->db->query("SELECT COUNT(*) AS total FROM anggota WHERE status_keanggotaan = 'aktif'")->fetch();
        $totalAnggota = (int)($qAnggota['total'] ?? 0);

        // 2. Omzet Hari Ini
        $qHari = $this->db->query("SELECT COALESCE(SUM(total_akhir), 0) AS total FROM transaksi WHERE status_transaksi = 'selesai' AND DATE(tanggal_transaksi) = CURRENT_DATE()")->fetch();
        $omzetHariIni = (float)($qHari['total'] ?? 0.00);

        // 4. Omzet & Transaksi Bulan Ini
        $qBulan = $this->db->query("
            SELECT 
                COUNT(*) AS total_trx,
                COALESCE(SUM(total_akhir), 0) AS total_omzet,
                COALESCE(SUM(total_akhir - total_hpp), 0) AS laba_kotor
            FROM transaksi 
            WHERE status_transaksi = 'selesai' 
              AND MONTH(tanggal_transaksi) = MONTH(CURRENT_DATE()) 
              AND YEAR(tanggal_transaksi) = YEAR(CURRENT_DATE())
        ")->fetch();
        $totalTrxBulanIni = (int)($qBulan['total_trx'] ?? 0);
        $omzetBulanIni = (float)($qBulan['total_omzet'] ?? 0.00);
        $labaKotorBulanIni = (float)($qBulan['laba_kotor'] ?? 0.00);

        // 5. Total Produk & Stok Kritis
        $qProduk = $this->db->query("SELECT COUNT(*) AS total FROM produk WHERE is_deleted = 0 AND is_aktif = 1")->fetch();
        $totalProduk = (int)($qProduk['total'] ?? 0);

        $qKritis = $this->db->query("SELECT COUNT(*) AS total FROM view_stok_kritis")->fetch();
        $totalStokKritis = (int)($qKritis['total'] ?? 0);

        // 6. Pesanan Online Menunggu Tindakan
        $qPesanan = $this->db->query("SELECT COUNT(*) AS total FROM pesanan WHERE status_pesanan = 'menunggu'")->fetch();
        $pesananMenunggu = (int)($qPesanan['total'] ?? 0);

        // 7. Cek Shift Kasir yang Sedang Aktif
        $qShift = $this->db->query("
            SELECT s.id, s.nomor_shift, s.waktu_buka, s.saldo_awal_kas, u.nama_unit, usr.username AS kasir_nama
            FROM shift_kasir s
            JOIN unit_usaha u ON s.unit_usaha_id = u.id
            JOIN users usr ON s.kasir_id = usr.id
            WHERE s.status = 'aktif'
            ORDER BY s.id DESC
            LIMIT 1
        ")->fetch();

        return [
            'total_anggota'             => $totalAnggota,
            'omzet_hari_ini'            => $omzetHariIni,
            'omzet_bulan_ini'           => $omzetBulanIni,
            'laba_kotor_bulan_ini'      => $labaKotorBulanIni,
            'total_transaksi_bulan_ini' => $totalTrxBulanIni,
            'total_produk'              => $totalProduk,
            'total_stok_kritis'         => $totalStokKritis,
            'pesanan_menunggu'          => $pesananMenunggu,
            'shift_aktif'               => $qShift ?: null
        ];
    }

    /**
     * Dapatkan tren penjualan 7 hari terakhir untuk Chart.js (Line Chart)
     */
    public function getSalesChartLast7Days(): array
    {
        $labels = [];
        $salesData = [];
        $trxCountData = [];

        // Buat daftar 7 tanggal terakhir (termasuk hari ini)
        for ($i = 6; $i >= 0; $i--) {
            $tgl = date('Y-m-d', strtotime("-{$i} days"));
            $label = date('d M', strtotime($tgl));
            $labels[] = $label;
            $salesData[$tgl] = 0.00;
            $trxCountData[$tgl] = 0;
        }

        $startDate = date('Y-m-d', strtotime('-6 days'));
        $stmt = $this->db->prepare("
            SELECT 
                DATE(tanggal_transaksi) AS tgl,
                COUNT(id) AS jml_trx,
                COALESCE(SUM(total_akhir), 0.00) AS total_omzet
            FROM transaksi
            WHERE status_transaksi = 'selesai'
              AND DATE(tanggal_transaksi) >= :start_date
            GROUP BY DATE(tanggal_transaksi)
        ");
        $stmt->execute([':start_date' => $startDate]);
        $rows = $stmt->fetchAll();

        foreach ($rows as $r) {
            $tgl = $r['tgl'];
            if (isset($salesData[$tgl])) {
                $salesData[$tgl] = (float)$r['total_omzet'];
                $trxCountData[$tgl] = (int)$r['jml_trx'];
            }
        }

        return [
            'labels'   => $labels,
            'omzet'    => array_values($salesData),
            'transaksi'=> array_values($trxCountData)
        ];
    }

    /**
     * Dapatkan komposisi metode pembayaran penjualan (Tunai vs Transfer/QRIS) untuk Doughnut Chart
     */
    public function getPaymentMethodComposition(): array
    {
        $stmt = $this->db->query("
            SELECT 
                COALESCE(SUM(CASE WHEN p.metode_pembayaran = 'tunai' THEN t.total_akhir ELSE 0.00 END), 0.00) AS tunai,
                COALESCE(SUM(CASE WHEN p.metode_pembayaran = 'transfer_qris' THEN t.total_akhir ELSE 0.00 END), 0.00) AS qris
            FROM transaksi t
            JOIN pembayaran p ON t.id = p.transaksi_id
            WHERE t.status_transaksi = 'selesai'
        ");
        $row = $stmt->fetch();

        return [
            'tunai' => (float)($row['tunai'] ?? 0.00),
            'qris'  => (float)($row['qris'] ?? 0.00)
        ];
    }

    /**
     * Dapatkan perbandingan omzet per unit usaha untuk Bar Chart
     */
    public function getSalesByUnitUsaha(): array
    {
        $stmt = $this->db->query("
            SELECT 
                u.nama_unit,
                COALESCE(SUM(t.total_akhir), 0.00) AS total_omzet
            FROM unit_usaha u
            LEFT JOIN transaksi t ON u.id = t.unit_usaha_id AND t.status_transaksi = 'selesai'
            WHERE u.is_aktif = 1
            GROUP BY u.id, u.nama_unit
            ORDER BY u.id ASC
        ");
        $rows = $stmt->fetchAll();

        $labels = [];
        $data = [];
        foreach ($rows as $r) {
            $labels[] = $r['nama_unit'];
            $data[] = (float)$r['total_omzet'];
        }

        return [
            'labels' => $labels,
            'data'   => $data
        ];
    }

    /**
     * Ambil 5 transaksi terbaru
     */
    public function getRecentTransactions(int $limit = 5): array
    {
        $stmt = $this->db->prepare("
            SELECT 
                t.id, t.nomor_transaksi, t.tanggal_transaksi, t.total_akhir, t.status_transaksi,
                u.nama_unit,
                usr.username AS nama_kasir,
                a.nama_lengkap AS nama_anggota,
                p.metode_pembayaran
            FROM transaksi t
            JOIN unit_usaha u ON t.unit_usaha_id = u.id
            JOIN users usr ON t.kasir_id = usr.id
            LEFT JOIN anggota a ON t.anggota_id = a.id
            LEFT JOIN pembayaran p ON t.id = p.transaksi_id
            ORDER BY t.id DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Ambil daftar produk dengan stok kritis
     */
    public function getCriticalStockList(int $limit = 5): array
    {
        $stmt = $this->db->prepare("
            SELECT produk_id, kode_produk, nama_produk, nama_kategori, nama_unit, stok_saat_ini, stok_minimum, defisit_stok, satuan
            FROM view_stok_kritis
            ORDER BY defisit_stok DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Ambil aktivitas log audit terbaru
     */
    public function getRecentAuditLogs(int $limit = 6): array
    {
        $stmt = $this->db->prepare("
            SELECT 
                l.id, l.tipe_aktivitas, l.modul, l.data_id, l.created_at, l.ip_address,
                u.username, u.role
            FROM aktivitas_log l
            LEFT JOIN users u ON l.user_id = u.id
            ORDER BY l.id DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // =========================================================================
    // METODE KHUSUS DASHBOARD ANGGOTA
    // =========================================================================

    /**
     * Dapatkan ringkasan metrik belanja & status keanggotaan anggota tertentu
     */
    public function getMemberStats(int $anggotaId): array
    {
        // 1. Status Keanggotaan
        $stmt = $this->db->prepare("SELECT status_keanggotaan FROM anggota WHERE id = :aid LIMIT 1");
        $stmt->execute([':aid' => $anggotaId]);
        $statusKeanggotaan = (string)($stmt->fetchColumn() ?: 'aktif');

        // 2. Akumulasi Belanja Tahun Berjalan
        $stmt = $this->db->prepare("
            SELECT COALESCE(SUM(total_akhir), 0.00) AS total_belanja,
                   COALESCE(SUM(diskon), 0.00) AS total_diskon,
                   COUNT(id) AS jml_belanja
            FROM transaksi
            WHERE anggota_id = :aid
              AND status_transaksi = 'selesai'
              AND YEAR(tanggal_transaksi) = YEAR(CURRENT_DATE())
        ");
        $stmt->execute([':aid' => $anggotaId]);
        $belanja = $stmt->fetch();

        // 3. Jumlah Pesanan Aktif & Selesai
        $stmt = $this->db->prepare("
            SELECT COUNT(*) AS total
            FROM pesanan
            WHERE anggota_id = :aid
              AND status_pesanan IN ('menunggu', 'diproses', 'siap_diambil')
        ");
        $stmt->execute([':aid' => $anggotaId]);
        $pesananAktif = (int)($stmt->fetch()['total'] ?? 0);

        // 4. Perolehan SHU (jika sudah ada periode final)
        $stmt = $this->db->prepare("
            SELECT sa.total_shu_diterima, sp.periode_id
            FROM shu_anggota sa
            JOIN shu_periode sp ON sa.shu_periode_id = sp.id
            WHERE sa.anggota_id = :aid
            ORDER BY sp.id DESC
            LIMIT 1
        ");
        $stmt->execute([':aid' => $anggotaId]);
        $shu = $stmt->fetch();

        return [
            'status_keanggotaan' => $statusKeanggotaan,
            'total_belanja_tahun'=> (float)($belanja['total_belanja'] ?? 0.00),
            'total_hemat_diskon' => (float)($belanja['total_diskon'] ?? 0.00),
            'jumlah_belanja_kali'=> (int)($belanja['jml_belanja'] ?? 0),
            'pesanan_aktif'      => $pesananAktif,
            'shu_terakhir'       => (float)($shu['total_shu_diterima'] ?? 0.00)
        ];
    }

    /**
     * Dapatkan riwayat transaksi belanja POS anggota terbaru
     */
    public function getMemberRecentTransactions(int $anggotaId, int $limit = 5): array
    {
        $stmt = $this->db->prepare("
            SELECT t.id, t.nomor_transaksi, t.tanggal_transaksi, t.total_akhir, t.diskon, u.nama_unit, p.metode_pembayaran
            FROM transaksi t
            JOIN unit_usaha u ON t.unit_usaha_id = u.id
            LEFT JOIN pembayaran p ON t.id = p.transaksi_id
            WHERE t.anggota_id = :aid AND t.status_transaksi = 'selesai'
            ORDER BY t.id DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':aid', $anggotaId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Dapatkan riwayat pesanan mandiri anggota terbaru
     */
    public function getMemberRecentOrders(int $anggotaId, int $limit = 5): array
    {
        $stmt = $this->db->prepare("
            SELECT p.id, p.nomor_pesanan, p.tanggal_pesanan, p.total_akhir, p.metode_pembayaran, p.status_pesanan, p.kode_pengambilan, u.nama_unit
            FROM pesanan p
            JOIN unit_usaha u ON p.unit_usaha_id = u.id
            WHERE p.anggota_id = :aid
            ORDER BY p.id DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':aid', $anggotaId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Dapatkan pengeluaran belanja anggota per bulan pada tahun berjalan untuk Bar Chart
     */
    public function getMemberMonthlySpending(int $anggotaId, int $year): array
    {
        $bulanNama = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $spending = array_fill(1, 12, 0.00);

        $stmt = $this->db->prepare("
            SELECT 
                MONTH(tanggal_transaksi) AS bln,
                COALESCE(SUM(total_akhir), 0.00) AS total
            FROM transaksi
            WHERE anggota_id = :aid
              AND status_transaksi = 'selesai'
              AND YEAR(tanggal_transaksi) = :yr
            GROUP BY MONTH(tanggal_transaksi)
        ");
        $stmt->execute([':aid' => $anggotaId, ':yr' => $year]);
        $rows = $stmt->fetchAll();

        foreach ($rows as $r) {
            $b = (int)$r['bln'];
            if ($b >= 1 && $b <= 12) {
                $spending[$b] = (float)$r['total'];
            }
        }

        return [
            'labels' => $bulanNama,
            'data'   => array_values($spending)
        ];
    }

    /**
     * Dapatkan pengumuman aktif untuk anggota
     */
    public function getActiveAnnouncements(int $limit = 3): array
    {
        $stmt = $this->db->prepare("
            SELECT id, judul, isi, lampiran, created_at
            FROM pengumuman
            WHERE is_aktif = 1 AND target_role IN ('semua', 'anggota')
            ORDER BY id DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}

