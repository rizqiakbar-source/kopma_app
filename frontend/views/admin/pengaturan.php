<?php
/**
 * View Panel Pengaturan Sistem, Profil Koperasi, Backup & Restore, Impor CSV (Admin)
 * Proyek: KOPMA Multi-Unit Layanan (UKM Kopma Mandiri Polinela)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/backend/config/app.php';
require_once APP_PATH . '/middleware/auth_middleware.php';
require_once APP_PATH . '/models/SistemModel.php';

require_admin();

$currentUser = auth_user();
$sistemModel = new SistemModel();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify_post();
    $action = $_POST['action'] ?? '';

    if ($action === 'simpan_pengaturan') {
        $settings = $_POST['pengaturan'] ?? [];
        $res = $sistemModel->updatePengaturan($settings, (int)$currentUser['id']);
        set_flash($res['status'] ? 'success' : 'danger', $res['pesan']);
        header('Location: ' . BASE_URL . '/frontend/views/admin/pengaturan.php');
        exit;
    }

    if ($action === 'backup_db') {
        $filename = $sistemModel->backupDatabase();
        set_flash('success', "Database berhasil dicadangkan ke file: {$filename}");
        header('Location: ' . BASE_URL . '/frontend/views/admin/pengaturan.php');
        exit;
    }

    if ($action === 'impor_csv') {
        if (!empty($_FILES['file_csv']['tmp_name'])) {
            $res = $sistemModel->importAnggotaCsv($_FILES['file_csv']['tmp_name'], (int)$currentUser['id']);
            set_flash($res['status'] ? 'success' : 'danger', $res['pesan']);
        } else {
            set_flash('danger', 'Silakan pilih file CSV anggota yang valid.');
        }
        header('Location: ' . BASE_URL . '/frontend/views/admin/pengaturan.php');
        exit;
    }
}

$allPengaturan = $sistemModel->getAllPengaturan();
$lastBackup = $sistemModel->getLastBackupInfo();

// Group settings by category
$groupedSettings = [];
foreach ($allPengaturan as $p) {
    $groupedSettings[$p['kategori']][] = $p;
}

$pageTitle = 'Pengaturan Sistem & Backup';
$activePage = 'pengaturan';

include dirname(__DIR__) . '/layouts/header.php';
include dirname(__DIR__) . '/layouts/sidebar_admin.php';
?>

<div class="container-fluid px-3 px-md-4 py-4">
    <?php render_flash(); ?>

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">
                <i class="bi bi-gear-fill text-primary me-2"></i>Pengaturan Sistem & Pemeliharaan Basis Data
            </h4>
            <p class="text-muted small mb-0">Konfigurasi parameter operasional UKM KOPMA Mandiri Polinela, backup, dan migrasi.</p>
        </div>
    </div>

    <div class="row g-4">
        <!-- FORM PENGATURAN PROFIL & KEUANGAN -->
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-sliders text-primary me-1"></i> Parameter Koperasi & Kebijakan
                    </h6>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="simpan_pengaturan">

                        <?php foreach ($groupedSettings as $kat => $items): ?>
                            <div class="mb-4">
                                <h6 class="fw-bold text-uppercase small text-primary border-bottom pb-2 mb-3">
                                    Kategori: <?= htmlspecialchars($kat) ?>
                                </h6>
                                <div class="row g-3">
                                    <?php foreach ($items as $it): ?>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold">
                                                <?= htmlspecialchars($it['keterangan'] ?? $it['kunci']) ?>
                                            </label>
                                            <input aria-label="Pengaturan" type="text" name="pengaturan[<?= htmlspecialchars($it['kunci']) ?>]" 
                                                   class="form-control form-control-sm" 
                                                   value="<?= htmlspecialchars($it['nilai']) ?>" required>
                                            <div class="font-monospace text-muted" style="font-size: 0.7rem;">Kunci: <?= htmlspecialchars($it['kunci']) ?></div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <div class="text-end">
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="bi bi-save me-1"></i> Simpan Perubahan Pengaturan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- SISI KANAN: BACKUP & IMPOR CSV -->
        <div class="col-lg-4">
            <!-- CADANGAN / BACKUP DATABASE -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-database-down text-success me-1"></i> Backup Basis Data
                    </h6>
                </div>
                <div class="card-body">
                    <p class="small text-muted mb-3">
                        Ekspor seluruh tabel, struktur, relasi, dan data transaksi ke format SQL murni sebagai arsip keamanan.
                    </p>

                    <div class="p-3 bg-light rounded-3 mb-3 small">
                        <strong>Cadangan Terakhir:</strong><br>
                        <?php if ($lastBackup): ?>
                            <span class="text-success fw-semibold"><i class="bi bi-check-circle"></i> <?= htmlspecialchars($lastBackup['filename']) ?></span><br>
                            <span class="text-muted">Waktu: <?= htmlspecialchars($lastBackup['waktu']) ?> (<?= $lastBackup['ukuran_kb'] ?> KB)</span>
                        <?php else: ?>
                            <span class="text-danger fw-semibold"><i class="bi bi-exclamation-triangle"></i> Belum ada backup tersimpan.</span>
                        <?php endif; ?>
                    </div>

                    <form method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="backup_db">
                        <button type="submit" class="btn btn-success btn-sm w-100">
                            <i class="bi bi-download me-1"></i> Buat Cadangan Database Sekarang
                        </button>
                    </form>
                </div>
            </div>

            <!-- IMPOR ANGGOTA CSV -->
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-file-earmark-spreadsheet text-info me-1"></i> Impor Anggota via CSV
                    </h6>
                </div>
                <div class="card-body">
                    <p class="small text-muted mb-2">
                        Impor massal data mahasiswa baru anggota KOPMA Polinela dari format spreadsheet CSV.
                    </p>
                    <div class="mb-3 small text-secondary">
                        <strong>Format Urutan Kolom:</strong><br>
                        <code>nim, nama_lengkap, jurusan, program_studi, email, no_hp, alamat</code>
                    </div>

                    <form method="POST" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="impor_csv">
                        <div class="mb-3">
                            <input aria-label="File Csv" type="file" name="file_csv" class="form-control form-control-sm" accept=".csv" required>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm w-100">
                            <i class="bi bi-upload me-1"></i> Mulai Impor Anggota
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
include dirname(__DIR__) . '/layouts/footer.php';
?>
