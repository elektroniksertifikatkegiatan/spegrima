<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php"); exit;
}

$tahun_aktif = $_SESSION['tahun_aktif'] ?? '2025/2026';

try {
    $stmtApp = $conn->query("SELECT nama_aplikasi FROM pengaturan WHERE id = 1");
    $app = $stmtApp->fetch();
    $nama_aplikasi = !empty($app['nama_aplikasi']) ? $app['nama_aplikasi'] : 'SINAR SPEGRIMA';
} catch (PDOException $e) {
    $nama_aplikasi = 'SINAR SPEGRIMA';
}

// AMBIL MASTER DATA GURU UNTUK DROPDOWN
$stmtGuru = $conn->query("SELECT id, nama_lengkap FROM guru ORDER BY nama_lengkap ASC");
$list_guru = $stmtGuru->fetchAll();

if (isset($_GET['hapus_absen'])) {
    $id_hapus = $_GET['hapus_absen'];
    $stmt = $conn->prepare("DELETE FROM absensi WHERE id = ?");
    if($stmt->execute([$id_hapus])) {
        $_SESSION['pesan'] = "<div class='alert alert-success border-0 shadow-sm'><i class='fas fa-check-circle me-2'></i> Data absensi berhasil dihapus.</div>";
    }
    header("Location: laporan_absen.php"); exit;
}

if (isset($_POST['simpan_edit_absen'])) {
    $id_edit = $_POST['id_absen'];
    $waktu_hadir = $_POST['waktu_hadir'];
    $waktu_pulang = !empty($_POST['waktu_pulang']) ? $_POST['waktu_pulang'] : null;

    $stmt = $conn->prepare("UPDATE absensi SET waktu_hadir = ?, waktu_pulang = ? WHERE id = ?");
    if($stmt->execute([$waktu_hadir, $waktu_pulang, $id_edit])) {
        $_SESSION['pesan'] = "<div class='alert alert-success border-0 shadow-sm'><i class='fas fa-check-circle me-2'></i> Data waktu absensi berhasil diperbarui.</div>";
    }
    header("Location: laporan_absen.php"); exit;
}

$filter_mulai  = isset($_GET['mulai']) ? $_GET['mulai'] : date('Y-m-01');
$filter_sampai = isset($_GET['sampai']) ? $_GET['sampai'] : date('Y-m-t');
$filter_nama   = isset($_GET['nama']) ? trim($_GET['nama']) : '';
$sort          = isset($_GET['sort']) ? $_GET['sort'] : 'tanggal_desc';

// FILTER TAHUN PELAJARAN AKTIF
$sql = "SELECT a.*, g.nama_lengkap, g.nip FROM absensi a JOIN guru g ON a.guru_id = g.id WHERE a.tahun_pelajaran = :tahun_aktif ";
$params = [':tahun_aktif' => $tahun_aktif];

if (!empty($filter_mulai) && !empty($filter_sampai)) {
    $sql .= " AND a.tanggal BETWEEN :mulai AND :sampai";
    $params[':mulai'] = $filter_mulai;
    $params[':sampai'] = $filter_sampai;
}
if (!empty($filter_nama)) {
    $sql .= " AND g.nama_lengkap = :nama";
    $params[':nama'] = $filter_nama;
}

if ($sort == 'tanggal_asc') { $sql .= " ORDER BY a.tanggal ASC, a.waktu_hadir ASC"; }
elseif ($sort == 'nama_asc') { $sql .= " ORDER BY g.nama_lengkap ASC, a.tanggal DESC"; }
elseif ($sort == 'nama_desc') { $sql .= " ORDER BY g.nama_lengkap DESC, a.tanggal DESC"; }
else { $sql .= " ORDER BY a.tanggal DESC, a.waktu_hadir DESC"; }

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$data_absen = $stmt->fetchAll();

