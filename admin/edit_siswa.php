<?php
session_start();
require_once '../config/koneksi.php';

// Verifikasi Akses Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { 
    header("Location: ../login.php"); exit; 
}

// Ambil Nama Aplikasi
$stmtApp = $conn->query("SELECT nama_aplikasi FROM pengaturan WHERE id = 1");
$app = $stmtApp->fetch();
$nama_aplikasi = !empty($app['nama_aplikasi']) ? $app['nama_aplikasi'] : 'SINAR SPEGRIMA';

// Validasi ID Siswa
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: kelola_siswa.php"); exit;
}
$siswa_id = $_GET['id'];

// Ambil Data Siswa yang Akan Diedit
$stmt = $conn->prepare("SELECT * FROM siswa WHERE id = ?");
$stmt->execute([$siswa_id]);
$siswa = $stmt->fetch();

if (!$siswa) {
    $_SESSION['pesan'] = "<div class='alert alert-danger shadow-sm'><i class='fas fa-times-circle me-2'></i> Data siswa tidak ditemukan.</div>";
    header("Location: kelola_siswa.php"); exit;
}

// Ambil Daftar Kelas untuk Dropdown
$stmtK = $conn->query("SELECT id, nama_kelas FROM kelas ORDER BY nama_kelas ASC");
$list_kelas = $stmtK->fetchAll();

$error_msg = "";

