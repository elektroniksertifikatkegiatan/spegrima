<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'guru') { die("Akses Ditolak."); }

$tahun_aktif = $_SESSION['tahun_aktif'] ?? '2025/2026';

$stmtPeng = $conn->query("SELECT kepala_sekolah FROM pengaturan WHERE id = 1");
$dataPeng = $stmtPeng->fetch();
$nama_kepsek = !empty($dataPeng['kepala_sekolah']) ? $dataPeng['kepala_sekolah'] : "I Made Radita Berata, S.Pd.";

$kelas_terpilih = $_GET['kelas_id'] ?? 0;
$semester_terpilih = $_GET['semester'] ?? 'ganjil';

$stmtGuru = $conn->prepare("SELECT g.id, g.nama_lengkap, g.mata_pelajaran FROM guru g WHERE g.user_id = ?");
$stmtGuru->execute([$_SESSION['user_id']]);
$guru = $stmtGuru->fetch();
$guru_id = $guru['id'] ?? 0;

$stmtKelas = $conn->prepare("SELECT nama_kelas FROM kelas WHERE id = ?");
$stmtKelas->execute([$kelas_terpilih]);
$kelas = $stmtKelas->fetch();
$nama_kelas = $kelas['nama_kelas'] ?? 'Tidak Diketahui';

$sqlNilai = "SELECT s.id as siswa_id, s.nama_siswa, s.nisn, s.nomor_absen, s.jenis_kelamin, 
                    IFNULL(p.formatif1,0) as f1, IFNULL(p.formatif2,0) as f2, IFNULL(p.formatif3,0) as f3, 
                    IFNULL(p.formatif4,0) as f4, IFNULL(p.formatif5,0) as f5, IFNULL(p.formatif6,0) as f6,
                    IFNULL(p.sumatif,0) as sumatif, IFNULL(p.project1,0) as p1, IFNULL(p.project2,0) as p2, 
                    IFNULL(p.project3,0) as p3, IFNULL(p.project4,0) as p4, IFNULL(p.project5,0) as p5,
                    IFNULL(p.unjuk_kerja,0) as unjuk_kerja 
             FROM siswa s 
             LEFT JOIN penilaian p ON s.id = p.siswa_id AND p.guru_id = :guru_id AND p.semester = :semester AND p.tahun_pelajaran = :tahun_aktif
             WHERE s.kelas_id = :kelas_id AND s.tahun_pelajaran = :tahun_aktif 
             ORDER BY s.nomor_absen ASC, s.nama_siswa ASC";
