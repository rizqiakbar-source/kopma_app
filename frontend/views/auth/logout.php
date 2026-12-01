<?php
/**
 * Logout Controller
 * Proyek: KOPMA Multi-Unit Layanan
 */

require_once dirname(__DIR__, 3) . '/backend/config/app.php';

logout();
set_flash('success', 'Anda telah berhasil keluar dari sistem dengan aman.');
header('Location: ' . BASE_URL . '/frontend/views/auth/login.php');
exit;

