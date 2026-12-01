<?php
/**
 * Halaman Profil Anggota (Lihat & Ubah Biodata)
 * Proyek: KOPMA Multi-Unit Layanan
 */

require_once dirname(__DIR__, 3) . '/backend/config/app.php';
require_once APP_PATH . '/models/AnggotaModel.php';

require_anggota();

$pageTitle = 'Profil Anggota Saya';
$activePage = 'profil';
$currentUser = auth_user();
$anggota = $currentUser['anggota'] ?? [];
$anggotaId = (int)($anggota['id'] ?? 0);

$anggotaModel = new AnggotaModel();
$profile = $anggotaModel->getMemberById($anggotaId);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        set_flash('danger', 'Token formulir tidak valid.');
        header('Location: ' . BASE_URL . '/frontend/views/anggota/profil.php');
        exit;
    }

    $data = [
        'nama_lengkap'  => $profile['nama_lengkap'], // Anggota tidak mengubah nama resmi
        'email'         => trim($_POST['email'] ?? $profile['email']),
        'jurusan'       => $profile['jurusan'],
        'program_studi' => $profile['program_studi'],
        'no_hp'         => trim($_POST['no_hp'] ?? ''),
        'alamat'        => trim($_POST['alamat'] ?? '')
    ];

    // Upload Pasfoto Baru
    $upload = upload_file_kopma($_FILES['foto'] ?? [], 'profil', 'profil', ['jpg', 'jpeg', 'png', 'webp']);
    if (!$upload['status']) {
        set_flash('danger', $upload['pesan'] ?? 'Format berkas foto harus JPG, PNG, atau WEBP.');
        header('Location: ' . BASE_URL . '/frontend/views/anggota/profil.php');
        exit;
    }
    if (!empty($upload['path'])) {
        $data['foto'] = $upload['path'];
    }

    $res = $anggotaModel->updateMember($anggotaId, $data, (int)$currentUser['id']);
    if ($res['status']) {
        // Refresh session
        $refreshed = $anggotaModel->getMemberById($anggotaId);
        $_SESSION['anggota'] = $refreshed;
        set_flash('success', 'Profil Anda berhasil diperbarui.');
    } else {
        set_flash('danger', $res['pesan']);
    }

    header('Location: ' . BASE_URL . '/frontend/views/anggota/profil.php');
    exit;
}

require_once VIEWS_PATH . '/layouts/header.php';
require_once VIEWS_PATH . '/layouts/navbar_anggota.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header modal-header-kopma py-3">
                <h5 class="card-title mb-0 fw-semibold">
                    <i class="bi bi-person-circle me-2 text-primary"></i> Biodata Keanggotaan KOPMA
                </h5>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="<?= BASE_URL ?>/frontend/views/anggota/profil.php" enctype="multipart/form-data">
                    <?= csrf_field() ?>

                    <div class="d-flex align-items-center mb-4 flex-wrap gap-3">
                        <?php if (!empty($profile['foto'])): ?>
                            <img src="<?= htmlspecialchars(get_upload_url($profile['foto'])) ?>" class="rounded-circle object-fit-cover border" style="width: 80px; height: 80px;" alt="Pasfoto">
                        <?php else: ?>
                            <div class="rounded-circle bg-primary-subtle text-primary fw-bold d-flex align-items-center justify-content-center" style="width: 80px; height: 80px; font-size: 2rem;">
                                <?= strtoupper(substr($profile['nama_lengkap'], 0, 1)) ?>
                            </div>
                        <?php endif; ?>
                        <div>
                            <h5 class="fw-semibold text-body mb-1"><?= htmlspecialchars($profile['nama_lengkap']) ?></h5>
                            <span class="badge badge-soft-success me-2">Anggota Aktif</span>
                            <span class="font-monospace text-muted small">No: <?= htmlspecialchars($profile['nomor_anggota']) ?></span>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="profilNim" class="form-label small fw-semibold text-muted">Nomor Induk Mahasiswa (NIM)</label>
                            <input type="text" id="profilNim" class="form-control bg-body-secondary font-monospace" value="<?= htmlspecialchars($profile['nim']) ?>" readonly>
                        </div>
                        <div class="col-md-6">
                            <label for="profilNoAnggota" class="form-label small fw-semibold text-muted">Nomor KTA Digital</label>
                            <input type="text" id="profilNoAnggota" class="form-control bg-body-secondary font-monospace text-primary fw-bold" value="<?= htmlspecialchars($profile['nomor_anggota']) ?>" readonly>
                        </div>

                        <div class="col-md-6">
                            <label for="profilJurusan" class="form-label small fw-semibold text-muted">Jurusan</label>
                            <input type="text" id="profilJurusan" class="form-control bg-body-secondary" value="<?= htmlspecialchars($profile['jurusan']) ?>" readonly>
                        </div>
                        <div class="col-md-6">
                            <label for="profilProdi" class="form-label small fw-semibold text-muted">Program Studi</label>
                            <input type="text" id="profilProdi" class="form-control bg-body-secondary" value="<?= htmlspecialchars($profile['program_studi']) ?>" readonly>
                        </div>

                        <div class="col-md-6">
                            <label for="profilNoHp" class="form-label small fw-semibold">Nomor Handphone / WhatsApp <span class="text-danger">*</span></label>
                            <input type="text" id="profilNoHp" name="no_hp" class="form-control" autocomplete="tel" value="<?= htmlspecialchars($profile['no_hp']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="profilEmail" class="form-label small fw-semibold">Alamat Email Mahasiswa <span class="text-danger">*</span></label>
                            <input type="email" id="profilEmail" name="email" class="form-control" autocomplete="email" value="<?= htmlspecialchars($profile['email']) ?>" required>
                        </div>

                        <div class="col-12">
                            <label for="profilFoto" class="form-label small fw-semibold">Ganti Pasfoto Profil</label>
                            <input type="file" id="profilFoto" name="foto" class="form-control" accept="image/jpeg,image/png,image/webp">
                            <small class="text-muted">Gunakan pasfoto formal ukuran 3x4 atau foto resmi almamater</small>
                        </div>

                        <div class="col-12">
                            <label for="profilAlamat" class="form-label small fw-semibold">Alamat Tempat Tinggal / Kos</label>
                            <textarea id="profilAlamat" name="alamat" class="form-control" autocomplete="street-address" rows="3"><?= htmlspecialchars($profile['alamat'] ?? '') ?></textarea>
                        </div>

                        <div class="col-12 d-flex justify-content-between align-items-center mt-4">
                            <a href="<?= BASE_URL ?>/frontend/views/anggota/dashboard.php" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard
                            </a>
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bi bi-check-lg me-1"></i> Simpan Perubahan Profil
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once VIEWS_PATH . '/layouts/footer.php'; ?>

