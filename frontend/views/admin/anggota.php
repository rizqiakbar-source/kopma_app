<?php
/**
 * Modul Manajemen Anggota Koperasi
 * Proyek: KOPMA Multi-Unit Layanan
 */

require_once dirname(__DIR__, 3) . '/backend/config/app.php';
require_once APP_PATH . '/models/AnggotaModel.php';

require_admin();

$pageTitle = 'Manajemen Anggota';
$activePage = 'anggota';
$adminUser = auth_user();
$adminId = (int)$adminUser['id'];

$anggotaModel = new AnggotaModel();

// Penanganan Form POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        set_flash('danger', 'Token CSRF tidak valid. Silakan coba lagi.');
        header('Location: ' . BASE_URL . '/frontend/views/admin/anggota.php');
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'tambah') {
        $data = [
            'nim'               => trim($_POST['nim'] ?? ''),
            'nama_lengkap'      => trim($_POST['nama_lengkap'] ?? ''),
            'username'          => trim($_POST['username'] ?? ''),
            'email'             => trim($_POST['email'] ?? ''),
            'password'          => $_POST['password'] ?? '',
            'jurusan'           => trim($_POST['jurusan'] ?? ''),
            'program_studi'     => trim($_POST['program_studi'] ?? ''),
            'no_hp'             => trim($_POST['no_hp'] ?? ''),
            'alamat'            => trim($_POST['alamat'] ?? ''),
            'tanggal_bergabung' => $_POST['tanggal_bergabung'] ?? date('Y-m-d')
        ];

        // Upload foto jika ada
        $upload = upload_file_kopma($_FILES['foto'] ?? [], 'profil', 'profil', ['jpg', 'jpeg', 'png', 'webp']);
        if (!$upload['status']) {
            set_flash('danger', $upload['pesan'] ?? 'Gagal mengunggah foto anggota.');
            header('Location: ' . BASE_URL . '/frontend/views/admin/anggota.php');
            exit;
        }
        if (!empty($upload['path'])) {
            $data['foto'] = $upload['path'];
        }

        $res = $anggotaModel->createMember($data, $adminId);
        if ($res['status']) {
            set_flash('success', $res['pesan']);
        } else {
            set_flash('danger', $res['pesan']);
        }
        header('Location: ' . BASE_URL . '/frontend/views/admin/anggota.php');
        exit;

    } elseif ($action === 'proses_keluar') {
        $memberId = (int)($_POST['anggota_id'] ?? 0);
        $alasan = trim($_POST['alasan_keluar'] ?? 'Permohonan mandiri mahasiswa berhenti keanggotaan');

        $res = $anggotaModel->processMemberExit($memberId, $alasan, $adminId);
        if ($res['status']) {
            set_flash('success', $res['pesan']);
        } else {
            set_flash('danger', $res['pesan']);
        }
        header('Location: ' . BASE_URL . '/frontend/views/admin/anggota.php');
        exit;

    } elseif ($action === 'edit') {
        $memberId = (int)($_POST['anggota_id'] ?? 0);
        $data = [
            'nama_lengkap'  => trim($_POST['nama_lengkap'] ?? ''),
            'email'         => trim($_POST['email'] ?? ''),
            'jurusan'       => trim($_POST['jurusan'] ?? ''),
            'program_studi' => trim($_POST['program_studi'] ?? ''),
            'no_hp'         => trim($_POST['no_hp'] ?? ''),
            'alamat'        => trim($_POST['alamat'] ?? '')
        ];

        $upload = upload_file_kopma($_FILES['foto'] ?? [], 'profil', 'profil', ['jpg', 'jpeg', 'png', 'webp']);
        if (!$upload['status']) {
            set_flash('danger', $upload['pesan'] ?? 'Gagal mengunggah foto anggota.');
            header('Location: ' . BASE_URL . '/frontend/views/admin/anggota.php');
            exit;
        }
        if (!empty($upload['path'])) {
            $data['foto'] = $upload['path'];
        }

        $res = $anggotaModel->updateMember($memberId, $data, $adminId);
        if ($res['status']) {
            set_flash('success', $res['pesan']);
        } else {
            set_flash('danger', $res['pesan']);
        }
        header('Location: ' . BASE_URL . '/frontend/views/admin/anggota.php');
        exit;
    }
}

