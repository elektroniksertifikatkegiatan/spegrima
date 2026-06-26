<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'guru') { die("Akses ditolak."); }

$tahun_aktif = $_SESSION['tahun_aktif'] ?? '2025/2026';
$kelas_id = $_GET['kelas_id'] ?? '';
$semester = $_GET['semester'] ?? '';

if (empty($kelas_id) || empty($semester)) { die("Parameter tidak lengkap."); }

$stmtK = $conn->prepare("SELECT nama_kelas FROM kelas WHERE id = ?");
$stmtK->execute([$kelas_id]);
$kelas = $stmtK->fetch();
$nama_kelas = $kelas['nama_kelas'] ?? 'Kelas';

$stmtGuru = $conn->prepare("SELECT id FROM guru WHERE user_id = ?");
$stmtGuru->execute([$_SESSION['user_id']]);
$guru = $stmtGuru->fetch();
$guru_id = $guru['id'];

$sql = "SELECT s.id AS siswa_id, s.nomor_absen, s.nama_siswa, 
               p.formatif1, p.formatif2, p.formatif3, p.formatif4, p.formatif5, p.formatif6, p.sumatif, 
               p.project1, p.project2, p.project3, p.project4, p.project5, p.unjuk_kerja
        FROM siswa s
        LEFT JOIN penilaian p ON s.id = p.siswa_id AND p.guru_id = ? AND p.semester = ? AND p.tahun_pelajaran = ?
        WHERE s.kelas_id = ? AND s.tahun_pelajaran = ?
        ORDER BY s.nomor_absen ASC, s.nama_siswa ASC";

$stmt = $conn->prepare($sql);
$stmt->execute([$guru_id, $semester, $tahun_aktif, $kelas_id, $tahun_aktif]);
$students = $stmt->fetchAll();

$filename = "Template_Nilai_" . str_replace(' ', '_', $nama_kelas) . "_" . ucfirst($semester) . ".csv";
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '";');
echo "\xEF\xBB\xBF";

$output = fopen('php://output', 'w');

// HEADER DENGAN 5 PROJECT
fputcsv($output, ['ID Siswa (Jangan Diubah)', 'No Absen', 'Nama Siswa', 'Formatif 1', 'Formatif 2', 'Formatif 3', 'Formatif 4', 'Formatif 5', 'Formatif 6', 'Sumatif', 'Project 1', 'Project 2', 'Project 3', 'Project 4', 'Project 5', 'Unjuk Kerja'], ';');

foreach ($students as $row) {
    fputcsv($output, [
        $row['siswa_id'], $row['nomor_absen'] ?? '-', $row['nama_siswa'],
        $row['formatif1'] ?? 0, $row['formatif2'] ?? 0, $row['formatif3'] ?? 0,
        $row['formatif4'] ?? 0, $row['formatif5'] ?? 0, $row['formatif6'] ?? 0,
        $row['sumatif'] ?? 0, 
        $row['project1'] ?? 0, $row['project2'] ?? 0, $row['project3'] ?? 0, 
        $row['project4'] ?? 0, $row['project5'] ?? 0, 
        $row['unjuk_kerja'] ?? 0
    ], ';');
}
fclose($output);
exit;