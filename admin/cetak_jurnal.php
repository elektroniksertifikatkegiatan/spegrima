<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { die("Akses Ditolak."); }

$tahun_aktif = $_SESSION['tahun_aktif'] ?? '2025/2026';

// AMBIL DATA PENGATURAN & NAMA KEPSEK
$stmtPeng = $conn->query("SELECT nama_aplikasi, kepala_sekolah FROM pengaturan WHERE id = 1");
$dataPeng = $stmtPeng->fetch();
$nama_aplikasi = !empty($dataPeng['nama_aplikasi']) ? $dataPeng['nama_aplikasi'] : 'SINAR SPEGRIMA';
$nama_kepsek = !empty($dataPeng['kepala_sekolah']) ? $dataPeng['kepala_sekolah'] : "I Made Radita Berata, S.Pd.";

$filter_mulai  = $_GET['mulai'] ?? date('Y-m-01');
$filter_sampai = $_GET['sampai'] ?? date('Y-m-t');
$filter_nama   = trim($_GET['nama'] ?? '');

$sql = "SELECT j.*, g.nama_lengkap FROM jurnal_mengajar j JOIN guru g ON j.guru_id = g.id WHERE j.tahun_pelajaran = ? AND j.tanggal BETWEEN ? AND ?";
$params = [$tahun_aktif, $filter_mulai, $filter_sampai];

if (!empty($filter_nama)) {
    $sql .= " AND g.nama_lengkap = ?";
    $params[] = $filter_nama;
}
$sql .= " ORDER BY j.tanggal DESC, j.id DESC";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$data_jurnal = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Laporan Jurnal - Admin</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; }
        .kop-surat { width: 100%; border-bottom: 3px solid #000; margin-bottom: 20px; padding-bottom: 10px; text-align: center; }
        .kop-surat img { max-width: 100%; max-height: 120px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        table, th, td { border: 1px solid black; }
        th, td { padding: 5px; text-align: left; vertical-align: top; }
        th { background-color: #f2f2f2; text-align: center; }
        .ttd-container { width: 100%; margin-top: 40px; page-break-inside: avoid; }
        .ttd-kanan { float: right; width: 40%; text-align: center; }
        .clear { clear: both; }
    </style>
</head>
<body onload="window.print()">
    <div class="kop-surat"><img src="../kop_surat.png" onerror="this.src='../kopfourgriska.png'" alt="Kop Surat"></div>
    <h3 style="text-align: center;">LAPORAN JURNAL MENGAJAR (REKAP ADMIN)</h3>
    <p><strong>Tahun Pelajaran:</strong> <?= htmlspecialchars($tahun_aktif); ?> | <strong>Periode:</strong> <?= date('d/m/Y', strtotime($filter_mulai)); ?> s/d <?= date('d/m/Y', strtotime($filter_sampai)); ?></p>
    <table>
        <thead>
            <tr>
                <th width="3%">No</th><th width="8%">Tanggal</th><th width="15%">Nama Guru</th><th width="8%">Kelas</th>
                <th width="10%">Mapel</th><th width="25%">Materi Diajarkan</th><th width="10%">Ketercapaian</th>
                <th width="10%">Kehadiran</th><th width="11%">Hambatan & Solusi</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; foreach ($data_jurnal as $row): ?>
            <tr>
                <td style="text-align:center;"><?= $no++; ?></td>
                <td style="text-align:center;"><?= date('d-m-Y', strtotime($row['tanggal'])); ?></td>
                <td><?= htmlspecialchars($row['nama_lengkap']); ?></td>
                <td style="text-align:center;"><?= htmlspecialchars($row['kelas']); ?></td>
                <td style="text-align:center;"><?= htmlspecialchars($row['mata_pelajaran']); ?></td>
                <td><?= nl2br(htmlspecialchars($row['materi'])); ?></td>
                <td style="text-align:center;"><?= htmlspecialchars($row['ketercapaian']); ?></td>
                <td><?= nl2br(htmlspecialchars($row['kehadiran'])); ?></td>
                <td>Hambatan: <?= nl2br(htmlspecialchars($row['hambatan'] ?: '-')); ?><br>Solusi: <?= nl2br(htmlspecialchars($row['solusi'] ?: '-')); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <div class="ttd-container">
        <div class="ttd-kanan">Denpasar, <?= date('d F Y'); ?><br>Kepala Sekolah<br><br><br><br><br><b><u><?= htmlspecialchars($nama_kepsek); ?></u></b></div>
        <div class="clear"></div>
    </div>
</body>
</html>