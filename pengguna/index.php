<?php
session_start();
require_once '../config/koneksi.php'; 

// Fungsi untuk cek status login //
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Ambil total pengaduan dari database //
$query_total = "SELECT COUNT(*) as total FROM pengaduan";
$result_total = mysqli_query($conn, $query_total);
$total_pengaduan = 0;

if ($result_total && mysqli_num_rows($result_total) > 0) {
    $row = mysqli_fetch_assoc($result_total);
    $total_pengaduan = $row['total'];
}

// Format angka dengan ribuan (contoh: 1247 -> 1,247) //
$total_pengaduan_formatted = number_format($total_pengaduan, 0, ',', ',');

// Handle AJAX request untuk cek login //
if (isset($_POST['check_login'])) {
    header('Content-Type: application/json');
    echo json_encode(['logged_in' => isLoggedIn()]);
    exit;
}

// Handle AJAX request untuk update total pengaduan realtime //
if (isset($_POST['get_total_pengaduan'])) {
    header('Content-Type: application/json');
    
    // Ambil total terbaru //
    $result = mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan");
    $total = 0;
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        $total = $row['total'];
    }
    
    echo json_encode([
        'total' => $total,
        'formatted' => number_format($total, 0, ',', ',')
    ]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sistem Pengaduan Sekolah</title>

<!-- CSS External -->
    <link rel="stylesheet" href="../css/index.css">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
</head>
<body>

<!-- Toast Notification -->
<div class="toast-notification" id="loginToast">
    <div class="toast-icon">
        <i class="fa-regular fa-circle-user"></i>
    </div>
    <div class="toast-content">
        <div class="toast-title">Oops, perlu login dulu!</div>
        <div class="toast-message">Kamu akan diarahkan ke halaman login</div>
    </div>
</div>

<!-- NAVBAR -->
<div class="navbar-wrapper" id="navbarWrapper">
    <nav class="navbar navbar-expand-lg">
        <div class="container-fluid">
            <a class="navbar-brand" href="../pengguna/index.php">
                <div class="compass-icon">
                    <i class="fa-solid fa-compass"></i>
                </div>
                LaporSarana
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMenu">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarMenu">
                <ul class="navbar-nav mx-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">
                            <i class="fa-regular fa-star"></i> Beranda
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#features">
                            <i class="fa-regular fa-heart"></i> Fitur
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#process">
                            <i class="fa-regular fa-clock"></i> Alur
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#stats">
                            <i class="fa-regular fa-chart-bar"></i> Statistik
                        </a>
                    </li>
                </ul>

                <?php if (isLoggedIn()): ?>
                <div class="d-flex align-items-center gap-3">
                    <span class="text-dark">
                        <i class="fa-regular fa-circle-user me-2"></i>
                        <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?>
                    </span>
                    <a href="../pengguna/logout.php" class="btn-login">
                        <i class="fa-regular fa-sign-out"></i> logout
                    </a>
                </div>
                <?php else: ?>
                <a href="../pengguna/login.php" class="btn-login">
                    <i class="fa-regular fa-circle-user"></i> login
                </a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
</div>

<!-- HERO SECTION -->
<section class="hero-section">
    <div class="hero-card">
        <div class="hero-content">
            <h1 class="hero-title">Sistem Layanan Pengaduan Sarana Sekolah</h1>
            <p class="hero-subtitle">
                Wadah aspirasi dan pengaduan untuk lingkungan sekolah yang lebih baik. 
                Sampaikan keluhan Anda dengan mudah dan cepat.
            </p>
            <div class="hero-buttons">
                <a href="javascript:void(0)" class="btn-hero" onclick="handleComplaintClick()">
                    <i class="fa-regular fa-pen-to-square"></i> Buat Pengaduan
                </a>
            </div>
        </div>
        <div class="hero-image">
            <i class="fa-regular fa-message"></i>
        </div>
    </div>
</section>

<!-- FEATURES SECTION -->
<section class="features-section" id="features">
    <div class="section-title">
        <h2><i class="fa-regular fa-star"></i> Fitur Unggulan</h2>
        <p>Solusi digital untuk pengaduan sekolah yang lebih efektif</p>
    </div>

    <div class="features-grid">
        <div class="feature-card">
            <div class="feature-icon">
                <i class="fa-regular fa-paper-plane"></i>
            </div>
            <h3>Pengaduan Real-time</h3>
            <p>Kirim pengaduan langsung, laporan Anda langsung tercatat dan diproses cepat.</p>
        </div>

        <div class="feature-card">
            <div class="feature-icon">
                <i class="fa-solid fa-chart-line"></i>
            </div>
            <h3>Pantau Status</h3>
            <p>Cek terus perkembangan pengaduan Anda, dari menunggu hingga selesai.</p>
        </div>

        <div class="feature-card">
            <div class="feature-icon">
                <i class="fa-regular fa-bell"></i>
            </div>
            <h3>Notifikasi Otomatis</h3>
            <p>Dapatkan update setiap kali status pengaduan Anda berubah.</p>
        </div>

        <div class="feature-card">
            <div class="feature-icon">
                <i class="fa-regular fa-clock"></i>
            </div>
            <h3>Riwayat Lengkap</h3>
            <p>Semua pengaduan tersimpan rapi, bisa dilihat kapan saja.</p>
        </div>
    </div>
</section>

<!-- PROCESS SECTION -->
<section class="process-section" id="process">
    <div class="section-title">
        <h2><i class="fa-solid fa-diagram-project"></i> Alur Pengaduan</h2>
        <p>Mudah, ikuti langkah-langkah berikut</p>
    </div>

    <div class="process-timeline">
        <div class="process-step">
            <div class="step-circle active">1</div>
            <h4>Login / Daftar</h4>
            <p>Masuk menggunakan akun siswa atau daftar jika belum punya</p>
        </div>

        <div class="process-step">
            <div class="step-circle">2</div>
            <h4>Buat Pengaduan</h4>
            <p>Isi form pengaduan dengan detail masalah</p>
        </div>

        <div class="process-step">
            <div class="step-circle">3</div>
            <h4>Verifikasi Admin</h4>
            <p>Admin akan memverifikasi pengaduan Anda</p>
        </div>

        <div class="process-step">
            <div class="step-circle">4</div>
            <h4>Proses Penanganan</h4>
            <p>Tim sekolah langsung menindaklanjuti</p>
        </div>

        <div class="process-step">
            <div class="step-circle">5</div>
            <h4>Selesai</h4>
            <p>Dapatkan notifikasi jika sudah selesai</p>
        </div>
    </div>
</section>

<!-- STATS SECTION -->
<section class="stats-section" id="stats">
    <div class="stats-card">
        <div class="stats-content">
            <div class="stats-title">Total Pengaduan</div>
            <div class="stats-number" id="totalPengaduan"><?php echo $total_pengaduan_formatted; ?></div>
            <p class="stats-description" id="statsDescription">
                Lebih dari <strong><?php echo $total_pengaduan_formatted; ?></strong> pengaduan telah masuk. 
                Setiap laporan berarti untuk kemajuan sekolah kita.
            </p>
            <div class="stats-badge">
                <i class="fa-regular fa-clock"></i> 
                <span id="lastUpdate">Terakhir diperbarui: <?php echo date('H:i'); ?></span>
            </div>
        </div>
    </div>
</section>

<!-- CTA SECTION -->
<section class="cta-section">
    <div class="cta-card">
        <div class="cta-icon">
            <i class="fa-regular fa-flag"></i>
        </div>
        <h3>Siap Bergabung?</h3>
        <p>
            Bergabunglah dengan ratusan siswa lain yang telah menggunakan sistem ini 
            untuk menyampaikan aspirasi mereka. Bersama-sama kita ciptakan sekolah yang lebih baik.
        </p>
        <div class="cta-buttons">
            <?php if (isLoggedIn()): ?>
            <a href="../pengguna/beranda.php" class="btn-primary">
                <i class="fa-regular fa-grid-2"></i> Beranda
            </a>
            <?php else: ?>
            <a href="../pengguna/login.php" class="btn-primary">
                <i class="fa-regular fa-circle-user"></i> Login
            </a>
            <a href="../pengguna/register.php" class="btn-secondary">
                <i class="fa-solid fa-user-plus"></i> Daftar
            </a>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- FOOTER -->
<footer class="footer">
    <div class="footer-content">
        <div class="footer-info">
            <div class="footer-logo">
                <div class="compass-icon">
                    <i class="fa-solid fa-compass"></i>
                </div>
                <span>LaporSarana</span>
            </div>
            <p class="footer-description">
                Sistem Pengaduan Sarana Sekolah — wadah aspirasi dan pengaduan untuk pelayanan yang lebih baik.
            </p>
        </div>

        <div class="footer-links">
            <h4>Navigasi</h4>
            <ul>
                <li><a href="index.php"><i class="fa-solid fa-chevron-right"></i> Beranda</a></li>
                <li><a href="#features"><i class="fa-solid fa-chevron-right"></i> Fitur</a></li>
                <li><a href="#process"><i class="fa-solid fa-chevron-right"></i> Alur</a></li>
                <li><a href="#stats"><i class="fa-solid fa-chevron-right"></i> Statistik</a></li>
            </ul>
        </div>

        <div class="footer-links">
            <h4>Tautan</h4>
            <ul>
                <?php if (isLoggedIn()): ?>
                <li><a href="dashboard.php"><i class="fa-solid fa-chevron-right"></i> Dashboard</a></li>
                <li><a href="logout.php"><i class="fa-solid fa-chevron-right"></i> Logout</a></li>
                <?php else: ?>
                <li><a href="login.php"><i class="fa-solid fa-chevron-right"></i> Login</a></li>
                <li><a href="register.php"><i class="fa-solid fa-chevron-right"></i> Daftar</a></li>
                <?php endif; ?>
                <li><a href="alur.php"><i class="fa-solid fa-chevron-right"></i> Panduan</a></li>
                <li><a href="tentang.php"><i class="fa-solid fa-chevron-right"></i> Kontak</a></li>
            </ul>
        </div>
    </div>

    <div class="copyright">
        © 2026 LaporSarana — Sistem Pengaduan Sekolah
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Navbar scroll effect //
window.addEventListener("scroll", function () {
    const nav = document.querySelector(".navbar");
    if (window.scrollY > 50) {
        nav.classList.add("scrolled");
    } else {
        nav.classList.remove("scrolled");
    }
});

// Smooth scroll untuk internal links //
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const targetId = this.getAttribute('href');
        if (targetId === '#') return;
        
        const targetElement = document.querySelector(targetId);
        if (targetElement) {
            window.scrollTo({
                top: targetElement.offsetTop - 100,
                behavior: 'smooth'
            });
        }
    });
});

