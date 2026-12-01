<?php
/**
 * Middleware Autentikasi & Hak Akses Berbasis Peran (RBAC)
 * Proyek: KOPMA Multi-Unit Layanan
 */

declare(strict_types=1);

/**
 * Wajibkan pengguna login sebelum mengakses halaman
 */
function require_auth(): void
{
    if (!auth_check()) {
        set_flash('warning', 'Silakan masuk ke akun Anda terlebih dahulu.');
        header('Location: ' . BASE_URL . '/frontend/views/auth/login.php');
        exit;
    }

    // Jika pengguna ditandai wajib mengganti password, arahkan ke ganti password
    $currentUser = auth_user();
    $currentScript = basename($_SERVER['SCRIPT_NAME'] ?? '');
    if (!empty($currentUser['wajib_ganti_password']) && $currentScript !== 'ganti_password.php' && $currentScript !== 'logout.php') {
        set_flash('warning', 'Demi keamanan akun Anda, silakan ubah kata sandi default terlebih dahulu.');
        header('Location: ' . BASE_URL . '/frontend/views/auth/ganti_password.php');
        exit;
    }
}

/**
 * Wajibkan peran Admin. Anggota biasa dilarang keras membuka URL manajemen!
 */
function require_admin(): void
{
    require_auth();

    if (auth_role() !== 'admin') {
        // Catat insiden pelanggaran hak akses ke log
        log_activity(
            auth_id(),
            'AKSES_ILEGAL',
            'security',
            $_SERVER['REQUEST_URI'] ?? '',
            null,
            ['keterangan' => 'Pengguna tanpa hak akses mencoba membuka halaman khusus Admin.']
        );

        http_response_code(403);
        require_once VIEWS_PATH . '/errors/403.php';
        exit;
    }
}

/**
 * Wajibkan peran Anggota. Admin yang mencoba membuka halaman anggota dialihkan secara elegan.
 */
function require_anggota(): void
{
    require_auth();

    if (auth_role() !== 'anggota') {
        http_response_code(403);
        require_once VIEWS_PATH . '/errors/403.php';
        exit;
    }
}

/**
 * Wajibkan pengunjung tamu (belum login). Jika sudah login, alihkan ke dashboard masing-masing.
 */
function require_guest(): void
{
    if (auth_check()) {
        if (is_admin()) {
            header('Location: ' . BASE_URL . '/frontend/views/admin/dashboard.php');
            exit;
        } elseif (is_anggota()) {
            header('Location: ' . BASE_URL . '/frontend/views/anggota/dashboard.php');
            exit;
        }
    }
}

