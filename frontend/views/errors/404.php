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
    <title>404 - Halaman Tidak Ditemukan | <?= APP_NAME ?></title>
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
            color: #4f46e5;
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
                        <i class="bi bi-question-circle-fill"></i>
                    </div>
                    <h1 class="h3 fw-semibold text-body mb-2">404 - Halaman Tidak Ditemukan</h1>
                    <p class="text-muted mb-4">
                        Halaman atau berkas yang Anda tuju tidak tersedia atau telah dipindahkan ke tautan lain.
                    </p>
                    <a href="<?= BASE_URL ?>" class="btn btn-primary px-4">
                        <i class="bi bi-arrow-left me-1"></i> Kembali ke Beranda
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

