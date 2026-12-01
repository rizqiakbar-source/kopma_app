<?php
/**
 * View Panel Manajemen & Perhitungan SHU (Admin)
 * Proyek: KOPMA Multi-Unit Layanan (UKM Kopma Mandiri Polinela)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/backend/config/app.php';
require_once APP_PATH . '/middleware/auth_middleware.php';
require_once APP_PATH . '/models/ShuModel.php';
require_once APP_PATH . '/models/KeuanganModel.php';

require_admin();

$currentUser = auth_user();
$shuModel = new ShuModel();
$keuanganModel = new KeuanganModel();

$periodes = $keuanganModel->getPeriodeBuku();
$defaultPeriodeId = !empty($periodes) ? (int)$periodes[0]['id'] : 1;
$selectedPeriodeId = (int)($_GET['periode_id'] ?? $defaultPeriodeId);

// Handle POST Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify_post();
    $action = $_POST['action'] ?? '';
    $pid    = (int)($_POST['periode_id'] ?? 0);

    if ($action === 'hitung_simulasi') {
        $customConfig = [
            'cadangan'        => (float)($_POST['cadangan'] ?? 40),
            'jasa_anggota'    => (float)($_POST['jasa_anggota'] ?? 40),
            'dana_pengurus'   => (float)($_POST['dana_pengurus'] ?? 5),
            'dana_karyawan'   => (float)($_POST['dana_karyawan'] ?? 5),
            'dana_pendidikan' => (float)($_POST['dana_pendidikan'] ?? 5),
            'dana_sosial'     => (float)($_POST['dana_sosial'] ?? 5),
            'porsi_simpanan'  => (float)($_POST['porsi_simpanan'] ?? 50),
            'porsi_transaksi' => (float)($_POST['porsi_transaksi'] ?? 50),
        ];
        $res = $shuModel->hitungShu($pid, (int)$currentUser['id'], $customConfig, false);
        set_flash($res['status'] ? 'success' : 'danger', $res['pesan']);
        header('Location: ' . BASE_URL . '/frontend/views/admin/shu.php?periode_id=' . $pid);
        exit;
    }

    if ($action === 'finalisasi_shu') {
        $res = $shuModel->hitungShu($pid, (int)$currentUser['id'], [], true);
        set_flash($res['status'] ? 'success' : 'danger', $res['pesan']);
        header('Location: ' . BASE_URL . '/frontend/views/admin/shu.php?periode_id=' . $pid);
        exit;
    }
}

$shuData = $shuModel->getShuPeriode($selectedPeriodeId);
$config = $shuModel->getShuConfig();

$pageTitle = 'Perhitungan & Alokasi SHU';
$activePage = 'shu';

include dirname(__DIR__) . '/layouts/header.php';
include dirname(__DIR__) . '/layouts/sidebar_admin.php';
?>

<div class="container-fluid px-3 px-md-4 py-4">
    <!-- FLASH MESSAGE -->
    <?php render_flash(); ?>

    <!-- HEADER TITLE & PERIODE SELECTOR -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">
                <i class="bi bi-pie-chart-fill text-primary me-2"></i>Perhitungan & Pembagian Sisa Hasil Usaha (SHU)
            </h4>
            <p class="text-muted small mb-0">
                UKM Koperasi Mahasiswa "MANDIRI" Politeknik Negeri Lampung. Pembagian transparan berbasis 100% Jasa Usaha (Partisipasi Belanja Anggota).
            </p>
        </div>
        <form method="GET" class="d-flex align-items-center gap-2">
            <label for="shuPeriodeId" class="form-label mb-0 small fw-semibold text-nowrap">Tahun Buku:</label>
            <select id="shuPeriodeId" name="periode_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <?php foreach ($periodes as $p): ?>
                    <option value="<?= $p['id'] ?>" <?= $selectedPeriodeId === (int)$p['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($p['nama_periode']) ?> (<?= $p['kode_periode'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <!-- STATUS FINALISASI BANNER -->
    <?php if ($shuData && $shuData['status'] === 'final'): ?>
        <div class="alert alert-success border-0 shadow-sm d-flex align-items-center mb-4">
            <i class="bi bi-check-circle-fill fs-2 me-3"></i>
            <div>
                <h6 class="fw-bold mb-1">SHU Periode Ini Telah Difinalisasi & Terkunci</h6>
                <div class="small">
                    Difinalisasi oleh <strong><?= htmlspecialchars($shuData['nama_finalisator'] ?? 'Admin') ?></strong> 
                    pada <strong><?= htmlspecialchars($shuData['tanggal_finalisasi'] ?? '-') ?></strong>. 
                    Dana SHU telah disahkan untuk pencairan tunai/transfer anggota dan dicatat dalam jurnal double-entry.
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="row g-4 mb-4">
        <!-- FORM PENGATURAN PERSENTASE & SIMULASI -->
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-sliders text-primary me-1"></i> Parameter Alokasi SHU
                    </h6>
                    <?php if ($shuData && $shuData['status'] === 'final'): ?>
                        <span class="badge bg-secondary"><i class="bi bi-lock-fill"></i> Terkunci</span>
                    <?php else: ?>
                        <span class="badge bg-warning text-dark"><i class="bi bi-pencil-fill"></i> Mode Simulasi</span>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="hitung_simulasi">
                        <input type="hidden" name="periode_id" value="<?= $selectedPeriodeId ?>">

                        <div class="mb-2">
                            <label for="shuCadangan" class="form-label small fw-semibold">1. Dana Cadangan Koperasi (%)</label>
                            <input type="number" step="0.5" id="shuCadangan" name="cadangan" class="form-control form-control-sm" value="<?= $shuData ? $shuData['persen_cadangan'] : $config['cadangan'] ?>" <?= ($shuData && $shuData['status'] === 'final') ? 'readonly' : '' ?> required>
                        </div>

                        <div class="mb-2">
                            <label for="shuJasaAnggota" class="form-label small fw-semibold">2. Jasa Anggota (%)</label>
                            <input type="number" step="0.5" id="shuJasaAnggota" name="jasa_anggota" class="form-control form-control-sm" value="<?= $shuData ? $shuData['persen_jasa_anggota'] : $config['jasa_anggota'] ?>" <?= ($shuData && $shuData['status'] === 'final') ? 'readonly' : '' ?> required>
                            <input type="hidden" name="porsi_simpanan" value="0">
                            <input type="hidden" name="porsi_transaksi" value="100">
                            <div class="form-text small text-muted">100% dialokasikan berdasar Partisipasi Belanja Anggota (Jasa Usaha).</div>
                        </div>

                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label for="shuDanaPengurus" class="form-label small fw-semibold">3. Dana Pengurus (%)</label>
                                <input type="number" step="0.5" id="shuDanaPengurus" name="dana_pengurus" class="form-control form-control-sm" value="<?= $shuData ? $shuData['persen_dana_pengurus'] : $config['dana_pengurus'] ?>" <?= ($shuData && $shuData['status'] === 'final') ? 'readonly' : '' ?> required>
                            </div>
                            <div class="col-6">
                                <label for="shuDanaKaryawan" class="form-label small fw-semibold">4. Dana Karyawan (%)</label>
                                <input type="number" step="0.5" id="shuDanaKaryawan" name="dana_karyawan" class="form-control form-control-sm" value="<?= $shuData ? $shuData['persen_dana_karyawan'] : $config['dana_karyawan'] ?>" <?= ($shuData && $shuData['status'] === 'final') ? 'readonly' : '' ?> required>
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label for="shuDanaPendidikan" class="form-label small fw-semibold">5. Dana Pendidikan (%)</label>
                                <input type="number" step="0.5" id="shuDanaPendidikan" name="dana_pendidikan" class="form-control form-control-sm" value="<?= $shuData ? $shuData['persen_dana_pendidikan'] : $config['dana_pendidikan'] ?>" <?= ($shuData && $shuData['status'] === 'final') ? 'readonly' : '' ?> required>
                            </div>
                            <div class="col-6">
                                <label for="shuDanaSosial" class="form-label small fw-semibold">6. Dana Sosial (%)</label>
                                <input type="number" step="0.5" id="shuDanaSosial" name="dana_sosial" class="form-control form-control-sm" value="<?= $shuData ? $shuData['persen_dana_sosial'] : $config['dana_sosial'] ?>" <?= ($shuData && $shuData['status'] === 'final') ? 'readonly' : '' ?> required>
                            </div>
                        </div>

                        <?php if (!$shuData || $shuData['status'] !== 'final'): ?>
                            <button type="submit" class="btn btn-primary btn-sm w-100">
                                <i class="bi bi-calculator me-1"></i> Hitung Simulasi SHU
                            </button>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>

        <!-- RINGKASAN METRIK LABA & ALOKASI -->
        <div class="col-lg-8">
            <div class="row g-3">
                <div class="col-md-6 col-xl-4">
                    <div class="card card-stat h-100">
                        <div class="card-body">
                            <div class="text-muted small fw-semibold">Laba Bersih Koperasi</div>
                            <div class="fs-5 fw-bold text-success font-monospace mt-1">
                                <?= format_rupiah((float)($shuData['total_laba_bersih'] ?? 0)) ?>
                            </div>
                            <small class="text-muted">Pendapatan - (HPP + Beban)</small>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 col-xl-4">
                    <div class="card card-stat h-100">
                        <div class="card-body">
                            <div class="text-muted small fw-semibold">Alokasi Jasa Anggota</div>
                            <div class="fs-5 fw-bold text-primary font-monospace mt-1">
                                <?= format_rupiah((float)($shuData['alokasi_jasa_anggota'] ?? 0)) ?>
                            </div>
                            <small class="text-muted"><?= $shuData['persen_jasa_anggota'] ?? 40 ?>% dari Laba Bersih</small>
                        </div>
                    </div>
                </div>

                <div class="col-md-12 col-xl-4">
                    <div class="card card-stat h-100">
                        <div class="card-body">
                            <div class="text-muted small fw-semibold">Jasa Usaha (100% Belanja)</div>
                            <div class="fs-5 fw-bold text-warning font-monospace mt-1">
                                <?= format_rupiah((float)($shuData['alokasi_jasa_transaksi'] ?? 0)) ?>
                            </div>
                            <small class="text-muted">100% dari Jasa Anggota</small>
                        </div>
                    </div>
                </div>

                <div class="col-12">
                    <div class="card shadow-sm border-0">
                        <div class="card-header bg-white py-2 border-bottom">
                            <small class="fw-bold text-secondary">Rincian Alokasi Dana Lainnya Sesuai AD/ART</small>
                        </div>
                        <div class="card-body p-3">
                            <div class="row g-3 text-center">
                                <div class="col-6 col-md-3">
                                    <div class="text-muted small">Dana Cadangan</div>
                                    <span class="fw-bold font-monospace small"><?= format_rupiah((float)($shuData['alokasi_cadangan'] ?? 0)) ?></span>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="text-muted small">Dana Pengurus</div>
                                    <span class="fw-bold font-monospace small"><?= format_rupiah((float)($shuData['alokasi_dana_pengurus'] ?? 0)) ?></span>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="text-muted small">Dana Karyawan</div>
                                    <span class="fw-bold font-monospace small"><?= format_rupiah((float)($shuData['alokasi_dana_karyawan'] ?? 0)) ?></span>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="text-muted small">Pendidikan &amp; Sosial</div>
                                    <span class="fw-bold font-monospace small">
                                        <?= format_rupiah((float)($shuData['alokasi_dana_pendidikan'] ?? 0) + (float)($shuData['alokasi_dana_sosial'] ?? 0)) ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- DAFTAR ANGGOTA PENERIMA SHU -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white py-3 border-bottom d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
            <h6 class="fw-bold mb-0">
                <i class="bi bi-people-fill text-primary me-1"></i> Rincian Pembagian SHU per Anggota
            </h6>
            <?php if ($shuData && $shuData['status'] === 'draft' && !empty($shuData['anggota_list'])): ?>
                <form method="POST" onsubmit="return confirm('PERINGATAN FINALISASI: Anda akan memfinalisasi SHU periode ini untuk pencairan tunai/transfer anggota dan menerbitkan jurnal otomatis. Proses ini TIDAK DAPAT dibatalkan!');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="finalisasi_shu">
                    <input type="hidden" name="periode_id" value="<?= $selectedPeriodeId ?>">
                    <button type="submit" class="btn btn-success btn-sm">
                        <i class="bi bi-check2-circle me-1"></i> Finalisasi &amp; Sahkan Pencairan SHU
                    </button>
                </form>
            <?php endif; ?>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle table-sm mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 50px;">No.</th>
                            <th style="width: 140px;">No. Anggota</th>
                            <th>Nama Mahasiswa / NIM</th>
                            <th class="text-end" style="width: 150px;">Total Belanja (Rp)</th>
                            <th class="text-end" style="width: 150px;">Jasa Usaha (100%)</th>
                            <th class="text-end" style="width: 150px;">Total SHU Diterima</th>
                            <th class="text-center" style="width: 140px;">Status Pencairan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($shuData['anggota_list'])): ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">
                                    <i class="bi bi-info-circle fs-3 d-block mb-1"></i>
                                    Belum ada kalkulasi SHU untuk periode ini. Klik tombol <strong>"Hitung Simulasi SHU"</strong> untuk memulai.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php $no = 1; foreach ($shuData['anggota_list'] as $m): ?>
                                <tr>
                                    <td class="text-center"><?= $no++ ?></td>
                                    <td><span class="badge bg-light text-dark border font-monospace"><?= htmlspecialchars($m['nomor_anggota']) ?></span></td>
                                    <td>
                                        <div class="fw-semibold text-primary"><?= htmlspecialchars($m['nama_lengkap']) ?></div>
                                        <div class="small text-muted">NIM: <?= htmlspecialchars($m['nim']) ?></div>
                                    </td>
                                    <td class="text-end font-monospace"><?= format_rupiah((float)$m['transaksi_anggota']) ?></td>
                                    <td class="text-end font-monospace text-warning"><?= format_rupiah((float)$m['shu_jasa_transaksi']) ?></td>
                                    <td class="text-end font-monospace fw-bold text-success fs-6"><?= format_rupiah((float)$m['total_shu_diterima']) ?></td>
                                    <td class="text-center">
                                        <?php if ($m['status_pencairan'] === 'cair_tunai' || $m['status_pencairan'] === 'transfer'): ?>
                                            <span class="badge bg-success small"><i class="bi bi-cash me-1"></i> Siap Cair Tunai</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary small">Simulasi / Draft</span>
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