// Animasi saat scroll //
const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry, index) => {
        if (entry.isIntersecting) {
            setTimeout(() => {
                entry.target.classList.add('animate__animated', 'animate__fadeInUp');
            }, index * 100);
        }
    });
}, {
    threshold: 0.1,
    rootMargin: '0px 0px -50px 0px'
});

// Observasi elemen untuk animasi //
document.querySelectorAll('.feature-card, .process-step, .cta-card').forEach(el => {
    observer.observe(el);
});

// Toast notification function //
function showToast(message, title = 'Info') {
    const toast = document.getElementById('loginToast');
    const toastTitle = toast.querySelector('.toast-title');
    const toastMessage = toast.querySelector('.toast-message');
    
    toastTitle.textContent = title;
    toastMessage.textContent = message;
    
    toast.classList.add('show');
    
    setTimeout(() => {
        toast.classList.remove('show');
    }, 3000);
}

// Function untuk handle klik buat pengaduan //
function handleComplaintClick() {
    // Cek status login via AJAX //
    fetch(window.location.href, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'check_login=1'
    })
    .then(response => response.json())
    .then(data => {
        if (data.logged_in) {
            // Kalau sudah login, arahkan ke halaman buat pengaduan //
            window.location.href = 'buat_pengaduan.php';
        } else {
            // Kalau belum login, tampilkan toast dan arahkan ke login //
            showToast('Anda akan diarahkan ke halaman login', 'Silakan Login Dulu!');
            setTimeout(() => {
                window.location.href = 'login.php?redirect=buat_pengaduan.php';
            }, 1500);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        // Fallback: langsung arahkan ke login //
        window.location.href = 'login.php?redirect=buat_pengaduan.php';
    });
}

