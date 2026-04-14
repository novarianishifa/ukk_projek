<?php
session_start();
include '../config/koneksi.php';

// CEK APAKAH USER SUDAH LOGIN //
if (!isset($_SESSION['id_pengguna'])) {
    echo "<script>alert('Silakan login dulu');window.location='../pengguna/login.php';</script>";
    exit;
}

// AMBIL DATA USER DARI SESSION //
$id_pengguna = $_SESSION['id_pengguna'];
$nama = $_SESSION['nama'];
$email = $_SESSION['email'];

// FILTER //
$filter_tgl_awal = isset($_GET['tgl_awal']) ? $_GET['tgl_awal'] : '';
$filter_tgl_akhir = isset($_GET['tgl_akhir']) ? $_GET['tgl_akhir'] : '';
$filter_status = isset($_GET['status']) ? $_GET['status'] : '';
$filter_kategori = isset($_GET['kategori']) ? $_GET['kategori'] : '';

//  AMBIL DATA KATEGORI //
$query_kategori = mysqli_query($conn, "SELECT * FROM kategori ORDER BY nama_kategori ASC");
$daftar_kategori = [];
if ($query_kategori && mysqli_num_rows($query_kategori) > 0) {
    while ($row = mysqli_fetch_assoc($query_kategori)) {
        $daftar_kategori[] = $row;
    }
}

//  STATISTIK //
$query_total = mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan WHERE id_pengguna = '$id_pengguna'");
$total_pengaduan = mysqli_fetch_assoc($query_total)['total'] ?? 0;

$query_menunggu = mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan WHERE id_pengguna = '$id_pengguna' AND status = 'Menunggu'");
$menunggu = mysqli_fetch_assoc($query_menunggu)['total'] ?? 0;

$query_diproses = mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan WHERE id_pengguna = '$id_pengguna' AND status = 'Diproses'");
$diproses = mysqli_fetch_assoc($query_diproses)['total'] ?? 0;

$query_selesai = mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan WHERE id_pengguna = '$id_pengguna' AND status = 'Selesai'");
$selesai = mysqli_fetch_assoc($query_selesai)['total'] ?? 0;

//  QUERY PENGADUAN DENGAN FILTER //
$sql = "SELECT p.*, k.nama_kategori 
        FROM pengaduan p 
        LEFT JOIN kategori k ON p.id_kategori = k.id_kategori 
        WHERE p.id_pengguna = '$id_pengguna'";

if (!empty($filter_tgl_awal)) {
    $sql .= " AND DATE(p.tanggal) >= '$filter_tgl_awal'";
}
if (!empty($filter_tgl_akhir)) {
    $sql .= " AND DATE(p.tanggal) <= '$filter_tgl_akhir'";
}
if (!empty($filter_status)) {
    $sql .= " AND p.status = '$filter_status'";
}
if (!empty($filter_kategori)) {
    $sql .= " AND p.id_kategori = '$filter_kategori'";
}

$sql .= " ORDER BY p.tanggal DESC";
$query_pengaduan = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Riwayat Pengaduan | LaporSarana</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Animate.css -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/riwayat.css">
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
                        <a class="nav-link "href="../pengguna/tentang.php">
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
                        <a class="nav-link active" href="../pengguna/tentang.php">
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
                    
                    <a href="?logout=1" class="btn-logout" onclick="return confirm('Apakah Anda yakin ingin logout?')">
                        <i class="fa-solid fa-sign-out"></i>
                        Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>
</div>

<!--  HERO SECTION -->
<section class="hero-history">
    <div class="hero-history-card animate__animated animate__fadeInUp">
        <h1 class="hero-history-title">
            <i class="fa-solid fa-clock-rotate-left"></i>
            Riwayat Pengaduan
        </h1>
        <p class="hero-history-subtitle">
            Pantau semua pengaduan yang pernah Anda ajukan. Lihat status, tanggal, dan perkembangan 
            setiap pengaduan dari waktu ke waktu secara real-time.
        </p>
    </div>
</section>

