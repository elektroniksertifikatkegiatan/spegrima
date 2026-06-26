<?php
session_start();
require_once '../config/koneksi.php';

// Pastikan hanya admin yang bisa masuk
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php"); exit;
}

// Injeksi Tahun Pelajaran Aktif
$tahun_aktif = $_SESSION['tahun_aktif'] ?? '2025/2026';

// Ambil Nama Aplikasi dari database
try {
    $stmtApp = $conn->query("SELECT nama_aplikasi FROM pengaturan WHERE id = 1");
    $app = $stmtApp->fetch();
    $nama_aplikasi = !empty($app['nama_aplikasi']) ? $app['nama_aplikasi'] : 'SINAR SPEGRIMA';
} catch (PDOException $e) {
    $nama_aplikasi = 'SINAR SPEGRIMA';
}

$hari_ini = date('Y-m-d');

// 1. Ambil Total Guru (Data Master, tidak difilter tahun)
try {
    $stmtGuru = $conn->query("SELECT COUNT(*) FROM guru");
    $total_guru = $stmtGuru->fetchColumn() ?: 0;
} catch (Exception $e) { $total_guru = 0; }

// 2. Ambil Statistik Absensi Hari Ini (DIFILTER TAHUN AKTIF)
$hadir_today = 0; $sakit_today = 0; $izin_today = 0; $alpa_today = 0;
try {
    $stmtAbsen = $conn->prepare("SELECT status, COUNT(*) as total FROM absensi WHERE tanggal = ? AND tahun_pelajaran = ? GROUP BY status");
    $stmtAbsen->execute([$hari_ini, $tahun_aktif]);
    $data_absen = $stmtAbsen->fetchAll(PDO::FETCH_ASSOC);

    foreach($data_absen as $row) {
        if($row['status'] == 'Hadir') { $hadir_today = $row['total']; }
        elseif($row['status'] == 'Sakit') { $sakit_today = $row['total']; }
        elseif($row['status'] == 'Izin') { $izin_today = $row['total']; }
        elseif($row['status'] == 'Alpa') { $alpa_today = $row['total']; }
    }
} catch (Exception $e) { }
$tidak_hadir_today = $sakit_today + $izin_today + $alpa_today;

// 3. Ambil Total Jurnal Terisi Hari Ini (DIFILTER TAHUN AKTIF)
try {
    $stmtJurnal = $conn->prepare("SELECT COUNT(*) FROM jurnal_mengajar WHERE tanggal = ? AND tahun_pelajaran = ?");
    $stmtJurnal->execute([$hari_ini, $tahun_aktif]);
    $jurnal_today = $stmtJurnal->fetchColumn() ?: 0;
} catch (Exception $e) { $jurnal_today = 0; }

// 4. SIAPKAN DATA GRAFIK: 7 Hari Terakhir (DIFILTER TAHUN AKTIF)
$label_hari = [];
$grafik_hadir = [];
$grafik_sakit_izin = [];
$grafik_jurnal = [];

