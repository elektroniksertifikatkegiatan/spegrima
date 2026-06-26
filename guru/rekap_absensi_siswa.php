<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../login.php"); exit;
}

// Ambil Nama Aplikasi
$stmtApp = $conn->query("SELECT nama_aplikasi FROM pengaturan WHERE id = 1");
$app = $stmtApp->fetch();
$nama_aplikasi = !empty($app['nama_aplikasi']) ? $app['nama_aplikasi'] : 'SINAR SPEGRIMA';

// Data Guru
$stmtGuru = $conn->prepare("SELECT * FROM guru WHERE user_id = ?");
$stmtGuru->execute([$_SESSION['user_id']]);
$guru = $stmtGuru->fetch();
$guru_id = $guru['id'];

// Ambil Daftar Kelas yang Diajar Guru
$kelas_array = array_filter(array_map('trim', explode(',', $guru['kelas_diajar'])));
$kelas_list = [];
if (!empty($kelas_array)) {
    $inQuery = implode(',', array_fill(0, count($kelas_array), '?'));
    $stmtK = $conn->prepare("SELECT id, nama_kelas FROM kelas WHERE nama_kelas IN ($inQuery) ORDER BY nama_kelas ASC");
    $stmtK->execute($kelas_array);
    $kelas_list = $stmtK->fetchAll();
}

// Filter Pencarian
$kelas_terpilih = isset($_GET['kelas_id']) ? $_GET['kelas_id'] : '';
$tgl_awal = isset($_GET['tgl_awal']) ? $_GET['tgl_awal'] : date('Y-m-01');
$tgl_akhir = isset($_GET['tgl_akhir']) ? $_GET['tgl_akhir'] : date('Y-m-t');

// Proses Penarikan Data (Jika Kelas Dipilih)
$data_siswa = [];
$data_tanggal = [];
$matrix_absen = [];

