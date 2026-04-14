<?php
session_start();
include '../config/koneksi.php';

// CEK LOGIN ADMIN //
if (!isset($_SESSION['id_admin'])) {
    header("Location: login_admin.php");
    exit;
}

// HITUNG DATA //
$total_pengaduan = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) AS total FROM pengaduan")
)['total'];

$menunggu = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) AS total FROM pengaduan WHERE status='Menunggu'")
)['total'];

$diproses = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) AS total FROM pengaduan WHERE status='Diproses'")
)['total'];

$selesai = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) AS total FROM pengaduan WHERE status='Selesai'")
)['total'];

// DATA TERBARU //
$data = mysqli_query($conn, "
    SELECT p.*, k.nama_kategori
    FROM pengaduan p
    LEFT JOIN kategori k ON p.id_kategori = k.id_kategori
    ORDER BY p.tanggal DESC
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes, viewport-fit=cover">
    <title>Dashboard Admin | LaporSarana</title>
    
    <!-- CSS External -->
    <link rel="stylesheet" href="../css/dashboard.css">
    
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Google Fonts - Poppins -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>

<!-- Menu Toggle Untuk Mobile -->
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
        <a href="dashboard.php" class="active">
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
        <a href="logout.php" class="logout">
            <i class="fa-solid fa-right-from-bracket"></i>
            Logout
        </a>
    </div>
</div>

<!-- MAIN CONTENT -->
<div class="main">
    <!-- Header -->
    <div class="header">
        <div class="header-left">
            <h1>
                <i class="fa-solid fa-gauge"></i>
                Dashboard
            </h1>
            <p>Selamat datang, <?= $_SESSION['nama_admin'] ?? 'Administrator' ?></p>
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

    <!-- Stats Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fa-regular fa-file-lines"></i>
            </div>
            <div class="stat-info">
                <h3>Total Pengaduan</h3>
                <p><?= number_format($total_pengaduan, 0, ',', '.') ?></p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fa-regular fa-clock"></i>
            </div>
            <div class="stat-info">
                <h3>Menunggu</h3>
                <p><?= number_format($menunggu, 0, ',', '.') ?></p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fa-solid fa-spinner"></i>
            </div>
            <div class="stat-info">
                <h3>Diproses</h3>
                <p><?= number_format($diproses, 0, ',', '.') ?></p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fa-regular fa-circle-check"></i>
            </div>
            <div class="stat-info">
                <h3>Selesai</h3>
                <p><?= number_format($selesai, 0, ',', '.') ?></p>
            </div>
        </div>
    </div>

    <!-- Table Section -->
    <div class="table-section">
        <div class="table-header">
            <h3>
                <i class="fa-solid fa-clipboard-list"></i>
                Data Pengaduan Terbaru
            </h3>
            <a href="data_pengaduan.php" class="view-all">
                Lihat Semua
                <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Siswa</th>
                        <th>Kategori</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($data) > 0): ?>
                        <?php $no = 1; ?>
                        <?php while ($row = mysqli_fetch_assoc($data)): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= htmlspecialchars($row['nama']) ?></td>
                                <td><?= htmlspecialchars($row['nama_kategori'] ?? 'Tidak ada kategori') ?></td>
                                <td><?= date('d/m/Y', strtotime($row['tanggal'])) ?></td>
                                <td>
                                    <span class="status-badge status-<?= strtolower($row['status']) ?>">
                                        <?php 
                                        $icon = '';
                                        switch(strtolower($row['status'])) {
                                            case 'menunggu':
                                                $icon = 'fa-solid fa-clock';
                                                break;
                                            case 'diproses':
                                                $icon = 'fa-solid fa-spinner';
                                                break;
                                            case 'selesai':
                                                $icon = 'fa-solid fa-circle-check';
                                                break;
                                        }
                                        ?>
                                        <i class="<?= $icon ?>"></i>
                                        <?= $row['status'] ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="detail.php?id=<?= $row['id_pengaduan'] ?>" class="btn-detail">
                                        <i class="fa-regular fa-eye"></i>
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 30px; color: #64748b;">
                                <i class="fa-regular fa-inbox fa-2x mb-2" style="display: block; margin-bottom: 10px;"></i>
                                <p>Belum ada data pengaduan</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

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
</script>

</body>
</html>