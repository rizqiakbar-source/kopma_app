<?php
/**
 * Helper Perlindungan CSRF (Cross-Site Request Forgery)
 * Proyek: KOPMA Multi-Unit Layanan
 */

declare(strict_types=1);

/**
 * Dapatkan atau buat token CSRF baru di sesi
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Render input hidden HTML untuk form POST
 */
function csrf_field(): string
{
    $token = csrf_token();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Render tag meta untuk AJAX / Fetch JS
 */
function csrf_meta(): string
{
    $token = csrf_token();
    return '<meta name="csrf-token" content="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Verifikasi validitas token CSRF dari POST request
 */
function csrf_verify(?string $token = null): bool
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return true;
    }

    $submitted = $token ?? $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';

    if (empty($submitted) || empty($sessionToken)) {
        return false;
    }

    return hash_equals($sessionToken, $submitted);
}

/**
 * Lindungi rute POST secara ketat. Jika gagal, hentikan eksekusi dengan HTTP 403
 */
function check_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrf_verify()) {
            http_response_code(403);
            die("Peringatan Keamanan: Token CSRF tidak valid atau sesi telah kedaluwarsa. Silakan muat ulang halaman.");
        }
    }
}

/**
 * Alias validasi CSRF POST untuk controller dan view handler
 */
function validate_csrf(): void
{
    check_csrf();
}

/**
 * Alias verifikasi CSRF POST untuk modul keuangan dan tata kelola
 */
function csrf_verify_post(): void
{
    check_csrf();
}

