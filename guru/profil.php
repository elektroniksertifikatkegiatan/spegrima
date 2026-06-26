<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../login.php");
    exit;
}

// Ambil data guru dan akun user
$stmt = $conn->prepare("SELECT g.*, u.username FROM guru g JOIN users u ON g.user_id = u.id WHERE g.user_id = :user_id");
$stmt->execute([':user_id' => $_SESSION['user_id']]);
$guru = $stmt->fetch();

$foto_profil = !empty($guru['foto_profil']) ? "../admin/proxy_foto.php?id=" . $guru['foto_profil'] : "https://ui-avatars.com/api/?name=" . urlencode($guru['nama_lengkap']) . "&background=0D8ABC&color=fff&size=128";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - Smart Fourgriska</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #f4f7f6; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .bg-gradient-premium {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            padding: 40px 0 60px 0; border-radius: 0 0 30px 30px;
        }
        .avatar-profile {
            width: 150px; height: 150px; object-fit: cover;
            border-radius: 50%; border: 5px solid rgba(255,255,255,0.8);
            box-shadow: 0 8px 20px rgba(0,0,0,0.2); margin-top: -75px; background: #fff;
        }
        .premium-card {
            background: #ffffff; border-radius: 20px; border: none;
            box-shadow: 0 15px 35px rgba(0,0,0,0.08); padding: 30px;
        }
    </style>
</head>
<body>

<div class="bg-gradient-premium text-center text-white">
    <div class="container">
        <div class="d-flex justify-content-start">
            <a href="dashboard.php" class="btn btn-outline-light btn-sm rounded-pill px-3"><i class="fas fa-arrow-left"></i> Kembali</a>
        </div>
        <h2 class="fw-bold mt-2">Pengaturan Akun</h2>
        <p class="text-light opacity-75">Perbarui informasi kredensial dan foto profil Anda</p>
    </div>
</div>

<div class="container mb-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="premium-card text-center mt-3">
                <img src="<?= $foto_profil; ?>" class="avatar-profile mb-3" alt="Foto Profil">
                <h4 class="fw-bold text-dark mb-4"><?= htmlspecialchars($guru['nama_lengkap']); ?></h4>

                <form action="../proses/proses_profil.php" method="POST" enctype="multipart/form-data" id="formProfil" class="text-start">
                    <input type="hidden" name="guru_id" value="<?= $guru['id']; ?>">
                    <input type="hidden" name="nama_guru" value="<?= htmlspecialchars($guru['nama_lengkap']); ?>">
                    
                    <h6 class="fw-bold text-primary border-bottom pb-2 mb-3"><i class="fas fa-camera"></i> Foto Profil Baru</h6>
                    <div class="mb-4">
                        <input class="form-control" type="file" name="foto" id="foto" accept="image/jpeg, image/png, image/jpg">
                        <small class="text-muted">Biarkan kosong jika tidak ingin mengubah foto. Format: JPG/PNG.</small>
                    </div>

                    <h6 class="fw-bold text-primary border-bottom pb-2 mb-3"><i class="fas fa-lock"></i> Kredensial Login</h6>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Username</label>
                        <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($guru['username']); ?>" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-bold">Password Baru</label>
                        <input type="password" name="password" class="form-control" placeholder="Ketik password baru...">
                        <small class="text-muted">Biarkan kosong jika tidak ingin mengubah password.</small>
                    </div>

                    <h6 class="fw-bold text-danger border-bottom pb-2 mb-3"><i class="fas fa-ban"></i> Informasi Akademik (Dikunci)</h6>
                    <div class="mb-3">
                        <label class="form-label fw-bold">ID Guru</label>
                        <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($guru['nip']); ?>" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Mata Pelajaran Diampu</label>
                        <textarea class="form-control bg-light" rows="2" readonly><?= htmlspecialchars($guru['mata_pelajaran'] ?? 'Belum diatur Admin'); ?></textarea>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-bold">Kelas Diajar</label>
                        <textarea class="form-control bg-light" rows="2" readonly><?= htmlspecialchars($guru['kelas_diajar'] ?? 'Belum diatur Admin'); ?></textarea>
                        <small class="text-danger">Hubungi Admin untuk mengubah data akademik.</small>
                    </div>

                    <button type="submit" class="btn btn-success w-100 rounded-pill py-2 fw-bold" id="btnSimpan">
                        <i class="fas fa-save"></i> Simpan Perubahan
                    </button>
                </form>

            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    // Memberikan efek loading saat tombol ditekan
    document.getElementById('formProfil').addEventListener('submit', function() {
        const btn = document.getElementById('btnSimpan');
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sedang Menyimpan ke Sistem...';
        btn.classList.add('disabled');
    });

    // Menangkap pesan sukses/error dari session PHP
    <?php if(isset($_SESSION['pesan_profil'])): ?>
        Swal.fire({
            icon: '<?= $_SESSION['pesan_profil']['status']; ?>',
            title: '<?= $_SESSION['pesan_profil']['status'] == "success" ? "Berhasil!" : "Gagal!"; ?>',
            text: '<?= $_SESSION['pesan_profil']['pesan']; ?>'
        });
        <?php unset($_SESSION['pesan_profil']); ?>
    <?php endif; ?>
</script>
</body>
</html>