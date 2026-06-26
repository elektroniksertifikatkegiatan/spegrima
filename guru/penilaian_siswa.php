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

$stmtGuru = $conn->prepare("SELECT * FROM guru WHERE user_id = ?");
$stmtGuru->execute([$_SESSION['user_id']]);
$guru = $stmtGuru->fetch();
$guru_id = $guru['id'];

// Ambil Daftar Kelas
$kelas_array = array_filter(array_map('trim', explode(',', $guru['kelas_diajar'])));
$kelas_list = [];
if (!empty($kelas_array)) {
    $inQuery = implode(',', array_fill(0, count($kelas_array), '?'));
    $stmtK = $conn->prepare("SELECT id, nama_kelas FROM kelas WHERE nama_kelas IN ($inQuery) ORDER BY nama_kelas ASC");
    $stmtK->execute($kelas_array);
    $kelas_list = $stmtK->fetchAll();
}

// Proses Simpan Penilaian
if (isset($_POST['simpan_nilai'])) {
    $kelas_id_post = $_POST['kelas_id'];
    $semester_post = $_POST['semester'];
    $nilai_data = $_POST['nilai'] ?? [];

    try {
        $conn->beginTransaction();
        foreach ($nilai_data as $siswa_id => $n) {
            $f1 = empty($n['f1']) ? 0 : $n['f1']; $f2 = empty($n['f2']) ? 0 : $n['f2'];
            $f3 = empty($n['f3']) ? 0 : $n['f3']; $f4 = empty($n['f4']) ? 0 : $n['f4'];
            $f5 = empty($n['f5']) ? 0 : $n['f5']; $f6 = empty($n['f6']) ? 0 : $n['f6'];
            $sum = empty($n['sumatif']) ? 0 : $n['sumatif'];
            
            $p1 = empty($n['p1']) ? 0 : $n['p1']; $p2 = empty($n['p2']) ? 0 : $n['p2'];
            $p3 = empty($n['p3']) ? 0 : $n['p3']; $p4 = empty($n['p4']) ? 0 : $n['p4'];
            $p5 = empty($n['p5']) ? 0 : $n['p5'];
            
            $unjuk = empty($n['unjuk_kerja']) ? 0 : $n['unjuk_kerja'];

            $stmtCek = $conn->prepare("SELECT id FROM penilaian WHERE siswa_id = ? AND guru_id = ? AND semester = ? AND tahun_pelajaran = ?");
            $stmtCek->execute([$siswa_id, $guru_id, $semester_post, $tahun_aktif]);
            $ada = $stmtCek->fetch();

            if ($ada) {
                $sql = "UPDATE penilaian SET formatif1=?, formatif2=?, formatif3=?, formatif4=?, formatif5=?, formatif6=?, sumatif=?, project1=?, project2=?, project3=?, project4=?, project5=?, unjuk_kerja=? WHERE id=?";
                $stmtUp = $conn->prepare($sql);
                $stmtUp->execute([$f1, $f2, $f3, $f4, $f5, $f6, $sum, $p1, $p2, $p3, $p4, $p5, $unjuk, $ada['id']]);
            } else {
                $sql = "INSERT INTO penilaian (siswa_id, guru_id, semester, formatif1, formatif2, formatif3, formatif4, formatif5, formatif6, sumatif, project1, project2, project3, project4, project5, unjuk_kerja, tahun_pelajaran) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $stmtIn = $conn->prepare($sql);
                $stmtIn->execute([$siswa_id, $guru_id, $semester_post, $f1, $f2, $f3, $f4, $f5, $f6, $sum, $p1, $p2, $p3, $p4, $p5, $unjuk, $tahun_aktif]);
            }
        }
        $conn->commit();
        $_SESSION['pesan'] = "<div class='alert alert-success shadow-sm'><i class='fas fa-check-circle me-2'></i> Data nilai berhasil disimpan untuk T.P $tahun_aktif!</div>";
    } catch (Exception $e) {
        $conn->rollBack();
        $_SESSION['pesan'] = "<div class='alert alert-danger shadow-sm'><i class='fas fa-times-circle me-2'></i> Gagal menyimpan: " . $e->getMessage() . "</div>";
    }
    header("Location: penilaian_siswa.php?kelas_id=$kelas_id_post&semester=$semester_post"); exit;
}

