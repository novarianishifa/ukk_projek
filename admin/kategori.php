<?php
session_start();
include '../config/koneksi.php';
require_once '../config/log.php'; 

// CEK LOGIN ADMIN //
if (!isset($_SESSION['id_admin'])) {
    header("Location: login_admin.php");
    exit;
}

// AMBIL DATA ADMIN YANG LOGIN // 
$id_admin = $_SESSION['id_admin'];
$nama_admin = $_SESSION['nama_admin'] ?? 'Admin';

// TAMBAH KATEGORI //
if(isset($_POST['tambah'])) {
    $nama = mysqli_real_escape_string($conn, $_POST['nama_kategori']);
    
    if(mysqli_query($conn, "INSERT INTO kategori (nama_kategori) VALUES ('$nama')")) {
        //  LOG AKTIVITAS //
        $aktivitas = "Menambahkan kategori baru: " . $nama;
        $log_result = tambahLog(null, $id_admin, $aktivitas);
        
        // Debug: cek apakah log berhasil
        if (!$log_result) {
            // Simpan ke session untuk notifikasi error
            $_SESSION['log_error'] = "Gagal mencatat aktivitas";
        }
    }
    
    header("Location: kategori.php?success=tambah");
    exit;
}

// EDIT KATEGORI //
if(isset($_POST['update'])) {
    $id = $_POST['id_kategori'];
    $nama = mysqli_real_escape_string($conn, $_POST['nama_kategori']);
    
    // Ambil nama kategori lama untuk log //
    $query_old = mysqli_query($conn, "SELECT nama_kategori FROM kategori WHERE id_kategori='$id'");
    $old_data = mysqli_fetch_assoc($query_old);
    $nama_lama = $old_data['nama_kategori'];
    
    if(mysqli_query($conn, "UPDATE kategori SET nama_kategori='$nama' WHERE id_kategori='$id'")) {
        //  LOG AKTIVITAS //
        $aktivitas = "Mengedit kategori: " . $nama_lama . " menjadi " . $nama;
        $log_result = tambahLog(null, $id_admin, $aktivitas);
        
        if (!$log_result) {
            $_SESSION['log_error'] = "Gagal mencatat aktivitas";
        }
    }
    
    header("Location: kategori.php?success=edit");
    exit;
}

//  HAPUS KATEGORI //
if(isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    
    // Ambil nama kategori untuk log //
    $query_old = mysqli_query($conn, "SELECT nama_kategori FROM kategori WHERE id_kategori='$id'");
    $old_data = mysqli_fetch_assoc($query_old);
    $nama_kategori = $old_data['nama_kategori'];
    
    if(mysqli_query($conn, "DELETE FROM kategori WHERE id_kategori='$id'")) {
        // LOG AKTIVITAS //
        $aktivitas = "Menghapus kategori: " . $nama_kategori;
        $log_result = tambahLog(null, $id_admin, $aktivitas);
        
        if (!$log_result) {
            $_SESSION['log_error'] = "Gagal mencatat aktivitas";
        }
    }
    
    header("Location: kategori.php?success=hapus");
    exit;
}

