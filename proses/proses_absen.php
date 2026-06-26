<?php
// MATIKAN NOTIFIKASI ERROR PHP AGAR JSON TIDAK RUSAK SAAT PROSES AJAX
error_reporting(0);
ini_set('display_errors', 0);

session_start();
require_once '../config/koneksi.php';

date_default_timezone_set('Asia/Makassar');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'guru') {
    echo json_encode(['status' => 'error', 'message' => 'Akses tidak sah.']);
    exit;
}

// INJEKSI TAHUN PELAJARAN
$tahun_aktif = $_SESSION['tahun_aktif'] ?? '2025/2026';

// 1. AMBIL NAMA LENGKAP GURU UNTUK NAMA FOLDER
$stmtGuru = $conn->prepare("SELECT id, nama_lengkap FROM guru WHERE user_id = :user_id");
$stmtGuru->execute([':user_id' => $_SESSION['user_id']]);
$guru = $stmtGuru->fetch();

if (!$guru) {
    echo json_encode(['status' => 'error', 'message' => 'Data guru tidak ditemukan.']);
    exit;
}
$guru_id = $guru['id'];
$nama_guru = $guru['nama_lengkap'];

function hitungJarak($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 6371000;
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat/2) * sin($dLat/2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2) * sin($dLon/2);
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    return $earthRadius * $c;
}

// Ambil data pengaturan dan status lokasi dari database
$stmtSet = $conn->query("SELECT latitude, longitude, radius, status_lokasi_absen FROM pengaturan WHERE id = 1");
$pengaturan = $stmtSet->fetch();

$sekolah_lat = $pengaturan['latitude'];
$sekolah_lng = $pengaturan['longitude'];
$batas_radius = $pengaturan['radius'];
$status_lokasi_absen = isset($pengaturan['status_lokasi_absen']) ? $pengaturan['status_lokasi_absen'] : 'Nonaktif';

// Terima koordinat, jadikan '0' sebagai fallback jika kosong
$user_lat = isset($_POST['latitude']) && $_POST['latitude'] !== '' ? $_POST['latitude'] : '0';
$user_lng = isset($_POST['longitude']) && $_POST['longitude'] !== '' ? $_POST['longitude'] : '0';

// JIKA ADMIN MENGAKTIFKAN KUNCI LOKASI ABSEN, MAKA CEK JARAKNYA!
if ($status_lokasi_absen == 'Aktif') {
    // Cegah fatal error tipe data
    if (!is_numeric($sekolah_lat) || !is_numeric($sekolah_lng) || !is_numeric($user_lat) || !is_numeric($user_lng) || $user_lat == '0') {
         echo json_encode(['status' => 'error', 'message' => 'Format koordinat lokasi tidak valid atau GPS belum terkunci.']);
         exit;
    }
    
    $jarak = hitungJarak((float)$sekolah_lat, (float)$sekolah_lng, (float)$user_lat, (float)$user_lng);
    if ($jarak > $batas_radius) {
        echo json_encode(['status' => 'error', 'message' => 'Jarak Anda ' . round($jarak) . ' meter. Anda berada di luar area sekolah!']);
        exit;
    }
}

// =========================================================================
// URL WEB APP GOOGLE APPS SCRIPT MILIK SMP PGRI 5 DENPASAR
// =========================================================================
$script_url = "https://script.google.com/macros/s/AKfycbxovpC47SOR3oy_S0SdytsmNdSImElf27Hlg46qHTK1Fk950PKcF7Ue-XmKtDju6j05og/exec";
// =========================================================================

$foto_b64 = $_POST['foto'];
$foto_b64 = str_replace('data:image/jpeg;base64,', '', $foto_b64);
$foto_b64 = str_replace(' ', '+', $foto_b64);

$tanggal_hari_ini = date('Y-m-d');
$waktu_sekarang = date('H:i:s');
// Format tanggal untuk penamaan file: DD_MM_YYYY (Contoh: 17_05_2026)
$format_tanggal_file = date('d_m_Y'); 

// PASTIKAN CEK ABSEN HANYA DI TAHUN PELAJARAN AKTIF
$stmtCek = $conn->prepare("SELECT id, waktu_hadir, waktu_pulang FROM absensi WHERE guru_id = :guru_id AND tanggal = :tanggal AND tahun_pelajaran = :tahun_aktif");
$stmtCek->execute([':guru_id' => $guru_id, ':tanggal' => $tanggal_hari_ini, ':tahun_aktif' => $tahun_aktif]);
$absen_hari_ini = $stmtCek->fetch();

