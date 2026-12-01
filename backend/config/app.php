<?php
/**
 * Konfigurasi Utama Aplikasi KOPMA (Backend Architecture)
 * Proyek: KOPMA Multi-Unit Layanan
 * Studi Kasus: UKM KOPMA "MANDIRI" Politeknik Negeri Lampung (Polinela)
 * Badan Hukum No. AHU-AU000S52T32652
 */

declare(strict_types=1);

// 1. Zona Waktu Resmi Indonesia Bagian Barat
date_default_timezone_set('Asia/Jakarta');

// 2. Konfigurasi Keamanan Sesi Cookie
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_samesite', 'Lax');
    // Masa berlaku sesi (maksimal 2 jam)
    ini_set('session.gc_maxlifetime', '7200');
    session_start();
}

// 3. Konstanta Direktori & Jalur File Terstruktur (Backend & Frontend)
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__, 2));
}
if (!defined('BACKEND_PATH')) {
    define('BACKEND_PATH', BASE_PATH . '/backend');
}
if (!defined('FRONTEND_PATH')) {
    define('FRONTEND_PATH', BASE_PATH . '/frontend');
}

if (!defined('CONFIG_PATH')) {
    define('CONFIG_PATH', BACKEND_PATH . '/config');
}
if (!defined('APP_PATH')) {
    define('APP_PATH', BACKEND_PATH . '/app');
}
if (!defined('VIEWS_PATH')) {
    define('VIEWS_PATH', FRONTEND_PATH . '/views');
}
if (!defined('ASSETS_PATH')) {
    define('ASSETS_PATH', FRONTEND_PATH . '/assets');
}
if (!defined('UPLOAD_PATH')) {
    define('UPLOAD_PATH', FRONTEND_PATH . '/assets/uploads');
}

// 4. Deteksi Dinamis Base URL
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || ($_SERVER['SERVER_PORT'] ?? 80) == 443) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));

// Potong hingga folder root proyek (/kopma_app atau /kopma)
$baseSubdir = '';
if (strpos($scriptDir, '/kopma_app') !== false) {
    $baseSubdir = '/kopma_app';
} elseif (strpos($scriptDir, '/kopma') !== false) {
    $baseSubdir = '/kopma';
} else {
    $baseSubdir = rtrim($scriptDir, '/');
}

if (!defined('BASE_URL')) {
    define('BASE_URL', rtrim($protocol . $host . $baseSubdir, '/'));
}
if (!defined('BACKEND_URL')) {
    define('BACKEND_URL', BASE_URL . '/backend');
}
if (!defined('FRONTEND_URL')) {
    define('FRONTEND_URL', BASE_URL . '/frontend');
}
if (!defined('VIEWS_URL')) {
    define('VIEWS_URL', FRONTEND_URL . '/views');
}
if (!defined('ASSETS_URL')) {
    define('ASSETS_URL', FRONTEND_URL . '/assets');
}

// 5. Informasi Metadata Aplikasi
define('APP_NAME', 'KOPMA Mandiri Polinela');
define('APP_TAGLINE', 'Koperasi Mahasiswa Politeknik Negeri Lampung');
define('APP_LEGAL', 'Badan Hukum No. AHU-AU000S52T32652');
define('APP_ADDRESS', 'Lantai Dasar Gedung Serba Guna (GSG) Politeknik Negeri Lampung, Jl. Soekarno Hatta No. 10, Rajabasa, Bandar Lampung');
define('APP_VERSION', '1.0.0');

// 6. Muat Autoload Composer, Database & Semua Helper
if (file_exists(BASE_PATH . '/vendor/autoload.php')) {
    require_once BASE_PATH . '/vendor/autoload.php';
}

require_once CONFIG_PATH . '/constants.php';
require_once CONFIG_PATH . '/database.php';
require_once APP_PATH . '/helpers/format_helper.php';
require_once APP_PATH . '/helpers/csrf_helper.php';
require_once APP_PATH . '/helpers/flash_helper.php';
require_once APP_PATH . '/helpers/auth_helper.php';
require_once APP_PATH . '/helpers/qrcode_helper.php';
require_once APP_PATH . '/helpers/ui_helper.php';
require_once APP_PATH . '/middleware/auth_middleware.php';
