<?php
/**
 * Kartu Tanda Anggota (KTA) Digital dengan QR Code Asli
 * Proyek: KOPMA Multi-Unit Layanan
 */

require_once dirname(__DIR__, 3) . '/backend/config/app.php';
require_once APP_PATH . '/models/AnggotaModel.php';
require_once APP_PATH . '/helpers/qrcode_helper.php';

require_anggota();

$pageTitle = 'Kartu Anggota Digital (KTA)';
$activePage = 'kta';
$currentUser = auth_user();
$anggota = $currentUser['anggota'] ?? [];
$anggotaId = (int)($anggota['id'] ?? 0);

$anggotaModel = new AnggotaModel();
$profile = $anggotaModel->getMemberById($anggotaId);

// URL Publik untuk verifikasi saat QR di-scan
$verifyUrl = BASE_URL . '/verifikasi_kta.php?no=' . urlencode($profile['nomor_anggota']);
$qrDataUri = generate_qr_data_uri($verifyUrl);

require_once VIEWS_PATH . '/layouts/header.php';
require_once VIEWS_PATH . '/layouts/navbar_anggota.php';
?>

<style>
/* -------------------------------------------------------------
 * CSS Kartu Anggota Digital KOPMA (Ukuran Standar ID Card)
 * ----------------------------------------------------------- */
.kta-container {
    max-width: 860px;
    margin: 0 auto;
}

.id-card {
    width: 100%;
    max-width: 380px;
    min-height: 235px;
    border-radius: 14px;
    box-shadow: 0 10px 25px rgba(15, 42, 74, 0.15);
    position: relative;
    overflow: hidden;
    background: #ffffff;
    border: 1px solid rgba(15, 42, 74, 0.12);
    display: flex;
    flex-direction: column;
}

@media (max-width: 420px) {
    .id-card-front .kta-photo {
        width: 68px;
        height: 90px;
    }
    .id-card-front .kta-body {
        gap: 10px;
        padding: 10px 12px;
    }
    .id-card-back .qr-box {
        width: 78px;
        height: 78px;
    }
}

/* SISI DEPAN */
.id-card-front {
    background: linear-gradient(135deg, #0b132b 0%, #1c2541 60%, #0b132b 100%);
    color: #ffffff;
    border: 1px solid rgba(197, 155, 39, 0.35);
}

.id-card-front .kta-header {
    padding: 12px 16px 8px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-bottom: 1px solid rgba(255, 255, 255, 0.12);
}

.id-card-front .kta-body {
    padding: 12px 16px;
    display: flex;
    gap: 14px;
    flex-grow: 1;
}

.id-card-front .kta-photo {
    width: 84px;
    height: 110px;
    border-radius: 8px;
    border: 2px solid #ffffff;
    background: #e9ecef;
    object-fit: cover;
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
}

.id-card-front .kta-info {
    flex-grow: 1;
    min-width: 0;
}

.id-card-front .kta-info .member-name {
    font-size: 0.96rem;
    font-weight: 700;
    line-height: 1.2;
    margin-bottom: 2px;
    color: #ffffff;
}

.id-card-front .kta-info .member-nim {
    font-size: 0.82rem;
    color: #c59b27;
    font-family: monospace;
    font-weight: 600;
}

.id-card-front .kta-info .member-prodi {
    font-size: 0.72rem;
    color: rgba(255, 255, 255, 0.85);
    margin-top: 4px;
    line-height: 1.2;
}

.id-card-front .kta-footer {
    padding: 6px 16px;
    background: rgba(0, 0, 0, 0.25);
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    font-size: 0.72rem;
    color: rgba(255, 255, 255, 0.75);
}

/* SISI BELAKANG */
.id-card-back {
    background: #ffffff;
    color: #333333;
    padding: 14px 16px;
    border: 1px solid #e2e8f0;
}

.id-card-back .back-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 2px solid #0b132b;
    padding-bottom: 6px;
    margin-bottom: 8px;
}

.id-card-back .qr-box {
    width: 95px;
    height: 95px;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    padding: 4px;
    background: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
}

.id-card-back .qr-box img,
.id-card-back .qr-box svg {
    width: 100%;
    height: 100%;
}

.id-card-back .rules-text {
    font-size: 0.65rem;
    color: #666666;
    line-height: 1.3;
}

/* GAYA CETAK */
@media print {
    body * {
        visibility: hidden;
    }
    .print-area, .print-area * {
        visibility: visible;
    }
    .print-area {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        display: flex !important;
        justify-content: center;
        gap: 20px;
    }
    .no-print {
        display: none !important;
    }
}
</style>

