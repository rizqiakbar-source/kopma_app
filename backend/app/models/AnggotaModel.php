<?php
/**
 * Model Data Keanggotaan & Manajemen Pengguna
 * Proyek: KOPMA Multi-Unit Layanan
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/database.php';
require_once APP_PATH . '/helpers/qrcode_helper.php';
require_once APP_PATH . '/helpers/auth_helper.php';

class AnggotaModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = get_db();
    }

    /**
     * Dapatkan daftar seluruh anggota dengan filter, pencarian dan pagination
     */
    public function getMembers(array $filter = [], int $limit = 20, int $offset = 0): array
    {
        $sql = "
            SELECT 
                a.id, a.user_id, a.nomor_anggota, a.nim, a.nama_lengkap, a.jurusan,
                a.program_studi, a.no_hp, a.status_keanggotaan, a.tanggal_bergabung,
                a.foto, a.qr_code_path,
                u.username, u.email, u.status AS user_status,
                COALESCE(SUM(CASE WHEN t.status_transaksi = 'selesai' THEN t.total_akhir ELSE 0.00 END), 0.00) AS total_belanja
            FROM anggota a
            JOIN users u ON a.user_id = u.id
            LEFT JOIN transaksi t ON a.id = t.anggota_id
            WHERE 1=1
        ";

        $params = [];

        if (!empty($filter['search'])) {
            $sql .= " AND (a.nama_lengkap LIKE :s1 OR a.nim LIKE :s2 OR a.nomor_anggota LIKE :s3 OR u.username LIKE :s4)";
            $searchTerm = '%' . trim($filter['search']) . '%';
            $params[':s1'] = $searchTerm;
            $params[':s2'] = $searchTerm;
            $params[':s3'] = $searchTerm;
            $params[':s4'] = $searchTerm;
        }

        if (!empty($filter['status'])) {
            $sql .= " AND a.status_keanggotaan = :st";
            $params[':st'] = $filter['status'];
        }

        if (!empty($filter['jurusan'])) {
            $sql .= " AND a.jurusan = :jur";
            $params[':jur'] = $filter['jurusan'];
        }

        $sql .= " GROUP BY a.id ORDER BY a.id DESC LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Hitung total anggota sesuai filter (untuk pagination)
     */
    public function countMembers(array $filter = []): int
    {
        $sql = "SELECT COUNT(*) AS total FROM anggota a JOIN users u ON a.user_id = u.id WHERE 1=1";
        $params = [];

        if (!empty($filter['search'])) {
            $sql .= " AND (a.nama_lengkap LIKE :s1 OR a.nim LIKE :s2 OR a.nomor_anggota LIKE :s3 OR u.username LIKE :s4)";
            $searchTerm = '%' . trim($filter['search']) . '%';
            $params[':s1'] = $searchTerm;
            $params[':s2'] = $searchTerm;
            $params[':s3'] = $searchTerm;
            $params[':s4'] = $searchTerm;
        }

        if (!empty($filter['status'])) {
            $sql .= " AND a.status_keanggotaan = :st";
            $params[':st'] = $filter['status'];
        }

        if (!empty($filter['jurusan'])) {
            $sql .= " AND a.jurusan = :jur";
            $params[':jur'] = $filter['jurusan'];
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)($stmt->fetch()['total'] ?? 0);
    }

    /**
     * Dapatkan detail anggota berdasarkan ID Anggota
     */
    public function getMemberById(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT 
                a.*,
                u.username, u.email, u.status AS user_status,
                COALESCE(SUM(CASE WHEN t.status_transaksi = 'selesai' THEN t.total_akhir ELSE 0.00 END), 0.00) AS total_belanja
            FROM anggota a
            JOIN users u ON a.user_id = u.id
            LEFT JOIN transaksi t ON a.id = t.anggota_id
            WHERE a.id = :id
            GROUP BY a.id
            LIMIT 1
        ");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Dapatkan detail anggota berdasarkan Nomor Anggota (untuk Verifikasi QR KTA)
     */
    public function getMemberByNomor(string $nomorAnggota): ?array
    {
        $stmt = $this->db->prepare("
            SELECT 
                a.id, a.nomor_anggota, a.nim, a.nama_lengkap, a.jurusan, a.program_studi,
                a.status_keanggotaan, a.tanggal_bergabung, a.foto, a.qr_code_path,
                u.email, u.status AS user_status
            FROM anggota a
            JOIN users u ON a.user_id = u.id
            WHERE a.nomor_anggota = :no
            LIMIT 1
        ");
        $stmt->execute([':no' => $nomorAnggota]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Pendaftaran Anggota Baru (Atomik: User + Profil Anggota + QR Code + Setoran Awal + Jurnal)
     */
    public function createMember(array $data, int $petugasId): array
    {
        // Validasi format NIM & Email
        if (!preg_match('/^[a-zA-Z0-9_-]{4,30}$/', $data['nim'])) {
            return ['status' => false, 'pesan' => 'Format NIM tidak valid. Gunakan huruf dan angka (4-30 karakter).'];
        }

        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            return ['status' => false, 'pesan' => 'Format email tidak valid.'];
        }

        // Cek duplikasi NIM, Username, dan Email
        $stmt = $this->db->prepare("SELECT id FROM users WHERE username = :u OR email = :e LIMIT 1");
        $stmt->execute([':u' => $data['username'], ':e' => $data['email']]);
        if ($stmt->fetch()) {
            return ['status' => false, 'pesan' => 'Nama pengguna atau email sudah terdaftar di sistem.'];
        }

        $stmt = $this->db->prepare("SELECT id FROM anggota WHERE nim = :nim LIMIT 1");
        $stmt->execute([':nim' => $data['nim']]);
        if ($stmt->fetch()) {
            return ['status' => false, 'pesan' => 'Mahasiswa dengan NIM tersebut sudah menjadi anggota koperasi.'];
        }

        $this->db->beginTransaction();
        try {
            // 1. Generate Nomor Anggota Baru via tabel penomoran
            $curYear = date('Y');
            $stmt = $this->db->prepare("SELECT awalan, panjang_angka, angka_terakhir, periode_terakhir FROM penomoran WHERE kode = 'ANGGOTA' FOR UPDATE");
            $stmt->execute();
            $numRow = $stmt->fetch();

            $lastYear = $numRow['periode_terakhir'] ?? $curYear;
            $lastNo   = (int)($numRow['angka_terakhir'] ?? 0);
            $panjang  = (int)($numRow['panjang_angka'] ?? 4);
            $prefix   = $numRow['awalan'] ?? 'KOPMA';

            if ($lastYear === $curYear) {
                $newNo = $lastNo + 1;
            } else {
                $newNo = 1;
                $lastYear = $curYear;
            }

            $updateNum = $this->db->prepare("UPDATE penomoran SET angka_terakhir = :no, periode_terakhir = :yr WHERE kode = 'ANGGOTA'");
            $updateNum->execute([':no' => $newNo, ':yr' => $lastYear]);

            $nomorAnggota = sprintf('%s-%s-%s', $prefix, $lastYear, str_pad((string)$newNo, $panjang, '0', STR_PAD_LEFT));

            // 2. Buat Akun Pengguna (Role: anggota, default wajib ganti password jika dibuat admin)
            $defaultPassword = !empty($data['password']) ? $data['password'] : $data['nim'];
            $passHash = password_hash($defaultPassword, PASSWORD_BCRYPT);
            $wajibGanti = array_key_exists('wajib_ganti_password', $data)
                ? ((int)$data['wajib_ganti_password'] ? 1 : 0)
                : 1;

            $stmtUser = $this->db->prepare("
                INSERT INTO users (username, password, email, role, status, wajib_ganti_password, created_at)
                VALUES (:username, :password, :email, 'anggota', 'aktif', :wajib_ganti, NOW())
            ");
            $stmtUser->execute([
                ':username'    => $data['username'],
                ':password'    => $passHash,
                ':email'       => $data['email'],
                ':wajib_ganti' => $wajibGanti
            ]);
            $userId = (int)$this->db->lastInsertId();

            // 3. Buat File QR Code Resmi KTA
            $verifyUrl = BASE_URL . '/verifikasi_kta.php?no=' . urlencode($nomorAnggota);
            $qrPath = generate_and_save_member_qr($nomorAnggota, $verifyUrl);

            // 4. Buat Profil Anggota
            $stmtAnggota = $this->db->prepare("
                INSERT INTO anggota (
                    user_id, nomor_anggota, nim, nama_lengkap, jurusan, program_studi, no_hp, alamat,
                    foto, status_keanggotaan, tanggal_bergabung, qr_code_path, created_at
                ) VALUES (
                    :uid, :no, :nim, :nama, :jurusan, :prodi, :hp, :alamat,
                    :foto, 'aktif', :tgl, :qr, NOW()
                )
            ");
            $stmtAnggota->execute([
                ':uid'     => $userId,
                ':no'      => $nomorAnggota,
                ':nim'     => $data['nim'],
                ':nama'    => $data['nama_lengkap'],
                ':jurusan' => $data['jurusan'],
                ':prodi'   => $data['program_studi'],
                ':hp'      => $data['no_hp'],
                ':alamat'  => $data['alamat'] ?? null,
                ':foto'    => $data['foto'] ?? null,
                ':tgl'     => $data['tanggal_bergabung'] ?? date('Y-m-d'),
                ':qr'      => $qrPath
            ]);
            $anggotaId = (int)$this->db->lastInsertId();

            // Catat log aktivitas
            $logActorId = $petugasId > 0 ? $petugasId : $userId;
            log_activity(
                $logActorId,
                'DAFTAR_ANGGOTA',
                'anggota',
                $nomorAnggota,
                null,
                [
                    'nama'   => $data['nama_lengkap'],
                    'nim'    => $data['nim'],
                    'nomor'  => $nomorAnggota,
                    'metode' => $petugasId > 0 ? 'admin' : 'daftar_mandiri'
                ]
            );

            $this->db->commit();
            return [
                'status'        => true,
                'pesan'         => "Anggota berhasil didaftarkan dengan Nomor KTA: {$nomorAnggota}",
                'nomor_anggota' => $nomorAnggota,
                'anggota_id'    => $anggotaId
            ];
        } catch (Throwable $e) {
            $this->db->rollBack();
            error_log("Gagal mendaftar anggota: " . $e->getMessage());
            return ['status' => false, 'pesan' => 'Terjadi galat database saat menyimpan anggota: ' . $e->getMessage()];
        }
    }

    /**
     * Perbarui data profil anggota
     */
    public function updateMember(int $id, array $data, int $petugasId): array
    {
        $old = $this->getMemberById($id);
        if (!$old) {
            return ['status' => false, 'pesan' => 'Data anggota tidak ditemukan.'];
        }

        try {
            $this->db->beginTransaction();

            // Update data profil
            $stmt = $this->db->prepare("
                UPDATE anggota
                SET nama_lengkap = :nama,
                    jurusan = :jur,
                    program_studi = :prodi,
                    no_hp = :hp,
                    alamat = :alamat,
                    foto = COALESCE(:foto, foto),
                    updated_at = NOW()
                WHERE id = :id
            ");
            $stmt->execute([
                ':nama'   => $data['nama_lengkap'],
                ':jur'    => $data['jurusan'],
                ':prodi'  => $data['program_studi'],
                ':hp'     => $data['no_hp'],
                ':alamat' => $data['alamat'] ?? null,
                ':foto'   => $data['foto'] ?? null,
                ':id'     => $id
            ]);

            // Update email pada tabel users jika berubah
            if (!empty($data['email']) && $data['email'] !== $old['email']) {
                $stmtEmail = $this->db->prepare("UPDATE users SET email = :email, updated_at = NOW() WHERE id = :uid");
                $stmtEmail->execute([':email' => $data['email'], ':uid' => $old['user_id']]);
            }

            log_activity(
                $petugasId,
                'UPDATE_ANGGOTA',
                'anggota',
                $old['nomor_anggota'],
                ['nama' => $old['nama_lengkap'], 'hp' => $old['no_hp']],
                ['nama' => $data['nama_lengkap'], 'hp' => $data['no_hp']]
            );

            $this->db->commit();
            return ['status' => true, 'pesan' => 'Data anggota berhasil diperbarui.'];
        } catch (Throwable $e) {
            $this->db->rollBack();
            return ['status' => false, 'pesan' => 'Gagal mengubah data anggota: ' . $e->getMessage()];
        }
    }

    /**
     * Proses Berhenti / Keluar Anggota (Nonaktifkan status & akun login secara aman)
     */
    public function processMemberExit(int $id, string $alasan, int $petugasId): array
    {
        $member = $this->getMemberById($id);
        if (!$member) {
            return ['status' => false, 'pesan' => 'Anggota tidak ditemukan.'];
        }

        if ($member['status_keanggotaan'] === 'keluar') {
            return ['status' => false, 'pesan' => 'Anggota ini sudah berstatus keluar sebelumnya.'];
        }

        $this->db->beginTransaction();
        try {
            $tglSekarang = date('Y-m-d');

            // 1. Update status keanggotaan menjadi keluar
            $stmtUpdate = $this->db->prepare("
                UPDATE anggota 
                SET status_keanggotaan = 'keluar',
                    tanggal_keluar = :tgl,
                    alasan_keluar = :alasan,
                    updated_at = NOW()
                WHERE id = :id
            ");
            $stmtUpdate->execute([':tgl' => $tglSekarang, ':alasan' => $alasan, ':id' => $id]);

            // 2. Nonaktifkan user login
            $this->db->prepare("UPDATE users SET status = 'nonaktif', updated_at = NOW() WHERE id = :uid")
                ->execute([':uid' => $member['user_id']]);

            // Catat audit log
            log_activity(
                $petugasId,
                'ANGGOTA_KELUAR',
                'anggota',
                $member['nomor_anggota'],
                ['status' => 'aktif'],
                ['status' => 'keluar', 'alasan' => $alasan]
            );

            $this->db->commit();
            return [
                'status' => true,
                'pesan'  => "Anggota {$member['nama_lengkap']} berhasil diproses berhenti/keluar keanggotaan."
            ];
        } catch (Throwable $e) {
            $this->db->rollBack();
            return ['status' => false, 'pesan' => 'Gagal memproses anggota keluar: ' . $e->getMessage()];
        }
    }

    /**
     * Dapatkan daftar pengguna (Users) untuk manajemen akun
     */
    public function getUsers(array $filter = [], int $limit = 20, int $offset = 0): array
    {
        $sql = "
            SELECT 
                u.id, u.username, u.email, u.role, u.status, u.wajib_ganti_password, u.created_at,
                a.nama_lengkap, a.nomor_anggota, a.nim
            FROM users u
            LEFT JOIN anggota a ON u.id = a.user_id
            WHERE 1=1
        ";

        $params = [];
        if (!empty($filter['search'])) {
            $sql .= " AND (u.username LIKE :s1 OR u.email LIKE :s2 OR a.nama_lengkap LIKE :s3)";
            $searchTerm = '%' . trim($filter['search']) . '%';
            $params[':s1'] = $searchTerm;
            $params[':s2'] = $searchTerm;
            $params[':s3'] = $searchTerm;
        }

        if (!empty($filter['role'])) {
            $sql .= " AND u.role = :role";
            $params[':role'] = $filter['role'];
        }

        $sql .= " ORDER BY u.id DESC LIMIT :limit OFFSET :offset";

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
     * Buat Akun Administrator Baru
     */
    public function createAdminUser(string $username, string $email, string $password, int $creatorId, string $role = 'admin'): array
    {
        $role = 'admin';

        $stmt = $this->db->prepare("SELECT id FROM users WHERE username = :u OR email = :e LIMIT 1");
        $stmt->execute([':u' => $username, ':e' => $email]);
        if ($stmt->fetch()) {
            return ['status' => false, 'pesan' => 'Username atau email sudah digunakan.'];
        }

        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $this->db->prepare("
            INSERT INTO users (username, password, email, role, status, wajib_ganti_password, created_at)
            VALUES (:u, :p, :e, :role, 'aktif', 0, NOW())
        ");
        $stmt->execute([':u' => $username, ':p' => $hash, ':e' => $email, ':role' => $role]);

        log_activity($creatorId, 'CREATE_ADMIN', 'users', (string)$this->db->lastInsertId(), null, ['username' => $username, 'role' => $role]);
        return ['status' => true, 'pesan' => 'Akun Administrator baru berhasil didaftarkan.'];
    }

    /**
     * Reset Password Pengguna oleh Administrator
     */
    public function resetPassword(int $userId, string $newPassword, int $adminId): array
    {
        $hash = password_hash($newPassword, PASSWORD_BCRYPT);
        $stmt = $this->db->prepare("UPDATE users SET password = :p, wajib_ganti_password = 1, updated_at = NOW() WHERE id = :id");
        $stmt->execute([':p' => $hash, ':id' => $userId]);

        log_activity($adminId, 'RESET_PASSWORD', 'users', (string)$userId, null, ['status' => 'wajib_ganti_password']);
        return ['status' => true, 'pesan' => 'Kata sandi pengguna berhasil direset. Pengguna akan diminta mengubah kata sandi saat login berikutnya.'];
    }

    /**
     * Ubah status aktif/nonaktif akun pengguna
     */
    public function toggleUserStatus(int $userId, int $adminId): array
    {
        $stmt = $this->db->prepare("SELECT id, username, status, role FROM users WHERE id = :id");
        $stmt->execute([':id' => $userId]);
        $user = $stmt->fetch();

        if (!$user) {
            return ['status' => false, 'pesan' => 'Pengguna tidak ditemukan.'];
        }

        if ($user['id'] === $adminId) {
            return ['status' => false, 'pesan' => 'Anda tidak dapat menonaktifkan akun Anda sendiri!'];
        }

        $newStatus = ($user['status'] === 'aktif') ? 'nonaktif' : 'aktif';
        $stmt = $this->db->prepare("UPDATE users SET status = :st, updated_at = NOW() WHERE id = :id");
        $stmt->execute([':st' => $newStatus, ':id' => $userId]);

        log_activity($adminId, 'TOGGLE_STATUS_USER', 'users', (string)$userId, ['status' => $user['status']], ['status' => $newStatus]);
        return ['status' => true, 'pesan' => "Status akun {$user['username']} diubah menjadi {$newStatus}."];
    }
}
