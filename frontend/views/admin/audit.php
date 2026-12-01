<?php
/**
 * View Panel Audit Trail & Log Aktivitas (Admin)
 * Proyek: KOPMA Multi-Unit Layanan (UKM Kopma Mandiri Polinela)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/backend/config/app.php';
require_once APP_PATH . '/middleware/auth_middleware.php';
require_once APP_PATH . '/models/SistemModel.php';

require_admin();

$sistemModel = new SistemModel();
$modulFilter = $_GET['modul'] ?? '';
$logs = $sistemModel->getAuditLogs(60, $modulFilter);

$pageTitle = 'Audit Trail & Log Aktivitas';
$activePage = 'audit';

include dirname(__DIR__) . '/layouts/header.php';
include dirname(__DIR__) . '/layouts/sidebar_admin.php';
?>

<div class="container-fluid px-3 px-md-4 py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">
                <i class="bi bi-shield-lock-fill text-primary me-2"></i>Audit Trail & Rekam Jejak Sistem
            </h4>
            <p class="text-muted small mb-0">Catatan riwayat aktivitas pengguna, perubahan data sebelum dan sesudah (JSON diff).</p>
        </div>
        <form method="GET" class="d-flex gap-2">
            <select aria-label="Modul" name="modul" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">-- Semua Modul --</option>
                <option value="auth" <?= $modulFilter === 'auth' ? 'selected' : '' ?>>Autentikasi (Login/Logout)</option>
                <option value="anggota" <?= $modulFilter === 'anggota' ? 'selected' : '' ?>>Keanggotaan</option>
                <option value="produk" <?= $modulFilter === 'produk' ? 'selected' : '' ?>>Produk & Inventaris</option>
                <option value="pos" <?= $modulFilter === 'pos' ? 'selected' : '' ?>>Kasir / POS</option>
                <option value="pengumuman" <?= $modulFilter === 'pengumuman' ? 'selected' : '' ?>>Pengumuman</option>
                <option value="pengaturan" <?= $modulFilter === 'pengaturan' ? 'selected' : '' ?>>Pengaturan</option>
            </select>
        </form>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle table-sm mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 140px;">Waktu & IP</th>
                            <th style="width: 130px;">Pengguna</th>
                            <th style="width: 160px;">Aktivitas & Modul</th>
                            <th style="width: 120px;">ID Data</th>
                            <th>Detail Perubahan Data (JSON)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($logs)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">Belum ada riwayat audit log.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td>
                                        <div class="small fw-semibold"><?= htmlspecialchars($log['created_at']) ?></div>
                                        <div class="font-monospace text-muted" style="font-size: 0.72rem;"><?= htmlspecialchars($log['ip_address'] ?? '127.0.0.1') ?></div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border font-monospace">
                                            <?= htmlspecialchars($log['username'] ?? 'Sistem') ?>
                                        </span>
                                        <div class="text-muted" style="font-size: 0.7rem;"><?= ucfirst($log['role'] ?? 'system') ?></div>
                                    </td>
                                    <td>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                            <?= htmlspecialchars($log['tipe_aktivitas']) ?>
                                        </span>
                                        <div class="small text-muted font-monospace"><?= htmlspecialchars($log['modul']) ?></div>
                                    </td>
                                    <td class="font-monospace small text-secondary">
                                        <?= htmlspecialchars($log['data_id'] ?? '-') ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($log['data_sesudah'])): ?>
                                            <details>
                                                <summary class="small text-primary cursor-pointer">Lihat Data (JSON)</summary>
                                                <pre class="bg-light p-2 rounded mt-1 border small font-monospace mb-0" style="max-height: 140px; overflow-y: auto; font-size: 0.75rem;"><?= htmlspecialchars(json_encode(json_decode($log['data_sesudah']), JSON_PRETTY_PRINT)) ?></pre>
                                            </details>
                                        <?php else: ?>
                                            <span class="text-muted small">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
include dirname(__DIR__) . '/layouts/footer.php';
?>
