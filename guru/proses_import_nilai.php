<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'guru') { header("Location: ../login.php"); exit; }

$tahun_aktif = $_SESSION['tahun_aktif'] ?? '2025/2026';

if (isset($_POST['import_excel'])) {
    $kelas_id = $_POST['kelas_id'];
    $semester = $_POST['semester'];
    
    if (empty($kelas_id) || empty($semester)) {
        $_SESSION['pesan'] = "<div class='alert alert-danger shadow-sm'><i class='fas fa-times-circle me-2'></i> Gagal memproses: Parameter tidak lengkap.</div>";
        header("Location: penilaian_siswa.php"); exit;
    }
    
    $stmtGuru = $conn->prepare("SELECT id FROM guru WHERE user_id = ?");
    $stmtGuru->execute([$_SESSION['user_id']]);
    $guru = $stmtGuru->fetch();
    $guru_id = $guru['id'];

    if (isset($_FILES['file_excel']['tmp_name']) && !empty($_FILES['file_excel']['tmp_name'])) {
        $file_tmp = $_FILES['file_excel']['tmp_name'];
        $handle = fopen($file_tmp, 'r');
        if ($handle) {
            $firstLine = fgets($handle);
            $delimiter = (strpos($firstLine, ';') !== false) ? ';' : ',';
            rewind($handle);
            fgetcsv($handle, 1000, $delimiter); // Skip header
            
            try {
                $conn->beginTransaction();
                
                $sql = "INSERT INTO penilaian (siswa_id, guru_id, semester, formatif1, formatif2, formatif3, formatif4, formatif5, formatif6, sumatif, project1, project2, project3, project4, project5, unjuk_kerja, tahun_pelajaran) 
                        VALUES (:siswa_id, :guru_id, :semester, :f1, :f2, :f3, :f4, :f5, :f6, :sumatif, :p1, :p2, :p3, :p4, :p5, :unjuk_kerja, :tahun_aktif)
                        ON DUPLICATE KEY UPDATE 
                        formatif1 = :f1_up, formatif2 = :f2_up, formatif3 = :f3_up, formatif4 = :f4_up, formatif5 = :f5_up, formatif6 = :f6_up, 
                        sumatif = :sumatif_up, project1 = :p1_up, project2 = :p2_up, project3 = :p3_up, project4 = :p4_up, project5 = :p5_up, unjuk_kerja = :unjuk_kerja_up";
                $stmt = $conn->prepare($sql);
                
                $counter = 0;
                while (($data = fgetcsv($handle, 1000, $delimiter)) !== FALSE) {
                    if (empty($data[0])) continue;
                    
                    $siswa_id = intval($data[0]);
                    $f1 = isset($data[3]) ? intval($data[3]) : 0; $f2 = isset($data[4]) ? intval($data[4]) : 0;
                    $f3 = isset($data[5]) ? intval($data[5]) : 0; $f4 = isset($data[6]) ? intval($data[6]) : 0;
                    $f5 = isset($data[7]) ? intval($data[7]) : 0; $f6 = isset($data[8]) ? intval($data[8]) : 0;
                    $sumatif = isset($data[9]) ? intval($data[9]) : 0;
                    
                    $p1 = isset($data[10]) ? intval($data[10]) : 0; $p2 = isset($data[11]) ? intval($data[11]) : 0;
                    $p3 = isset($data[12]) ? intval($data[12]) : 0; $p4 = isset($data[13]) ? intval($data[13]) : 0;
                    $p5 = isset($data[14]) ? intval($data[14]) : 0;
                    
                    $unjuk_kerja = isset($data[15]) ? intval($data[15]) : 0;
                    
                    $stmt->execute([
                        ':siswa_id' => $siswa_id, ':guru_id' => $guru_id, ':semester' => $semester, ':tahun_aktif' => $tahun_aktif,
                        ':f1' => $f1, ':f2' => $f2, ':f3' => $f3, ':f4' => $f4, ':f5' => $f5, ':f6' => $f6, ':sumatif' => $sumatif, 
                        ':p1' => $p1, ':p2' => $p2, ':p3' => $p3, ':p4' => $p4, ':p5' => $p5, ':unjuk_kerja' => $unjuk_kerja,
                        ':f1_up' => $f1, ':f2_up' => $f2, ':f3_up' => $f3, ':f4_up' => $f4, ':f5_up' => $f5, ':f6_up' => $f6, ':sumatif_up' => $sumatif, 
                        ':p1_up' => $p1, ':p2_up' => $p2, ':p3_up' => $p3, ':p4_up' => $p4, ':p5_up' => $p5, ':unjuk_kerja_up' => $unjuk_kerja
                    ]);
                    $counter++;
                }
                
                $conn->commit(); fclose($handle);
                $_SESSION['pesan'] = "<div class='alert alert-success shadow-sm'><i class='fas fa-check-circle me-2'></i> <b>Berhasil!</b> Sukses mengimport $counter data nilai siswa ke T.P $tahun_aktif.</div>";
            } catch (Exception $e) {
                $conn->rollBack(); fclose($handle);
                $_SESSION['pesan'] = "<div class='alert alert-danger shadow-sm'><i class='fas fa-times-circle me-2'></i> Gagal memproses berkas Excel: " . $e->getMessage() . "</div>";
            }
        } else { $_SESSION['pesan'] = "<div class='alert alert-danger shadow-sm'>Gagal membaca berkas.</div>"; }
    } else { $_SESSION['pesan'] = "<div class='alert alert-danger shadow-sm'>File tidak valid.</div>"; }
    header("Location: penilaian_siswa.php?kelas_id=$kelas_id&semester=$semester"); exit;
}
header("Location: penilaian_siswa.php"); exit;