<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { 
    header("Location: ../login.php"); exit; 
}

// Ambil Nama Aplikasi
$stmtApp = $conn->query("SELECT nama_aplikasi FROM pengaturan WHERE id = 1");
$app = $stmtApp->fetch();
$nama_aplikasi = !empty($app['nama_aplikasi']) ? $app['nama_aplikasi'] : 'SINAR SPEGRIMA';

// =========================================================================
// FUNGSI AUTO-GENERATE NIP FORMAT PNS (18 DIGIT) & PARSING TANGGAL CERDAS
// =========================================================================
function parseDateCustom($dateStr) {
    $dateStr = trim($dateStr);
    if(empty($dateStr)) return false;
    
    // Deteksi format Excel Indonesia: DD/MM/YYYY atau DD-MM-YYYY (Contoh: 13/03/2000)
    if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $dateStr, $matches)) {
        return sprintf('%04d%02d%02d', $matches[3], $matches[2], $matches[1]);
    }
    // Deteksi format Internasional: YYYY/MM/DD atau YYYY-MM-DD (Contoh: 2000-03-13)
    if (preg_match('/^(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})$/', $dateStr, $matches)) {
        return sprintf('%04d%02d%02d', $matches[1], $matches[2], $matches[3]);
    }
    return false;
}

function formatToDBDate($dateStr) {
    $parsed = parseDateCustom($dateStr);
    if ($parsed) {
        return substr($parsed, 0, 4) . '-' . substr($parsed, 4, 2) . '-' . substr($parsed, 6, 2);
    }
    return NULL;
}

function generateNIPPNS($conn, $tgl_lahir, $tmt, $jk) {
    // 1. Parsing Tanggal Lahir (8 Digit: YYYYMMDD)
    $parsedLahir = parseDateCustom($tgl_lahir);
    $tgl = $parsedLahir ? $parsedLahir : date('Ymd');
    
    // 2. Parsing TMT (6 Digit: YYYYMM)
    $parsedTmt = parseDateCustom($tmt);
    $angkat = $parsedTmt ? substr($parsedTmt, 0, 6) : date('Ym');
    
    // 3. Jenis Kelamin (1 Digit: L=1, P=2)
    $jk_clean = strtoupper(trim($jk));
    $kelamin = ($jk_clean == 'L' || $jk_clean == 'LAKI-LAKI' || $jk_clean == 'PRIA') ? '1' : '2';
    
    // 4. Urutan Pendaftaran di Sistem (3 Digit Terakhir)
    $stmt = $conn->query("SELECT MAX(id) FROM guru");
    $max_id = (int) $stmt->fetchColumn();
    $urut = str_pad(($max_id + 1), 3, '0', STR_PAD_LEFT);
    
    return $tgl . $angkat . $kelamin . $urut; // Total Pasti 18 Digit
}

// 1. PROSES HAPUS GURU
if (isset($_GET['hapus_id'])) {
    $hapus_id = $_GET['hapus_id'];
    $stmtCariUser = $conn->prepare("SELECT user_id FROM guru WHERE id = ?");
    $stmtCariUser->execute([$hapus_id]);
    $user_id_hapus = $stmtCariUser->fetchColumn();

    $stmtDelGuru = $conn->prepare("DELETE FROM guru WHERE id = ?");
    if ($stmtDelGuru->execute([$hapus_id])) {
        if ($user_id_hapus) {
            $conn->prepare("DELETE FROM users WHERE id = ?")->execute([$user_id_hapus]);
        }
        $_SESSION['pesan'] = "<div class='alert alert-success shadow-sm'><i class='fas fa-check-circle me-2'></i> Data guru berhasil dihapus!</div>";
    }
    header("Location: kelola_guru.php"); exit;
}

