<?php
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

// Ambil Rencana Pembelajaran (Difilter Berdasarkan Tahun Pelajaran)
$stmt = $conn->prepare("SELECT * FROM rencana_pembelajaran WHERE guru_id = ? AND tahun_pelajaran = ? ORDER BY tanggal DESC");
$stmt->execute([$guru['id'], $tahun_aktif]);
$data = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Rencana Pembelajaran Guru</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; }
        .kop-surat { width: 100%; border-bottom: 3px solid #000; margin-bottom: 20px; padding-bottom: 10px; text-align: center; }
        .kop-surat img { max-width: 100%; max-height: 120px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        table, th, td { border: 1px solid black; }
        th, td { padding: 5px; text-align: left; vertical-align: top; }
        th { background-color: #f2f2f2; text-align: center; }
        .info-guru { margin-bottom: 15px; font-size: 12px; }
        .ttd-container { width: 100%; margin-top: 40px; page-break-inside: avoid; }
        .ttd-kiri { float: left; width: 40%; text-align: center; }
        .ttd-kanan { float: right; width: 40%; text-align: center; }
        .clear { clear: both; }
    </style>
</head>
<body onload="window.print()">
    <div class="kop-surat"><img src="../kop_surat.png" onerror="this.src='../kopfourgriska.png'" alt="Kop Surat"></div>
    <h3 style="text-align: center;">LAPORAN RENCANA PEMBELAJARAN (MODUL AJAR)</h3>
    <div class="info-guru">
        <b>Nama Guru:</b> <?= htmlspecialchars($guru['nama_lengkap']); ?><br>
        <b>NIP/ID:</b> <?= htmlspecialchars($guru['nip'] ?? '-'); ?><br>
        <b>Tahun Pelajaran:</b> <?= htmlspecialchars($tahun_aktif); ?>
    </div>
    <table>
        <thead>
            <tr>
                <th width="3%">No</th><th width="8%">Tanggal</th><th width="8%">Kelas</th><th width="10%">Mapel</th>
                <th width="15%">Tujuan</th><th width="15%">Apersepsi</th><th width="16%">Kegiatan Inti</th>
                <th width="10%">Refleksi</th><th width="15%">Media/Assess.</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; foreach ($data as $row): ?>
            <tr>
                <td style="text-align:center;"><?= $no++; ?></td>
                <td style="text-align:center;"><?= date('d-m-Y', strtotime($row['tanggal'])); ?></td>
                <td style="text-align:center;"><?= htmlspecialchars($row['kelas']); ?></td>
                <td style="text-align:center;"><?= htmlspecialchars($row['mata_pelajaran']); ?></td>
                <td><?= nl2br(htmlspecialchars($row['tujuan_pembelajaran'])); ?></td>
                <td><?= nl2br(htmlspecialchars($row['apersepsi'])); ?></td>
                <td><?= nl2br(htmlspecialchars($row['kegiatan_inti'])); ?></td>
                <td><?= nl2br(htmlspecialchars($row['refleksi'])); ?></td>
                <td><b>Media:</b> <?= nl2br(htmlspecialchars($row['media'])); ?><br><b>Asesmen:</b> <?= nl2br(htmlspecialchars($row['assessment'])); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <div class="ttd-container">
        <div class="ttd-kiri">Mengetahui,<br>Kepala Sekolah<br><br><br><br><br><b><u><?= htmlspecialchars($nama_kepsek); ?></u></b></div>
        <div class="ttd-kanan">Denpasar, <?= date('d F Y'); ?><br>Guru Mata Pelajaran<br><br><br><br><br><b><u><?= htmlspecialchars($guru['nama_lengkap']); ?></u></b><br>NIP. <?= htmlspecialchars($guru['nip'] ?? '-'); ?></div>
        <div class="clear"></div>
    </div>
</body>
</html>