$stmtNilai = $conn->prepare($sqlNilai);
$stmtNilai->execute([':guru_id' => $guru_id, ':semester' => $semester_terpilih, ':kelas_id' => $kelas_terpilih, ':tahun_aktif' => $tahun_aktif]);
$data_siswa_nilai = $stmtNilai->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Rekap Nilai Siswa - <?= htmlspecialchars($nama_kelas); ?></title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; color: #000; }
        .kop-surat { width: 100%; border-bottom: 3px solid #000; margin-bottom: 20px; padding-bottom: 10px; text-align: center; }
        .kop-surat img { max-width: 100%; max-height: 120px; }
        .table-meta { width: 100%; margin-bottom: 15px; border: none; }
        .table-meta td { padding: 3px 5px; border: none; text-align: left; }
        table.data-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        table.data-table th, table.data-table td { border: 1px solid #000; padding: 5px; text-align: center; vertical-align: middle; font-size: 10px; }
        table.data-table th { background-color: #f2f2f2; font-weight: bold; }
        .text-left { text-align: left !important; }
        .ttd-container { width: 100%; margin-top: 40px; page-break-inside: avoid; }
        .ttd-kiri { float: left; width: 45%; text-align: center; }
        .ttd-kanan { float: right; width: 45%; text-align: center; }
        .clear { clear: both; }
    </style>
</head>
<body onload="window.print()">
    <div class="kop-surat"><img src="../kop_surat.png" onerror="this.src='../kopfourgriska.png'" alt="Kop Surat"></div>
    <h3 style="text-align: center; margin-bottom: 15px; font-size: 14px;">REKAPITULASI NILAI AKADEMIK SISWA</h3>
    
    <table class="table-meta">
        <tr>
            <td width="12%"><strong>Kelas</strong></td><td width="38%">: <?= htmlspecialchars($nama_kelas); ?></td>
            <td width="15%"><strong>Mata Pelajaran</strong></td><td width="35%">: <?= htmlspecialchars($guru['mata_pelajaran'] ?? '-'); ?></td>
        </tr>
        <tr>
            <td><strong>Semester</strong></td><td>: <?= ucfirst(htmlspecialchars($semester_terpilih)); ?></td>
            <td><strong>Guru Pengajar</strong></td><td>: <?= htmlspecialchars($guru['nama_lengkap']); ?></td>
        </tr>
        <tr>
            <td><strong>T.P Aktif</strong></td><td colspan="3">: <?= htmlspecialchars($tahun_aktif); ?></td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th rowspan="2" width="3%">No</th><th rowspan="2" width="8%">NISN</th><th rowspan="2" class="text-left" width="18%">Nama Lengkap</th><th rowspan="2" width="3%">L/P</th>
                <th colspan="6">Formatif</th><th rowspan="2" width="5%">Sumatif</th><th rowspan="2" width="5%" style="background-color: #e2f0d9;">Rata-rata<br>(Raport)</th>
                <th colspan="5">Project</th><th rowspan="2" width="5%" style="background-color: #d9e1f2;">Rata-rata<br>Project</th><th rowspan="2" width="5%">Unjuk Kerja</th>
            </tr>
            <tr>
                <th>F1</th><th>F2</th><th>F3</th><th>F4</th><th>F5</th><th>F6</th>
                <th>P1</th><th>P2</th><th>P3</th><th>P4</th><th>P5</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($data_siswa_nilai as $sn): 
                $f_tot = 0; $f_c = 0;
                for($i=1;$i<=6;$i++) { if($sn['f'.$i] > 0) { $f_tot += $sn['f'.$i]; $f_c++; } }
                $rata_f = $f_c > 0 ? $f_tot/$f_c : 0;
                $rata_raport = 0;
                if($f_c > 0 && $sn['sumatif'] > 0) $rata_raport = ($rata_f + $sn['sumatif'])/2;
                elseif($f_c > 0) $rata_raport = $rata_f;
                elseif($sn['sumatif'] > 0) $rata_raport = $sn['sumatif'];

                $p_tot = 0; $p_c = 0;
                for($i=1;$i<=5;$i++) { if($sn['p'.$i] > 0) { $p_tot += $sn['p'.$i]; $p_c++; } }
                $rata_p = $p_c > 0 ? $p_tot/$p_c : 0;
            ?>
            <tr>
                <td><?= htmlspecialchars($sn['nomor_absen'] ?? '-'); ?></td>
                <td><?= htmlspecialchars($sn['nisn'] ?? '-'); ?></td>
                <td class="text-left"><?= htmlspecialchars($sn['nama_siswa']); ?></td>
                <td><?= htmlspecialchars($sn['jenis_kelamin']); ?></td>
                <td><?= $sn['f1']; ?></td><td><?= $sn['f2']; ?></td><td><?= $sn['f3']; ?></td><td><?= $sn['f4']; ?></td><td><?= $sn['f5']; ?></td><td><?= $sn['f6']; ?></td>
                <td><?= $sn['sumatif']; ?></td>
                <td style="font-weight: bold; background-color: #e2f0d9;"><?= number_format($rata_raport, 1); ?></td>
                <td><?= $sn['p1']; ?></td><td><?= $sn['p2']; ?></td><td><?= $sn['p3']; ?></td><td><?= $sn['p4']; ?></td><td><?= $sn['p5']; ?></td>
                <td style="font-weight: bold; background-color: #d9e1f2;"><?= number_format($rata_p, 1); ?></td>
                <td><?= $sn['unjuk_kerja']; ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="ttd-container">
        <div class="ttd-kiri">Mengetahui,<br>Kepala Sekolah<br><br><br><br><br><b><u><?= htmlspecialchars($nama_kepsek); ?></u></b></div>
        <div class="ttd-kanan">Denpasar, <?= date('d F Y'); ?><br>Guru Mata Pelajaran<br><br><br><br><br><b><u><?= htmlspecialchars($guru['nama_lengkap']); ?></u></b></div>
        <div class="clear"></div>
    </div>
</body>
</html>