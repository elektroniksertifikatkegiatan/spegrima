<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php"); exit;
}

// Menangkap parameter dari URL (bisa dari halaman sebelumnya atau dari filter di halaman ini)
$guru_id = $_GET['guru_id'] ?? 'all';
$tgl_awal = $_GET['tgl_awal'] ?? date('Y-m-01');
$tgl_akhir = $_GET['tgl_akhir'] ?? date('Y-m-t');
$semester = $_GET['semester'] ?? 'ganjil';

// Ambil Daftar Semua Guru untuk Dropdown Filter
$stmtAllGuru = $conn->query("SELECT id, nama_lengkap FROM guru ORDER BY nama_lengkap ASC");
$list_guru = $stmtAllGuru->fetchAll();

// Ambil Info Guru (Bisa 1 atau Semua) yang sedang difilter
$where = ""; $params = [];
if ($guru_id !== 'all') {
    $where = "WHERE g.id = ?"; $params[] = $guru_id;
}
$stmtGuru = $conn->prepare("SELECT g.id, g.nama_lengkap, g.mata_pelajaran, u.username as nip FROM guru g JOIN users u ON g.user_id = u.id $where ORDER BY g.nama_lengkap ASC");
$stmtGuru->execute($params);
$data_guru = $stmtGuru->fetchAll();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rincian Detail Aktivitas Guru</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background-color: #f4f7f6; }
        .card-custom { border: none; box-shadow: 0 5px 15px rgba(0,0,0,0.03); border-radius: 12px; }
        
        @media print {
            .btn-action, .d-print-none { display: none !important; }
            body { background-color: #fff; padding: 0 !important; margin: 0 !important; font-size: 11pt; }
            .card-custom { box-shadow: none; border: 1px solid #ddd; }
            .print-break { page-break-after: always; }
            .container-fluid { padding: 0 !important; margin: 0 !important; }
            @page { margin: 1cm; size: portrait; }
        }
    </style>
</head>
<body class="p-4">
    <div class="container-fluid max-w-100">
        
        <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom btn-action flex-wrap gap-2">
            <h3 class="fw-bold m-0" style="color: #0A2647;"><i class="fas fa-search-plus text-primary me-2"></i> Rincian Log Guru</h3>
            <div>
                <a href="export_detail_aktivitas.php?guru_id=<?= $guru_id; ?>&tgl_awal=<?= $tgl_awal; ?>&tgl_akhir=<?= $tgl_akhir; ?>&semester=<?= $semester; ?>" class="btn btn-success rounded-pill px-3 shadow-sm me-2"><i class="fas fa-file-excel me-1"></i> Unduh Excel Detail</a>
                <button onclick="window.print()" class="btn btn-dark rounded-pill px-3 shadow-sm me-2"><i class="fas fa-print me-1"></i> Cetak PDF Detail</button>
                <a href="rekap_aktivitas_guru.php?guru_id=<?= $guru_id; ?>&tgl_awal=<?= $tgl_awal; ?>&tgl_akhir=<?= $tgl_akhir; ?>&semester=<?= $semester; ?>" class="btn btn-outline-secondary rounded-pill px-4"><i class="fas fa-arrow-left me-1"></i> Kembali ke Rekap</a>
            </div>
        </div>

        <div class="card card-custom p-4 mb-4 bg-white d-print-none" style="border-top: 4px solid #0dcaf0;">
            <h6 class="fw-bold text-muted mb-3"><i class="fas fa-filter me-2"></i> Filter Rincian Laporan</h6>
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-semibold text-muted">Pilih Guru</label>
                    <select name="guru_id" class="form-select">
                        <option value="all" <?= $guru_id === 'all' ? 'selected' : ''; ?>>Semua Guru</option>
                        <?php foreach($list_guru as $lg): ?>
                            <option value="<?= $lg['id']; ?>" <?= $lg['id'] == $guru_id ? 'selected' : ''; ?>><?= htmlspecialchars($lg['nama_lengkap']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold text-muted">Dari Tanggal (Absen)</label>
                    <input type="date" name="tgl_awal" class="form-control" value="<?= $tgl_awal; ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold text-muted">Sampai Tanggal (Absen)</label>
                    <input type="date" name="tgl_akhir" class="form-control" value="<?= $tgl_akhir; ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold text-muted">Semester (Nilai)</label>
                    <select name="semester" class="form-select">
                        <option value="ganjil" <?= $semester === 'ganjil' ? 'selected' : ''; ?>>Semester Ganjil</option>
                        <option value="genap" <?= $semester === 'genap' ? 'selected' : ''; ?>>Semester Genap</option>
                    </select>
                </div>
                <div class="col-12 text-end mt-3">
                    <button type="submit" class="btn btn-info text-white px-4 rounded-pill fw-bold shadow-sm"><i class="fas fa-sync-alt me-1"></i> Terapkan Filter Detail</button>
                </div>
            </form>
        </div>

        <?php if(empty($data_guru)): ?>
            <div class="alert alert-warning border-0 shadow-sm d-print-none"><i class="fas fa-exclamation-circle me-2"></i> Data guru tidak ditemukan dengan filter tersebut.</div>
        <?php else: ?>
        
            <?php foreach($data_guru as $guru): ?>
                <?php
                    $g_id = $guru['id'];
                    // 1. Ambil Log Detail Absensi
                    $sqlLogAbsen = "SELECT ab.tanggal, k.nama_kelas,
                                           SUM(CASE WHEN ab.status = 'H' THEN 1 ELSE 0 END) as h,
                                           SUM(CASE WHEN ab.status = 'S' THEN 1 ELSE 0 END) as s,
                                           SUM(CASE WHEN ab.status = 'I' THEN 1 ELSE 0 END) as i,
                                           SUM(CASE WHEN ab.status = 'A' THEN 1 ELSE 0 END) as a,
                                           COUNT(ab.id) as total_siswa
                                    FROM absensi_siswa ab
                                    JOIN siswa s ON ab.siswa_id = s.id
                                    JOIN kelas k ON s.kelas_id = k.id
                                    WHERE ab.guru_id = :guru_id AND ab.tanggal BETWEEN :tgl_awal AND :tgl_akhir
                                    GROUP BY ab.tanggal, k.id ORDER BY ab.tanggal DESC, k.nama_kelas ASC";
                    $stmtLogA = $conn->prepare($sqlLogAbsen);
                    $stmtLogA->execute([':guru_id' => $g_id, ':tgl_awal' => $tgl_awal, ':tgl_akhir' => $tgl_akhir]);
                    $log_absen = $stmtLogA->fetchAll();

                    // 2. Ambil Log Detail Penilaian
                    $sqlLogNilai = "SELECT k.nama_kelas, COUNT(p.id) as total_dinilai
                                    FROM penilaian p
                                    JOIN siswa s ON p.siswa_id = s.id
                                    JOIN kelas k ON s.kelas_id = k.id
                                    WHERE p.guru_id = :guru_id AND p.semester = :semester
                                    GROUP BY k.id ORDER BY k.nama_kelas ASC";
                    $stmtLogN = $conn->prepare($sqlLogNilai);
                    $stmtLogN->execute([':guru_id' => $g_id, ':semester' => $semester]);
                    $log_nilai = $stmtLogN->fetchAll();
                ?>
                
                <div class="print-break mb-5 pb-3">
                    <div class="text-center mb-4 d-none d-print-block">
                        <img src="../kopfourgriska.png" alt="Kop Surat" style="width: 100%; max-width: 800px; margin-bottom: 10px; border-bottom: 4px solid #000; padding-bottom: 10px;" onerror="this.src='../kop_surat.png'">
                        <h4 class="fw-bold mt-4 text-uppercase">DETAIL AKTIVITAS GURU KBM</h4>
                    </div>

                    <div class="card card-custom bg-light border p-4 mb-4" style="border-left: 5px solid #0A2647 !important;">
                        <div class="row">
                            <div class="col-md-6">
                                <h5 class="fw-bold text-dark mb-1"><?= htmlspecialchars($guru['nama_lengkap']); ?></h5>
                                <p class="text-muted mb-0">NIP/ID: <?= htmlspecialchars($guru['nip']); ?> | Mapel: <?= htmlspecialchars($guru['mata_pelajaran'] ?? '-'); ?></p>
                            </div>
                            <div class="col-md-6 text-md-end mt-3 mt-md-0">
                                <span class="badge bg-white text-dark border p-2 mb-1">Rentang: <?= date('d/m/Y', strtotime($tgl_awal)); ?> s/d <?= date('d/m/Y', strtotime($tgl_akhir)); ?></span><br>
                                <span class="badge bg-white text-dark border p-2">Sem: <?= ucfirst($semester); ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="row g-4">
                        <div class="col-lg-7">
                            <div class="card card-custom bg-white h-100">
                                <div class="card-header bg-success text-white py-3" style="border-radius: 12px 12px 0 0;">
                                    <h6 class="fw-bold mb-0"><i class="fas fa-user-check me-2"></i> Log Kehadiran Siswa yang Diabsen</h6>
                                </div>
                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle text-center mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Tanggal</th>
                                                    <th>Kelas</th>
                                                    <th class="text-success">H</th>
                                                    <th class="text-warning">S</th>
                                                    <th class="text-info">I</th>
                                                    <th class="text-danger">A</th>
                                                    <th class="bg-light border-start">Siswa Diabsen</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if(empty($log_absen)): ?>
                                                    <tr><td colspan="7" class="text-muted py-4">Tidak ada catatan absensi di rentang waktu ini.</td></tr>
                                                <?php endif; ?>
                                                <?php foreach ($log_absen as $la): ?>
                                                <tr>
                                                    <td class="fw-bold text-dark"><?= date('d/m/Y', strtotime($la['tanggal'])); ?></td>
                                                    <td class="fw-semibold text-primary"><?= htmlspecialchars($la['nama_kelas']); ?></td>
                                                    <td class="text-success fw-bold"><?= $la['h']; ?></td>
                                                    <td class="text-warning fw-bold"><?= $la['s']; ?></td>
                                                    <td class="text-info fw-bold"><?= $la['i']; ?></td>
                                                    <td class="text-danger fw-bold"><?= $la['a']; ?></td>
                                                    <td class="bg-light border-start fw-bold"><?= $la['total_siswa']; ?></td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-5">
                            <div class="card card-custom bg-white h-100">
                                <div class="card-header bg-primary text-white py-3" style="border-radius: 12px 12px 0 0;">
                                    <h6 class="fw-bold mb-0"><i class="fas fa-star me-2"></i> Log Penilaian Semester <?= ucfirst($semester); ?></h6>
                                </div>
                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle text-center mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    <th class="text-start ps-4">Kelas yang Dinilai</th>
                                                    <th>Siswa Diberi Nilai</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if(empty($log_nilai)): ?>
                                                    <tr><td colspan="2" class="text-muted py-4">Belum ada nilai yang dimasukkan.</td></tr>
                                                <?php endif; ?>
                                                <?php foreach ($log_nilai as $ln): ?>
                                                <tr>
                                                    <td class="text-start ps-4 fw-semibold text-primary"><?= htmlspecialchars($ln['nama_kelas']); ?></td>
                                                    <td><span class="badge bg-primary fs-6 rounded-pill px-3"><?= $ln['total_dinilai']; ?> Siswa</span></td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>
</html>