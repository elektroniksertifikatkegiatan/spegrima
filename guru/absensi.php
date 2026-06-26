<?php
session_start();
require_once '../config/koneksi.php';

date_default_timezone_set('Asia/Makassar');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../login.php");
    exit;
}

// INJEKSI GLOBAL TAHUN PELAJARAN
$tahun_aktif = $_SESSION['tahun_aktif'] ?? '2025/2026';

// Ambil data guru
$stmt = $conn->prepare("SELECT * FROM guru WHERE user_id = :user_id");
$stmt->execute([':user_id' => $_SESSION['user_id']]);
$guru = $stmt->fetch();
$guru_id = $guru['id'];
$nama_guru = $guru['nama_lengkap'];

// Ambil data pengaturan lokasi
$stmtPengaturan = $conn->query("SELECT * FROM pengaturan WHERE id = 1");
$pengaturan = $stmtPengaturan->fetch();
$status_lokasi_absen = isset($pengaturan['status_lokasi_absen']) ? $pengaturan['status_lokasi_absen'] : 'Nonaktif';

$tanggal_hari_ini = date('Y-m-d');

// 1. CEK STATUS ABSEN HARI INI (FILTER TAHUN PELAJARAN)
$stmtCek = $conn->prepare("SELECT * FROM absensi WHERE guru_id = :guru_id AND tanggal = :tanggal AND tahun_pelajaran = :tahun_aktif");
$stmtCek->execute([':guru_id' => $guru_id, ':tanggal' => $tanggal_hari_ini, ':tahun_aktif' => $tahun_aktif]);
$absen_hari_ini = $stmtCek->fetch();

$attr_hadir = '';
$attr_pulang = 'disabled'; 

if ($absen_hari_ini) {
    $attr_hadir = 'disabled'; 
    if (empty($absen_hari_ini['waktu_pulang'])) {
        $attr_pulang = ''; 
    } else {
        $attr_pulang = 'disabled'; 
    }
}

// 2. AMBIL SELURUH RIWAYAT ABSENSI GURU INI (HANYA TAHUN AKTIF)
$stmtRiwayat = $conn->prepare("SELECT * FROM absensi WHERE guru_id = :guru_id AND tahun_pelajaran = :tahun_aktif ORDER BY tanggal DESC");
$stmtRiwayat->execute([':guru_id' => $guru_id, ':tahun_aktif' => $tahun_aktif]);
$riwayat_absen = $stmtRiwayat->fetchAll();

