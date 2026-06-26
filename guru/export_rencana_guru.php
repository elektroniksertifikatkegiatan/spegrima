<?php
ob_start();
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'guru') { die("Akses Ditolak."); }

$tahun_aktif = $_SESSION['tahun_aktif'] ?? '2025/2026';

// Ambil Nama Kepsek dari pengaturan
$stmtPeng = $conn->query("SELECT kepala_sekolah FROM pengaturan WHERE id = 1");
$dataPeng = $stmtPeng->fetch();
$nama_kepsek = !empty($dataPeng['kepala_sekolah']) ? $dataPeng['kepala_sekolah'] : "I Made Radita Berata, S.Pd.";

// Ambil Data Guru
$stmtG = $conn->prepare("SELECT * FROM guru WHERE user_id = ?");
$stmtG->execute([$_SESSION['user_id']]);
$guru = $stmtG->fetch();

// Ambil Rencana Pembelajaran
$stmt = $conn->prepare("SELECT * FROM rencana_pembelajaran WHERE guru_id = ? AND tahun_pelajaran = ? ORDER BY tanggal DESC");
$stmt->execute([$guru['id'], $tahun_aktif]);
$data = $stmt->fetchAll();

$nama_file = "Rencana_Pembelajaran_" . str_replace(' ', '_', $guru['nama_lengkap']) . "_" . str_replace('/', '-', $tahun_aktif) . ".xls";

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
        <tr><th colspan="10" style="font-size: 14pt; text-align: center;">LAPORAN RENCANA PEMBELAJARAN GURU</th></tr>
        <tr><td colspan="10"></td></tr>
        <tr><td colspan="2"><b>Nama Guru</b></td><td colspan="8">: <?= htmlspecialchars($guru['nama_lengkap']); ?></td></tr>
        <tr><td colspan="2"><b>NIP / ID</b></td><td colspan="8">: <?= htmlspecialchars($guru['nip'] ?? '-'); ?></td></tr>
        <tr><td colspan="2"><b>Tahun Pelajaran</b></td><td colspan="8">: <?= htmlspecialchars($tahun_aktif); ?></td></tr>
        <tr><td colspan="10"></td></tr>
    </table>
    <table border="1">
        <thead>
            <tr>
                <th style="background:#144272; color:#fff;">No</th>
                <th style="background:#144272; color:#fff;">Tanggal</th>
                <th style="background:#144272; color:#fff;">Kelas</th>
                <th style="background:#144272; color:#fff;">Mata Pelajaran</th>
                <th style="background:#144272; color:#fff;">Tujuan Pembelajaran</th>
                <th style="background:#144272; color:#fff;">Apersepsi</th>
                <th style="background:#144272; color:#fff;">Kegiatan Inti</th>
                <th style="background:#144272; color:#fff;">Refleksi</th>
                <th style="background:#144272; color:#fff;">Media</th>
                <th style="background:#144272; color:#fff;">Assessment</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; foreach ($data as $row): ?>
            <tr>
                <td style="text-align:center;"><?= $no++; ?></td>
                <td style="text-align:center; mso-number-format:'\@';"><?= date('d-m-Y', strtotime($row['tanggal'])); ?></td>
                <td style="text-align:center;"><?= htmlspecialchars($row['kelas']); ?></td>
                <td style="text-align:center;"><?= htmlspecialchars($row['mata_pelajaran']); ?></td>
                <td><?= htmlspecialchars($row['tujuan_pembelajaran']); ?></td>
                <td><?= htmlspecialchars($row['apersepsi']); ?></td>
                <td><?= htmlspecialchars($row['kegiatan_inti']); ?></td>
                <td><?= htmlspecialchars($row['refleksi']); ?></td>
                <td><?= htmlspecialchars($row['media']); ?></td>
                <td><?= htmlspecialchars($row['assessment']); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <br><br>
    <table border="0">
        <tr>
            <td colspan="2"></td>
            <td colspan="4" style="text-align:center;">Mengetahui,<br>Kepala Sekolah<br><br><br><br><br><b><u><?= htmlspecialchars($nama_kepsek); ?></u></b></td>
            <td colspan="4" style="text-align:center;">Denpasar, <?= date('d F Y'); ?><br>Guru Mata Pelajaran<br><br><br><br><br><b><u><?= htmlspecialchars($guru['nama_lengkap']); ?></u></b><br>NIP. <?= htmlspecialchars($guru['nip'] ?? '-'); ?></td>
        </tr>
    </table>
</body></html>