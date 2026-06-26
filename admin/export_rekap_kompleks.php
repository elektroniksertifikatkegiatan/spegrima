<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    exit;
}

// Ambil parameter tanggal dari URL
$mulai  = isset($_GET['mulai']) ? $_GET['mulai'] : date('Y-m-01');
$sampai = isset($_GET['sampai']) ? $_GET['sampai'] : date('Y-m-t');

// Perintah untuk memaksa browser mengunduh file sebagai Excel (.xls)
header("Content-type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename=Rekap_Kinerja_Guru_" . $mulai . "_sd_" . $sampai . ".xls");

// Ambil Nama Aplikasi
try {
    $stmtApp = $conn->query("SELECT nama_aplikasi FROM pengaturan WHERE id = 1");
    $app = $stmtApp->fetch();
    $nama_aplikasi = !empty($app['nama_aplikasi']) ? $app['nama_aplikasi'] : 'Smart 4G';
} catch (Exception $e) { $nama_aplikasi = 'Smart 4G'; }

// QUERY DATABASE
$sql = "SELECT 
            g.nama_lengkap, g.nip,
            COALESCE(absen.total_hadir, 0) as kehadiran_hari,
            COALESCE(jurnal.tot_jam, 0) as total_jam_mengajar
        FROM guru g
        LEFT JOIN (
            SELECT guru_id, COUNT(DISTINCT tanggal) as total_hadir
            FROM absensi WHERE tanggal BETWEEN :m1 AND :s1 GROUP BY guru_id
        ) absen ON g.id = absen.guru_id
        LEFT JOIN (
            SELECT guru_id, SUM(jumlah_jam) as tot_jam
            FROM jurnal_mengajar WHERE tanggal BETWEEN :m2 AND :s2 GROUP BY guru_id
        ) jurnal ON g.id = jurnal.guru_id
        ORDER BY g.nama_lengkap ASC";

$stmt = $conn->prepare($sql);
$stmt->execute([':m1' => $mulai, ':s1' => $sampai, ':m2' => $mulai, ':s2' => $sampai]);
$data_rekap = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<table border="1">
    <tr>
        <th colspan="4" style="font-size: 16px; font-weight: bold; text-align: center;">
            REKAPITULASI KEHADIRAN (SCAN WAJAH) & JURNAL MENGAJAR GURU<br>
            <?= strtoupper($nama_aplikasi); ?><br>
            Periode: <?= date('d/m/Y', strtotime($mulai)); ?> s.d <?= date('d/m/Y', strtotime($sampai)); ?>
        </th>
    </tr>
    <tr>
        <th style="background-color: #f2f2f2;">No</th>
        <th style="background-color: #f2f2f2;">Nama Guru & NIP</th>
        <th style="background-color: #f2f2f2;">Total Hadir (Scan Wajah)</th>
        <th style="background-color: #f2f2f2;">Total Jam Mengajar (Jurnal)</th>
    </tr>
    <?php if (count($data_rekap) > 0): ?>
        <?php $no = 1; foreach ($data_rekap as $row): ?>
        <tr>
            <td style="text-align: center;"><?= $no++; ?></td>
            <td><b><?= $row['nama_lengkap']; ?></b><br>NIP: <?= $row['nip'] ? $row['nip'] : '-'; ?></td>
            <td style="text-align: center;"><?= $row['kehadiran_hari']; ?> Hari</td>
            <td style="text-align: center;"><?= $row['total_jam_mengajar']; ?> Jam</td>
        </tr>
        <?php endforeach; ?>
    <?php else: ?>
        <tr><td colspan="4" style="text-align: center;">Tidak ada data pada periode ini</td></tr>
    <?php endif; ?>
</table>