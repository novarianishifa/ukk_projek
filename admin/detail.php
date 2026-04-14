<?php
session_start();
include '../config/koneksi.php';

// CEK LOGIN ADMIN //
if (!isset($_SESSION['id_admin'])) {
    header("Location: login_admin.php");
    exit;
}

// AMBIL ID PENGADUAN DARI URL //
$id_pengaduan = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id_pengaduan == 0) {
    header("Location: data_pengaduan.php");
    exit;
}

// AMBIL DATA PENGADUAN LENGKAP //
$query = mysqli_query($conn, "
    SELECT p.*, 
           pg.nama as nama_pengguna,
           pg.id_pengguna,
           k.nama_kategori
    FROM pengaduan p
    LEFT JOIN pengguna pg ON p.id_pengguna = pg.id_pengguna
    LEFT JOIN kategori k ON p.id_kategori = k.id_kategori
    WHERE p.id_pengaduan = '$id_pengaduan'
");

if (mysqli_num_rows($query) == 0) {
    header("Location: data_pengaduan.php");
    exit;
}

$data = mysqli_fetch_assoc($query);

// PROSES SIMPAN PERUBAHAN (STATUS + TANGGAPAN SEKALIGUS) + KIRIM NOTIFIKASI //
if (isset($_POST['simpan_perubahan'])) {
    $status_baru = mysqli_real_escape_string($conn, $_POST['status']);
    $tanggapan = mysqli_real_escape_string($conn, $_POST['tanggapan']);
    $id_admin = $_SESSION['id_admin'];
    $id_pengguna = $data['id_pengguna'];
    $nama_admin = $_SESSION['nama_admin'];
    $tanggal = date('Y-m-d');
    
    // AMBIL STATUS LAMA //
    $status_lama = $data['status'];
    
    // UPDATE STATUS PENGADUAN //
    $update = "UPDATE pengaduan SET 
               status = '$status_baru'
               WHERE id_pengaduan = '$id_pengaduan'";
    $berhasil_update = mysqli_query($conn, $update);
    
    // TAMBAH TANGGAPAN JIKA ADA //
    $berhasil_tanggapan = true;
    $id_tanggapan = null;
    if (!empty($tanggapan)) {
        $insert = "INSERT INTO tanggapan (id_pengaduan, id_admin, tanggapan, tanggal) 
                   VALUES ('$id_pengaduan', '$id_admin', '$tanggapan', '$tanggal')";
        $berhasil_tanggapan = mysqli_query($conn, $insert);
        $id_tanggapan = mysqli_insert_id($conn);
    }
    
    if ($berhasil_update && $berhasil_tanggapan) {
        // KIRIM NOTIFIKASI KE USER //
        $judul = "";
        $pesan = "";
        $jenis = "info";
        $deskripsi_singkat = substr($data['deskripsi'], 0, 50) . '...';
        
        // CEK APAKAH STATUS BERUBAH //
        if ($status_lama != $status_baru) {
            switch ($status_baru) {
                case 'Diproses':
                    $judul = "✅ Pengaduan Diproses";
                    $pesan = "Pengaduan Anda \"$deskripsi_singkat\" sedang diproses oleh admin. Admin akan segera menindaklanjuti laporan Anda.";
                    $jenis = "warning";
                    break;
                    
                case 'Selesai':
                    $judul = "🎉 Pengaduan Selesai";
                    $pesan = "Pengaduan Anda \"$deskripsi_singkat\" telah selesai diproses. Terima kasih telah melapor!";
                    $jenis = "success";
                    break;
                    
                case 'Menunggu':
                    $judul = "⏳ Status Pengaduan Berubah";
                    $pesan = "Status pengaduan Anda \"$deskripsi_singkat\" dikembalikan ke Menunggu.";
                    $jenis = "info";
                    break;
            }
            
            // SIMPAN NOTIFIKASI STATUS KE DATABASE // 
            if (!empty($judul)) {
                mysqli_query($conn, 
                    "INSERT INTO notifikasi (id_pengguna, id_pengaduan, judul, pesan, jenis, created_at) 
                     VALUES ('$id_pengguna', '$id_pengaduan', '$judul', '$pesan', '$jenis', NOW())"
                );
            }
        }
        
        // KIRIM NOTIFIKASI UNTUK TANGGAPAN BARU //
        if (!empty($tanggapan)) {
            $judul_tanggapan = "💬 Tanggapan Baru dari Admin";
            $pesan_tanggapan = "Admin memberikan tanggapan pada pengaduan Anda \"$deskripsi_singkat\": \"" . substr($tanggapan, 0, 100) . "...\"";
            
            mysqli_query($conn, 
                "INSERT INTO notifikasi (id_pengguna, id_pengaduan, judul, pesan, jenis, created_at) 
                 VALUES ('$id_pengguna', '$id_pengaduan', '$judul_tanggapan', '$pesan_tanggapan', 'info', NOW())"
            );
        }
        
        // CATAT AKTIVITAS ADMIN //
        $aktivitas = "Mengupdate pengaduan #$id_pengaduan (Status: $status_baru" . (!empty($tanggapan) ? " + Menambahkan tanggapan" : "") . ")";
        mysqli_query($conn, "INSERT INTO log_aktivitas (id_admin, aktivitas, waktu) 
        VALUES ('$id_admin', '$aktivitas', NOW())");
        
        $success = "Perubahan berhasil disimpan! Notifikasi telah dikirim ke siswa.";
        
        // REFRESH DATA //
        $query = mysqli_query($conn, "
            SELECT p.*, 
                   pg.nama as nama_pengguna,
                   pg.id_pengguna,
                   k.nama_kategori
            FROM pengaduan p
            LEFT JOIN pengguna pg ON p.id_pengguna = pg.id_pengguna
            LEFT JOIN kategori k ON p.id_kategori = k.id_kategori
            WHERE p.id_pengaduan = '$id_pengaduan'
        ");
        $data = mysqli_fetch_assoc($query);
    } else {
        $error = "Gagal menyimpan perubahan: " . mysqli_error($conn);
    }
}

// PROSES HAPUS PENGADUAN //
if (isset($_POST['hapus_pengaduan'])) {
    $id_admin = $_SESSION['id_admin'];
    $id_pengguna = $data['id_pengguna'];
    
    // KIRIM NOTIFIKASI SEBELUM HAPUS //
    $judul = "🗑️ Pengaduan Dihapus";
    $deskripsi_singkat = substr($data['deskripsi'], 0, 50) . '...';
    $pesan = "Pengaduan Anda \"$deskripsi_singkat\" telah dihapus oleh admin.";
    
    mysqli_query($conn, 
        "INSERT INTO notifikasi (id_pengguna, id_pengaduan, judul, pesan, jenis, created_at) 
         VALUES ('$id_pengguna', '$id_pengaduan', '$judul', '$pesan', 'danger', NOW())"
    );
    
    // HAPUS SEMUA TANGGAPAN TERKAIT //
    mysqli_query($conn, "DELETE FROM tanggapan WHERE id_pengaduan = '$id_pengaduan'");
    
    // HAPUS FILE FOTO JIKA ADA - PERBAIKAN PATH //
    if (!empty($data['foto_bukti']) && file_exists('../uploads/' . $data['foto_bukti'])) {
        unlink('../uploads/' . $data['foto_bukti']);
    }
    
    // CATAT AKTIVITAS SEBELUM HAPUS //
    $aktivitas = "Menghapus pengaduan #$id_pengaduan beserta tanggapannya";
    mysqli_query($conn, "INSERT INTO log_aktivitas (id_admin, aktivitas, waktu) 
                        VALUES ('$id_admin', '$aktivitas', NOW())");
    
    // HAPUS PENGADUAN //
    mysqli_query($conn, "DELETE FROM pengaduan WHERE id_pengaduan = '$id_pengaduan'");
    
    header("Location: data_pengaduan.php?success=hapus");
    exit;
}

// AMBIL DAFTAR TANGGAPAN //
$query_tanggapan = mysqli_query($conn, "
    SELECT t.*, a.username 
    FROM tanggapan t
    LEFT JOIN admin a ON t.id_admin = a.id_admin
    WHERE t.id_pengaduan = '$id_pengaduan'
    ORDER BY t.tanggal DESC, t.id_tanggapan DESC
");

$tanggapan_list = [];
if ($query_tanggapan && mysqli_num_rows($query_tanggapan) > 0) {
    while ($row = mysqli_fetch_assoc($query_tanggapan)) {
        $tanggapan_list[] = $row;
    }
}

// FORMAT TANGGAL //
$tanggal_buat = date('d F Y', strtotime($data['tanggal']));

// TENTUKAN BADGE STATUS //
$badge_class = '';
$badge_icon = '';
switch ($data['status']) {
    case 'Menunggu':
        $badge_class = 'badge-warning';
        $badge_icon = 'fa-clock';
        break;
    case 'Diproses':
        $badge_class = 'badge-primary';
        $badge_icon = 'fa-spinner fa-spin';
        break;
    case 'Selesai':
        $badge_class = 'badge-success';
        $badge_icon = 'fa-circle-check';
        break;
    default:
        $badge_class = 'badge-secondary';
        $badge_icon = 'fa-question';
}

// CEK APAKAH FOTO ADA - PERBAIKAN PATH //
$foto_bukti = $data['foto_bukti'] ?? '';
$foto_exists = !empty($foto_bukti) && file_exists('../uploads/' . $foto_bukti);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes, viewport-fit=cover">
    <title>Detail Pengaduan #<?= $id_pengaduan ?> | LaporSarana</title>
    
    <!-- CSS External -->
    <link rel="stylesheet" href="../css/detail.css">
    
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Google Fonts - Poppins -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Lightbox untuk tampilan foto -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.4/css/lightbox.min.css" rel="stylesheet">
</head>
<body>

<!-- Menu toggle untuk mobile -->
<div class="menu-toggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</div>
<div class="overlay" id="overlay" onclick="toggleSidebar()"></div>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <h2><i class="fa-regular fa-message"></i> LaporSarana</h2>
        <p>
            <i class="fa-solid fa-crown"></i>
            Admin Panel
            <i class="fa-solid fa-crown"></i>
        </p>
    </div>

    <div class="sidebar-menu">
        <a href="dashboard.php">
            <i class="fa-solid fa-gauge"></i>
            Dashboard
        </a>
        <a href="kategori.php">
            <i class="fa-solid fa-layer-group"></i>
            Data Kategori
        </a>
        <a href="data_pengaduan.php">
            <i class="fa-solid fa-file-lines"></i>
            Data Pengaduan
        </a>
        <a href="laporan_admin.php">
            <i class="fa-solid fa-chart-line"></i>
            Laporan
        </a>
        <a href="data_pengguna.php">
            <i class="fa-solid fa-users"></i>
            Kelola User
        </a>
        <a href="log_aktivitas.php">
            <i class="fa-solid fa-clock-rotate-left"></i>
            Log Aktivitas
        </a>
        <a href="logout_admin.php" class="logout">
            <i class="fa-solid fa-right-from-bracket"></i>
            Logout
        </a>
    </div>
</div>

<!-- CONTENT -->
<div class="content">
    <!-- Header -->
    <div class="header">
        <div class="header-left">
            <h1>
                <i class="fa-regular fa-file-lines"></i>
                Detail Pengaduan
            </h1>
            <p><i class="fa-solid fa-hashtag"></i> Informasi lengkap pengaduan #<?= $id_pengaduan ?></p>
        </div>
        <div class="admin-profile">
            <div class="admin-info">
                <div class="admin-name"><?= $_SESSION['nama_admin'] ?? 'Admin' ?></div>
                <div class="admin-role">Administrator</div>
            </div>
            <div class="admin-avatar">
                <i class="fa-regular fa-user"></i>
            </div>
        </div>
    </div>

    <!-- Breadcrumb -->
    <div class="breadcrumb">
        <a href="dashboard.php"><i class="fa-solid fa-gauge"></i> Dashboard</a>
        <i class="fa-solid fa-chevron-right"></i>
        <a href="data_pengaduan.php"><i class="fa-solid fa-file-lines"></i> Data Pengaduan</a>
        <i class="fa-solid fa-chevron-right"></i>
        <span><i class="fa-regular fa-eye"></i> Detail #<?= $id_pengaduan ?></span>
    </div>

    <!-- Notifikasi -->
    <?php if (isset($success)): ?>
        <div class="alert alert-success">
            <i class="fa-solid fa-circle-check"></i>
            <?= $success ?>
        </div>
    <?php endif; ?>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger">
            <i class="fa-regular fa-circle-exclamation"></i>
            <?= $error ?>
        </div>
    <?php endif; ?>

    <!-- Detail card -->
    <div class="detail-card">
        <div class="detail-header">
            <div class="detail-title">
                <h3><i class="fa-regular fa-file-lines"></i> Pengaduan #<?= $id_pengaduan ?></h3>
                <span class="badge <?= $badge_class ?>">
                    <i class="fa-solid <?= $badge_icon ?>"></i>
                    <?= $data['status'] ?>
                </span>
            </div>
            <a href="data_pengaduan.php" class="btn-kembali">
                <i class="fa-solid fa-arrow-left"></i>
                Kembali
            </a>
        </div>

        <!-- Info grid -->
        <div class="info-grid">
            <div class="info-item">
                <div class="info-label">
                    <i class="fa-regular fa-user"></i>
                    Nama Pengguna
                </div>
                <div class="info-value">
                    <i class="fa-regular fa-user me-1"></i>
                    <?= htmlspecialchars($data['nama_pengguna'] ?? $data['nama'] ?? '-') ?>
                </div>
            </div>
            <div class="info-item">
                <div class="info-label">
                    <i class="fa-solid fa-layer-group"></i>
                    Kategori
                </div>
                <div class="info-value">
                    <i class="fa-solid fa-tag me-1"></i>
                    <?= htmlspecialchars($data['nama_kategori'] ?? '-') ?>
                </div>
            </div>
            <div class="info-item">
                <div class="info-label">
                    <i class="fa-regular fa-calendar"></i>
                    Tanggal
                </div>
                <div class="info-value">
                    <i class="fa-regular fa-calendar-check me-1"></i>
                    <?= $tanggal_buat ?>
                </div>
            </div>
            <div class="info-item">
                <div class="info-label">
                    <i class="fa-solid fa-location-dot"></i>
                    Lokasi
                </div>
                <div class="info-value">
                    <i class="fa-solid fa-map-pin me-1"></i>
                    <?= htmlspecialchars($data['lokasi'] ?? '-') ?>
                </div>
            </div>
        </div>

        <!-- Deskripsi -->
        <div class="deskripsi-box">
            <h4>
                <i class="fa-solid fa-align-left"></i>
                Deskripsi Pengaduan
            </h4>
            <div class="deskripsi-text">
                <i class="fa-solid fa-quote-left me-2" style="color: #0061a8; opacity: 0.5;"></i>
                <?= nl2br(htmlspecialchars($data['deskripsi'] ?? '-')) ?>
            </div>
        </div>

        <!-- FOTO BUKTI - PERBAIKAN PATH -->
        <div class="foto-box">
            <h4>
                <i class="fa-regular fa-image"></i>
                Foto Bukti
            </h4>
            
            <?php if (!empty($data['foto_bukti']) && file_exists('../uploads/' . $data['foto_bukti'])): ?>
                <div class="foto-grid">
                    <?php
                    $fotos = explode(',', $data['foto_bukti']);
                    foreach ($fotos as $foto):
                        $foto = trim($foto);
                        if (empty($foto)) continue;
                        $foto_url = '../uploads/' . $foto;
                    ?>
                    <div class="foto-item">
                        <a href="<?= $foto_url ?>" data-lightbox="pengaduan" data-title="Foto Bukti Pengaduan #<?= $id_pengaduan ?>">
                            <div class="foto-preview">
                                <img src="<?= $foto_url ?>" 
                                     alt="Foto Bukti" 
                                     onerror="this.src='../assets/img/no-image.png'; this.onerror=null;">
                            </div>
                        </a>
                        <div class="foto-info">
                            <div class="foto-nama">
                                <i class="fa-regular fa-image me-1" style="color: #0061a8;"></i>
                                <?= htmlspecialchars(basename($foto)) ?>
                            </div>
                            <div class="foto-actions">
                                <a href="<?= $foto_url ?>" data-lightbox="pengaduan" class="btn-foto btn-zoom">
                                    <i class="fa-solid fa-magnifying-glass-plus"></i>
                                    Zoom
                                </a>
                                <a href="<?= $foto_url ?>" download class="btn-foto btn-download">
                                    <i class="fa-solid fa-download"></i>
                                    Download
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="no-foto">
                    <i class="fa-regular fa-image-slash"></i>
                    <p><i class="fa-regular fa-face-frown"></i> Tidak ada foto bukti untuk pengaduan ini</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Tanggapan -->
        <div class="tanggapan-box">
            <h4>
                <i class="fa-regular fa-comments"></i>
                Riwayat Tanggapan (<?= count($tanggapan_list) ?>)
            </h4>

            <div class="tanggapan-list">
                <?php if (!empty($tanggapan_list)): ?>
                    <?php foreach ($tanggapan_list as $t): ?>
                        <div class="tanggapan-item">
                            <div class="tanggapan-avatar">
                                <i class="fa-solid fa-user-tie"></i>
                            </div>
                            <div class="tanggapan-content">
                                <div class="tanggapan-header">
                                    <span class="tanggapan-author">
                                        <i class="fa-solid fa-user"></i>
                                        <?= htmlspecialchars($t['nama_admin'] ?? 'Admin') ?>
                                    </span>
                                    <span class="tanggapan-date">
                                        <i class="fa-solid fa-calendar"></i>
                                        <?= date('d M Y', strtotime($t['tanggal'])) ?>
                                    </span>
                                </div>
                                <div class="tanggapan-text">
                                    <i class="fa-solid fa-comment-dots me-1" style="color: #0061a8;"></i>
                                    <?= nl2br(htmlspecialchars($t['tanggapan'])) ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="tanggapan-empty">
                        <i class="fa-regular fa-comment-slash"></i>
                        <p><i class="fa-regular fa-face-frown"></i> Belum ada tanggapan untuk pengaduan ini</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- FORM SIMPAN PERUBAHAN -->
        <div class="simpan-box">
            <h4>
                <i class="fa-regular fa-pen-to-square"></i>
                Kelola Pengaduan
            </h4>
            
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">
                        <i class="fa-regular fa-flag"></i>
                        Ubah Status
                    </label>
                    <select name="status" class="form-select" required>
                        <option value="Menunggu" <?= $data['status'] == 'Menunggu' ? 'selected' : '' ?>>⏳ Menunggu</option>
                        <option value="Diproses" <?= $data['status'] == 'Diproses' ? 'selected' : '' ?>>🔄 Diproses</option>
                        <option value="Selesai" <?= $data['status'] == 'Selesai' ? 'selected' : '' ?>>✅ Selesai</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">
                        <i class="fa-solid fa-pen"></i>
                        Tambah Tanggapan (opsional)
                    </label>
                    <textarea name="tanggapan" class="form-control" placeholder="Tulis tanggapan Anda di sini... (kosongkan jika tidak perlu)"><?= isset($_POST['tanggapan']) ? htmlspecialchars($_POST['tanggapan']) : '' ?></textarea>
                    <small style="color: #64748b; font-size: 11px; margin-top: 5px; display: block;">
                        <i class="fa-solid fa-info-circle"></i> Tanggapan akan otomatis tersimpan dengan perubahan status
                    </small>
                </div>
                
                <div class="info-notifikasi">
                    <i class="fa-regular fa-bell"></i>
                    <div>
                        <p><strong>Notifikasi akan dikirim ke siswa</strong></p>
                        <small>Siswa akan mendapat notifikasi setiap ada perubahan status atau tanggapan baru</small>
                    </div>
                </div>
                
                <div class="button-group">
                    <button type="submit" name="simpan_perubahan" class="btn-simpan">
                        <i class="fa-regular fa-floppy-disk"></i>
                        Simpan Perubahan
                    </button>
                    <button type="button" class="btn-danger" onclick="openModal('confirmModal')">
                        <i class="fa-regular fa-trash-can"></i>
                        Hapus Pengaduan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal konfirmasi hapus -->
<div class="modal-overlay" id="confirmModal">
    <div class="modal-content">
        <div class="modal-icon">
            <i class="fa-solid fa-circle-exclamation"></i>
        </div>
        <h4>Hapus Pengaduan?</h4>
        <p><i class="fa-solid fa-triangle-exclamation me-1"></i> Data yang dihapus tidak dapat dikembalikan!</p>
        <div class="modal-actions">
            <form method="POST" id="formHapus">
                <input type="hidden" name="hapus_pengaduan" value="1">
                <button type="submit" class="btn-modal-yes">
                    <i class="fa-regular fa-trash-can"></i>
                    Ya, Hapus
                </button>
            </form>
            <button class="btn-modal-no" onclick="closeModal('confirmModal')">
                <i class="fa-hapus fa-xmark"></i>
                Batal
            </button>
        </div>
    </div>
</div>

<!-- Lightbox JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.4/js/lightbox.min.js"></script>

<script>
// Toggle sidebar untuk mobile //
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('overlay');
    
    sidebar.classList.toggle('active');
    overlay.classList.toggle('active');
    
    if (sidebar.classList.contains('active')) {
        document.body.style.overflow = 'hidden';
    } else {
        document.body.style.overflow = '';
    }
}

// Tutup sidebar saat klik link di dalamnya (mobile) //
document.querySelectorAll('.sidebar-menu a').forEach(link => {
    link.addEventListener('click', function() {
        if (window.innerWidth <= 768) {
            toggleSidebar();
        }
    });
});

// Tutup sidebar saat resize ke ukuran desktop // 
window.addEventListener('resize', function() {
    if (window.innerWidth > 768) {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('overlay');
        sidebar.classList.remove('active');
        overlay.classList.remove('active');
        document.body.style.overflow = '';
    }
});

// Fungsi modal //
function openModal(id) {
    document.getElementById(id).classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeModal(id) {
    document.getElementById(id).classList.remove('active');
    document.body.style.overflow = '';
}

// Auto-hide alert setelah 5 detik //
setTimeout(() => {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        alert.style.transition = 'opacity 0.5s ease';
        alert.style.opacity = '0';
        setTimeout(() => alert.remove(), 500);
    });
}, 5000);

// Konfigurasi Lightbox //
lightbox.option({
    'resizeDuration': 200,
    'wrapAround': true,
    'albumLabel': 'Foto %1 dari %2',
    'fadeDuration': 300,
    'imageFadeDuration': 300
});

// Tutup modal jika klik di luar //
window.onclick = function(event) {
    if (event.target.classList.contains('modal-overlay')) {
        event.target.classList.remove('active');
        document.body.style.overflow = '';
    }
}
</script>

</body>
</html>