$query_string = http_build_query($_GET);
$url_pdf = "cetak_absen.php?" . $query_string;
$url_excel = "export_excel_absen.php?" . $query_string;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Absensi - <?= htmlspecialchars($nama_aplikasi); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
        #page-content-wrapper { flex: 1; width: 100%; min-width: 0; transition: all 0.3s ease-in-out; overflow: hidden; }
        .topbar { background-color: #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.05); padding: 15px 30px; }
        .btn-toggle { background: transparent; border: none; font-size: 1.5rem; color: #0A2647; cursor: pointer; }
        @media (max-width: 768px) { 
            #sidebar-wrapper { margin-left: -260px; position: fixed; top: 0; bottom: 0; height: 100%; z-index: 9999; } 
            #wrapper.toggled #sidebar-wrapper { margin-left: 0; } 
        }
        .card-table { border: none; box-shadow: 0 5px 15px rgba(0,0,0,0.03); border-radius: 15px; overflow: hidden; }
        .table-responsive { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; padding-bottom: 10px; }
        .table th, .table td { white-space: nowrap !important; font-size: 0.95rem; vertical-align: middle; }
        .table-responsive::-webkit-scrollbar { height: 10px; }
        .table-responsive::-webkit-scrollbar-track { background: #f1f5f9; border-radius: 10px; }
        .table-responsive::-webkit-scrollbar-thumb { background-color: #144272; border-radius: 10px; border: 2px solid #f1f5f9; }
        .img-preview { width: 50px; height: 50px; object-fit: cover; border-radius: 8px; border: 2px solid #e2e8f0; cursor: pointer; transition: 0.3s ease; margin-top: 5px; }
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
                <a href="kelola_siswa.php" class="list-group-item"><i class="fas fa-user-graduate"></i> Data Siswa</a>
                
                <small class="text-uppercase px-4 pb-2 pt-4 text-white-50" style="font-size: 0.75rem;">Manajemen Laporan</small>
                <a href="laporan_absen.php" class="list-group-item active"><i class="fas fa-clipboard-check"></i> Laporan Absensi</a>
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
                        <h3 class="fw-bold mb-0" style="color: #0A2647;"><i class="fas fa-clipboard-check text-success me-2"></i> Laporan Absensi Guru</h3>
                        <span class="badge bg-primary fs-6 mt-2 shadow-sm"><i class="fas fa-calendar-alt me-1"></i> T.P. <?= htmlspecialchars($tahun_aktif); ?></span>
                    </div>
                    <div class="mt-3 mt-md-0">
                        <a href="<?= $url_pdf ?>" target="_blank" class="btn btn-danger rounded-pill px-4 shadow-sm me-2"><i class="fas fa-file-pdf me-2"></i>Cetak PDF</a>
                        <a href="<?= $url_excel ?>" class="btn btn-success rounded-pill px-4 shadow-sm"><i class="fas fa-file-excel me-2"></i>Export Excel</a>
                    </div>
                </div>

                <?php if (isset($_SESSION['pesan'])): ?>
                    <?= $_SESSION['pesan']; unset($_SESSION['pesan']); ?>
                <?php endif; ?>
                
                <div class="card card-table mb-4 p-3 bg-white shadow-sm">
                    <form method="GET" action="" class="row g-3 align-items-end">
                        <div class="col-md-2">
                            <label class="form-label fw-bold text-muted small">Dari Tanggal</label>
                            <input type="date" name="mulai" class="form-control" value="<?= htmlspecialchars($filter_mulai); ?>" style="border-radius: 8px;" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-bold text-muted small">Sampai Tanggal</label>
                            <input type="date" name="sampai" class="form-control" value="<?= htmlspecialchars($filter_sampai); ?>" style="border-radius: 8px;" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-muted small">Pilih Nama Guru</label>
                            <select name="nama" class="form-select" style="border-radius: 8px;">
                                <option value="">--- Semua Guru ---</option>
                                <?php foreach($list_guru as $gr): ?>
                                    <option value="<?= htmlspecialchars($gr['nama_lengkap']); ?>" <?= ($filter_nama == $gr['nama_lengkap']) ? 'selected' : ''; ?>>
                                        <?= htmlspecialchars($gr['nama_lengkap']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-muted small">Urutkan Berdasarkan</label>
                            <select name="sort" class="form-select" style="border-radius: 8px;">
                                <option value="tanggal_desc" <?= $sort == 'tanggal_desc' ? 'selected' : '' ?>>Tanggal Terbaru (Z-A)</option>
                                <option value="tanggal_asc" <?= $sort == 'tanggal_asc' ? 'selected' : '' ?>>Tanggal Terlama (A-Z)</option>
                                <option value="nama_asc" <?= $sort == 'nama_asc' ? 'selected' : '' ?>>Nama Guru (A-Z)</option>
                                <option value="nama_desc" <?= $sort == 'nama_desc' ? 'selected' : '' ?>>Nama Guru (Z-A)</option>
                            </select>
                        </div>
                        <div class="col-md-2 d-grid">
                            <button type="submit" class="btn btn-primary rounded-3 shadow-sm" style="background: linear-gradient(135deg, #0A2647, #144272); border: none;"><i class="fas fa-filter me-1"></i> Filter Data</button>
                        </div>
                    </form>
                </div>

                <div class="card card-table">
                    <div class="card-body p-0">
                        <div class="table-responsive px-3 pb-3 pt-2">
                            <table class="table table-hover align-middle mb-0 text-nowrap">
                                <thead style="background-color: #f8f9fa; border-bottom: 2px solid #e2e8f0;">
                                    <tr class="text-center text-muted">
                                        <th class="py-3">No</th><th class="py-3">Hari, Tanggal</th><th class="py-3 text-start">Nama Guru</th>
                                        <th class="py-3">Waktu Hadir</th><th class="py-3">Waktu Pulang</th><th class="py-3">Maps</th>
                                        <th class="py-3">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($data_absen) > 0): ?>
                                        <?php 
                                        $no = 1; 
                                        $hari_indo = ['Sunday'=>'Minggu','Monday'=>'Senin','Tuesday'=>'Selasa','Wednesday'=>'Rabu','Thursday'=>'Kamis','Friday'=>'Jumat','Saturday'=>'Sabtu'];
                                        foreach ($data_absen as $absen): 
                                            $hari = $hari_indo[date('l', strtotime($absen['tanggal']))];
                                        ?>
                                        <tr>
                                            <td class="text-center fw-bold text-muted"><?= $no++; ?></td>
                                            <td class="text-center fw-semibold text-dark"><?= $hari ?>, <?= date('d-m-Y', strtotime($absen['tanggal'])); ?></td>
                                            <td><b style="color: #144272;"><?= htmlspecialchars($absen['nama_lengkap']); ?></b><br><small class="text-muted"><i class="fas fa-id-badge me-1"></i> <?= htmlspecialchars($absen['nip']); ?></small></td>
                                            <td class="text-center">
                                                <span class="badge bg-success bg-opacity-10 text-success border border-success px-3 py-2 rounded-pill"><i class="fas fa-sign-in-alt me-1"></i> <?= $absen['waktu_hadir']; ?></span><br>
                                                <?php if(!empty($absen['foto_hadir'])): ?><img src="proxy_foto.php?id=<?= $absen['foto_hadir']; ?>" class="img-preview shadow-sm" data-bs-toggle="modal" data-bs-target="#fotoModal" onclick="tampilkanFoto('proxy_foto.php?id=<?= $absen['foto_hadir']; ?>', 'Hadir: <?= htmlspecialchars($absen['nama_lengkap'], ENT_QUOTES); ?>')"><?php else: ?><small class="text-muted d-block mt-2">Tanpa foto</small><?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <?php if ($absen['waktu_pulang']): ?>
                                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger px-3 py-2 rounded-pill"><i class="fas fa-sign-out-alt me-1"></i> <?= $absen['waktu_pulang']; ?></span><br>
                                                    <?php if(!empty($absen['foto_pulang'])): ?><img src="proxy_foto.php?id=<?= $absen['foto_pulang']; ?>" class="img-preview shadow-sm" data-bs-toggle="modal" data-bs-target="#fotoModal" onclick="tampilkanFoto('proxy_foto.php?id=<?= $absen['foto_pulang']; ?>', 'Pulang: <?= htmlspecialchars($absen['nama_lengkap'], ENT_QUOTES); ?>')"><?php else: ?><small class="text-muted d-block mt-2">Tanpa foto</small><?php endif; ?>
                                                <?php else: ?><span class="badge bg-warning text-dark px-3 py-2 rounded-pill"><i class="fas fa-clock me-1"></i> Belum Pulang</span><?php endif; ?>
                                            </td>
                                            
                                            <td class="text-center">
                                                <?php if(!empty($absen['lat_hadir']) && !empty($absen['lng_hadir'])): ?>
                                                    <a href="https://www.google.com/maps?q=<?= $absen['lat_hadir']; ?>,<?= $absen['lng_hadir']; ?>" target="_blank" class="btn btn-sm btn-outline-info rounded-pill px-3 shadow-sm">
                                                        <i class="fas fa-map-marker-alt"></i> Lokasi
                                                    </a>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary rounded-pill px-3 py-2"><i class="fas fa-info-circle"></i> Tanpa Lokasi</span>
                                                <?php endif; ?>
                                            </td>
                                            
                                            <td class="text-center">
                                                <button class="btn btn-sm btn-warning rounded-pill px-3 btn-edit-absen shadow-sm" data-bs-toggle="modal" data-bs-target="#modalEditAbsen" data-id="<?= $absen['id']; ?>" data-nama="<?= htmlspecialchars($absen['nama_lengkap'], ENT_QUOTES); ?>" data-tanggal="<?= date('d-m-Y', strtotime($absen['tanggal'])); ?>" data-hadir="<?= $absen['waktu_hadir']; ?>" data-pulang="<?= $absen['waktu_pulang']; ?>">
                                                    <i class="fas fa-edit"></i> Edit
                                                </button><br>
                                                <a href="?hapus_absen=<?= $absen['id']; ?>" class="btn btn-sm btn-danger rounded-pill px-3 mt-1 shadow-sm" onclick="return confirm('Apakah Anda yakin ingin menghapus data absensi <?= htmlspecialchars($absen['nama_lengkap'], ENT_QUOTES); ?> tanggal <?= date('d-m-Y', strtotime($absen['tanggal'])); ?>?')">
                                                    <i class="fas fa-trash"></i> Hapus
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="7" class="text-center text-danger fw-bold py-5">Tidak ada data absensi untuk T.P <?= htmlspecialchars($tahun_aktif); ?> di rentang tanggal tersebut.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="fotoModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow-lg" style="border-radius: 15px;"><div class="modal-header text-white" style="background: linear-gradient(135deg, #0A2647 0%, #144272 100%); border-radius: 15px 15px 0 0;"><h5 class="modal-title fw-bold" id="fotoModalLabel"><i class="fas fa-camera me-2"></i> Preview Foto</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div><div class="modal-body text-center p-4 bg-light"><img id="gambarModal" src="" alt="Loading..." class="shadow-sm" style="width: 100%; height: auto; border-radius: 8px;"></div></div></div></div>

    <div class="modal fade" id="modalEditAbsen" tabindex="-1"><div class="modal-dialog"><div class="modal-content border-0 shadow-lg" style="border-radius: 15px;"><form method="POST" action=""><div class="modal-header text-white" style="background: linear-gradient(135deg, #ffc107 0%, #d39e00 100%); border-radius: 15px 15px 0 0;"><h5 class="modal-title fw-bold text-dark"><i class="fas fa-edit me-2"></i> Edit Waktu Absensi</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body p-4 bg-light"><input type="hidden" name="id_absen" id="edit_id_absen"><div class="mb-3"><label class="form-label fw-bold text-muted">Nama Guru & Tanggal</label><input type="text" id="edit_info_guru" class="form-control bg-white" readonly disabled></div><div class="mb-3"><label class="form-label fw-bold text-success"><i class="fas fa-sign-in-alt me-1"></i> Waktu Hadir (H:i:s)</label><input type="time" step="1" name="waktu_hadir" id="edit_waktu_hadir" class="form-control" required></div><div class="mb-3"><label class="form-label fw-bold text-danger"><i class="fas fa-sign-out-alt me-1"></i> Waktu Pulang (H:i:s)</label><input type="time" step="1" name="waktu_pulang" id="edit_waktu_pulang" class="form-control"><small class="text-muted">Kosongkan jika guru belum absen pulang.</small></div></div><div class="modal-footer bg-white" style="border-radius: 0 0 15px 15px;"><button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button><button type="submit" name="simpan_edit_absen" class="btn btn-warning rounded-pill px-4 fw-bold shadow-sm"><i class="fas fa-save me-2"></i> Simpan Perubahan</button></div></form></div></div></div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById("menu-toggle").addEventListener("click", function(e) { e.preventDefault(); document.getElementById("wrapper").classList.toggle("toggled"); });
        function tampilkanFoto(urlFoto, judulFoto) { document.getElementById('gambarModal').src = urlFoto; document.getElementById('fotoModalLabel').innerText = judulFoto; }
        $(document).on("click", ".btn-edit-absen", function () {
            $('#edit_id_absen').val($(this).data('id')); $('#edit_info_guru').val($(this).data('nama') + " (" + $(this).data('tanggal') + ")");
            $('#edit_waktu_hadir').val($(this).data('hadir')); $('#edit_waktu_pulang').val($(this).data('pulang'));
        });
    </script>
</body>
</html>