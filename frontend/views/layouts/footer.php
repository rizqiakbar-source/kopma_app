<?php
/**
 * Layout Footer Global
 * Proyek: KOPMA Multi-Unit Layanan
 */
$isAdminLayout = is_admin();
?>
        </main>
        
        <!-- FOOTER INFO -->
        <footer class="mt-auto py-3 border-top bg-body text-center text-muted small">
            <div class="container-fluid">
                <span>&copy; <?= date('Y') ?> <strong><?= APP_NAME ?></strong>. <?= APP_TAGLINE ?>.</span>
            </div>
        </footer>

    <?php if ($isAdminLayout): ?>
        </div> <!-- penutup .admin-content -->
    </div> <!-- penutup .admin-wrapper -->
    <?php endif; ?>

    <!-- Bootstrap 5.3 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.10.8/dist/sweetalert2.all.min.js"></script>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>

    <!-- Script Kustom KOPMA (dengan cache-busting) -->
    <?php $appJsVer = @filemtime(ASSETS_PATH . '/js/app.js') ?: time(); ?>
    <script src="<?= ASSETS_URL ?>/js/app.js?v=<?= $appJsVer ?>"></script>
</body>
</html>

