<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../login.php"); exit;
}

// INJEKSI GLOBAL TAHUN PELAJARAN
$tahun_aktif = $_SESSION['tahun_aktif'] ?? '2025/2026';

// =====================================================================================
// ENDPOINT AJAX: Mengambil data kehadiran siswa yang sinkron dengan Tahun Pelajaran
// =====================================================================================
if (isset($_GET['ajax_kehadiran'])) {
    @ob_clean(); // Bersihkan output sebelum mengirim respon AJAX
    header('Content-Type: text/plain');
    try {
        $kelas_nama = trim($_GET['kelas']);
        $tgl = trim($_GET['tanggal']);
        
        $stmtG = $conn->prepare("SELECT id FROM guru WHERE user_id = ?");
        $stmtG->execute([$_SESSION['user_id']]);
        $g_data = $stmtG->fetch();
        $id_guru = $g_data['id'] ?? 0;

        // Mencari data absen di tahun pelajaran aktif
        $sql = "SELECT a.status, COUNT(*) as total 
                FROM absensi_siswa a 
                JOIN siswa s ON a.siswa_id = s.id 
                JOIN kelas k ON s.kelas_id = k.id 
                WHERE k.nama_kelas = ? AND a.tanggal = ? AND a.guru_id = ? AND a.tahun_pelajaran = ?
                GROUP BY a.status";
        $stmtA = $conn->prepare($sql);
        $stmtA->execute([$kelas_nama, $tgl, $id_guru, $tahun_aktif]);
        $absen = $stmtA->fetchAll();
        
        $h = 0; $s = 0; $i = 0; $a = 0;
        foreach($absen as $row) {
            if($row['status'] == 'H') $h = $row['total'];
            if($row['status'] == 'S') $s = $row['total'];
            if($row['status'] == 'I') $i = $row['total'];
            if($row['status'] == 'A') $a = $row['total'];
        }
        
        if ($h == 0 && $s == 0 && $i == 0 && $a == 0) {
            echo "Belum ada data absen siswa dari Anda hari ini.";
        } else {
            echo "Hadir: $h, Sakit: $s, Izin: $i, Alpa: $a";
        }
    } catch (Exception $e) {
        echo "Error DB: " . $e->getMessage();
    }
    exit; 
}
// =====================================================================================

// Data Guru
$stmtG = $conn->prepare("SELECT * FROM guru WHERE user_id = ?");
$stmtG->execute([$_SESSION['user_id']]);
$guru = $stmtG->fetch();
$guru_id = $guru['id'];

$kelas_array = array_filter(array_map('trim', explode(',', $guru['kelas_diajar'])));

$stmtSet = $conn->query("SELECT latitude, longitude, radius, status_lokasi_jurnal, nama_aplikasi FROM pengaturan WHERE id = 1");
$pengaturan = $stmtSet->fetch();
$nama_aplikasi = $pengaturan['nama_aplikasi'] ?? 'SINAR SPEGRIMA';

