/**
 * Script Interaktif KOPMA Terpadu
 * Konstanta tema & utilitas UI global (SaaS Monochromatic Zinc + Indigo Accent)
 */

const KOPMA_THEME = Object.freeze({
    STORAGE_KEY: 'kopma_theme',
    ACCENT: '#0b132b',
    ACCENT_FILL: 'rgba(11, 19, 43, 0.08)',
    CHART_PALETTE: ['#0b132b', '#047857', '#c59b27', '#475569'],
    DOUGHNUT_PALETTE: ['#0b132b', '#047857'],
    PRIMARY_INK: '#0b132b',
    DANGER: '#dc2626',
    MUTED: '#64748b',
    TOAST_MS: 2600,
    FLASH_MS: 4000
});

document.addEventListener('DOMContentLoaded', function () {
    // 1. Inisialisasi Mode Gelap / Terang (Dark Mode)
    initTheme();

    // 2. Inisialisasi SweetAlert2 untuk Flash Messages
    initFlashAlerts();

    // 3. Inisialisasi Toggle Sidebar Mobile untuk Admin
    initSidebarToggle();

    // 4. Inisialisasi Konfirmasi Form Hapus/Aksi Sensitif
    initConfirmForms();

    // 5. Inisialisasi Skeleton Loader untuk Form Filter & Navigasi
    initSkeletonLoaders();
});

/**
 * Pengaturan Tema Dark / Light
 */
function initTheme() {
    const savedTheme = localStorage.getItem(KOPMA_THEME.STORAGE_KEY) || 'light';
    setTheme(savedTheme);

    const toggleBtns = document.querySelectorAll('.theme-toggle-btn');
    toggleBtns.forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            const currentTheme = document.documentElement.getAttribute('data-bs-theme') || 'light';
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            setTheme(newTheme);
        });
    });
}

function setTheme(theme) {
    document.documentElement.setAttribute('data-bs-theme', theme);
    localStorage.setItem(KOPMA_THEME.STORAGE_KEY, theme);

    // Update icon toggle
    const icons = document.querySelectorAll('.theme-toggle-icon');
    icons.forEach(icon => {
        if (theme === 'dark') {
            icon.classList.remove('bi-moon-fill');
            icon.classList.add('bi-sun-fill');
        } else {
            icon.classList.remove('bi-sun-fill');
            icon.classList.add('bi-moon-fill');
        }
    });
}

/**
 * Tampilkan notifikasi SweetAlert2 otomatis jika terdapat flash message
 */
function initFlashAlerts() {
    if (typeof Swal === 'undefined') return;

    const flashItems = document.querySelectorAll('[data-flash-type]');
    flashItems.forEach(el => {
        const type = el.getAttribute('data-flash-type');
        const msg = el.getAttribute('data-flash-msg');

        const swalIcon = (type === 'danger') ? 'error' : (type === 'warning' ? 'warning' : 'success');

        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: swalIcon,
            title: msg,
            showConfirmButton: false,
            timer: KOPMA_THEME.FLASH_MS,
            timerProgressBar: true
        });
    });
}

/**
 * Toggle Sidebar Admin pada Layar Mobile
 */
function initSidebarToggle() {
    const toggleBtn = document.getElementById('sidebarToggleBtn');
    const sidebar = document.querySelector('.admin-sidebar');
    const backdrop = document.querySelector('.sidebar-backdrop');
    if (!sidebar) return;

    const closeSidebar = () => {
        sidebar.classList.remove('show');
        if (backdrop) backdrop.classList.remove('show');
        document.body.classList.remove('sidebar-open');
    };

    if (toggleBtn) {
        toggleBtn.addEventListener('click', function () {
            const isOpen = sidebar.classList.toggle('show');
            if (backdrop) backdrop.classList.toggle('show', isOpen);
            document.body.classList.toggle('sidebar-open', isOpen);
        });
    }

    if (backdrop) {
        backdrop.addEventListener('click', closeSidebar);
    }

    window.addEventListener('resize', function () {
        if (window.innerWidth >= 992) {
            closeSidebar();
        }
    });

    // Isolasi scroll mouse wheel agar tidak ikut menggulung konten utama di luar sidebar
    sidebar.addEventListener('wheel', function (e) {
        const menu = sidebar.querySelector('.sidebar-menu');
        if (menu) {
            menu.scrollTop += e.deltaY;
        }
        e.preventDefault();
    }, { passive: false });
}

/**
 * Dialog Konfirmasi Aksi Sensitif (SweetAlert2)
 */
