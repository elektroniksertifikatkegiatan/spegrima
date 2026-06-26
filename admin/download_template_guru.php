<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { 
    die("Akses Ditolak."); 
}

$nama_file = "Template_Data_Guru.csv";

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $nama_file . '"');

$output = fopen('php://output', 'w');

// Menanamkan BOM UTF-8 agar Excel otomatis mendeteksi format kolom regional Indonesia (Semicolon)
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Header Kolom memakai pembatas titik koma (;) sesuai standar regional Excel/WPS lokal
fputcsv($output, ['No', 'Nama Lengkap', 'Tempat Lahir', 'Tanggal Lahir (YYYY-MM-DD)', 'TMT (YYYY-MM-DD)', 'Jenis Kelamin (L/P)', 'Mata Pelajaran', 'Kelas yang Diajar', 'Password Login'], ';');

// Baris Contoh Data Pelengkap Template (Pemisah mapel mengunakan koma)
fputcsv($output, ['1', 'I Wayan Budiarta', 'Denpasar', '1990-05-12', '2024-06-17', 'L', 'Informatika, Coding', 'VII A, VII B, VII C', 'guru123'], ';');
fputcsv($output, ['2', 'Ni Made Susanti', 'Gianyar', '1992-06-18', '2024-05-18', 'P', 'Agama', 'VIII A, VIII B, VIII C', 'guru123'], ';');

fclose($output);
exit;
?>