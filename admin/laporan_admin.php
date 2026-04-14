<?php
session_start();
include '../config/koneksi.php';
require_once '../config/log.php'; // 🔥 WAJIB untuk log

// CEK LOGIN ADMIN //
if (!isset($_SESSION['id_admin'])) {
    header("Location: login_admin.php");
    exit;
}

// Ambil data admin yang login //
$id_admin = $_SESSION['id_admin'];
$nama_admin = $_SESSION['nama_admin'] ?? 'Admin';

//  FILTER //
$tgl_awal  = $_GET['tgl_awal']  ?? '';
$tgl_akhir = $_GET['tgl_akhir'] ?? '';
$status    = $_GET['status']    ?? '';

// QUERY //
$sql = "SELECT p.*, k.nama_kategori,
        (SELECT t.tanggapan 
         FROM tanggapan t 
         WHERE t.id_pengaduan = p.id_pengaduan 
         ORDER BY t.tanggal DESC LIMIT 1) AS tanggapan_terakhir
        FROM pengaduan p
        LEFT JOIN kategori k ON p.id_kategori = k.id_kategori
        WHERE 1=1";

$params = [];
$types = "";

// Filter berdasarkan tanggal //
if (!empty($tgl_awal) && !empty($tgl_akhir)) {
    $sql .= " AND DATE(p.tanggal) BETWEEN ? AND ?";
    $params[] = $tgl_awal;
    $params[] = $tgl_akhir;
    $types .= "ss";
} elseif (!empty($tgl_awal)) {
    $sql .= " AND DATE(p.tanggal) >= ?";
    $params[] = $tgl_awal;
    $types .= "s";
} elseif (!empty($tgl_akhir)) {
    $sql .= " AND DATE(p.tanggal) <= ?";
    $params[] = $tgl_akhir;
    $types .= "s";
}

// Filter berdasarkan status //
if (!empty($status)) {
    $sql .= " AND p.status = ?";
    $params[] = $status;
    $types .= "s";
}

$sql .= " ORDER BY p.tanggal DESC";

// Prepare statement untuk keamanan //
$stmt = mysqli_prepare($conn, $sql);

if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
$query = mysqli_stmt_get_result($stmt);

