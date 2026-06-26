<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { 
    header("Location: ../login.php"); exit; 
}

// Pastikan Global State Tahun Pelajaran tersedia (Injeksi dari koneksi.php)
$tahun_aktif = $_SESSION['tahun_aktif'] ?? '2025/2026';

// Ambil Nama Aplikasi
$stmtApp = $conn->query("SELECT nama_aplikasi FROM pengaturan WHERE id = 1");
$app = $stmtApp->fetch();
$nama_aplikasi = !empty($app['nama_aplikasi']) ? $app['nama_aplikasi'] : 'SINAR SPEGRIMA';

// 1. PROSES HAPUS DATA
if (isset($_GET['hapus_id'])) {
    $hapus_id = $_GET['hapus_id'];
    $stmtDel = $conn->prepare("DELETE FROM siswa WHERE id = ?");
    if ($stmtDel->execute([$hapus_id])) {
        $_SESSION['pesan'] = "<div class='alert alert-success shadow-sm'><i class='fas fa-check-circle me-2'></i> Data siswa berhasil dihapus!</div>";
    }
    header("Location: kelola_siswa.php"); exit;
}

// 2. PROSES TAMBAH MANUAL (DENGAN CEK DATA GANDA & FILTER TAHUN PELAJARAN)
if (isset($_POST['tambah_manual'])) {
    $kelas_id = $_POST['kelas_id'];
    $no_absen = $_POST['nomor_absen'];
    $nisn = trim($_POST['nisn']);
    $nama = trim($_POST['nama_siswa']);
    $jk = $_POST['jenis_kelamin'];
    $agama = $_POST['agama'];

    // Cek apakah NISN sudah terdaftar DI TAHUN PELAJARAN YANG SAMA
    $stmtCek = $conn->prepare("SELECT id FROM siswa WHERE nisn = ? AND tahun_pelajaran = ? LIMIT 1");
    $stmtCek->execute([$nisn, $tahun_aktif]);
    if ($stmtCek->fetchColumn()) {
        $_SESSION['pesan'] = "<div class='alert alert-danger shadow-sm'><i class='fas fa-times-circle me-2'></i> Gagal menambahkan! Siswa dengan NISN <b>$nisn</b> sudah terdaftar di Tahun Pelajaran $tahun_aktif.</div>";
    } else {
        $stmtInsert = $conn->prepare("INSERT INTO siswa (kelas_id, nomor_absen, nisn, nama_siswa, jenis_kelamin, agama, tahun_pelajaran) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if ($stmtInsert->execute([$kelas_id, $no_absen, $nisn, $nama, $jk, $agama, $tahun_aktif])) {
            $_SESSION['pesan'] = "<div class='alert alert-success shadow-sm'><i class='fas fa-check-circle me-2'></i> Siswa berhasil ditambahkan secara manual ke T.P $tahun_aktif!</div>";
        } else {
            $_SESSION['pesan'] = "<div class='alert alert-danger shadow-sm'><i class='fas fa-times-circle me-2'></i> Terjadi kesalahan sistem saat menyimpan data.</div>";
        }
    }
    header("Location: kelola_siswa.php"); exit;
}

