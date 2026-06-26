<?php
session_start();
require_once '../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simpan_nilai'])) {
    $guru_id  = $_POST['guru_id'];
    $kelas_id = $_POST['kelas_id'];
    $semester = $_POST['semester'];

    $f1 = $_POST['f1'] ?? [];
    $f2 = $_POST['f2'] ?? [];
    $f3 = $_POST['f3'] ?? [];
    $f4 = $_POST['f4'] ?? [];
    $f5 = $_POST['f5'] ?? [];
    $f6 = $_POST['f6'] ?? [];
    $sumatif = $_POST['sumatif'] ?? [];
    $project = $_POST['project'] ?? [];
    $unjuk_kerja = $_POST['unjuk_kerja'] ?? [];

    try {
        $conn->beginTransaction();

        $sql = "INSERT INTO penilaian (siswa_id, guru_id, semester, formatif1, formatif2, formatif3, formatif4, formatif5, formatif6, sumatif, project, unjuk_kerja) 
                VALUES (:siswa_id, :guru_id, :semester, :f1, :f2, :f3, :f4, :f5, :f6, :sumatif, :project, :unjuk_kerja)
                ON DUPLICATE KEY UPDATE 
                    formatif1 = :u1, formatif2 = :u2, formatif3 = :u3, formatif4 = :u4, formatif5 = :u5, formatif6 = :u6,
                    sumatif = :usumatif, project = :uproject, unjuk_kerja = :uunjuk_kerja";
        
        $stmt = $conn->prepare($sql);

        foreach ($f1 as $siswa_id => $val) {
            $stmt->execute([
                ':siswa_id' => $siswa_id, ':guru_id' => $guru_id, ':semester' => $semester,
                ':f1' => (int)$f1[$siswa_id], ':f2' => (int)$f2[$siswa_id], ':f3' => (int)$f3[$siswa_id],
                ':f4' => (int)$f4[$siswa_id], ':f5' => (int)$f5[$siswa_id], ':f6' => (int)$f6[$siswa_id],
                ':sumatif' => (int)$sumatif[$siswa_id], ':project' => (int)$project[$siswa_id], ':unjuk_kerja' => (int)$unjuk_kerja[$siswa_id],
                ':u1' => (int)$f1[$siswa_id], ':u2' => (int)$f2[$siswa_id], ':u3' => (int)$f3[$siswa_id],
                ':u4' => (int)$f4[$siswa_id], ':u5' => (int)$f5[$siswa_id], ':u6' => (int)$f6[$siswa_id],
                ':usumatif' => (int)$sumatif[$siswa_id], ':uproject' => (int)$project[$siswa_id], ':uunjuk_kerja' => (int)$unjuk_kerja[$siswa_id]
            ]);
        }

        $conn->commit();
        $_SESSION['pesan'] = "Seluruh matriks nilai siswa berhasil diperbarui ke server.";
    } catch (PDOException $e) {
        $conn->rollBack();
        $_SESSION['pesan'] = "Gagal memproses pengisian nilai: " . $e->getMessage();
    }

    header("Location: ../guru/penilaian_siswa.php?kelas_id=$kelas_id&semester=$semester");
    exit;
}
header("Location: ../index.php");
exit;