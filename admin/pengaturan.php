<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php"); exit;
}

// =========================================================================
// AUTO MIGRATION: Otomatis membuat kolom tahun_pelajaran di tabel pengaturan
// =========================================================================
try {
    $conn->query("SELECT tahun_pelajaran FROM pengaturan LIMIT 1");
} catch (PDOException $e) {
    $conn->exec("ALTER TABLE pengaturan ADD COLUMN tahun_pelajaran VARCHAR(20) DEFAULT '2025/2026'");
}

// Proses Update Pengaturan
if (isset($_POST['simpan_pengaturan'])) {
    $nama_app = trim($_POST['nama_aplikasi']);
    $lat = trim($_POST['latitude']);
    $lng = trim($_POST['longitude']);
    $rad = trim($_POST['radius']);
    $status_absen = $_POST['status_lokasi_absen'];
    $status_jurnal = $_POST['status_lokasi_jurnal'];
    $kepsek = trim($_POST['kepala_sekolah']);
    $tahun_pelajaran = trim($_POST['tahun_pelajaran']);

    $sql = "UPDATE pengaturan SET nama_aplikasi=?, latitude=?, longitude=?, radius=?, status_lokasi_absen=?, status_lokasi_jurnal=?, kepala_sekolah=?, tahun_pelajaran=? WHERE id=1";
    $stmt = $conn->prepare($sql);
    
    if($stmt->execute([$nama_app, $lat, $lng, $rad, $status_absen, $status_jurnal, $kepsek, $tahun_pelajaran])) {
        // Update session tahun aktif secara langsung agar layar tidak perlu di-refresh dua kali
        $_SESSION['tahun_aktif'] = $tahun_pelajaran;
        $_SESSION['pesan'] = "<div class='alert alert-success shadow-sm'><i class='fas fa-check-circle me-2'></i> Pengaturan & Tahun Pelajaran berhasil diperbarui!</div>";
    } else {
        $_SESSION['pesan'] = "<div class='alert alert-danger shadow-sm'><i class='fas fa-times-circle me-2'></i> Gagal menyimpan pengaturan.</div>";
    }
    header("Location: pengaturan.php"); exit;
}

// Ambil Data Pengaturan Saat Ini
$stmtSet = $conn->query("SELECT * FROM pengaturan WHERE id = 1");
$pengaturan = $stmtSet->fetch();
$nama_aplikasi = !empty($pengaturan['nama_aplikasi']) ? $pengaturan['nama_aplikasi'] : 'SINAR SPEGRIMA';
$tahun_aktif = !empty($pengaturan['tahun_pelajaran']) ? $pengaturan['tahun_pelajaran'] : '2025/2026';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Sistem - <?= htmlspecialchars($nama_aplikasi); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f4f7f6; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; overflow-x: hidden; }
        #wrapper { display: flex; width: 100%; align-items: stretch; }
        
        /* PENYEMPURNAAN SIDEBAR MOBILE KONSISTEN */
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
        
        .card-setting { border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.04); overflow: hidden; background: #fff; }
    </style>
