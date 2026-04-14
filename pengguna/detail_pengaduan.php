<?php
session_start();
include '../config/koneksi.php';

// Tentukan path uploads
define('UPLOAD_PATH', __DIR__ . '/../uploads/');

// Buat folder uploads jika belum ada
if (!file_exists(UPLOAD_PATH)) {
    mkdir(UPLOAD_PATH, 0777, true);
}

// Cek login
if (!isset($_SESSION['id_pengguna'])) {
    echo "<script>alert('Silakan login dulu');window.location='../pengguna/login.php';</script>";
    exit;
}

// Ambil data user dari session
$id_pengguna = $_SESSION['id_pengguna'];
$nama = $_SESSION['nama'] ?? 'User';
$email = $_SESSION['email'] ?? '-';

// Cek ID pengaduan
if (!isset($_GET['id'])) {
    die('ID pengaduan tidak ditemukan');
}

$id_pengaduan = $_GET['id'];

// AMBIL DATA PENGADUAN
$query = mysqli_query($conn, "
    SELECT p.*, k.nama_kategori 
    FROM pengaduan p
    LEFT JOIN kategori k ON p.id_kategori = k.id_kategori
    WHERE p.id_pengaduan='$id_pengaduan'
    AND p.id_pengguna='$id_pengguna'
");

$data = mysqli_fetch_assoc($query);

if (!$data) {
    die('Data pengaduan tidak ditemukan');
}

// AMBIL TANGGAPAN ADMIN
$q_tanggapan = mysqli_query($conn, "
    SELECT tanggapan, tanggal
    FROM tanggapan 
    WHERE id_pengaduan='$id_pengaduan'
    ORDER BY tanggal DESC
    LIMIT 1
");

$tanggapan = mysqli_fetch_assoc($q_tanggapan);

// PROSES UPDATE (HANYA UNTUK STATUS MENUNGGU)
if (isset($_POST['update_pengaduan'])) {

    // Cek lagi statusnya (double check)
    if ($data['status'] != 'Menunggu') {
        echo "<script>alert('Pengaduan tidak bisa diubah karena sudah diproses!');window.location='riwayat.php';</script>";
        exit;
    }

    $lokasi    = mysqli_real_escape_string($conn, $_POST['lokasi']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);

    if (!empty($_FILES['foto_bukti']['name'])) {
        $nama_foto = time() . '_' . str_replace(' ', '_', $_FILES['foto_bukti']['name']);
        
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $ext = strtolower(pathinfo($nama_foto, PATHINFO_EXTENSION));
        $max_size = 2 * 1024 * 1024;
        
        if (!in_array($ext, $allowed)) {
            echo "<script>alert('Format file tidak diizinkan. Gunakan JPG, JPEG, PNG, atau GIF');window.location='detail_pengaduan.php?id=$id_pengaduan';</script>";
        } elseif ($_FILES['foto_bukti']['size'] > $max_size) {
            echo "<script>alert('Ukuran file terlalu besar. Maksimal 2MB');window.location='detail_pengaduan.php?id=$id_pengaduan';</script>";
        } else {
            if (move_uploaded_file($_FILES['foto_bukti']['tmp_name'], UPLOAD_PATH . $nama_foto)) {
                if (!empty($data['foto_bukti']) && file_exists(UPLOAD_PATH . $data['foto_bukti'])) {
                    unlink(UPLOAD_PATH . $data['foto_bukti']);
                }
                
                mysqli_query($conn, "
                    UPDATE pengaduan 
                    SET lokasi='$lokasi', deskripsi='$deskripsi', foto_bukti='$nama_foto'
                    WHERE id_pengaduan='$id_pengaduan'
                ");
                
                // LANGSUNG KE RIWAYAT
                echo "<script>alert('Pengaduan berhasil diperbarui');window.location='riwayat.php';</script>";
                exit;
            } else {
                echo "<script>alert('Gagal mengupload foto');window.location='detail_pengaduan.php?id=$id_pengaduan';</script>";
            }
        }
    } else {
        mysqli_query($conn, "
            UPDATE pengaduan 
            SET lokasi='$lokasi', deskripsi='$deskripsi'
            WHERE id_pengaduan='$id_pengaduan'
        ");
        
        // LANGSUNG KE RIWAYAT
        echo "<script>alert('Pengaduan berhasil diperbarui');window.location='riwayat.php';</script>";
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
<title>Detail Pengaduan | LaporSarana</title>

<!-- Bootstrap CSS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<!-- Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
<!-- Google Fonts -->
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<!-- CSS External -->
<link rel="stylesheet" href="../css/detail_pengaduan.css">

<!-- CSS TAMBAHAN: Memaksa tulisan LaporSarana jadi HITAM -->
<style>
    /* FORCE HITAM - Tulisan LaporSarana pasti jadi hitam */
    .navbar-brand,
    .navbar-brand:link,
    .navbar-brand:visited,
    .navbar-brand:hover,
    .navbar-brand:active,
    a.navbar-brand {
        color: #000000 !important;
        background: transparent !important;
    }
    
    /* Icon kompas tetap biru gradien */
    .navbar-brand i {
        background: linear-gradient(135deg, #3a56d4, #06b6d4);
        width: 38px;
        height: 38px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 18px;
        box-shadow: 0 5px 12px rgba(67, 97, 238, 0.3);
    }
    
    /* Hover effect */
    .navbar-brand:hover {
        color: #333333 !important;
    }
</style>

</head>
<body>

<!-- NAVBAR  -->
<div class="navbar-wrapper" id="navbarWrapper">
    <nav class="navbar navbar-expand-lg">
        <div class="container-fluid p-0">
            <a class="navbar-brand" href="../pengguna/beranda.php">
                <i class="fa-solid fa-compass"></i>
                LaporSarana
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMenu">
                <i class="fa-solid fa-bars"></i>
            </button>

            <div class="collapse navbar-collapse" id="navbarMenu">
                <ul class="navbar-nav mx-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="../pengguna/beranda.php">
                            <i class="fa-regular fa-star"></i>
                            Beranda
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../pengguna/tentang.php">
                            <i class="fa-solid fa-circle-info"></i>
                            Tentang
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../pengguna/alur.php">
                            <i class="fa-solid fa-diagram-project"></i>
                            Alur
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../pengguna/riwayat.php">
                            <i class="fa-regular fa-clock"></i>
                            Riwayat
                        </a>
                    </li>
                </ul>

                <!-- User info for mobile/desktop -->
                <div class="d-lg-flex align-items-center gap-3">
                    <div class="user-info-nav">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($nama, 0, 1)); ?>
                        </div>
                        <div class="user-details">
                            <div class="user-name"><?php echo htmlspecialchars($nama); ?></div>
                            <div class="user-email"><?php echo htmlspecialchars($email); ?></div>
                        </div>
                    </div>
                    
                    <a href="logout.php" class="btn-logout" onclick="return confirm('Apakah Anda yakin ingin logout?')">
                        <i class="fa-solid fa-sign-out"></i>
                        Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>
</div>

<!-- MAIN CONTENT -->
<div class="container">
    <div class="card">
        <h1><i class="fa-regular fa-file-lines"></i> Detail Pengaduan</h1>

        <div class="detail-row">
            <div class="detail-label"><i class="fa-regular fa-calendar"></i> Tanggal</div>
            <div class="detail-value"><?= date('d F Y', strtotime($data['tanggal'])) ?></div>
        </div>

        <div class="detail-row">
            <div class="detail-label"><i class="fa-solid fa-layer-group"></i> Kategori</div>
            <div class="detail-value"><?= $data['nama_kategori'] ? htmlspecialchars($data['nama_kategori']) : '-' ?></div>
        </div>

        <div class="detail-row">
            <div class="detail-label"><i class="fa-regular fa-flag"></i> Status</div>
            <div class="detail-value">
                <span class="status <?= strtolower($data['status']) ?>">
                    <i class="<?= $data['status'] == 'Menunggu' ? 'fa-regular fa-clock' : ($data['status'] == 'Diproses' ? 'fa-solid fa-spinner' : 'fa-regular fa-circle-check') ?>"></i>
                    <?= $data['status'] ?>
                </span>
            </div>
        </div>

        <div class="detail-row">
            <div class="detail-label"><i class="fa-solid fa-location-dot"></i> Lokasi</div>
            <div class="detail-value"><?= htmlspecialchars($data['lokasi']) ?></div>
        </div>

        <div class="detail-row">
            <div class="detail-label"><i class="fa-regular fa-file-lines"></i> Deskripsi</div>
            <div class="detail-value"><?= nl2br(htmlspecialchars($data['deskripsi'])) ?></div>
        </div>

        <?php if (!empty($data['foto_bukti']) && file_exists(__DIR__ . '/../uploads/' . $data['foto_bukti'])): ?>
        <div class="media-box">
            <p><i class="fa-regular fa-image"></i> Foto Bukti:</p>
            <img src="../uploads/<?= $data['foto_bukti'] ?>" alt="Foto Bukti">
        </div>
        <?php endif; ?>

        <?php if ($tanggapan): ?>
        <hr>
        <h3 style="margin-top: 20px;"><i class="fa-regular fa-comment"></i> Tanggapan Admin</h3>
        <div class="tanggapan-box">
            <p><?= nl2br(htmlspecialchars($tanggapan['tanggapan'])) ?></p>
            <small><i class="fa-regular fa-calendar"></i> <?= date('d F Y', strtotime($tanggapan['tanggal'])) ?></small>
        </div>
        <?php endif; ?>

        <!-- LOGIKA UTAMA: FORM EDIT HANYA UNTUK STATUS MENUNGGU -->
        <?php if ($data['status'] == 'Menunggu'): ?>
            <!-- TAMPILKAN FORM EDIT -->
            <div class="edit-form">
                <div class="info-edit">
                    <i class="fa-regular fa-pen-to-square"></i> 
                    Status laporan masih <strong>Menunggu</strong>, Anda dapat mengedit laporan ini.
                </div>
                
                <h3><i class="fa-regular fa-pen-to-square"></i> Edit Pengaduan</h3>
                
                <form method="POST" enctype="multipart/form-data" id="formEdit">
                    <div class="form-group">
                        <label><i class="fa-solid fa-location-dot"></i> Lokasi</label>
                        <input type="text" name="lokasi" class="form-control" value="<?= htmlspecialchars($data['lokasi']) ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fa-regular fa-file-lines"></i> Deskripsi</label>
                        <textarea name="deskripsi" class="form-control" required><?= htmlspecialchars($data['deskripsi']) ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fa-regular fa-image"></i> Ganti Foto Bukti (Opsional)</label>
                        <input type="file" name="foto_bukti" class="form-control" accept="image/*">
                        <small style="color: var(--gray-color); display: block; margin-top: 5px;">
                            Biarkan kosong jika tidak ingin mengubah foto. Maksimal 2MB (JPG, JPEG, PNG, GIF)
                        </small>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <!-- STATUS DIPROSES ATAU SELESAI -> TIDAK BISA EDIT -->
            <div class="info-readonly">
                <i class="fa-solid fa-lock"></i> 
                Laporan sudah <strong><?= $data['status'] ?></strong>. Pengaduan tidak dapat diedit lagi.
                <?php if ($data['status'] == 'Diproses'): ?>
                    <br><small>Laporan Anda sedang diproses oleh admin.</small>
                <?php elseif ($data['status'] == 'Selesai'): ?>
                    <br><small>Laporan Anda sudah selesai diproses. Terima kasih!</small>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- BUTTON GROUP SEJAJAR -->
        <div class="button-group">
            <?php if ($data['status'] == 'Menunggu'): ?>
                <button type="submit" name="update_pengaduan" form="formEdit" class="btn-update">
                    <i class="fa-regular fa-floppy-disk"></i> Simpan Perubahan
                </button>
            <?php endif; ?>
            <a href="riwayat.php" class="btn-back">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Riwayat
            </a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
window.addEventListener("scroll", function() {
    const nav = document.querySelector(".navbar");
    if (window.scrollY > 30) nav.classList.add("scrolled");
    else nav.classList.remove("scrolled");
});
</script>
</body>
</html>