// 3. PROSES IMPORT CSV (AUTO INJECT TAHUN PELAJARAN)
if (isset($_POST['import_data'])) {
    if (!empty($_FILES['file_excel']['name'])) {
        $ext = strtolower(pathinfo($_FILES['file_excel']['name'], PATHINFO_EXTENSION));
        if ($ext == "csv") {
            $file_tmp = $_FILES['file_excel']['tmp_name'];
            
            // Cek delimiter
            $handle_check = fopen($file_tmp, "r");
            $first_line = fgets($handle_check);
            fclose($handle_check);
            $delimiter = (strpos($first_line, ";") !== false) ? ";" : ",";
            
            $handle = fopen($file_tmp, "r");
            $row = 0;
            $jumlah_sukses = 0;
            $jumlah_gagal = 0;
            
            while (($data = fgetcsv($handle, 1000, $delimiter)) !== FALSE) {
                $row++;
                if ($row == 1) continue; 
                if (empty($data[0])) continue; 

                $nama_kelas_csv = trim($data[0]);
                
                $stmtCariKelas = $conn->prepare("SELECT id FROM kelas WHERE nama_kelas = ? LIMIT 1");
                $stmtCariKelas->execute([$nama_kelas_csv]);
                $kelas_id_csv = $stmtCariKelas->fetchColumn();
                
                if (!$kelas_id_csv) continue; 

                $no_absen = trim($data[1]);
                $nisn = trim($data[2]);
                $nama = trim($data[3]);
                $jk = trim($data[4]);
                $agama = trim($data[5]);

                // CEK DUPLIKASI NISN PADA TAHUN AKTIF
                $stmtCekNisn = $conn->prepare("SELECT id FROM siswa WHERE nisn = ? AND tahun_pelajaran = ? LIMIT 1");
                $stmtCekNisn->execute([$nisn, $tahun_aktif]);
                if ($stmtCekNisn->fetchColumn()) {
                    $jumlah_gagal++; 
                    continue; 
                }

                // Masukkan data dengan menempelkan tahun_pelajaran aktif
                $stmtIn = $conn->prepare("INSERT INTO siswa (kelas_id, nomor_absen, nisn, nama_siswa, jenis_kelamin, agama, tahun_pelajaran) VALUES (?, ?, ?, ?, ?, ?, ?)");
                if ($stmtIn->execute([$kelas_id_csv, $no_absen, $nisn, $nama, $jk, $agama, $tahun_aktif])) {
                    $jumlah_sukses++;
                }
            }
            fclose($handle);
            
            $pesan_tambahan = ($jumlah_gagal > 0) ? " Namun, ada <b>$jumlah_gagal</b> data dilewati karena NISN sudah ada di T.P $tahun_aktif." : "";
            $_SESSION['pesan'] = "<div class='alert alert-success shadow-sm'><i class='fas fa-check-circle me-2'></i> <b>$jumlah_sukses</b> data siswa baru berhasil diimport ke T.P $tahun_aktif.$pesan_tambahan</div>";
        } else {
            $_SESSION['pesan'] = "<div class='alert alert-danger shadow-sm'><i class='fas fa-exclamation-triangle me-2'></i> Harap upload file berformat .csv!</div>";
        }
    }
    header("Location: kelola_siswa.php"); exit;
}

// Ambil Daftar Kelas untuk Dropdown
$stmtK = $conn->query("SELECT id, nama_kelas FROM kelas ORDER BY nama_kelas ASC");
$list_kelas = $stmtK->fetchAll();

// 4. FITUR FILTER KELAS & TAMPILKAN DATA SISWA (DIKUNCI HANYA UNTUK TAHUN PELAJARAN AKTIF)
$filter_kelas = isset($_GET['filter_kelas']) ? $_GET['filter_kelas'] : '';
$sql = "SELECT s.*, k.nama_kelas FROM siswa s LEFT JOIN kelas k ON s.kelas_id = k.id WHERE s.tahun_pelajaran = ? ";
$params = [$tahun_aktif];

if (!empty($filter_kelas)) {
    $sql .= " AND s.kelas_id = ? ";
    $params[] = $filter_kelas;
}
$sql .= " ORDER BY k.nama_kelas ASC, s.nomor_absen ASC, s.nama_siswa ASC";