$hari_indo = ['Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu', 'Sunday' => 'Minggu'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absensi Kamera - <?= htmlspecialchars($pengaturan['nama_aplikasi'] ?? 'Aplikasi'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    
    <style>
        body { background: #f4f7f6; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        
        #my_camera {
            width: 320px !important;
            height: 240px !important;
            margin: 0 auto;
            border-radius: 12px;
            overflow: hidden;
            border: 4px solid #0d6efd; 
            box-shadow: 0 10px 20px rgba(0,0,0,0.15);
            background: transparent;
        }
        #my_camera video { width: 100% !important; height: 100% !important; object-fit: cover; }
        .img-preview { width: 50px; height: 50px; object-fit: cover; border-radius: 8px; border: 1px solid #ddd; }
    </style>
</head>
<body>

<div class="container mt-4 mb-5">
    <a href="dashboard.php" class="btn btn-secondary mb-3"><i class="fas fa-arrow-left"></i> Kembali ke Dashboard</a>
    
    <div id="lokasi-status" class="alert alert-warning text-center fw-bold shadow-sm">
        <i class="fas fa-spinner fa-spin me-2"></i> Sistem sedang menyiapkan kamera...
    </div>

    <div class="row justify-content-center">
        <div class="col-md-12 col-lg-8">
            <div class="card shadow-sm border-0 mb-4 text-center p-4">
                <h4 class="fw-bold text-dark mb-3"><i class="fas fa-camera text-primary"></i> Absensi Wajah & Lokasi</h4>
                <p class="text-muted small mb-4">Pastikan wajah Anda terlihat jelas di dalam bingkai.</p>
                
                <div id="my_camera" class="mb-3"></div>
                
                <input type="hidden" id="latitude">
                <input type="hidden" id="longitude">

                <div class="d-grid gap-3 d-md-flex justify-content-md-center mt-3">
                    <button class="btn btn-success btn-lg px-4" id="btnHadir" onclick="prosesAbsen()" <?= $attr_hadir; ?> disabled>
                        <i class="fas fa-sign-in-alt"></i> Absen Hadir
                    </button>
                    <button class="btn btn-danger btn-lg px-4" id="btnPulang" onclick="prosesAbsen()" <?= $attr_pulang; ?> disabled>
                        <i class="fas fa-sign-out-alt"></i> Absen Pulang
                    </button>
                </div>
                
                <?php if($attr_hadir == 'disabled' && $attr_pulang == 'disabled'): ?>
                    <div class="alert alert-success mt-4 mb-0 fw-bold">
                        <i class="fas fa-check-circle"></i> Anda sudah menyelesaikan absen Hadir dan Pulang hari ini. Terima kasih!
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mt-4 mb-3 flex-wrap">
        <div>
            <h5 class="fw-bold text-dark mb-0"><i class="fas fa-history text-secondary me-2"></i> Riwayat Absensi Anda</h5>
            <span class="badge bg-primary mt-1">T.P. <?= htmlspecialchars($tahun_aktif); ?></span>
        </div>
        <div class="mt-2 mt-md-0 d-flex gap-2">
            <a href="cetak_absen_mandiri.php" target="_blank" class="btn btn-danger btn-sm rounded-pill px-3 shadow-sm"><i class="fas fa-file-pdf me-1"></i> Cetak PDF</a>
            <a href="export_absen_mandiri.php" class="btn btn-success btn-sm rounded-pill px-3 shadow-sm"><i class="fas fa-file-excel me-1"></i> Export Excel</a>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body p-3">
            <div class="table-responsive">
                <table id="tableRiwayat" class="table table-striped table-bordered align-middle w-100 text-center">
                    <thead class="table-dark">
                        <tr>
                            <th>Hari, Tanggal</th>
                            <th>Waktu Kehadiran</th>
                            <th>Waktu Kepulangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($riwayat_absen) > 0): ?>
                            <?php foreach($riwayat_absen as $row): 
                                $hari_row = $hari_indo[date('l', strtotime($row['tanggal']))];
                                $tgl_row = date('d-m-Y', strtotime($row['tanggal']));
                                
                                $waktu_h = !empty($row['waktu_hadir']) ? $row['waktu_hadir'] . " WITA" : "-";
                                $waktu_p = !empty($row['waktu_pulang']) ? $row['waktu_pulang'] . " WITA" : "Belum Pulang";
                            ?>
                            <tr>
                                <td><b><?= $hari_row ?></b>, <?= $tgl_row ?></td>
                                <td>
                                    <span class="badge bg-success mb-1"><i class="fas fa-sign-in-alt"></i> <?= $waktu_h ?></span><br>
                                    <?php if(!empty($row['foto_hadir'])): ?>
                                        <img src="../admin/proxy_foto.php?id=<?= $row['foto_hadir'] ?>" class="img-preview mt-1 exclude-export" alt="Hadir">
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if(!empty($row['waktu_pulang'])): ?>
                                        <span class="badge bg-danger mb-1"><i class="fas fa-sign-out-alt"></i> <?= $waktu_p ?></span><br>
                                        <?php if(!empty($row['foto_pulang'])): ?>
                                            <img src="../admin/proxy_foto.php?id=<?= $row['foto_pulang'] ?>" class="img-preview mt-1 exclude-export" alt="Pulang">
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark"><i class="fas fa-clock"></i> Belum Pulang</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/webcamjs/1.0.26/webcam.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

<script>
    $(document).ready(function() {
        $('#tableRiwayat').DataTable({
            "language": { "url": "//cdn.datatables.net/plug-ins/1.13.6/i18n/id.json" },
            "order": [], "pageLength": 10
        });
    });

    Webcam.set({ width: 320, height: 240, dest_width: 320, dest_height: 240, image_format: 'jpeg', jpeg_quality: 90 });
    Webcam.attach('#my_camera');

    // ==========================================
    // LOGIKA PENGECEKAN LOKASI GPS & ERROR HANDLING
    // ==========================================
    const statusLokasiAbsen = '<?= $status_lokasi_absen; ?>';
    const schoolLat = <?= !empty($pengaturan['latitude']) ? $pengaturan['latitude'] : 0; ?>;
    const schoolLng = <?= !empty($pengaturan['longitude']) ? $pengaturan['longitude'] : 0; ?>;
    const radiusLimit = <?= !empty($pengaturan['radius']) ? $pengaturan['radius'] : 100; ?>;
    
    const btnHadir = document.getElementById('btnHadir');
    const btnPulang = document.getElementById('btnPulang');
    const lokasiStatus = document.getElementById('lokasi-status');
    
    function tanganiErrorGPS(error) {
        if (statusLokasiAbsen === 'Nonaktif') {
            document.getElementById('latitude').value = '0';
            document.getElementById('longitude').value = '0';
            lokasiStatus.className = 'alert alert-info text-center fw-bold shadow-sm';
            lokasiStatus.innerHTML = '<i class="fas fa-info-circle fa-lg me-2"></i> Mode Bebas Lokasi aktif. Absen diizinkan tanpa GPS.';
            <?php if(empty($attr_hadir)): ?> btnHadir.disabled = false; <?php endif; ?>
            <?php if(empty($attr_pulang)): ?> btnPulang.disabled = false; <?php endif; ?>
            return;
        }

        let pesanPeringatan = '';
        switch(error.code) {
            case error.PERMISSION_DENIED:
                pesanPeringatan = "Anda memblokir akses lokasi! Silakan izinkan lokasi di pengaturan browser lalu <b>Refresh halaman</b>.";
                break;
            case error.POSITION_UNAVAILABLE:
                pesanPeringatan = "<b>GPS HP ANDA MATI!</b><br>Pastikan ikon <b>LOKASI / GPS</b> menyala, lalu <b>Refresh halaman ini</b>.";
                break;
            case error.TIMEOUT:
                pesanPeringatan = "Waktu pencarian lokasi habis. Sinyal GPS lemah, silakan cari area terbuka dan <b>Refresh halaman</b>.";
                break;
            default:
                pesanPeringatan = "Terjadi kesalahan sistem GPS yang tidak diketahui.";
                break;
        }

        lokasiStatus.className = 'alert alert-danger text-center shadow-sm';
        lokasiStatus.innerHTML = '<i class="fas fa-exclamation-triangle fa-2x mb-2 text-danger"></i><br><span class="fw-bold fs-6">' + pesanPeringatan + '</span>';
        
        Swal.fire({
            icon: 'error', title: 'GPS Tidak Terdeteksi!', html: pesanPeringatan,
            confirmButtonText: '<i class="fas fa-sync"></i> Muat Ulang', allowOutsideClick: false
        }).then((result) => {
            if (result.isConfirmed) { window.location.reload(); }
        });
    }

    function mintaLokasi(gunakanAkurasiTinggi) {
        const opsi = { enableHighAccuracy: gunakanAkurasiTinggi, timeout: gunakanAkurasiTinggi ? 15000 : 20000, maximumAge: 0 };

        navigator.geolocation.getCurrentPosition(
            function(position) {
                const userLat = position.coords.latitude;
                const userLng = position.coords.longitude;
                document.getElementById('latitude').value = userLat;
                document.getElementById('longitude').value = userLng;
                
                if (statusLokasiAbsen === 'Aktif') {
                    const distance = getDistanceFromLatLonInM(schoolLat, schoolLng, userLat, userLng);
                    if (distance <= radiusLimit) {
                        lokasiStatus.className = 'alert alert-success text-center fw-bold shadow-sm';
                        lokasiStatus.innerHTML = '<i class="fas fa-check-circle fa-lg me-2"></i> Lokasi Terverifikasi! Anda di area sekolah.';
                        <?php if(empty($attr_hadir)): ?> btnHadir.disabled = false; <?php endif; ?>
                        <?php if(empty($attr_pulang)): ?> btnPulang.disabled = false; <?php endif; ?>
                    } else {
                        lokasiStatus.className = 'alert alert-danger text-center fw-bold shadow-sm';
                        lokasiStatus.innerHTML = '<i class="fas fa-times-circle fa-lg me-2"></i> Anda di luar radius sekolah (' + Math.round(distance) + ' meter). Tidak bisa absen!';
                    }
                } else {
                    lokasiStatus.className = 'alert alert-info text-center fw-bold shadow-sm';
                    lokasiStatus.innerHTML = '<i class="fas fa-info-circle fa-lg me-2"></i> Mode Bebas Lokasi aktif. GPS berhasil direkam.';
                    <?php if(empty($attr_hadir)): ?> btnHadir.disabled = false; <?php endif; ?>
                    <?php if(empty($attr_pulang)): ?> btnPulang.disabled = false; <?php endif; ?>
                }
            },
            function(error) {
                if (gunakanAkurasiTinggi && (error.code === error.TIMEOUT || error.code === error.POSITION_UNAVAILABLE)) {
                    lokasiStatus.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Sinyal satelit lemah, mencoba jaringan seluler...';
                    mintaLokasi(false); 
                } else { tanganiErrorGPS(error); }
            }, opsi
        );
    }

    if (statusLokasiAbsen === 'Nonaktif') {
        document.getElementById('latitude').value = '0'; document.getElementById('longitude').value = '0';
        lokasiStatus.className = 'alert alert-info text-center fw-bold shadow-sm';
        lokasiStatus.innerHTML = '<i class="fas fa-info-circle fa-lg me-2"></i> Mode Bebas Lokasi aktif. Mencari GPS (Opsional)...';
        <?php if(empty($attr_hadir)): ?> btnHadir.disabled = false; <?php endif; ?>
        <?php if(empty($attr_pulang)): ?> btnPulang.disabled = false; <?php endif; ?>
    }

    if (navigator.geolocation) { mintaLokasi(true); } 
    else { if (statusLokasiAbsen === 'Aktif') { lokasiStatus.innerHTML = 'Browser Anda tidak mendukung fitur Lokasi GPS.'; } }

    function getDistanceFromLatLonInM(lat1, lon1, lat2, lon2) {
        var R = 6371; var dLat = deg2rad(lat2-lat1); var dLon = deg2rad(lon2-lon1); 
        var a = Math.sin(dLat/2) * Math.sin(dLat/2) + Math.cos(deg2rad(lat1)) * Math.cos(deg2rad(lat2)) * Math.sin(dLon/2) * Math.sin(dLon/2); 
        var c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a)); 
        return R * c * 1000; 
    }
    function deg2rad(deg) { return deg * (Math.PI/180); }

    function prosesAbsen() {
        let lat = document.getElementById('latitude').value;
        let lng = document.getElementById('longitude').value;
        
        if (statusLokasiAbsen === 'Aktif') {
            if (!lat || !lng || lat == '0') { Swal.fire('GPS Belum Terkunci', 'Pastikan GPS hidup dan tunggu hingga verifikasi lokasi hijau.', 'warning'); return; }
        }

        Swal.fire({
            title: 'Memproses Absensi...',
            html: 'Mengunggah foto dan menyinkronkan data. Mohon tunggu sejenak.',
            allowOutsideClick: false,
            didOpen: () => { Swal.showLoading(); }
        });

        Webcam.snap(function(data_uri) {
            $.ajax({
                url: '../proses/proses_absen.php', type: 'POST',
                data: { foto: data_uri, latitude: lat, longitude: lng },
                success: function(response) {
                    try {
                        let res = JSON.parse(response);
                        if (res.status === 'success') {
                            Swal.fire({ icon: 'success', title: 'Berhasil!', text: res.message }).then(() => { window.location.reload(); });
                        } else { Swal.fire('Gagal!', res.message, 'error'); }
                    } catch (e) { Swal.fire('Error Sistem', 'Respon server terganggu (Error 500/Format). Hubungi Admin.', 'error'); }
                },
                error: function() { Swal.fire('Error Jaringan', 'Gagal terhubung ke server/koneksi terputus.', 'error'); }
            });
        });
    }
</script>
</body>
</html>