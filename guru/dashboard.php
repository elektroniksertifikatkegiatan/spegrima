<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../login.php");
    exit;
}

// INJEKSI GLOBAL TAHUN PELAJARAN
$tahun_aktif = $_SESSION['tahun_aktif'] ?? '2025/2026';

// Ambil data guru beserta username
$stmt = $conn->prepare("SELECT g.*, u.username FROM guru g JOIN users u ON g.user_id = u.id WHERE g.user_id = :user_id");
$stmt->execute([':user_id' => $_SESSION['user_id']]);
$guru = $stmt->fetch();

$foto_profil = !empty($guru['foto_profil']) ? "../admin/proxy_foto.php?id=" . $guru['foto_profil'] : "https://ui-avatars.com/api/?name=" . urlencode($guru['nama_lengkap'] ?? 'Guru') . "&background=0D8ABC&color=fff&size=128";

$logo_path = '../logo.png';
$logo_version = file_exists($logo_path) ? filemtime($logo_path) : '1';

$nama_aplikasi = 'SINAR SPEGRIMA';
$stmtApp = $conn->query("SELECT nama_aplikasi FROM pengaturan WHERE id = 1 LIMIT 1");
if ($stmtApp) {
    $app = $stmtApp->fetch();
    if (!empty($app['nama_aplikasi'])) {
        $nama_aplikasi = htmlspecialchars($app['nama_aplikasi']);
    }
}

// =========================================================================
// ALGORITMA FILTER KELAS & STATISTIK KHUSUS GURU INI
// =========================================================================
$kelas_diajar_teks = $guru['kelas_diajar'] ?? '';

$kelas_stmt = $conn->query("SELECT * FROM kelas");
$semua_kelas = $kelas_stmt->fetchAll();

$kelas_id_array = [];
$kelas_array = array_map('trim', explode(',', strtolower($kelas_diajar_teks)));

foreach ($semua_kelas as $k) {
    $nama_k = strtolower(trim($k['nama_kelas']));
    if (in_array($nama_k, $kelas_array)) {
        $kelas_id_array[] = $k['id'];
    } else if (!empty(trim($kelas_diajar_teks)) && stripos($kelas_diajar_teks, trim($k['nama_kelas'])) !== false) {
        if (!in_array($k['id'], $kelas_id_array)) {
            $kelas_id_array[] = $k['id'];
        }
    }
}

$total_kelas = count($kelas_id_array);

$total_siswa = 0;
if ($total_kelas > 0) {
    $inQuery = implode(',', array_fill(0, count($kelas_id_array), '?'));
    // Hanya hitung siswa pada Tahun Pelajaran Aktif
    $stmtSiswa = $conn->prepare("SELECT COUNT(*) as total FROM siswa WHERE kelas_id IN ($inQuery) AND tahun_pelajaran = ?");
    $params = $kelas_id_array;
    $params[] = $tahun_aktif;
    $stmtSiswa->execute($params);
    $total_siswa = $stmtSiswa->fetch()['total'] ?? 0;
}

