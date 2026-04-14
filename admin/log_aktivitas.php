<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

// CEK LOGIN ADMIN //
if (!isset($_SESSION['id_admin'])) {
    header("Location: login_admin.php");
    exit;
}

// Ambil username admin yang login dari session //
$username_admin = $_SESSION['username_admin'] ?? $_SESSION['username_admin'] ?? 'Admin';

//  FILTER LOG AKTIVITAS //
$tgl_awal   = $_GET['tgl_awal']   ?? '';
$tgl_akhir  = $_GET['tgl_akhir']  ?? '';
$role_filter = $_GET['role']       ?? '';

// QUERY DASAR (ambil username dari admin, bukan nama_admin) //
$query = "
SELECT 
    log_aktivitas.*, 
    pengguna.nama AS nama_user, 
    admin.username AS nama_admin
FROM log_aktivitas
LEFT JOIN pengguna ON log_aktivitas.id_pengguna = pengguna.id_pengguna
LEFT JOIN admin ON log_aktivitas.id_admin = admin.id_admin
WHERE 1=1
";

$params = [];
$types = "";

// Filter berdasarkan tanggal //
if (!empty($tgl_awal) && !empty($tgl_akhir)) {
    $query .= " AND DATE(log_aktivitas.waktu) BETWEEN ? AND ?";
    $params[] = $tgl_awal;
    $params[] = $tgl_akhir;
    $types .= "ss";
} elseif (!empty($tgl_awal)) {
    $query .= " AND DATE(log_aktivitas.waktu) >= ?";
    $params[] = $tgl_awal;
    $types .= "s";
} elseif (!empty($tgl_akhir)) {
    $query .= " AND DATE(log_aktivitas.waktu) <= ?";
    $params[] = $tgl_akhir;
    $types .= "s";
}

// Filter berdasarkan role //
if ($role_filter == 'admin') {
    $query .= " AND log_aktivitas.id_admin IS NOT NULL";
} elseif ($role_filter == 'user') {
    $query .= " AND log_aktivitas.id_pengguna IS NOT NULL";
}

$query .= " ORDER BY log_aktivitas.waktu DESC";

// Prepare statement untuk keamanan //
$stmt = mysqli_prepare($conn, $query);

if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes, viewport-fit=cover">
    <title>Log Aktivitas | LaporSarana</title>
    
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Google Fonts - Poppins -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Custom CSS untuk halaman ini -->
    <link rel="stylesheet" href="../css/log_aktivitas.css">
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
        <a href="log_aktivitas.php" class="active">
            <i class="fa-solid fa-clock-rotate-left"></i>
            Log Aktivitas
        </a>
        <a href="logout_admin.php" class="logout">
            <i class="fa-solid fa-right-from-bracket"></i>
            Logout
        </a>
    </div>
</div>

