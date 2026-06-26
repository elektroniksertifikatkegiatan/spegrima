<?php
// =========================================================================
// CONFIG: KONEKSI DATABASE UTAMA & GLOBAL STATE STATE (SINAR SPEGRIMA)
// =========================================================================

// Proteksi: Pastikan session sudah berjalan sebelum menyuntikkan data ke $_SESSION
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = "localhost";
$db_name = "smkx7733_spegrima";           

// Kredensial database asli cPanel Anda tetap dipertahankan secara utuh
$username = "smkx7733_smkpgri4dps";     
$password = "P6)!5H1OxBa~u5mz";     

try {
    $conn = new PDO("mysql:host={$host};dbname={$db_name}", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $exception) {
    echo "Koneksi database gagal: " . $exception->getMessage();
    exit;
}

// =========================================================================
// FUNGSI GLOBAL: Ambil Seluruh Pengaturan dari Database & Injeksi Tahun Pelajaran
// =========================================================================
try {
    $stmtPengaturanGlobal = $conn->query("SELECT * FROM pengaturan WHERE id = 1");
    $pengaturan = $stmtPengaturanGlobal->fetch(PDO::FETCH_ASSOC);
    
    // Teks default jika database lambat
    $NAMA_APLIKASI_GLOBAL = isset($pengaturan['nama_aplikasi']) && !empty($pengaturan['nama_aplikasi']) ? $pengaturan['nama_aplikasi'] : 'SINAR SPEGRIMA';
    
    // =========================================================================
    // TAHAP 2 INTEGRASI: MULTI-YEAR ARCHITECTURE STATE INJECTION
    // =========================================================================
    // Mengunci Tahun Pelajaran yang sedang aktif di pengaturan ke dalam session global 
    // agar dapat langsung mengontrol filter data di seluruh file aplikasi tanpa tercampur.
    if ($pengaturan && !empty($pengaturan['tahun_pelajaran'])) {
        $_SESSION['tahun_aktif'] = $pengaturan['tahun_pelajaran'];
    } else {
        $_SESSION['tahun_aktif'] = '2025/2026';
    }
    
} catch (PDOException $e) {
    $pengaturan = [];
    $NAMA_APLIKASI_GLOBAL = 'SINAR SPEGRIMA';
    $_SESSION['tahun_aktif'] = '2025/2026'; // Fallback aman jika database bermasalah
}