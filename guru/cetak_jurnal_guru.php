<?php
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

// FILTER TAHUN PELAJARAN AKTIF
$stmtJurnal = $conn->prepare("SELECT * FROM jurnal_mengajar WHERE guru_id = ? AND tahun_pelajaran = ? ORDER BY tanggal DESC, id DESC");
$stmtJurnal->execute([$guru['id'], $tahun_aktif]);
$data_jurnal = $stmtJurnal->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Jurnal - <?= htmlspecialchars($guru['nama_lengkap']); ?></title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; }
        .kop-surat { width: 100%; border-bottom: 3px solid #000; margin-bottom: 20px; padding-bottom: 10px; text-align: center; }
        .kop-surat img { max-width: 100%; max-height: 120px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        table, th, td { border: 1px solid black; }
        th, td { padding: 5px; text-align: left; vertical-align: top; }
        th { background-color: #f2f2f2; text-align: center; }
        .ttd-container { width: 100%; margin-top: 40px; page-break-inside: avoid; }
        .ttd-kiri { float: left; width: 40%; text-align: center; }
        .ttd-kanan { float: right; width: 40%; text-align: center; }
        .clear { clear: both; }
    </style>
</head>
<body onload="window.print()">
    <div class="kop-surat"><img src="../kop_surat.png" onerror="this.src='../kopfourgriska.png'" alt="Kop Surat"></div>
    <h3 style="text-align: center;">LAPORAN JURNAL MENGAJAR</h3>
    <p><strong>Nama Guru:</strong> <?= htmlspecialchars($guru['nama_lengkap']); ?><br>
       <strong>Mata Pelajaran:</strong> <?= htmlspecialchars($guru['mata_pelajaran'] ?? '-'); ?><br>
       <strong>Tahun Pelajaran:</strong> <?= htmlspecialchars($tahun_aktif); ?></p>
    <table>
        <thead>
            <tr>
                <th width="3%">No</th><th width="10%">Tanggal</th><th width="10%">Kelas</th>
                <th width="30%">Materi Diajarkan</th><th width="10%">Ketercapaian</th>
                <th width="12%">Kehadiran</th><th width="12%">Hambatan</th><th width="13%">Solusi</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; foreach ($data_jurnal as $row): ?>
            <tr>
                <td style="text-align:center;"><?= $no++; ?></td>
                <td style="text-align:center;"><?= date('d-m-Y', strtotime($row['tanggal'])); ?></td>
                <td style="text-align:center;"><?= htmlspecialchars($row['kelas']); ?></td>
                <td><?= nl2br(htmlspecialchars($row['materi'])); ?></td>
                <td style="text-align:center;"><?= htmlspecialchars($row['ketercapaian']); ?></td>
                <td><?= nl2br(htmlspecialchars($row['kehadiran'])); ?></td>
                <td><?= nl2br(htmlspecialchars($row['hambatan'])); ?></td>
                <td><?= nl2br(htmlspecialchars($row['solusi'])); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <div class="ttd-container">
        <div class="ttd-kiri">Mengetahui,<br>Kepala Sekolah<br><br><br><br><br><b><u><?= htmlspecialchars($nama_kepsek); ?></u></b></div>
        <div class="ttd-kanan">Denpasar, <?= date('d F Y'); ?><br>Guru Mata Pelajaran<br><br><br><br><br><b><u><?= htmlspecialchars($guru['nama_lengkap']); ?></u></b></div>
        <div class="clear"></div>
    </div>
</body></html>