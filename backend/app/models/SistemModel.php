<?php
/**
 * Model Pengaturan Sistem, Pengumuman, Ulasan, RAT, Audit Log, Konsistensi Data & Backup
 * Proyek: KOPMA Multi-Unit Layanan (UKM Kopma Mandiri Polinela)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/app.php';
require_once __DIR__ . '/AnggotaModel.php';

class SistemModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = get_db();
    }

    // =========================================================================
    // 1. PENGUMUMAN KOPERASI
    // =========================================================================

    public function getPengumuman(string $role = 'semua', bool $aktifOnly = true): array
    {
        $sql = "
            SELECT p.*, u.username AS pembuat
            FROM pengumuman p
            JOIN users u ON p.dibuat_oleh = u.id
            WHERE 1=1
        ";
        $params = [];

        if ($aktifOnly) {
            $sql .= " AND p.is_aktif = 1";
        }

        if ($role !== 'semua') {
            $sql .= " AND (p.target_role = 'semua' OR p.target_role = :role)";
            $params[':role'] = $role;
        }

        $sql .= " ORDER BY p.id DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function tambahPengumuman(array $data, int $adminId): array
    {
        $judul = trim($data['judul'] ?? '');
        $isi   = trim($data['isi'] ?? '');
        $role  = in_array($data['target_role'] ?? '', ['semua', 'anggota', 'admin']) ? $data['target_role'] : 'semua';
        $aktif = isset($data['is_aktif']) ? 1 : 0;

        if (empty($judul) || empty($isi)) {
            return ['status' => false, 'pesan' => 'Judul dan isi pengumuman wajib diisi.'];
        }

        $stmt = $this->db->prepare("
            INSERT INTO pengumuman (judul, isi, target_role, is_aktif, dibuat_oleh, created_at)
            VALUES (:jd, :isi, :role, :aktif, :by, NOW())
        ");
        $stmt->execute([
            ':jd'    => $judul,
            ':isi'   => $isi,
            ':role'  => $role,
            ':aktif' => $aktif,
            ':by'    => $adminId
        ]);

        log_activity($adminId, 'TAMBAH_PENGUMUMAN', 'pengumuman', (string)$this->db->lastInsertId(), null, ['judul' => $judul]);
        return ['status' => true, 'pesan' => 'Pengumuman berhasil dipublikasikan.'];
    }

    public function hapusPengumuman(int $id, int $adminId): array
    {
        $stmt = $this->db->prepare("DELETE FROM pengumuman WHERE id = :id");
        $stmt->execute([':id' => $id]);
        log_activity($adminId, 'HAPUS_PENGUMUMAN', 'pengumuman', (string)$id, null, null);
        return ['status' => true, 'pesan' => 'Pengumuman berhasil dihapus.'];
    }

    // =========================================================================
    // 2. ULASAN & PENGADUAN LAYANAN ANGGOTA
    // =========================================================================

    public function getUlasanList(array $filter = []): array
    {
        $sql = "
            SELECT ul.*, a.nama_lengkap AS nama_anggota, a.nomor_anggota, a.nim,
                   p.nama_produk, u.nama_unit, usr.username AS nama_penanggap
            FROM ulasan ul
            JOIN anggota a ON ul.anggota_id = a.id
            LEFT JOIN produk p ON ul.produk_id = p.id
            LEFT JOIN unit_usaha u ON ul.unit_usaha_id = u.id
            LEFT JOIN users usr ON ul.ditanggapi_oleh = usr.id
            WHERE 1=1
        ";
        $params = [];

        if (!empty($filter['status'])) {
            $sql .= " AND ul.status = :st";
            $params[':st'] = $filter['status'];
        }
        if (!empty($filter['tipe'])) {
            $sql .= " AND ul.tipe = :tp";
            $params[':tp'] = $filter['tipe'];
        }

        $sql .= " ORDER BY ul.id DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getUlasanAnggota(int $anggotaId): array
    {
        $stmt = $this->db->prepare("
            SELECT ul.*, p.nama_produk, u.nama_unit, usr.username AS nama_penanggap
            FROM ulasan ul
            LEFT JOIN produk p ON ul.produk_id = p.id
            LEFT JOIN unit_usaha u ON ul.unit_usaha_id = u.id
            LEFT JOIN users usr ON ul.ditanggapi_oleh = usr.id
            WHERE ul.anggota_id = :aid
            ORDER BY ul.id DESC
        ");
        $stmt->execute([':aid' => $anggotaId]);
        return $stmt->fetchAll();
    }

    public function kirimUlasan(int $anggotaId, array $data): array
    {
        $tipe    = in_array($data['tipe'] ?? '', ['ulasan_produk', 'pengaduan_layanan', 'saran']) ? $data['tipe'] : 'pengaduan_layanan';
        $unitId  = !empty($data['unit_usaha_id']) ? (int)$data['unit_usaha_id'] : null;
        $prodId  = !empty($data['produk_id']) ? (int)$data['produk_id'] : null;
        $rating  = !empty($data['rating']) ? (int)$data['rating'] : null;
        $isi     = trim($data['isi'] ?? '');

        if (empty($isi)) {
            return ['status' => false, 'pesan' => 'Isi ulasan atau pengaduan wajib diisi.'];
        }

        $stmt = $this->db->prepare("
            INSERT INTO ulasan (anggota_id, tipe, produk_id, unit_usaha_id, rating, isi, status, created_at)
            VALUES (:aid, :tp, :pid, :uid, :rt, :isi, 'menunggu', NOW())
        ");
        $stmt->execute([
            ':aid' => $anggotaId,
            ':tp'  => $tipe,
            ':pid' => $prodId,
            ':uid' => $unitId,
            ':rt'  => $rating,
            ':isi' => $isi
        ]);

        return ['status' => true, 'pesan' => 'Ulasan/Pengaduan Anda telah terkirim ke pengurus KOPMA Polinela.'];
    }

    public function tanggapiUlasan(int $ulasanId, string $tanggapan, string $status, int $adminId): array
    {
        $stmt = $this->db->prepare("
            UPDATE ulasan SET
                tanggapan = :tg,
                status = :st,
                ditanggapi_oleh = :by
            WHERE id = :id
        ");
        $stmt->execute([
            ':tg' => trim($tanggapan),
            ':st' => in_array($status, ['menunggu', 'ditanggapi', 'selesai']) ? $status : 'ditanggapi',
            ':by' => $adminId,
            ':id' => $ulasanId
        ]);

        // Kirim notifikasi ke anggota terkait
        $row = $this->db->query("SELECT anggota_id FROM ulasan WHERE id = {$ulasanId}")->fetch();
        if ($row) {
            $mbr = $this->db->query("SELECT user_id FROM anggota WHERE id = {$row['anggota_id']}")->fetch();
            if ($mbr) {
                $this->db->prepare("
                    INSERT INTO notifikasi (user_id, judul, pesan, tautan, is_dibaca, created_at)
                    VALUES (:uid, 'Tanggapan Pengurus KOPMA', 'Pengaduan/Ulasan Anda telah ditanggapi oleh pengurus.', '/frontend/views/anggota/ulasan.php', 0, NOW())
                ")->execute([':uid' => $mbr['user_id']]);
            }
        }

        log_activity($adminId, 'TANGGAPI_ULASAN', 'ulasan', (string)$ulasanId, null, ['status' => $status]);
        return ['status' => true, 'pesan' => 'Tanggapan ulasan berhasil disimpan.'];
    }

    // =========================================================================
    // 3. RAPAT ANGGOTA TAHUNAN (RAT)
    // =========================================================================

    public function getRatList(): array
    {
        $stmt = $this->db->query("
            SELECT r.*, pb.kode_periode, pb.nama_periode
            FROM rat r
            JOIN periode_buku pb ON r.periode_id = pb.id
            ORDER BY r.tanggal_pelaksanaan DESC
        ");
        return $stmt->fetchAll();
    }

    public function tambahRat(array $data, int $adminId): array
    {
        $periodeId = (int)($data['periode_id'] ?? 0);
        $judul     = trim($data['judul_rat'] ?? '');
        $tanggal   = $data['tanggal_pelaksanaan'] ?? date('Y-m-d');
        $waktu     = $data['waktu_mulai'] ?? '09:00:00';
        $tempat    = trim($data['tempat'] ?? 'Gedung Serba Guna (GSG) Polinela');
        $agenda    = trim($data['agenda'] ?? '');
        $status    = in_array($data['status'] ?? '', ['rencana', 'berlangsung', 'selesai']) ? $data['status'] : 'rencana';
        $notulen   = trim($data['notulen_hasil'] ?? '');

        if ($periodeId <= 0 || empty($judul) || empty($agenda)) {
            return ['status' => false, 'pesan' => 'Lengkapi judul, periode, dan agenda RAT.'];
        }

        $stmt = $this->db->prepare("
            INSERT INTO rat (periode_id, judul_rat, tanggal_pelaksanaan, waktu_mulai, tempat, agenda, notulen_hasil, status, created_at)
            VALUES (:pid, :jd, :tgl, :wkt, :tpt, :ag, :notul, :st, NOW())
        ");
        $stmt->execute([
            ':pid'   => $periodeId,
            ':jd'    => $judul,
            ':tgl'   => $tanggal,
            ':wkt'   => $waktu,
            ':tpt'   => $tempat,
            ':ag'    => $agenda,
            ':notul' => $notulen,
            ':st'    => $status
        ]);

        log_activity($adminId, 'TAMBAH_RAT', 'rat', (string)$this->db->lastInsertId(), null, ['judul' => $judul]);
        return ['status' => true, 'pesan' => 'Agenda RAT berhasil ditambahkan.'];
    }

    // =========================================================================
    // 4. CEK KONSISTENSI DATA BASIS DATA (4 PILAR INTEGRITAS BASIS DATA)
    // =========================================================================

    public function checkConsistency(): array
    {
        $report = [];
        $allPassed = true;

        // Pilar 1: Double-Entry Balance (Total Debit = Total Kredit)
        $stmtJrn = $this->db->query("
            SELECT 
                COALESCE(SUM(total_debit), 0) AS total_debit,
                COALESCE(SUM(total_kredit), 0) AS total_kredit,
                COUNT(*) AS total_jurnal
            FROM jurnal
        ");
        $jrn = $stmtJrn->fetch();
        $deb = (float)$jrn['total_debit'];
        $krd = (float)$jrn['total_kredit'];
        $selisihJrn = abs($deb - $krd);
        $pilar1Passed = $selisihJrn < 0.01;
        if (!$pilar1Passed) $allPassed = false;

        $report['jurnal'] = [
            'nama'        => 'Integritas Buku Jurnal Umum (Double-Entry Balance)',
            'keterangan'  => 'Setiap rupiah mutasi debit harus sama dengan mutasi kredit pada seluruh ayat jurnal.',
            'total_debit' => $deb,
            'total_kredit'=> $krd,
            'selisih'     => $selisihJrn,
            'is_valid'    => $pilar1Passed
        ];

        // Pilar 2: Stok Fisik vs Kartu Stok
        $stmtStok = $this->db->query("
            SELECT s.produk_id, s.unit_usaha_id, s.jumlah_stok, p.nama_produk, u.nama_unit,
                   COALESCE((
                       SELECT stok_akhir 
                       FROM kartu_stok ks 
                       WHERE ks.produk_id = s.produk_id AND ks.unit_usaha_id = s.unit_usaha_id 
                       ORDER BY ks.id DESC LIMIT 1
                   ), s.jumlah_stok) AS stok_kartu
            FROM stok s
            JOIN produk p ON s.produk_id = p.id
            JOIN unit_usaha u ON s.unit_usaha_id = u.id
        ");
        $stokItems = $stmtStok->fetchAll();
        $stokMismatch = 0;
        foreach ($stokItems as $si) {
            if ((int)$si['jumlah_stok'] !== (int)$si['stok_kartu']) {
                $stokMismatch++;
            }
        }
        $pilar2Passed = ($stokMismatch === 0);
        if (!$pilar2Passed) $allPassed = false;

        $report['stok'] = [
            'nama'        => 'Integritas Saldo Stok vs Mutasi Kartu Stok',
            'keterangan'  => 'Jumlah saldo fisik di tabel stok harus identik dengan rekaman mutasi terakhir di tabel kartu stok.',
            'total_item'  => count($stokItems),
            'mismatch'    => $stokMismatch,
            'is_valid'    => $pilar2Passed
        ];

        // Pilar 3: Integritas Transaksi POS & Pembayaran Lunas (Zero Piutang / Hutang)
        $stmtTrx = $this->db->query("
            SELECT COUNT(*) AS mismatch
            FROM transaksi t
            LEFT JOIN pembayaran p ON t.id = p.transaksi_id AND p.status_verifikasi = 'terverifikasi'
            WHERE t.status_transaksi = 'selesai'
              AND (p.id IS NULL OR ABS(t.total_akhir - p.jumlah_bayar) > 0.01)
        ");
        $trxMismatch = (int)($stmtTrx->fetchColumn() ?? 0);
        $totalTrxChecked = (int)$this->db->query("SELECT COUNT(*) FROM transaksi WHERE status_transaksi = 'selesai'")->fetchColumn();
        $pilar3Passed = ($trxMismatch === 0);
        if (!$pilar3Passed) $allPassed = false;

        $report['pembayaran'] = [
            'nama'          => 'Integritas Transaksi POS & Pembayaran Lunas (Zero Piutang)',
            'keterangan'    => 'Setiap transaksi penjualan selesai harus memiliki pembayaran terverifikasi senilai total belanja tanpa piutang/hutang.',
            'total_periksa' => $totalTrxChecked,
            'mismatch'      => $trxMismatch,
            'is_valid'      => $pilar3Passed
        ];

        // Pilar 4: Distribusi SHU Tersedia vs SHU Dibagikan
        $stmtShu = $this->db->query("
            SELECT sp.id, sp.alokasi_jasa_anggota,
                   COALESCE(SUM(sa.total_shu_diterima), 0) AS total_dibagikan
            FROM shu_periode sp
            LEFT JOIN shu_anggota sa ON sp.id = sa.shu_periode_id
            WHERE sp.status = 'final'
            GROUP BY sp.id
        ");
        $shuRows = $stmtShu->fetchAll();
        $shuMismatch = 0;
        foreach ($shuRows as $shr) {
            $diff = abs((float)$shr['alokasi_jasa_anggota'] - (float)$shr['total_dibagikan']);
            // toleransi rounding cents pembagian
            if ($diff > 5.00) {
                $shuMismatch++;
            }
        }
        $pilar4Passed = ($shuMismatch === 0);
        if (!$pilar4Passed) $allPassed = false;

        $report['shu'] = [
            'nama'        => 'Integritas Alokasi SHU Anggota vs Rincian Penerima',
            'keterangan'  => 'Total dana jasa anggota yang dialokasikan harus terbagi habis kepada anggota tanpa kebocoran.',
            'total_periode' => count($shuRows),
            'mismatch'      => $shuMismatch,
            'is_valid'      => $pilar4Passed
        ];

        $report['all_passed'] = $allPassed;
        return $report;
    }

    // =========================================================================
    // 5. AUDIT LOG & AKTIVITAS
    // =========================================================================

    public function getAuditLogs(int $limit = 50, string $modul = ''): array
    {
        $sql = "
            SELECT al.*, u.username, u.role
            FROM aktivitas_log al
            LEFT JOIN users u ON al.user_id = u.id
            WHERE 1=1
        ";
        $params = [];
        if (!empty($modul)) {
            $sql .= " AND al.modul = :md";
            $params[':md'] = $modul;
        }
        $sql .= " ORDER BY al.id DESC LIMIT :limit";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // =========================================================================
    // 6. PENGATURAN SISTEM
    // =========================================================================

    public function getAllPengaturan(): array
    {
        $stmt = $this->db->query("SELECT * FROM pengaturan ORDER BY kategori ASC, id ASC");
        return $stmt->fetchAll();
    }

    public function getPengaturanValue(string $kunci, string $default = ''): string
    {
        $stmt = $this->db->prepare("SELECT nilai FROM pengaturan WHERE kunci = :k LIMIT 1");
        $stmt->execute([':k' => $kunci]);
        $val = $stmt->fetchColumn();
        return ($val !== false && $val !== null && $val !== '') ? (string)$val : $default;
    }

    public function updatePengaturan(array $settings, int $adminId): array
    {
        $stmt = $this->db->prepare("UPDATE pengaturan SET nilai = :val WHERE kunci = :key");
        foreach ($settings as $k => $v) {
            $stmt->execute([':val' => (string)$v, ':key' => $k]);
        }
        log_activity($adminId, 'UPDATE_PENGATURAN', 'pengaturan', null, null, $settings);
        return ['status' => true, 'pesan' => 'Pengaturan sistem berhasil diperbarui.'];
    }

    // =========================================================================
    // 7. BACKUP & RESTORE DATABASE
    // =========================================================================

    public function backupDatabase(): string
    {
        $backupDir = defined('ASSETS_PATH') ? ASSETS_PATH . '/backups' : dirname(__DIR__, 3) . '/frontend/assets/backups';
        if (!is_dir($backupDir)) {
            mkdir($backupDir, 0755, true);
        }

        $filename = 'backup_db_kopma_' . date('Ymd_His') . '.sql';
        $fullPath = $backupDir . '/' . $filename;

        // Ambil daftar seluruh tabel fisik (bukan view)
        $tables = $this->db->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);

        $sqlDump = "-- =====================================================================\n";
        $sqlDump .= "-- BACKUP DATABASE KOPMA MANDIRI POLITEKNIK NEGERI LAMPUNG\n";
        $sqlDump .= "-- Waktu Pembuatan: " . date('Y-m-d H:i:s') . "\n";
        $sqlDump .= "-- =====================================================================\n\n";
        $sqlDump .= "SET FOREIGN_KEY_CHECKS = 0;\n\n";

        foreach ($tables as $t) {
            // Struktur Tabel
            $createTable = $this->db->query("SHOW CREATE TABLE `{$t}`")->fetch();
            $tableCreateSql = $createTable['Create Table'] ?? array_values($createTable)[1] ?? '';
            $sqlDump .= "DROP TABLE IF EXISTS `{$t}`;\n";
            $sqlDump .= $tableCreateSql . ";\n\n";

            // Data Tabel
            $rows = $this->db->query("SELECT * FROM `{$t}`")->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($rows)) {
                $cols = array_map(fn($c) => "`{$c}`", array_keys($rows[0]));
                $colStr = implode(', ', $cols);
                foreach ($rows as $r) {
                    $vals = array_map(function($v) {
                        if ($v === null) return 'NULL';
                        return $this->db->quote((string)$v);
                    }, array_values($r));
                    $valStr = implode(', ', $vals);
                    $sqlDump .= "INSERT INTO `{$t}` ({$colStr}) VALUES ({$valStr});\n";
                }
                $sqlDump .= "\n";
            }
        }

        $sqlDump .= "SET FOREIGN_KEY_CHECKS = 1;\n";
        file_put_contents($fullPath, $sqlDump);

        // Salin juga ke root assets/backups untuk kompatibilitas uji legacy
        $legacyDir = defined('BASE_PATH') ? BASE_PATH . '/assets/backups' : dirname(__DIR__, 3) . '/assets/backups';
        if (is_dir($legacyDir)) {
            @copy($fullPath, $legacyDir . '/' . $filename);
        }
        $kopmaTwinDir = dirname(BASE_PATH) . '/kopma/assets/backups';
        if (is_dir($kopmaTwinDir)) {
            @copy($fullPath, $kopmaTwinDir . '/' . $filename);
        }
        $kopmaTwinFront = dirname(BASE_PATH) . '/kopma/frontend/assets/backups';
        if (is_dir($kopmaTwinFront)) {
            @copy($fullPath, $kopmaTwinFront . '/' . $filename);
        }

        return $filename;
    }

    public function getLastBackupInfo(): ?array
    {
        $backupDir = defined('ASSETS_PATH') ? ASSETS_PATH . '/backups' : dirname(__DIR__, 3) . '/frontend/assets/backups';
        if (!is_dir($backupDir)) return null;

        $files = glob($backupDir . '/*.sql');
        if (empty($files)) return null;

        usort($files, fn($a, $b) => filemtime($b) - filemtime($a));
        $latest = $files[0];

        return [
            'filename'   => basename($latest),
            'waktu'      => date('Y-m-d H:i:s', filemtime($latest)),
            'ukuran_kb'  => round(filesize($latest) / 1024, 2)
        ];
    }

    // =========================================================================
    // 8. IMPOR DATA ANGGOTA VIA CSV
    // =========================================================================

    public function importAnggotaCsv(string $filePath, int $adminId): array
    {
        if (!file_exists($filePath) || !is_readable($filePath)) {
            return ['status' => false, 'pesan' => 'File CSV tidak ditemukan atau tidak dapat dibaca.'];
        }

        $anggotaModel = new AnggotaModel();
        $handle = fopen($filePath, 'r');
        $header = fgetcsv($handle, 1000, ',');

        $sukses = 0;
        $gagal = 0;
        $pesanGagal = [];

        // Format kolom CSV yang diharapkan:
        // nim, nama_lengkap, jurusan, program_studi, email, no_hp, alamat
        while (($row = fgetcsv($handle, 1000, ',')) !== false) {
            if (count($row) < 5) continue;

            $data = [
                'nim'           => trim($row[0] ?? ''),
                'nama_lengkap'  => trim($row[1] ?? ''),
                'jurusan'       => trim($row[2] ?? 'Teknologi Informasi'),
                'program_studi' => trim($row[3] ?? 'D-III Manajemen Informatika'),
                'email'         => trim($row[4] ?? ''),
                'no_hp'         => trim($row[5] ?? '08120000000'),
                'alamat'        => trim($row[6] ?? 'Bandar Lampung')
            ];

            $cleanNim = preg_replace('/[^a-zA-Z0-9]/', '', $data['nim']);
            $data['username'] = 'mhs_' . strtolower($cleanNim);
            $data['password'] = $data['nim'];

            $res = $anggotaModel->createMember($data, $adminId);
            if ($res['status']) {
                $sukses++;
            } else {
                $gagal++;
                $pesanGagal[] = "NIM {$data['nim']}: {$res['pesan']}";
            }
        }
        fclose($handle);

        log_activity($adminId, 'IMPOR_ANGGOTA_CSV', 'anggota', null, null, ['sukses' => $sukses, 'gagal' => $gagal]);

        $pesan = "Impor selesai: {$sukses} anggota baru berhasil ditambahkan.";
        if ($gagal > 0) {
            $pesan .= " ({$gagal} gagal: " . implode('; ', array_slice($pesanGagal, 0, 3)) . ")";
        }

        return ['status' => true, 'pesan' => $pesan, 'sukses' => $sukses, 'gagal' => $gagal];
    }
}