for ($i = 6; $i >= 0; $i--) {
    $tgl = date('Y-m-d', strtotime("-$i days"));
    $label_hari[] = date('d M', strtotime($tgl));
    
    try {
        $stmtH = $conn->prepare("SELECT COUNT(*) FROM absensi WHERE tanggal = ? AND status = 'Hadir' AND tahun_pelajaran = ?");
        $stmtH->execute([$tgl, $tahun_aktif]);
        $grafik_hadir[] = $stmtH->fetchColumn() ?: 0;

        $stmtTH = $conn->prepare("SELECT COUNT(*) FROM absensi WHERE tanggal = ? AND status IN ('Sakit', 'Izin', 'Alpa') AND tahun_pelajaran = ?");
        $stmtTH->execute([$tgl, $tahun_aktif]);
        $grafik_sakit_izin[] = $stmtTH->fetchColumn() ?: 0;

        $stmtJ = $conn->prepare("SELECT COUNT(*) FROM jurnal_mengajar WHERE tanggal = ? AND tahun_pelajaran = ?");
        $stmtJ->execute([$tgl, $tahun_aktif]);
        $grafik_jurnal[] = $stmtJ->fetchColumn() ?: 0;
    } catch (Exception $e) {
        $grafik_hadir[] = 0; $grafik_sakit_izin[] = 0; $grafik_jurnal[] = 0;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - <?= htmlspecialchars($nama_aplikasi); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { font-family: 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; background-color: #f4f7f6; overflow-x: hidden; }
        #wrapper { display: flex; width: 100%; align-items: stretch; }
        #sidebar-wrapper { min-width: 260px; max-width: 260px; background: linear-gradient(180deg, #0A2647 0%, #144272 100%); color: #fff; min-height: 100vh; transition: all 0.3s ease-in-out; box-shadow: 4px 0 10px rgba(0,0,0,0.1); z-index: 1000; overflow-y: auto; padding-bottom: 80px; }
        #sidebar-wrapper::-webkit-scrollbar { width: 5px; }
        #sidebar-wrapper::-webkit-scrollbar-thumb { background-color: rgba(255,255,255,0.2); border-radius: 10px; }
        #sidebar-wrapper::-webkit-scrollbar-track { background: transparent; }
        .sidebar-heading { padding: 1.5rem 1.25rem; font-size: 1.5rem; font-weight: 700; border-bottom: 1px solid rgba(255,255,255,0.1); display: flex; align-items: center; }
        .list-group-item { background-color: transparent; color: rgba(255, 255, 255, 0.7); border: none; padding: 15px 25px; font-size: 1.05rem; font-weight: 500; transition: all 0.2s ease; display: block; text-decoration: none; }
        .list-group-item i { width: 25px; font-size: 1.1rem; margin-right: 10px; }
        .list-group-item:hover, .list-group-item.active { color: #fff; background-color: rgba(255, 255, 255, 0.15); border-left: 4px solid #60a5fa; padding-left: 21px; }
        #page-content-wrapper { width: 100%; transition: all 0.3s ease-in-out; }
        .topbar { background-color: #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.05); padding: 15px 30px; }
        .btn-toggle { background: transparent; border: none; font-size: 1.5rem; color: #0A2647; cursor: pointer; }
        @media (max-width: 768px) { 
            #sidebar-wrapper { margin-left: -260px; position: fixed; top: 0; bottom: 0; height: 100%; z-index: 9999; } 
            #wrapper.toggled #sidebar-wrapper { margin-left: 0; } 
        }
        .widget-card { border: none; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); transition: transform 0.3s; overflow: hidden; }
        .widget-card:hover { transform: translateY(-5px); }
        .widget-icon { width: 60px; height: 60px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; color: #fff; }
        .bg-gradient-blue { background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%); }
        .bg-gradient-green { background: linear-gradient(135deg, #198754 0%, #146c43 100%); }
        .bg-gradient-orange { background: linear-gradient(135deg, #fd7e14 0%, #e85e0c 100%); }
        .bg-gradient-purple { background: linear-gradient(135deg, #6f42c1 0%, #59359a 100%); }
        .chart-container { background: #fff; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); padding: 20px; margin-bottom: 25px; }
    </style>
</head>
<body>
    <div id="wrapper">
        <div id="sidebar-wrapper">
            <div class="sidebar-heading">
                <img src="../logo.png?v=<?= time() ?>" alt="Logo" width="35" height="35" class="me-2 rounded bg-white p-1" onerror="this.outerHTML='<i class=\'fas fa-school\'></i>'">
                <span style="font-size: 1.1rem; white-space: normal; word-break: break-word; line-height: 1.2; flex: 1;"><?= htmlspecialchars($nama_aplikasi); ?></span>
            </div>
            <div class="list-group list-group-flush mt-3">
                <small class="text-uppercase px-4 pb-2 text-white-50" style="font-size: 0.75rem;">Menu Utama</small>
                <a href="dashboard.php" class="list-group-item active"><i class="fas fa-home"></i> Dashboard</a>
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
                <a href="pengaturan.php" class="list-group-item"><i class="fas fa-map-marked-alt"></i> Pengaturan Sistem</a>
                <a href="edit_profil.php" class="list-group-item"><i class="fas fa-user-cog"></i> Edit Profil & Logo</a>
                <div class="mt-4 px-4 pb-4"><a href="../logout.php" class="btn btn-danger w-100" style="border-radius: 8px;"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></div>
            </div>
        </div>

        <div id="page-content-wrapper">
            <nav class="topbar d-flex justify-content-between align-items-center">
                <button class="btn-toggle" id="menu-toggle"><i class="fas fa-bars"></i></button>
                <div class="d-flex align-items-center">
                    <span class="me-3 fw-bold text-dark"><i class="fas fa-user-shield text-primary me-2"></i> Administrator</span>
                </div>
            </nav>

            <div class="container-fluid px-4 py-4">
                <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
                    <div>
                        <h3 class="fw-bold mb-0 mt-2" style="color: #0A2647;">Dashboard Statistik</h3>
                        <span class="badge bg-primary fs-6 mt-2"><i class="fas fa-calendar-alt me-1"></i> T.P. <?= htmlspecialchars($tahun_aktif); ?></span>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card widget-card h-100">
                            <div class="card-body d-flex align-items-center">
                                <div class="widget-icon bg-gradient-blue me-3"><i class="fas fa-users"></i></div>
                                <div><h6 class="text-muted fw-bold mb-1">Total Guru Valid</h6><h2 class="fw-bold mb-0 text-dark"><?= $total_guru; ?></h2></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card widget-card h-100">
                            <div class="card-body d-flex align-items-center">
                                <div class="widget-icon bg-gradient-green me-3"><i class="fas fa-user-check"></i></div>
                                <div><h6 class="text-muted fw-bold mb-1">Hadir Hari Ini</h6><h2 class="fw-bold mb-0 text-success"><?= $hadir_today; ?></h2></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card widget-card h-100">
                            <div class="card-body d-flex align-items-center">
                                <div class="widget-icon bg-gradient-orange me-3"><i class="fas fa-user-clock"></i></div>
                                <div><h6 class="text-muted fw-bold mb-1">Sakit/Izin/Alpa</h6><h2 class="fw-bold mb-0 text-warning"><?= $tidak_hadir_today; ?></h2></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card widget-card h-100">
                            <div class="card-body d-flex align-items-center">
                                <div class="widget-icon bg-gradient-purple me-3"><i class="fas fa-book"></i></div>
                                <div><h6 class="text-muted fw-bold mb-1">Jurnal Terisi Hari Ini</h6><h2 class="fw-bold mb-0" style="color: #6f42c1;"><?= $jurnal_today; ?></h2></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-lg-8">
                        <div class="chart-container">
                            <h5 class="fw-bold text-dark mb-4"><i class="fas fa-chart-bar text-primary me-2"></i> Tren Kehadiran & Jurnal (7 Hari Terakhir)</h5>
                            <canvas id="barChart" height="100"></canvas>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="chart-container h-100 d-flex flex-column">
                            <h5 class="fw-bold text-dark mb-4"><i class="fas fa-chart-pie text-success me-2"></i> Proporsi Absensi Hari Ini</h5>
                            <div style="flex-grow: 1; display: flex; align-items: center; justify-content: center;">
                                <canvas id="donutChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById("menu-toggle").addEventListener("click", function(e) { e.preventDefault(); document.getElementById("wrapper").classList.toggle("toggled"); });
        
        const labelHari = <?= json_encode($label_hari); ?>;
        const dataHadir = <?= json_encode($grafik_hadir); ?>;
        const dataTidakHadir = <?= json_encode($grafik_sakit_izin); ?>;
        const dataJurnal = <?= json_encode($grafik_jurnal); ?>;

        const ctxBar = document.getElementById('barChart').getContext('2d');
        new Chart(ctxBar, {
            type: 'bar',
            data: {
                labels: labelHari,
                datasets: [
                    { label: 'Guru Hadir', data: dataHadir, backgroundColor: 'rgba(25, 135, 84, 0.8)', borderRadius: 5 },
                    { label: 'Tidak Hadir', data: dataTidakHadir, backgroundColor: 'rgba(253, 126, 20, 0.8)', borderRadius: 5 },
                    { label: 'Jurnal Terisi', data: dataJurnal, type: 'line', borderColor: '#6f42c1', backgroundColor: '#6f42c1', borderWidth: 3, tension: 0.3, fill: false }
                ]
            },
            options: { responsive: true, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }, plugins: { legend: { position: 'top' } } }
        });

        const ctxDonut = document.getElementById('donutChart').getContext('2d');
        const belumAbsen = <?= ($total_guru - $hadir_today - $sakit_today - $izin_today); ?>;
        new Chart(ctxDonut, {
            type: 'doughnut',
            data: {
                labels: ['Hadir', 'Sakit', 'Izin', 'Alpa / Belum Absen'],
                datasets: [{
                    data: [<?= $hadir_today; ?>, <?= $sakit_today; ?>, <?= $izin_today; ?>, (belumAbsen > 0 ? belumAbsen : 0)],
                    backgroundColor: ['#198754', '#ffc107', '#0dcaf0', '#dc3545'], borderWidth: 0, hoverOffset: 4
                }]
            },
            options: { responsive: true, cutout: '65%', plugins: { legend: { position: 'bottom' } } }
        });
    </script>
</body>
</html>