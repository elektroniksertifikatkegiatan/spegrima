<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { 
    header("Location: ../login.php"); exit; 
}

$tahun_aktif = $_SESSION['tahun_aktif'] ?? '2025/2026';

// Ambil Nama Aplikasi
$stmtApp = $conn->query("SELECT nama_aplikasi FROM pengaturan WHERE id = 1");
$app = $stmtApp->fetch();
$nama_aplikasi = !empty($app['nama_aplikasi']) ? $app['nama_aplikasi'] : 'SINAR SPEGRIMA';

// Ambil Daftar Guru untuk Dropdown Filter
$stmtGuru = $conn->query("SELECT id, nama_lengkap FROM guru ORDER BY nama_lengkap ASC");
$list_guru = $stmtGuru->fetchAll();

// Filter Pencarian
$filter_mulai  = isset($_GET['mulai']) ? $_GET['mulai'] : date('Y-m-01');
$filter_sampai = isset($_GET['sampai']) ? $_GET['sampai'] : date('Y-m-t');
$filter_nama   = isset($_GET['nama']) ? trim($_GET['nama']) : '';

// FILTER TAHUN PELAJARAN AKTIF
$sql = "SELECT j.*, g.nama_lengkap FROM jurnal_mengajar j JOIN guru g ON j.guru_id = g.id WHERE j.tahun_pelajaran = :tahun_aktif AND j.tanggal BETWEEN :mulai AND :sampai";
$params = [':tahun_aktif' => $tahun_aktif, ':mulai' => $filter_mulai, ':sampai' => $filter_sampai];

if (!empty($filter_nama)) {
    $sql .= " AND g.nama_lengkap LIKE :nama";
    $params[':nama'] = "%$filter_nama%";
}

$sql .= " ORDER BY j.tanggal DESC, g.nama_lengkap ASC";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$data_jurnal = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Jurnal Mengajar - <?= htmlspecialchars($nama_aplikasi); ?></title>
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
        .table-jurnal { min-width: 1400px; } 
        .table th, .table td { vertical-align: top; font-size: 0.95rem; }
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
                <a href="laporan_rencana.php" class="list-group-item"><i class="fas fa-file-alt"></i> Laporan Rencana Belajar</a>
                <a href="laporan_jurnal.php" class="list-group-item active"><i class="fas fa-book-open"></i> Laporan Jurnal</a>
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
                        <h3 class="fw-bold mb-0" style="color: #0A2647;"><i class="fas fa-book-open text-primary me-2"></i> Laporan Jurnal Mengajar</h3>
                        <span class="badge bg-primary fs-6 mt-2 shadow-sm"><i class="fas fa-calendar-alt me-1"></i> T.P. <?= htmlspecialchars($tahun_aktif); ?></span>
                    </div>
                    <div class="mt-2 mt-md-0 d-flex gap-2">
                        <a href="cetak_jurnal.php?mulai=<?= $filter_mulai; ?>&sampai=<?= $filter_sampai; ?>&nama=<?= urlencode($filter_nama); ?>" target="_blank" class="btn btn-danger rounded-pill px-4 shadow-sm">
                            <i class="fas fa-file-pdf me-1"></i> Cetak PDF
                        </a>
                        <a href="export_excel_jurnal.php?mulai=<?= $filter_mulai; ?>&sampai=<?= $filter_sampai; ?>&nama=<?= urlencode($filter_nama); ?>" class="btn btn-success rounded-pill px-4 shadow-sm">
                            <i class="fas fa-file-excel me-1"></i> Export Excel
                        </a>
                    </div>
                </div>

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

                <div class="card card-custom bg-white p-3 shadow-sm">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered align-middle mb-0 table-jurnal">
                            <thead class="table-light text-center">
                                <tr>
                                    <th style="width: 50px;">No</th>
                                    <th style="width: 100px;">Tanggal</th>
                                    <th class="text-start" style="width: 200px;">Nama Guru</th>
                                    <th style="width: 150px;">Kelas & Mapel</th>
                                    <th class="text-start" style="width: 250px;">Materi Diajarkan</th>
                                    <th style="width: 120px;">Ketercapaian</th>
                                    <th style="width: 120px;">Kehadiran</th>
                                    <th class="text-start" style="width: 250px;">Hambatan & Solusi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($data_jurnal)): ?>
                                    <tr><td colspan="8" class="text-center text-muted py-4">Belum ada data jurnal mengajar untuk T.P <?= htmlspecialchars($tahun_aktif); ?>.</td></tr>
                                <?php endif; ?>
                                
                                <?php $no=1; foreach($data_jurnal as $row): ?>
                                <tr>
                                    <td class="text-center fw-bold"><?= $no++; ?></td>
                                    <td class="text-center"><b><?= date('d/m/Y', strtotime($row['tanggal'])); ?></b></td>
                                    <td class="text-start">
                                        <b style="color: #144272;"><?= htmlspecialchars($row['nama_lengkap']); ?></b>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-secondary mb-1">Kelas <?= htmlspecialchars($row['kelas']); ?></span><br>
                                        <small class="fw-bold"><?= htmlspecialchars($row['mata_pelajaran']); ?></small>
                                    </td>
                                    <td style="white-space: normal;">
                                        <small><?= nl2br(htmlspecialchars($row['materi'])); ?></small>
                                    </td>
                                    <td class="text-center" style="white-space: normal;">
                                        <span class="badge bg-info text-dark w-100 py-2" style="white-space: normal;">
                                            <?= htmlspecialchars($row['ketercapaian']); ?>
                                        </span>
                                    </td>
                                    <td class="text-center" style="white-space: normal;">
                                        <small class="fw-bold"><?= nl2br(htmlspecialchars($row['kehadiran'])); ?></small>
                                    </td>
                                    <td style="white-space: normal;">
                                        <small class="text-danger d-block border-bottom pb-1 mb-1"><b>Kendala:</b> <?= nl2br(htmlspecialchars($row['hambatan'] ?: '-')); ?></small>
                                        <small class="text-success d-block"><b>Solusi:</b> <?= nl2br(htmlspecialchars($row['solusi'] ?: '-')); ?></small>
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

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById("menu-toggle").addEventListener("click", function(e) { 
            e.preventDefault(); 
            document.getElementById("wrapper").classList.toggle("toggled"); 
        });
    </script>
</body>
</html>