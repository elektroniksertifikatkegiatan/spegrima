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

// 1. PROSES SIMPAN ABSENSI
if (isset($_POST['simpan_absen'])) {
    $kelas_id_post = $_POST['kelas_id'];
    $tanggal_post = $_POST['tanggal'];
    $status_absen = $_POST['status'] ?? [];

    try {
        $conn->beginTransaction();
        foreach ($status_absen as $siswa_id => $status) {
            // Cek apakah data absensi siswa ini di tanggal, guru, dan TAHUN AKTIF ini sudah ada
            $stmtCek = $conn->prepare("SELECT id FROM absensi_siswa WHERE siswa_id = ? AND tanggal = ? AND guru_id = ? AND tahun_pelajaran = ?");
            $stmtCek->execute([$siswa_id, $tanggal_post, $guru_id, $tahun_aktif]);
            $ada = $stmtCek->fetch();

            if ($ada) {
                // Update jika sudah ada
                $stmtUp = $conn->prepare("UPDATE absensi_siswa SET status = ? WHERE id = ?");
                $stmtUp->execute([$status, $ada['id']]);
            } else {
                // Insert jika belum ada, tempekan tahun pelajaran aktif
                $stmtIn = $conn->prepare("INSERT INTO absensi_siswa (siswa_id, guru_id, tanggal, status, tahun_pelajaran) VALUES (?, ?, ?, ?, ?)");
                $stmtIn->execute([$siswa_id, $guru_id, $tanggal_post, $status, $tahun_aktif]);
            }
        }
        $conn->commit();
        $_SESSION['pesan'] = "<div class='alert alert-success shadow-sm'><i class='fas fa-check-circle me-2'></i> Absensi berhasil disimpan untuk T.P $tahun_aktif!</div>";
    } catch (Exception $e) {
        $conn->rollBack();
        $_SESSION['pesan'] = "<div class='alert alert-danger shadow-sm'><i class='fas fa-times-circle me-2'></i> Gagal menyimpan: " . $e->getMessage() . "</div>";
    }
    header("Location: absensi_siswa.php?kelas_id=$kelas_id_post&tanggal=$tanggal_post"); exit;
}

// Filter Tampilan Berdasarkan Kelas dan Tanggal
$kelas_terpilih = isset($_GET['kelas_id']) ? $_GET['kelas_id'] : '';
$tanggal_terpilih = isset($_GET['tanggal']) ? $_GET['tanggal'] : date('Y-m-d');

$data_siswa = [];
$data_absen_hari_ini = [];