</head>
<body>
    <div id="wrapper">
        <div id="sidebar-wrapper">
            <div class="sidebar-heading">
                <img src="../logo.png?v=<?= time() ?>" alt="Logo" width="35" height="35" class="me-2 rounded bg-white p-1" onerror="this.outerHTML='<i class=\'fas fa-school\'></i>'">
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
                <a href="laporan_rencana.php" class="list-group-item"><i class="fas fa-file-alt"></i> Laporan Rencana Belajar</a>
                <a href="laporan_jurnal.php" class="list-group-item"><i class="fas fa-book-open"></i> Laporan Jurnal</a>
                <a href="rekap_kompleks.php" class="list-group-item"><i class="fas fa-chart-line"></i> Rekap Semester/Bulan</a>
                <a href="rekap_aktivitas_guru.php" class="list-group-item"><i class="fas fa-tasks"></i> Aktivitas KBM Guru</a>

                <small class="text-uppercase px-4 pb-2 pt-4 text-white-50" style="font-size: 0.75rem;">Pengaturan Akun</small>
                <a href="pengaturan.php" class="list-group-item active"><i class="fas fa-map-marked-alt"></i> Pengaturan Sistem</a>
                <a href="edit_profil.php" class="list-group-item"><i class="fas fa-user-cog"></i> Edit Profil & Logo</a>
                <div class="mt-4 px-4 pb-4"><a href="../logout.php" class="btn btn-danger w-100" style="border-radius: 8px;"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></div>
            </div>
        </div>

        <div id="page-content-wrapper">
            <nav class="topbar d-flex justify-content-between align-items-center">
                <button class="btn btn-light" id="menu-toggle"><i class="fas fa-bars"></i></button>
                <span class="fw-bold text-dark"><i class="fas fa-user-shield text-primary me-2"></i> Administrator</span>
            </nav>

            <div class="container-fluid px-4 py-4">
                <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
                    <div>
                        <h3 class="fw-bold mb-0" style="color: #0A2647;"><i class="fas fa-cogs text-primary me-2"></i> Pengaturan Sistem Terpusat</h3>
                        <span class="badge bg-primary fs-6 mt-2 shadow-sm"><i class="fas fa-calendar-alt me-1"></i> T.P. <?= htmlspecialchars($tahun_aktif); ?></span>
                    </div>
                </div>

                <?php if (isset($_SESSION['pesan'])): ?>
                    <?= $_SESSION['pesan']; unset($_SESSION['pesan']); ?>
                <?php endif; ?>

                <div class="card card-setting p-4 mb-4 border-primary" style="border-width: 2px;">
                    <form method="POST" action="">
                        <h5 class="fw-bold text-dark border-bottom pb-2 mb-3"><i class="fas fa-school text-primary me-2"></i> Identitas Sekolah & Tahun Pelajaran</h5>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold">Nama Aplikasi / Sekolah</label>
                                <input type="text" name="nama_aplikasi" class="form-control" value="<?= htmlspecialchars($pengaturan['nama_aplikasi'] ?? ''); ?>" required>
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold text-primary">Tahun Pelajaran Aktif <i class="fas fa-star text-warning"></i></label>
                                <input type="text" name="tahun_pelajaran" class="form-control bg-primary bg-opacity-10 border-primary" value="<?= htmlspecialchars($tahun_aktif); ?>" required placeholder="Contoh: 2026/2027">
                                <small class="text-muted fw-bold d-block mt-1">Ganti ini untuk pindah data antar tahun (Arsip/Baru).</small>
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold">Nama Kepala Sekolah</label>
                                <input type="text" name="kepala_sekolah" class="form-control" value="<?= htmlspecialchars($pengaturan['kepala_sekolah'] ?? 'Drs. I Ketut Suarya, M.Pd.'); ?>" required>
                            </div>
                        </div>

                        <h5 class="fw-bold text-dark border-bottom pb-2 mb-3 mt-4"><i class="fas fa-map-marker-alt text-danger me-2"></i> Konfigurasi GPS & Lokasi</h5>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold">Latitude Sekolah</label>
                                <input type="text" name="latitude" class="form-control" value="<?= htmlspecialchars($pengaturan['latitude'] ?? ''); ?>">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold">Longitude Sekolah</label>
                                <input type="text" name="longitude" class="form-control" value="<?= htmlspecialchars($pengaturan['longitude'] ?? ''); ?>">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold">Batas Radius (Meter)</label>
                                <input type="number" name="radius" class="form-control" value="<?= htmlspecialchars($pengaturan['radius'] ?? ''); ?>">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Wajib Lokasi Saat Absensi Guru?</label>
                                <select name="status_lokasi_absen" class="form-select">
                                    <option value="Aktif" <?= ($pengaturan['status_lokasi_absen'] == 'Aktif') ? 'selected' : ''; ?>>Aktif (Wajib GPS)</option>
                                    <option value="Nonaktif" <?= ($pengaturan['status_lokasi_absen'] == 'Nonaktif') ? 'selected' : ''; ?>>Nonaktif (Bebas Lokasi)</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Wajib Lokasi Saat Isi Jurnal?</label>
                                <select name="status_lokasi_jurnal" class="form-select">
                                    <option value="Aktif" <?= ($pengaturan['status_lokasi_jurnal'] == 'Aktif') ? 'selected' : ''; ?>>Aktif (Wajib GPS)</option>
                                    <option value="Nonaktif" <?= ($pengaturan['status_lokasi_jurnal'] == 'Nonaktif') ? 'selected' : ''; ?>>Nonaktif (Bebas Lokasi)</option>
                                </select>
                            </div>
                        </div>

                        <div class="text-end mt-4">
                            <button type="submit" name="simpan_pengaturan" class="btn btn-primary px-5 rounded-pill fw-bold shadow-sm"><i class="fas fa-save me-2"></i> Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
                
                <div class="alert alert-info shadow-sm border-0">
                    <h5 class="fw-bold"><i class="fas fa-info-circle me-2"></i> Informasi Mode Multi-Year</h5>
                    Sistem Anda sekarang menggunakan arsitektur <strong>Smart Archive</strong>. Anda <u>tidak perlu menghapus data lama</u> saat berganti tahun ajaran. Cukup ganti kolom "Tahun Pelajaran Aktif" ke tahun yang baru (misal: 2026/2027), lalu klik Simpan. Semua tampilan aplikasi akan otomatis bersih dan siap diisi data baru. Jika ingin melihat data tahun lalu, cukup ganti kembali tahunnya ke 2025/2026.
                </div>

            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById("menu-toggle").addEventListener("click", function(e) { 
            e.preventDefault(); document.getElementById("wrapper").classList.toggle("toggled"); 
        });
    </script>
</body>
</html>