// 2. PROSES TAMBAH MANUAL
if (isset($_POST['tambah_manual'])) {
    $nama = trim($_POST['nama_lengkap']);
    $tmp_lahir = trim($_POST['tempat_lahir']);
    $tgl_lahir_raw = empty($_POST['tanggal_lahir']) ? NULL : trim($_POST['tanggal_lahir']);
    $tmt_raw = empty($_POST['tmt']) ? NULL : trim($_POST['tmt']);
    $jk = trim($_POST['jenis_kelamin']);
    $mapel = trim($_POST['mata_pelajaran']);
    $kelas = trim($_POST['kelas_diajar']);
    
    // Format ke Standar DB MySQL (YYYY-MM-DD)
    $tgl_lahir_db = formatToDBDate($tgl_lahir_raw);
    $tmt_db = formatToDBDate($tmt_raw);
    
    // Eksekusi NIP
    $nip = empty(trim($_POST['nip'])) ? generateNIPPNS($conn, $tgl_lahir_raw, $tmt_raw, $jk) : trim($_POST['nip']);
    
    // Username MENGGUNAKAN NIP
    $username = str_replace(' ', '', $nip); // Hapus spasi jika ada
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    try {
        $conn->beginTransaction();
        $stmtUser = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'guru')");
        $stmtUser->execute([$username, $password]);
        $new_user_id = $conn->lastInsertId();

        $stmtGuru = $conn->prepare("INSERT INTO guru (user_id, nip, nama_lengkap, tempat_lahir, tanggal_lahir, tmt, jenis_kelamin, mata_pelajaran, kelas_diajar) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmtGuru->execute([$new_user_id, $nip, $nama, $tmp_lahir, $tgl_lahir_db, $tmt_db, $jk, $mapel, $kelas]);
        
        $conn->commit();
        $_SESSION['pesan'] = "<div class='alert alert-success shadow-sm'><i class='fas fa-check-circle me-2'></i> Guru berhasil ditambahkan! Akun Login: <b>$username</b></div>";
    } catch(PDOException $e) {
        $conn->rollBack();
        $_SESSION['pesan'] = "<div class='alert alert-danger shadow-sm'><i class='fas fa-times-circle me-2'></i> Gagal menambahkan data. NIP/Username sudah terdaftar di sistem.</div>";
    }
    header("Location: kelola_guru.php"); exit;
}

// 3. PROSES IMPORT CSV DATA GURU (SMART PARSER + NIP PNS GENERATOR)
if (isset($_POST['import_data'])) {
    if (!empty($_FILES['file_excel']['name'])) {
        $ext = strtolower(pathinfo($_FILES['file_excel']['name'], PATHINFO_EXTENSION));
        if ($ext == "csv") {
            $file_tmp = $_FILES['file_excel']['tmp_name'];
            
            $handle_check = fopen($file_tmp, "r");
            $first_line = fgets($handle_check);
            fclose($handle_check);
            $delimiter = (strpos($first_line, ";") !== false) ? ";" : ",";
            
            $handle = fopen($file_tmp, "r");
            $row = 0;
            $jumlah_sukses = 0;
            try {
                $conn->beginTransaction();
                while (($data = fgetcsv($handle, 1000, $delimiter)) !== FALSE) {
                    $row++;
                    if ($row == 1) continue; // Skip header
                    
                    // Deteksi Template Lama (9 Kolom) atau Baru (10 Kolom dengan NIP Manual)
                    if (count($data) < 10) {
                        if (empty(trim($data[1] ?? ''))) continue; 
                        $nip_raw = '';
                        $nama = trim($data[1] ?? '');
                        $tmp_lahir = trim($data[2] ?? '');
                        $tgl_lahir_raw = trim($data[3] ?? '');
                        $tmt_raw = trim($data[4] ?? '');
                        $jk = trim($data[5] ?? '');
                        $mapel = trim($data[6] ?? '');
                        $kelas = trim($data[7] ?? '');
                        $password_raw = !empty(trim($data[8] ?? '')) ? trim($data[8]) : 'guru123';
                    } else {
                        if (empty(trim($data[2] ?? ''))) continue;
                        $nip_raw = trim($data[1] ?? '');
                        $nama = trim($data[2] ?? '');
                        $tmp_lahir = trim($data[3] ?? '');
                        $tgl_lahir_raw = trim($data[4] ?? '');
                        $tmt_raw = trim($data[5] ?? '');
                        $jk = trim($data[6] ?? '');
                        $mapel = trim($data[7] ?? '');
                        $kelas = trim($data[8] ?? '');
                        $password_raw = !empty(trim($data[9] ?? '')) ? trim($data[9]) : 'guru123';
                    }
                    
                    // Konversi Tanggal DD/MM/YYYY dari Excel ke Format Database YYYY-MM-DD
                    $tgl_lahir_db = formatToDBDate($tgl_lahir_raw);
                    $tmt_db = formatToDBDate($tmt_raw);
                    
                    // Eksekusi NIP (Otomatis 18 Digit PNS)
                    $nip = empty($nip_raw) ? generateNIPPNS($conn, $tgl_lahir_raw, $tmt_raw, $jk) : $nip_raw;
                    
                    // Username MENGGUNAKAN NIP
                    $username_raw = str_replace(' ', '', $nip);
                    $password_hash = password_hash($password_raw, PASSWORD_DEFAULT);

                    $stmtUser = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'guru')");
                    $stmtUser->execute([$username_raw, $password_hash]);
                    $new_user_id = $conn->lastInsertId();

                    $stmtGuru = $conn->prepare("INSERT INTO guru (user_id, nip, nama_lengkap, tempat_lahir, tanggal_lahir, tmt, jenis_kelamin, mata_pelajaran, kelas_diajar) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmtGuru->execute([$new_user_id, $nip, $nama, $tmp_lahir, $tgl_lahir_db, $tmt_db, $jk, $mapel, $kelas]);
                    $jumlah_sukses++;
                }
                $conn->commit();
                $_SESSION['pesan'] = "<div class='alert alert-success shadow-sm'><i class='fas fa-check-circle me-2'></i> <b>$jumlah_sukses</b> data guru berhasil diimport dengan format NIP PNS (18 Digit)!</div>";
            } catch(PDOException $e) {
                $conn->rollBack();
                $_SESSION['pesan'] = "<div class='alert alert-danger shadow-sm'><i class='fas fa-times-circle me-2'></i> Import gagal! Kesalahan saat menyimpan ke database: {$e->getMessage()}</div>";
            }
            fclose($handle);
        } else {
            $_SESSION['pesan'] = "<div class='alert alert-danger shadow-sm'><i class='fas fa-exclamation-triangle me-2'></i> Harap upload file berformat .csv!</div>";
        }
    }
    header("Location: kelola_guru.php"); exit;
}

