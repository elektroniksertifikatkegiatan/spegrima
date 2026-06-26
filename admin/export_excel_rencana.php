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

$sql = "SELECT r.*, g.nama_lengkap FROM rencana_pembelajaran r JOIN guru g ON r.guru_id = g.id WHERE r.tahun_pelajaran = ? AND r.tanggal BETWEEN ? AND ?";
$params = [$tahun_aktif, $filter_mulai, $filter_sampai];

if (!empty($filter_nama)) {
    $sql .= " AND g.nama_lengkap = ?";
    $params[] = $filter_nama;
}
$sql .= " ORDER BY r.tanggal DESC, r.id DESC";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$data_rencana = $stmt->fetchAll();

$nama_file = "Rekap_Rencana_" . str_replace('/', '-', $tahun_aktif) . ".xls";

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
        <tr><th colspan="10" style="font-size: 14pt; text-align: center;">LAPORAN RENCANA PEMBELAJARAN (ADMIN)</th></tr>
        <tr><td colspan="10"></td></tr>
        <tr><td colspan="2"><b>Tahun Pelajaran</b></td><td colspan="8">: <?= htmlspecialchars($tahun_aktif); ?></td></tr>
        <tr><td colspan="2"><b>Periode</b></td><td colspan="8">: <?= date('d/m/Y', strtotime($filter_mulai)); ?> s/d <?= date('d/m/Y', strtotime($filter_sampai)); ?></td></tr>
        <tr><td colspan="10"></td></tr>
    </table>
    <table border="1">
        <thead>
            <tr>
                <th style="background:#144272; color:#fff;">No</th>
                <th style="background:#144272; color:#fff;">Tanggal</th>
                <th style="background:#144272; color:#fff;">Nama Guru</th>
                <th style="background:#144272; color:#fff;">Kelas</th>
                <th style="background:#144272; color:#fff;">Mata Pelajaran</th>
                <th style="background:#144272; color:#fff;">Tujuan Pembelajaran</th>
                <th style="background:#144272; color:#fff;">Apersepsi</th>
                <th style="background:#144272; color:#fff;">Kegiatan Inti</th>
                <th style="background:#144272; color:#fff;">Refleksi</th>
                <th style="background:#144272; color:#fff;">Media & Assessment</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; foreach ($data_rencana as $row): ?>
            <tr>
                <td style="text-align:center;"><?= $no++; ?></td>
                <td style="text-align:center; mso-number-format:'\@';"><?= date('d-m-Y', strtotime($row['tanggal'])); ?></td>
                <td><?= htmlspecialchars($row['nama_lengkap']); ?></td>
                <td style="text-align:center;"><?= htmlspecialchars($row['kelas']); ?></td>
                <td style="text-align:center;"><?= htmlspecialchars($row['mata_pelajaran']); ?></td>
                <td><?= htmlspecialchars($row['tujuan_pembelajaran']); ?></td>
                <td><?= htmlspecialchars($row['apersepsi']); ?></td>
                <td><?= htmlspecialchars($row['kegiatan_inti']); ?></td>
                <td><?= htmlspecialchars($row['refleksi']); ?></td>
                <td>Media: <?= htmlspecialchars($row['media']); ?> | Asesmen: <?= htmlspecialchars($row['assessment']); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <br><br>
    <table border="0">
        <tr>
            <td colspan="6"></td>
            <td colspan="4" style="text-align:center;">Denpasar, <?= date('d F Y'); ?><br>Kepala Sekolah<br><br><br><br><br><b><u><?= htmlspecialchars($nama_kepsek); ?></u></b></td>
        </tr>
    </table>
</body></html>