<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { 
    die("Akses Ditolak."); 
}

$tahun_aktif = $_SESSION['tahun_aktif'] ?? '2025/2026';

// AMBIL DATA PENGATURAN & NAMA KEPSEK
$stmtPeng = $conn->query("SELECT nama_aplikasi, kepala_sekolah FROM pengaturan WHERE id = 1");
$dataPeng = $stmtPeng->fetch();
$nama_aplikasi = !empty($dataPeng['nama_aplikasi']) ? $dataPeng['nama_aplikasi'] : 'SINAR SPEGRIMA';
$nama_kepsek = !empty($dataPeng['kepala_sekolah']) ? $dataPeng['kepala_sekolah'] : "I Made Radita Berata, S.Pd.";

// FILTER BULAN, TAHUN & NAMA GURU
$bulan = $_GET['bulan'] ?? date('m');
$tahun = $_GET['tahun'] ?? date('Y');
$filter_nama = trim($_GET['nama'] ?? '');

$nama_bulan = array('', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember');

// AMBIL DATA GURU DAN REKAPITULASINYA
$sql = "SELECT g.id, g.nama_lengkap, g.nip,
        (SELECT COUNT(*) FROM absensi a WHERE a.guru_id = g.id AND MONTH(a.tanggal) = ? AND YEAR(a.tanggal) = ? AND a.waktu_hadir IS NOT NULL AND a.tahun_pelajaran = ?) AS total_hadir,
        (SELECT COUNT(*) FROM jurnal_mengajar j WHERE j.guru_id = g.id AND MONTH(j.tanggal) = ? AND YEAR(j.tanggal) = ? AND j.tahun_pelajaran = ?) AS total_jurnal
        FROM guru g ";

$params = [$bulan, $tahun, $tahun_aktif, $bulan, $tahun, $tahun_aktif];

if (!empty($filter_nama)) {
    $sql .= " WHERE g.nama_lengkap = ? ";
    $params[] = $filter_nama;
}

$sql .= " ORDER BY g.nama_lengkap ASC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$data_rekap = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Rekap Kompleks Bulanan - Admin</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; color: #000; }
        .kop-surat { width: 100%; border-bottom: 3px solid #000; margin-bottom: 20px; padding-bottom: 10px; text-align: center; }
        .kop-surat img { max-width: 100%; max-height: 120px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        table, th, td { border: 1px solid black; }
        th, td { padding: 8px; text-align: center; vertical-align: middle; }
        th { background-color: #f2f2f2; }
        .text-start { text-align: left; }
        .ttd-container { width: 100%; margin-top: 40px; page-break-inside: avoid; }
        .ttd-kanan { float: right; width: 40%; text-align: center; }
        .clear { clear: both; }
    </style>
</head>
<body onload="window.print()">
    <div class="kop-surat"><img src="../kop_surat.png" onerror="this.src='../kopfourgriska.png'" alt="Kop Surat"></div>
    
    <h3 style="text-align: center;">LAPORAN REKAPITULASI AKTIVITAS GURU</h3>
    <p style="text-align: center; margin-top: -10px;"><strong>T.P: <?= htmlspecialchars($tahun_aktif); ?> | Bulan: <?= $nama_bulan[(int)$bulan]; ?> Tahun <?= $tahun; ?></strong></p>
    
    <table>
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="20%">NIP / ID</th>
                <th class="text-start">Nama Guru</th>
                <th width="15%">Total Kehadiran<br>(Hari)</th>
                <th width="15%">Total Jurnal Terisi<br>(Kali)</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; foreach ($data_rekap as $row): ?>
            <tr>
                <td><?= $no++; ?></td>
                <td><?= htmlspecialchars($row['nip'] ?? '-'); ?></td>
                <td class="text-start"><?= htmlspecialchars($row['nama_lengkap']); ?></td>
                <td><strong><?= $row['total_hadir']; ?></strong></td>
                <td><strong><?= $row['total_jurnal']; ?></strong></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="ttd-container">
        <div class="ttd-kanan">
            Denpasar, <?= date('d F Y'); ?><br>
            Kepala Sekolah<br><br><br><br><br>
            <b><u><?= htmlspecialchars($nama_kepsek); ?></u></b>
        </div>
        <div class="clear"></div>
    </div>
</body>
</html>