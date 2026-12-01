<?php
/**
 * Panel Manajemen Diskon & Promo KOPMA Mandiri Polinela
 * Proyek: KOPMA Multi-Unit Layanan
 */

require_once dirname(__DIR__, 3) . '/backend/config/app.php';

require_admin();

$pageTitle = 'Diskon & Promo';
$activePage = 'promo';
$currentUser = auth_user();
$adminId = (int)$currentUser['id'];
$db = get_db();

// Handle POST Promo
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'tambah_promo') {
        $kode   = strtoupper(trim($_POST['kode_promo'] ?? ''));
        $nama   = trim($_POST['nama_promo'] ?? '');
        $tipe   = $_POST['tipe_diskon'] ?? 'persen';
        $nilai  = (float)($_POST['nilai_diskon'] ?? 0);
        $min    = (float)($_POST['minimal_belanja'] ?? 0);
        $maxPot = (float)($_POST['maksimal_potongan'] ?? 0);
        $tglMulai = $_POST['tanggal_mulai'] ?? date('Y-m-d');
        $tglSelesai = $_POST['tanggal_selesai'] ?? date('Y-m-d', strtotime('+30 days'));

        if (!empty($kode) && !empty($nama) && $nilai > 0) {
            $stmt = $db->prepare("
                INSERT INTO promo (kode_promo, nama_promo, tipe_diskon, nilai_diskon, minimal_belanja, maksimal_potongan, tanggal_mulai, tanggal_selesai, is_aktif)
                VALUES (:k, :n, :t, :nil, :min, :max, :tm, :ts, 1)
            ");
            try {
                $stmt->execute([
                    ':k'   => $kode,
                    ':n'   => $nama,
                    ':t'   => $tipe,
                    ':nil' => $nilai,
                    ':min' => $min,
                    ':max' => $maxPot,
                    ':tm'  => $tglMulai,
                    ':ts'  => $tglSelesai
                ]);
                set_flash('success', "Promo '{$nama}' berhasil dibuat.");
            } catch (\Throwable $e) {
                set_flash('danger', "Kode promo '{$kode}' sudah ada.");
            }
        }
        header('Location: ' . BASE_URL . '/frontend/views/admin/promo.php');
        exit;
    }

    if ($action === 'toggle_promo') {
        $id = (int)($_POST['promo_id'] ?? 0);
        $db->prepare("UPDATE promo SET is_aktif = 1 - is_aktif WHERE id = :id")->execute([':id' => $id]);
        set_flash('success', 'Status promo berhasil diubah.');
        header('Location: ' . BASE_URL . '/frontend/views/admin/promo.php');
        exit;
    }
}

$promos = $db->query("SELECT * FROM promo ORDER BY id DESC")->fetchAll();

