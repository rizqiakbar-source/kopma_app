<?php
if (!defined('BASE_URL')) {
    require_once dirname(__DIR__, 3) . '/backend/config/app.php';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 - Akses Ditolak | <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8fafc;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
        }
        .error-card {
            max-width: 500px;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            text-align: center;
            padding: 2.5rem;
            background: #ffffff;
        }
        .error-icon {
            font-size: 4rem;
            color: #dc2626;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="error-card">
                    <div class="error-icon">
                        <i class="bi bi-shield-lock-fill"></i>
                    </div>
                    <h1 class="h3 fw-semibold text-body mb-2">403 - Akses Ditolak</h1>
                    <p class="text-muted mb-4">
                        Maaf, akun Anda tidak memiliki hak akses atau izin yang sah untuk membuka halaman ini. Insiden akses ini telah dicatat demi keamanan sistem.
                    </p>
                    <div class="d-flex justify-content-center gap-2">
                        <?php if (is_admin()): ?>
                            <a href="<?= BASE_URL ?>/frontend/views/admin/dashboard.php" class="btn btn-primary px-4">
                                <i class="bi bi-speedometer2 me-1"></i> Dashboard Admin
                            </a>
                        <?php elseif (is_anggota()): ?>
                            <a href="<?= BASE_URL ?>/frontend/views/anggota/dashboard.php" class="btn btn-success px-4">
                                <i class="bi bi-house-door me-1"></i> Dashboard Anggota
                            </a>
                        <?php else: ?>
                            <a href="<?= BASE_URL ?>/frontend/views/auth/login.php" class="btn btn-secondary px-4">
                                <i class="bi bi-box-arrow-in-right me-1"></i> Menuju Halaman Masuk
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