// Riwayat Jurnal (Hanya Tampilkan Tahun Aktif)
$stmtJurnal = $conn->prepare("SELECT * FROM jurnal_mengajar WHERE guru_id = ? AND tahun_pelajaran = ? ORDER BY tanggal DESC, id DESC");
$stmtJurnal->execute([$guru_id, $tahun_aktif]);
$data_jurnal = $stmtJurnal->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jurnal Mengajar - <?= htmlspecialchars($nama_aplikasi); ?></title>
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
        .list-group-item { background: transparent; color: rgba(255, 255, 255, 0.7); border: none; padding: 15px 25px; font-weight: 500; transition: all 0.2s ease; display: block; text-decoration: none;}
        .list-group-item i { width: 25px; margin-right: 10px; }
        .list-group-item:hover, .list-group-item.active { color: #fff; background: rgba(255, 255, 255, 0.15); border-left: 4px solid #60a5fa; padding-left: 21px; }
        
        #page-content-wrapper { flex: 1; width: 100%; min-width: 0; transition: all 0.3s; overflow-x: hidden; }
        .topbar { background: #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.05); padding: 15px 30px; }
        .btn-toggle { background: transparent; border: none; font-size: 1.5rem; color: #0A2647; cursor: pointer; }
        .card-custom { border: none; box-shadow: 0 5px 15px rgba(0,0,0,0.03); border-radius: 12px; }
        
        .table-responsive { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; padding-bottom: 10px; }
        .table-jurnal { min-width: 1300px; }
        .table th, .table td { vertical-align: top; font-size: 0.95rem; }
        
        @media (max-width: 768px) { #sidebar-wrapper { margin-left: -260px; position: fixed; top: 0; bottom: 0; height: 100%; z-index: 9999; } #wrapper.toggled #sidebar-wrapper { margin-left: 0; } }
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
                <a href="absensi_siswa.php" class="list-group-item"><i class="fas fa-user-check"></i> Input Absensi</a>
                <a href="rekap_absensi_siswa.php" class="list-group-item"><i class="fas fa-calendar-alt"></i> Rekap Absensi</a>
                <a href="penilaian_siswa.php" class="list-group-item"><i class="fas fa-star"></i> Penilaian Siswa</a>
                
                <small class="text-uppercase px-4 pb-2 pt-4 text-white-50" style="font-size: 0.75rem;">Aktivitas Mandiri</small>
                <a href="absensi.php" class="list-group-item"><i class="fas fa-camera"></i> Absen Kehadiran</a>
                <a href="rencana_pembelajaran.php" class="list-group-item"><i class="fas fa-file-alt"></i> Rencana Pembelajaran</a>
                <a href="jurnal.php" class="list-group-item active"><i class="fas fa-book-open"></i> Jurnal Mengajar</a>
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
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
                    <div>
                        <h3 class="fw-bold mb-0" style="color: #0A2647;"><i class="fas fa-book-open text-primary me-2"></i> Jurnal Mengajar</h3>
                        <span class="badge bg-primary fs-6 mt-2 shadow-sm"><i class="fas fa-calendar-alt me-1"></i> T.P. <?= htmlspecialchars($tahun_aktif); ?></span>
                    </div>
                    <div class="mt-2 mt-md-0 d-flex align-items-center gap-2 flex-wrap">
                        <a href="cetak_jurnal_guru.php" target="_blank" class="btn btn-danger rounded-pill px-3 shadow-sm"><i class="fas fa-file-pdf me-1"></i> Cetak PDF</a>
                        <a href="export_jurnal_guru.php" class="btn btn-success rounded-pill px-3 shadow-sm"><i class="fas fa-file-excel me-1"></i> Export Excel</a>
                        
                        <div id="gps-status" class="badge bg-warning text-dark px-3 py-2 border"><i class="fas fa-spinner fa-spin me-1"></i> Mendeteksi Lokasi...</div>
                        <button class="btn btn-primary rounded-pill px-4 shadow-sm" id="btnTambahJurnal" data-bs-toggle="modal" data-bs-target="#modalJurnal" onclick="resetForm()" disabled><i class="fas fa-plus-circle me-1"></i> Tambah Jurnal</button>
                    </div>
                </div>

                <?php if (isset($_SESSION['pesan'])): ?>
                    <?= $_SESSION['pesan']; unset($_SESSION['pesan']); ?>
                <?php endif; ?>

                <div class="card card-custom bg-white p-3">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered align-middle mb-0 table-jurnal">
                            <thead class="table-light text-center">
                                <tr>
                                    <th class="align-middle" style="width: 50px;">No</th>
                                    <th class="align-middle" style="width: 100px;">Tanggal</th>
                                    <th class="align-middle text-start" style="width: 200px;">Guru, Mapel & Kelas</th>
                                    <th class="align-middle text-start" style="width: 250px;">Materi yang Diajarkan</th>
                                    <th class="align-middle" style="width: 150px;">Ketercapaian</th>
                                    <th class="align-middle" style="width: 180px;">Kehadiran Siswa</th>
                                    <th class="align-middle text-start" style="width: 200px;">Masalah / Hambatan</th>
                                    <th class="align-middle text-start" style="width: 200px;">Solusi</th>
                                    <th class="align-middle" style="width: 100px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($data_jurnal)): ?>
                                    <tr><td colspan="9" class="text-center text-muted py-4">Belum ada jurnal yang diposting pada T.P <?= htmlspecialchars($tahun_aktif); ?>.</td></tr>
                                <?php endif; ?>
                                
                                <?php $no=1; foreach($data_jurnal as $j): ?>
                                <tr>
                                    <td class="text-center fw-bold"><?= $no++; ?></td>
                                    <td class="text-center"><b><?= date('d/m/Y', strtotime($j['tanggal'])); ?></b></td>
                                    <td>
                                        <b class="text-primary"><?= htmlspecialchars($guru['nama_lengkap']); ?></b><br>
                                        <small class="text-muted"><i class="fas fa-book me-1"></i> <?= htmlspecialchars($j['mata_pelajaran']); ?></small><br>
                                        <small class="text-muted"><i class="fas fa-chalkboard me-1"></i> Kelas: <b><?= htmlspecialchars($j['kelas']); ?></b></small>
                                    </td>
                                    <td style="white-space: normal;"><small><?= nl2br(htmlspecialchars($j['materi'])); ?></small></td>
                                    <td class="text-center"><span class="badge bg-info text-dark text-wrap w-100"><?= htmlspecialchars($j['ketercapaian']); ?></span></td>
                                    <td class="text-center" style="white-space: normal;">
                                        <small class="fw-bold"><?= nl2br(htmlspecialchars($j['kehadiran'])); ?></small>
                                    </td>
                                    <td class="text-danger" style="white-space: normal;"><small><?= nl2br(htmlspecialchars($j['hambatan'] ?? '-')); ?></small></td>
                                    <td class="text-success" style="white-space: normal;"><small><?= nl2br(htmlspecialchars($j['solusi'] ?? '-')); ?></small></td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-warning rounded-pill px-3 mb-1 btn-edit shadow-sm w-100" 
                                            data-bs-toggle="modal" data-bs-target="#modalJurnal" 
                                            data-id="<?= $j['id']; ?>" data-tanggal="<?= $j['tanggal']; ?>" 
                                            data-kelas="<?= htmlspecialchars($j['kelas'], ENT_QUOTES); ?>" 
                                            data-mapel="<?= htmlspecialchars($j['mata_pelajaran'], ENT_QUOTES); ?>" 
                                            data-materi="<?= htmlspecialchars($j['materi'], ENT_QUOTES); ?>" 
                                            data-ketercapaian="<?= htmlspecialchars($j['ketercapaian'], ENT_QUOTES); ?>" 
                                            data-kehadiran="<?= htmlspecialchars($j['kehadiran'], ENT_QUOTES); ?>" 
                                            data-hambatan="<?= htmlspecialchars($j['hambatan'] ?? '', ENT_QUOTES); ?>" 
                                            data-solusi="<?= htmlspecialchars($j['solusi'] ?? '', ENT_QUOTES); ?>">
                                            <i class="fas fa-edit"></i> Edit
                                        </button><br>
                                        <a href="../proses/proses_jurnal.php?hapus=<?= $j['id']; ?>" class="btn btn-sm btn-danger rounded-pill px-3 shadow-sm w-100" onclick="return confirm('Hapus jurnal ini?')"><i class="fas fa-trash"></i> Hapus</a>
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

    <div class="modal fade" id="modalJurnal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 15px;">
                <form action="../proses/proses_jurnal.php" method="POST">
                    <div class="modal-header text-white" style="background: linear-gradient(135deg, #0A2647 0%, #144272 100%); border-radius: 15px 15px 0 0;">
                        <h5 class="modal-title fw-bold" id="modalTitle"><i class="fas fa-edit me-2"></i> Form Jurnal Mengajar</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4 bg-light">
                        <input type="hidden" name="id_jurnal" id="id_jurnal">
                        <input type="hidden" name="latitude" id="lat">
                        <input type="hidden" name="longitude" id="lng">
                        
                        <input type="hidden" name="tahun_pelajaran" value="<?= htmlspecialchars($tahun_aktif); ?>">
                        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold">Tanggal</label>
                                <input type="date" name="tanggal" id="tanggal" class="form-control bg-white" value="<?= date('Y-m-d'); ?>" required onchange="fetchKehadiran()">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold">Kelas Diajar</label>
                                <select name="kelas" id="kelas" class="form-select bg-white" required onchange="fetchKehadiran()">
                                    <option value="">-- Pilih Kelas --</option>
                                    <?php foreach($kelas_array as $k): ?>
                                        <option value="<?= htmlspecialchars($k); ?>"><?= htmlspecialchars($k); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold text-muted">Mata Pelajaran</label>
                                <input type="text" name="mata_pelajaran" id="mata_pelajaran" class="form-control bg-light text-muted" value="<?= htmlspecialchars($guru['mata_pelajaran']); ?>" readonly required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold text-primary">Materi yang Diajarkan</label>
                            <textarea name="materi" id="materi" class="form-control" rows="3" placeholder="Deskripsikan materi yang telah diselesaikan di kelas" required></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold text-success">Ketercapaian Target</label>
                                <input type="text" name="ketercapaian" id="ketercapaian" class="form-control" placeholder="Cth: 85% atau Materi tuntas" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold text-info"><i class="fas fa-users me-1"></i> Kehadiran Siswa</label>
                                <input type="text" name="kehadiran" id="kehadiran" class="form-control fw-bold bg-white border-info" placeholder="Pilih kelas & tgl di atas..." readonly required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold text-danger">Masalah / Hambatan</label>
                                <textarea name="hambatan" id="hambatan" class="form-control" rows="2" placeholder="Isi '-' jika tidak ada"></textarea>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold text-success">Solusi</label>
                                <textarea name="solusi" id="solusi" class="form-control" rows="2" placeholder="Isi '-' jika tidak ada"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-white" style="border-radius: 0 0 15px 15px;">
                        <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="simpan_jurnal" class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm"><i class="fas fa-save me-2"></i> Posting Jurnal</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById("menu-toggle").addEventListener("click", function(e) { e.preventDefault(); document.getElementById("wrapper").classList.toggle("toggled"); });

        function fetchKehadiran() {
            let kelas = $('#kelas').val();
            let tanggal = $('#tanggal').val();
            
            if(kelas !== '' && tanggal !== '') {
                $('#kehadiran').val('Mencari data...');
                $.ajax({
                    url: 'jurnal.php',
                    type: 'GET',
                    data: { ajax_kehadiran: 1, kelas: kelas, tanggal: tanggal },
                    success: function(response) {
                        $('#kehadiran').val(response.trim()); 
                    },
                    error: function() {
                        $('#kehadiran').val('Gagal mengambil data dari server');
                    }
                });
            } else {
                $('#kehadiran').val('');
            }
        }

        function resetForm() {
            $('#id_jurnal, #materi, #ketercapaian, #hambatan, #solusi').val('');
            $('#kelas').val('');
            $('#kehadiran').val('');
            $('#tanggal').val('<?= date('Y-m-d'); ?>');
            $('#modalTitle').html('<i class="fas fa-plus-circle me-2"></i> Tambah Jurnal Mengajar Baru');
        }

        $(document).on("click", ".btn-edit", function () {
            $('#modalTitle').html('<i class="fas fa-edit me-2"></i> Edit Data Jurnal');
            $('#id_jurnal').val($(this).data('id')); 
            $('#tanggal').val($(this).data('tanggal'));
            
            let valKelas = $(this).data('kelas');
            if ($("#kelas option[value='" + valKelas + "']").length > 0) {
                $('#kelas').val(valKelas);
            } else {
                $('#kelas').append(new Option(valKelas, valKelas, true, true));
            }
            
            $('#materi').val($(this).data('materi')); 
            $('#ketercapaian').val($(this).data('ketercapaian'));
            $('#kehadiran').val($(this).data('kehadiran')); 
            $('#hambatan').val($(this).data('hambatan'));
            $('#solusi').val($(this).data('solusi'));
        });

        // ==========================================
        // LOGIKA PENGECEKAN LOKASI GPS (JURNAL)
        // ==========================================
        const statusLokasiJurnal = '<?= $pengaturan['status_lokasi_jurnal'] ?? 'Nonaktif'; ?>';
        const schoolLat = <?= !empty($pengaturan['latitude']) ? $pengaturan['latitude'] : 0; ?>;
        const schoolLng = <?= !empty($pengaturan['longitude']) ? $pengaturan['longitude'] : 0; ?>;
        const radiusLimit = <?= !empty($pengaturan['radius']) ? $pengaturan['radius'] : 100; ?>;
        
        const btnTambah = document.getElementById('btnTambahJurnal');
        const gpsStatus = document.getElementById('gps-status');

        function deg2rad(deg) { return deg * (Math.PI/180); }
        function getDistanceFromLatLonInM(lat1, lon1, lat2, lon2) {
            var R = 6371; var dLat = deg2rad(lat2-lat1); var dLon = deg2rad(lon2-lon1); 
            var a = Math.sin(dLat/2) * Math.sin(dLat/2) + Math.cos(deg2rad(lat1)) * Math.cos(deg2rad(lat2)) * Math.sin(dLon/2) * Math.sin(dLon/2); 
            var c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a)); 
            return R * c * 1000; 
        }

        if (statusLokasiJurnal === 'Nonaktif') {
            document.getElementById('lat').value = '0'; document.getElementById('lng').value = '0';
            gpsStatus.className = 'badge bg-info text-white px-3 py-2 border';
            gpsStatus.innerHTML = '<i class="fas fa-info-circle me-1"></i> Mode Bebas Lokasi';
            btnTambah.disabled = false;
        } else {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        const userLat = position.coords.latitude; const userLng = position.coords.longitude;
                        document.getElementById('lat').value = userLat; document.getElementById('lng').value = userLng;
                        const distance = getDistanceFromLatLonInM(schoolLat, schoolLng, userLat, userLng);
                        if (distance <= radiusLimit) {
                            gpsStatus.className = 'badge bg-success px-3 py-2 border';
                            gpsStatus.innerHTML = '<i class="fas fa-check-circle me-1"></i> Lokasi Terverifikasi';
                            btnTambah.disabled = false;
                        } else {
                            gpsStatus.className = 'badge bg-danger px-3 py-2 border';
                            gpsStatus.innerHTML = '<i class="fas fa-times-circle me-1"></i> Di Luar Radius Sekolah';
                        }
                    },
                    function(error) {
                        gpsStatus.className = 'badge bg-danger px-3 py-2 border';
                        gpsStatus.innerHTML = '<i class="fas fa-exclamation-triangle me-1"></i> GPS Gagal Diakses';
                    }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
                );
            } else {
                gpsStatus.innerHTML = '<i class="fas fa-times-circle me-1"></i> Browser Tidak Mendukung GPS';
            }
        }
    </script>
</body>
</html>