// AMBIL DATA KATEGORI //
$query = mysqli_query($conn, "SELECT * FROM kategori ORDER BY id_kategori DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes, viewport-fit=cover">
    <title>Data Kategori | LaporSarana</title>
    
    <!-- CSS External -->
    <link rel="stylesheet" href="../css/kategori.css">
    
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Google Fonts - Poppins -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>

<!-- Menu Toggle untuk Mobile -->
<div class="menu-toggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</div>
<div class="overlay" id="overlay" onclick="toggleSidebar()"></div>

<!-- SIDEBAR -->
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
        <a href="kategori.php" class="active">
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
        <a href="logout.php" class="logout">
            <i class="fa-solid fa-right-from-bracket"></i>
            Logout
        </a>
    </div>
</div>

<!-- CONTENT  -->
<div class="content">
    <!-- Header -->
    <div class="header">
        <div class="header-left">
            <h1>
                <i class="fa-solid fa-layer-group"></i>
                Data Kategori
            </h1>
            <p>Kelola kategori pengaduan</p>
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

    <!-- Notifikasi Sukses -->
    <?php if(isset($_GET['success'])): ?>
    <div class="notification-toast show" id="notification">
        <i class="fa-solid fa-circle-check"></i>
        <span>
            <?php 
                if($_GET['success'] == 'tambah') echo "Kategori berhasil ditambahkan!";
                elseif($_GET['success'] == 'edit') echo "Kategori berhasil diperbarui!";
                elseif($_GET['success'] == 'hapus') echo "Kategori berhasil dihapus!";
            ?>
        </span>
        <i class="fa-solid fa-xmark close" onclick="this.parentElement.classList.remove('show')"></i>
    </div>
    <?php endif; ?>

    <!-- Notifikasi Error Log -->
    <?php if(isset($_SESSION['log_error'])): ?>
    <div class="notification-toast error show" id="errorNotification" style="background: #ef4444;">
        <i class="fa-regular fa-circle-exclamation"></i>
        <span><?= $_SESSION['log_error'] ?></span>
        <i class="fa-regular fa-xmark close" onclick="this.parentElement.classList.remove('show')"></i>
    </div>
    <?php unset($_SESSION['log_error']); ?>
    <?php endif; ?>

    <!-- Content Card -->
    <div class="content-card">
        <div class="content-header">
            <h3>
                <i class="fa-solid fa-list"></i>
                Daftar Kategori
            </h3>
            <button class="btn-tambah" onclick="openModal('tambahModal')">
                <i class="fa-regular fa-plus"></i>
                Tambah Kategori Baru
            </button>
        </div>

        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th><i class="fa-regular fa-hashtag"></i> No</th>
                        <th><i class="fa-solid fa-tag"></i> Nama Kategori</th>
                        <th><i class="fa-solid fa-gear"></i> Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php $no=1; while($row=mysqli_fetch_assoc($query)) { ?>
                    <tr>
                        <td><i class="fa-regular fa-hashtag" style="color: #0061a8; opacity: 0.5;"></i> <?= $no++ ?></td>
                        <td>
                            <span class="kategori-badge">
                                <i class="fa-solid fa-tag"></i>
                                <?= htmlspecialchars($row['nama_kategori']) ?>
                            </span>
                        </td>
                        <td>
                            <button class="btn-action btn-edit" onclick="openEditModal(<?= $row['id_kategori'] ?>, '<?= htmlspecialchars($row['nama_kategori'], ENT_QUOTES) ?>')">
                                <i class="fa-regular fa-pen-to-square"></i>
                                Edit
                            </button>
                            <button class="btn-action btn-hapus" onclick="confirmDelete(<?= $row['id_kategori'] ?>)">
                                <i class="fa-regular fa-trash-can"></i>
                                Hapus
                            </button>
                        </td>
                    </tr>
                <?php } ?>

                <?php if(mysqli_num_rows($query)==0){ ?>
                    <tr>
                        <td colspan="3">
                            <div class="empty-state">
                                <i class="fa-regular fa-folder-open"></i>
                                <p>Belum ada data kategori</p>
                                <button class="btn-tambah" onclick="openModal('tambahModal')">
                                    <i class="fa-regular fa-plus"></i>
                                    Tambah Kategori Pertama
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL TAMBAH -->
<div class="modal-overlay" id="tambahModal">
    <div class="modal-content">
        <form method="POST">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fa-regular fa-plus"></i>
                    Tambah Kategori Baru
                </h5>
                <button type="button" class="btn-close" onclick="closeModal('tambahModal')">×</button>
            </div>
            <div class="modal-body">
                <input type="text" 
                       name="nama_kategori" 
                       class="form-control" 
                       placeholder="Masukkan nama kategori"
                       required
                       autofocus>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-batal" onclick="closeModal('tambahModal')">
                    <i class="fa-solid fa-xmark"></i>
                    Batal
                </button>
                <button type="submit" name="tambah" class="btn-simpan">
                    <i class="fa-regular fa-floppy-disk"></i>
                    Simpan Kategori
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL EDIT -->
<div class="modal-overlay" id="editModal">
    <div class="modal-content">
        <form method="POST" id="editForm">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fa-regular fa-pen-to-square"></i>
                    Edit Kategori
                </h5>
                <button type="button" class="btn-close" onclick="closeModal('editModal')">×</button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id_kategori" id="edit_id">
                <input type="text" 
                       name="nama_kategori" 
                       id="edit_nama"
                       class="form-control" 
                       placeholder="Masukkan nama kategori"
                       required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-batal" onclick="closeModal('editModal')">
                    <i class="fa-solid fa-xmark"></i>
                    Batal
                </button>
                <button type="submit" name="update" class="btn-simpan">
                    <i class="fa-regular fa-floppy-disk"></i>
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL KONFIRMASI HAPUS -->
<div class="confirm-dialog" id="confirmModal">
    <div class="confirm-box">
        <i class="fa-regular fa-circle-exclamation"></i>
        <h4>Konfirmasi Hapus</h4>
        <p>Yakin ingin menghapus kategori ini?</p>
        <div class="confirm-actions">
            <a href="#" class="confirm-yes" id="confirmYes">Ya, Hapus</a>
            <button class="confirm-no" onclick="closeConfirm()">Batal</button>
        </div>
    </div>
</div>

<script>
// Toggle Sidebar untuk Mobile //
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

// Fungsi untuk membuka modal //
function openModal(modalId) {
    document.getElementById(modalId).classList.add('active');
    document.body.style.overflow = 'hidden';
}

// Fungsi untuk menutup modal //
function closeModal(modalId) {
    document.getElementById(modalId).classList.remove('active');
    document.body.style.overflow = '';
}

// Fungsi untuk membuka modal edit dengan data //
function openEditModal(id, nama) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_nama').value = nama;
    openModal('editModal');
}

// Fungsi untuk konfirmasi hapus //
function confirmDelete(id) {
    const modal = document.getElementById('confirmModal');
    const confirmYes = document.getElementById('confirmYes');
    confirmYes.href = '?hapus=' + id;
    modal.classList.add('show');
    document.body.style.overflow = 'hidden';
}

// Fungsi untuk menutup konfirmasi //
function closeConfirm() {
    document.getElementById('confirmModal').classList.remove('show');
    document.body.style.overflow = '';
}

// Tutup modal jika klik di luar area modal //
window.onclick = function(event) {
    const tambahModal = document.getElementById('tambahModal');
    if (event.target == tambahModal) {
        tambahModal.classList.remove('active');
        document.body.style.overflow = '';
    }
    
    const editModal = document.getElementById('editModal');
    if (event.target == editModal) {
        editModal.classList.remove('active');
        document.body.style.overflow = '';
    }
    
    const confirmModal = document.getElementById('confirmModal');
    if (event.target == confirmModal) {
        confirmModal.classList.remove('show');
        document.body.style.overflow = '';
    }
}

// Auto hide notification after 3 seconds //
setTimeout(function() {
    const notification = document.getElementById('notification');
    if (notification) {
        notification.classList.remove('show');
    }
    const errorNotification = document.getElementById('errorNotification');
    if (errorNotification) {
        errorNotification.classList.remove('show');
    }
}, 3000);
</script>

</body>
</html>