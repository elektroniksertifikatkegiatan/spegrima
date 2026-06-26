<?php
session_start();
require_once '../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simpan_absen'])) {
    $guru_id  = $_POST['guru_id'];
    $kelas_id = $_POST['kelas_id'];
    $tanggal  = $_POST['tanggal'];
    $statuses = $_POST['status'] ?? [];

    // =======================================================================
    // PEMBARUAN: VALIDASI SERVER-SIDE PENCEGAHAN ABSENSI MASA DEPAN
    // =======================================================================
    $hari_ini = date('Y-m-d');
    if (strtotime($tanggal) > strtotime($hari_ini)) {
        $_SESSION['pesan_error'] = "Gagal memproses: Anda tidak diizinkan mencatat kehadiran untuk tanggal di masa depan.";
        header("Location: ../guru/absensi_siswa.php?kelas_id=$kelas_id");
        exit;
    }
    // =======================================================================

    try {
        $conn->beginTransaction();

        $sql = "INSERT INTO absensi_siswa (siswa_id, guru_id, tanggal, status) 
                VALUES (:siswa_id, :guru_id, :tanggal, :status)
                ON DUPLICATE KEY UPDATE status = :status_update, guru_id = :guru_update";
        
        $stmt = $conn->prepare($sql);

        foreach ($statuses as $siswa_id => $status) {
            $stmt->execute([
                ':siswa_id'      => $siswa_id,
                ':guru_id'       => $guru_id,
                ':tanggal'       => $tanggal,
                ':status'        => $status,
                ':status_update' => $status,
                ':guru_update'   => $guru_id
            ]);
        }

        $conn->commit();
        $_SESSION['pesan'] = "Seluruh absensi siswa pada tanggal " . date('d-m-Y', strtotime($tanggal)) . " berhasil disimpan ke sistem.";
    } catch (PDOException $e) {
        $conn->rollBack();
        $_SESSION['pesan_error'] = "Gagal memproses absensi: " . $e->getMessage();
    }

    header("Location: ../guru/absensi_siswa.php?kelas_id=$kelas_id&tanggal=$tanggal");
    exit;
}
header("Location: ../index.php");
exit;
?>