<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { die("Akses Ditolak."); }

// Variabel tahun pelajaran aktif
$tahun_aktif = $_SESSION['tahun_aktif'] ?? '2025/2026';

// AMBIL DATA PENGATURAN KEPSEK
$stmtPeng = $conn->query("SELECT nama_aplikasi, kepala_sekolah FROM pengaturan WHERE id = 1");
$dataPeng = $stmtPeng->fetch();
$nama_aplikasi = !empty($dataPeng['nama_aplikasi']) ? $dataPeng['nama_aplikasi'] : 'SINAR SPEGRIMA';
$nama_kepsek = !empty($dataPeng['kepala_sekolah']) ? $dataPeng['kepala_sekolah'] : "I Made Radita Berata, S.Pd.";

// AMBIL DATA GURU (Data Master - Tidak Perlu Filter Tahun)
$sql = "SELECT g.*, u.username FROM guru g LEFT JOIN users u ON g.user_id = u.id ORDER BY g.nama_lengkap ASC";
$stmt = $conn->query($sql);
$data_guru = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Data Guru - Admin</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; }
        .kop-surat { width: 100%; border-bottom: 3px solid #000; margin-bottom: 20px; padding-bottom: 10px; text-align: center; }
        .kop-surat img { max-width: 100%; max-height: 120px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        table, th, td { border: 1px solid black; }
        th, td { padding: 8px; text-align: left; vertical-align: middle; }
        th { background-color: #f2f2f2; text-align: center; }
        .text-center { text-align: center; }
        .ttd-container { width: 100%; margin-top: 40px; page-break-inside: avoid; }
        .ttd-kanan { float: right; width: 40%; text-align: center; }
        .clear { clear: both; }
    </style>
</head>
<body onload="window.print()">
    <div class="kop-surat">
        <img src="../kop_surat.png" onerror="this.src='../kopfourgriska.png'" alt="Kop Surat">
    </div>
    
    <h3 style="text-align: center;">LAPORAN DATA TENAGA PENDIDIK (GURU)</h3>
    <p style="text-align: center; margin-top:-10px;"><strong>Tahun Pelajaran: <?= htmlspecialchars($tahun_aktif); ?></strong></p>
    
    <table>
        <thead>
            <tr>
                <th width="4%">No</th>
                <th width="16%">NIP / ID</th>
                <th width="24%">Nama Lengkap</th>
                <th width="8%">L/P</th>
                <th width="18%">Mata Pelajaran</th>
                <th width="15%">Kelas Diampu</th>
                <th width="15%">Akun Login</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($data_guru)): ?>
                <tr><td colspan="7" class="text-center">Belum ada data guru di dalam sistem.</td></tr>
            <?php endif; ?>
            
            <?php $no = 1; foreach ($data_guru as $row): ?>
            <tr>
                <td class="text-center"><?= $no++; ?></td>
                <td class="text-center"><?= htmlspecialchars($row['nip'] ?? '-'); ?></td>
                <td><?= htmlspecialchars($row['nama_lengkap']); ?></td>
                <td class="text-center"><?= htmlspecialchars($row['jenis_kelamin'] ?? '-'); ?></td>
                <td class="text-center"><?= htmlspecialchars($row['mata_pelajaran'] ?? '-'); ?></td>
                <td class="text-center"><?= htmlspecialchars($row['kelas_diajar'] ?? '-'); ?></td>
                <td class="text-center"><?= htmlspecialchars($row['username'] ?? '-'); ?></td>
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