// Function untuk update total pengaduan realtime //
function updateTotalPengaduan() {
    fetch(window.location.href, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'get_total_pengaduan=1'
    })
    .then(response => response.json())
    .then(data => {
        // Update angka total pengaduan //
        const totalElement = document.getElementById('totalPengaduan');
        if (totalElement) {
            // Animasi perubahan angka //
            totalElement.style.transform = 'scale(1.1)';
            setTimeout(() => {
                totalElement.textContent = data.formatted;
                totalElement.style.transform = 'scale(1)';
            }, 200);
        }
        
        // Update deskripsi //
        const descElement = document.getElementById('statsDescription');
        if (descElement) {
            descElement.innerHTML = `Lebih dari <strong>${data.formatted}</strong> pengaduan telah masuk. Setiap laporan berarti untuk kemajuan sekolah kita.`;
        }
        
        // Update waktu //
        const lastUpdate = document.getElementById('lastUpdate');
        if (lastUpdate) {
            const now = new Date();
            const timeString = now.getHours().toString().padStart(2, '0') + ':' + 
                              now.getMinutes().toString().padStart(2, '0');
            lastUpdate.textContent = `Terakhir diperbarui: ${timeString}`;
        }
    })
    .catch(error => {
        console.error('Error updating total:', error);
    });
}

