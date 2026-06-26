<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { 
    die("Akses Ditolak."); 
}

$nama_file = "Template_Siswa_Global.csv";

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $nama_file . '"');

$output = fopen('php://output', 'w');

// Menanamkan BOM UTF-8 agar Excel otomatis mendeteksi format kolom regional Indonesia (Semicolon)
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Header Kolom memakai pembatas titik koma (;) sesuai standar regional Excel/WPS lokal
fputcsv($output, ['Kelas', 'Nomor Absen', 'NISN', 'Nama Lengkap', 'Jenis Kelamin (L/P)', 'Agama'], ';');

// Baris Contoh Data Pelengkap Template
fputcsv($output, ['VII A', '1', '81234567', 'I Gede Yoga', 'L', 'Hindu'], ';');
fputcsv($output, ['VII B', '2', '87654321', 'Ni Putu Ayu', 'P', 'Hindu'], ';');
fputcsv($output, ['VIII C', '1', '98765432', 'Budi Santoso', 'L', 'Islam'], ';');

fclose($output);
exit;
?>