$kelas_terpilih = isset($_GET['kelas_id']) ? $_GET['kelas_id'] : '';
$semester_terpilih = isset($_GET['semester']) ? $_GET['semester'] : 'ganjil';

$data_siswa_nilai = [];
if (!empty($kelas_terpilih)) {
    $sqlNilai = "SELECT s.id as siswa_id, s.nama_siswa, s.nisn, s.jenis_kelamin, 
                        p.formatif1, p.formatif2, p.formatif3, p.formatif4, p.formatif5, p.formatif6,
                        p.sumatif, p.project1, p.project2, p.project3, p.project4, p.project5, p.unjuk_kerja 
                 FROM siswa s 
                 LEFT JOIN penilaian p ON s.id = p.siswa_id AND p.guru_id = :guru_id AND p.semester = :semester AND p.tahun_pelajaran = :tahun_aktif
                 WHERE s.kelas_id = :kelas_id AND s.tahun_pelajaran = :tahun_aktif 
                 ORDER BY s.nomor_absen ASC, s.nama_siswa ASC";
    $stmtN = $conn->prepare($sqlNilai);
    $stmtN->execute([':guru_id' => $guru_id, ':semester' => $semester_terpilih, ':kelas_id' => $kelas_terpilih, ':tahun_aktif' => $tahun_aktif]);
    $data_siswa_nilai = $stmtN->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penilaian Siswa - <?= htmlspecialchars($nama_aplikasi); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f4f7f6; font-family: 'Segoe UI', sans-serif; overflow-x: hidden; }
        #wrapper { display: flex; width: 100%; align-items: stretch; }
        #sidebar-wrapper { min-width: 260px; max-width: 260px; background: linear-gradient(180deg, #0A2647 0%, #144272 100%); color: #fff; min-height: 100vh; transition: all 0.3s; z-index: 1000; overflow-y: auto; padding-bottom: 80px; }
        #sidebar-wrapper::-webkit-scrollbar { width: 5px; }
        #sidebar-wrapper::-webkit-scrollbar-thumb { background-color: rgba(255,255,255,0.2); border-radius: 10px; }
        #sidebar-wrapper::-webkit-scrollbar-track { background: transparent; }
        .sidebar-heading { padding: 1.5rem 1.25rem; font-size: 1.3rem; font-weight: 700; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .list-group-item { background: transparent; color: rgba(255, 255, 255, 0.7); border: none; padding: 15px 25px; font-weight: 500; display: block; text-decoration: none;}
        .list-group-item i { width: 25px; margin-right: 10px; }
        .list-group-item:hover, .list-group-item.active { color: #fff; background: rgba(255, 255, 255, 0.15); border-left: 4px solid #60a5fa; padding-left: 21px; }
        #page-content-wrapper { flex: 1; width: 100%; min-width: 0; transition: all 0.3s; overflow-x: hidden; }
        .topbar { background: #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.05); padding: 15px 30px; }
        
        .table-responsive { width: 100%; overflow-x: auto; padding-bottom: 10px; -webkit-overflow-scrolling: touch; }
        .table-nilai { min-width: 1500px; } 
        .table th, .table td { vertical-align: middle; white-space: nowrap; font-size: 0.85rem; }
        .input-nilai { width: 50px; text-align: center; border: 1px solid #ced4da; border-radius: 4px; padding: 3px; font-weight: bold; }
        .input-rata { width: 60px; text-align: center; border: none; background: transparent; font-weight: 900; font-size: 0.95rem; }
        .input-nilai:focus { outline: none; border-color: #0d6efd; box-shadow: 0 0 0 0.2rem rgba(13,110,253,.25); }
        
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
                <a href="penilaian_siswa.php" class="list-group-item active"><i class="fas fa-star"></i> Penilaian Siswa</a>
                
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
                    <div>
                        <h3 class="fw-bold mb-0" style="color: #0A2647;"><i class="fas fa-star text-warning me-2"></i> Penilaian Siswa</h3>
                        <span class="badge bg-primary fs-6 mt-2 shadow-sm"><i class="fas fa-calendar-alt me-1"></i> T.P. <?= htmlspecialchars($tahun_aktif); ?></span>
                    </div>
                </div>

                <?php if (isset($_SESSION['pesan'])): ?>
                    <?= $_SESSION['pesan']; unset($_SESSION['pesan']); ?>
                <?php endif; ?>

                <div class="card border-0 shadow-sm rounded-3 p-3 mb-4">
                    <form method="GET" action="" class="row g-2 align-items-end">
                        <div class="col-md-5">
                            <label class="form-label fw-bold text-muted small">Pilih Kelas</label>
                            <select name="kelas_id" class="form-select" required>
                                <option value="">-- Pilih Kelas --</option>
                                <?php foreach($kelas_list as $k): ?>
                                    <option value="<?= $k['id']; ?>" <?= ($k['id'] == $kelas_terpilih) ? 'selected' : ''; ?>><?= htmlspecialchars($k['nama_kelas']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label fw-bold text-muted small">Semester</label>
                            <select name="semester" class="form-select">
                                <option value="ganjil" <?= ($semester_terpilih == 'ganjil') ? 'selected' : ''; ?>>Semester Ganjil</option>
                                <option value="genap" <?= ($semester_terpilih == 'genap') ? 'selected' : ''; ?>>Semester Genap</option>
                            </select>
                        </div>
                        <div class="col-md-2 d-grid">
                            <button type="submit" class="btn btn-primary shadow-sm fw-bold"><i class="fas fa-search me-1"></i> Tampilkan</button>
                        </div>
                    </form>
                </div>

                <?php if (!empty($kelas_terpilih)): ?>
                
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card bg-white p-3 shadow-sm h-100 border-start border-success border-4">
                            <h5 class="fw-bold text-success mb-2"><i class="fas fa-file-download me-2"></i> Langkah 1: Unduh Template Excel</h5>
                            <p class="text-muted small">Dapatkan master template Excel otomatis yang terisi daftar nama siswa kelas ini.</p>
                            <div class="mt-auto">
                                <a href="download_template_nilai.php?kelas_id=<?= $kelas_terpilih; ?>&semester=<?= $semester_terpilih; ?>" class="btn btn-success fw-bold rounded-pill shadow-sm text-white px-4">
                                    <i class="fas fa-file-excel me-2"></i> Unduh Berkas CSV
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card bg-white p-3 shadow-sm h-100 border-start border-primary border-4">
                            <h5 class="fw-bold text-primary mb-2"><i class="fas fa-file-upload me-2"></i> Langkah 2: Import Nilai</h5>
                            <p class="text-muted small">Unggah template yang sudah diisi nilai untuk diproses secara massal oleh sistem.</p>
                            <form method="POST" action="proses_import_nilai.php" enctype="multipart/form-data" class="row g-2 align-items-center mt-2">
                                <input type="hidden" name="kelas_id" value="<?= htmlspecialchars($kelas_terpilih); ?>">
                                <input type="hidden" name="semester" value="<?= htmlspecialchars($semester_terpilih); ?>">
                                <div class="col-8">
                                    <input type="file" name="file_excel" class="form-control form-control-sm border-primary" accept=".csv" required>
                                </div>
                                <div class="col-4 d-grid">
                                    <button type="submit" name="import_excel" class="btn btn-primary btn-sm fw-bold shadow-sm rounded-pill"><i class="fas fa-upload me-1"></i> Unggah Data</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm rounded-3 p-3">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="alert alert-info border-0 shadow-sm mb-0 small py-2 flex-grow-1 me-3">
                            <i class="fas fa-info-circle me-1"></i> Input nilai dapat dilakukan manual di bawah ini, Kolom Rata-rata akan dihitung otomatis.
                        </div>
                        <div class="text-end" style="min-width: 200px;">
                            <a href="cetak_rekap_nilai.php?kelas_id=<?= $kelas_terpilih; ?>&semester=<?= $semester_terpilih; ?>" target="_blank" class="btn btn-danger btn-sm fw-bold shadow-sm me-1"><i class="fas fa-file-pdf"></i> PDF</a>
                            <a href="export_rekap_nilai.php?kelas_id=<?= $kelas_terpilih; ?>&semester=<?= $semester_terpilih; ?>" target="_blank" class="btn btn-success btn-sm fw-bold shadow-sm"><i class="fas fa-file-excel"></i> Excel</a>
                        </div>
                    </div>

                    <form method="POST" action="">
                        <input type="hidden" name="kelas_id" value="<?= htmlspecialchars($kelas_terpilih); ?>">
                        <input type="hidden" name="semester" value="<?= htmlspecialchars($semester_terpilih); ?>">
                        
                        <div class="table-responsive mb-3">
                            <table class="table table-hover table-bordered align-middle text-center mb-0 table-nilai table-sm">
                                <thead class="table-dark">
                                    <tr>
                                        <th rowspan="2" class="align-middle">No</th>
                                        <th rowspan="2" class="align-middle text-start">Nama Lengkap Siswa</th>
                                        <th colspan="6">Nilai Formatif</th>
                                        <th rowspan="2" class="align-middle bg-warning text-dark">Sumatif</th>
                                        <th rowspan="2" class="align-middle" style="background:#e2f0d9; color:#000;">Rata-Rata<br>(Raport)</th>
                                        <th colspan="5" class="bg-info text-dark">Penilaian Project</th>
                                        <th rowspan="2" class="align-middle" style="background:#d9e1f2; color:#000;">Rata-Rata<br>Project</th>
                                        <th rowspan="2" class="align-middle bg-success">Unjuk Kerja</th>
                                    </tr>
                                    <tr>
                                        <th>F1</th><th>F2</th><th>F3</th><th>F4</th><th>F5</th><th>F6</th>
                                        <th class="bg-info text-dark">P1</th><th class="bg-info text-dark">P2</th><th class="bg-info text-dark">P3</th><th class="bg-info text-dark">P4</th><th class="bg-info text-dark">P5</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(empty($data_siswa_nilai)): ?>
                                        <tr><td colspan="100%" class="text-muted py-4">Belum ada siswa di kelas ini pada T.P <?= htmlspecialchars($tahun_aktif); ?>.</td></tr>
                                    <?php endif; ?>
                                    
                                    <?php $no=1; foreach ($data_siswa_nilai as $sn): 
                                        $sid = $sn['siswa_id'];
                                        
                                        // PHP Kalkulasi Awal Rata-Rata Raport
                                        $f_total = 0; $f_count = 0;
                                        for ($i=1; $i<=6; $i++) {
                                            $val = isset($sn['formatif'.$i]) ? intval($sn['formatif'.$i]) : 0;
                                            if ($val > 0) { $f_total += $val; $f_count++; }
                                        }
                                        $rata_f = $f_count > 0 ? ($f_total / $f_count) : 0;
                                        $sumatif_val = isset($sn['sumatif']) ? intval($sn['sumatif']) : 0;
                                        $rata_raport = 0;
                                        if ($f_count > 0 && $sumatif_val > 0) { $rata_raport = ($rata_f + $sumatif_val) / 2; } 
                                        elseif ($f_count > 0) { $rata_raport = $rata_f; } 
                                        elseif ($sumatif_val > 0) { $rata_raport = $sumatif_val; }

                                        // PHP Kalkulasi Awal Rata-Rata Project
                                        $p_total = 0; $p_count = 0;
                                        for ($i=1; $i<=5; $i++) {
                                            $pval = isset($sn['project'.$i]) ? intval($sn['project'.$i]) : 0;
                                            if ($pval > 0) { $p_total += $pval; $p_count++; }
                                        }
                                        $rata_proj = $p_count > 0 ? ($p_total / $p_count) : 0;
                                    ?>
                                    <tr>
                                        <td class="fw-bold bg-light"><?= $no++; ?></td>
                                        <td class="text-start bg-light fw-bold text-dark"><?= htmlspecialchars($sn['nama_siswa']); ?></td>
                                        
                                        <td><input type="number" oninput="hitungRata(<?= $sid; ?>)" id="f1_<?= $sid; ?>" class="input-nilai" name="nilai[<?= $sid; ?>][f1]" value="<?= $sn['formatif1'] ?? ''; ?>" min="0" max="100"></td>
                                        <td><input type="number" oninput="hitungRata(<?= $sid; ?>)" id="f2_<?= $sid; ?>" class="input-nilai" name="nilai[<?= $sid; ?>][f2]" value="<?= $sn['formatif2'] ?? ''; ?>" min="0" max="100"></td>
                                        <td><input type="number" oninput="hitungRata(<?= $sid; ?>)" id="f3_<?= $sid; ?>" class="input-nilai" name="nilai[<?= $sid; ?>][f3]" value="<?= $sn['formatif3'] ?? ''; ?>" min="0" max="100"></td>
                                        <td><input type="number" oninput="hitungRata(<?= $sid; ?>)" id="f4_<?= $sid; ?>" class="input-nilai" name="nilai[<?= $sid; ?>][f4]" value="<?= $sn['formatif4'] ?? ''; ?>" min="0" max="100"></td>
                                        <td><input type="number" oninput="hitungRata(<?= $sid; ?>)" id="f5_<?= $sid; ?>" class="input-nilai" name="nilai[<?= $sid; ?>][f5]" value="<?= $sn['formatif5'] ?? ''; ?>" min="0" max="100"></td>
                                        <td><input type="number" oninput="hitungRata(<?= $sid; ?>)" id="f6_<?= $sid; ?>" class="input-nilai" name="nilai[<?= $sid; ?>][f6]" value="<?= $sn['formatif6'] ?? ''; ?>" min="0" max="100"></td>
                                        
                                        <td class="bg-warning bg-opacity-10"><input type="number" oninput="hitungRata(<?= $sid; ?>)" id="sum_<?= $sid; ?>" class="input-nilai border-warning" name="nilai[<?= $sid; ?>][sumatif]" value="<?= $sn['sumatif'] ?? ''; ?>" min="0" max="100"></td>
                                        
                                        <td style="background-color: #e2f0d9;"><input type="text" id="raport_<?= $sid; ?>" class="input-rata text-success" value="<?= number_format($rata_raport, 1); ?>" readonly tabindex="-1"></td>
                                        
                                        <td class="bg-info bg-opacity-10"><input type="number" oninput="hitungRata(<?= $sid; ?>)" id="p1_<?= $sid; ?>" class="input-nilai border-info" name="nilai[<?= $sid; ?>][p1]" value="<?= $sn['project1'] ?? ''; ?>" min="0" max="100"></td>
                                        <td class="bg-info bg-opacity-10"><input type="number" oninput="hitungRata(<?= $sid; ?>)" id="p2_<?= $sid; ?>" class="input-nilai border-info" name="nilai[<?= $sid; ?>][p2]" value="<?= $sn['project2'] ?? ''; ?>" min="0" max="100"></td>
                                        <td class="bg-info bg-opacity-10"><input type="number" oninput="hitungRata(<?= $sid; ?>)" id="p3_<?= $sid; ?>" class="input-nilai border-info" name="nilai[<?= $sid; ?>][p3]" value="<?= $sn['project3'] ?? ''; ?>" min="0" max="100"></td>
                                        <td class="bg-info bg-opacity-10"><input type="number" oninput="hitungRata(<?= $sid; ?>)" id="p4_<?= $sid; ?>" class="input-nilai border-info" name="nilai[<?= $sid; ?>][p4]" value="<?= $sn['project4'] ?? ''; ?>" min="0" max="100"></td>
                                        <td class="bg-info bg-opacity-10"><input type="number" oninput="hitungRata(<?= $sid; ?>)" id="p5_<?= $sid; ?>" class="input-nilai border-info" name="nilai[<?= $sid; ?>][p5]" value="<?= $sn['project5'] ?? ''; ?>" min="0" max="100"></td>
                                        
                                        <td style="background-color: #d9e1f2;"><input type="text" id="ratap_<?= $sid; ?>" class="input-rata text-primary" value="<?= number_format($rata_proj, 1); ?>" readonly tabindex="-1"></td>
                                        
                                        <td class="bg-success bg-opacity-10"><input type="number" class="input-nilai border-success" name="nilai[<?= $sid; ?>][unjuk_kerja]" value="<?= $sn['unjuk_kerja'] ?? ''; ?>" min="0" max="100"></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php if(!empty($data_siswa_nilai)): ?>
                            <div class="text-end">
                                <button type="submit" name="simpan_nilai" class="btn btn-primary px-5 rounded-pill shadow-sm fw-bold"><i class="fas fa-save me-2"></i> Simpan Data Penilaian</button>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
                <?php else: ?>
                    <div class="alert alert-info text-center border-0 shadow-sm py-4">
                        <i class="fas fa-info-circle fa-2x mb-3 text-info"></i>
                        <h5>Pilih Kelas Terlebih Dahulu</h5>
                        <p class="mb-0">Gunakan form di atas untuk memilih kelas guna memulai penginputan nilai dan mengekspor datanya.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById("menu-toggle").addEventListener("click", function(e) { e.preventDefault(); document.getElementById("wrapper").classList.toggle("toggled"); });
        
        // FUNGSI JAVASCRIPT REALTIME (Formatif & Project)
        function hitungRata(sid) {
            // Kalkulasi Raport (Formatif + Sumatif)
            let f1 = parseFloat(document.getElementById('f1_' + sid).value) || 0;
            let f2 = parseFloat(document.getElementById('f2_' + sid).value) || 0;
            let f3 = parseFloat(document.getElementById('f3_' + sid).value) || 0;
            let f4 = parseFloat(document.getElementById('f4_' + sid).value) || 0;
            let f5 = parseFloat(document.getElementById('f5_' + sid).value) || 0;
            let f6 = parseFloat(document.getElementById('f6_' + sid).value) || 0;
            let sumatif = parseFloat(document.getElementById('sum_' + sid).value) || 0;
            
            let totalF = 0; let countF = 0;
            [f1, f2, f3, f4, f5, f6].forEach(function(f) { if(f > 0) { totalF += f; countF++; } });
            let rataF = countF > 0 ? (totalF / countF) : 0;
            
            let rataRaport = 0;
            if (countF > 0 && sumatif > 0) { rataRaport = (rataF + sumatif) / 2; } 
            else if (countF > 0) { rataRaport = rataF; } 
            else if (sumatif > 0) { rataRaport = sumatif; }
            document.getElementById('raport_' + sid).value = rataRaport.toFixed(1);

            // Kalkulasi Project
            let p1 = parseFloat(document.getElementById('p1_' + sid).value) || 0;
            let p2 = parseFloat(document.getElementById('p2_' + sid).value) || 0;
            let p3 = parseFloat(document.getElementById('p3_' + sid).value) || 0;
            let p4 = parseFloat(document.getElementById('p4_' + sid).value) || 0;
            let p5 = parseFloat(document.getElementById('p5_' + sid).value) || 0;
            
            let totalP = 0; let countP = 0;
            [p1, p2, p3, p4, p5].forEach(function(p) { if(p > 0) { totalP += p; countP++; } });
            let rataProject = countP > 0 ? (totalP / countP) : 0;
            document.getElementById('ratap_' + sid).value = rataProject.toFixed(1);
        }
    </script>
</body>
</html>