// Update total pengaduan setiap 30 detik //
setInterval(updateTotalPengaduan, 30000);

// Animasi timeline steps //
const steps = document.querySelectorAll('.step-circle');
let currentStep = 0;

function animateSteps() {
    steps.forEach((step, index) => {
        step.classList.remove('active');
        if (index <= currentStep) {
            setTimeout(() => {
                step.classList.add('active');
            }, index * 300);
        }
    });
    
    currentStep = (currentStep + 1) % steps.length;
}

// Start animation after page load //
window.addEventListener('load', () => {
    setTimeout(animateSteps, 1000);
    setInterval(animateSteps, 3000);
    
    // Update total pengaduan pertama kali //
    setTimeout(updateTotalPengaduan, 2000);
});

// Alert untuk link yang belum tersedia //
document.querySelectorAll('.footer-links a[href="#"]').forEach(link => {
    link.addEventListener('click', function(e) {
        e.preventDefault();
        showToast('Halaman masih dalam pengembangan', 'Maaf');
    });
});

// Handle parameter redirect dari URL //
const urlParams = new URLSearchParams(window.location.search);
const redirect = urlParams.get('redirect');
if (redirect) {
    showToast('Silakan login terlebih dahulu untuk mengakses halaman tersebut', 'Login Diperlukan');
}

// Counter animation saat scroll ke stats section //
const statsSection = document.getElementById('stats');
if (statsSection) {
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                // Trigger update saat stats section terlihat
                updateTotalPengaduan();
            }
        });
    }, { threshold: 0.5 });
    
    observer.observe(statsSection);
}
</script>

</body>
</html>