// 2. FUNGSI UPLOAD KE GOOGLE DRIVE
function uploadKeDrive($script_url, $nama_file, $foto_base64, $nama_folder) {
    $ch = curl_init($script_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        'fileName' => $nama_file,
        'mimeType' => 'image/jpeg',
        'fileData' => $foto_base64,
        'folderName' => $nama_folder 
    ]));
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true); 
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); 
    $response = curl_exec($ch);
    
    if(curl_errno($ch)){
        $error_msg = curl_error($ch);
        curl_close($ch);
        return ['status' => 'error', 'message' => 'Sistem cPanel Error: ' . $error_msg];
    }
    curl_close($ch);

    $decoded = json_decode($response, true);
    if ($decoded === null) {
        $teks_asli = substr(strip_tags($response), 0, 150);
        return ['status' => 'error', 'message' => 'Ditolak Server Google: ' . $teks_asli];
    }

    return $decoded;
}

if (!$absen_hari_ini) {
    // Penamaan file hadir: hadir_DD_MM_YYYY.jpg
    $nama_file_drive = 'hadir_' . $format_tanggal_file . '.jpg';
    $hasil_upload = uploadKeDrive($script_url, $nama_file_drive, $foto_b64, $nama_guru);
    
    if($hasil_upload && isset($hasil_upload['status']) && $hasil_upload['status'] == 'success') {
        $drive_file_id = $hasil_upload['fileId'];
        
        // INSERT BARU DENGAN TAHUN PELAJARAN AKTIF
        $sqlInsert = "INSERT INTO absensi (guru_id, tanggal, waktu_hadir, lat_hadir, lng_hadir, foto_hadir, tahun_pelajaran) 
                      VALUES (:guru_id, :tanggal, :waktu_hadir, :lat, :lng, :foto, :tahun_aktif)";
        $stmtInsert = $conn->prepare($sqlInsert);
        $stmtInsert->execute([
            ':guru_id' => $guru_id, ':tanggal' => $tanggal_hari_ini, ':waktu_hadir' => $waktu_sekarang,
            ':lat' => $user_lat, ':lng' => $user_lng, ':foto' => $drive_file_id, ':tahun_aktif' => $tahun_aktif
        ]);
        echo json_encode(['status' => 'success', 'message' => 'Absen Kehadiran Berhasil! Foto tersimpan dengan aman di folder Anda.']);
    } else {
        $pesanError = isset($hasil_upload['message']) ? $hasil_upload['message'] : 'Gagal terhubung ke server Drive.';
        echo json_encode(['status' => 'error', 'message' => 'Upload gagal: ' . $pesanError]);
    }
} else {
    if (empty($absen_hari_ini['waktu_pulang'])) {
        // Penamaan file pulang: pulang_DD_MM_YYYY.jpg
        $nama_file_drive = 'pulang_' . $format_tanggal_file . '.jpg';
        $hasil_upload = uploadKeDrive($script_url, $nama_file_drive, $foto_b64, $nama_guru);

        if($hasil_upload && isset($hasil_upload['status']) && $hasil_upload['status'] == 'success') {
            $drive_file_id = $hasil_upload['fileId'];
            
            $sqlUpdate = "UPDATE absensi SET waktu_pulang = :waktu_pulang, lat_pulang = :lat, lng_pulang = :lng, foto_pulang = :foto 
                          WHERE id = :id_absen";
            $stmtUpdate = $conn->prepare($sqlUpdate);
            $stmtUpdate->execute([
                ':waktu_pulang' => $waktu_sekarang, ':lat' => $user_lat, ':lng' => $user_lng,
                ':foto' => $drive_file_id, ':id_absen' => $absen_hari_ini['id']
            ]);
            echo json_encode(['status' => 'success', 'message' => 'Absen Kepulangan Berhasil! Foto tersimpan dengan aman di folder Anda.']);
        } else {
            $pesanError = isset($hasil_upload['message']) ? $hasil_upload['message'] : 'Gagal terhubung ke server Drive.';
            echo json_encode(['status' => 'error', 'message' => 'Upload gagal: ' . $pesanError]);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Anda sudah melakukan absen kehadiran dan kepulangan hari ini.']);
    }
}
?>