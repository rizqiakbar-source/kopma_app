<?php
/**
 * Helper Format & Sanitasi Data
 * Proyek: KOPMA Multi-Unit Layanan
 */

declare(strict_types=1);

/**
 * Format angka ke format mata uang Rupiah
 */
function format_rupiah(float|int|string|null $nominal, bool $withPrefix = true): string
{
    $val = (float)($nominal ?? 0);
    $formatted = number_format($val, 0, ',', '.');
    return $withPrefix ? 'Rp ' . $formatted : $formatted;
}

/**
 * Format tanggal Indonesia dengan opsi jam WIB
 */
function format_tanggal(?string $datetime, bool $withTime = true): string
{
    if (empty($datetime)) {
        return '-';
    }

    $timestamp = strtotime($datetime);
    if (!$timestamp) {
        return '-';
    }

    $bulanIndo = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];

    $hari = date('d', $timestamp);
    $bulan = $bulanIndo[(int)date('m', $timestamp)];
    $tahun = date('Y', $timestamp);

    $tanggal = "{$hari} {$bulan} {$tahun}";

    if ($withTime) {
        $jam = date('H:i', $timestamp);
        return "{$tanggal}, {$jam} WIB";
    }

    return $tanggal;
}

/**
 * Format angka umum (misal untuk jumlah kuantitas stok)
 */
function format_angka(float|int|string|null $angka): string
{
    return number_format((float)($angka ?? 0), 0, ',', '.');
}

/**
 * Dapatkan URL gambar upload lengkap yang valid ke frontend/assets/uploads/
 */
function get_upload_url(?string $path): string
{
    if (empty($path)) {
        return '';
    }
    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
        return $path;
    }
    $clean = ltrim(str_replace('\\', '/', $path), '/');
    if (!str_starts_with($clean, 'frontend/')) {
        $clean = 'frontend/' . $clean;
    }
    return BASE_URL . '/' . $clean;
}

/**
 * Encode data ke string JSON aman untuk atribut HTML data-*
 */
function encode_json_attr(mixed $data): string
{
    $json = json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
    );
    return htmlspecialchars($json !== false ? $json : '{}', ENT_QUOTES, 'UTF-8');
}

/**
 * Unggah berkas secara terpusat dengan validasi ekstensi, MIME type, dan ukuran maksimal.
 * Mengembalikan ['status' => true, 'path' => null] jika tidak ada file yang diunggah.
 *
 * @return array{status: bool, path: ?string, pesan?: string}
 */
function upload_file_kopma(
    array $file,
    string $subdir,
    string $prefix,
    array $allowedExt = KOPMA_ALLOWED_IMAGE_EXT,
    int $maxBytes = KOPMA_UPLOAD_MAX_BYTES
): array {
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if (empty($file['name']) || $error === UPLOAD_ERR_NO_FILE) {
        return ['status' => true, 'path' => null];
    }

    if ($error !== UPLOAD_ERR_OK || empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return ['status' => false, 'path' => null, 'pesan' => 'Gagal mengunggah berkas. Pastikan ukuran berkas valid.'];
    }

    if (($file['size'] ?? 0) > $maxBytes) {
        $maxMb = round($maxBytes / 1048576, 1);
        return ['status' => false, 'path' => null, 'pesan' => "Ukuran berkas melebihi batas maksimal {$maxMb} MB."];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        return ['status' => false, 'path' => null, 'pesan' => 'Format berkas tidak didukung. Gunakan: ' . strtoupper(implode(', ', $allowedExt)) . '.'];
    }

    $mimeMap = [
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
        'webp' => ['image/webp'],
        'svg'  => ['image/svg+xml', 'text/plain', 'text/xml', 'application/xml'],
        'pdf'  => ['application/pdf']
    ];
    $detectedMime = function_exists('mime_content_type') ? (string)@mime_content_type($file['tmp_name']) : '';
    $expectedMimes = $mimeMap[$ext] ?? [];
    if (!empty($detectedMime) && !empty($expectedMimes) && !in_array($detectedMime, $expectedMimes, true)) {
        return ['status' => false, 'path' => null, 'pesan' => 'Isi berkas tidak sesuai dengan format gambar/dokumen yang diizinkan.'];
    }

    $cleanSubdir = trim(str_replace('\\', '/', $subdir), '/');
    $dir = UPLOAD_PATH . '/' . $cleanSubdir;
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $fname = $prefix . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $fname)) {
        return ['status' => false, 'path' => null, 'pesan' => 'Gagal menyimpan berkas unggahan ke server.'];
    }

    return ['status' => true, 'path' => 'assets/uploads/' . $cleanSubdir . '/' . $fname];
}

