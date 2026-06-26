<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php"); exit;
}

$role = $_SESSION['role'];

// INJEKSI TAHUN PELAJARAN
$tahun_aktif = $_SESSION['tahun_aktif'] ?? '2025/2026';

// HAPUS RENCANA PEMBELAJARAN
if (isset($_GET['hapus'])) {
    $id_hapus = $_GET['hapus'];
    
    if ($role === 'guru') {
        $stmtG = $conn->prepare("SELECT id FROM guru WHERE user_id = ?");
        $stmtG->execute([$_SESSION['user_id']]);
        $g = $stmtG->fetch();
        $id_guru = $g['id'];
        
        $stmt = $conn->prepare("DELETE FROM rencana_pembelajaran WHERE id = ? AND guru_id = ?");
        $stmt->execute([$id_hapus, $id_guru]);
        $_SESSION['pesan'] = "<div class='alert alert-success border-0 shadow-sm'><i class='fas fa-check-circle me-2'></i> Data Rencana Pembelajaran berhasil dihapus.</div>";
        header("Location: ../guru/rencana_pembelajaran.php"); exit;
    } else if ($role === 'admin') {
        $stmt = $conn->prepare("DELETE FROM rencana_pembelajaran WHERE id = ?");
        $stmt->execute([$id_hapus]);
        $_SESSION['pesan'] = "<div class='alert alert-success border-0 shadow-sm'><i class='fas fa-check-circle me-2'></i> Data Rencana Pembelajaran berhasil dihapus.</div>";
        header("Location: ../admin/laporan_rencana.php"); exit;
    }
}

// SIMPAN ATAU UPDATE RENCANA PEMBELAJARAN
if (isset($_POST['simpan_rencana'])) {
    $id_rencana = $_POST['id_rencana'] ?? '';
    $tanggal    = trim($_POST['tanggal']);
    $kelas      = trim($_POST['kelas']);
    $mapel      = trim($_POST['mata_pelajaran']);
    $tujuan     = trim($_POST['tujuan_pembelajaran']);
    $apersepsi  = trim($_POST['apersepsi']);
    $kegiatan   = trim($_POST['kegiatan_inti']);
    $refleksi   = trim($_POST['refleksi']);
    $media      = trim($_POST['media']);
    $assessment = trim($_POST['assessment']);
    
    try {
        if (empty($id_rencana)) {
            // INSERT BARU (INJEKSI TAHUN PELAJARAN AKTIF)
            $stmtG = $conn->prepare("SELECT id FROM guru WHERE user_id = ?");
            $stmtG->execute([$_SESSION['user_id']]);
            $g = $stmtG->fetch();
            $id_guru = $g['id'];

            $sql = "INSERT INTO rencana_pembelajaran (guru_id, tanggal, kelas, mata_pelajaran, tujuan_pembelajaran, apersepsi, kegiatan_inti, refleksi, media, assessment, tahun_pelajaran) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$id_guru, $tanggal, $kelas, $mapel, $tujuan, $apersepsi, $kegiatan, $refleksi, $media, $assessment, $tahun_aktif]);
            $_SESSION['pesan'] = "<div class='alert alert-success border-0 shadow-sm'><i class='fas fa-check-circle me-2'></i> Rencana Pembelajaran berhasil disimpan untuk T.P $tahun_aktif.</div>";
        } else {
            // UPDATE DATA
            $sql = "UPDATE rencana_pembelajaran SET tanggal=?, kelas=?, mata_pelajaran=?, tujuan_pembelajaran=?, apersepsi=?, kegiatan_inti=?, refleksi=?, media=?, assessment=? WHERE id=?";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$tanggal, $kelas, $mapel, $tujuan, $apersepsi, $kegiatan, $refleksi, $media, $assessment, $id_rencana]);
            $_SESSION['pesan'] = "<div class='alert alert-success border-0 shadow-sm'><i class='fas fa-check-circle me-2'></i> Rencana Pembelajaran berhasil diperbarui.</div>";
        }
    } catch (PDOException $e) {
        $_SESSION['pesan'] = "<div class='alert alert-danger border-0 shadow-sm'><i class='fas fa-exclamation-triangle me-2'></i> <b>Error:</b> " . $e->getMessage() . "</div>";
    }
    
    if ($role === 'admin') { header("Location: ../admin/laporan_rencana.php"); exit; } 
    else { header("Location: ../guru/rencana_pembelajaran.php"); exit; }
}
?>