// Filter & Pagination
$filter = [
    'search'  => trim($_GET['search'] ?? ''),
    'status'  => trim($_GET['status'] ?? ''),
    'jurusan' => trim($_GET['jurusan'] ?? '')
];

$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 15;
$offset = ($page - 1) * $limit;

$totalRows = $anggotaModel->countMembers($filter);
$members = $anggotaModel->getMembers($filter, $limit, $offset);
$totalPages = ceil($totalRows / $limit);

require_once VIEWS_PATH . '/layouts/header.php';
require_once VIEWS_PATH . '/layouts/sidebar_admin.php';
?>

<!-- HEADER & PINTASAN AKSI -->
<div class="row mb-4">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h3 class="fw-bold mb-1">Manajemen Anggota KOPMA</h3>
                <p class="text-muted mb-0">Kelola pendaftaran anggota baru, KTA digital, pemantauan belanja anggota, dan proses berhenti keanggotaan.</p>
            </div>
            <button type="button" class="btn btn-primary px-3 py-2 shadow-sm rounded-pill" data-bs-toggle="modal" data-bs-target="#modalTambahAnggota">
                <i class="bi bi-person-plus-fill me-1"></i> Tambah Anggota Baru
            </button>
        </div>
    </div>
</div>

<!-- KARTU PENCARIAN & FILTER -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-body p-3">
        <form method="GET" action="<?= BASE_URL ?>/frontend/views/admin/anggota.php" class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-body-tertiary border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input aria-label="Cari nama, NIM, atau nomor anggota..." type="text" name="search" class="form-control border-start-0" placeholder="Cari nama, NIM, atau nomor anggota..." value="<?= htmlspecialchars($filter['search']) ?>">
                </div>
            </div>
            <div class="col-md-3">
                <select aria-label="Status" name="status" class="form-select">
                    <option value="">-- Semua Status Keanggotaan --</option>
                    <option value="aktif" <?= ($filter['status'] === 'aktif') ? 'selected' : '' ?>>Aktif</option>
                    <option value="nonaktif" <?= ($filter['status'] === 'nonaktif') ? 'selected' : '' ?>>Nonaktif</option>
                    <option value="keluar" <?= ($filter['status'] === 'keluar') ? 'selected' : '' ?>>Keluar / Berhenti</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-secondary w-100">
                    <i class="bi bi-filter me-1"></i> Filter
                </button>
            </div>
            <div class="col-md-2 text-end">
                <a href="<?= BASE_URL ?>/frontend/views/admin/anggota.php" class="btn btn-outline-secondary w-100">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- TABEL DAFTAR ANGGOTA -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small">
                    <tr>
                        <th class="ps-3">Anggota</th>
                        <th>NIM & Prodi</th>
                        <th>Kontak</th>
                        <th>Total Belanja POS</th>
                        <th>Status</th>
                        <th class="text-center pe-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="small">
                    <?php if (empty($members)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-people fs-2 d-block mb-2"></i>
                            Tidak ada data anggota yang sesuai dengan pencarian Anda.
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($members as $m): ?>
                    <tr>
                        <td class="ps-3">
                            <div class="d-flex align-items-center">
                                <?php if (!empty($m['foto'])): ?>
                                    <img src="<?= htmlspecialchars(get_upload_url($m['foto'])) ?>" class="rounded-circle me-3 object-fit-cover shadow-sm" style="width: 44px; height: 44px;" alt="Foto">
                                <?php else: ?>
                                    <div class="rounded-circle bg-primary-subtle text-primary fw-bold d-flex align-items-center justify-content-center me-3 shadow-sm" style="width: 44px; height: 44px; font-size: 1.1rem;">
                                        <?= strtoupper(substr($m['nama_lengkap'], 0, 1)) ?>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <span class="fw-bold text-dark d-block"><?= htmlspecialchars($m['nama_lengkap']) ?></span>
                                    <span class="font-monospace text-primary small"><?= htmlspecialchars($m['nomor_anggota']) ?></span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="font-monospace fw-semibold"><?= htmlspecialchars($m['nim']) ?></div>
                            <div class="text-muted" style="font-size: 0.75rem;"><?= htmlspecialchars($m['program_studi']) ?></div>
                        </td>
                        <td>
                            <div><i class="bi bi-whatsapp text-success me-1"></i><?= htmlspecialchars($m['no_hp']) ?></div>
                            <div class="text-muted" style="font-size: 0.75rem;"><?= htmlspecialchars($m['email']) ?></div>
                        </td>
                        <td>
                            <div class="fw-bold text-dark tabular-nums"><?= format_rupiah((float)($m['total_belanja'] ?? 0)) ?></div>
                            <span class="badge bg-success-subtle text-success" style="font-size: 0.7rem;">Diskon Member Aktif</span>
                        </td>
                        <td>
                            <?php
                            $badgeSt = match($m['status_keanggotaan']) {
                                'aktif'    => 'bg-success-subtle text-success',
                                'nonaktif' => 'bg-warning-subtle text-warning-emphasis',
                                default    => 'bg-danger-subtle text-danger'
                            };
                            ?>
                            <span class="badge <?= $badgeSt ?> text-capitalize px-2 py-1"><?= $m['status_keanggotaan'] ?></span>
                        </td>
                        <td class="text-center pe-3">
                            <div class="btn-group">
                                <!-- Cetak / Lihat KTA -->
                                <a href="<?= BASE_URL ?>/verifikasi_kta.php?no=<?= urlencode($m['nomor_anggota']) ?>" target="_blank" class="btn btn-outline-secondary btn-sm" title="Lihat KTA Digital">
                                    <i class="bi bi-qr-code"></i>
                                </a>
                                <!-- Edit Modal Trigger -->
                                <button type="button" class="btn btn-outline-primary btn-sm btn-edit-member" 
                                    data-id="<?= $m['id'] ?>"
                                    data-nama="<?= htmlspecialchars($m['nama_lengkap']) ?>"
                                    data-nim="<?= htmlspecialchars($m['nim']) ?>"
                                    data-email="<?= htmlspecialchars($m['email']) ?>"
                                    data-jurusan="<?= htmlspecialchars($m['jurusan']) ?>"
                                    data-prodi="<?= htmlspecialchars($m['program_studi']) ?>"
                                    data-hp="<?= htmlspecialchars($m['no_hp']) ?>"
                                    data-alamat="<?= htmlspecialchars($m['alamat'] ?? '') ?>"
                                    title="Ubah Profil">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                                <?php if ($m['status_keanggotaan'] === 'aktif'): ?>
                                <!-- Proses Keluar Trigger -->
                                <button type="button" class="btn btn-outline-danger btn-sm btn-keluar-member" 
                                    data-id="<?= $m['id'] ?>"
                                    data-nama="<?= htmlspecialchars($m['nama_lengkap']) ?>"
                                    data-nomor="<?= htmlspecialchars($m['nomor_anggota']) ?>"
                                    title="Proses Berhenti / Keluar Anggota">
                                    <i class="bi bi-door-closed"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- PAGINATION -->
        <?php if ($totalPages > 1): ?>
        <div class="p-3 border-top d-flex justify-content-between align-items-center">
            <span class="small text-muted">Menampilkan <?= count($members) ?> dari <?= $totalRows ?> anggota</span>
            <ul class="pagination pagination-sm mb-0">
                <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                    <a class="page-link" href="?page=<?= $page - 1 ?>&search=<?= urlencode($filter['search']) ?>&status=<?= urlencode($filter['status']) ?>&jurusan=<?= urlencode($filter['jurusan']) ?>">Sebelumnya</a>
                </li>
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <li class="page-item <?= ($i === $page) ? 'active' : '' ?>">
                    <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($filter['search']) ?>&status=<?= urlencode($filter['status']) ?>&jurusan=<?= urlencode($filter['jurusan']) ?>"><?= $i ?></a>
                </li>
                <?php endfor; ?>
                <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : '' ?>">
                    <a class="page-link" href="?page=<?= $page + 1 ?>&search=<?= urlencode($filter['search']) ?>&status=<?= urlencode($filter['status']) ?>&jurusan=<?= urlencode($filter['jurusan']) ?>">Selanjutnya</a>
                </li>
            </ul>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- MODAL TAMBAH ANGGOTA BARU -->
<div class="modal fade" id="modalTambahAnggota" tabindex="-1" aria-labelledby="modalTambahAnggotaLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="<?= BASE_URL ?>/frontend/views/admin/anggota.php" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="tambah">

                <div class="modal-header modal-header-kopma">
                    <h6 class="modal-title fw-semibold" id="modalTambahAnggotaLabel">
                        <i class="bi bi-person-plus me-2 text-primary"></i> Pendaftaran Anggota KOPMA Baru
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <h6 class="fw-bold text-primary border-bottom pb-2 mb-3">1. Identitas Mahasiswa</h6>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Nomor Induk Mahasiswa (NIM) <span class="text-danger">*</span></label>
                            <input aria-label="Nomor Induk Mahasiswa (NIM)" type="text" name="nim" class="form-control" placeholder="Contoh: 230101002" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Nama Lengkap Mahasiswa <span class="text-danger">*</span></label>
                            <input aria-label="Nama Lengkap Mahasiswa" type="text" name="nama_lengkap" class="form-control" placeholder="Nama sesuai kartu identitas" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Jurusan <span class="text-danger">*</span></label>
                            <input aria-label="Jurusan" type="text" name="jurusan" class="form-control" placeholder="Contoh: Teknologi Informasi" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Program Studi <span class="text-danger">*</span></label>
                            <input aria-label="Program Studi" type="text" name="program_studi" class="form-control" placeholder="Contoh: D-III Manajemen Informatika" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Nomor Handphone / WhatsApp <span class="text-danger">*</span></label>
                            <input aria-label="Nomor Handphone / WhatsApp" type="text" name="no_hp" class="form-control" placeholder="0812xxxxxxxx" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Pasfoto Profil (Opsional)</label>
                            <input aria-label="Pasfoto Profil (Opsional)" type="file" name="foto" class="form-control" accept="image/*">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Alamat Tempat Tinggal / Kos</label>
                            <textarea aria-label="Alamat Tempat Tinggal / Kos" name="alamat" class="form-control" rows="2" placeholder="Alamat mahasiswa di sekitar kampus"></textarea>
                        </div>
                    </div>

                    <h6 class="fw-bold text-primary border-bottom pb-2 mb-3">2. Akun Login Anggota</h6>
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Username Login <span class="text-danger">*</span></label>
                            <input aria-label="Username Login" type="text" name="username" class="form-control" placeholder="Username unik (e.g. mhs002)" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Email Resmi Mahasiswa <span class="text-danger">*</span></label>
                            <input aria-label="Email Resmi Mahasiswa" type="email" name="email" class="form-control" placeholder="email@kampus.ac.id" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Password Awal (Default: NIM)</label>
                            <input aria-label="Password Awal (Default: NIM)" type="text" name="password" class="form-control" placeholder="Kosongkan jika default NIM">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-check-lg me-1"></i> Daftarkan Anggota
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL UBAH PROFIL ANGGOTA -->
<div class="modal fade" id="modalEditAnggota" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="<?= BASE_URL ?>/frontend/views/admin/anggota.php" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="anggota_id" id="editMemberId">

                <div class="modal-header modal-header-kopma">
                    <h6 class="modal-title fw-semibold">
                        <i class="bi bi-pencil-square me-2 text-primary"></i> Perbarui Data Anggota
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">NIM (Tidak Dapat Diubah)</label>
                            <input type="text" id="editNim" class="form-control bg-body-secondary" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Nama Lengkap</label>
                            <input type="text" name="nama_lengkap" id="editNama" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Email</label>
                            <input type="email" name="email" id="editEmail" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Nomor Handphone / WhatsApp</label>
                            <input type="text" name="no_hp" id="editHp" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Jurusan</label>
                            <input type="text" name="jurusan" id="editJurusan" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Program Studi</label>
                            <input type="text" name="program_studi" id="editProdi" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Ganti Pasfoto (Opsional)</label>
                            <input aria-label="Ganti Pasfoto (Opsional)" type="file" name="foto" class="form-control" accept="image/*">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Alamat Tempat Tinggal</label>
                            <textarea name="alamat" id="editAlamat" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL PROSES KELUAR ANGGOTA -->
<div class="modal fade" id="modalKeluarAnggota" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="<?= BASE_URL ?>/frontend/views/admin/anggota.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="proses_keluar">
                <input type="hidden" name="anggota_id" id="keluarMemberId">

                <div class="modal-header modal-header-kopma">
                    <h6 class="modal-title fw-semibold">
                        <i class="bi bi-door-closed me-2 text-danger"></i> Proses Berhenti / Keluar Anggota
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-warning border-0 small mb-3">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i> <strong>Konfirmasi Pemberhentian:</strong>
                        Saat anggota resmi berhenti/keluar, status keanggotaan menjadi nonaktif dan akun login dinonaktifkan secara otomatis.
                    </div>

                    <div class="mb-3">
                        <label class="small text-muted mb-1">Anggota:</label>
                        <div class="fw-bold fs-6" id="keluarMemberNama">-</div>
                        <div class="text-primary font-monospace small" id="keluarMemberNomor">-</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Alasan Berhenti / Keluar <span class="text-danger">*</span></label>
                        <textarea aria-label="Alasan Berhenti / Keluar" name="alasan_keluar" class="form-control" rows="3" placeholder="Contoh: Telah lulus wisuda / pindah kampus / permohonan pribadi" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger px-4">
                        <i class="bi bi-box-arrow-left me-1"></i> Proses Keluar Anggota
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- SCRIPT MODAL POPULATOR -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Modal Edit
    const editBtns = document.querySelectorAll('.btn-edit-member');
    editBtns.forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('editMemberId').value = this.dataset.id;
            document.getElementById('editNama').value = this.dataset.nama;
            document.getElementById('editNim').value = this.dataset.nim;
            document.getElementById('editEmail').value = this.dataset.email;
            document.getElementById('editHp').value = this.dataset.hp;
            document.getElementById('editJurusan').value = this.dataset.jurusan;
            document.getElementById('editProdi').value = this.dataset.prodi;
            document.getElementById('editAlamat').value = this.dataset.alamat;

            const modal = new bootstrap.Modal(document.getElementById('modalEditAnggota'));
            modal.show();
        });
    });

    // Modal Keluar
    const keluarBtns = document.querySelectorAll('.btn-keluar-member');
    keluarBtns.forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('keluarMemberId').value = this.dataset.id;
            document.getElementById('keluarMemberNama').innerText = this.dataset.nama;
            document.getElementById('keluarMemberNomor').innerText = this.dataset.nomor;

            const modal = new bootstrap.Modal(document.getElementById('modalKeluarAnggota'));
            modal.show();
        });
    });
});
</script>

<?php require_once VIEWS_PATH . '/layouts/footer.php'; ?>

