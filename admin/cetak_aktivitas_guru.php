<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { 
    die("Akses Ditolak."); 
}

$tahun_aktif = $_SESSION['tahun_aktif'] ?? '2025/2026';

$stmtPeng = $conn->query("SELECT nama_aplikasi, kepala_sekolah FROM pengaturan WHERE id = 1");
$dataPeng = $stmtPeng->fetch();
$nama_aplikasi = !empty($dataPeng['nama_aplikasi']) ? $dataPeng['nama_aplikasi'] : 'SINAR SPEGRIMA';
$nama_kepsek = !empty($dataPeng['kepala_sekolah']) ? $dataPeng['kepala_sekolah'] : "I Made Radita Berata, S.Pd.";

$filter_mulai  = $_GET['mulai'] ?? date('Y-m-01');
$filter_sampai = $_GET['sampai'] ?? date('Y-m-t');
$filter_nama   = trim($_GET['nama'] ?? '');

$sql = "SELECT j.*, g.nama_lengkap, g.nip FROM jurnal_mengajar j JOIN guru g ON j.guru_id = g.id WHERE j.tahun_pelajaran = ? AND j.tanggal BETWEEN ? AND ?";
$params = [$tahun_aktif, $filter_mulai, $filter_sampai];

if (!empty($filter_nama)) {
    $sql .= " AND g.nama_lengkap = ?";
    $params[] = $filter_nama;
}
$sql .= " ORDER BY j.tanggal DESC, g.nama_lengkap ASC";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$data_kbm = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Laporan Aktivitas KBM Guru - Admin</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; color: #000; }
        .kop-surat { width: 100%; border-bottom: 3px solid #000; margin-bottom: 20px; padding-bottom: 10px; text-align: center; }
        .kop-surat img { max-width: 100%; max-height: 120px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; table-layout: fixed; }
        table, th, td { border: 1px solid black; }
        th, td { padding: 6px; text-align: left; vertical-align: top; word-wrap: break-word; }
        th { background-color: #f2f2f2; text-align: center; }
        .ttd-container { width: 100%; margin-top: 40px; page-break-inside: avoid; }
        .ttd-kanan { float: right; width: 40%; text-align: center; }
        .clear { clear: both; }
    </style>
</head>
<body onload="window.print()">
    <div class="kop-surat"><img src="../kop_surat.png" onerror="this.src='../kopfourgriska.png'" alt="Kop Surat"></div>
    
    <h3 style="text-align: center;">LAPORAN AKTIVITAS KBM GURU (REKAP ADMIN)</h3>
    <p style="text-align: center; margin-top: -10px;"><strong>T.P: <?= htmlspecialchars($tahun_aktif); ?> | Periode: <?= date('d/m/Y', strtotime($filter_mulai)); ?> s/d <?= date('d/m/Y', strtotime($filter_sampai)); ?></strong></p>
    
    <table>
        <thead>
            <tr>
                <th width="4%">No</th>
                <th width="8%">Tanggal</th>
                <th width="14%">Nama Guru / NIP</th>
                <th width="12%">Kelas & Mapel</th>
                <th width="24%">Materi & Target</th>
                <th width="10%">Kehadiran</th>
                <th width="14%">Kendala</th>
                <th width="14%">Solusi</th>
            </tr>
        </thead>
        <tbody>
            <?php if(empty($data_kbm)): ?>
                <tr><td colspan="8" style="text-align: center; padding: 15px;">Tidak ada aktivitas KBM pada periode ini.</td></tr>
            <?php endif; ?>
            <?php $no = 1; foreach ($data_kbm as $row): ?>
            <tr>
                <td style="text-align:center;"><?= $no++; ?></td>
                <td style="text-align:center;"><?= date('d-m-Y', strtotime($row['tanggal'])); ?></td>
                <td><strong><?= htmlspecialchars($row['nama_lengkap']); ?></strong><br><small>NIP: <?= htmlspecialchars($row['nip'] ?? '-'); ?></small></td>
                <td style="text-align:center;">Kls: <?= htmlspecialchars($row['kelas']); ?><br><?= htmlspecialchars($row['mata_pelajaran']); ?></td>
                <td><?= nl2br(htmlspecialchars($row['materi'])); ?><br><br><em>Target: <?= htmlspecialchars($row['ketercapaian']); ?></em></td>
                <td><?= nl2br(htmlspecialchars($row['kehadiran'])); ?></td>
                <td><?= nl2br(htmlspecialchars($row['hambatan'] ?: '-')); ?></td>
                <td><?= nl2br(htmlspecialchars($row['solusi'] ?: '-')); ?></td>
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