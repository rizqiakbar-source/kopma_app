<?php
/**
 * Layout Sidebar & Topbar Khusus Admin
 * Proyek: KOPMA Multi-Unit Layanan
 */
$currentUser = auth_user();
$currentUrl = $_SERVER['SCRIPT_NAME'] ?? '';
$activePage = $activePage ?? '';
?>

<div class="sidebar-backdrop"></div>

<div class="admin-wrapper">
    <!-- SIDEBAR NAVIGASI ADMIN -->
    <aside class="admin-sidebar">
        <a href="<?= BASE_URL ?>/frontend/views/admin/dashboard.php" class="sidebar-brand">
            <div class="brand-logo-box">
                <i class="bi bi-shield-check"></i>
            </div>
            <div>
                <span class="d-block lh-1">KOPMA MANDIRI</span>
                <small>Politeknik Negeri Lampung</small>
            </div>
        </a>

        <div class="sidebar-menu">
            <div class="menu-header">Utama</div>
            <a href="<?= BASE_URL ?>/frontend/views/admin/dashboard.php" class="nav-link <?= ($activePage === 'dashboard') ? 'active' : '' ?>">
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>
            </a>
            <a href="<?= BASE_URL ?>/frontend/views/admin/pos.php" class="nav-link <?= ($activePage === 'pos') ? 'active' : '' ?>">
                <i class="bi bi-cart4"></i>
                <span>Kasir / POS</span>
            </a>

            <div class="menu-header">Keanggotaan</div>
            <a href="<?= BASE_URL ?>/frontend/views/admin/anggota.php" class="nav-link <?= ($activePage === 'anggota') ? 'active' : '' ?>">
                <i class="bi bi-people-fill"></i>
                <span>Data Anggota &amp; KTA</span>
            </a>

            <div class="menu-header">Master & Inventaris</div>
            <a href="<?= BASE_URL ?>/frontend/views/admin/produk.php" class="nav-link <?= ($activePage === 'produk') ? 'active' : '' ?>">
                <i class="bi bi-box-seam-fill"></i>
                <span>Produk & Kategori</span>
            </a>
            <a href="<?= BASE_URL ?>/frontend/views/admin/unit_usaha.php" class="nav-link <?= ($activePage === 'unit_usaha') ? 'active' : '' ?>">
                <i class="bi bi-shop"></i>
                <span>Unit Usaha</span>
            </a>
            <a href="<?= BASE_URL ?>/frontend/views/admin/stok.php" class="nav-link <?= ($activePage === 'stok') ? 'active' : '' ?>">
                <i class="bi bi-clipboard2-data-fill"></i>
                <span>Stok & Opname</span>
            </a>
            <a href="<?= BASE_URL ?>/frontend/views/admin/pengadaan.php" class="nav-link <?= ($activePage === 'pengadaan') ? 'active' : '' ?>">
                <i class="bi bi-truck"></i>
                <span>Pengadaan & Supplier</span>
            </a>

            <div class="menu-header">Penjualan & Pesanan</div>
            <a href="<?= BASE_URL ?>/frontend/views/admin/transaksi.php" class="nav-link <?= ($activePage === 'transaksi') ? 'active' : '' ?>">
                <i class="bi bi-receipt-cutoff"></i>
                <span>Riwayat Transaksi</span>
            </a>
            <a href="<?= BASE_URL ?>/frontend/views/admin/transaksi.php?tab=pesanan" class="nav-link <?= ($activePage === 'pesanan_admin') ? 'active' : '' ?>">
                <i class="bi bi-bag-check-fill"></i>
                <span>Pesanan Mandiri</span>
            </a>
            <a href="<?= BASE_URL ?>/frontend/views/admin/promo.php" class="nav-link <?= ($activePage === 'promo') ? 'active' : '' ?>">
                <i class="bi bi-tag-fill"></i>
                <span>Diskon & Promo</span>
            </a>

            <div class="menu-header">Keuangan & SHU</div>
            <a href="<?= BASE_URL ?>/frontend/views/admin/keuangan.php" class="nav-link <?= ($activePage === 'keuangan') ? 'active' : '' ?>">
                <i class="bi bi-journal-bookmark-fill"></i>
                <span>Laporan Keuangan</span>
            </a>
            <a href="<?= BASE_URL ?>/frontend/views/admin/shu.php" class="nav-link <?= ($activePage === 'shu') ? 'active' : '' ?>">
                <i class="bi bi-pie-chart-fill"></i>
                <span>Perhitungan SHU</span>
            </a>

            <div class="menu-header">Informasi & RAT</div>
            <a href="<?= BASE_URL ?>/frontend/views/admin/pengumuman.php" class="nav-link <?= ($activePage === 'pengumuman') ? 'active' : '' ?>">
                <i class="bi bi-megaphone-fill"></i>
                <span>Pengumuman</span>
            </a>
            <a href="<?= BASE_URL ?>/frontend/views/admin/rat.php" class="nav-link <?= ($activePage === 'rat') ? 'active' : '' ?>">
                <i class="bi bi-calendar-event-fill"></i>
                <span>Agenda RAT</span>
            </a>
            <a href="<?= BASE_URL ?>/frontend/views/admin/ulasan.php" class="nav-link <?= ($activePage === 'ulasan') ? 'active' : '' ?>">
                <i class="bi bi-chat-heart-fill"></i>
                <span>Ulasan & Pengaduan</span>
            </a>

            <div class="menu-header">Sistem & Keamanan</div>
            <a href="<?= BASE_URL ?>/frontend/views/admin/pengguna.php" class="nav-link <?= ($activePage === 'pengguna') ? 'active' : '' ?>">
                <i class="bi bi-person-badge-fill"></i>
                <span>Pengguna & Akses</span>
            </a>
            <a href="<?= BASE_URL ?>/frontend/views/admin/konsistensi.php" class="nav-link <?= ($activePage === 'konsistensi') ? 'active' : '' ?>">
                <i class="bi bi-check2-all"></i>
                <span>Cek Konsistensi</span>
            </a>
            <a href="<?= BASE_URL ?>/frontend/views/admin/audit.php" class="nav-link <?= ($activePage === 'audit') ? 'active' : '' ?>">
                <i class="bi bi-shield-lock-fill"></i>
                <span>Audit & Log</span>
            </a>
            <a href="<?= BASE_URL ?>/frontend/views/admin/pengaturan.php" class="nav-link <?= ($activePage === 'pengaturan') ? 'active' : '' ?>">
                <i class="bi bi-gear-fill"></i>
                <span>Pengaturan Sistem</span>
            </a>
        </div>
    </aside>

    <!-- KONTEN UTAMA DENGAN TOPBAR -->
    <div class="admin-content">
        <!-- TOPBAR -->
        <header class="admin-topbar gap-2">
            <div class="d-flex align-items-center min-w-0 flex-grow-1">
                <button type="button" class="btn btn-outline-secondary btn-sm d-lg-none me-3 flex-shrink-0" id="sidebarToggleBtn" aria-label="Toggle Sidebar">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <span class="fw-semibold text-truncate d-none d-sm-inline">
                    <?= htmlspecialchars($pageTitle ?? 'Panel Admin') ?>
                </span>
            </div>

            <div class="d-flex align-items-center gap-2">
                <!-- Toggle Mode Gelap / Terang -->
                <button type="button" class="btn btn-outline-secondary btn-sm theme-toggle-btn d-inline-flex align-items-center justify-content-center" style="width: 36px; height: 36px; padding: 0;" title="Ganti Mode Gelap/Terang" aria-label="Ganti Mode Gelap/Terang">
                    <i class="bi bi-moon-fill theme-toggle-icon"></i>
                </button>

                <!-- Profile Dropdown -->
                <div class="dropdown">
                    <button class="btn btn-outline-secondary btn-sm dropdown-toggle d-flex align-items-center gap-2 px-3 py-1" style="height: 36px;" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-person-circle fs-6 text-muted"></i>
                        <span class="fw-medium text-truncate" style="max-width: 120px;"><?= htmlspecialchars($currentUser['username'] ?? 'User') ?></span>
                        <span class="badge badge-soft-primary d-none d-md-inline">Admin</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end mt-2">
                        <li class="dropdown-header">
                            <strong><?= htmlspecialchars($currentUser['username'] ?? 'User') ?></strong>
                            <div class="text-muted small"><?= htmlspecialchars($currentUser['email'] ?? '') ?></div>
                            <div class="mt-1">
                                <span class="badge badge-soft-primary">Administrator</span>
                            </div>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item" href="<?= BASE_URL ?>/frontend/views/auth/ganti_password.php">
                                <i class="bi bi-key me-2 text-muted"></i> Ubah Password
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item text-danger" href="<?= BASE_URL ?>/frontend/views/auth/logout.php">
                                <i class="bi bi-box-arrow-right me-2"></i> Keluar Sistem
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- CONTAINER KONTEN -->
        <main class="p-4 p-lg-5 flex-grow-1">
            <?= render_flash() ?>

