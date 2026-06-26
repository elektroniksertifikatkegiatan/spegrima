<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../login.php"); exit;
}

// INJEKSI GLOBAL TAHUN PELAJARAN
$tahun_aktif = $_SESSION['tahun_aktif'] ?? '2025/2026';

// Ambil Nama Aplikasi
$stmtApp = $conn->query("SELECT nama_aplikasi FROM pengaturan WHERE id = 1");
$app = $stmtApp->fetch();
$nama_aplikasi = !empty($app['nama_aplikasi']) ? $app['nama_aplikasi'] : 'SINAR SPEGRIMA';

// Data Guru
$stmtG = $conn->prepare("SELECT * FROM guru WHERE user_id = ?");
$stmtG->execute([$_SESSION['user_id']]);
$guru = $stmtG->fetch();
$guru_id = $guru['id'];

$kelas_array = array_filter(array_map('trim', explode(',', $guru['kelas_diajar'])));

// Riwayat Rencana Pembelajaran (Hanya Tampilkan Tahun Aktif)
$stmtRencana = $conn->prepare("SELECT * FROM rencana_pembelajaran WHERE guru_id = ? AND tahun_pelajaran = ? ORDER BY tanggal DESC, id DESC");
$stmtRencana->execute([$guru_id, $tahun_aktif]);
$data_rencana = $stmtRencana->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rencana Pembelajaran - <?= htmlspecialchars($nama_aplikasi); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f4f7f6; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; overflow-x: hidden; }
        #wrapper { display: flex; width: 100%; align-items: stretch; }
        
        /* PENYEMPURNAAN SIDEBAR MOBILE KONSISTEN */
        #sidebar-wrapper { min-width: 260px; max-width: 260px; background: linear-gradient(180deg, #0A2647 0%, #144272 100%); color: #fff; min-height: 100vh; transition: all 0.3s; z-index: 1000; overflow-y: auto; padding-bottom: 80px; }
        #sidebar-wrapper::-webkit-scrollbar { width: 5px; }
        #sidebar-wrapper::-webkit-scrollbar-thumb { background-color: rgba(255,255,255,0.2); border-radius: 10px; }
        #sidebar-wrapper::-webkit-scrollbar-track { background: transparent; }
        .sidebar-heading { padding: 1.5rem 1.25rem; font-size: 1.3rem; font-weight: 700; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .list-group-item { background: transparent; color: rgba(255, 255, 255, 0.7); border: none; padding: 15px 25px; font-weight: 500; transition: all 0.2s ease; display: block; text-decoration: none;}
        .list-group-item i { width: 25px; margin-right: 10px; }
        .list-group-item:hover, .list-group-item.active { color: #fff; background: rgba(255, 255, 255, 0.15); border-left: 4px solid #60a5fa; padding-left: 21px; }
        
        #page-content-wrapper { flex: 1; width: 100%; min-width: 0; transition: all 0.3s; overflow-x: hidden; }
        .topbar { background: #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.05); padding: 15px 30px; }
        .btn-toggle { background: transparent; border: none; font-size: 1.5rem; color: #0A2647; cursor: pointer; }
        .card-custom { border: none; box-shadow: 0 5px 15px rgba(0,0,0,0.03); border-radius: 12px; }
        
        .table-responsive { width: 100%; overflow-x: auto; padding-bottom: 10px; }
        .table-rencana { min-width: 1500px; }
        .table th, .table td { vertical-align: top; font-size: 0.95rem; }
        
        @media (max-width: 768px) { #sidebar-wrapper { margin-left: -260px; position: fixed; top: 0; bottom: 0; height: 100%; z-index: 9999; } #wrapper.toggled #sidebar-wrapper { margin-left: 0; } }
    </style>
</head>
<body>
    <div id="wrapper">
        <div id="sidebar-wrapper">
            <div class="sidebar-heading">
                <img src="../logo.png?v=<?= time() ?>" alt="Logo" width="35" height="35" class="me-2 rounded bg-white p-1">
                <span style="font-size: 1.1rem; flex: 1;"><?= htmlspecialchars($nama_aplikasi); ?></span>
            </div>
            <div class="list-group list-group-flush mt-3">
                <small class="text-uppercase px-4 pb-2 text-white-50" style="font-size: 0.75rem;">Menu Utama</small>
                <a href="dashboard.php" class="list-group-item"><i class="fas fa-home"></i> Dashboard</a>
                <a href="absensi_siswa.php" class="list-group-item"><i class="fas fa-user-check"></i> Input Absensi</a>
                <a href="rekap_absensi_siswa.php" class="list-group-item"><i class="fas fa-calendar-alt"></i> Rekap Absensi</a>
                <a href="penilaian_siswa.php" class="list-group-item"><i class="fas fa-star"></i> Penilaian Siswa</a>
                
                <small class="text-uppercase px-4 pb-2 pt-4 text-white-50" style="font-size: 0.75rem;">Aktivitas Mandiri</small>
                <a href="absensi.php" class="list-group-item"><i class="fas fa-camera"></i> Absen Kehadiran</a>
                <a href="rencana_pembelajaran.php" class="list-group-item active"><i class="fas fa-file-alt"></i> Rencana Pembelajaran</a>
                <a href="jurnal.php" class="list-group-item"><i class="fas fa-book-open"></i> Jurnal Mengajar</a>
                <a href="profil.php" class="list-group-item"><i class="fas fa-user-edit"></i> Edit Profil</a>
                <div class="mt-4 px-4 pb-4"><a href="../logout.php" class="btn btn-danger w-100" style="border-radius: 8px;"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></div>
            </div>
        </div>

        <div id="page-content-wrapper">
            <nav class="topbar d-flex justify-content-between align-items-center">
                <button class="btn btn-light" id="menu-toggle"><i class="fas fa-bars"></i></button>
                <span class="fw-bold text-dark"><i class="fas fa-chalkboard-teacher text-primary me-2"></i> <?= htmlspecialchars($guru['nama_lengkap']); ?></span>
            </nav>

            <div class="container-fluid px-4 py-4">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
                    <div>
                        <h3 class="fw-bold mb-0" style="color: #0A2647;"><i class="fas fa-file-alt text-primary me-2"></i> Rencana Pembelajaran (Modul Ajar)</h3>
                        <span class="badge bg-primary fs-6 mt-2 shadow-sm"><i class="fas fa-calendar-alt me-1"></i> T.P. <?= htmlspecialchars($tahun_aktif); ?></span>
                    </div>
                    <div class="mt-2 mt-md-0 d-flex gap-2 flex-wrap">
                        <a href="cetak_rencana_guru.php" target="_blank" class="btn btn-danger rounded-pill px-3 shadow-sm"><i class="fas fa-file-pdf me-1"></i> Cetak PDF</a>
                        <a href="export_rencana_guru.php" class="btn btn-success rounded-pill px-3 shadow-sm"><i class="fas fa-file-excel me-1"></i> Export Excel</a>
                        <button class="btn btn-primary rounded-pill px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalRencana" onclick="resetForm()"><i class="fas fa-plus-circle me-1"></i> Tambah Rencana</button>
                    </div>
                </div>

                <?php if (isset($_SESSION['pesan'])): ?>
                    <?= $_SESSION['pesan']; unset($_SESSION['pesan']); ?>
                <?php endif; ?>

                <div class="card card-custom bg-white p-3 shadow-sm">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered align-middle mb-0 table-rencana">
                            <thead class="table-light text-center">
                                <tr>
                                    <th class="align-middle" style="width: 50px;">No</th>
                                    <th class="align-middle" style="width: 100px;">Tanggal</th>
                                    <th class="align-middle text-start" style="width: 150px;">Kelas & Mapel</th>
                                    <th class="align-middle text-start" style="width: 200px;">Tujuan Pembelajaran</th>
                                    <th class="align-middle text-start" style="width: 200px;">Apersepsi</th>
                                    <th class="align-middle text-start" style="width: 250px;">Kegiatan Inti</th>
                                    <th class="align-middle text-start" style="width: 200px;">Refleksi</th>
                                    <th class="align-middle text-start" style="width: 200px;">Media & Assessment</th>
                                    <th class="align-middle" style="width: 100px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($data_rencana)): ?>
                                    <tr><td colspan="9" class="text-center text-muted py-4">Belum ada Rencana Pembelajaran yang dibuat pada T.P <?= htmlspecialchars($tahun_aktif); ?>.</td></tr>
                                <?php endif; ?>
                                
                                <?php $no=1; foreach($data_rencana as $r): ?>
                                <tr>
                                    <td class="text-center fw-bold"><?= $no++; ?></td>
                                    <td class="text-center"><b><?= date('d/m/Y', strtotime($r['tanggal'])); ?></b></td>
                                    <td class="text-start">
                                        <span class="badge bg-secondary mb-1">Kelas <?= htmlspecialchars($r['kelas']); ?></span><br>
                                        <small class="fw-bold text-primary"><?= htmlspecialchars($r['mata_pelajaran']); ?></small>
                                    </td>
                                    <td style="white-space: normal;"><small><?= nl2br(htmlspecialchars($r['tujuan_pembelajaran'])); ?></small></td>
                                    <td style="white-space: normal;"><small><?= nl2br(htmlspecialchars($r['apersepsi'])); ?></small></td>
                                    <td style="white-space: normal;"><small><?= nl2br(htmlspecialchars($r['kegiatan_inti'])); ?></small></td>
                                    <td style="white-space: normal;"><small><?= nl2br(htmlspecialchars($r['refleksi'])); ?></small></td>
                                    <td style="white-space: normal;">
                                        <small class="text-info fw-bold d-block border-bottom pb-1 mb-1">M: <?= nl2br(htmlspecialchars($r['media'])); ?></small>
                                        <small class="text-danger fw-bold d-block">A: <?= nl2br(htmlspecialchars($r['assessment'])); ?></small>
                                    </td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-warning rounded-pill px-3 mb-1 btn-edit shadow-sm w-100" 
                                            data-bs-toggle="modal" data-bs-target="#modalRencana" 
                                            data-id="<?= $r['id']; ?>" data-tanggal="<?= $r['tanggal']; ?>" 
                                            data-kelas="<?= htmlspecialchars($r['kelas'], ENT_QUOTES); ?>" 
                                            data-mapel="<?= htmlspecialchars($r['mata_pelajaran'], ENT_QUOTES); ?>" 
                                            data-tujuan="<?= htmlspecialchars($r['tujuan_pembelajaran'], ENT_QUOTES); ?>" 
                                            data-apersepsi="<?= htmlspecialchars($r['apersepsi'], ENT_QUOTES); ?>" 
                                            data-kegiatan="<?= htmlspecialchars($r['kegiatan_inti'], ENT_QUOTES); ?>" 
                                            data-refleksi="<?= htmlspecialchars($r['refleksi'], ENT_QUOTES); ?>" 
                                            data-media="<?= htmlspecialchars($r['media'], ENT_QUOTES); ?>" 
                                            data-assessment="<?= htmlspecialchars($r['assessment'], ENT_QUOTES); ?>">
                                            <i class="fas fa-edit"></i> Edit
                                        </button><br>
                                        <a href="../proses/proses_rencana.php?hapus=<?= $r['id']; ?>" class="btn btn-sm btn-danger rounded-pill px-3 shadow-sm w-100" onclick="return confirm('Hapus rencana pembelajaran ini?')"><i class="fas fa-trash"></i> Hapus</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalRencana" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 15px;">
                <form action="../proses/proses_rencana.php" method="POST">
                    <div class="modal-header text-white" style="background: linear-gradient(135deg, #0A2647 0%, #144272 100%); border-radius: 15px 15px 0 0;">
                        <h5 class="modal-title fw-bold" id="modalTitle"><i class="fas fa-plus-circle me-2"></i> Tambah Rencana Pembelajaran Baru</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4 bg-light">
                        <input type="hidden" name="id_rencana" id="id_rencana">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold">Tanggal Pembuatan</label>
                                <input type="date" name="tanggal" id="tanggal" class="form-control bg-white" value="<?= date('Y-m-d'); ?>" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold">Pilih Kelas</label>
                                <select name="kelas" id="kelas" class="form-select bg-white" required>
                                    <option value="">-- Pilih Kelas --</option>
                                    <?php foreach($kelas_array as $k): ?>
                                        <option value="<?= htmlspecialchars($k); ?>"><?= htmlspecialchars($k); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold text-muted">Mata Pelajaran</label>
                                <input type="text" name="mata_pelajaran" id="mata_pelajaran" class="form-control bg-light text-muted" value="<?= htmlspecialchars($guru['mata_pelajaran']); ?>" readonly required>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold text-primary">Tujuan Pembelajaran</label>
                                <textarea name="tujuan_pembelajaran" id="tujuan_pembelajaran" class="form-control" rows="3" placeholder="Contoh: Siswa mampu memahami struktur algoritma" required></textarea>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold text-success">Apersepsi Bermakna</label>
                                <textarea name="apersepsi" id="apersepsi" class="form-control" rows="3" placeholder="Aktivitas pembuka / pemancing materi" required></textarea>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold text-dark">Kegiatan Inti Pembelajaran</label>
                            <textarea name="kegiatan_inti" id="kegiatan_inti" class="form-control" rows="4" placeholder="Langkah-langkah kegiatan inti yang akan dilakukan" required></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold text-warning">Refleksi</label>
                                <textarea name="refleksi" id="refleksi" class="form-control" rows="3" placeholder="Evaluasi singkat dari pembelajaran" required></textarea>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold text-info">Media / Alat Pembelajaran</label>
                                <textarea name="media" id="media" class="form-control" rows="3" placeholder="Contoh: Proyektor, Modul, PC" required></textarea>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold text-danger">Assessment / Penilaian</label>
                                <textarea name="assessment" id="assessment" class="form-control" rows="3" placeholder="Contoh: Tes tulis, Praktikum" required></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-white" style="border-radius: 0 0 15px 15px;">
                        <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="simpan_rencana" class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm"><i class="fas fa-save me-2"></i> Simpan Rencana</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById("menu-toggle").addEventListener("click", function(e) { e.preventDefault(); document.getElementById("wrapper").classList.toggle("toggled"); });

        function resetForm() {
            $('#id_rencana, #tujuan_pembelajaran, #apersepsi, #kegiatan_inti, #refleksi, #media, #assessment').val('');
            $('#kelas').val('');
            $('#tanggal').val('<?= date('Y-m-d'); ?>');
            $('#modalTitle').html('<i class="fas fa-plus-circle me-2"></i> Tambah Rencana Pembelajaran Baru');
        }

        $(document).on("click", ".btn-edit", function () {
            $('#modalTitle').html('<i class="fas fa-edit me-2"></i> Edit Data Rencana Pembelajaran');
            $('#id_rencana').val($(this).data('id')); 
            $('#tanggal').val($(this).data('tanggal'));
            
            let valKelas = $(this).data('kelas');
            if ($("#kelas option[value='" + valKelas + "']").length > 0) {
                $('#kelas').val(valKelas);
            } else {
                $('#kelas').append(new Option(valKelas, valKelas, true, true));
            }
            
            $('#tujuan_pembelajaran').val($(this).data('tujuan')); 
            $('#apersepsi').val($(this).data('apersepsi'));
            $('#kegiatan_inti').val($(this).data('kegiatan')); 
            $('#refleksi').val($(this).data('refleksi'));
            $('#media').val($(this).data('media'));
            $('#assessment').val($(this).data('assessment'));
        });
    </script>
</body>
</html>