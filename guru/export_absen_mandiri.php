<?php
ob_start();
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'guru') { die("Akses Ditolak."); }

$tahun_aktif = $_SESSION['tahun_aktif'] ?? '2025/2026';

// AMBIL NAMA KEPSEK DARI DATABASE PENGATURAN ADMIN
$stmtPeng = $conn->query("SELECT kepala_sekolah FROM pengaturan WHERE id = 1");
$dataPeng = $stmtPeng->fetch();
$nama_kepsek = !empty($dataPeng['kepala_sekolah']) ? $dataPeng['kepala_sekolah'] : "I Made Radita Berata, S.Pd.";

$stmtG = $conn->prepare("SELECT * FROM guru WHERE user_id = ?");
$stmtG->execute([$_SESSION['user_id']]);
$guru = $stmtG->fetch();

// FILTER BERDASARKAN TAHUN PELAJARAN
$stmtRiwayat = $conn->prepare("SELECT * FROM absensi WHERE guru_id = ? AND tahun_pelajaran = ? ORDER BY tanggal DESC");
$stmtRiwayat->execute([$guru['id'], $tahun_aktif]);
$riwayat_absen = $stmtRiwayat->fetchAll();

$nama_file = "Absensi_" . str_replace(' ', '_', $guru['nama_lengkap']) . "_" . str_replace('/', '-', $tahun_aktif) . ".xls";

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
        <tr><th colspan="4" style="font-size: 14pt; text-align: center;">LAPORAN ABSENSI MANDIRI GURU</th></tr>
        <tr><td colspan="4"></td></tr>
        <tr><td><b>Nama Guru</b></td><td colspan="3">: <?= htmlspecialchars($guru['nama_lengkap']); ?></td></tr>
        <tr><td><b>ID / NIP</b></td><td colspan="3">: <?= htmlspecialchars($guru['nip'] ?? '-'); ?></td></tr>
        <tr><td><b>Tahun Pelajaran</b></td><td colspan="3">: <?= htmlspecialchars($tahun_aktif); ?></td></tr>
        <tr><td colspan="4"></td></tr>
    </table>
    <table border="1">
        <thead>
            <tr>
                <th style="background:#144272; color:#fff;">No</th>
                <th style="background:#144272; color:#fff;">Tanggal Absen</th>
                <th style="background:#144272; color:#fff;">Jam Hadir (WITA)</th>
                <th style="background:#144272; color:#fff;">Jam Pulang (WITA)</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; foreach ($riwayat_absen as $row): ?>
            <tr>
                <td style="text-align:center;"><?= $no++; ?></td>
                <td style="text-align:center; mso-number-format:'\@';"><?= date('d-m-Y', strtotime($row['tanggal'])); ?></td>
                <td style="text-align:center;"><?= !empty($row['waktu_hadir']) ? $row['waktu_hadir'] : '-'; ?></td>
                <td style="text-align:center;"><?= !empty($row['waktu_pulang']) ? $row['waktu_pulang'] : '-'; ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <br><br>
    <table border="0">
        <tr>
            <td colspan="2" style="text-align:center;">Mengetahui,<br>Kepala Sekolah<br><br><br><br><br><b><u><?= htmlspecialchars($nama_kepsek); ?></u></b></td>
            <td colspan="2" style="text-align:center;">Denpasar, <?= date('d F Y'); ?><br>Guru Bersangkutan<br><br><br><br><br><b><u><?= htmlspecialchars($guru['nama_lengkap']); ?></u></b></td>
        </tr>
    </table>
</body></html>