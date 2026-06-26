<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'guru') { die("Akses Ditolak."); }

// INJEKSI TAHUN PELAJARAN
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
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Absensi - <?= htmlspecialchars($guru['nama_lengkap']); ?></title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; }
        .kop-surat { width: 100%; border-bottom: 3px solid #000; margin-bottom: 20px; padding-bottom: 10px; text-align: center; }
        .kop-surat img { max-width: 100%; height: auto; max-height: 120px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        table, th, td { border: 1px solid black; }
        th, td { padding: 8px; text-align: center; }
        th { background-color: #f2f2f2; }
        .text-start { text-align: left; }
        .ttd-container { width: 100%; margin-top: 50px; page-break-inside: avoid; }
        .ttd-kiri { float: left; width: 40%; text-align: center; }
        .ttd-kanan { float: right; width: 40%; text-align: center; }
        .clear { clear: both; }
    </style>
</head>
<body onload="window.print()">
    <div class="kop-surat"><img src="../kop_surat.png" onerror="this.src='../kopfourgriska.png'" alt="Kop Surat"></div>
    <h3 style="text-align: center;">LAPORAN ABSENSI MANDIRI GURU</h3>
    <p><strong>Nama Guru:</strong> <?= htmlspecialchars($guru['nama_lengkap']); ?><br>
       <strong>ID/NIP:</strong> <?= htmlspecialchars($guru['nip'] ?? '-'); ?><br>
       <strong>Tahun Pelajaran:</strong> <?= htmlspecialchars($tahun_aktif); ?></p>
    <table>
        <thead>
            <tr><th>No</th><th>Tanggal</th><th>Waktu Hadir</th><th>Waktu Pulang</th></tr>
        </thead>
        <tbody>
            <?php $no = 1; foreach ($riwayat_absen as $row): ?>
            <tr>
                <td><?= $no++; ?></td>
                <td><?= date('d-m-Y', strtotime($row['tanggal'])); ?></td>
                <td><?= !empty($row['waktu_hadir']) ? $row['waktu_hadir'] : '-'; ?></td>
                <td><?= !empty($row['waktu_pulang']) ? $row['waktu_pulang'] : '-'; ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <div class="ttd-container">
        <div class="ttd-kiri">Mengetahui,<br>Kepala Sekolah<br><br><br><br><br><b><u><?= htmlspecialchars($nama_kepsek); ?></u></b></div>
        <div class="ttd-kanan">Denpasar, <?= date('d F Y'); ?><br>Guru Bersangkutan<br><br><br><br><br><b><u><?= htmlspecialchars($guru['nama_lengkap']); ?></u></b></div>
        <div class="clear"></div>
    </div>
</body>
</html>