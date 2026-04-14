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

// AMBIL DATA STATISTIK REAL DARI DATABASE//

// 1. TOTAL PENGADUAN (semua pengaduan dari semua user) //
$query_total_pengaduan = mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan");
$total_pengaduan = 0;
if ($query_total_pengaduan && mysqli_num_rows($query_total_pengaduan) > 0) {
    $row = mysqli_fetch_assoc($query_total_pengaduan);
    $total_pengaduan = $row['total'];
}

// 2. TOTAL PENGGUNA AKTIF (semua user yang terdaftar) //
$query_total_users = mysqli_query($conn, "SELECT COUNT(*) as total FROM pengguna");
$total_users = 0;
if ($query_total_users && mysqli_num_rows($query_total_users) > 0) {
    $row = mysqli_fetch_assoc($query_total_users);
    $total_users = $row['total'];
}

// 3. TINGKAT PENYELESAIAN (persentase pengaduan selesai) //
$query_selesai = mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan WHERE status = 'Selesai'");
$selesai = 0;
if ($query_selesai && mysqli_num_rows($query_selesai) > 0) {
    $row = mysqli_fetch_assoc($query_selesai);
    $selesai = $row['total'];
}

// Hitung persentase (hindari division by zero) //
$tingkat_penyelesaian = 0;
if ($total_pengaduan > 0) {
    $tingkat_penyelesaian = round(($selesai / $total_pengaduan) * 100);
}

// Format angka dengan ribuan //
$total_pengaduan_formatted = number_format($total_pengaduan, 0, ',', '.');
$total_users_formatted = number_format($total_users, 0, ',', '.');
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Tentang | LaporSarana</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Animate.css -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/tentang.css">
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
                        <a class="nav-link active" href="../pengguna/tentang.php">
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
<section class="hero-about">
    <div class="hero-card animate__animated animate__fadeInUp">
        <h1 class="hero-title">Tentang LaporSarana</h1>
        <p class="hero-subtitle">
            Sistem Pengaduan Masyarakat yang dirancang untuk memfasilitasi komunikasi antara masyarakat dan pemerintah 
            dalam menangani masalah pelayanan publik dengan cepat, transparan, dan efisien.
        </p>
    </div>
</section>

<!--  MISSION SECTION  -->
<section class="about-content">
    <div class="section-title">
        <h2><i class="fa-solid fa-bullseye"></i> Misi Kami</h2>
        <p>Visi dan misi sistem pengaduan LaporSarana</p>
    </div>

    <div class="mission-grid">
        <div class="mission-card animate__animated animate__fadeInUp">
            <div class="mission-icon">
                <i class="fa-solid fa-bullhorn"></i>
            </div>
            <h3>Media Aspirasi</h3>
            <p>Menyediakan wadah yang transparan bagi masyarakat untuk menyampaikan keluhan dan aspirasi mengenai pelayanan publik dengan mudah dan nyaman.</p>
        </div>

        <div class="mission-card animate__animated animate__fadeInUp" style="animation-delay: 0.2s;">
            <div class="mission-icon">
                <i class="fa-regular fa-handshake"></i>
            </div>
            <h3>Respon Cepat</h3>
            <p>Memastikan setiap pengaduan mendapatkan tanggapan dan penanganan yang tepat waktu dari pihak terkait, tidak ada laporan yang terabaikan.</p>
        </div>

        <div class="mission-card animate__animated animate__fadeInUp" style="animation-delay: 0.4s;">
            <div class="mission-icon">
                <i class="fa-solid fa-chart-line"></i>
            </div>
            <h3>Peningkatan Kualitas</h3>
            <p>Menggunakan data pengaduan sebagai bahan evaluasi untuk perbaikan pelayanan publik secara berkelanjutan dan terukur.</p>
        </div>
    </div>
</section>

