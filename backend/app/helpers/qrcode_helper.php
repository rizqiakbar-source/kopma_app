<?php
/**
 * Helper Pembuatan QR Code Mandiri / Lokal
 * Proyek: KOPMA Multi-Unit Layanan
 */

declare(strict_types=1);

if (file_exists(BASE_PATH . '/vendor/autoload.php')) {
    require_once BASE_PATH . '/vendor/autoload.php';
}

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/**
 * Menghasilkan Data URI gambar QR Code (SVG / PNG base64)
 */
function generate_qr_data_uri(string $text): string
{
    try {
        if (class_exists(QRCode::class)) {
            $options = new QROptions();
            $options->version = 5;
            $options->outputBase64 = true;
            $options->scale = 6;
            $qrcode = new QRCode($options);
            return $qrcode->render($text);
        }
    } catch (Throwable $e) {
        error_log("Gagal membuat QR Code: " . $e->getMessage());
    }

    // Fallback URL jika library tidak tersedia
    return 'https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=' . urlencode($text);
}

/**
 * Buat dan simpan file fisik QR Code untuk KTA Anggota
 * @param string $nomorAnggota e.g. KOPMA-2026-0001
 * @param string $verifyUrl Tautan publik verifikasi keanggotaan
 * @return string Path relatif file yang disimpan
 */
function generate_and_save_member_qr(string $nomorAnggota, string $verifyUrl): string
{
    $qrDir = UPLOAD_PATH . '/qrcode';
    if (!is_dir($qrDir)) {
        mkdir($qrDir, 0755, true);
    }

    $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $nomorAnggota);
    $filePath = $qrDir . '/' . $safeName . '.svg';
    $relativeUrl = 'assets/uploads/qrcode/' . $safeName . '.svg';

    try {
        if (class_exists(QRCode::class)) {
            $options = new QROptions();
            $options->version = 5;
            $options->outputBase64 = false;
            $options->scale = 6;
            $qrcode = new QRCode($options);
            $svgContent = $qrcode->render($verifyUrl);
            file_put_contents($filePath, $svgContent);
            return $relativeUrl;
        }
    } catch (Throwable $e) {
        error_log("Error saving QR code file: " . $e->getMessage());
    }

    return $relativeUrl;
}

