<?php
/**
 * Layout Header Global
 * Proyek: KOPMA Multi-Unit Layanan
 */
if (!defined('BASE_URL')) {
    require_once dirname(__DIR__, 3) . '/backend/config/app.php';
}

$pageTitle = $pageTitle ?? APP_NAME;
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> | <?= APP_NAME ?></title>
    
    <!-- CSRF Token Meta untuk Request AJAX / JS -->
    <?= csrf_meta() ?>

    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    
    <!-- SweetAlert2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.10.8/dist/sweetalert2.min.css" rel="stylesheet">
    
    <!-- Stylesheet Kustom KOPMA (dengan cache-busting) -->
    <?php $appCssVer = @filemtime(ASSETS_PATH . '/css/app.css') ?: time(); ?>
    <link href="<?= ASSETS_URL ?>/css/app.css?v=<?= $appCssVer ?>" rel="stylesheet">
</head>
<body>

