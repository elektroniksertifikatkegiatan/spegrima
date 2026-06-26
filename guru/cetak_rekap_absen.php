<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'guru') {
    die("Akses Ditolak.");
}

$tahun_aktif = $_SESSION['tahun_aktif'] ?? '2025/2026';

$stmtPeng = $conn->query("SELECT kepala_sekolah, nama_aplikasi FROM pengaturan WHERE id = 1");
$dataPeng = $stmtPeng->fetch();
$nama_kepsek = !empty($dataPeng['kepala_sekolah']) ? $dataPeng['kepala_sekolah'] : "I Made Radita Berata, S.Pd.";
$nama_aplikasi = !empty($dataPeng['nama_aplikasi']) ? $dataPeng['nama_aplikasi'] : "SINAR SPEGRIMA";

$kelas_terpilih = $_GET['kelas_id'] ?? 0;
$tgl_awal = $_GET['tgl_awal'] ?? date('Y-m-01');
$tgl_akhir = $_GET['tgl_akhir'] ?? date('Y-m-t');

$stmtGuru = $conn->prepare("SELECT g.id, g.nama_lengkap, g.mata_pelajaran FROM guru g WHERE g.user_id = ?");
$stmtGuru->execute([$_SESSION['user_id']]);
$guru = $stmtGuru->fetch();
$guru_id = $guru['id'] ?? 0;

$stmtKelas = $conn->prepare("SELECT nama_kelas FROM kelas WHERE id = ?");
$stmtKelas->execute([$kelas_terpilih]);
$kelas = $stmtKelas->fetch();
$nama_kelas = $kelas['nama_kelas'] ?? 'Tidak Diketahui';

// FILTER TAHUN PELAJARAN UNTUK DATA SISWA
$stmtS = $conn->prepare("SELECT * FROM siswa WHERE kelas_id = :kelas_id AND tahun_pelajaran = :tahun_aktif ORDER BY nomor_absen ASC, nama_siswa ASC");
$stmtS->execute([':kelas_id' => $kelas_terpilih, ':tahun_aktif' => $tahun_aktif]);
$data_siswa = $stmtS->fetchAll();

// FILTER TAHUN PELAJARAN UNTUK TANGGAL PERTEMUAN
$stmtT = $conn->prepare("SELECT DISTINCT ab.tanggal FROM absensi_siswa ab JOIN siswa s ON ab.siswa_id = s.id WHERE s.kelas_id = :kelas_id AND ab.guru_id = :guru_id AND ab.tanggal BETWEEN :tgl_awal AND :tgl_akhir AND ab.tahun_pelajaran = :tahun_aktif AND s.tahun_pelajaran = :tahun_aktif ORDER BY ab.tanggal ASC");
$stmtT->execute([':kelas_id' => $kelas_terpilih, ':guru_id' => $guru_id, ':tgl_awal' => $tgl_awal, ':tgl_akhir' => $tgl_akhir, ':tahun_aktif' => $tahun_aktif]);
$data_tanggal = $stmtT->fetchAll(PDO::FETCH_COLUMN);

// FILTER TAHUN PELAJARAN UNTUK STATUS MATRIX
$matrix_absen = [];
$stmtA = $conn->prepare("SELECT ab.siswa_id, ab.tanggal, ab.status FROM absensi_siswa ab JOIN siswa s ON ab.siswa_id = s.id WHERE s.kelas_id = :kelas_id AND ab.guru_id = :guru_id AND ab.tanggal BETWEEN :tgl_awal AND :tgl_akhir AND ab.tahun_pelajaran = :tahun_aktif AND s.tahun_pelajaran = :tahun_aktif");
$stmtA->execute([':kelas_id' => $kelas_terpilih, ':guru_id' => $guru_id, ':tgl_awal' => $tgl_awal, ':tgl_akhir' => $tgl_akhir, ':tahun_aktif' => $tahun_aktif]);
while ($row = $stmtA->fetch(PDO::FETCH_ASSOC)) {
    $matrix_absen[$row['siswa_id']][$row['tanggal']] = $row['status'];
}

