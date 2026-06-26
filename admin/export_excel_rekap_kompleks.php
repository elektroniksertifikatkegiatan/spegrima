<?php
ob_start();
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { 
    die("Akses Ditolak."); 
}

$tahun_aktif = $_SESSION['tahun_aktif'] ?? '2025/2026';

// AMBIL NAMA KEPSEK DARI DATABASE PENGATURAN ADMIN
$stmtPeng = $conn->query("SELECT kepala_sekolah FROM pengaturan WHERE id = 1");
$dataPeng = $stmtPeng->fetch();
$nama_kepsek = !empty($dataPeng['kepala_sekolah']) ? $dataPeng['kepala_sekolah'] : "I Made Radita Berata, S.Pd.";

// FILTER BULAN, TAHUN & NAMA
$bulan = $_GET['bulan'] ?? date('m');
$tahun = $_GET['tahun'] ?? date('Y');
$filter_nama = trim($_GET['nama'] ?? '');

$nama_bulan = array('', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember');
$str_periode = $nama_bulan[(int)$bulan] . " " . $tahun;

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

$nama_file = "Rekap_Aktivitas_Guru_" . str_replace('/', '-', $tahun_aktif) . "_" . str_replace(' ', '_', $str_periode) . ".xls";

if (ob_get_length()) ob_end_clean(); // PEMBERSIH BUFFER
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$nama_file\"");
header("Pragma: no-cache"); 
header("Expires: 0");
echo "\xEF\xBB\xBF";
?>
<!DOCTYPE html>
<html><head><meta charset="utf-8"></head>
<body>
    <table border="0">
        <tr><th colspan="5" style="font-size: 14pt; text-align: center;">LAPORAN REKAPITULASI AKTIVITAS GURU (ADMIN)</th></tr>
        <tr><td colspan="5"></td></tr>
        <tr><td colspan="1"><b>Tahun Pelajaran</b></td><td colspan="4">: <?= htmlspecialchars($tahun_aktif); ?></td></tr>
        <tr><td colspan="1"><b>Bulan / Tahun</b></td><td colspan="4">: <?= $str_periode; ?></td></tr>
        <tr><td colspan="5"></td></tr>
    </table>
    
    <table border="1">
        <thead>
            <tr>
                <th style="background:#144272; color:#fff;">No</th>
                <th style="background:#144272; color:#fff;">NIP / ID</th>
                <th style="background:#144272; color:#fff;">Nama Guru</th>
                <th style="background:#144272; color:#fff;">Total Kehadiran (Hari)</th>
                <th style="background:#144272; color:#fff;">Total Jurnal Terisi (Kali)</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; foreach ($data_rekap as $row): ?>
            <tr>
                <td style="text-align:center;"><?= $no++; ?></td>
                <td style="text-align:center; mso-number-format:'\@';"><?= htmlspecialchars($row['nip'] ?? '-'); ?></td>
                <td><?= htmlspecialchars($row['nama_lengkap']); ?></td>
                <td style="text-align:center;"><b><?= $row['total_hadir']; ?></b></td>
                <td style="text-align:center;"><b><?= $row['total_jurnal']; ?></b></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <br><br>
    
    <table border="0">
        <tr>
            <td colspan="3"></td>
            <td colspan="2" style="text-align:center;">
                Denpasar, <?= date('d F Y'); ?><br>
                Kepala Sekolah<br><br><br><br><br>
                <b><u><?= htmlspecialchars($nama_kepsek); ?></u></b>
            </td>
        </tr>
    </table>
</body></html>