$qAbsenSiswa = $conn->prepare("SELECT COUNT(*) as total FROM absensi_siswa WHERE guru_id = ? AND tanggal = ? AND tahun_pelajaran = ?");
$qAbsenSiswa->execute([$guru['id'] ?? 0, date('Y-m-d'), $tahun_aktif]);
$total_absen_siswa = $qAbsenSiswa ? $qAbsenSiswa->fetch()['total'] : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Guru - <?= $nama_aplikasi; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', Roboto, Arial, sans-serif; background-color: #f4f7f6; overflow-x: hidden; }
        #wrapper { display: flex; width: 100%; align-items: stretch; }
        #sidebar-wrapper { min-width: 260px; max-width: 260px; background: linear-gradient(180deg, #0A2647 0%, #144272 100%); color: #fff; min-height: 100vh; transition: all 0.3s; box-shadow: 4px 0 10px rgba(0,0,0,0.1); z-index: 1000; overflow-y: auto; padding-bottom: 80px; }
        #sidebar-wrapper::-webkit-scrollbar { width: 5px; }
        #sidebar-wrapper::-webkit-scrollbar-thumb { background-color: rgba(255,255,255,0.2); border-radius: 10px; }
        #sidebar-wrapper::-webkit-scrollbar-track { background: transparent; }
        .sidebar-heading { padding: 1.5rem 1.25rem; font-size: 1.3rem; font-weight: 700; border-bottom: 1px solid rgba(255,255,255,0.1); display: flex; align-items: center; }
        .list-group-item { background-color: transparent; color: rgba(255, 255, 255, 0.7); border: none; padding: 15px 25px; font-size: 1.05rem; font-weight: 500; transition: all 0.2s ease; display: block; text-decoration: none; }
        .list-group-item i { width: 25px; font-size: 1.1rem; margin-right: 10px; }
        .list-group-item:hover, .list-group-item.active { color: #fff; background-color: rgba(255, 255, 255, 0.15); border-left: 4px solid #60a5fa; padding-left: 21px; }
        #page-content-wrapper { width: 100%; min-width: 0; transition: all 0.3s; overflow: hidden; }
        .topbar { background-color: #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.05); padding: 15px 30px; }
        .btn-toggle { background: transparent; border: none; font-size: 1.5rem; color: #0A2647; cursor: pointer; }
        
        .premium-card { border: none; box-shadow: 0 5px 15px rgba(0,0,0,0.03); border-radius: 15px; background-color: #fff; transition: all 0.3s ease; height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; }
        .premium-card:hover { transform: translateY(-5px); box-shadow: 0 10px 25px rgba(0,0,0,0.08); }
        .icon-box { width: 60px; height: 60px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.6rem; color: #fff; margin-bottom: 15px; }
        
        .stat-card { border: none; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.02); transition: all 0.3s; }
        
        .bg-absen { background: linear-gradient(135deg, #3b82f6, #2563eb); }
        .bg-rencana { background: linear-gradient(135deg, #8b5cf6, #6d28d9); }
        .bg-jurnal { background: linear-gradient(135deg, #10b981, #059669); }
        .bg-siswa { background: linear-gradient(135deg, #f59e0b, #d97706); }
        .bg-rekap { background: linear-gradient(135deg, #0ea5e9, #0369a1); }
        .bg-nilai { background: linear-gradient(135deg, #ec4899, #be185d); }
        .bg-profil { background: linear-gradient(135deg, #6b7280, #374151); }
        
        @media (max-width: 768px) { #sidebar-wrapper { margin-left: -260px; position: fixed; top: 0; bottom: 0; height: 100%; z-index: 9999; } #wrapper.toggled #sidebar-wrapper { margin-left: 0; } }
    </style>
</head>
<body>
    <div id="wrapper">
        <div id="sidebar-wrapper">
            <div class="sidebar-heading">
                <img src="../logo.png?v=<?= $logo_version ?>" alt="Logo" width="35" height="35" class="me-2 rounded bg-white p-1" onerror="this.outerHTML='<i class=\'fas fa-school\'></i>'">
                <span style="font-size: 1.1rem; white-space: normal; word-break: break-word; line-height: 1.2; flex: 1;"><?= $nama_aplikasi; ?></span>
            </div>
            <div class="list-group list-group-flush mt-3">
                <small class="text-uppercase px-4 pb-2 text-white-50" style="font-size: 0.75rem;">Menu Utama</small>
                <a href="dashboard.php" class="list-group-item active"><i class="fas fa-home"></i> Dashboard</a>
                <a href="absensi_siswa.php" class="list-group-item"><i class="fas fa-user-check"></i> Input Absensi</a>
                <a href="rekap_absensi_siswa.php" class="list-group-item"><i class="fas fa-calendar-alt"></i> Rekap Absensi</a>
                <a href="penilaian_siswa.php" class="list-group-item"><i class="fas fa-star"></i> Penilaian Siswa</a>
                
                <small class="text-uppercase px-4 pb-2 pt-4 text-white-50" style="font-size: 0.75rem;">Aktivitas Mandiri</small>
                <a href="absensi.php" class="list-group-item"><i class="fas fa-camera"></i> Absen Kehadiran</a>
                <a href="rencana_pembelajaran.php" class="list-group-item"><i class="fas fa-file-alt"></i> Rencana Pembelajaran</a>
                <a href="jurnal.php" class="list-group-item"><i class="fas fa-book-open"></i> Jurnal Mengajar</a>
                <a href="profil.php" class="list-group-item"><i class="fas fa-user-edit"></i> Edit Profil</a>

                <div class="mt-4 px-4 pb-4">
                    <a href="../logout.php" class="btn btn-danger w-100" style="border-radius: 8px;"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
                </div>
            </div>
        </div>

        <div id="page-content-wrapper">
            <nav class="topbar d-flex justify-content-between align-items-center">
                <button class="btn-toggle" id="menu-toggle"><i class="fas fa-bars"></i></button>
                <div class="d-flex align-items-center">
                    <span class="me-3 fw-bold text-dark"><i class="fas fa-chalkboard-teacher text-primary me-2"></i> <?= htmlspecialchars($guru['nama_lengkap'] ?? 'Guru'); ?></span>
                    <img src="<?= $foto_profil; ?>" alt="Profil" class="rounded-circle bg-light border p-1" width="40" height="40">
                </div>
            </nav>

            <div class="container-fluid px-4 py-4">
                <div class="bg-white rounded-3 p-4 shadow-sm mb-4 d-flex justify-content-between align-items-center flex-wrap gap-3" style="border-left: 5px solid #0A2647;">
                    <div>
                        <h4 class="fw-bold mb-1" style="color: #0A2647;">Selamat Datang Kembali, <?= htmlspecialchars($guru['nama_lengkap'] ?? 'Guru'); ?>!</h4>
                        <p class="text-muted mb-0 small">Sistem informasi manajemen guru & pemantauan akademik kelas secara terintegrasi.</p>
                    </div>
                    <div class="text-md-end d-flex flex-column gap-2 align-items-end">
                        <span class="badge bg-primary px-3 py-2 rounded-pill shadow-sm"><i class="far fa-calendar-alt me-2"></i><?= date('d-m-Y'); ?></span>
                        <span class="badge bg-success bg-opacity-25 text-success px-3 py-2 rounded-pill fw-bold"><i class="fas fa-star me-2"></i>T.P. <?= htmlspecialchars($tahun_aktif); ?></span>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-sm-6 col-md-4">
                        <div class="card stat-card bg-white p-3 border-start border-primary border-4">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <h6 class="text-muted fw-semibold small mb-1">Kelas Diampu</h6>
                                    <h3 class="fw-bold text-dark mb-0"><?= $total_kelas; ?></h3>
                                </div>
                                <div class="text-primary fs-2 opacity-50"><i class="fas fa-school"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-md-4">
                        <div class="card stat-card bg-white p-3 border-start border-warning border-4">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <h6 class="text-muted fw-semibold small mb-1">Siswa Diampu (Tahun Ini)</h6>
                                    <h3 class="fw-bold text-dark mb-0"><?= $total_siswa; ?></h3>
                                </div>
                                <div class="text-warning fs-2 opacity-50"><i class="fas fa-users"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card stat-card bg-white p-3 border-start border-success border-4">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <h6 class="text-muted fw-semibold small mb-1">Siswa Terabsen Hari Ini</h6>
                                    <h3 class="fw-bold text-dark mb-0"><?= $total_absen_siswa; ?></h3>
                                </div>
                                <div class="text-success fs-2 opacity-50"><i class="fas fa-user-check"></i></div>
                            </div>
                        </div>
                    </div>
                </div>

                <h5 class="fw-bold text-muted mb-3"><i class="fas fa-th-large me-2"></i> Fitur Utama Aplikasi</h5>
                
                <div class="row g-4">
                    <div class="col-sm-6 col-md-4">
                        <a href="absensi.php" class="text-decoration-none">
                            <div class="card premium-card text-center p-4">
                                <div class="icon-box bg-absen shadow-sm"><i class="fas fa-camera"></i></div>
                                <h5 class="fw-bold text-dark">Absensi Mandiri</h5>
                                <p class="text-muted small mb-0 text-center">Catat foto kehadiran & kepulangan Anda dengan GPS mandiri.</p>
                            </div>
                        </a>
                    </div>
                    <div class="col-sm-6 col-md-4">
                        <a href="rencana_pembelajaran.php" class="text-decoration-none">
                            <div class="card premium-card text-center p-4">
                                <div class="icon-box bg-rencana shadow-sm"><i class="fas fa-file-alt"></i></div>
                                <h5 class="fw-bold text-dark">Rencana Pembelajaran</h5>
                                <p class="text-muted small mb-0 text-center">Susun modul ajar dan target materi pembelajaran kelas.</p>
                            </div>
                        </a>
                    </div>
                    <div class="col-sm-6 col-md-4">
                        <a href="jurnal.php" class="text-decoration-none">
                            <div class="card premium-card text-center p-4">
                                <div class="icon-box bg-jurnal shadow-sm"><i class="fas fa-book-open"></i></div>
                                <h5 class="fw-bold text-dark">Jurnal Mengajar</h5>
                                <p class="text-muted small mb-0 text-center">Isi laporan materi, jam, dan kelas mengajar secara *real-time*.</p>
                            </div>
                        </a>
                    </div>
                    <div class="col-sm-6 col-md-4">
                        <a href="absensi_siswa.php" class="text-decoration-none">
                            <div class="card premium-card text-center p-4">
                                <div class="icon-box bg-siswa shadow-sm"><i class="fas fa-user-check"></i></div>
                                <h5 class="fw-bold text-dark">Absensi Siswa</h5>
                                <p class="text-muted small mb-0 text-center">Kelola data presensi harian siswa berdasarkan pembagian kelas.</p>
                            </div>
                        </a>
                    </div>
                    <div class="col-sm-6 col-md-4">
                        <a href="rekap_absensi_siswa.php" class="text-decoration-none">
                            <div class="card premium-card text-center p-4">
                                <div class="icon-box bg-rekap shadow-sm"><i class="fas fa-calendar-alt"></i></div>
                                <h5 class="fw-bold text-dark">Rekap Absensi Siswa</h5>
                                <p class="text-muted small mb-0 text-center">Unduh rekapitulasi data kehadiran siswa bulanan / semester.</p>
                            </div>
                        </a>
                    </div>
                    <div class="col-sm-6 col-md-4">
                        <a href="penilaian_siswa.php" class="text-decoration-none">
                            <div class="card premium-card text-center p-4">
                                <div class="icon-box bg-nilai shadow-sm"><i class="fas fa-star"></i></div>
                                <h5 class="fw-bold text-dark">Penilaian Siswa</h5>
                                <p class="text-muted small mb-0 text-center">Input matriks nilai formatif, sumatif, project, & unjuk kerja rapor.</p>
                            </div>
                        </a>
                    </div>
                    <div class="col-sm-6 col-md-4">
                        <a href="profil.php" class="text-decoration-none">
                            <div class="card premium-card text-center p-4">
                                <div class="icon-box bg-profil shadow-sm"><i class="fas fa-user-edit"></i></div>
                                <h5 class="fw-bold text-dark">Pengaturan Profil</h5>
                                <p class="text-muted small mb-0 text-center">Ubah foto profil, password akun, mata pelajaran, dan kelas diajar.</p>
                            </div>
                        </a>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script>
        document.getElementById("menu-toggle").addEventListener("click", function(e) {
            e.preventDefault();
            document.getElementById("wrapper").classList.toggle("toggled");
        });
    </script>
</body>
</html>