$sql = "SELECT g.*, u.username FROM guru g LEFT JOIN users u ON g.user_id = u.id ORDER BY g.nama_lengkap ASC";
$data_guru = $conn->query($sql)->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Data Guru - <?= htmlspecialchars($nama_aplikasi); ?></title>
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
                <a href="kelola_guru.php" class="list-group-item active"><i class="fas fa-users"></i> Data Guru</a>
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
                <span class="fw-bold text-dark"><i class="fas fa-user-shield text-primary me-2"></i> Administrator</span>
            </nav>

            <div class="container-fluid px-4 py-4">
                <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                    <h3 class="fw-bold mb-0" style="color: #0A2647;"><i class="fas fa-users text-primary me-2"></i> Manajemen Data Guru</h3>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="cetak_guru.php" target="_blank" class="btn btn-danger text-white rounded-pill px-4 shadow-sm">
                            <i class="fas fa-file-pdf me-1"></i> Cetak PDF
                        </a>
                        <a href="download_template_guru.php" class="btn btn-info text-white rounded-pill px-4 shadow-sm">
                            <i class="fas fa-download me-1"></i> Download Template CSV
                        </a>
                        <button class="btn btn-primary rounded-pill px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTambahGuru">
                            <i class="fas fa-plus-circle me-1"></i> Tambah / Import Guru
                        </button>
                    </div>
                </div>

                <?php if (isset($_SESSION['pesan'])): ?>
                    <?= $_SESSION['pesan']; unset($_SESSION['pesan']); ?>
                <?php endif; ?>

                <div class="card card-custom bg-white p-4 shadow-sm">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered align-middle mb-0 text-center">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 50px;">No</th>
                                    <th>NIP/ID</th>
                                    <th class="text-start">Nama Lengkap Guru</th>
                                    <th>Mata Pelajaran</th>
                                    <th>Kelas Diampu</th>
                                    <th>Akun Login</th>
                                    <th style="width: 120px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($data_guru)): ?>
                                    <tr><td colspan="7" class="text-muted py-4">Belum ada data guru di dalam sistem.</td></tr>
                                <?php endif; ?>
                                <?php $no=1; foreach($data_guru as $row): ?>
                                <tr>
                                    <td class="fw-bold"><?= $no++; ?></td>
                                    <td><span class="font-monospace text-primary fw-bold"><?= htmlspecialchars($row['nip'] ?? '-'); ?></span></td>
                                    <td class="text-start fw-bold" style="color: #144272;"><?= htmlspecialchars($row['nama_lengkap']); ?></td>
                                    <td class="text-start" style="font-size:0.9rem; max-width: 200px; white-space: normal;"><?= htmlspecialchars($row['mata_pelajaran'] ?? '-'); ?></td>
                                    <td style="max-width: 200px; white-space: normal;"><span class="badge bg-secondary"><?= htmlspecialchars($row['kelas_diajar'] ?? '-'); ?></span></td>
                                    <td><span class="badge bg-info text-dark font-monospace"><?= htmlspecialchars($row['username'] ?? '-'); ?></span></td>
                                    <td>
                                        <a href="edit_guru.php?id=<?= $row['id']; ?>" class="btn btn-warning btn-sm rounded-pill px-3 me-1"><i class="fas fa-edit"></i></a>
                                        <a href="kelola_guru.php?hapus_id=<?= $row['id']; ?>" class="btn btn-danger btn-sm rounded-pill px-3" onclick="return confirm('Yakin menghapus data guru beserta akunnya?')"><i class="fas fa-trash"></i></a>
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
    
    <div class="modal fade" id="modalTambahGuru" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content" style="border-radius: 12px;">
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold"><i class="fas fa-user-plus text-primary me-2"></i> Tambah / Import Data Guru</h5>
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
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-semibold">NIP / ID (Opsional)</label>
                                        <input type="text" name="nip" class="form-control border-primary" placeholder="Kosongkan untuk NIP PNS Otomatis">
                                        <small class="text-muted" style="font-size: 0.75rem;">Biarkan kosong, sistem akan meracik NIP otomatis.</small>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-semibold">Nama Lengkap & Gelar</label>
                                        <input type="text" name="nama_lengkap" class="form-control" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-semibold">Jenis Kelamin</label>
                                        <select name="jenis_kelamin" class="form-select" required>
                                            <option value="L">Laki-laki (L)</option>
                                            <option value="P">Perempuan (P)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-semibold">Mata Pelajaran</label>
                                        <input type="text" name="mata_pelajaran" class="form-control" placeholder="Informatika, Coding">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label fw-semibold">Tempat Lahir</label>
                                        <input type="text" name="tempat_lahir" class="form-control">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label fw-semibold">Tanggal Lahir</label>
                                        <input type="date" name="tanggal_lahir" class="form-control">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label fw-semibold">TMT Kerja</label>
                                        <input type="date" name="tmt" class="form-control">
                                    </div>
                                    <div class="col-12 mb-3">
                                        <label class="form-label fw-semibold">Kelas Diajar</label>
                                        <input type="text" name="kelas_diajar" class="form-control" placeholder="VII A, VII B">
                                    </div>
                                </div>
                                <hr>
                                <h6 class="fw-bold mb-3"><i class="fas fa-lock text-muted me-1"></i> Pengaturan Akun Login</h6>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-semibold">Username Login</label>
                                        <input type="text" class="form-control font-monospace bg-light" value="Otomatis Menggunakan NIP/ID" readonly>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-semibold">Password Baru</label>
                                        <input type="password" name="password" class="form-control" required>
                                    </div>
                                </div>
                                <button type="submit" name="tambah_manual" class="btn btn-primary w-100 fw-bold rounded-pill mt-2"><i class="fas fa-save me-1"></i> Simpan Data Guru</button>
                            </form>
                        </div>
                        
                        <div class="tab-pane fade" id="import" role="tabpanel">
                            <form method="POST" action="" enctype="multipart/form-data">
                                <div class="alert alert-info small border-0 shadow-sm">
                                    <i class="fas fa-info-circle me-1"></i> <b>Sistem Smart Auto-NIP Aktif!</b> Akun login otomatis menggunakan NIP. Jika NIP pada CSV kosong, sistem akan meracik NIP PNS 18 digit untuk guru tersebut.
                                </div>
                                <div class="mb-4">
                                    <label class="form-label fw-bold">Upload File .CSV Data Guru</label>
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