<div class="kta-container py-3">
    <!-- BANNER ATAS -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2 no-print">
        <div>
            <h3 class="fw-bold mb-1">Kartu Anggota Digital (KTA)</h3>
            <p class="text-muted mb-0">Tunjukkan kartu ini saat berbelanja di kasir KOPMA untuk mendapatkan harga khusus anggota.</p>
        </div>
        <button type="button" class="btn btn-primary px-4 shadow-sm" onclick="window.print()">
            <i class="bi bi-printer-fill me-1"></i> Cetak Kartu KTA
        </button>
    </div>

    <!-- AREA KARTU IDENTITAS DUA SISI -->
    <div class="row g-4 justify-content-center print-area mb-4">
        <!-- 1. SISI DEPAN -->
        <div class="col-12 col-sm-auto d-flex flex-column align-items-center">
            <div class="text-muted small fw-semibold mb-2 no-print text-center">
                <i class="bi bi-front me-1"></i> Sisi Depan (Identitas)
            </div>
            <div class="id-card id-card-front shadow">
                <!-- Header KTA -->
                <div class="kta-header">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-wallet2 fs-4 text-warning me-2"></i>
                        <div>
                            <span class="d-block fw-bold" style="font-size: 0.85rem; letter-spacing: 0.05em;"><?= APP_NAME ?></span>
                            <span style="font-size: 0.65rem; opacity: 0.8;">Kartu Tanda Anggota Digital</span>
                        </div>
                    </div>
                    <span class="badge bg-success" style="font-size: 0.68rem;">AKTIF</span>
                </div>

                <!-- Body KTA -->
                <div class="kta-body">
                    <!-- Foto Anggota -->
                    <?php if (!empty($profile['foto'])): ?>
                        <img src="<?= htmlspecialchars(get_upload_url($profile['foto'])) ?>" class="kta-photo" alt="Foto KTA">
                    <?php else: ?>
                        <div class="kta-photo d-flex align-items-center justify-content-center text-primary fw-bold fs-2">
                            <?= strtoupper(substr($profile['nama_lengkap'], 0, 1)) ?>
                        </div>
                    <?php endif; ?>

                    <!-- Info Biodata -->
                    <div class="kta-info">
                        <div class="member-name text-truncate"><?= htmlspecialchars($profile['nama_lengkap']) ?></div>
                        <div class="member-nim">NIM: <?= htmlspecialchars($profile['nim']) ?></div>
                        <div class="member-prodi">
                            <div><?= htmlspecialchars($profile['jurusan']) ?></div>
                            <div class="text-white-50"><?= htmlspecialchars($profile['program_studi']) ?></div>
                        </div>
                        <div class="mt-2 text-warning font-monospace fw-bold" style="font-size: 0.8rem;">
                            <?= htmlspecialchars($profile['nomor_anggota']) ?>
                        </div>
                    </div>
                </div>

                <!-- Footer KTA -->
                <div class="kta-footer">
                    <span>Bergabung: <?= date('d/m/Y', strtotime($profile['tanggal_bergabung'])) ?></span>
                    <span>Koperasi Mahasiswa Terpadu</span>
                </div>
            </div>
        </div>

        <!-- 2. SISI BELAKANG -->
        <div class="col-12 col-sm-auto d-flex flex-column align-items-center">
            <div class="text-muted small fw-semibold mb-2 no-print text-center">
                <i class="bi bi-back me-1"></i> Sisi Belakang (QR Verifikasi)
            </div>
            <div class="id-card id-card-back kta-surface-keep shadow">
                <!-- Header Belakang -->
                <div class="back-header">
                    <span class="fw-bold" style="font-size: 0.78rem; color: #0b132b;">VERIFIKASI KEANGGOTAAN</span>
                    <i class="bi bi-shield-check text-success fs-5"></i>
                </div>

                <!-- Konten Belakang -->
                <div class="d-flex gap-3 align-items-center flex-grow-1">
                    <!-- Box QR Code Asli -->
                    <div class="qr-box shadow-sm">
                        <img src="<?= $qrDataUri ?>" alt="QR Code Verifikasi" class="img-fluid">
                    </div>

                    <!-- Ketentuan KTA -->
                    <div class="rules-text flex-grow-1">
                        <p class="mb-1 fw-bold text-dark kta-surface-keep" style="font-size: 0.68rem;">Ketentuan Pemilik Kartu:</p>
                        <ol class="ps-3 mb-0" style="padding-left: 14px;">
                            <li>Kartu ini adalah tanda bukti sah keanggotaan KOPMA.</li>
                            <li>Gunakan QR Code di samping untuk verifikasi status kasir.</li>
                            <li>Dilarang meminjamkan KTA kepada pihak lain.</li>
                            <li>Hak atas SHU melekat sah pada pemilik KTA ini.</li>
                        </ol>
                    </div>
                </div>

                <!-- Footer Belakang -->
                <div class="border-top pt-1 mt-auto d-flex justify-content-between align-items-center" style="font-size: 0.65rem; color: #888;">
                    <span>Scan QR untuk validasi online</span>
                    <span class="font-monospace text-primary fw-bold"><?= htmlspecialchars($profile['nomor_anggota']) ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- INFORMASI VERIFIKASI LANGSUNG -->
    <div class="card shadow-sm border-0 no-print">
        <div class="card-body p-4 text-center">
            <h6 class="fw-bold text-primary mb-2">
                <i class="bi bi-qr-code me-1"></i> Tautan Verifikasi Publik Keanggotaan
            </h6>
            <p class="text-muted small mb-3">
                Saat QR Code di atas dipindai melalui kamera smartphone atau pemindai kasir, sistem akan membuka tautan verifikasi resmi berikut:
            </p>
            <div class="d-inline-flex align-items-center gap-2 p-2 px-3 rounded bg-body-tertiary border font-monospace small">
                <a href="<?= $verifyUrl ?>" target="_blank" class="text-decoration-none fw-semibold">
                    <?= $verifyUrl ?> <i class="bi bi-box-arrow-up-right ms-1"></i>
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once VIEWS_PATH . '/layouts/footer.php'; ?>

