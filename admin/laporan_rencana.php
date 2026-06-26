<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php"); exit;
}

$tahun_aktif = $_SESSION['tahun_aktif'] ?? '2025/2026';

$stmtApp = $conn->query("SELECT nama_aplikasi FROM pengaturan WHERE id = 1");
$app = $stmtApp->fetch();
$nama_aplikasi = !empty($app['nama_aplikasi']) ? $app['nama_aplikasi'] : 'SINAR SPEGRIMA';

// AMBIL MASTER DATA GURU UNTUK DROPDOWN
$stmtGuru = $conn->query("SELECT id, nama_lengkap FROM guru ORDER BY nama_lengkap ASC");
$list_guru = $stmtGuru->fetchAll();

$filter_mulai  = isset($_GET['mulai']) ? $_GET['mulai'] : date('Y-m-01');
$filter_sampai = isset($_GET['sampai']) ? $_GET['sampai'] : date('Y-m-t');
$filter_nama   = isset($_GET['nama']) ? trim($_GET['nama']) : '';

// FILTER TAHUN PELAJARAN AKTIF
$sql = "SELECT r.*, g.nama_lengkap, g.nip FROM rencana_pembelajaran r JOIN guru g ON r.guru_id = g.id WHERE r.tahun_pelajaran = :tahun_aktif ";
$params = [':tahun_aktif' => $tahun_aktif];

if (!empty($filter_mulai) && !empty($filter_sampai)) {
    $sql .= " AND r.tanggal BETWEEN :mulai AND :sampai";
    $params[':mulai'] = $filter_mulai; $params[':sampai'] = $filter_sampai;
}
if (!empty($filter_nama)) {
    $sql .= " AND g.nama_lengkap = :nama";
    $params[':nama'] = $filter_nama;
}

$sql .= " ORDER BY r.tanggal DESC, r.id DESC";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$data_rencana = $stmt->fetchAll();

