<?php
/**
 * Halaman Verifikasi Publik Kartu Tanda Anggota (KTA) Digital
 * Proyek: KOPMA Multi-Unit Layanan
 * 
 * Halaman ini dapat diakses secara publik (tanpa login) saat QR Code pada KTA di-scan
 * untuk memverifikasi keaslian dan status keanggotaan koperasi.
 */

declare(strict_types=1);

require_once __DIR__ . '/backend/config/app.php';
require_once APP_PATH . '/models/AnggotaModel.php';

$nomorAnggota = trim($_GET['no'] ?? '');
$anggota = null;
$error = null;

if (!empty($nomorAnggota)) {
    try {
        $anggotaModel = new AnggotaModel();
        $anggota = $anggotaModel->getMemberByNomor($nomorAnggota);
        if (!$anggota) {
            $error = "Nomor anggota '{$nomorAnggota}' tidak ditemukan dalam pangkalan data resmi KOPMA.";
        }
    } catch (\Throwable $e) {
        $error = "Terjadi gangguan saat memverifikasi data: " . $e->getMessage();
    }
} else {
    $error = "Parameter nomor anggota tidak disertakan. Silakan scan ulang kode QR pada KTA.";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Keanggotaan KTA - <?= htmlspecialchars(APP_NAME) ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-navy: #0f2a4a;
            --primary-accent: #198754;
            --bg-body: #f4f7f6;
        }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--bg-body);
            color: #2b3035;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 24px 12px;
        }
        .verify-card {
            max-width: 500px;
            margin: 0 auto;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 15px 35px rgba(15, 42, 74, 0.12);
            border: none;
            background: #ffffff;
        }
        .verify-header {
            background: linear-gradient(135deg, #0f2a4a 0%, #1a4a75 100%);
            color: #ffffff;
            padding: 24px;
            text-align: center;
            position: relative;
        }
        .verify-header .seal-icon {
            font-size: 3rem;
            color: #ffc107;
            margin-bottom: 8px;
        }
        .status-badge-container {
            margin-top: -24px;
            display: flex;
            justify-content: center;
        }
        .member-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #ffffff;
            box-shadow: 0 4px 10px rgba(0,0,0,0.15);
            background: #e9ecef;
        }
        .watermark-seal {
            border: 2px dashed #198754;
            background-color: rgba(25, 135, 84, 0.04);
            border-radius: 12px;
            padding: 12px;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="card verify-card">
        <!-- Header -->
        <div class="verify-header">
            <i class="bi bi-patch-check-fill seal-icon"></i>
            <h5 class="fw-bold mb-1">Koperasi Mahasiswa (KOPMA)</h5>
            <p class="small text-white-50 mb-0">Sistem Verifikasi Kartu Tanda Anggota Digital</p>
        </div>

        <div class="card-body p-4 pt-3">
            <?php if ($anggota): ?>
                <!-- Status Keanggotaan -->
                <div class="text-center mb-3">
                    <?php if ($anggota['status_keanggotaan'] === 'aktif'): ?>
                        <span class="badge bg-success-subtle text-success border border-success px-3 py-2 rounded-pill fs-6 fw-semibold">
                            <i class="bi bi-check-circle-fill me-1"></i> Keanggotaan Aktif & Terverifikasi
                        </span>
                    <?php elseif ($anggota['status_keanggotaan'] === 'nonaktif'): ?>
                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning px-3 py-2 rounded-pill fs-6 fw-semibold">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i> Keanggotaan Nonaktif
                        </span>
                    <?php else: ?>
                        <span class="badge bg-danger-subtle text-danger border border-danger px-3 py-2 rounded-pill fs-6 fw-semibold">
                            <i class="bi bi-x-circle-fill me-1"></i> Anggota Sudah Keluar
                        </span>
                    <?php endif; ?>
                </div>

                <!-- Foto & Identitas -->
                <div class="text-center mb-4">
                    <?php if (!empty($anggota['foto']) && file_exists(ROOT_PATH . '/' . $anggota['foto'])): ?>
                        <img src="<?= BASE_URL . '/' . htmlspecialchars($anggota['foto']) ?>" alt="Foto" class="member-avatar mb-2">
                    <?php else: ?>
                        <div class="member-avatar d-inline-flex align-items-center justify-content-center mb-2 mx-auto text-primary">
                            <i class="bi bi-person-fill fs-1"></i>
                        </div>
                    <?php endif; ?>
                    <h5 class="fw-bold mb-0 text-navy"><?= htmlspecialchars($anggota['nama_lengkap']) ?></h5>
                    <div class="text-muted small">NIM: <span class="fw-semibold text-dark"><?= htmlspecialchars($anggota['nim']) ?></span></div>
                </div>

                <!-- Detail Profil Resmi -->
                <div class="bg-light rounded-3 p-3 mb-3 border">
                    <div class="row g-2 small">
                        <div class="col-5 text-muted">Nomor Anggota</div>
                        <div class="col-7 fw-bold font-monospace text-primary text-end"><?= htmlspecialchars($anggota['nomor_anggota']) ?></div>

                        <div class="col-5 text-muted">Jurusan / Prodi</div>
                        <div class="col-7 text-dark text-end">
                            <?= htmlspecialchars($anggota['jurusan'] ?: '-') ?> / <?= htmlspecialchars($anggota['program_studi'] ?: '-') ?>
                        </div>

                        <div class="col-5 text-muted">Tanggal Gabung</div>
                        <div class="col-7 text-dark text-end"><?= format_tanggal($anggota['tanggal_bergabung']) ?></div>

                        <div class="col-5 text-muted">Status Akun Login</div>
                        <div class="col-7 text-end">
                            <span class="badge bg-<?= $anggota['user_status'] === 'aktif' ? 'success' : 'secondary' ?>">
                                <?= ucfirst($anggota['user_status']) ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Watermark Keaslian Dokumen -->
                <div class="watermark-seal text-center mb-4">
                    <div class="d-flex align-items-center justify-content-center text-success mb-1">
                        <i class="bi bi-shield-lock-fill me-2 fs-5"></i>
                        <span class="fw-bold small">DOKUMEN RESMI KOPMA</span>
                    </div>
                    <div class="text-muted" style="font-size: 0.75rem;">
                        Data diverifikasi langsung dari server basis data KOPMA pada:<br>
                        <strong><?= date('d/m/Y H:i:s') ?> WIB</strong>
                    </div>
                </div>

            <?php else: ?>
                <!-- Not Found Alert -->
                <div class="text-center py-4">
                    <div class="text-danger mb-3">
                        <i class="bi bi-shield-x" style="font-size: 4rem;"></i>
                    </div>
                    <h5 class="fw-bold text-danger mb-2">Verifikasi Gagal</h5>
                    <p class="text-muted small mb-4">
                        <?= htmlspecialchars($error ?? 'Data kartu anggota tidak valid atau tidak ditemukan.') ?>
                    </p>
                    <div class="alert alert-warning small text-start mb-0">
                        <i class="bi bi-info-circle me-1"></i> Pastikan QR Code yang Anda scan berasal dari Kartu Tanda Anggota resmi KOPMA yang diterbitkan oleh pengurus aktif.
                    </div>
                </div>
            <?php endif; ?>

            <!-- Footer Action -->
            <div class="d-grid gap-2 mt-3">
                <a href="<?= BASE_URL ?>/index.php" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-house-door me-1"></i> Ke Halaman Utama KOPMA
                </a>
            </div>
        </div>
        
        <div class="card-footer bg-light text-center py-2 border-top">
            <small class="text-muted" style="font-size: 0.72rem;">
                &copy; <?= date('Y') ?> Koperasi Mahasiswa &bull; Integritas & Kemandirian
            </small>
        </div>
    </div>
</div>

</body>
</html>
