<?php
ob_start();
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'guru') {
    die("Akses Ditolak.");
}

$tahun_aktif = $_SESSION['tahun_aktif'] ?? '2025/2026';

$stmtPeng = $conn->query("SELECT kepala_sekolah FROM pengaturan WHERE id = 1");
$dataPeng = $stmtPeng->fetch();
$nama_kepsek = !empty($dataPeng['kepala_sekolah']) ? $dataPeng['kepala_sekolah'] : "I Made Radita Berata, S.Pd.";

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

$matrix_absen = [];
$stmtA = $conn->prepare("SELECT ab.siswa_id, ab.tanggal, ab.status FROM absensi_siswa ab JOIN siswa s ON ab.siswa_id = s.id WHERE s.kelas_id = :kelas_id AND ab.guru_id = :guru_id AND ab.tanggal BETWEEN :tgl_awal AND :tgl_akhir AND ab.tahun_pelajaran = :tahun_aktif AND s.tahun_pelajaran = :tahun_aktif");
$stmtA->execute([':kelas_id' => $kelas_terpilih, ':guru_id' => $guru_id, ':tgl_awal' => $tgl_awal, ':tgl_akhir' => $tgl_akhir, ':tahun_aktif' => $tahun_aktif]);
while ($row = $stmtA->fetch(PDO::FETCH_ASSOC)) {
    $matrix_absen[$row['siswa_id']][$row['tanggal']] = $row['status'];
}

$jumlah_tgl = count($data_tanggal);
$total_kolom = 4 + ($jumlah_tgl > 0 ? $jumlah_tgl : 1) + 4; 

$nama_file = "Rekap_Absensi_Siswa_" . str_replace(' ', '_', $nama_kelas) . "_" . str_replace('/', '-', $tahun_aktif) . ".xls";

if (ob_get_length()) ob_end_clean();
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$nama_file\"");
header("Pragma: no-cache");
header("Expires: 0");
echo "\xEF\xBB\xBF";
?>
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"></head>
<body>
    <table border="0">
        <tr><th colspan="<?= $total_kolom ?>" style="font-size: 14pt; text-align: center;">REKAPITULASI ABSENSI SISWA</th></tr>
        <tr><td colspan="<?= $total_kolom ?>"></td></tr>
        <tr><td colspan="2"><b>Tahun Pelajaran</b></td><td colspan="<?= $total_kolom - 2 ?>">: <?= htmlspecialchars($tahun_aktif); ?></td></tr>
        <tr><td colspan="2"><b>Kelas</b></td><td colspan="<?= $total_kolom - 2 ?>">: <?= htmlspecialchars($nama_kelas); ?></td></tr>
        <tr><td colspan="2"><b>Mata Pelajaran</b></td><td colspan="<?= $total_kolom - 2 ?>">: <?= htmlspecialchars($guru['mata_pelajaran'] ?? '-'); ?></td></tr>
        <tr><td colspan="2"><b>Periode</b></td><td colspan="<?= $total_kolom - 2 ?>">: <?= date('d M Y', strtotime($tgl_awal)); ?> s/d <?= date('d M Y', strtotime($tgl_akhir)); ?></td></tr>
        <tr><td colspan="<?= $total_kolom ?>"></td></tr>
    </table>
    <table border="1">
        <thead>
            <tr>
                <th rowspan="2" style="background:#144272; color:#fff;">No</th>
                <th rowspan="2" style="background:#144272; color:#fff;">NISN</th>
                <th rowspan="2" style="background:#144272; color:#fff;">Nama Lengkap Siswa</th>
                <th rowspan="2" style="background:#144272; color:#fff;">L/P</th>
                <?php if($jumlah_tgl === 0): ?>
                    <th rowspan="2" style="background:#144272; color:#fff;">Tanggal Pertemuan</th>
                <?php else: ?>
                    <th colspan="<?= $jumlah_tgl; ?>" style="background:#144272; color:#fff;">Tanggal Pertemuan</th>
                <?php endif; ?>
                <th colspan="4" style="background:#144272; color:#fff;">Total</th>
            </tr>
            <tr>
                <?php if($jumlah_tgl === 0): ?>
                    <th>-</th>
                <?php else: ?>
                    <?php foreach($data_tanggal as $tgl): ?>
                        <th style="background:#144272; color:#fff;"><?= date('d/m', strtotime($tgl)); ?></th>
                    <?php endforeach; ?>
                <?php endif; ?>
                <th style="background:#28a745; color:#fff;">H</th>
                <th style="background:#ffc107; color:#000;">S</th>
                <th style="background:#17a2b8; color:#fff;">I</th>
                <th style="background:#dc3545; color:#fff;">A</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($data_siswa as $siswa): 
                $tot_h = 0; $tot_s = 0; $tot_i = 0; $tot_a = 0;
            ?>
            <tr>
                <td style="mso-number-format:'\@'; text-align:center;"><?= htmlspecialchars($siswa['nomor_absen'] ?? '-'); ?></td>
                <td style="mso-number-format:'\@'; text-align:center;"><?= htmlspecialchars($siswa['nisn'] ?? '-'); ?></td>
                <td><?= htmlspecialchars($siswa['nama_siswa']); ?></td>
                <td style="text-align:center;"><?= htmlspecialchars($siswa['jenis_kelamin']); ?></td>
                
                <?php if($jumlah_tgl === 0): ?>
                    <td style="text-align:center;">-</td>
                <?php else: ?>
                    <?php foreach($data_tanggal as $tgl): 
                        $status = $matrix_absen[$siswa['id']][$tgl] ?? '-';
                        if($status == 'H') $tot_h++; elseif($status == 'S') $tot_s++; elseif($status == 'I') $tot_i++; elseif($status == 'A') $tot_a++;
                    ?>
                        <td style="text-align:center;"><b><?= $status; ?></b></td>
                    <?php endforeach; ?>
                <?php endif; ?>
                <td style="text-align:center;"><?= $tot_h; ?></td><td style="text-align:center;"><?= $tot_s; ?></td><td style="text-align:center;"><?= $tot_i; ?></td><td style="text-align:center;"><?= $tot_a; ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <br><br>
    <table border="0">
        <tr>
            <td colspan="<?= floor($total_kolom / 2) ?>" style="text-align:center;">Mengetahui,<br>Kepala Sekolah<br><br><br><br><br><b><u><?= htmlspecialchars($nama_kepsek); ?></u></b></td>
            <td colspan="<?= ceil($total_kolom / 2) ?>" style="text-align:center;">Denpasar, <?= date('d F Y'); ?><br>Guru Mata Pelajaran<br><br><br><br><br><b><u><?= htmlspecialchars($guru['nama_lengkap']); ?></u></b></td>
        </tr>
    </table>
</body>
</html>