// String URL untuk membawa filter ke file cetak
$query_string = http_build_query($_GET);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Rencana Pembelajaran - <?= htmlspecialchars($nama_aplikasi); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f4f7f6; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; overflow-x: hidden; }
        #wrapper { display: flex; width: 100%; align-items: stretch; }
        #sidebar-wrapper { min-width: 260px; max-width: 260px; background: linear-gradient(180deg, #0A2647 0%, #144272 100%); color: #fff; min-height: 100vh; transition: all 0.3s ease-in-out; box-shadow: 4px 0 10px rgba(0,0,0,0.1); z-index: 1000; overflow-y: auto; padding-bottom: 80px; }
        #sidebar-wrapper::-webkit-scrollbar { width: 5px; }
        #sidebar-wrapper::-webkit-scrollbar-thumb { background-color: rgba(255,255,255,0.2); border-radius: 10px; }
        #sidebar-wrapper::-webkit-scrollbar-track { background: transparent; }
        .sidebar-heading { padding: 1.5rem 1.25rem; font-size: 1.3rem; font-weight: 700; border-bottom: 1px solid rgba(255,255,255,0.1); display: flex; align-items: center; }
        .list-group-item { background-color: transparent; color: rgba(255, 255, 255, 0.7); border: none; padding: 15px 25px; font-size: 1.05rem; font-weight: 500; transition: all 0.2s ease; display: block; text-decoration: none; }
        .list-group-item i { width: 25px; font-size: 1.1rem; margin-right: 10px; }
        .list-group-item:hover, .list-group-item.active { color: #fff; background-color: rgba(255, 255, 255, 0.15); border-left: 4px solid #60a5fa; padding-left: 21px; }
        #page-content-wrapper { flex: 1; width: 100%; min-width: 0; transition: all 0.3s ease-in-out; overflow: hidden; }
        .topbar { background-color: #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.05); padding: 15px 30px; }
        .btn-toggle { background: transparent; border: none; font-size: 1.5rem; color: #0A2647; cursor: pointer; }
        @media (max-width: 768px) { 
            #sidebar-wrapper { margin-left: -260px; position: fixed; top: 0; bottom: 0; height: 100%; z-index: 9999; } 
            #wrapper.toggled #sidebar-wrapper { margin-left: 0; } 
        }
        .card-custom { border: none; box-shadow: 0 5px 15px rgba(0,0,0,0.03); border-radius: 12px; }
        .table-responsive { width: 100%; overflow-x: auto; padding-bottom: 10px; }
        .table-rencana { min-width: 1700px; }
        .table th, .table td { vertical-align: top; font-size: 0.95rem; white-space: normal; }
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
                <a href="kelola_guru.php" class="list-group-item"><i class="fas fa-users"></i> Data Guru</a>
                <a href="kelola_kelas.php" class="list-group-item"><i class="fas fa-layer-group"></i> Data Kelas</a>
                <a href="kelola_siswa.php" class="list-group-item"><i class="fas fa-user-graduate"></i> Data Siswa</a>
                
                <small class="text-uppercase px-4 pb-2 pt-4 text-white-50" style="font-size: 0.75rem;">Manajemen Laporan</small>
                <a href="laporan_absen.php" class="list-group-item"><i class="fas fa-clipboard-check"></i> Laporan Absensi</a>
                <a href="laporan_rencana.php" class="list-group-item active"><i class="fas fa-file-alt"></i> Laporan Rencana Belajar</a>
                <a href="laporan_jurnal.php" class="list-group-item"><i class="fas fa-book-open"></i> Laporan Jurnal</a>
                <a href="rekap_kompleks.php" class="list-group-item"><i class="fas fa-chart-line"></i> Rekap Semester/Bulan</a>
                <a href="rekap_aktivitas_guru.php" class="list-group-item"><i class="fas fa-tasks"></i> Aktivitas KBM Guru</a>

                <small class="text-uppercase px-4 pb-2 pt-4 text-white-50" style="font-size: 0.75rem;">Pengaturan Akun</small>
                <a href="pengaturan.php" class="list-group-item"><i class="fas fa-map-marked-alt"></i> Pengaturan Sistem</a>
                <a href="edit_profil.php" class="list-group-item"><i class="fas fa-user-cog"></i> Edit Profil & Logo</a>
                <div class="mt-4 px-4 pb-4"><a href="../logout.php" class="btn btn-danger w-100" style="border-radius: 8px;"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></div>
            </div>
        </div>

        <div id="page-content-wrapper">
            <nav class="topbar d-flex justify-content-between align-items-center">
                <button class="btn-toggle" id="menu-toggle"><i class="fas fa-bars"></i></button>
                <span class="fw-bold text-dark"><i class="fas fa-user-shield text-primary me-2"></i> Administrator</span>
            </nav>

            <div class="container-fluid px-4 py-4">
                <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                    <div>
                        <h3 class="fw-bold mb-0" style="color: #0A2647;"><i class="fas fa-file-alt text-primary me-2"></i> Laporan Rencana Pembelajaran</h3>
                        <span class="badge bg-primary fs-6 mt-2 shadow-sm"><i class="fas fa-calendar-alt me-1"></i> T.P. <?= htmlspecialchars($tahun_aktif); ?></span>
                    </div>
                    
                    <div class="mt-2 mt-md-0 d-flex gap-2">
                        <a href="cetak_rencana.php?<?= $query_string ?>" target="_blank" class="btn btn-danger rounded-pill px-4 shadow-sm">
                            <i class="fas fa-file-pdf me-1"></i> Cetak PDF
                        </a>
                        <a href="export_excel_rencana.php?<?= $query_string ?>" class="btn btn-success rounded-pill px-4 shadow-sm">
                            <i class="fas fa-file-excel me-1"></i> Export Excel
                        </a>
                    </div>
                </div>

                <?php if (isset($_SESSION['pesan'])): ?>
                    <?= $_SESSION['pesan']; unset($_SESSION['pesan']); ?>
                <?php endif; ?>
                
                <div class="card card-custom mb-4 p-3 bg-white shadow-sm">
                    <form method="GET" action="" class="row g-2 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-muted small">Dari Tanggal</label>
                            <input type="date" name="mulai" class="form-control" value="<?= htmlspecialchars($filter_mulai); ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-muted small">Sampai Tanggal</label>
                            <input type="date" name="sampai" class="form-control" value="<?= htmlspecialchars($filter_sampai); ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted small">Pilih Nama Guru</label>
                            <select name="nama" class="form-select">
                                <option value="">--- Semua Guru ---</option>
                                <?php foreach($list_guru as $gr): ?>
                                    <option value="<?= htmlspecialchars($gr['nama_lengkap']); ?>" <?= ($filter_nama == $gr['nama_lengkap']) ? 'selected' : ''; ?>>
                                        <?= htmlspecialchars($gr['nama_lengkap']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2 d-grid">
                            <button type="submit" class="btn btn-primary shadow-sm"><i class="fas fa-filter me-1"></i> Filter</button>
                        </div>
                    </form>
                </div>

                <div class="card card-custom bg-white p-3">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered align-middle mb-0 table-rencana">
                            <thead class="table-light text-center">
                                <tr>
                                    <th style="width: 50px;">No</th>
                                    <th style="width: 100px;">Tanggal</th>
                                    <th class="text-start" style="width: 200px;">Guru, Mapel & Kelas</th>
                                    <th class="text-start" style="width: 220px;">Tujuan Pembelajaran</th>
                                    <th class="text-start" style="width: 200px;">Apersepsi Bermakna</th>
                                    <th class="text-start" style="width: 250px;">Kegiatan Inti</th>
                                    <th class="text-start" style="width: 200px;">Refleksi</th>
                                    <th class="text-start" style="width: 150px;">Media</th>
                                    <th class="text-start" style="width: 150px;">Assessment</th>
                                    <th style="width: 100px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($data_rencana)): ?>
                                    <tr><td colspan="10" class="text-center text-muted py-4">Belum ada Rencana Pembelajaran di T.P <?= htmlspecialchars($tahun_aktif); ?>.</td></tr>
                                <?php endif; ?>
                                
                                <?php $no=1; foreach($data_rencana as $r): ?>
                                <tr>
                                    <td class="text-center fw-bold"><?= $no++; ?></td>
                                    <td class="text-center"><b><?= date('d/m/Y', strtotime($r['tanggal'])); ?></b></td>
                                    <td>
                                        <b style="color: #144272;"><?= htmlspecialchars($r['nama_lengkap']); ?></b><br>
                                        <small class="text-muted"><i class="fas fa-book me-1"></i> <?= htmlspecialchars($r['mata_pelajaran']); ?></small><br>
                                        <small class="text-muted"><i class="fas fa-chalkboard me-1"></i> Kelas: <b><?= htmlspecialchars($r['kelas']); ?></b></small>
                                    </td>
                                    <td><small><?= nl2br(htmlspecialchars($r['tujuan_pembelajaran'])); ?></small></td>
                                    <td><small><?= nl2br(htmlspecialchars($r['apersepsi'])); ?></small></td>
                                    <td><small><?= nl2br(htmlspecialchars($r['kegiatan_inti'])); ?></small></td>
                                    <td><small><?= nl2br(htmlspecialchars($r['refleksi'])); ?></small></td>
                                    <td><small class="text-info fw-bold"><?= nl2br(htmlspecialchars($r['media'])); ?></small></td>
                                    <td><small class="text-danger fw-bold"><?= nl2br(htmlspecialchars($r['assessment'])); ?></small></td>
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
                                        <a href="../proses/proses_rencana.php?hapus=<?= $r['id']; ?>" class="btn btn-sm btn-danger rounded-pill px-3 shadow-sm w-100" onclick="return confirm('Hapus rencana ini?')"><i class="fas fa-trash"></i> Hapus</a>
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
                    <div class="modal-header text-white" style="background: linear-gradient(135deg, #ffc107 0%, #d39e00 100%); border-radius: 15px 15px 0 0;">
                        <h5 class="modal-title fw-bold text-dark"><i class="fas fa-edit me-2"></i> Edit Rencana Pembelajaran</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4 bg-light">
                        <input type="hidden" name="id_rencana" id="id_rencana">
                        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold">Tanggal</label>
                                <input type="date" name="tanggal" id="tanggal" class="form-control" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold">Kelas Diajar</label>
                                <input type="text" name="kelas" id="kelas" class="form-control" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold">Mata Pelajaran</label>
                                <input type="text" name="mata_pelajaran" id="mata_pelajaran" class="form-control" required>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold text-primary">Tujuan Pembelajaran</label>
                                <textarea name="tujuan_pembelajaran" id="tujuan_pembelajaran" class="form-control" rows="3" required></textarea>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold text-success">Apersepsi Bermakna</label>
                                <textarea name="apersepsi" id="apersepsi" class="form-control" rows="3" required></textarea>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold text-dark">Kegiatan Inti</label>
                            <textarea name="kegiatan_inti" id="kegiatan_inti" class="form-control" rows="4" required></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold text-warning">Refleksi</label>
                                <textarea name="refleksi" id="refleksi" class="form-control" rows="3" required></textarea>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold text-info">Media / Alat</label>
                                <textarea name="media" id="media" class="form-control" rows="3" required></textarea>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold text-danger">Assessment / Penilaian</label>
                                <textarea name="assessment" id="assessment" class="form-control" rows="3" required></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-white" style="border-radius: 0 0 15px 15px;">
                        <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="simpan_rencana" class="btn btn-warning rounded-pill px-4 fw-bold shadow-sm"><i class="fas fa-save me-2"></i> Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById("menu-toggle").addEventListener("click", function(e) { e.preventDefault(); document.getElementById("wrapper").classList.toggle("toggled"); });

        $(document).on("click", ".btn-edit", function () {
            $('#id_rencana').val($(this).data('id')); 
            $('#tanggal').val($(this).data('tanggal'));
            $('#kelas').val($(this).data('kelas'));
            $('#mata_pelajaran').val($(this).data('mapel'));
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