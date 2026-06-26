<?php
ob_start();
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'guru') { die("Akses Ditolak."); }

$tahun_aktif = $_SESSION['tahun_aktif'] ?? '2025/2026';

$stmtPeng = $conn->query("SELECT kepala_sekolah FROM pengaturan WHERE id = 1");
$dataPeng = $stmtPeng->fetch();
$nama_kepsek = !empty($dataPeng['kepala_sekolah']) ? $dataPeng['kepala_sekolah'] : "I Made Radita Berata, S.Pd.";

$stmtG = $conn->prepare("SELECT * FROM guru WHERE user_id = ?");
$stmtG->execute([$_SESSION['user_id']]);
$guru = $stmtG->fetch();

// FILTER TAHUN PELAJARAN AKTIF
$stmtJurnal = $conn->prepare("SELECT * FROM jurnal_mengajar WHERE guru_id = ? AND tahun_pelajaran = ? ORDER BY tanggal DESC, id DESC");
$stmtJurnal->execute([$guru['id'], $tahun_aktif]);
$data_jurnal = $stmtJurnal->fetchAll();

$nama_file = "Jurnal_" . str_replace(' ', '_', $guru['nama_lengkap']) . "_" . str_replace('/', '-', $tahun_aktif) . ".xls";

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
        <tr><th colspan="9" style="font-size: 14pt; text-align: center;">LAPORAN JURNAL MENGAJAR GURU</th></tr>
        <tr><td colspan="9"></td></tr>
        <tr><td colspan="2"><b>Nama Guru</b></td><td colspan="7">: <?= htmlspecialchars($guru['nama_lengkap']); ?></td></tr>
        <tr><td colspan="2"><b>Mata Pelajaran</b></td><td colspan="7">: <?= htmlspecialchars($guru['mata_pelajaran'] ?? '-'); ?></td></tr>
        <tr><td colspan="2"><b>Tahun Pelajaran</b></td><td colspan="7">: <?= htmlspecialchars($tahun_aktif); ?></td></tr>
        <tr><td colspan="9"></td></tr>
    </table>
    <table border="1">
        <thead>
            <tr>
                <th style="background:#144272; color:#fff;">No</th>
                <th style="background:#144272; color:#fff;">Tanggal</th>
                <th style="background:#144272; color:#fff;">Kelas</th>
                <th style="background:#144272; color:#fff;">Mata Pelajaran</th>
                <th style="background:#144272; color:#fff;">Materi Diajarkan</th>
                <th style="background:#144272; color:#fff;">Ketercapaian</th>
                <th style="background:#144272; color:#fff;">Kehadiran Siswa</th>
                <th style="background:#144272; color:#fff;">Hambatan</th>
                <th style="background:#144272; color:#fff;">Solusi</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; foreach ($data_jurnal as $row): ?>
            <tr>
                <td style="text-align:center;"><?= $no++; ?></td>
                <td style="text-align:center; mso-number-format:'\@';"><?= date('d-m-Y', strtotime($row['tanggal'])); ?></td>
                <td style="text-align:center;"><?= htmlspecialchars($row['kelas']); ?></td>
                <td style="text-align:center;"><?= htmlspecialchars($row['mata_pelajaran']); ?></td>
                <td><?= htmlspecialchars($row['materi']); ?></td>
                <td style="text-align:center;"><?= htmlspecialchars($row['ketercapaian']); ?></td>
                <td><?= htmlspecialchars($row['kehadiran']); ?></td>
                <td><?= htmlspecialchars($row['hambatan']) ?: '-'; ?></td>
                <td><?= htmlspecialchars($row['solusi']) ?: '-'; ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <br><br>
    <table border="0">
        <tr>
            <td colspan="5" style="text-align:center;">Mengetahui,<br>Kepala Sekolah<br><br><br><br><br><b><u><?= htmlspecialchars($nama_kepsek); ?></u></b></td>
            <td colspan="4" style="text-align:center;">Denpasar, <?= date('d F Y'); ?><br>Guru Mata Pelajaran<br><br><br><br><br><b><u><?= htmlspecialchars($guru['nama_lengkap']); ?></u></b></td>
        </tr>
    </table>
</body></html>