function konfirmasiAksi(options) {
    if (typeof Swal === 'undefined') {
        return confirm(options.title || 'Apakah Anda yakin?');
    }

    Swal.fire({
        title: options.title || 'Konfirmasi',
        text: options.text || 'Tindakan ini tidak dapat dibatalkan.',
        icon: options.icon || 'warning',
        showCancelButton: true,
        confirmButtonColor: options.confirmColor || KOPMA_THEME.PRIMARY_INK,
        cancelButtonColor: KOPMA_THEME.MUTED,
        confirmButtonText: options.confirmText || 'Ya, Lanjutkan',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed && typeof options.onConfirm === 'function') {
            options.onConfirm();
        }
    });
}

/**
 * Listener global untuk form dengan class .js-confirm-submit
 */
function initConfirmForms() {
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!form || !form.classList || !form.classList.contains('js-confirm-submit')) return;
        if (form.dataset.confirmed === '1') return;

        e.preventDefault();
        konfirmasiAksi({
            title: form.dataset.confirmTitle || 'Konfirmasi Aksi',
            text: form.dataset.confirmText || 'Tindakan ini tidak dapat dibatalkan.',
            icon: form.dataset.confirmIcon || 'warning',
            confirmColor: KOPMA_THEME.DANGER,
            confirmText: form.dataset.confirmBtn || 'Ya, Hapus',
            onConfirm: function () {
                form.dataset.confirmed = '1';
                form.submit();
            }
        });
    });
}

/**
 * Tampilkan notifikasi toast non-blocking (SweetAlert2)
 */
function tampilToast(icon, title) {
    if (typeof Swal === 'undefined') {
        return;
    }
    Swal.fire({
        toast: true,
        position: 'top-end',
        icon: icon || 'success',
        title: title,
        showConfirmButton: false,
        timer: KOPMA_THEME.TOAST_MS,
        timerProgressBar: true
    });
}

/**
 * Escape karakter HTML untuk mencegah DOM XSS saat merender string ke innerHTML
 */
function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

/**
 * Tampilkan skeleton loader otomatis saat form filter atau navigasi daftar dijalankan
 */
function initSkeletonLoaders() {
    const activateSkeleton = function (targetSelector, hideSelector) {
        const skel = targetSelector ? document.querySelector(targetSelector) : null;
        const hideEl = hideSelector ? document.querySelector(hideSelector) : null;
        if (hideEl) hideEl.classList.add('d-none');
        if (skel) skel.classList.remove('d-none');
    };

    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (form.matches('[data-skeleton-target]')) {
            activateSkeleton(form.dataset.skeletonTarget, form.dataset.skeletonHide);
        }
    });

    document.addEventListener('change', function (e) {
        const select = e.target.closest('select[onchange*="form.submit"]');
        if (!select || !select.form) return;
        if (select.form.matches('[data-skeleton-target]')) {
            activateSkeleton(select.form.dataset.skeletonTarget, select.form.dataset.skeletonHide);
        }
    });

    document.addEventListener('click', function (e) {
        const link = e.target.closest('a[data-skeleton-target]');
        if (!link) return;
        activateSkeleton(link.dataset.skeletonTarget, link.dataset.skeletonHide);
    });
}

/**
 * Tandai host grafik Chart.js telah siap sehingga skeleton overlay memudar
 */
function markChartReady(canvasId) {
    const canvas = document.getElementById(canvasId);
    const host = canvas ? canvas.closest('.chart-host') : null;
    if (host) {
        host.classList.add('is-ready');
    }
}

/**
 * Formatter sumbu Y Rupiah ringkas untuk Chart.js
 */
function formatChartAxisRupiah(val) {
    const num = Number(val) || 0;
    return 'Rp ' + (num >= 1000 ? (num / 1000) + 'k' : num);
}

/**
 * Helper terpusat inisialisasi Chart.js (Line / Bar / Doughnut) dengan fallback aman
 */
function initKopmaChart(canvasId, config) {
    const canvas = document.getElementById(canvasId);
    if (!canvas || typeof Chart === 'undefined') {
        return null;
    }
    const ctx = canvas.getContext('2d');
    if (!ctx) {
        return null;
    }
    const instance = new Chart(ctx, config);
    markChartReady(canvasId);
    return instance;
}

/**
 * Format angka ke mata uang Rupiah di JavaScript
 */
function formatRupiah(angka, withPrefix = true) {
    const number_string = Math.round(angka).toString();
    const sisa = number_string.length % 3;
    let rupiah = number_string.substr(0, sisa);
    const ribuan = number_string.substr(sisa).match(/\d{3}/g);

    if (ribuan) {
        const separator = sisa ? '.' : '';
        rupiah += separator + ribuan.join('.');
    }

    return withPrefix ? 'Rp ' + rupiah : rupiah;
}

