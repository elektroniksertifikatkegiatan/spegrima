<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../login.php"); exit;
}

// INJEKSI TAHUN PELAJARAN
$tahun_aktif = $_SESSION['tahun_aktif'] ?? '2025/2026';

// Ambil ID Guru
$stmtG = $conn->prepare("SELECT id FROM guru WHERE user_id = ?");
$stmtG->execute([$_SESSION['user_id']]);
$g = $stmtG->fetch();
$id_guru = $g['id'];

// HAPUS JURNAL
if (isset($_GET['hapus'])) {
    $id_hapus = $_GET['hapus'];
    $stmt = $conn->prepare("DELETE FROM jurnal_mengajar WHERE id = ? AND guru_id = ?");
    if($stmt->execute([$id_hapus, $id_guru])) {
        $_SESSION['pesan'] = "<div class='alert alert-success border-0 shadow-sm'><i class='fas fa-check-circle me-2'></i> Data jurnal berhasil dihapus.</div>";
    }
    header("Location: ../guru/jurnal.php"); exit;
}

// SIMPAN ATAU UPDATE JURNAL
if (isset($_POST['simpan_jurnal'])) {
    $id_jurnal    = $_POST['id_jurnal'] ?? '';
    $tanggal      = trim($_POST['tanggal']);
    $kelas        = trim($_POST['kelas']);
    $mapel        = trim($_POST['mata_pelajaran']);
    $materi       = trim($_POST['materi']);
    $ketercapaian = trim($_POST['ketercapaian']);
    $kehadiran    = trim($_POST['kehadiran']);
    $hambatan     = trim($_POST['hambatan']);
    $solusi       = trim($_POST['solusi']);
    
    // Titik Koordinat GPS
    $lat = isset($_POST['latitude']) && $_POST['latitude'] !== '' && $_POST['latitude'] !== '0' ? $_POST['latitude'] : NULL;
    $lng = isset($_POST['longitude']) && $_POST['longitude'] !== '' && $_POST['longitude'] !== '0' ? $_POST['longitude'] : NULL;

    try {
        if (empty($id_jurnal)) {
            // PROSES INSERT BARU (INJEKSI TAHUN PELAJARAN AKTIF)
            $sql = "INSERT INTO jurnal_mengajar 
                    (guru_id, tanggal, kelas, mata_pelajaran, materi, ketercapaian, kehadiran, hambatan, solusi, lat, lng, jenis_mengajar, jam_pelajaran, jumlah_jam, tahun_pelajaran) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Teori/Praktek', '1', 1, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$id_guru, $tanggal, $kelas, $mapel, $materi, $ketercapaian, $kehadiran, $hambatan, $solusi, $lat, $lng, $tahun_aktif]);
            $_SESSION['pesan'] = "<div class='alert alert-success border-0 shadow-sm'><i class='fas fa-check-circle me-2'></i> Jurnal berhasil diposting untuk T.P $tahun_aktif.</div>";
        } else {
            // PROSES UPDATE
            $sql = "UPDATE jurnal_mengajar 
                    SET tanggal=?, kelas=?, mata_pelajaran=?, materi=?, ketercapaian=?, kehadiran=?, hambatan=?, solusi=?, lat=COALESCE(?, lat), lng=COALESCE(?, lng) 
                    WHERE id=? AND guru_id=?";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$tanggal, $kelas, $mapel, $materi, $ketercapaian, $kehadiran, $hambatan, $solusi, $lat, $lng, $id_jurnal, $id_guru]);
            $_SESSION['pesan'] = "<div class='alert alert-success border-0 shadow-sm'><i class='fas fa-check-circle me-2'></i> Jurnal berhasil diperbarui.</div>";
        }
    } catch (PDOException $e) {
        $_SESSION['pesan'] = "<div class='alert alert-danger border-0 shadow-sm'><i class='fas fa-exclamation-triangle me-2'></i> <b>Gagal Menyimpan (Error Sistem):</b> " . $e->getMessage() . "</div>";
    }
    
    header("Location: ../guru/jurnal.php"); exit;
}
?>