<!-- FEATURES SECTION  -->
<section class="about-content">
    <div class="section-title">
        <h2><i class="fa-regular fa-star"></i> Fitur Utama</h2>
        <p>Keunggulan yang ditawarkan oleh sistem LaporSarana</p>
    </div>

    <div class="features-section">
        <div class="feature-item animate__animated animate__fadeInUp">
            <div class="feature-number">1</div>
            <div class="feature-content">
                <h4>Pengaduan Real-time</h4>
                <p>Sistem menerima dan mencatat pengaduan secara langsung dengan timestamp yang akurat, memastikan setiap laporan tercatat dengan baik dan tidak ada yang terlewat.</p>
            </div>
        </div>

        <div class="feature-item animate__animated animate__fadeInUp" style="animation-delay: 0.2s;">
            <div class="feature-number">2</div>
            <div class="feature-content">
                <h4>Status Transparan</h4>
                <p>Setiap pengaduan dilengkapi dengan status yang dapat dipantau oleh pengguna secara real-time, dari menunggu, diproses, hingga selesai.</p>
            </div>
        </div>

        <div class="feature-item animate__animated animate__fadeInUp" style="animation-delay: 0.4s;">
            <div class="feature-number">3</div>
            <div class="feature-content">
                <h4>Notifikasi Otomatis</h4>
                <p>Sistem memberikan notifikasi otomatis saat status pengaduan berubah, sehingga pengguna selalu mendapatkan update terbaru tanpa perlu mengecek manual.</p>
            </div>
        </div>

        <div class="feature-item animate__animated animate__fadeInUp" style="animation-delay: 0.6s;">
            <div class="feature-number">4</div>
            <div class="feature-content">
                <h4>Riwayat Lengkap</h4>
                <p>Semua pengaduan yang pernah diajukan tersimpan rapi dalam riwayat yang dapat diakses kapan saja oleh pengguna untuk keperluan dokumentasi.</p>
            </div>
        </div>
    </div>
</section>

<!--  STATS SECTION DENGAN DATA REAL DARI DATABASE  -->
<section class="stats-section">
    <div class="section-title">
        <h2><i class="fa-solid fa-chart-pie"></i> Statistik Real-time</h2>
        <p>Data terkini dari sistem pengaduan LaporSarana</p>
    </div>

    <div class="stats-grid">
        <!-- Card 1: Total Pengaduan -->
        <div class="stats-card animate__animated animate__fadeInUp">
            <div class="stats-icon">
                <i class="fa-regular fa-file-lines"></i>
            </div>
            <div class="stats-value"><?php echo $total_pengaduan_formatted; ?></div>
            <div class="stats-label">Total Pengaduan</div>
            <div class="stats-desc">
                <i class="fa-regular fa-clock me-1"></i>
                Update real-time
            </div>
        </div>

        <!-- Card 2: Pengguna Aktif -->
        <div class="stats-card animate__animated animate__fadeInUp" style="animation-delay: 0.2s;">
            <div class="stats-icon">
                <i class="fa-solid fa-users"></i>
            </div>
            <div class="stats-value"><?php echo $total_users_formatted; ?></div>
            <div class="stats-label">Pengguna Terdaftar</div>
            <div class="stats-desc">
                <i class="fa-solid fa-user-plus me-1"></i>
                Masyarakat Aktif
            </div>
        </div>

        <!-- Card 3: Tingkat Penyelesaian -->
        <div class="stats-card animate__animated animate__fadeInUp" style="animation-delay: 0.4s;">
            <div class="stats-icon">
                <i class="fa-regular fa-circle-check"></i>
            </div>
            <div class="stats-value"><?php echo $tingkat_penyelesaian; ?>%</div>
            <div class="stats-label">Tingkat Penyelesaian</div>
            <div class="stats-desc">
                <i class="fa-solid fa-chart-line me-1"></i>
                Dari <?php echo $total_pengaduan_formatted; ?> pengaduan
            </div>
        </div>
    </div>

    <!-- Info kecil -->
    <div style="text-align: center; margin-top: 20px; color: var(--gray-color); font-size: 13px;">
        <i class="fa-solid fa-circle-info me-1"></i>
        Data diperbarui secara otomatis setiap kali ada pengaduan baru
    </div>
