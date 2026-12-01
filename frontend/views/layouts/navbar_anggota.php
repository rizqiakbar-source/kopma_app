<?php
/**
 * Layout Navbar Khusus Anggota Koperasi
 * Proyek: KOPMA Multi-Unit Layanan
 */
$currentUser = auth_user();
$anggota = $currentUser['anggota'] ?? [];
$activePage = $activePage ?? '';
?>

<!-- NAVBAR UTAMA ANGGOTA -->
<nav class="navbar navbar-expand-lg anggota-navbar sticky-top">
    <div class="container-fluid px-3 px-md-4 px-lg-5">
        <!-- BRAND LOGO -->
        <a class="navbar-brand d-flex align-items-center" href="<?= BASE_URL ?>/frontend/views/anggota/dashboard.php">
            <span class="brand-logo-box">K</span>
            <div>
                <span class="fw-semibold d-block lh-1">KOPMA MANDIRI</span>
                <small class="text-muted" style="font-size: 0.72rem;">Portal Mahasiswa Polinela</small>
            </div>
        </a>

        <!-- TOGGLE BUTTON MOBILE -->
        <button class="navbar-toggler border" type="button" data-bs-toggle="collapse" data-bs-target="#anggotaNavCollapse" aria-controls="anggotaNavCollapse" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- MENU NAVIGASI -->
        <div class="collapse navbar-collapse" id="anggotaNavCollapse">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3">
                <li class="nav-item">
                    <a class="nav-link <?= ($activePage === 'dashboard') ? 'active' : '' ?>" href="<?= BASE_URL ?>/frontend/views/anggota/dashboard.php">
                        <i class="bi bi-house-door me-1"></i> Beranda
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($activePage === 'katalog') ? 'active' : '' ?>" href="<?= BASE_URL ?>/frontend/views/anggota/katalog.php">
                        <i class="bi bi-grid me-1"></i> Katalog Produk
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($activePage === 'pesanan') ? 'active' : '' ?>" href="<?= BASE_URL ?>/frontend/views/anggota/pesanan.php">
                        <i class="bi bi-bag-check me-1"></i> Pesanan Saya
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($activePage === 'shu') ? 'active' : '' ?>" href="<?= BASE_URL ?>/frontend/views/anggota/shu.php">
                        <i class="bi bi-pie-chart me-1"></i> Transparansi SHU
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($activePage === 'kta') ? 'active' : '' ?>" href="<?= BASE_URL ?>/frontend/views/anggota/kta.php">
                        <i class="bi bi-qr-code-scan me-1"></i> KTA Digital
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($activePage === 'ulasan') ? 'active' : '' ?>" href="<?= BASE_URL ?>/frontend/views/anggota/ulasan.php">
                        <i class="bi bi-chat-dots me-1"></i> Pengaduan
                    </a>
                </li>
            </ul>

            <!-- PROFILE & AKSI KANAN -->
            <div class="d-flex align-items-center gap-2 mt-2 mt-lg-0">
                <!-- Toggle Dark Mode -->
                <button type="button" class="btn btn-outline-secondary btn-sm theme-toggle-btn d-inline-flex align-items-center justify-content-center" style="width: 36px; height: 36px; padding: 0;" title="Ganti Mode Gelap/Terang" aria-label="Ganti Mode Gelap/Terang">
                    <i class="bi bi-moon-fill theme-toggle-icon"></i>
                </button>

                <!-- Dropdown Profil -->
                <div class="dropdown">
                    <button class="btn btn-outline-secondary btn-sm dropdown-toggle d-flex align-items-center gap-2 px-3 py-1" style="height: 36px;" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-person-circle fs-6 text-muted"></i>
                        <span class="fw-medium text-truncate" style="max-width: 140px;">
                            <?= htmlspecialchars($anggota['nama_lengkap'] ?? $currentUser['username'] ?? 'Anggota') ?>
                        </span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end mt-2">
                        <li class="dropdown-header">
                            <strong><?= htmlspecialchars($anggota['nama_lengkap'] ?? $currentUser['username'] ?? '') ?></strong>
                            <div class="text-muted small">NIM: <?= htmlspecialchars($anggota['nim'] ?? '-') ?></div>
                            <div class="text-muted small">No: <?= htmlspecialchars($anggota['nomor_anggota'] ?? '-') ?></div>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item" href="<?= BASE_URL ?>/frontend/views/anggota/profil.php">
                                <i class="bi bi-person-gear me-2 text-muted"></i> Profil Saya
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="<?= BASE_URL ?>/frontend/views/auth/ganti_password.php">
                                <i class="bi bi-key me-2 text-muted"></i> Ubah Password
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item text-danger" href="<?= BASE_URL ?>/frontend/views/auth/logout.php">
                                <i class="bi bi-box-arrow-right me-2"></i> Keluar
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</nav>

<!-- CONTAINER KONTEN ANGGOTA -->
<main class="container-fluid py-4 py-lg-5 px-3 px-md-4 px-lg-5">
    <?= render_flash() ?>

