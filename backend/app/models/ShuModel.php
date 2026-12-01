<?php
/**
 * Model Perhitungan dan Alokasi SHU (Sisa Hasil Usaha) Koperasi
 * Proyek: KOPMA Multi-Unit Layanan (UKM Kopma Mandiri Polinela)
 * 
 * Aturan Baku:
 * 1. Berbasis 100% Jasa Usaha (Partisipasi Belanja Mahasiswa di Unit KOPMA, tanpa Simpanan)
 * 2. Transparan: Rincian rumus dapat dilihat langsung oleh anggota
 * 3. Finalisasi atomik: Dicairkan tunai/transfer & dijurnal double-entry otomatis
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/app.php';
require_once __DIR__ . '/KeuanganModel.php';

class ShuModel
{
    private PDO $db;
    private KeuanganModel $keuanganModel;

    public function __construct()
    {
        $this->db = get_db();
        $this->keuanganModel = new KeuanganModel();
    }

    /**
     * Ambil konfigurasi persentase SHU dari tabel pengaturan
     */
    public function getShuConfig(): array
    {
        $keys = [
            'shu_persen_cadangan',
            'shu_persen_jasa_anggota',
            'shu_persen_dana_pengurus',
            'shu_persen_dana_karyawan',
            'shu_persen_dana_pendidikan',
            'shu_persen_dana_sosial'
        ];

        $inClause = "'" . implode("','", $keys) . "'";
        $stmt = $this->db->query("SELECT kunci, nilai FROM pengaturan WHERE kunci IN ($inClause)");
        $rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        return [
            'cadangan'        => (float)($rows['shu_persen_cadangan'] ?? 40.0),
            'jasa_anggota'    => (float)($rows['shu_persen_jasa_anggota'] ?? 40.0),
            'dana_pengurus'   => (float)($rows['shu_persen_dana_pengurus'] ?? 5.0),
            'dana_karyawan'   => (float)($rows['shu_persen_dana_karyawan'] ?? 5.0),
            'dana_pendidikan' => (float)($rows['shu_persen_dana_pendidikan'] ?? 5.0),
            'dana_sosial'     => (float)($rows['shu_persen_dana_sosial'] ?? 5.0),
            'porsi_simpanan'  => 0.0,
            'porsi_transaksi' => 100.0,
        ];
    }

    /**
     * Ambil data SHU periode tertentu
     */
    public function getShuPeriode(int $periodeId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT sp.*, pb.kode_periode, pb.nama_periode, pb.tanggal_mulai, pb.tanggal_selesai,
                   u.username AS nama_finalisator
            FROM shu_periode sp
            JOIN periode_buku pb ON sp.periode_id = pb.id
            LEFT JOIN users u ON sp.difinalisasi_oleh = u.id
            WHERE sp.periode_id = :pid
        ");
        $stmt->execute([':pid' => $periodeId]);
        $row = $stmt->fetch();
        if (!$row) return null;

        // Ambil rincian penerima per anggota
        $stmtMbr = $this->db->prepare("
            SELECT sa.*, a.nomor_anggota, a.nama_lengkap, a.nim, a.program_studi
            FROM shu_anggota sa
            JOIN anggota a ON sa.anggota_id = a.id
            WHERE sa.shu_periode_id = :spid
            ORDER BY sa.total_shu_diterima DESC, a.nama_lengkap ASC
        ");
        $stmtMbr->execute([':spid' => $row['id']]);
        $row['anggota_list'] = $stmtMbr->fetchAll();

        return $row;
    }

    /**
     * Hitung Simulasi / Finalisasi SHU
     */
    public function hitungShu(int $periodeId, int $petugasId, array $customConfig = [], bool $isFinal = false): array
    {
        $stmtPrd = $this->db->prepare("SELECT * FROM periode_buku WHERE id = :id");
        $stmtPrd->execute([':id' => $periodeId]);
        $periode = $stmtPrd->fetch();

        if (!$periode) {
            return ['status' => false, 'pesan' => 'Periode buku tidak ditemukan.'];
        }

        // Cek jika sudah final
        $stmtCheck = $this->db->prepare("SELECT id, status FROM shu_periode WHERE periode_id = :pid");
        $stmtCheck->execute([':pid' => $periodeId]);
        $existing = $stmtCheck->fetch();
        if ($existing && $existing['status'] === 'final') {
            return ['status' => false, 'pesan' => 'SHU untuk periode ini sudah difinalisasi dan terkunci permanen.'];
        }

        $config = array_merge($this->getShuConfig(), $customConfig);

        // Ambil data Laba Rugi Komprehensif periode tersebut
        $lr = $this->keuanganModel->getLaporanLabaRugi($periode['tanggal_mulai'], $periode['tanggal_selesai']);
        $totalPendapatan = (float)$lr['total_pendapatan'];
        $totalHpp        = (float)$lr['total_hpp'];
        $totalBeban      = (float)$lr['total_beban'];
        $labaBersih      = (float)$lr['laba_bersih'];

        if ($labaBersih <= 0) {
            return ['status' => false, 'pesan' => 'Laba Bersih periode ini nihil atau defisit (Rp ' . number_format($labaBersih, 2) . '). Tidak ada SHU yang dapat dibagikan.'];
        }

        // Alokasi Sesuai AD/ART Koperasi Mandiri Polinela
        $alokasiCadangan      = ($config['cadangan'] / 100) * $labaBersih;
        $alokasiJasaAnggota   = ($config['jasa_anggota'] / 100) * $labaBersih;
        $alokasiDanaPengurus  = ($config['dana_pengurus'] / 100) * $labaBersih;
        $alokasiDanaKaryawan  = ($config['dana_karyawan'] / 100) * $labaBersih;
        $alokasiDanaPendidikan= ($config['dana_pendidikan'] / 100) * $labaBersih;
        $alokasiDanaSosial    = ($config['dana_sosial'] / 100) * $labaBersih;

        // Porsi Jasa Anggota: 100% Jasa Usaha (Partisipasi Belanja Mahasiswa)
        $config['porsi_simpanan']  = 0.0;
        $config['porsi_transaksi'] = 100.0;
        $alokasiJasaSimpanan  = 0.00;
        $alokasiJasaTransaksi = $alokasiJasaAnggota;

        $this->db->beginTransaction();
        try {
            // 1. Simpan atau Update Master SHU Periode
            if ($existing) {
                $shuPeriodeId = (int)$existing['id'];
                $stmtUpd = $this->db->prepare("
                    UPDATE shu_periode SET
                        total_pendapatan = :tp, total_hpp = :th, total_beban = :tb, total_laba_bersih = :lb,
                        persen_cadangan = :pc, persen_jasa_anggota = :pja, persen_dana_pengurus = :pdp,
                        persen_dana_karyawan = :pdk, persen_dana_pendidikan = :pdpd, persen_dana_sosial = :pds,
                        alokasi_cadangan = :ac, alokasi_jasa_anggota = :aja, alokasi_dana_pengurus = :adp,
                        alokasi_dana_karyawan = :adk, alokasi_dana_pendidikan = :adpd, alokasi_dana_sosial = :ads,
                        porsi_jasa_simpanan_persen = :pjsp, porsi_jasa_transaksi_persen = :pjtp,
                        alokasi_jasa_simpanan = :ajs, alokasi_jasa_transaksi = :ajt,
                        status = :st, difinalisasi_oleh = :df, tanggal_finalisasi = :tf
                    WHERE id = :id
                ");
                $stmtUpd->execute([
                    ':tp'   => $totalPendapatan, ':th' => $totalHpp, ':tb' => $totalBeban, ':lb' => $labaBersih,
                    ':pc'   => $config['cadangan'], ':pja' => $config['jasa_anggota'], ':pdp' => $config['dana_pengurus'],
                    ':pdk'  => $config['dana_karyawan'], ':pdpd' => $config['dana_pendidikan'], ':pds' => $config['dana_sosial'],
                    ':ac'   => $alokasiCadangan, ':aja' => $alokasiJasaAnggota, ':adp' => $alokasiDanaPengurus,
                    ':adk'  => $alokasiDanaKaryawan, ':adpd' => $alokasiDanaPendidikan, ':ads' => $alokasiDanaSosial,
                    ':pjsp' => $config['porsi_simpanan'], ':pjtp' => $config['porsi_transaksi'],
                    ':ajs'  => $alokasiJasaSimpanan, ':ajt' => $alokasiJasaTransaksi,
                    ':st'   => $isFinal ? 'final' : 'draft',
                    ':df'   => $isFinal ? $petugasId : null,
                    ':tf'   => $isFinal ? date('Y-m-d H:i:s') : null,
                    ':id'   => $shuPeriodeId
                ]);
            } else {
                $stmtIns = $this->db->prepare("
                    INSERT INTO shu_periode (
                        periode_id, total_pendapatan, total_hpp, total_beban, total_laba_bersih,
                        persen_cadangan, persen_jasa_anggota, persen_dana_pengurus, persen_dana_karyawan,
                        persen_dana_pendidikan, persen_dana_sosial, alokasi_cadangan, alokasi_jasa_anggota,
                        alokasi_dana_pengurus, alokasi_dana_karyawan, alokasi_dana_pendidikan, alokasi_dana_sosial,
                        porsi_jasa_simpanan_persen, porsi_jasa_transaksi_persen, alokasi_jasa_simpanan,
                        alokasi_jasa_transaksi, status, difinalisasi_oleh, tanggal_finalisasi, created_at
                    ) VALUES (
                        :pid, :tp, :th, :tb, :lb,
                        :pc, :pja, :pdp, :pdk,
                        :pdpd, :pds, :ac, :aja,
                        :adp, :adk, :adpd, :ads,
                        :pjsp, :pjtp, :ajs,
                        :ajt, :st, :df, :tf, NOW()
                    )
                ");
                $stmtIns->execute([
                    ':pid'  => $periodeId, ':tp' => $totalPendapatan, ':th' => $totalHpp, ':tb' => $totalBeban, ':lb' => $labaBersih,
                    ':pc'   => $config['cadangan'], ':pja' => $config['jasa_anggota'], ':pdp' => $config['dana_pengurus'],
                    ':pdk'  => $config['dana_karyawan'], ':pdpd' => $config['dana_pendidikan'], ':pds' => $config['dana_sosial'],
                    ':ac'   => $alokasiCadangan, ':aja' => $alokasiJasaAnggota, ':adp' => $alokasiDanaPengurus,
                    ':adk'  => $alokasiDanaKaryawan, ':adpd' => $alokasiDanaPendidikan, ':ads' => $alokasiDanaSosial,
                    ':pjsp' => $config['porsi_simpanan'], ':pjtp' => $config['porsi_transaksi'],
                    ':ajs'  => $alokasiJasaSimpanan, ':ajt' => $alokasiJasaTransaksi,
                    ':st'   => $isFinal ? 'final' : 'draft',
                    ':df'   => $isFinal ? $petugasId : null,
                    ':tf'   => $isFinal ? date('Y-m-d H:i:s') : null,
                ]);
                $shuPeriodeId = (int)$this->db->lastInsertId();
            }

            // Hapus rincian anggota lama jika draft
            $this->db->prepare("DELETE FROM shu_anggota WHERE shu_periode_id = :spid")->execute([':spid' => $shuPeriodeId]);

            // 2. Ambil total transaksi belanja anggota aktif
            $totalSimpananKop = 0.00;

            $stmtTotTrx = $this->db->prepare("
                SELECT COALESCE(SUM(t.total_akhir), 0) AS total
                FROM transaksi t
                JOIN anggota a ON t.anggota_id = a.id
                WHERE t.status_transaksi = 'selesai'
                  AND DATE(t.tanggal_transaksi) BETWEEN :t1 AND :t2
                  AND a.status_keanggotaan = 'aktif'
            ");
            $stmtTotTrx->execute([':t1' => $periode['tanggal_mulai'], ':t2' => $periode['tanggal_selesai']]);
            $totalTransaksiKop = (float)$stmtTotTrx->fetchColumn();

            // 3. Ambil data semua anggota aktif
            $stmtAnggota = $this->db->prepare("
                SELECT 
                    a.id, a.user_id, a.nomor_anggota, a.nama_lengkap,
                    COALESCE(vt.transaksi_anggota, 0.00) AS transaksi_anggota
                FROM anggota a
                LEFT JOIN (
                    SELECT anggota_id, SUM(total_akhir) AS transaksi_anggota
                    FROM transaksi
                    WHERE status_transaksi = 'selesai'
                      AND DATE(tanggal_transaksi) BETWEEN :t1 AND :t2
                    GROUP BY anggota_id
                ) vt ON a.id = vt.anggota_id
                WHERE a.status_keanggotaan = 'aktif'
            ");
            $stmtAnggota->execute([':t1' => $periode['tanggal_mulai'], ':t2' => $periode['tanggal_selesai']]);
            $activeMembers = $stmtAnggota->fetchAll();

            $totalShuDibagikan = 0.00;

            foreach ($activeMembers as $m) {
                $simpMbr = 0.00;
                $trxMbr  = (float)$m['transaksi_anggota'];

                // 100% Jasa Usaha = (Transaksi Anggota / Total Transaksi Koperasi) * Alokasi Jasa Anggota
                $shuJasaSimpanan  = 0.00;
                $shuJasaTransaksi = ($totalTransaksiKop > 0) ? ($trxMbr / $totalTransaksiKop) * $alokasiJasaTransaksi : 0.00;

                $totalShu = round($shuJasaTransaksi, 2);
                $totalShuDibagikan += $totalShu;

                $statusPencairan = $isFinal ? 'cair_tunai' : 'belum_cair';
                $tglCair = $isFinal ? date('Y-m-d H:i:s') : null;

                $stmtInsMbr = $this->db->prepare("
                    INSERT INTO shu_anggota (
                        shu_periode_id, anggota_id, simpanan_anggota, total_simpanan_koperasi,
                        transaksi_anggota, total_transaksi_koperasi, shu_jasa_simpanan,
                        shu_jasa_transaksi, total_shu_diterima, status_pencairan, tanggal_cair
                    ) VALUES (
                        :spid, :aid, :sa, :tsk,
                        :ta, :ttk, :sjs,
                        :sjt, :tot, :st, :tc
                    )
                ");
                $stmtInsMbr->execute([
                    ':spid' => $shuPeriodeId, ':aid' => $m['id'], ':sa' => $simpMbr, ':tsk' => $totalSimpananKop,
                    ':ta'   => $trxMbr, ':ttk' => $totalTransaksiKop, ':sjs' => $shuJasaSimpanan,
                    ':sjt'  => $shuJasaTransaksi, ':tot' => $totalShu, ':st' => $statusPencairan, ':tc' => $tglCair
                ]);

                // 4. JIKA FINALISASI: Kirim Notifikasi Pencairan Tunai/Transfer ke Mahasiswa
                if ($isFinal && $totalShu > 0) {
                    $this->db->prepare("
                        INSERT INTO notifikasi (user_id, judul, pesan, tautan, is_dibaca, created_at)
                        VALUES (:uid, :judul, :pesan, '/frontend/views/anggota/shu.php', 0, NOW())
                    ")->execute([
                        ':uid'   => (int)$m['user_id'],
                        ':judul' => "SHU {$periode['nama_periode']} Siap Dicairkan",
                        ':pesan' => "Selamat! Bagian SHU Jasa Usaha Anda sebesar " . format_rupiah($totalShu) . " siap diambil tunai/transfer di Sekretariat KOPMA GSG Polinela."
                    ]);
                }
            }

            // 5. JURNAL OTOMATIS FINALISASI SHU (Double Entry)
            if ($isFinal && $totalShuDibagikan > 0) {
                $akunShu = $this->db->query("SELECT id FROM akun WHERE kode_akun = '3-1040'")->fetch();
                $akunKas = $this->db->query("SELECT id FROM akun WHERE kode_akun = '1-1010'")->fetch();

                if ($akunShu && $akunKas) {
                    $noJrn = 'JRN-' . date('YmdHis') . '-SHU' . $periodeId;
                    $this->db->prepare("
                        INSERT INTO jurnal (
                            nomor_jurnal, periode_id, tanggal, sumber_transaksi, nomor_referensi,
                            keterangan, total_debit, total_kredit, dibuat_oleh, created_at
                        ) VALUES (
                            :no, :pid, CURDATE(), 'Distribusi SHU', :ref,
                            :ket, :deb, :krd, :pet, NOW()
                        )
                    ")->execute([
                        ':no'  => $noJrn,
                        ':pid' => $periodeId,
                        ':ref' => "SHU-{$periode['kode_periode']}",
                        ':ket' => "Pembagian SHU {$periode['nama_periode']} kepada Anggota (Pencairan Tunai)",
                        ':deb' => $totalShuDibagikan,
                        ':krd' => $totalShuDibagikan,
                        ':pet' => $petugasId
                    ]);
                    $jurnalId = (int)$this->db->lastInsertId();

                    // Debit: Akun 3-1040 (SHU Belum Dibagi)
                    $this->db->prepare("INSERT INTO jurnal_detail (jurnal_id, akun_id, posisi, jumlah, memo) VALUES (?, ?, 'debit', ?, ?)")
                        ->execute([$jurnalId, $akunShu['id'], $totalShuDibagikan, "Alokasi SHU Anggota {$periode['kode_periode']}"]);

                    // Kredit: Akun 1-1010 (Kas Koperasi)
                    $this->db->prepare("INSERT INTO jurnal_detail (jurnal_id, akun_id, posisi, jumlah, memo) VALUES (?, ?, 'kredit', ?, ?)")
                        ->execute([$jurnalId, $akunKas['id'], $totalShuDibagikan, "Pencairan Tunai SHU {$periode['kode_periode']}"]);
                }
            }

            $this->db->commit();

            $pesan = $isFinal 
                ? "SHU {$periode['nama_periode']} berhasil difinalisasi. Total Rp " . number_format($totalShuDibagikan, 2) . " disahkan untuk pencairan tunai/transfer ke anggota dan dijurnal otomatis."
                : "Simulasi perhitungan SHU {$periode['nama_periode']} berhasil diproses. Silakan tinjau rincian pembagian sebelum difinalisasi.";

            return [
                'status' => true,
                'pesan'  => $pesan,
                'shu_periode_id' => $shuPeriodeId,
                'total_laba_bersih' => $labaBersih,
                'total_shu_anggota' => $totalShuDibagikan
            ];
        } catch (\Throwable $e) {
            $this->db->rollBack();
            return ['status' => false, 'pesan' => 'Gagal menghitung SHU: ' . $e->getMessage()];
        }
    }

    /**
     * Ambil rincian SHU untuk portal anggota (transparansi rumus matematika)
     */
    public function getShuAnggotaDetail(int $anggotaId, int $periodeId = 0): ?array
    {
        $sql = "
            SELECT sa.*, sp.*, pb.kode_periode, pb.nama_periode, pb.tanggal_mulai, pb.tanggal_selesai,
                   a.nomor_anggota, a.nama_lengkap, a.nim
            FROM shu_anggota sa
            JOIN shu_periode sp ON sa.shu_periode_id = sp.id
            JOIN periode_buku pb ON sp.periode_id = pb.id
            JOIN anggota a ON sa.anggota_id = a.id
            WHERE sa.anggota_id = :aid
        ";
        $params = [':aid' => $anggotaId];

        if ($periodeId > 0) {
            $sql .= " AND sp.periode_id = :pid";
            $params[':pid'] = $periodeId;
        }

        $sql .= " ORDER BY pb.id DESC LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $res = $stmt->fetch();

        return $res ?: null;
    }

    /**
     * Riwayat SHU anggota per tahun
     */
    public function getRiwayatShuAnggota(int $anggotaId): array
    {
        $stmt = $this->db->prepare("
            SELECT sa.*, pb.nama_periode, pb.kode_periode, sp.status AS status_periode
            FROM shu_anggota sa
            JOIN shu_periode sp ON sa.shu_periode_id = sp.id
            JOIN periode_buku pb ON sp.periode_id = pb.id
            WHERE sa.anggota_id = :aid
            ORDER BY pb.id DESC
        ");
        $stmt->execute([':aid' => $anggotaId]);
        return $stmt->fetchAll();
    }
}
