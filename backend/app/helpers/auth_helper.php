<?php
/**
 * Helper Autentikasi, Sesi & Jejak Audit Pengguna
 * Proyek: KOPMA Multi-Unit Layanan
 */

declare(strict_types=1);

/**
 * Cek apakah pengguna saat ini sedang login aktif
 */
function auth_check(): bool
{
    if (empty($_SESSION['user_id'])) {
        return false;
    }

    // Cek batas waktu tidak aktif (timeout 60 menit)
    $maxInactive = 3600;
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $maxInactive)) {
        logout();
        set_flash('warning', 'Sesi Anda telah kedaluwarsa karena tidak ada aktivitas. Silakan masuk kembali.');
        return false;
    }

    $_SESSION['last_activity'] = time();
    return true;
}

/**
 * Dapatkan ID pengguna aktif
 */
function auth_id(): ?int
{
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

/**
 * Dapatkan peran pengguna saat ini ('admin' atau 'anggota')
 */
function auth_role(): ?string
{
    return $_SESSION['role'] ?? null;
}

/**
 * Cek apakah pengguna memiliki hak akses Administrator
 */
function is_admin(): bool
{
    return auth_check() && auth_role() === 'admin';
}

/**
 * Cek apakah pengguna berperan sebagai anggota / konsumen
 */
function is_anggota(): bool
{
    return auth_check() && in_array(auth_role(), ['anggota', 'konsumen']);
}

/**
 * Dapatkan data sesi pengguna aktif lengkap
 */
function auth_user(): ?array
{
    if (!auth_check()) {
        return null;
    }

    return [
        'id'                    => $_SESSION['user_id'],
        'username'              => $_SESSION['username'],
        'email'                 => $_SESSION['email'],
        'role'                  => $_SESSION['role'],
        'wajib_ganti_password'  => $_SESSION['wajib_ganti_password'] ?? 0,
        'anggota'               => $_SESSION['anggota'] ?? null
    ];
}

/**
 * Proses login aman pengguna: regenerasi sesi, muat profil, dan catat audit log
 */
function login(array $user): void
{
    session_regenerate_id(true);

    $_SESSION['user_id']               = (int)$user['id'];
    $_SESSION['username']              = $user['username'];
    $_SESSION['email']                 = $user['email'];
    $_SESSION['role']                  = $user['role'];
    $_SESSION['wajib_ganti_password']  = (int)($user['wajib_ganti_password'] ?? 0);
    $_SESSION['last_activity']          = time();

    // Jika pengguna adalah anggota, ambil data profil keanggotaannya
    if ($user['role'] === 'anggota') {
        $db = get_db();
        $stmt = $db->prepare("
            SELECT id, nomor_anggota, nim, nama_lengkap, jurusan, program_studi, no_hp, foto, status_keanggotaan, qr_code_path
            FROM anggota 
            WHERE user_id = :user_id 
            LIMIT 1
        ");
        $stmt->execute([':user_id' => $user['id']]);
        $_SESSION['anggota'] = $stmt->fetch() ?: null;
    } else {
        $_SESSION['anggota'] = null;
    }

    // Catat log aktivitas login
    log_activity(
        (int)$user['id'],
        'LOGIN',
        'auth',
        (string)$user['id'],
        null,
        ['username' => $user['username'], 'role' => $user['role']]
    );
}

/**
 * Proses logout aman pengguna
 */
function logout(): void
{
    if (!empty($_SESSION['user_id'])) {
        log_activity(
            (int)$_SESSION['user_id'],
            'LOGOUT',
            'auth',
            (string)$_SESSION['user_id'],
            null,
            ['username' => $_SESSION['username'] ?? '']
        );
    }

    $_SESSION = [];

    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }

    session_destroy();
    session_start();
    session_regenerate_id(true);
}

/**
 * Proteksi Brute-force: Cek apakah IP/Username melebihi 5 kali percobaan gagal dalam 15 menit
 */
function is_login_throttled(string $ip, string $username): bool
{
    $db = get_db();
    $stmt = $db->prepare("
        SELECT COUNT(*) AS total_failed 
        FROM login_attempt 
        WHERE (ip_address = :ip OR username = :username)
          AND is_success = 0 
          AND attempt_time > (NOW() - INTERVAL 15 MINUTE)
    ");
    $stmt->execute([':ip' => $ip, ':username' => $username]);
    $result = $stmt->fetch();
    return ((int)($result['total_failed'] ?? 0)) >= 5;
}

/**
 * Catat hasil percobaan login ke tabel login_attempt
 */
function record_login_attempt(string $ip, string $username, bool $isSuccess): void
{
    $db = get_db();
    $stmt = $db->prepare("
        INSERT INTO login_attempt (ip_address, username, attempt_time, is_success) 
        VALUES (:ip, :username, NOW(), :is_success)
    ");
    $stmt->execute([
        ':ip'         => $ip,
        ':username'   => $username,
        ':is_success' => $isSuccess ? 1 : 0
    ]);
}

/**
 * Dapatkan alamat IP asli pengguna
 */
function get_client_ip(): string
{
    return $_SERVER['HTTP_CF_CONNECTING_IP'] 
        ?? $_SERVER['HTTP_X_FORWARDED_FOR'] 
        ?? $_SERVER['REMOTE_ADDR'] 
        ?? '127.0.0.1';
}

/**
 * Catat jejak audit lengkap (data_sebelum dan data_sesudah JSON) ke tabel aktivitas_log
 */
function log_activity(
    ?int $userId,
    string $tipeAktivitas,
    string $modul,
    ?string $dataId = null,
    ?array $dataSebelum = null,
    ?array $dataSesudah = null
): void {
    try {
        $db = get_db();
        $stmt = $db->prepare("
            INSERT INTO aktivitas_log (
                user_id, tipe_aktivitas, modul, data_id, data_sebelum, data_sesudah, ip_address, user_agent, created_at
            ) VALUES (
                :user_id, :tipe, :modul, :data_id, :sebelum, :sesudah, :ip, :ua, NOW()
            )
        ");

        $stmt->execute([
            ':user_id' => $userId,
            ':tipe'    => $tipeAktivitas,
            ':modul'   => $modul,
            ':data_id' => $dataId,
            ':sebelum' => $dataSebelum ? json_encode($dataSebelum, JSON_UNESCAPED_UNICODE) : null,
            ':sesudah' => $dataSesudah ? json_encode($dataSesudah, JSON_UNESCAPED_UNICODE) : null,
            ':ip'      => get_client_ip(),
            ':ua'      => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
        ]);
    } catch (Exception $e) {
        // Jangan gagalkan alur bisnis utama jika logging gagal
        error_log("Gagal mencatat aktivitas log: " . $e->getMessage());
    }
}

