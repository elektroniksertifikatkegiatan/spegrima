<?php
ob_start();
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { die("Akses Ditolak."); }

$tahun_aktif = $_SESSION['tahun_aktif'] ?? '2025/2026';

// AMBIL NAMA KEPSEK DARI DATABASE PENGATURAN ADMIN
$stmtPeng = $conn->query("SELECT kepala_sekolah FROM pengaturan WHERE id = 1");
$dataPeng = $stmtPeng->fetch();
$nama_kepsek = !empty($dataPeng['kepala_sekolah']) ? $dataPeng['kepala_sekolah'] : "I Made Radita Berata, S.Pd.";

$filter_mulai  = $_GET['mulai'] ?? date('Y-m-01');
$filter_sampai = $_GET['sampai'] ?? date('Y-m-t');
$filter_nama   = trim($_GET['nama'] ?? '');

$sql = "SELECT a.*, g.nama_lengkap FROM absensi a JOIN guru g ON a.guru_id = g.id WHERE a.tahun_pelajaran = ? AND a.tanggal BETWEEN ? AND ?";
$params = [$tahun_aktif, $filter_mulai, $filter_sampai];

if (!empty($filter_nama)) {
    $sql .= " AND g.nama_lengkap = ?";
    $params[] = $filter_nama;
}
$sql .= " ORDER BY a.tanggal DESC, a.waktu_hadir DESC";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$data_absen = $stmt->fetchAll();

$nama_file = "Rekap_Absensi_Guru_" . str_replace('/', '-', $tahun_aktif) . ".xls";

if (ob_get_length()) ob_end_clean();
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$nama_file\"");
header("Pragma: no-cache"); header("Expires: 0");
echo "\xEF\xBB\xBF";
?>
<!DOCTYPE html>
<html><head><meta charset="utf-8"></head>
<body>
    <table border="0">
        <tr><th colspan="5" style="font-size: 14pt; text-align: center;">LAPORAN REKAPITULASI ABSENSI GURU (ADMIN)</th></tr>
        <tr><td colspan="5"></td></tr>
        <tr><td colspan="1"><b>Tahun Pelajaran</b></td><td colspan="4">: <?= htmlspecialchars($tahun_aktif); ?></td></tr>
        <tr><td colspan="1"><b>Periode</b></td><td colspan="4">: <?= date('d/m/Y', strtotime($filter_mulai)); ?> s/d <?= date('d/m/Y', strtotime($filter_sampai)); ?></td></tr>
        <tr><td colspan="5"></td></tr>
    </table>
    <table border="1">
        <thead>
            <tr>
                <th style="background:#144272; color:#fff;">No</th>
                <th style="background:#144272; color:#fff;">Tanggal</th>
                <th style="background:#144272; color:#fff;">Nama Guru</th>
                <th style="background:#144272; color:#fff;">Waktu Hadir</th>
                <th style="background:#144272; color:#fff;">Waktu Pulang</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; foreach ($data_absen as $row): ?>
            <tr>
                <td style="text-align:center;"><?= $no++; ?></td>
                <td style="text-align:center; mso-number-format:'\@';"><?= date('d-m-Y', strtotime($row['tanggal'])); ?></td>
                <td><?= htmlspecialchars($row['nama_lengkap']); ?></td>
                <td style="text-align:center;"><?= !empty($row['waktu_hadir']) ? $row['waktu_hadir'] : '-'; ?></td>
                <td style="text-align:center;"><?= !empty($row['waktu_pulang']) ? $row['waktu_pulang'] : '-'; ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <br><br>
    <table border="0">
        <tr>
            <td colspan="3"></td>
            <td colspan="2" style="text-align:center;">Denpasar, <?= date('d F Y'); ?><br>Kepala Sekolah<br><br><br><br><br><b><u><?= htmlspecialchars($nama_kepsek); ?></u></b></td>
        </tr>
    </table>
</body></html>