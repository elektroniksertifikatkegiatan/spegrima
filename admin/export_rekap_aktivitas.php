<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die("Akses Ditolak.");
}

$filter_guru = $_GET['guru_id'] ?? 'all';
$tgl_awal = $_GET['tgl_awal'] ?? date('Y-m-01');
$tgl_akhir = $_GET['tgl_akhir'] ?? date('Y-m-t');
$filter_semester = $_GET['semester'] ?? 'ganjil';

$where = "";
$params = [];
if ($filter_guru !== 'all') {
    $where = "WHERE g.id = ?";
    $params[] = $filter_guru;
}

$sql = "SELECT g.id, g.nama_lengkap, g.mata_pelajaran, g.kelas_diajar, u.username as nip
        FROM guru g 
        JOIN users u ON g.user_id = u.id 
        $where ORDER BY g.nama_lengkap ASC";
$stmtData = $conn->prepare($sql);
$stmtData->execute($params);
$data_guru = $stmtData->fetchAll();

$rekap_data = [];
foreach ($data_guru as $g) {
    $g_id = $g['id'];
    
    $stmtAbsen = $conn->prepare("SELECT COUNT(DISTINCT tanggal) as jml_pertemuan, COUNT(id) as jml_absen_siswa 
                                 FROM absensi_siswa 
                                 WHERE guru_id = ? AND tanggal BETWEEN ? AND ?");
    $stmtAbsen->execute([$g_id, $tgl_awal, $tgl_akhir]);
    $resAbsen = $stmtAbsen->fetch();
    
    $stmtNilai = $conn->prepare("SELECT COUNT(DISTINCT siswa_id) as jml_siswa_dinilai 
                                 FROM penilaian 
                                 WHERE guru_id = ? AND semester = ?");
    $stmtNilai->execute([$g_id, $filter_semester]);
    $resNilai = $stmtNilai->fetch();

    $stmtLastA = $conn->prepare("SELECT MAX(tanggal) FROM absensi_siswa WHERE guru_id = ? AND tanggal BETWEEN ? AND ?");
    $stmtLastA->execute([$g_id, $tgl_awal, $tgl_akhir]);
    $last_a = $stmtLastA->fetchColumn();

    $g['jml_pertemuan'] = $resAbsen['jml_pertemuan'] ?? 0;
    $g['jml_absen_siswa'] = $resAbsen['jml_absen_siswa'] ?? 0;
    $g['jml_siswa_dinilai'] = $resNilai['jml_siswa_dinilai'] ?? 0;
    $g['last_absen'] = $last_a ? date('d/m/Y', strtotime($last_a)) : '-';
    
    $rekap_data[] = $g;
}

$nama_file = "Rekap_Aktivitas_KBM_Guru_" . date('dMy') . ".xls";
header("Content-type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename=$nama_file");
header("Pragma: no-cache");
header("Expires: 0");
echo "\xEF\xBB\xBF";
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        table { border-collapse: collapse; width: 100%; font-family: Arial, sans-serif; font-size: 11pt; }
        th { border: 1px solid #000; padding: 6px; text-align: center; font-weight: bold; }
        td { border: 1px solid #000; padding: 5px; vertical-align: middle; }
        .bg-dark { background-color: #343a40; color: #fff; }
        .bg-success { background-color: #28a745; color: #fff; }
        .bg-primary { background-color: #007bff; color: #fff; }
        .text-center { text-align: center; }
        .text-format { mso-number-format:"\@"; }
    </style>
</head>
<body>
    <div style="font-size: 14pt; font-weight: bold; text-align: center; margin-bottom: 15px;">REKAPITULASI AKTIVITAS KBM GURU</div>
    <table style="border: none; margin-bottom: 15px;">
        <tr><td style="border: none; font-weight: bold; width: 150px;">Periode Absensi</td><td style="border: none;">: <?= date('d M Y', strtotime($tgl_awal)); ?> s/d <?= date('d M Y', strtotime($tgl_akhir)); ?></td></tr>
        <tr><td style="border: none; font-weight: bold;">Periode Penilaian</td><td style="border: none;">: Semester <?= ucfirst($filter_semester); ?></td></tr>
    </table>

    <table>
        <thead>
            <tr>
                <th rowspan="2" class="bg-dark">No</th>
                <th rowspan="2" class="bg-dark">Nama Guru</th>
                <th rowspan="2" class="bg-dark">NIP/ID</th>
                <th rowspan="2" class="bg-dark">Mata Pelajaran</th>
                <th rowspan="2" class="bg-dark">Kelas Diajar</th>
                <th colspan="3" class="bg-success">Aktivitas Absensi Siswa</th>
                <th colspan="2" class="bg-primary">Aktivitas Penilaian</th>
            </tr>
            <tr>
                <th class="bg-success">Pertemuan Diabsen</th>
                <th class="bg-success">Total Siswa Diabsen</th>
                <th class="bg-success">Absen Terakhir</th>
                <th class="bg-primary">Siswa Dinilai</th>
                <th class="bg-primary">Status</th>
            </tr>
        </thead>
        <tbody>
            <?php $no=1; foreach ($rekap_data as $r): ?>
            <tr>
                <td class="text-center"><?= $no++; ?></td>
                <td><?= htmlspecialchars($r['nama_lengkap']); ?></td>
                <td class="text-format text-center"><?= htmlspecialchars($r['nip']); ?></td>
                <td><?= htmlspecialchars($r['mata_pelajaran']); ?></td>
                <td><?= htmlspecialchars($r['kelas_diajar']); ?></td>
                
                <td class="text-center font-weight-bold"><?= $r['jml_pertemuan']; ?></td>
                <td class="text-center"><?= $r['jml_absen_siswa']; ?></td>
                <td class="text-center"><?= $r['last_absen']; ?></td>
                
                <td class="text-center font-weight-bold"><?= $r['jml_siswa_dinilai']; ?></td>
                <td class="text-center"><?= $r['jml_siswa_dinilai'] > 0 ? 'Ada Nilai' : 'Kosong'; ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>