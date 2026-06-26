<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { die("Akses Ditolak."); }

$tahun_aktif = $_SESSION['tahun_aktif'] ?? '2025/2026';

// AMBIL NAMA KEPSEK
$stmtPeng = $conn->query("SELECT nama_aplikasi, kepala_sekolah FROM pengaturan WHERE id = 1");
$dataPeng = $stmtPeng->fetch();
$nama_aplikasi = !empty($dataPeng['nama_aplikasi']) ? $dataPeng['nama_aplikasi'] : 'SINAR SPEGRIMA';
$nama_kepsek = !empty($dataPeng['kepala_sekolah']) ? $dataPeng['kepala_sekolah'] : "I Made Radita Berata, S.Pd.";

$filter_mulai  = $_GET['mulai'] ?? date('Y-m-01');
$filter_sampai = $_GET['sampai'] ?? date('Y-m-t');
$filter_nama   = trim($_GET['nama'] ?? '');

$sql = "SELECT a.*, g.nama_lengkap, g.nip FROM absensi a JOIN guru g ON a.guru_id = g.id WHERE a.tahun_pelajaran = ? AND a.tanggal BETWEEN ? AND ?";
$params = [$tahun_aktif, $filter_mulai, $filter_sampai];

if (!empty($filter_nama)) {
    $sql .= " AND g.nama_lengkap = ?";
    $params[] = $filter_nama;
}
$sql .= " ORDER BY a.tanggal DESC, a.waktu_hadir DESC";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$data_absen = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Laporan Absensi Guru - Admin</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; }
        .kop-surat { width: 100%; border-bottom: 3px solid #000; margin-bottom: 20px; padding-bottom: 10px; text-align: center; }
        .kop-surat img { max-width: 100%; max-height: 120px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        table, th, td { border: 1px solid black; }
        th, td { padding: 8px; text-align: center; }
        th { background-color: #f2f2f2; }
        .text-start { text-align: left; }
        .ttd-container { width: 100%; margin-top: 40px; page-break-inside: avoid; }
        .ttd-kanan { float: right; width: 40%; text-align: center; }
        .clear { clear: both; }
    </style>
</head>
<body onload="window.print()">
    <div class="kop-surat"><img src="../kop_surat.png" onerror="this.src='../kopfourgriska.png'" alt="Kop Surat"></div>
    <h3 style="text-align: center;">LAPORAN ABSENSI KEHADIRAN GURU</h3>
    <p><strong>Tahun Pelajaran:</strong> <?= htmlspecialchars($tahun_aktif); ?> | <strong>Periode:</strong> <?= date('d/m/Y', strtotime($filter_mulai)); ?> s/d <?= date('d/m/Y', strtotime($filter_sampai)); ?></p>
    <table>
        <thead>
            <tr>
                <th width="5%">No</th><th width="15%">Tanggal</th><th class="text-start">Nama Guru</th>
                <th width="20%">Waktu Hadir</th><th width="20%">Waktu Pulang</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; foreach ($data_absen as $row): ?>
            <tr>
                <td><?= $no++; ?></td>
                <td><?= date('d-m-Y', strtotime($row['tanggal'])); ?></td>
                <td class="text-start"><?= htmlspecialchars($row['nama_lengkap']); ?></td>
                <td><?= !empty($row['waktu_hadir']) ? $row['waktu_hadir'] : '-'; ?></td>
                <td><?= !empty($row['waktu_pulang']) ? $row['waktu_pulang'] : '-'; ?></td>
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