//  EXPORT (HANYA SESUAI FILTER) //
if (isset($_GET['export'])) {
    //  LOG AKTIVITAS EXPORT //
    $filter_text = "";
    if (!empty($tgl_awal) || !empty($tgl_akhir) || !empty($status)) {
        $filter_parts = [];
        if (!empty($tgl_awal)) $filter_parts[] = "tgl_awal=" . date('d-m-Y', strtotime($tgl_awal));
        if (!empty($tgl_akhir)) $filter_parts[] = "tgl_akhir=" . date('d-m-Y', strtotime($tgl_akhir));
        if (!empty($status)) $filter_parts[] = "status=$status";
        $filter_text = " (" . implode(", ", $filter_parts) . ")";
    }
    
    $export_type = ($_GET['export'] == 'excel') ? 'Excel' : 'Word';
    $aktivitas = "Meng-export laporan pengaduan ke $export_type" . ($filter_text ?: " (semua data)");
    tambahLog(null, $id_admin, $aktivitas);
    
    if ($_GET['export'] == 'excel') {
        header("Content-Type: application/vnd.ms-excel");
        header("Content-Disposition: attachment; filename=laporan_pengaduan_filter.xls");
    } elseif ($_GET['export'] == 'word') {
        header("Content-Type: application/vnd.ms-word");
        header("Content-Disposition: attachment; filename=laporan_pengaduan_filter.doc");
    }

    echo "<h2>Laporan Pengaduan LaporSarana</h2>";
    echo "<p>Tanggal Export: " . date('d-m-Y H:i:s') . "</p>";
    
    // Tampilkan info filter //
    if (!empty($tgl_awal) || !empty($tgl_akhir) || !empty($status)) {
        echo "<p><strong>Filter yang digunakan:</strong><br>";
        if (!empty($tgl_awal)) echo "Tanggal Awal: " . date('d-m-Y', strtotime($tgl_awal)) . "<br>";
        if (!empty($tgl_akhir)) echo "Tanggal Akhir: " . date('d-m-Y', strtotime($tgl_akhir)) . "<br>";
        if (!empty($status)) echo "Status: $status<br>";
        echo "</p>";
    }
    
    echo "<p>Total Data: " . mysqli_num_rows($query) . " pengaduan</p>";
    echo "<table border='1' cellpadding='5' cellspacing='0'>
        <thead>
            <tr style='background:#003b6f; color:white;'>
                <th>No</th>
                <th>Tanggal</th>
                <th>Nama</th>
                <th>Kategori</th>
                <th>Lokasi</th>
                <th>Status</th>
                <th>Tanggapan</th>
              </tr>
        </thead>
        <tbody>";

    $no = 1;
    mysqli_data_seek($query, 0); // Reset pointer //
    while ($row = mysqli_fetch_assoc($query)) {
        echo "<tr>
                  <td>{$no}</td>
                  <td>" . date('d-m-Y', strtotime($row['tanggal'])) . "</td>
                  <td>{$row['nama']}</td>
                  <td>{$row['nama_kategori']}</td>
                  <td>{$row['lokasi']}</td>
                  <td>{$row['status']}</td>
                  <td>" . ($row['tanggapan_terakhir'] ?: '-') . "</td>
                </tr>";
        $no++;
    }
    echo "</tbody>
         </table>";
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes, viewport-fit=cover">
    <title>Laporan Pengaduan | LaporSarana</title>
    
    <!-- CSS External -->
    <link rel="stylesheet" href="../css/laporan_admin.css">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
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
        <a href="kategori.php">
            <i class="fa-solid fa-layer-group"></i>
            Data Kategori
        </a>
        <a href="data_pengaduan.php">
            <i class="fa-solid fa-file-lines"></i>
            Data Pengaduan
        </a>
        <a href="laporan_admin.php" class="active">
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

<!--  CONTENT  -->
<div class="content">
    <!-- Header -->
    <div class="header">
        <div class="header-left">
            <h1>
                <i class="fa-solid fa-chart-line"></i>
                Laporan Pengaduan
            </h1>
            <p><i class="fa-regular fa-file-lines"></i> Rekap data pengaduan sarana sekolah</p>
        </div>
        <div class="admin-profile">
            <div class="admin-info">
                <div class="admin-name"> <?= $_SESSION['nama_admin'] ?? 'Admin' ?></div>
                <div class="admin-role">Administrator</div>
            </div>
            <div class="admin-avatar">
                <i class="fa-regular fa-user"></i>
            </div>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="filter-card">
        <h5>
            <i class="fa-solid fa-filter"></i>
            Filter Data
        </h5>
        <form class="row g-3" method="get" id="filterForm">
            <div class="col-md-3 col-sm-6">
                <label class="form-label"><i class="fa-regular fa-calendar"></i> Tanggal Awal</label>
                <input type="date" class="form-control" name="tgl_awal" id="tgl_awal" value="<?= $tgl_awal ?>">
            </div>

            <div class="col-md-3 col-sm-6">
                <label class="form-label"><i class="fa-regular fa-calendar"></i> Tanggal Akhir</label>
                <input type="date" class="form-control" name="tgl_akhir" id="tgl_akhir" value="<?= $tgl_akhir ?>">
            </div>

            <div class="col-md-3 col-sm-6">
                <label class="form-label"><i class="fa-solid fa-chart-simple"></i> Status</label>
                <select class="form-select" name="status" id="status">
                    <option value="">Semua Status</option>
                    <option value="Menunggu" <?= $status=='Menunggu'?'selected':'' ?>>⏳ Menunggu</option>
                    <option value="Diproses" <?= $status=='Diproses'?'selected':'' ?>>🔄 Diproses</option>
                    <option value="Selesai" <?= $status=='Selesai'?'selected':'' ?>>✅ Selesai</option>
                </select>
            </div>

            <div class="col-md-3 col-sm-12">
                <div class="row g-2">
                    <div class="col-6">
                        <button class="btn-filter" type="submit">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            Filter
                        </button>
                    </div>
                    <div class="col-6">
                        <a href="laporan_admin.php" class="btn-reset">
                            <i class="fa-solid fa-rotate-right"></i>
                            Reset
                        </a>
                    </div>
                </div>
            </div>
        </form>

        <!-- Active Filters Display -->
        <?php if (!empty($tgl_awal) || !empty($tgl_akhir) || !empty($status)): ?>
        <div class="active-filters">
            <span style="color: #475569; margin-right: 10px;"><i class="fa-solid fa-filter"></i> Filter aktif:</span>
            
            <?php if (!empty($tgl_awal)): ?>
                <span class="filter-badge">
                    <i class="fa-solid fa-calendar"></i> Dari: <?= date('d/m/Y', strtotime($tgl_awal)) ?>
                    <a href="laporan_admin.php?tgl_akhir=<?= $tgl_akhir ?>&status=<?= $status ?>">
                        <i class="fa-solid fa-xmark"></i>
                    </a>
                </span>
            <?php endif; ?>
            
            <?php if (!empty($tgl_akhir)): ?>
                <span class="filter-badge">
                    <i class="fa-solid fa-calendar"></i> Sampai: <?= date('d/m/Y', strtotime($tgl_akhir)) ?>
                    <a href="laporan_admin.php?tgl_awal=<?= $tgl_awal ?>&status=<?= $status ?>">
                        <i class="fa-solid fa-xmark"></i>
                    </a>
                </span>
            <?php endif; ?>
            
            <?php if (!empty($status)): ?>
                <span class="filter-badge">
                    <i class="fa-regular fa-chart-simple"></i> Status: <?= $status ?>
                    <a href="laporan_admin.php?tgl_awal=<?= $tgl_awal ?>&tgl_akhir=<?= $tgl_akhir ?>">
                        <i class="fa-regular fa-xmark"></i>
                    </a>
                </span>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Export Buttons - HANYA 2 TOMBOL (FILTER SAJA) -->
    <div class="export-buttons">
        <a href="?<?= $_SERVER['QUERY_STRING'] ?>&export=excel" class="btn-export btn-excel" onclick="return confirmExportFilter()">
            <i class="fa-regular fa-file-excel"></i>
            Export (Excel)
        </a>
        <a href="?<?= $_SERVER['QUERY_STRING'] ?>&export=word" class="btn-export btn-word" onclick="return confirmExportFilter()">
            <i class="fa-regular fa-file-word"></i>
            Export (Word)
        </a>
    </div>

    <!-- Table Card -->
    <div class="table-card">
        <div class="table-header">
            <h5>
                <i class="fa-solid fa-table"></i>
                Data Pengaduan
            </h5>
            <div class="table-info">
                <i class="fa-regular fa-clock"></i>
                Total: <?= mysqli_num_rows($query) ?> data
                <?php if (!empty($tgl_awal) || !empty($tgl_akhir) || !empty($status)): ?>
                    <span style="color: #0061a8;">
                        <i class="fa-solid fa-filter"></i> (Terfilter)
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th><i class="fa-regular fa-hashtag"></i> No</th>
                        <th><i class="fa-regular fa-calendar"></i> Tanggal</th>
                        <th><i class="fa-regular fa-user"></i> Nama</th>
                        <th><i class="fa-solid fa-tag"></i> Kategori</th>
                        <th><i class="fa-solid fa-location-dot"></i> Lokasi</th>
                        <th><i class="fa-solid fa-chart-simple"></i> Status</th>
                        <th><i class="fa-regular fa-comment"></i> Tanggapan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($query) > 0): 
                        $no = 1;
                        while ($row = mysqli_fetch_assoc($query)):
                            $status_icon = '';
                            if ($row['status'] == 'Menunggu') $status_icon = '⏳';
                            else if ($row['status'] == 'Diproses') $status_icon = '🔄';
                            else if ($row['status'] == 'Selesai') $status_icon = '✅';
                    ?>
                    <tr>
                        <td><i class="fa-regular fa-hashtag"></i> <?= $no++ ?></td>
                        <td><i class="fa-regular fa-calendar"></i> <?= date('d/m/Y', strtotime($row['tanggal'])) ?></td>
                        <td><i class="fa-regular fa-user"></i> <?= htmlspecialchars($row['nama']) ?></td>
                        <td>
                            <?php if (!empty($row['nama_kategori'])): ?>
                                <span class="kategori-badge">
                                    <i class="fa-solid fa-tag"></i>
                                    <?= htmlspecialchars($row['nama_kategori']) ?>
                                </span>
                            <?php else: ?>
                                <span style="color: #94a3b8;"><i class="fa-regular fa-minus"></i> Tidak ada</span>
                            <?php endif; ?>
                        </td>
                        <td><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($row['lokasi']) ?> </td>
                        <td>
                            <span class="status-badge status-<?= strtolower($row['status']) ?>">
                                <?= $status_icon ?> <?= $row['status'] ?>
                            </span>
                        </td>
                        <td class="tanggapan-cell" title="<?= htmlspecialchars($row['tanggapan_terakhir'] ?? '') ?>">
                            <i class="fa-regular fa-comment"></i> 
                            <?= $row['tanggapan_terakhir'] ?: '-' ?>
                        </td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr>
                        <td colspan="7">
                            <div class="empty-state">
                                <i class="fa-solid fa-inbox"></i>
                                <p><i class="fa-regular fa-face-frown"></i> Tidak ada data pengaduan</p>
                                <?php if (!empty($tgl_awal) || !empty($tgl_akhir) || !empty($status)): ?>
                                    <p style="font-size: 12px; margin-top: 10px;">
                                        <i class="fa-solid fa-filter"></i> 
                                        Tidak ada data dengan filter yang dipilih. 
                                        <a href="laporan_admin.php" style="color: #0061a8;">Reset filter</a>
                                    </p>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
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

// Tooltip untuk cell tanggapan //
document.querySelectorAll('.tanggapan-cell').forEach(cell => {
    if (cell.scrollWidth > cell.clientWidth) {
        cell.style.cursor = 'help';
    }
});

// Validasi tanggal //
document.getElementById('filterForm').addEventListener('submit', function(e) {
    const tglAwal = document.getElementById('tgl_awal').value;
    const tglAkhir = document.getElementById('tgl_akhir').value;
    
    if (tglAwal && tglAkhir && tglAwal > tglAkhir) {
        e.preventDefault();
        alert('Tanggal awal tidak boleh lebih besar dari tanggal akhir!');
    }
});

// Konfirmasi export sesuai filter //
function confirmExportFilter() {
    const tglAwal = document.getElementById('tgl_awal').value;
    const tglAkhir = document.getElementById('tgl_akhir').value;
    const status = document.getElementById('status').value;
    
    if (tglAwal || tglAkhir || status) {
        return confirm('Export data dengan filter yang sedang aktif?');
    } else {
        return confirm('Export semua data?');
    }
}
</script>

</body>
</html>