<?php
/**
 * Gateway Routing Utama Aplikasi KOPMA Mandiri Polinela
 * Arsitektur: Pemisahan Eksplisit Backend & Frontend
 * Proyek: KOPMA Multi-Unit Layanan
 */

declare(strict_types=1);

require_once __DIR__ . '/backend/config/app.php';

if (auth_check()) {
    if (is_admin()) {
        header('Location: ' . BASE_URL . '/frontend/views/admin/dashboard.php');
        exit;
    } elseif (is_anggota()) {
        header('Location: ' . BASE_URL . '/frontend/views/anggota/dashboard.php');
        exit;
    }
}

// Jika belum login, alihkan ke formulir masuk frontend
header('Location: ' . BASE_URL . '/frontend/views/auth/login.php');
exit;
