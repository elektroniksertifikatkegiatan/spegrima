<?php
ob_start();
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

$nama_file = "Rekap_Nilai_" . str_replace(' ', '_', $nama_kelas) . "_" . str_replace('/', '-', $tahun_aktif) . ".xls";

if (ob_get_length()) ob_end_clean();
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$nama_file\"");
header("Pragma: no-cache"); header("Expires: 0");
echo "\xEF\xBB\xBF";
?>
<!DOCTYPE html>
<html><head><meta charset="utf-8"></head>
<body>
    <table border="0">
        <tr><th colspan="18" style="font-size: 14pt; text-align: center;">REKAPITULASI NILAI SISWA (5 PROJECT)</th></tr>
        <tr><td colspan="18"></td></tr>
        <tr><td colspan="2"><b>Tahun Pelajaran</b></td><td colspan="16">: <?= htmlspecialchars($tahun_aktif); ?></td></tr>
        <tr><td colspan="2"><b>Kelas</b></td><td colspan="16">: <?= htmlspecialchars($nama_kelas); ?></td></tr>
        <tr><td colspan="2"><b>Semester</b></td><td colspan="16">: <?= ucfirst($semester_terpilih); ?></td></tr>
        <tr><td colspan="2"><b>Mata Pelajaran</b></td><td colspan="16">: <?= htmlspecialchars($guru['mata_pelajaran'] ?? '-'); ?></td></tr>
        <tr><td colspan="18"></td></tr>
    </table>
    <table border="1">
        <thead>
            <tr>
                <th rowspan="2" style="background:#144272; color:#fff;">No</th>
                <th rowspan="2" style="background:#144272; color:#fff;">NISN</th>
                <th rowspan="2" style="background:#144272; color:#fff;">Nama Lengkap Siswa</th>
                <th rowspan="2" style="background:#144272; color:#fff;">L/P</th>
                <th colspan="6" style="background:#144272; color:#fff;">Nilai Formatif</th>
                <th rowspan="2" style="background:#ffc107; color:#000;">Sumatif</th>
                <th rowspan="2" style="background:#28a745; color:#fff;">Rata-rata Raport (F&S)</th>
                <th colspan="5" style="background:#17a2b8; color:#fff;">Penilaian Project</th>
                <th rowspan="2" style="background:#0d6efd; color:#fff;">Rata-rata Project</th>
                <th rowspan="2" style="background:#20c997; color:#fff;">Unjuk Kerja</th>
            </tr>
            <tr>
                <th style="background:#144272; color:#fff;">F1</th><th style="background:#144272; color:#fff;">F2</th><th style="background:#144272; color:#fff;">F3</th><th style="background:#144272; color:#fff;">F4</th><th style="background:#144272; color:#fff;">F5</th><th style="background:#144272; color:#fff;">F6</th>
                <th style="background:#17a2b8; color:#fff;">P1</th><th style="background:#17a2b8; color:#fff;">P2</th><th style="background:#17a2b8; color:#fff;">P3</th><th style="background:#17a2b8; color:#fff;">P4</th><th style="background:#17a2b8; color:#fff;">P5</th>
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
                <td style="mso-number-format:'\@'; text-align:center;"><?= htmlspecialchars($sn['nomor_absen'] ?? '-'); ?></td>
                <td style="mso-number-format:'\@'; text-align:center;"><?= htmlspecialchars($sn['nisn'] ?? '-'); ?></td>
                <td><?= htmlspecialchars($sn['nama_siswa']); ?></td>
                <td style="text-align:center;"><?= htmlspecialchars($sn['jenis_kelamin']); ?></td>
                
                <td style="text-align:center;"><?= $sn['f1']; ?></td><td style="text-align:center;"><?= $sn['f2']; ?></td><td style="text-align:center;"><?= $sn['f3']; ?></td><td style="text-align:center;"><?= $sn['f4']; ?></td><td style="text-align:center;"><?= $sn['f5']; ?></td><td style="text-align:center;"><?= $sn['f6']; ?></td>
                <td style="text-align:center;"><?= $sn['sumatif']; ?></td>
                <td style="text-align:center; font-weight:bold; background:#e2f0d9;"><?= number_format($rata_raport, 1); ?></td>
                
                <td style="text-align:center;"><?= $sn['p1']; ?></td><td style="text-align:center;"><?= $sn['p2']; ?></td><td style="text-align:center;"><?= $sn['p3']; ?></td><td style="text-align:center;"><?= $sn['p4']; ?></td><td style="text-align:center;"><?= $sn['p5']; ?></td>
                <td style="text-align:center; font-weight:bold; background:#d9e1f2;"><?= number_format($rata_p, 1); ?></td>
                
                <td style="text-align:center;"><?= $sn['unjuk_kerja']; ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <br><br>
    <table border="0">
        <tr>
            <td colspan="9" style="text-align:center;">Mengetahui,<br>Kepala Sekolah<br><br><br><br><br><b><u><?= htmlspecialchars($nama_kepsek); ?></u></b></td>
            <td colspan="9" style="text-align:center;">Denpasar, <?= date('d F Y'); ?><br>Guru Mata Pelajaran<br><br><br><br><br><b><u><?= htmlspecialchars($guru['nama_lengkap']); ?></u></b></td>
        </tr>
    </table>
</body></html>