// PROSES UPDATE DATA SISWA
if (isset($_POST['update_siswa'])) {
    $kelas_id = $_POST['kelas_id'];
    $nomor_absen = $_POST['nomor_absen'];
    $nisn = $_POST['nisn'];
    $nama_siswa = trim($_POST['nama_siswa']);
    $jenis_kelamin = $_POST['jenis_kelamin'];
    $agama = $_POST['agama'];

    try {
        $sqlUpdate = "UPDATE siswa SET kelas_id=?, nomor_absen=?, nisn=?, nama_siswa=?, jenis_kelamin=?, agama=? WHERE id=?";
        $stmtUpdate = $conn->prepare($sqlUpdate);
        $stmtUpdate->execute([$kelas_id, $nomor_absen, $nisn, $nama_siswa, $jenis_kelamin, $agama, $siswa_id]);

        $_SESSION['pesan'] = "<div class='alert alert-success shadow-sm'><i class='fas fa-check-circle me-2'></i> Data siswa atas nama <b>$nama_siswa</b> berhasil diperbarui!</div>";
        header("Location: kelola_siswa.php"); exit;
    } catch (PDOException $e) {
        $error_msg = "<div class='alert alert-danger shadow-sm'><i class='fas fa-times-circle me-2'></i> Gagal menyimpan perubahan. Pesan sistem: " . $e->getMessage() . "</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Data Siswa - <?= htmlspecialchars($nama_aplikasi); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f4f7f6; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; overflow-x: hidden; }
        #wrapper { display: flex; width: 100%; align-items: stretch; }
        #sidebar-wrapper { min-width: 260px; max-width: 260px; background: linear-gradient(180deg, #0A2647 0%, #144272 100%); color: #fff; min-height: 100vh; transition: all 0.3s; z-index: 1000; }
        .sidebar-heading { padding: 1.5rem 1.25rem; font-size: 1.3rem; font-weight: 700; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .list-group-item { background: transparent; color: rgba(255, 255, 255, 0.7); border-left: 4px solid transparent; border-top: none; border-right: none; border-bottom: none; padding: 15px 21px; font-weight: 500; transition: all 0.2s ease; display: block; text-decoration: none;}
        .list-group-item:hover, .list-group-item.active { color: #fff; background: rgba(255, 255, 255, 0.15); border-left: 4px solid #60a5fa; }
        .list-group-item i { width: 25px; margin-right: 10px; }
        #page-content-wrapper { flex: 1; width: 100%; min-width: 0; transition: all 0.3s; overflow-x: hidden; }
        .topbar { background: #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.05); padding: 15px 30px; }
        .btn-toggle { background: transparent; border: none; font-size: 1.5rem; color: #0A2647; cursor: pointer; }
        .card-custom { border: none; box-shadow: 0 5px 15px rgba(0,0,0,0.03); border-radius: 12px; }
        @media (max-width: 768px) { #sidebar-wrapper { margin-left: -260px; position: absolute; height: 100%; } #wrapper.toggled #sidebar-wrapper { margin-left: 0; } }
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
                <a href="kelola_siswa.php" class="list-group-item active"><i class="fas fa-user-graduate"></i> Data Siswa</a>
                <small class="text-uppercase px-4 pb-2 pt-4 text-white-50" style="font-size: 0.75rem;">Manajemen Laporan</small>
                <a href="laporan_absen.php" class="list-group-item"><i class="fas fa-clipboard-check"></i> Laporan Absensi</a>
                <a href="laporan_rencana.php" class="list-group-item"><i class="fas fa-file-alt"></i> Laporan Rencana Belajar</a>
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
                    <h3 class="fw-bold mb-0" style="color: #0A2647;"><i class="fas fa-user-edit text-warning me-2"></i> Edit Data Siswa</h3>
                    <a href="kelola_siswa.php" class="btn btn-secondary rounded-pill px-4 shadow-sm">
                        <i class="fas fa-arrow-left me-1"></i> Kembali
                    </a>
                </div>

                <?= $error_msg; ?>

                <div class="card card-custom bg-white p-4 shadow-sm mx-auto" style="max-width: 700px;">
                    <form method="POST" action="">
                        <h5 class="fw-bold border-bottom pb-2 mb-4 text-primary"><i class="fas fa-user-graduate me-2"></i> Informasi Identitas Siswa</h5>
                        
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label class="form-label fw-semibold">Pilih Kelas</label>
                                <select name="kelas_id" class="form-select" required>
                                    <?php foreach($list_kelas as $k): ?>
                                        <option value="<?= $k['id']; ?>" <?= ($siswa['kelas_id'] == $k['id']) ? 'selected' : ''; ?>>
                                            <?= htmlspecialchars($k['nama_kelas']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Nomor Absen</label>
                                <input type="number" name="nomor_absen" class="form-control" value="<?= htmlspecialchars($siswa['nomor_absen']); ?>" required>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">NISN</label>
                                <input type="text" name="nisn" class="form-control font-monospace" value="<?= htmlspecialchars($siswa['nisn']); ?>" required>
                            </div>
                            
                            <div class="col-md-12 mb-3">
                                <label class="form-label fw-semibold">Nama Lengkap Siswa</label>
                                <input type="text" name="nama_siswa" class="form-control" value="<?= htmlspecialchars($siswa['nama_siswa']); ?>" required>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Jenis Kelamin</label>
                                <select name="jenis_kelamin" class="form-select" required>
                                    <option value="L" <?= ($siswa['jenis_kelamin'] == 'L') ? 'selected' : ''; ?>>Laki-laki (L)</option>
                                    <option value="P" <?= ($siswa['jenis_kelamin'] == 'P') ? 'selected' : ''; ?>>Perempuan (P)</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-4">
                                <label class="form-label fw-semibold">Agama</label>
                                <select name="agama" class="form-select" required>
                                    <option value="Hindu" <?= ($siswa['agama'] == 'Hindu') ? 'selected' : ''; ?>>Hindu</option>
                                    <option value="Islam" <?= ($siswa['agama'] == 'Islam') ? 'selected' : ''; ?>>Islam</option>
                                    <option value="Kristen Protestan" <?= ($siswa['agama'] == 'Kristen Protestan') ? 'selected' : ''; ?>>Kristen Protestan</option>
                                    <option value="Katolik" <?= ($siswa['agama'] == 'Katolik') ? 'selected' : ''; ?>>Katolik</option>
                                    <option value="Buddha" <?= ($siswa['agama'] == 'Buddha') ? 'selected' : ''; ?>>Buddha</option>
                                    <option value="Konghucu" <?= ($siswa['agama'] == 'Konghucu') ? 'selected' : ''; ?>>Konghucu</option>
                                </select>
                            </div>
                        </div>

                        <div class="text-end border-top pt-3">
                            <button type="submit" name="update_siswa" class="btn btn-warning fw-bold rounded-pill px-5 shadow-sm">
                                <i class="fas fa-save me-2"></i> Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>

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