$jumlah_tgl = count($data_tanggal);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Rekap Absensi Siswa - <?= htmlspecialchars($nama_kelas); ?></title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; color: #000; }
        .kop-surat { width: 100%; border-bottom: 3px solid #000; margin-bottom: 20px; padding-bottom: 10px; text-align: center; }
        .kop-surat img { max-width: 100%; max-height: 120px; }
        .table-meta { width: 100%; margin-bottom: 15px; border: none; }
        .table-meta td { padding: 3px 5px; border: none; text-align: left; }
        table.data-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        table.data-table th, table.data-table td { border: 1px solid #000; padding: 5px; text-align: center; vertical-align: middle; }
        table.data-table th { background-color: #f2f2f2; font-weight: bold; }
        .text-left { text-align: left !important; }
        .ttd-container { width: 100%; margin-top: 40px; page-break-inside: avoid; }
        .ttd-kiri { float: left; width: 45%; text-align: center; }
        .ttd-kanan { float: right; width: 45%; text-align: center; }
        .clear { clear: both; }
    </style>
</head>
<body onload="window.print()">
    <div class="kop-surat">
        <img src="../kop_surat.png" onerror="this.src='../kopfourgriska.png'" alt="Kop Surat">
    </div>
    
    <h3 style="text-align: center; margin-bottom: 15px; font-size: 14px;">REKAPITULASI ABSENSI KEHADIRAN SISWA</h3>
    
    <table class="table-meta">
        <tr>
            <td width="12%"><strong>Kelas</strong></td>
            <td width="38%">: <?= htmlspecialchars($nama_kelas); ?></td>
            <td width="15%"><strong>Mata Pelajaran</strong></td>
            <td width="35%">: <?= htmlspecialchars($guru['mata_pelajaran'] ?? '-'); ?></td>
        </tr>
        <tr>
            <td><strong>T.P Aktif</strong></td>
            <td>: <?= htmlspecialchars($tahun_aktif); ?></td>
            <td><strong>Guru Pengajar</strong></td>
            <td>: <?= htmlspecialchars($guru['nama_lengkap']); ?></td>
        </tr>
        <tr>
            <td><strong>Periode</strong></td>
            <td colspan="3">: <?= date('d M Y', strtotime($tgl_awal)); ?> s/d <?= date('d M Y', strtotime($tgl_akhir)); ?></td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th rowspan="2" width="4%">No</th>
                <th rowspan="2" width="12%">NISN</th>
                <th rowspan="2" class="text-left">Nama Lengkap Siswa</th>
                <th rowspan="2" width="5%">L/P</th>
                <?php if($jumlah_tgl === 0): ?>
                    <th rowspan="2">Tanggal Pertemuan</th>
                <?php else: ?>
                    <th colspan="<?= $jumlah_tgl; ?>">Tanggal Pertemuan</th>
                <?php endif; ?>
                <th colspan="4" width="16%">Total Kehadiran</th>
            </tr>
            <tr>
                <?php if($jumlah_tgl === 0): ?>
                    <th style="color: red; font-style: italic;">Belum Ada Pertemuan</th>
                <?php else: ?>
                    <?php foreach($data_tanggal as $tgl): ?>
                        <th><?= date('d/m', strtotime($tgl)); ?></th>
                    <?php endforeach; ?>
                <?php endif; ?>
                <th>H</th><th>S</th><th>I</th><th>A</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($data_siswa as $siswa): 
                $tot_h = 0; $tot_s = 0; $tot_i = 0; $tot_a = 0;
            ?>
            <tr>
                <td><?= htmlspecialchars($siswa['nomor_absen'] ?? '-'); ?></td>
                <td><?= htmlspecialchars($siswa['nisn'] ?? '-'); ?></td>
                <td class="text-left"><?= htmlspecialchars($siswa['nama_siswa']); ?></td>
                <td><?= htmlspecialchars($siswa['jenis_kelamin']); ?></td>
                
                <?php if($jumlah_tgl === 0): ?>
                    <td>-</td>
                <?php else: ?>
                    <?php foreach($data_tanggal as $tgl): 
                        $status = $matrix_absen[$siswa['id']][$tgl] ?? '-';
                        if($status == 'H') $tot_h++; 
                        elseif($status == 'S') $tot_s++; 
                        elseif($status == 'I') $tot_i++; 
                        elseif($status == 'A') $tot_a++;
                    ?>
                        <td><strong><?= $status; ?></strong></td>
                    <?php endforeach; ?>
                <?php endif; ?>
                <td><?= $tot_h; ?></td><td><?= $tot_s; ?></td><td><?= $tot_i; ?></td><td><?= $tot_a; ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="ttd-container">
        <div class="ttd-kiri">
            Mengetahui,<br>Kepala Sekolah<br><br><br><br><br>
            <b><u><?= htmlspecialchars($nama_kepsek); ?></u></b>
        </div>
        <div class="ttd-kanan">
            Denpasar, <?= date('d F Y'); ?><br>Guru Mata Pelajaran<br><br><br><br><br>
            <b><u><?= htmlspecialchars($guru['nama_lengkap']); ?></u></b>
        </div>
        <div class="clear"></div>
    </div>
</body>
</html>