<!--  FILTER SECTION  -->
<section class="filter-section">
    <div class="filter-card animate__animated animate__fadeInUp">
        <div class="filter-header">
            <h3><i class="fa-solid fa-filter"></i> Filter Riwayat</h3>
        </div>
        
        <form method="GET" action="riwayat.php" id="filterForm">
            <div class="filter-body">
                <div class="filter-group">
                    <label class="filter-label">
                        <i class="fa-regular fa-calendar"></i>
                        Tanggal Awal
                    </label>
                    <input type="date" name="tgl_awal" class="filter-input" value="<?php echo $filter_tgl_awal; ?>">
                </div>
                
                <div class="filter-group">
                    <label class="filter-label">
                        <i class="fa-regular fa-calendar"></i>
                        Tanggal Akhir
                    </label>
                    <input type="date" name="tgl_akhir" class="filter-input" value="<?php echo $filter_tgl_akhir; ?>">
                </div>
                
                <div class="filter-group">
                    <label class="filter-label">
                        <i class="fa-solid fa-tag"></i>
                        Status
                    </label>
                    <select name="status" class="filter-select">
                        <option value="">Semua Status</option>
                        <option value="Menunggu" <?php echo $filter_status == 'Menunggu' ? 'selected' : ''; ?>>Menunggu</option>
                        <option value="Diproses" <?php echo $filter_status == 'Diproses' ? 'selected' : ''; ?>>Diproses</option>
                        <option value="Selesai" <?php echo $filter_status == 'Selesai' ? 'selected' : ''; ?>>Selesai</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label class="filter-label">
                        <i class="fa-solid fa-layer-group"></i>
                        Kategori
                    </label>
                    <select name="kategori" class="filter-select">
                        <option value="">Semua Kategori</option>
                        <?php foreach ($daftar_kategori as $kat): ?>
                        <option value="<?php echo $kat['id_kategori']; ?>" 
                            <?php echo $filter_kategori == $kat['id_kategori'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($kat['nama_kategori']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="filter-actions">
                <button type="submit" class="btn-filter">
                    <i class="fa-solid fa-filter"></i>
                    Terapkan Filter
                </button>
                <a href="riwayat.php" class="btn-reset">
                    <i class="fa-solid fa-rotate-right"></i>
                    Reset
                </a>
            </div>
        </form>

        <!-- ACTIVE FILTERS -->
        <?php if (!empty($filter_tgl_awal) || !empty($filter_tgl_akhir) || !empty($filter_status) || !empty($filter_kategori)): ?>
        <div class="active-filters">
            <span><i class="fa-solid fa-filter"></i> Filter aktif:</span>
            
            <?php if (!empty($filter_tgl_awal)): ?>
            <span class="filter-badge">
                <i class="fa-solid fa-calendar"></i> Dari: <?php echo date('d/m/Y', strtotime($filter_tgl_awal)); ?>
                <a href="?tgl_akhir=<?php echo $filter_tgl_akhir; ?>&status=<?php echo $filter_status; ?>&kategori=<?php echo $filter_kategori; ?>"><i class="fa-solid fa-xmark"></i></a>
            </span>
            <?php endif; ?>
            
            <?php if (!empty($filter_tgl_akhir)): ?>
            <span class="filter-badge">
                <i class="fa-solid fa-calendar"></i> Sampai: <?php echo date('d/m/Y', strtotime($filter_tgl_akhir)); ?>
                <a href="?tgl_awal=<?php echo $filter_tgl_awal; ?>&status=<?php echo $filter_status; ?>&kategori=<?php echo $filter_kategori; ?>"><i class="fa-solid fa-xmark"></i></a>
            </span>
            <?php endif; ?>
            
            <?php if (!empty($filter_status)): ?>
            <span class="filter-badge">
                <i class="fa-solid fa-chart-simple"></i> Status: <?php echo $filter_status; ?>
                <a href="?tgl_awal=<?php echo $filter_tgl_awal; ?>&tgl_akhir=<?php echo $filter_tgl_akhir; ?>&kategori=<?php echo $filter_kategori; ?>"><i class="fa-solid fa-xmark"></i></a>
            </span>
            <?php endif; ?>
            
            <?php if (!empty($filter_kategori)): 
                $nama_kat = '';
                foreach ($daftar_kategori as $kat) {
                    if ($kat['id_kategori'] == $filter_kategori) {
                        $nama_kat = $kat['nama_kategori'];
                        break;
                    }
                }
            ?>
            <span class="filter-badge">
                <i class="fa-solid fa-layer-group"></i> Kategori: <?php echo $nama_kat; ?>
                <a href="?tgl_awal=<?php echo $filter_tgl_awal; ?>&tgl_akhir=<?php echo $filter_tgl_akhir; ?>&status=<?php echo $filter_status; ?>"><i class="fa-solid fa-xmark"></i></a>
            </span>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<!--  STATS SECTION  -->
<section class="stats-section">
    <div class="stats-grid">
        <div class="stat-card animate__animated animate__fadeInUp">
            <div class="stat-icon">
                <i class="fa-regular fa-file-lines"></i>
            </div>
            <div class="stat-info">
                <h4>Total</h4>
                <div class="count"><?php echo $total_pengaduan; ?></div>
            </div>
        </div>
        
        <div class="stat-card animate__animated animate__fadeInUp" style="animation-delay: 0.1s;">
            <div class="stat-icon">
                <i class="fa-regular fa-clock"></i>
            </div>
            <div class="stat-info">
                <h4>Menunggu</h4>
                <div class="count"><?php echo $menunggu; ?></div>
            </div>
        </div>
        
        <div class="stat-card animate__animated animate__fadeInUp" style="animation-delay: 0.2s;">
            <div class="stat-icon">
                <i class="fa-solid fa-spinner"></i>
            </div>
            <div class="stat-info">
                <h4>Diproses</h4>
                <div class="count"><?php echo $diproses; ?></div>
            </div>
        </div>
        
        <div class="stat-card animate__animated animate__fadeInUp" style="animation-delay: 0.3s;">
            <div class="stat-icon">
                <i class="fa-regular fa-circle-check"></i>
            </div>
            <div class="stat-info">
                <h4>Selesai</h4>
                <div class="count"><?php echo $selesai; ?></div>
            </div>
        </div>
    </div>
</section>

<!--  COMPLAINTS SECTION  -->
<section class="complaints-section">
    <div class="complaints-header">
        <h2>
            <i class="fa-solid fa-list"></i>
            Daftar Pengaduan
        </h2>
        <div class="table-search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" id="searchInput" placeholder="Cari pengaduan di tabel...">
        </div>
    </div>
    
    <div class="complaints-table">
        <div class="table-header">
            <h4><i class="fa-solid fa-table-list"></i> Riwayat Pengaduan</h4>
            <span>Menampilkan <?php echo mysqli_num_rows($query_pengaduan); ?> dari <?php echo $total_pengaduan; ?> data</span>
        </div>
        
        <div class="table-body" id="tableBody">
            <?php if (mysqli_num_rows($query_pengaduan) == 0): ?>
                <div class="empty-state">
                    <i class="fa-solid fa-inbox"></i>
                    <h5>Belum Ada Pengaduan</h5>
                    <p>Anda belum membuat pengaduan apapun. Yuk buat pengaduan pertama Anda!</p>
                    <a href="buat_pengaduan.php" class="btn-filter" style="display: inline-flex; width: auto; padding: 8px 16px; font-size: 13px; gap: 6px; margin-top: 15px; color: white;">
                    <i class="fa-regular fa-pen-to-square" style="color: white;"></i>
                    Buat Pengaduan
                    </a>
                </div>
            <?php else: ?>
                <?php while ($p = mysqli_fetch_assoc($query_pengaduan)): 
                    $tanggal = date('d M Y', strtotime($p['tanggal']));
                    
                    $status_class = '';
                    $status_icon = '';
                    switch ($p['status']) {
                        case 'Menunggu':
                            $status_class = 'status-menunggu';
                            $status_icon = 'fa-regular fa-clock';
                            break;
                        case 'Diproses':
                            $status_class = 'status-diproses';
                            $status_icon = 'fa-solid fa-spinner';
                            break;
                        case 'Selesai':
                            $status_class = 'status-selesai';
                            $status_icon = 'fa-regular fa-circle-check';
                            break;
                    }
                    
                    $nama_kategori = isset($p['nama_kategori']) ? $p['nama_kategori'] : 'Umum';
                ?>
                <div class="complaint-row">
                    <div class="complaint-id">#<?php echo str_pad($p['id_pengaduan'], 3, '0', STR_PAD_LEFT); ?></div>
                    <div class="complaint-description">
                        <h6><?php echo htmlspecialchars(substr($p['deskripsi'], 0, 100)) . (strlen($p['deskripsi']) > 100 ? '...' : ''); ?></h6>
                        <p><i class="fa-solid fa-location-dot"></i> <?php echo isset($p['lokasi']) ? htmlspecialchars($p['lokasi']) : 'Lokasi tidak disebutkan'; ?></p>
                        <span class="complaint-category">
                            <i class="fa-solid fa-tag"></i> <?php echo htmlspecialchars($nama_kategori); ?>
                        </span>
                    </div>
                    <div class="complaint-date">
                        <i class="fa-regular fa-calendar"></i> <?php echo $tanggal; ?>
                    </div>
                    <div class="complaint-footer">
                        <span class="status-badge <?php echo $status_class; ?>">
                            <i class="<?php echo $status_icon; ?>"></i> <?php echo $p['status']; ?>
                        </span>
                    </div>
                    <div class="complaint-footer">
                        <a href="detail_pengaduan.php?id=<?php echo $p['id_pengaduan']; ?>" class="btn-detail">
                            <i class="fa-regular fa-eye"></i> Detail
                        </a>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- FOOTER  -->
<footer class="footer">
    <div class="footer-content">
        <div class="footer-logo">
            <i class="fa-regular fa-compass"></i>
            <span>LaporSarana</span>
        </div>
        
        <p class="footer-text">
            Sistem Pengaduan Sarana Sekolah — wadah aspirasi dan pengaduan untuk pelayanan yang lebih baik.
        </p>
        
        <div class="footer-links">
            <a href="../pengguna/beranda.php">Beranda</a>
            <a href="../pengguna/tentang.php">Tentang</a>
            <a href="../pengguna/alur.php">Alur</a>
            <a href="../pengguna/riwayat.php">Riwayat</a>
        </div>
        
        <div class="copyright">
            <i class="fa-regular fa-sparkles me-1"></i>
            © 2026 LaporSarana — Sistem Pengaduan Masyarakat
        </div>
    </div>
</footer>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Navbar scroll effect //
window.addEventListener("scroll", function () {
    const nav = document.querySelector(".navbar");
    if (window.scrollY > 30) {
        nav.classList.add("scrolled");
    } else {
        nav.classList.remove("scrolled");
    }
});

// Close mobile menu after click //
document.querySelectorAll('.nav-link').forEach(link => {
    link.addEventListener('click', () => {
        const navbarCollapse = document.getElementById('navbarMenu');
        if (navbarCollapse && navbarCollapse.classList.contains('show')) {
            navbarCollapse.classList.remove('show');
        }
    });
});

// Live search di tabel //
const searchInput = document.getElementById('searchInput');
const tableBody = document.getElementById('tableBody');

if (searchInput && tableBody) {
    searchInput.addEventListener('input', function() {
        const searchValue = this.value.toLowerCase();
        const complaintRows = document.querySelectorAll('.complaint-row');
        
        let visibleCount = 0;
        complaintRows.forEach(row => {
            const text = row.textContent.toLowerCase();
            if (text.includes(searchValue)) {
                row.style.display = 'grid';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });
        
        const infoSpan = document.querySelector('.table-header span');
        if (infoSpan) {
            infoSpan.textContent = `Menampilkan ${visibleCount} dari <?php echo $total_pengaduan; ?> data`;
        }
    });
}

// Validasi tanggal //
document.getElementById('filterForm')?.addEventListener('submit', function(e) {
    const tglAwal = document.querySelector('input[name="tgl_awal"]').value;
    const tglAkhir = document.querySelector('input[name="tgl_akhir"]').value;
    
    if (tglAwal && tglAkhir && tglAwal > tglAkhir) {
        e.preventDefault();
        alert('Tanggal awal tidak boleh lebih besar dari tanggal akhir!');
    }
});
</script>

</body>
</html>