require_once VIEWS_PATH . '/layouts/header.php';
require_once VIEWS_PATH . '/layouts/sidebar_admin.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Manajemen Promo & Diskon Berjangka Waktu</h4>
        <p class="text-muted small mb-0">Program apresiasi belanja, diskon event kampus, dan promo musiman mahasiswa Polinela.</p>
    </div>
    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahPromo">
        <i class="bi bi-tag me-1"></i> + Buat Promo Baru
    </button>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th class="ps-3">Kode Promo</th>
                    <th>Nama Program Promo</th>
                    <th>Potongan Diskon</th>
                    <th class="text-end">Min. Belanja</th>
                    <th class="text-end">Maks. Potongan</th>
                    <th>Periode Aktif</th>
                    <th class="text-center">Status</th>
                    <th class="text-center pe-3">Aksi</th>
                </tr>
            </thead>
            <tbody class="small font-monospace">
                <?php if (empty($promos)): ?>
                    <tr><td colspan="8" class="text-center py-4 text-muted font-sans-serif">Belum ada promo yang terdaftar.</td></tr>
                <?php else: ?>
                    <?php foreach ($promos as $pr): 
                        $isExpired = (date('Y-m-d') > $pr['tanggal_selesai']);
                    ?>
                        <tr>
                            <td class="ps-3 fw-bold text-primary"><?= htmlspecialchars($pr['kode_promo']) ?></td>
                            <td class="font-sans-serif fw-bold text-dark"><?= htmlspecialchars($pr['nama_promo']) ?></td>
                            <td>
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning">
                                    <?= ($pr['tipe_diskon'] === 'persen') ? ((int)$pr['nilai_diskon'] . '%') : format_rupiah($pr['nilai_diskon']) ?>
                                </span>
                            </td>
                            <td class="text-end text-muted"><?= format_rupiah($pr['minimal_belanja']) ?></td>
                            <td class="text-end text-muted"><?= ($pr['maksimal_potongan'] > 0) ? format_rupiah($pr['maksimal_potongan']) : '-' ?></td>
                            <td class="font-sans-serif text-muted small">
                                <?= date('d/m/Y', strtotime($pr['tanggal_mulai'])) ?> s.d <?= date('d/m/Y', strtotime($pr['tanggal_selesai'])) ?>
                            </td>
                            <td class="text-center font-sans-serif">
                                <?php if ($isExpired): ?>
                                    <span class="badge bg-secondary">Kadaluarsa</span>
                                <?php elseif ($pr['is_aktif'] == 1): ?>
                                    <span class="badge bg-success">Berlaku</span>
                                <?php else: ?>
                                    <span class="badge bg-dark">Dinonaktifkan</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center pe-3 font-sans-serif">
                                <form method="POST" action="<?= BASE_URL ?>/frontend/views/admin/promo.php" style="display:inline;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle_promo">
                                    <input type="hidden" name="promo_id" value="<?= $pr['id'] ?>">
                                    <button type="submit" class="btn btn-outline-secondary btn-sm py-0 px-2" title="Ubah Status">
                                        <?= ($pr['is_aktif'] == 1) ? 'Nonaktifkan' : 'Aktifkan' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL TAMBAH PROMO -->
<div class="modal fade" id="modalTambahPromo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="<?= BASE_URL ?>/frontend/views/admin/promo.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="tambah_promo">
                <div class="modal-header modal-header-kopma">
                    <h6 class="modal-title fw-semibold"><i class="bi bi-tag me-2 text-primary"></i>Tambah Program Diskon / Promo</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Kode Promo (Kupon) <span class="text-danger">*</span></label>
                        <input aria-label="Kode Promo (Kupon)" type="text" name="kode_promo" class="form-control font-monospace text-uppercase" placeholder="Contoh: KOPMAMABA2026" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Promo <span class="text-danger">*</span></label>
                        <input aria-label="Nama Promo" type="text" name="nama_promo" class="form-control" placeholder="Contoh: Diskon Spesial Mahasiswa Baru Polinela" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Tipe Diskon</label>
                            <select aria-label="Tipe Diskon" name="tipe_diskon" class="form-select form-select-sm">
                                <option value="persen">Persentase (%)</option>
                                <option value="nominal">Nominal Tetap (Rp)</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Besaran Diskon <span class="text-danger">*</span></label>
                            <input aria-label="Besaran Diskon" type="number" step="0.5" name="nilai_diskon" class="form-control form-control-sm font-monospace" placeholder="Contoh: 10 atau 5000" required>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Minimal Belanja (Rp)</label>
                            <input aria-label="Minimal Belanja (Rp)" type="number" step="1000" name="minimal_belanja" class="form-control form-control-sm font-monospace" value="0">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Maks. Potongan (Rp)</label>
                            <input aria-label="Maks. Potongan (Rp)" type="number" step="1000" name="maksimal_potongan" class="form-control form-control-sm font-monospace" value="0" placeholder="0 = Tanpa batas">
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Tanggal Mulai</label>
                            <input aria-label="Tanggal Mulai" type="date" name="tanggal_mulai" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Tanggal Selesai</label>
                            <input aria-label="Tanggal Selesai" type="date" name="tanggal_selesai" class="form-control form-control-sm" value="<?= date('Y-m-d', strtotime('+30 days')) ?>" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-body-secondary py-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4">Simpan Promo</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once VIEWS_PATH . '/layouts/footer.php'; ?>

