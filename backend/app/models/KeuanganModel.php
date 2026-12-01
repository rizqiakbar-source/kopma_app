<?php
/**
 * Model Laporan Keuangan, Jurnal Double-Entry, Buku Besar & Tutup Buku
 * Proyek: KOPMA Multi-Unit Layanan (UKM Kopma Mandiri Polinela)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/app.php';

class KeuanganModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = get_db();
    }

    // =========================================================================
    // 1. BAGAN AKUN (CHART OF ACCOUNTS / COA)
    // =========================================================================

    public function getAccounts(string $kategori = ''): array
    {
        $sql = "SELECT * FROM akun WHERE is_aktif = 1";
        $params = [];
        if (!empty($kategori)) {
            $sql .= " AND kategori_akun = :kat";
            $params[':kat'] = $kategori;
        }
        $sql .= " ORDER BY kode_akun ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // =========================================================================
    // 2. BUKU JURNAL UMUM DOUBLE-ENTRY
    // =========================================================================

    public function getJurnalList(array $filter = [], int $limit = 30, int $offset = 0): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filter['sumber'])) {
            $where[] = 'j.sumber_transaksi = :src';
            $params[':src'] = $filter['sumber'];
        }

        if (!empty($filter['tanggal_mulai']) && !empty($filter['tanggal_selesai'])) {
            $where[] = 'j.tanggal BETWEEN :tgl1 AND :tgl2';
            $params[':tgl1'] = $filter['tanggal_mulai'];
            $params[':tgl2'] = $filter['tanggal_selesai'];
        }

        if (!empty($filter['cari'])) {
            $where[] = '(j.nomor_jurnal LIKE :q OR j.nomor_referensi LIKE :q2 OR j.keterangan LIKE :q3)';
            $params[':q']  = "%{$filter['cari']}%";
            $params[':q2'] = "%{$filter['cari']}%";
            $params[':q3'] = "%{$filter['cari']}%";
        }

        $sql = "
            SELECT 
                j.*,
                usr.username AS nama_pembuat,
                COUNT(jd.id) AS baris_akun
            FROM jurnal j
            LEFT JOIN users usr ON j.dibuat_oleh = usr.id
            LEFT JOIN jurnal_detail jd ON j.id = jd.jurnal_id
            WHERE " . implode(' AND ', $where) . "
            GROUP BY j.id
            ORDER BY j.id DESC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        // Ambil rincian debit/kredit per jurnal
        foreach ($rows as &$item) {
            $stmtDtl = $this->db->prepare("
                SELECT jd.*, a.kode_akun, a.nama_akun
                FROM jurnal_detail jd
                JOIN akun a ON jd.akun_id = a.id
                WHERE jd.jurnal_id = :jid
                ORDER BY jd.posisi ASC, jd.id ASC
            ");
            $stmtDtl->execute([':jid' => $item['id']]);
            $item['details'] = $stmtDtl->fetchAll();
        }

        return $rows;
    }

    public function countJurnalList(array $filter = []): int
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filter['sumber'])) {
            $where[] = 'sumber_transaksi = :src';
            $params[':src'] = $filter['sumber'];
        }

        if (!empty($filter['tanggal_mulai']) && !empty($filter['tanggal_selesai'])) {
            $where[] = 'tanggal BETWEEN :tgl1 AND :tgl2';
            $params[':tgl1'] = $filter['tanggal_mulai'];
            $params[':tgl2'] = $filter['tanggal_selesai'];
        }

        $sql = "SELECT COUNT(*) FROM jurnal WHERE " . implode(' AND ', $where);
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    // =========================================================================
    // 3. BUKU BESAR (GENERAL LEDGER)
    // =========================================================================

    public function getBukuBesar(int $akunId, string $tglMulai, string $tglSelesai): array
    {
        $stmtAkun = $this->db->prepare("SELECT * FROM akun WHERE id = :id");
        $stmtAkun->execute([':id' => $akunId]);
        $akun = $stmtAkun->fetch();
        if (!$akun) return [];

        // Hitung Saldo Awal sebelum tanggal mulai
        $stmtAwal = $this->db->prepare("
            SELECT 
                SUM(CASE WHEN jd.posisi = 'debit' THEN jd.jumlah ELSE 0 END) AS total_debit,
                SUM(CASE WHEN jd.posisi = 'kredit' THEN jd.jumlah ELSE 0 END) AS total_kredit
            FROM jurnal_detail jd
            JOIN jurnal j ON jd.jurnal_id = j.id
            WHERE jd.akun_id = :aid AND j.tanggal < :tgl
        ");
        $stmtAwal->execute([':aid' => $akunId, ':tgl' => $tglMulai]);
        $awal = $stmtAwal->fetch();

        $saldoNormal = $akun['saldo_normal']; // 'debit' atau 'kredit'
        $saldoAwal = 0.00;
        if ($saldoNormal === 'debit') {
            $saldoAwal = (float)($awal['total_debit'] ?? 0) - (float)($awal['total_kredit'] ?? 0);
        } else {
            $saldoAwal = (float)($awal['total_kredit'] ?? 0) - (float)($awal['total_debit'] ?? 0);
        }

        // Ambil mutasi dalam periode
        $stmtMutasi = $this->db->prepare("
            SELECT 
                j.tanggal, j.nomor_jurnal, j.nomor_referensi, j.keterangan,
                jd.posisi, jd.jumlah, jd.memo
            FROM jurnal_detail jd
            JOIN jurnal j ON jd.jurnal_id = j.id
            WHERE jd.akun_id = :aid AND j.tanggal BETWEEN :tgl1 AND :tgl2
            ORDER BY j.tanggal ASC, j.id ASC, jd.id ASC
        ");
        $stmtMutasi->execute([':aid' => $akunId, ':tgl1' => $tglMulai, ':tgl2' => $tglSelesai]);
        $mutasi = $stmtMutasi->fetchAll();

        // Hitung Saldo Berjalan
        $runningBalance = $saldoAwal;
        foreach ($mutasi as &$m) {
            $deb = ($m['posisi'] === 'debit') ? (float)$m['jumlah'] : 0.00;
            $krd = ($m['posisi'] === 'kredit') ? (float)$m['jumlah'] : 0.00;
            $m['debit'] = $deb;
            $m['kredit'] = $krd;

            if ($saldoNormal === 'debit') {
                $runningBalance += ($deb - $krd);
            } else {
                $runningBalance += ($krd - $deb);
            }
            $m['saldo_berjalan'] = $runningBalance;
        }

        return [
            'akun'          => $akun,
            'saldo_awal'    => $saldoAwal,
            'mutasi'        => $mutasi,
            'saldo_akhir'   => $runningBalance
        ];
    }

    // =========================================================================
    // 4. NERACA SALDO (TRIAL BALANCE)
    // =========================================================================

    public function getNeracaSaldo(string $sampaiTanggal): array
    {
        $accounts = $this->getAccounts();
        $trialBalance = [];
        $totalDebit = 0.00;
        $totalKredit = 0.00;

        foreach ($accounts as $a) {
            $stmt = $this->db->prepare("
                SELECT 
                    COALESCE(SUM(CASE WHEN jd.posisi = 'debit' THEN jd.jumlah ELSE 0 END), 0) AS sum_debit,
                    COALESCE(SUM(CASE WHEN jd.posisi = 'kredit' THEN jd.jumlah ELSE 0 END), 0) AS sum_kredit
                FROM jurnal_detail jd
                JOIN jurnal j ON jd.jurnal_id = j.id
                WHERE jd.akun_id = :aid AND j.tanggal <= :tgl
            ");
            $stmt->execute([':aid' => $a['id'], ':tgl' => $sampaiTanggal]);
            $sum = $stmt->fetch();

            $sumDeb = (float)$sum['sum_debit'];
            $sumKrd = (float)$sum['sum_kredit'];
            $netDebit = 0.00;
            $netKredit = 0.00;

            if ($a['saldo_normal'] === 'debit') {
                $saldo = $sumDeb - $sumKrd;
                if ($saldo >= 0) {
                    $netDebit = $saldo;
                } else {
                    $netKredit = abs($saldo);
                }
            } else {
                $saldo = $sumKrd - $sumDeb;
                if ($saldo >= 0) {
                    $netKredit = $saldo;
                } else {
                    $netDebit = abs($saldo);
                }
            }

            $totalDebit += $netDebit;
            $totalKredit += $netKredit;

            $trialBalance[] = [
                'akun_id'       => $a['id'],
                'kode_akun'     => $a['kode_akun'],
                'nama_akun'     => $a['nama_akun'],
                'kategori_akun' => $a['kategori_akun'],
                'saldo_normal'  => $a['saldo_normal'],
                'debit'         => $netDebit,
                'kredit'        => $netKredit
            ];
        }

        return [
            'items'        => $trialBalance,
            'total_debit'  => $totalDebit,
            'total_kredit' => $totalKredit,
            'is_balance'   => abs($totalDebit - $totalKredit) < 0.01
        ];
    }

    // =========================================================================
    // 5. LAPORAN LABA RUGI (INCOME STATEMENT)
    // =========================================================================

    public function getLaporanLabaRugi(string $tglMulai, string $tglSelesai): array
    {
        // 1. Pendapatan (Kategori: 'pendapatan', Saldo Normal: Kredit)
        $stmtPendapatan = $this->db->prepare("
            SELECT a.id, a.kode_akun, a.nama_akun,
                   COALESCE(SUM(CASE WHEN jd.posisi = 'kredit' THEN jd.jumlah ELSE -jd.jumlah END), 0) AS total
            FROM akun a
            LEFT JOIN jurnal_detail jd ON a.id = jd.akun_id
            LEFT JOIN jurnal j ON jd.jurnal_id = j.id AND j.tanggal BETWEEN :t1 AND :t2
            WHERE a.kategori_akun = 'pendapatan' AND a.is_aktif = 1
            GROUP BY a.id
            ORDER BY a.kode_akun ASC
        ");
        $stmtPendapatan->execute([':t1' => $tglMulai, ':t2' => $tglSelesai]);
        $pendapatanRows = $stmtPendapatan->fetchAll();
        $totalPendapatan = array_sum(array_column($pendapatanRows, 'total'));

        // 2. Harga Pokok Penjualan (HPP akun 5-xxxx)
        $stmtHpp = $this->db->prepare("
            SELECT a.id, a.kode_akun, a.nama_akun,
                   COALESCE(SUM(CASE WHEN jd.posisi = 'debit' THEN jd.jumlah ELSE -jd.jumlah END), 0) AS total
            FROM akun a
            LEFT JOIN jurnal_detail jd ON a.id = jd.akun_id
            LEFT JOIN jurnal j ON jd.jurnal_id = j.id AND j.tanggal BETWEEN :t1 AND :t2
            WHERE a.kode_akun LIKE '5-%' AND a.is_aktif = 1
            GROUP BY a.id
            ORDER BY a.kode_akun ASC
        ");
        $stmtHpp->execute([':t1' => $tglMulai, ':t2' => $tglSelesai]);
        $hppRows = $stmtHpp->fetchAll();
        $totalHpp = array_sum(array_column($hppRows, 'total'));

        $labaKotor = $totalPendapatan - $totalHpp;

        // 3. Beban Operasional (Akun 6-xxxx)
        $stmtBeban = $this->db->prepare("
            SELECT a.id, a.kode_akun, a.nama_akun,
                   COALESCE(SUM(CASE WHEN jd.posisi = 'debit' THEN jd.jumlah ELSE -jd.jumlah END), 0) AS total
            FROM akun a
            LEFT JOIN jurnal_detail jd ON a.id = jd.akun_id
            LEFT JOIN jurnal j ON jd.jurnal_id = j.id AND j.tanggal BETWEEN :t1 AND :t2
            WHERE a.kode_akun LIKE '6-%' AND a.is_aktif = 1
            GROUP BY a.id
            ORDER BY a.kode_akun ASC
        ");
        $stmtBeban->execute([':t1' => $tglMulai, ':t2' => $tglSelesai]);
        $bebanRows = $stmtBeban->fetchAll();
        $totalBeban = array_sum(array_column($bebanRows, 'total'));

        $labaBersih = $labaKotor - $totalBeban;

        return [
            'pendapatan'        => $pendapatanRows,
            'total_pendapatan'  => $totalPendapatan,
            'hpp'               => $hppRows,
            'total_hpp'         => $totalHpp,
            'laba_kotor'        => $labaKotor,
            'beban'             => $bebanRows,
            'total_beban'       => $totalBeban,
            'laba_bersih'       => $labaBersih
        ];
    }

    // =========================================================================
    // 6. LAPORAN NERACA (BALANCE SHEET: ASET = KEWAJIBAN + EKUITAS)
    // =========================================================================

    public function getNeraca(string $sampaiTanggal): array
    {
        // 1. Aset (Kategori: 'aset', Normal: Debit)
        $stmtAset = $this->db->prepare("
            SELECT a.id, a.kode_akun, a.nama_akun,
                   COALESCE(SUM(CASE WHEN jd.posisi = 'debit' THEN jd.jumlah ELSE -jd.jumlah END), 0) AS total
            FROM akun a
            LEFT JOIN jurnal_detail jd ON a.id = jd.akun_id
            LEFT JOIN jurnal j ON jd.jurnal_id = j.id AND j.tanggal <= :tgl
            WHERE a.kategori_akun = 'aset' AND a.is_aktif = 1
            GROUP BY a.id
            ORDER BY a.kode_akun ASC
        ");
        $stmtAset->execute([':tgl' => $sampaiTanggal]);
        $asetRows = $stmtAset->fetchAll();
        $totalAset = array_sum(array_column($asetRows, 'total'));

        // 2. Kewajiban (Kategori: 'kewajiban', Normal: Kredit)
        $stmtKewajiban = $this->db->prepare("
            SELECT a.id, a.kode_akun, a.nama_akun,
                   COALESCE(SUM(CASE WHEN jd.posisi = 'kredit' THEN jd.jumlah ELSE -jd.jumlah END), 0) AS total
            FROM akun a
            LEFT JOIN jurnal_detail jd ON a.id = jd.akun_id
            LEFT JOIN jurnal j ON jd.jurnal_id = j.id AND j.tanggal <= :tgl
            WHERE a.kategori_akun = 'kewajiban' AND a.is_aktif = 1
            GROUP BY a.id
            ORDER BY a.kode_akun ASC
        ");
        $stmtKewajiban->execute([':tgl' => $sampaiTanggal]);
        $kewajibanRows = $stmtKewajiban->fetchAll();
        $totalKewajiban = array_sum(array_column($kewajibanRows, 'total'));

        // 3. Ekuitas (Kategori: 'ekuitas', Normal: Kredit)
        $stmtEkuitas = $this->db->prepare("
            SELECT a.id, a.kode_akun, a.nama_akun,
                   COALESCE(SUM(CASE WHEN jd.posisi = 'kredit' THEN jd.jumlah ELSE -jd.jumlah END), 0) AS total
            FROM akun a
            LEFT JOIN jurnal_detail jd ON a.id = jd.akun_id
            LEFT JOIN jurnal j ON jd.jurnal_id = j.id AND j.tanggal <= :tgl
            WHERE a.kategori_akun = 'ekuitas' AND a.is_aktif = 1
            GROUP BY a.id
            ORDER BY a.kode_akun ASC
        ");
        $stmtEkuitas->execute([':tgl' => $sampaiTanggal]);
        $ekuitasRows = $stmtEkuitas->fetchAll();

        // Tambahkan Laba Tahun Berjalan ke Ekuitas
        $lr = $this->getLaporanLabaRugi(date('Y-01-01', strtotime($sampaiTanggal)), $sampaiTanggal);
        $labaBerjalan = (float)$lr['laba_bersih'];

        $totalEkuitas = array_sum(array_column($ekuitasRows, 'total')) + $labaBerjalan;

        $totalPasiva = $totalKewajiban + $totalEkuitas;

        return [
            'aset'            => $asetRows,
            'total_aset'      => $totalAset,
            'kewajiban'       => $kewajibanRows,
            'total_kewajiban' => $totalKewajiban,
            'ekuitas'         => $ekuitasRows,
            'laba_berjalan'   => $labaBerjalan,
            'total_ekuitas'   => $totalEkuitas,
            'total_pasiva'    => $totalPasiva,
            'is_balance'      => abs($totalAset - $totalPasiva) < 0.01
        ];
    }

    // =========================================================================
    // 7. BEBAN OPERASIONAL KOPERASI
    // =========================================================================

    public function getBebanList(int $limit = 30): array
    {
        $stmt = $this->db->prepare("
            SELECT b.*, a.nama_akun AS nama_beban, a.kode_akun,
                   ak.nama_akun AS nama_kas, ak.kode_akun AS kode_kas,
                   u.nama_unit, usr.username AS nama_petugas
            FROM beban b
            JOIN akun a ON b.akun_id = a.id
            JOIN akun ak ON b.dibayar_dari_akun_id = ak.id
            LEFT JOIN unit_usaha u ON b.unit_usaha_id = u.id
            LEFT JOIN users usr ON b.petugas_id = usr.id
            ORDER BY b.id DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function catatBeban(array $data, int $petugasId): array
    {
        $akunId   = (int)($data['akun_id'] ?? 0);
        $kasId    = (int)($data['dibayar_dari_akun_id'] ?? 1);
        $unitId   = !empty($data['unit_usaha_id']) ? (int)$data['unit_usaha_id'] : null;
        $tgl      = $data['tanggal'] ?? date('Y-m-d');
        $jml      = (float)($data['jumlah'] ?? 0);
        $ket      = trim($data['keterangan'] ?? '');

        if ($akunId <= 0 || $kasId <= 0 || $jml <= 0 || empty($ket)) {
            return ['status' => false, 'pesan' => 'Lengkapi data beban operasional, nominal, dan keterangan secara valid.'];
        }

        $this->db->beginTransaction();
        try {
            // Generate nomor beban
            $noBeban = 'BBN-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));

            $stmt = $this->db->prepare("
                INSERT INTO beban (
                    nomor_beban, unit_usaha_id, akun_id, tanggal,
                    jumlah, dibayar_dari_akun_id, keterangan, petugas_id, created_at
                ) VALUES (
                    :no, :uid, :aid, :tgl,
                    :jml, :kas, :ket, :pet, NOW()
                )
            ");
            $stmt->execute([
                ':no'  => $noBeban,
                ':uid' => $unitId,
                ':aid' => $akunId,
                ':tgl' => $tgl,
                ':jml' => $jml,
                ':kas' => $kasId,
                ':ket' => $ket,
                ':pet' => $petugasId
            ]);
            $bebanId = (int)$this->db->lastInsertId();

            // Auto Journal Double-Entry (Debit: Akun Beban, Kredit: Akun Kas)
            $periode = $this->db->query("SELECT id FROM periode_buku WHERE is_ditutup = 0 ORDER BY id DESC LIMIT 1")->fetch();
            if ($periode) {
                $noJrn = 'JRN-' . date('Ymd') . '-BBN' . substr($noBeban, -4);
                $this->db->prepare("
                    INSERT INTO jurnal (
                        nomor_jurnal, periode_id, tanggal, sumber_transaksi, nomor_referensi,
                        keterangan, total_debit, total_kredit, dibuat_oleh, created_at
                    ) VALUES (
                        :no, :prd, :tgl, 'Beban Operasional', :ref,
                        :ket, :deb, :krd, :pid, NOW()
                    )
                ")->execute([
                    ':no'  => $noJrn,
                    ':prd' => (int)$periode['id'],
                    ':tgl' => $tgl,
                    ':ref' => $noBeban,
                    ':ket' => "Beban Operasional: {$ket} ({$noBeban})",
                    ':deb' => $jml,
                    ':krd' => $jml,
                    ':pid' => $petugasId
                ]);
                $jurnalId = (int)$this->db->lastInsertId();

                $this->db->prepare("INSERT INTO jurnal_detail (jurnal_id, akun_id, posisi, jumlah, memo) VALUES (?, ?, 'debit', ?, ?)")
                    ->execute([$jurnalId, $akunId, $jml, $ket]);
                $this->db->prepare("INSERT INTO jurnal_detail (jurnal_id, akun_id, posisi, jumlah, memo) VALUES (?, ?, 'kredit', ?, ?)")
                    ->execute([$jurnalId, $kasId, $jml, 'Pengeluaran Kas Beban']);
            }

            $this->db->commit();
            return ['status' => true, 'pesan' => "Beban operasional {$noBeban} sebesar " . format_rupiah($jml) . " berhasil dicatat dan dijurnal otomatis."];
        } catch (\Throwable $e) {
            $this->db->rollBack();
            return ['status' => false, 'pesan' => 'Gagal mencatat beban: ' . $e->getMessage()];
        }
    }

    // =========================================================================
    // 8. PERIODE BUKU & TUTUP BUKU
    // =========================================================================

    public function getPeriodeBuku(): array
    {
        return $this->db->query("SELECT * FROM periode_buku ORDER BY id DESC")->fetchAll();
    }

    public function tutupBuku(int $periodeId, int $adminId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM periode_buku WHERE id = :id AND is_ditutup = 0");
        $stmt->execute([':id' => $periodeId]);
        $p = $stmt->fetch();

        if (!$p) {
            return ['status' => false, 'pesan' => 'Periode buku tidak ditemukan atau sudah ditutup sebelumnya.'];
        }

        $this->db->beginTransaction();
        try {
            // Tutup periode lama
            $this->db->prepare("UPDATE periode_buku SET is_ditutup = 1, ditutup_oleh = :by, tanggal_tutup = NOW() WHERE id = :id")
                ->execute([':by' => $adminId, ':id' => $periodeId]);

            // Buka periode baru otomatis
            $nextYear = (int)date('Y', strtotime($p['tanggal_selesai'])) + 1;
            $kodeBaru = 'PRD-' . $nextYear;
            $namaBaru = "Tahun Buku {$nextYear}";
            $mulaiBaru = "{$nextYear}-01-01";
            $selesaiBaru = "{$nextYear}-12-31";

            $stmtNew = $this->db->prepare("
                INSERT INTO periode_buku (kode_periode, nama_periode, tanggal_mulai, tanggal_selesai, is_ditutup, created_at)
                VALUES (:kode, :nama, :mulai, :selesai, 0, NOW())
            ");
            $stmtNew->execute([
                ':kode'    => $kodeBaru,
                ':nama'    => $namaBaru,
                ':mulai'   => $mulaiBaru,
                ':selesai' => $selesaiBaru
            ]);

            log_activity($adminId, 'TUTUP_BUKU', 'periode_buku', $p['kode_periode'], null, [
                'periode_lama' => $p['kode_periode'], 'periode_baru' => $kodeBaru
            ]);

            $this->db->commit();
            return ['status' => true, 'pesan' => "Periode {$p['nama_periode']} berhasil ditutup. Seluruh transaksi periode ini telah dikunci dan periode {$namaBaru} telah dibuka."];
        } catch (\Throwable $e) {
            $this->db->rollBack();
            return ['status' => false, 'pesan' => 'Gagal tutup buku: ' . $e->getMessage()];
        }
    }
}