if (!empty($kelas_terpilih)) {
    // Ambil Data Siswa di Kelas Tersebut HANYA PADA TAHUN PELAJARAN AKTIF
    $stmtS = $conn->prepare("SELECT * FROM siswa WHERE kelas_id = ? AND tahun_pelajaran = ? ORDER BY nomor_absen ASC, nama_siswa ASC");
    $stmtS->execute([$kelas_terpilih, $tahun_aktif]);
    $data_siswa = $stmtS->fetchAll();

    // Ambil Riwayat Absen Hari Ini 
    $stmtA = $conn->prepare("SELECT a.siswa_id, a.status FROM absensi_siswa a JOIN siswa s ON a.siswa_id = s.id WHERE s.kelas_id = ? AND a.tanggal = ? AND a.guru_id = ? AND a.tahun_pelajaran = ?");
    $stmtA->execute([$kelas_terpilih, $tanggal_terpilih, $guru_id, $tahun_aktif]);
    while($r = $stmtA->fetch()) {
        $data_absen_hari_ini[$r['siswa_id']] = $r['status'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Absensi Siswa - <?= htmlspecialchars($nama_aplikasi); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f4f7f6; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; overflow-x: hidden; }
        #wrapper { display: flex; width: 100%; align-items: stretch; }
        #sidebar-wrapper { min-width: 260px; max-width: 260px; background: linear-gradient(180deg, #0A2647 0%, #144272 100%); color: #fff; min-height: 100vh; transition: all 0.3s; z-index: 1000; overflow-y: auto; padding-bottom: 80px; }
        #sidebar-wrapper::-webkit-scrollbar { width: 5px; }
        #sidebar-wrapper::-webkit-scrollbar-thumb { background-color: rgba(255,255,255,0.2); border-radius: 10px; }
        #sidebar-wrapper::-webkit-scrollbar-track { background: transparent; }
        .sidebar-heading { padding: 1.5rem 1.25rem; font-size: 1.3rem; font-weight: 700; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .list-group-item { background: transparent; color: rgba(255, 255, 255, 0.7); border-left: 4px solid transparent; border-top: none; border-right: none; border-bottom: none; padding: 15px 21px; font-weight: 500; transition: all 0.2s ease; display: block; text-decoration: none;}
        .list-group-item:hover, .list-group-item.active { color: #fff; background: rgba(255, 255, 255, 0.15); border-left: 4px solid #60a5fa; }
        .list-group-item i { width: 25px; margin-right: 10px; }
        
        #page-content-wrapper { flex: 1; width: 100%; min-width: 0; transition: all 0.3s; overflow-x: hidden; }
        .topbar { background: #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.05); padding: 15px 30px; }
        .btn-toggle { background: transparent; border: none; font-size: 1.5rem; color: #0A2647; cursor: pointer; }
        .card-custom { border: none; box-shadow: 0 5px 15px rgba(0,0,0,0.03); border-radius: 12px; }
        
        .table-responsive { width: 100%; overflow-x: auto; padding-bottom: 10px; -webkit-overflow-scrolling: touch; }
        .table th, .table td { vertical-align: middle; font-size: 0.95rem; }
        
        .radio-absen { display: none; }
        .label-absen { cursor: pointer; padding: 6px 15px; border-radius: 20px; font-weight: bold; font-size: 0.85rem; border: 1px solid #ccc; color: #555; transition: all 0.2s; margin: 0 2px; }
        .radio-absen:checked + .label-H { background-color: #198754; color: white; border-color: #198754; }
        .radio-absen:checked + .label-S { background-color: #ffc107; color: black; border-color: #ffc107; }
        .radio-absen:checked + .label-I { background-color: #0dcaf0; color: black; border-color: #0dcaf0; }
        .radio-absen:checked + .label-A { background-color: #dc3545; color: white; border-color: #dc3545; }
        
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
                <a href="absensi_siswa.php" class="list-group-item active"><i class="fas fa-user-check"></i> Input Absensi</a>
                <a href="rekap_absensi_siswa.php" class="list-group-item"><i class="fas fa-calendar-alt"></i> Rekap Absensi</a>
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
                <button class="btn-toggle" id="menu-toggle"><i class="fas fa-bars"></i></button>
                <span class="fw-bold text-dark"><i class="fas fa-chalkboard-teacher text-primary me-2"></i> <?= htmlspecialchars($guru['nama_lengkap']); ?></span>
            </nav>

            <div class="container-fluid px-4 py-4">
                <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
                    <div>
                        <h3 class="fw-bold mb-0" style="color: #0A2647;"><i class="fas fa-user-check text-primary me-2"></i> Input Absensi Siswa</h3>
                        <span class="badge bg-primary fs-6 mt-2 shadow-sm"><i class="fas fa-calendar-alt me-1"></i> T.P. <?= htmlspecialchars($tahun_aktif); ?></span>
                    </div>
                </div>

                <?php if (isset($_SESSION['pesan'])): ?>
                    <?= $_SESSION['pesan']; unset($_SESSION['pesan']); ?>
                <?php endif; ?>

                <div class="card card-custom p-3 mb-4 bg-white shadow-sm">
                    <form method="GET" action="" class="row g-2 align-items-end">
                        <div class="col-md-5">
                            <label class="form-label fw-bold text-muted small">Pilih Kelas</label>
                            <select name="kelas_id" class="form-select border-primary" required>
                                <option value="">-- Pilih Kelas yang Diajar --</option>
                                <?php foreach($kelas_list as $k): ?>
                                    <option value="<?= $k['id']; ?>" <?= ($k['id'] == $kelas_terpilih) ? 'selected' : ''; ?>><?= htmlspecialchars($k['nama_kelas']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label fw-bold text-muted small">Tanggal Pertemuan</label>
                            <input type="date" name="tanggal" class="form-control" value="<?= htmlspecialchars($tanggal_terpilih); ?>" required>
                        </div>
                        <div class="col-md-2 d-grid">
                            <button type="submit" class="btn btn-primary shadow-sm fw-bold"><i class="fas fa-search me-1"></i> Tampilkan</button>
                        </div>
                    </form>
                </div>

                <?php if (!empty($kelas_terpilih)): ?>
                <div class="card card-custom bg-white p-3 shadow-sm">
                    <div class="alert alert-info border-0 shadow-sm mb-3">
                        <i class="fas fa-info-circle me-1"></i> Silakan tandai kehadiran siswa. Absensi akan langsung dicatat pada <b>Tahun Pelajaran <?= htmlspecialchars($tahun_aktif); ?></b>.
                    </div>
                    
                    <form method="POST" action="">
                        <input type="hidden" name="kelas_id" value="<?= htmlspecialchars($kelas_terpilih); ?>">
                        <input type="hidden" name="tanggal" value="<?= htmlspecialchars($tanggal_terpilih); ?>">
                        
                        <div class="table-responsive">
                            <table class="table table-hover table-bordered align-middle text-center mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 50px;">No</th>
                                        <th style="width: 100px;">No Absen</th>
                                        <th class="text-start">Nama Lengkap Siswa</th>
                                        <th style="width: 80px;">L/P</th>
                                        <th style="width: 300px;">Status Kehadiran</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(empty($data_siswa)): ?>
                                        <tr><td colspan="5" class="text-muted py-4">Belum ada data siswa di kelas ini pada T.P <?= htmlspecialchars($tahun_aktif); ?>.</td></tr>
                                    <?php endif; ?>
                                    
                                    <?php $no=1; foreach ($data_siswa as $siswa): 
                                        $sid = $siswa['id'];
                                        $status_saat_ini = isset($data_absen_hari_ini[$sid]) ? $data_absen_hari_ini[$sid] : 'H';
                                    ?>
                                    <tr>
                                        <td class="fw-bold"><?= $no++; ?></td>
                                        <td><?= htmlspecialchars($siswa['nomor_absen'] ?? '-'); ?></td>
                                        <td class="text-start fw-bold" style="color: #144272;"><?= htmlspecialchars($siswa['nama_siswa']); ?></td>
                                        <td><?= htmlspecialchars($siswa['jenis_kelamin']); ?></td>
                                        <td>
                                            <input type="radio" name="status[<?= $sid; ?>]" value="H" id="H_<?= $sid; ?>" class="radio-absen" <?= ($status_saat_ini == 'H') ? 'checked' : ''; ?>>
                                            <label for="H_<?= $sid; ?>" class="label-absen label-H">Hadir</label>
                                            
                                            <input type="radio" name="status[<?= $sid; ?>]" value="S" id="S_<?= $sid; ?>" class="radio-absen" <?= ($status_saat_ini == 'S') ? 'checked' : ''; ?>>
                                            <label for="S_<?= $sid; ?>" class="label-absen label-S">Sakit</label>
                                            
                                            <input type="radio" name="status[<?= $sid; ?>]" value="I" id="I_<?= $sid; ?>" class="radio-absen" <?= ($status_saat_ini == 'I') ? 'checked' : ''; ?>>
                                            <label for="I_<?= $sid; ?>" class="label-absen label-I">Izin</label>
                                            
                                            <input type="radio" name="status[<?= $sid; ?>]" value="A" id="A_<?= $sid; ?>" class="radio-absen" <?= ($status_saat_ini == 'A') ? 'checked' : ''; ?>>
                                            <label for="A_<?= $sid; ?>" class="label-absen label-A">Alpa</label>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <?php if(!empty($data_siswa)): ?>
                        <div class="text-end mt-4">
                            <button type="submit" name="simpan_absen" class="btn btn-primary fw-bold rounded-pill px-5 shadow-sm">
                                <i class="fas fa-save me-2"></i> Simpan Data Absensi
                            </button>
                        </div>
                        <?php endif; ?>
                    </form>
                </div>
                <?php else: ?>
                    <div class="alert alert-warning text-center border-0 shadow-sm py-5 mt-3">
                        <i class="fas fa-hand-pointer fa-3x mb-3 text-warning"></i>
                        <h5>Pilih Kelas Terlebih Dahulu</h5>
                        <p class="mb-0 text-muted">Gunakan kotak di atas untuk memilih kelas dan tanggal pertemuan sebelum memulai pengisian absen.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById("menu-toggle").addEventListener("click", function(e) { 
            e.preventDefault(); 
            document.getElementById("wrapper").classList.toggle("toggled"); 
        });
    </script>
</body>
</html>