$stmtSiswa = $conn->prepare($sql);
$stmtSiswa->execute($params);
$data_siswa = $stmtSiswa->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Data Siswa - <?= htmlspecialchars($nama_aplikasi); ?></title>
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
        #page-content-wrapper { flex: 1; width: 100%; min-width: 0; transition: all 0.3s; overflow-x: hidden; }
        .topbar { background-color: #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.05); padding: 15px 30px; }
        .btn-toggle { background: transparent; border: none; font-size: 1.5rem; color: #0A2647; cursor: pointer; }
        .card-custom { border: none; box-shadow: 0 5px 15px rgba(0,0,0,0.03); border-radius: 12px; }
        .table-responsive { width: 100%; overflow-x: auto; padding-bottom: 10px; }
        .table th, .table td { vertical-align: middle; font-size: 0.95rem; }
        @media (max-width: 768px) { 
            #sidebar-wrapper { margin-left: -260px; position: fixed; top: 0; bottom: 0; height: 100%; z-index: 9999; } 
            #wrapper.toggled #sidebar-wrapper { margin-left: 0; } 
        }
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
                    <div>
                        <h3 class="fw-bold mb-0" style="color: #0A2647;"><i class="fas fa-user-graduate text-primary me-2"></i> Manajemen Data Siswa</h3>
                        <span class="badge bg-primary fs-6 mt-2 shadow-sm"><i class="fas fa-calendar-alt me-1"></i> T.P. <?= htmlspecialchars($tahun_aktif); ?></span>
                    </div>
                    <div class="d-flex gap-2 align-items-center">
                        <a href="download_template_siswa.php" class="btn btn-info text-white rounded-pill px-4 shadow-sm">
                            <i class="fas fa-download me-1"></i> Template CSV
                        </a>
                        <button class="btn btn-primary rounded-pill px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTambahSiswa">
                            <i class="fas fa-plus-circle me-1"></i> Tambah / Import
                        </button>
                    </div>
                </div>

                <?php if (isset($_SESSION['pesan'])): ?>
                    <?= $_SESSION['pesan']; unset($_SESSION['pesan']); ?>
                <?php endif; ?>

                <div class="card card-custom bg-white p-4 shadow-sm">
                    <div class="d-flex justify-content-between align-items-center mb-3 bg-light p-2 rounded">
                        <span class="fw-bold text-muted ms-2"><i class="fas fa-filter me-1"></i> Filter Berdasarkan:</span>
                        <form method="GET" action="" class="mb-0">
                            <select name="filter_kelas" class="form-select form-select-sm border-primary shadow-sm" style="width: 200px; font-weight: bold;" onchange="this.form.submit()">
                                <option value="">--- SEMUA KELAS ---</option>
                                <?php foreach($list_kelas as $k): ?>
                                    <option value="<?= $k['id']; ?>" <?= ($filter_kelas == $k['id']) ? 'selected' : ''; ?>>Kelas <?= htmlspecialchars($k['nama_kelas']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover table-bordered align-middle mb-0 text-center">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 50px;">No</th>
                                    <th>Kelas</th>
                                    <th>No Absen</th>
                                    <th>NISN</th>
                                    <th class="text-start">Nama Lengkap Siswa</th>
                                    <th>L/P</th>
                                    <th>Agama</th>
                                    <th style="width: 120px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($data_siswa)): ?>
                                    <tr><td colspan="8" class="text-muted py-4">Belum ada data siswa di Tahun Pelajaran <b><?= htmlspecialchars($tahun_aktif); ?></b>.</td></tr>
                                <?php endif; ?>
                                <?php $no=1; foreach($data_siswa as $row): ?>
                                <tr>
                                    <td class="fw-bold"><?= $no++; ?></td>
                                    <td><span class="badge bg-secondary px-2 py-1"><?= htmlspecialchars($row['nama_kelas'] ?? 'Belum Set'); ?></span></td>
                                    <td><?= htmlspecialchars($row['nomor_absen'] ?? '-'); ?></td>
                                    <td class="font-monospace"><?= htmlspecialchars($row['nisn'] ?? '-'); ?></td>
                                    <td class="text-start fw-semibold"><?= htmlspecialchars($row['nama_siswa']); ?></td>
                                    <td><span class="fw-bold <?= ($row['jenis_kelamin']=='L') ? 'text-primary' : 'text-danger'; ?>"><?= $row['jenis_kelamin']; ?></span></td>
                                    <td><?= htmlspecialchars($row['agama']); ?></td>
                                    <td>
                                        <a href="edit_siswa.php?id=<?= $row['id']; ?>" class="btn btn-warning btn-sm rounded-pill px-3 me-1"><i class="fas fa-edit"></i></a>
                                        <a href="kelola_siswa.php?hapus_id=<?= $row['id']; ?>" class="btn btn-danger btn-sm rounded-pill px-3" onclick="return confirm('Yakin ingin menghapus siswa?')"><i class="fas fa-trash"></i></a>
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
    
    <div class="modal fade" id="modalTambahSiswa" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content" style="border-radius: 12px;">
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold"><i class="fas fa-user-plus text-primary me-2"></i> Tambah / Import Siswa</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0">
                    <ul class="nav nav-tabs nav-fill" id="myTab" role="tablist">
                        <li class="nav-item">
                            <button class="nav-link active fw-bold py-3" id="manual-tab" data-bs-toggle="tab" data-bs-target="#manual" type="button" role="tab"><i class="fas fa-keyboard me-1"></i> Tambah Manual</button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link fw-bold py-3" id="import-tab" data-bs-toggle="tab" data-bs-target="#import" type="button" role="tab"><i class="fas fa-file-excel me-1"></i> Import File CSV</button>
                        </li>
                    </ul>
                    <div class="tab-content p-4" id="myTabContent">
                        <div class="tab-pane fade show active" id="manual" role="tabpanel">
                            <form method="POST" action="">
                                <div class="mb-3">
                                    <label class="form-label">Pilih Kelas</label>
                                    <select name="kelas_id" class="form-select" required>
                                        <option value="">-- Pilih Kelas --</option>
                                        <?php foreach($list_kelas as $k): ?>
                                            <option value="<?= $k['id']; ?>"><?= htmlspecialchars($k['nama_kelas']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="row">
                                    <div class="col-6 mb-3">
                                        <label class="form-label">Nomor Absen</label>
                                        <input type="number" name="nomor_absen" class="form-control" required>
                                    </div>
                                    <div class="col-6 mb-3">
                                        <label class="form-label">NISN</label>
                                        <input type="text" name="nisn" class="form-control" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Nama Lengkap Siswa</label>
                                    <input type="text" name="nama_siswa" class="form-control" required>
                                </div>
                                <div class="row">
                                    <div class="col-6 mb-3">
                                        <label class="form-label">Jenis Kelamin</label>
                                        <select name="jenis_kelamin" class="form-select" required>
                                            <option value="L">Laki-laki (L)</option>
                                            <option value="P">Perempuan (P)</option>
                                        </select>
                                    </div>
                                    <div class="col-6 mb-3">
                                        <label class="form-label">Agama</label>
                                        <select name="agama" class="form-select" required>
                                            <option value="Hindu">Hindu</option>
                                            <option value="Islam">Islam</option>
                                            <option value="Kristen Protestan">Kristen Protestan</option>
                                            <option value="Katolik">Katolik</option>
                                            <option value="Buddha">Buddha</option>
                                            <option value="Konghucu">Konghucu</option>
                                        </select>
                                    </div>
                                </div>
                                <button type="submit" name="tambah_manual" class="btn btn-primary w-100 fw-bold rounded-pill mt-2"><i class="fas fa-save me-1"></i> Simpan Data</button>
                            </form>
                        </div>
                        <div class="tab-pane fade" id="import" role="tabpanel">
                            <form method="POST" action="" enctype="multipart/form-data">
                                <div class="alert alert-info small border-0 shadow-sm">
                                    <i class="fas fa-info-circle me-1"></i> Data akan otomatis masuk ke <b>Tahun Pelajaran <?= htmlspecialchars($tahun_aktif); ?></b>. NISN ganda pada tahun yang sama akan otomatis dilewati.
                                </div>
                                <div class="mb-4">
                                    <label class="form-label fw-bold">Upload File .CSV</label>
                                    <input type="file" name="file_excel" class="form-control" accept=".csv" required>
                                </div>
                                <button type="submit" name="import_data" class="btn btn-success w-100 fw-bold rounded-pill"><i class="fas fa-upload me-1"></i> Import Sekarang</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById("menu-toggle").addEventListener("click", function(e) { e.preventDefault(); document.getElementById("wrapper").classList.toggle("toggled"); });
    </script>
</body>
</html>