<!-- MAIN CONTENT -->
<div class="main">
    <!-- Header Welcome -->
    <div class="header">
        <div class="header-left">
            <h1>
                <i class="fa-solid fa-clock-rotate-left"></i>
                Log Aktivitas
            </h1>
            <p>Menampilkan riwayat aktivitas Admin & User</p>
        </div>
        <div class="admin-profile">
            <div class="admin-info">
                <div class="admin-name"><?= htmlspecialchars($username_admin) ?></div>
                <div class="admin-role">Administrator</div>
            </div>
            <div class="admin-avatar">
                <i class="fa-solid fa-user"></i>
            </div>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="filter-card">
        <h5>
            <i class="fa-solid fa-sliders-h"></i>
            Filter Log Aktivitas
        </h5>
        
        <form method="get" id="filterForm">
            <div class="filter-row">
                <div class="filter-group">
                    <div class="form-label">
                        <i class="fa-regular fa-calendar"></i> Tanggal Awal
                    </div>
                    <input type="date" class="form-control" name="tgl_awal" value="<?= htmlspecialchars($tgl_awal) ?>">
                </div>
                
                <div class="filter-group">
                    <div class="form-label">
                        <i class="fa-regular fa-calendar"></i> Tanggal Akhir
                    </div>
                    <input type="date" class="form-control" name="tgl_akhir" value="<?= htmlspecialchars($tgl_akhir) ?>">
                </div>
                
                <div class="filter-group">
                    <div class="form-label">
                        <i class="fa-solid fa-user-tag"></i> Role Pengguna
                    </div>
                    <select class="form-select" name="role">
                        <option value="">Semua Role</option>
                        <option value="admin" <?= $role_filter == 'admin' ? 'selected' : '' ?>>👑 Admin</option>
                        <option value="user" <?= $role_filter == 'user' ? 'selected' : '' ?>>👤 User</option>
                    </select>
                </div>
                
                <div class="filter-actions">
                    <button class="btn-filter" type="submit">
                        <i class="fa-solid fa-magnifying-glass"></i> Terapkan
                    </button>
                    <a href="log_aktivitas.php" class="btn-reset">
                        <i class="fa-solid fa-rotate-right"></i> Reset
                    </a>
                </div>
            </div>
        </form>

        <!-- Active Filters Display -->
        <?php if (!empty($tgl_awal) || !empty($tgl_akhir) || !empty($role_filter)): ?>
        <div class="active-filters">
            <span class="filter-label">
                <i class="fa-solid fa-filter"></i> Filter aktif:
            </span>
            
            <?php if (!empty($tgl_awal)): ?>
                <span class="filter-badge">
                    <i class="fa-regular fa-calendar"></i>
                    Dari: <?= date('d/m/Y', strtotime($tgl_awal)) ?>
                    <a href="?tgl_akhir=<?= $tgl_akhir ?>&role=<?= $role_filter ?>">
                        <i class="fa-solid fa-times"></i>
                    </a>
                </span>
            <?php endif; ?>
            
            <?php if (!empty($tgl_akhir)): ?>
                <span class="filter-badge">
                    <i class="fa-regular fa-calendar"></i>
                    Sampai: <?= date('d/m/Y', strtotime($tgl_akhir)) ?>
                    <a href="?tgl_awal=<?= $tgl_awal ?>&role=<?= $role_filter ?>">
                        <i class="fa-solid fa-times"></i>
                    </a>
                </span>
            <?php endif; ?>
            
            <?php if (!empty($role_filter)): ?>
                <span class="filter-badge">
                    <i class="fa-solid fa-user-tag"></i>
                    Role: <?= $role_filter == 'admin' ? 'Admin' : 'User' ?>
                    <a href="?tgl_awal=<?= $tgl_awal ?>&tgl_akhir=<?= $tgl_akhir ?>">
                        <i class="fa-solid fa-times"></i>
                    </a>
                </span>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Table Section Log Aktivitas -->
    <div class="table-section">
        <div class="table-header">
            <h3>
                <i class="fa-solid fa-history"></i>
                Riwayat Aktivitas
            </h3>
            <div class="table-info">
                <i class="fa-solid fa-database"></i>
                Total: <?= mysqli_num_rows($result) ?> data
                <?php if (!empty($tgl_awal) || !empty($tgl_akhir) || !empty($role_filter)): ?>
                    <span style="color: #0061a8;">
                        <i class="fa-solid fa-filter"></i> (Terfilter)
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th style="width: 60px;">No</th>
                        <th>Nama</th>
                        <th style="width: 110px;">Role</th>
                        <th>Aktivitas</th>
                        <th style="width: 180px;">Waktu</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1;
                    $hasData = false;
                    while($row = mysqli_fetch_assoc($result)) : 
                        $hasData = true;
                        if (!empty($row['id_admin'])) {
                            $nama  = $row['nama_admin'] ?? '-';
                            $role  = "Admin";
                            $badge_class = "role-admin";
                            $icon = "fa-user-tie";
                        } else {
                            $nama  = $row['nama_user'] ?? '-';
                            $role  = "User";
                            $badge_class = "role-user";
                            $icon = "fa-users";
                        }
                    ?>
                    <tr>
                        <td style="text-align: center; font-weight: 500;"><?= $no++; ?></td>
                        <td>
                            <div class="nama-cell">
                                <i class="fas <?= $icon ?>"></i>
                                <span><?= htmlspecialchars($nama) ?></span>
                            </div>
                        </td>
                        <td>
                            <span class="role-badge <?= $badge_class ?>">
                                <i class="fas <?= $icon == 'fa-user-tie' ? 'fa-crown' : 'fa-user' ?>"></i>
                                <?= $role ?>
                            </span>
                        </td>
                        <td>
                            <div class="aktivitas-text">
                                <i class="fa-regular fa-message" style="color: #0061a8; margin-right: 8px;"></i>
                                <?= htmlspecialchars($row['aktivitas']); ?>
                            </div>
                        </td>
                        <td>
                            <span class="waktu-chip">
                                <i class="fa-regular fa-clock"></i>
                                <?= $row['waktu']; ?>
                            </span>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    
                    <?php if (!$hasData): ?>
                    <tr>
                        <td colspan="5">
                            <div class="empty-state">
                                <i class="fa-regular fa-inbox"></i>
                                <p>Belum ada aktivitas yang tercatat</p>
                                <?php if (!empty($tgl_awal) || !empty($tgl_akhir) || !empty($role_filter)): ?>
                                    <small style="color: #94a3b8; margin-top: 10px; display: block;">
                                        <i class="fa-solid fa-filter"></i> 
                                        Tidak ada data dengan filter yang dipilih. 
                                        <a href="log_aktivitas.php" style="color: #0061a8;">Reset filter</a>
                                    </small>
                                <?php else: ?>
                                    <small style="color: #94a3b8;">Aktivitas admin dan user akan muncul di sini</small>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Footer -->
        <div class="info-footer">
            <div class="chat-bubble">
                <i class="fa-regular fa-comment-dots"></i>
                Chat · Layanan Aktif
            </div>
            <div class="timestamp-footer">
                <i class="fa-regular fa-calendar"></i>
                <?= date('H:i') ?> &nbsp;|&nbsp; <?= date('d/m/Y') ?>
            </div>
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

// Tutup sidebar saat klik link di dalamnya (mobile) //
document.querySelectorAll('.sidebar-menu a').forEach(link => {
    link.addEventListener('click', function() {
        if (window.innerWidth <= 768) {
            toggleSidebar();
        }
    });
});

// Validasi tanggal //
document.getElementById('filterForm').addEventListener('submit', function(e) {
    const tglAwal = document.querySelector('input[name="tgl_awal"]').value;
    const tglAkhir = document.querySelector('input[name="tgl_akhir"]').value;
    
    if (tglAwal && tglAkhir && tglAwal > tglAkhir) {
        e.preventDefault();
        alert('Tanggal awal tidak boleh lebih besar dari tanggal akhir!');
    }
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