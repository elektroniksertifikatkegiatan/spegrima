<?php
session_start();
require_once '../config/koneksi.php';
require_once '../admin/SimpleXLSX.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die("Akses ditolak.");
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['import_siswa'])) {
    
    if (isset($_FILES['file_excel']) && $_FILES['file_excel']['error'] == 0) {
        $file_name = $_FILES['file_excel']['name'];
        $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        $berhasil = 0;
        $gagal = 0;
        
        try {
            // 1. Ambil seluruh data Master Kelas dari Database
            $stmtKelas = $conn->query("SELECT id, nama_kelas FROM kelas");
            $master_kelas = [];
            while ($k = $stmtKelas->fetch(PDO::FETCH_ASSOC)) {
                // Simpan dalam array dengan key huruf kecil semua agar pencocokan nama kelas fleksibel
                $master_kelas[strtolower(trim($k['nama_kelas']))] = $k['id'];
            }

            $conn->beginTransaction();
            $sql = "INSERT INTO siswa (kelas_id, nomor_absen, nisn, nama_siswa, jenis_kelamin, agama) 
                    VALUES (:kelas_id, :no_absen, :nisn, :nama, :jk, :agama)";
            $stmt = $conn->prepare($sql);

            // 2. LOGIKA UNTUK FILE EXCEL (.xlsx)
            if ($ext == 'xlsx') {
                if ($xlsx = SimpleXLSX::parse($_FILES['file_excel']['tmp_name'])) {
                    foreach ($xlsx->rows() as $index => $row) {
                        if ($index === 0) continue; // Skip header baris ke-1
                        
                        $nama_kelas_excel = strtolower(trim($row[0] ?? ''));
                        $nama_siswa = trim($row[3] ?? '');
                        
                        if (empty($nama_siswa) || empty($nama_kelas_excel)) continue; 
                        
                        if (isset($master_kelas[$nama_kelas_excel])) {
                            $kelas_id = $master_kelas[$nama_kelas_excel];
                            
                            $stmt->execute([
                                ':kelas_id' => $kelas_id,
                                ':no_absen' => !empty($row[1]) ? (int)$row[1] : null,
                                ':nisn'     => trim($row[2] ?? ''),
                                ':nama'     => $nama_siswa,
                                ':jk'       => strtoupper(trim($row[4] ?? 'L')) == 'P' ? 'P' : 'L',
                                ':agama'    => trim($row[5] ?? 'Hindu')
                            ]);
                            $berhasil++;
                        } else {
                            $gagal++;
                        }
                    }
                } else {
                    throw new Exception("Gagal membaca struktur file XLSX.");
                }
            } 
            // 3. LOGIKA UNTUK FILE CSV (.csv) DENGAN AUTO-DETECT DELIMITER
            elseif ($ext == 'csv') {
                $handle = fopen($_FILES['file_excel']['tmp_name'], "r");
                
                // Deteksi cerdas apakah CSV dipisah oleh Koma (,) atau Titik Koma (;)
                $first_line = fgets($handle);
                $delimiter = (strpos($first_line, ';') !== false) ? ';' : ',';
                rewind($handle); // Kembalikan kursor ke baris pertama setelah di-cek

                $index = 0;
                while (($row = fgetcsv($handle, 1000, $delimiter)) !== FALSE) {
                    if ($index === 0) { $index++; continue; } // Skip Header
                    
                    $nama_kelas_excel = strtolower(trim($row[0] ?? ''));
                    $nama_siswa = trim($row[3] ?? '');
                    
                    if (empty($nama_siswa) || empty($nama_kelas_excel)) continue;

                    if (isset($master_kelas[$nama_kelas_excel])) {
                        $kelas_id = $master_kelas[$nama_kelas_excel];
                        
                        $stmt->execute([
                            ':kelas_id' => $kelas_id,
                            ':no_absen' => !empty($row[1]) ? (int)$row[1] : null,
                            ':nisn'     => trim($row[2] ?? ''),
                            ':nama'     => $nama_siswa,
                            ':jk'       => strtoupper(trim($row[4] ?? 'L')) == 'P' ? 'P' : 'L',
                            ':agama'    => trim($row[5] ?? 'Hindu')
                        ]);
                        $berhasil++;
                    } else {
                        $gagal++;
                    }
                }
                fclose($handle);
            } else {
                throw new Exception("Format file tidak didukung. Harap upload .xlsx atau .csv");
            }

            $conn->commit();
            
            $pesan_tambahan = $gagal > 0 ? " <br><small class='text-danger'>*$gagal baris dilewati karena salah ketik Nama Kelas atau Nama Kelas belum terdaftar di Sistem Master.*</small>" : "";
            $_SESSION['pesan'] = "<strong>Import Global Selesai:</strong> $berhasil data siswa berhasil ditambahkan.$pesan_tambahan";

        } catch (Exception $e) {
            $conn->rollBack();
            $_SESSION['pesan'] = "Terjadi kesalahan saat import data: " . $e->getMessage();
        }
    } else {
        $_SESSION['pesan'] = "Gagal mengupload file. Pastikan file valid.";
    }
    
    // Redirect kembali
    $redirect_kelas = $_POST['kelas_id_redirect'] ?? '';
    header("Location: ../admin/kelola_siswa.php?kelas_id=" . $redirect_kelas);
    exit;
}
header("Location: ../index.php");
exit;
?>