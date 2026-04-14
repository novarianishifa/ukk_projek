<?php
session_start();
include '../config/koneksi.php';

// Cek login //
if (!isset($_SESSION['id_pengguna'])) {
    echo "<script>alert('Silakan login dulu');window.location='../pengguna/login.php';</script>";
    exit;
}

// Ambil data user untuk ditampilkan //
$id_pengguna = $_SESSION['id_pengguna'];
$nama = $_SESSION['nama'] ?? 'User';      
$email = $_SESSION['email'] ?? '-';       

$query_user = mysqli_query($conn, "SELECT * FROM pengguna WHERE id_pengguna='$id_pengguna'");
$user = mysqli_fetch_assoc($query_user);

// Ambil statistik pengaduan user //
$query_total = mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan WHERE id_pengguna='$id_pengguna'");
$total_pengaduan = mysqli_fetch_assoc($query_total)['total'] ?? 0;

$query_menunggu = mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan WHERE id_pengguna='$id_pengguna' AND status='Menunggu'");
$total_menunggu = mysqli_fetch_assoc($query_menunggu)['total'] ?? 0;

$query_selesai = mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan WHERE id_pengguna='$id_pengguna' AND status='Selesai'");
$total_selesai = mysqli_fetch_assoc($query_selesai)['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Alur Pengaduan | panggilaja</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Animate.css -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/alur.css">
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
                        <a class="nav-link active"href="../pengguna/alur.php">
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

<!--  HERO SECTION  -->
<div class="hero-process animate__animated animate__fadeInUp">
    <div class="hero-process-card">
        <div class="hero-process-title">
            Alur Pengaduan
        </div>
        <div class="hero-process-subtitle">
            Pahami proses lengkap pengaduan Anda dari awal hingga selesai. 
            Setiap laporan akan kami tindak lanjuti dengan serius dan profesional.
        </div>
    </div>
</div>

<!--  PROCESS TIMELINE  -->
<div class="process-section">
    <div class="section-title animate__animated animate__fadeInUp">
        <h2>
            <i class="fa-solid fa-diagram-project"></i>
            Proses Pengaduan
        </h2>
        <p>Ikuti setiap tahapan pengaduan Anda dengan mudah dan transparan</p>
    </div>

    <div class="process-timeline">
        <!-- Step 1 -->
        <div class="timeline-item animate__animated animate__fadeInUp">
            <div class="timeline-marker">1</div>
            <div class="timeline-content">
                <div class="timeline-icon">
                    <i class="fa-regular fa-pen-to-square"></i>
                </div>
                <h3>Buat Pengaduan</h3>
                <p>Laporkan masalah atau keluhan Anda melalui formulir pengaduan yang telah disediakan. Isi dengan lengkap dan jelas agar cepat diproses.</p>
                <div class="timeline-details">
                    <h5><i class="fa-solid fa-circle-info"></i> Yang perlu disiapkan:</h5>
                    <ul>
                        <li>Data diri yang valid (NISN, nama, kontak)</li>
                        <li>Foto bukti kejadian (jika ada)</li>
                        <li>Lokasi kejadian yang jelas</li>
                        <li>Deskripsi masalah secara detail</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Step 2 -->
        <div class="timeline-item animate__animated animate__fadeInUp">
            <div class="timeline-marker">2</div>
            <div class="timeline-content">
                <div class="timeline-icon">
                    <i class="fa-regular fa-clock"></i>
                </div>
                <h3>Menunggu Verifikasi</h3>
                <p>Pengaduan Anda akan diverifikasi oleh admin untuk memastikan kelengkapan dan keabsahan data.</p>
                <div class="timeline-details">
                    <h5><i class="fa-regular fa-lightbulb"></i> Yang terjadi pada tahap ini:</h5>
                    <ul>
                        <li>Admin memeriksa kelengkapan data</li>
                        <li>Validasi foto dan lokasi kejadian</li>
                        <li>Pengaduan akan ditolak jika tidak lengkap</li>
                        <li>Notifikasi akan dikirim via email/SMS</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Step 3 -->
        <div class="timeline-item animate__animated animate__fadeInUp">
            <div class="timeline-marker">3</div>
            <div class="timeline-content">
                <div class="timeline-icon">
                    <i class="fa-solid fa-gear"></i>
                </div>
                <h3>Diproses</h3>
                <p>Setelah lolos verifikasi, pengaduan Anda akan diproses oleh tim terkait untuk ditindaklanjuti.</p>
                <div class="timeline-details">
                    <h5><i class="fa-solid fa-chart-line"></i> Proses yang dilakukan:</h5>
                    <ul>
                        <li>Peninjauan lokasi kejadian</li>
                        <li>Koordinasi dengan instansi terkait</li>
                        <li>Pengumpulan bukti tambahan jika diperlukan</li>
                        <li>Update status secara berkala</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Step 4 -->
        <div class="timeline-item animate__animated animate__fadeInUp">
            <div class="timeline-marker">4</div>
            <div class="timeline-content">
                <div class="timeline-icon">
                    <i class="fa-regular fa-circle-check"></i>
                </div>
                <h3>Selesai</h3>
                <p>Pengaduan telah selesai diproses dan diberikan solusi. Anda dapat melihat hasilnya di riwayat pengaduan.</p>
                <div class="timeline-details">
                    <h5><i class="fa-solid fa-medal"></i> Yang akan Anda dapatkan:</h5>
                    <ul>
                        <li>Notifikasi penyelesaian pengaduan</li>
                        <li>Hasil tindak lanjut dari instansi</li>
                        <li>Form kepuasan layanan</li>
                        <li>Arsip pengaduan di riwayat</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- INFO CARDS  -->
<div class="process-section">
    <div class="section-title animate__animated animate__fadeInUp">
        <h2>
            <i class="fa-solid fa-circle-info"></i>
            Informasi Penting
        </h2>
        <p>Hal-hal yang perlu Anda ketahui dalam proses pengaduan</p>
    </div>

    <div class="info-grid">
        <div class="info-card animate__animated animate__fadeInUp">
            <div class="info-header">
                <div class="info-icon">
                    <i class="fa-regular fa-clock"></i>
                </div>
                <h4>Waktu Proses</h4>
            </div>
            <div class="info-content">
                <p>Setiap pengaduan akan diproses maksimal 14 hari kerja setelah diverifikasi. Anda akan mendapat update status secara berkala.</p>
            </div>
        </div>

        <div class="info-card animate__animated animate__fadeInUp">
            <div class="info-header">
                <div class="info-icon">
                    <i class="fa-solid fa-mobile"></i>
                </div>
                <h4>Notifikasi</h4>
            </div>
            <div class="info-content">
                <p>Setiap perubahan status pengaduan akan dikirimkan notifikasi ke dashboard Anda. Pastikan selalu login untuk update terbaru.</p>
            </div>
        </div>

        <div class="info-card animate__animated animate__fadeInUp">
            <div class="info-header">
                <div class="info-icon">
                    <i class="fa-solid fa-shield"></i>
                </div>
                <h4>Kerahasiaan Data</h4>
            </div>
            <div class="info-content">
                <p>Data pribadi Anda akan kami jaga kerahasiaannya. Hanya pihak berwenang yang berhak mengakses sesuai prosedur.</p>
            </div>
        </div>
    </div>
</div>

<!--  CTA SECTION  -->
<div class="process-section">
    <div class="cta-card animate__animated animate__fadeInUp">
        <div class="cta-icon">
            <i class="fa-regular fa-pen-to-square"></i>
        </div>
        <h3>Siap Membuat Pengaduan?</h3>
        <p>Laporkan masalah Anda sekarang juga. Setiap laporan Anda sangat berarti untuk perbaikan bersama.</p>
        <a href="buat_pengaduan.php" class="btn-primary">
            <i class="fa-regular fa-pen-to-square"></i> Buat Pengaduan Baru
        </a>
    </div>
</div>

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
</script>

</body>
</html>