</section>

<!--  TEAM SECTION  -->
<section class="about-content">
    <div class="section-title">
        <h2><i class="fa-solid fa-users"></i> Tim Pengelola</h2>
        <p>Tim yang bertanggung jawab di balik LaporSarana</p>
    </div>

    <div class="team-section">
        <div class="team-grid">
            <div class="team-card animate__animated animate__fadeInUp">
                <div class="team-avatar">
                    <i class="fa-solid fa-laptop-code"></i>
                </div>
                <h4>Tim Pengembang</h4>
                <p>Developer Sistem</p>
                <p class="text-muted" style="font-size: 12px;">Bertanggung jawab atas pengembangan, pemeliharaan, dan keamanan sistem</p>
            </div>

            <div class="team-card animate__animated animate__fadeInUp" style="animation-delay: 0.2s;">
                <div class="team-avatar">
                    <i class="fa-regular fa-folder-open"></i>
                </div>
                <h4>Tim Administrator</h4>
                <p>Admin Pengaduan</p>
                <p class="text-muted" style="font-size: 12px;">Mengelola data, verifikasi pengaduan, dan koordinasi dengan unit terkait</p>
            </div>

            <div class="team-card animate__animated animate__fadeInUp" style="animation-delay: 0.4s;">
                <div class="team-avatar">
                    <i class="fa-regular fa-building"></i>
                </div>
                <h4>Pemerintah Daerah</h4>
                <p>Penanggung Jawab</p>
                <p class="text-muted" style="font-size: 12px;">Mengawasi dan memastikan setiap pengaduan mendapatkan penanganan yang tepat</p>
            </div>
        </div>
    </div>
</section>

<!--  CONTACT INFO  -->
<section class="about-content">
    <div class="section-title">
        <h2><i class="fa-regular fa-address-card"></i> Kontak & Informasi</h2>
        <p>Hubungi kami jika membutuhkan bantuan</p>
    </div>

    <div class="contact-info">
        <div class="row g-4">
            <div class="col-md-6">
                <div class="contact-item animate__animated animate__fadeInUp">
                    <div class="contact-icon">
                        <i class="fa-solid fa-location-dot"></i>
                    </div>
                    <div class="contact-content">
                        <h4>Alamat Kantor</h4>
                        <p>Jl. Pelayanan Publik No. 123, Jakarta Pusat, Indonesia</p>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="contact-item animate__animated animate__fadeInUp" style="animation-delay: 0.2s;">
                    <div class="contact-icon">
                        <i class="fa-solid fa-phone"></i>
                    </div>
                    <div class="contact-content">
                        <h4>Telepon</h4>
                        <p>(021) 1234-5678</p>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="contact-item animate__animated animate__fadeInUp" style="animation-delay: 0.4s;">
                    <div class="contact-icon">
                        <i class="fa-regular fa-envelope"></i>
                    </div>
                    <div class="contact-content">
                        <h4>Email</h4>
                        <p>halo@LaporSarana.id</p>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="contact-item animate__animated animate__fadeInUp" style="animation-delay: 0.6s;">
                    <div class="contact-icon">
                        <i class="fa-regular fa-clock"></i>
                    </div>
                    <div class="contact-content">
                        <h4>Jam Operasional</h4>
                        <p>Senin - Jumat: 08:00 - 16:00 WIB</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!--  FOOTER  -->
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
        const navbarCollapse = document.getElementById('navbarNav');
        if (navbarCollapse && navbarCollapse.classList.contains('show')) {
            navbarCollapse.classList.remove('show');
        }
    });
});

// Animasi saat scroll //
const observerOptions = {
    threshold: 0.1,
    rootMargin: '0px 0px -50px 0px'
};

const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.classList.add('animate__animated', 'animate__fadeInUp');
        }
    });
}, observerOptions);

// Observasi elemen untuk animasi //
document.querySelectorAll('.mission-card, .feature-item, .team-card, .contact-item, .stats-card').forEach(el => {
    observer.observe(el);
});
</script>

</body>
</html>