if (!empty($kelas_terpilih)) {
    $stmtS = $conn->prepare("SELECT * FROM siswa WHERE kelas_id = :kelas_id ORDER BY nomor_absen ASC, nama_siswa ASC");
    $stmtS->execute([':kelas_id' => $kelas_terpilih]);
    $data_siswa = $stmtS->fetchAll();

    $stmtT = $conn->prepare("SELECT DISTINCT ab.tanggal FROM absensi_siswa ab JOIN siswa s ON ab.siswa_id = s.id WHERE s.kelas_id = :kelas_id AND ab.guru_id = :guru_id AND ab.tanggal BETWEEN :tgl_awal AND :tgl_akhir ORDER BY ab.tanggal ASC");
    $stmtT->execute([':kelas_id' => $kelas_terpilih, ':guru_id' => $guru_id, ':tgl_awal' => $tgl_awal, ':tgl_akhir' => $tgl_akhir]);
    $data_tanggal = $stmtT->fetchAll(PDO::FETCH_COLUMN);

    $stmtA = $conn->prepare("SELECT ab.siswa_id, ab.tanggal, ab.status FROM absensi_siswa ab JOIN siswa s ON ab.siswa_id = s.id WHERE s.kelas_id = :kelas_id AND ab.guru_id = :guru_id AND ab.tanggal BETWEEN :tgl_awal AND :tgl_akhir");
    $stmtA->execute([':kelas_id' => $kelas_terpilih, ':guru_id' => $guru_id, ':tgl_awal' => $tgl_awal, ':tgl_akhir' => $tgl_akhir]);
    while ($row = $stmtA->fetch(PDO::FETCH_ASSOC)) {
        $matrix_absen[$row['siswa_id']][$row['tanggal']] = $row['status'];
    }
}
$jumlah_tgl = count($data_tanggal);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Absensi Siswa - <?= htmlspecialchars($nama_aplikasi); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f4f7f6; font-family: 'Segoe UI', sans-serif; overflow-x: hidden; }
        #wrapper { display: flex; width: 100%; align-items: stretch; }
        #sidebar-wrapper { min-width: 260px; max-width: 260px; background: linear-gradient(180deg, #0A2647 0%, #144272 100%); color: #fff; min-height: 100vh; transition: all 0.3s; z-index: 1000; }
        .sidebar-heading { padding: 1.5rem 1.25rem; font-size: 1.3rem; font-weight: 700; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .list-group-item { background: transparent; color: rgba(255, 255, 255, 0.7); border: none; padding: 15px 25px; font-weight: 500; display: block; text-decoration: none;}
        .list-group-item i { width: 25px; margin-right: 10px; }
        .list-group-item:hover, .list-group-item.active { color: #fff; background: rgba(255, 255, 255, 0.15); border-left: 4px solid #60a5fa; padding-left: 21px; }
        
        /* PERBAIKAN SCROLL HP SANGAT KETAT */
        #page-content-wrapper { flex: 1; width: 100%; min-width: 0; transition: all 0.3s; overflow: hidden; }
        .topbar { background: #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.05); padding: 15px 30px; }
        
        /* Memaksa responsive bekerja pada Bootstrap */
        .table-responsive { 
            display: block !important; 
            width: 100% !important; 
            overflow-x: auto !important; 
            -webkit-overflow-scrolling: touch !important; 
            padding-bottom: 15px; 
        }
        
        /* Memaksa tabel agar melebar melebihi layar HP */
        .table-rekap { 
            min-width: 1200px !important; 
            white-space: nowrap !important;
        }
        
        .table th, .table td { vertical-align: middle; font-size: 0.95rem; }
        
        @media (max-width: 768px) { 
            #sidebar-wrapper { margin-left: -260px; position: absolute; height: 100%; } 
            #wrapper.toggled #sidebar-wrapper { margin-left: 0; } 
        }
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
                <a href="rekap_absensi_siswa.php" class="list-group-item active"><i class="fas fa-calendar-alt"></i> Rekap Absensi</a>
                <a href="penilaian_siswa.php" class="list-group-item"><i class="fas fa-star"></i> Penilaian Siswa</a>
                
                <small class="text-uppercase px-4 pb-2 pt-4 text-white-50" style="font-size: 0.75rem;">Aktivitas Mandiri</small>
                <a href="absensi.php" class="list-group-item"><i class="fas fa-camera"></i> Absen Kehadiran</a>
                <a href="rencana_pembelajaran.php" class="list-group-item"><i class="fas fa-file-alt"></i> Rencana Pembelajaran</a>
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
                <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
                    <h3 class="fw-bold mb-0" style="color: #0A2647;"><i class="fas fa-calendar-alt text-primary me-2"></i> Rekap Absensi Siswa</h3>
                    
                    <?php if (!empty($kelas_terpilih)): ?>
                    <div class="mt-2 mt-md-0 d-flex gap-2">
                        <a href="cetak_rekap_absen.php?kelas_id=<?= $kelas_terpilih; ?>&tgl_awal=<?= $tgl_awal; ?>&tgl_akhir=<?= $tgl_akhir; ?>" target="_blank" class="btn btn-danger rounded-pill px-4 shadow-sm"><i class="fas fa-file-pdf me-1"></i> Cetak PDF</a>
                        <a href="export_rekap_absen.php?kelas_id=<?= $kelas_terpilih; ?>&tgl_awal=<?= $tgl_awal; ?>&tgl_akhir=<?= $tgl_akhir; ?>" class="btn btn-success rounded-pill px-4 shadow-sm"><i class="fas fa-file-excel me-1"></i> Export Excel</a>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="card border-0 shadow-sm rounded-3 p-3 mb-4">
                    <form method="GET" action="" class="row g-2 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted small">Pilih Kelas</label>
                            <select name="kelas_id" class="form-select" required>
                                <option value="">-- Pilih Kelas --</option>
                                <?php foreach($kelas_list as $k): ?>
                                    <option value="<?= $k['id']; ?>" <?= ($k['id'] == $kelas_terpilih) ? 'selected' : ''; ?>><?= htmlspecialchars($k['nama_kelas']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-muted small">Dari Tanggal</label>
                            <input type="date" name="tgl_awal" class="form-control" value="<?= htmlspecialchars($tgl_awal); ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-muted small">Sampai Tanggal</label>
                            <input type="date" name="tgl_akhir" class="form-control" value="<?= htmlspecialchars($tgl_akhir); ?>" required>
                        </div>
                        <div class="col-md-2 d-grid">
                            <button type="submit" class="btn btn-primary shadow-sm fw-bold"><i class="fas fa-search me-1"></i> Tampilkan</button>
                        </div>
                    </form>
                </div>

                <?php if (!empty($kelas_terpilih)): ?>
                <div class="card border-0 shadow-sm rounded-3 p-3">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered align-middle text-center mb-0 table-rekap">
                            <thead class="table-light">
                                <tr>
                                    <th rowspan="2" class="align-middle" style="width: 50px;">No</th>
                                    <th rowspan="2" class="align-middle text-start" style="width: 250px;">Nama Lengkap Siswa</th>
                                    <th rowspan="2" class="align-middle" style="width: 60px;">L/P</th>
                                    <?php if($jumlah_tgl === 0): ?>
                                        <th rowspan="2" class="align-middle text-danger">Belum ada data</th>
                                    <?php else: ?>
                                        <th colspan="<?= $jumlah_tgl; ?>">Tanggal Pertemuan</th>
                                    <?php endif; ?>
                                    <th colspan="4" class="align-middle">Total</th>
                                </tr>
                                <tr>
                                    <?php if($jumlah_tgl > 0): ?>
                                        <?php foreach($data_tanggal as $tgl): ?>
                                            <th><?= date('d/m', strtotime($tgl)); ?></th>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    <th class="bg-success text-white" style="width: 50px;">H</th>
                                    <th class="bg-warning text-dark" style="width: 50px;">S</th>
                                    <th class="bg-info text-white" style="width: 50px;">I</th>
                                    <th class="bg-danger text-white" style="width: 50px;">A</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($data_siswa)): ?>
                                    <tr><td colspan="100%" class="text-muted py-4">Belum ada siswa di kelas ini.</td></tr>
                                <?php endif; ?>
                                
                                <?php $no=1; foreach ($data_siswa as $siswa): 
                                    $tot_h = 0; $tot_s = 0; $tot_i = 0; $tot_a = 0;
                                ?>
                                <tr>
                                    <td class="fw-bold"><?= $no++; ?></td>
                                    <td class="text-start"><?= htmlspecialchars($siswa['nama_siswa']); ?></td>
                                    <td><?= htmlspecialchars($siswa['jenis_kelamin']); ?></td>
                                    
                                    <?php if($jumlah_tgl === 0): ?>
                                        <td>-</td>
                                    <?php else: ?>
                                        <?php foreach($data_tanggal as $tgl): 
                                            $status = $matrix_absen[$siswa['id']][$tgl] ?? '-';
                                            $badge_class = 'text-muted';
                                            if($status == 'H') { $tot_h++; $badge_class = 'text-success fw-bold'; }
                                            elseif($status == 'S') { $tot_s++; $badge_class = 'text-warning fw-bold'; }
                                            elseif($status == 'I') { $tot_i++; $badge_class = 'text-info fw-bold'; }
                                            elseif($status == 'A') { $tot_a++; $badge_class = 'text-danger fw-bold'; }
                                        ?>
                                            <td class="<?= $badge_class; ?>"><?= $status; ?></td>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    
                                    <td class="fw-bold text-success"><?= $tot_h; ?></td>
                                    <td class="fw-bold text-warning"><?= $tot_s; ?></td>
                                    <td class="fw-bold text-info"><?= $tot_i; ?></td>
                                    <td class="fw-bold text-danger"><?= $tot_a; ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php else: ?>
                    <div class="alert alert-info text-center border-0 shadow-sm py-4">
                        <i class="fas fa-info-circle fa-2x mb-3 text-info"></i>
                        <h5>Pilih Kelas Terlebih Dahulu</h5>
                        <p class="mb-0">Gunakan form di atas untuk memilih kelas dan rentang waktu absensi yang ingin direkap.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById("menu-toggle").addEventListener("click", function(e) { e.preventDefault(); document.getElementById("wrapper").classList.toggle("toggled"); });
    </script>
</body>
</html>