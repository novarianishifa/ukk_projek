<?php
session_start();
require_once(__DIR__ . "/../config/koneksi.php");
require_once (__DIR__ . "/../config/log.php");

// CEK APAKAH USER SUDAH LOGIN //
if (!isset($_SESSION['login'])) {
    header("Location: ../pengguna/login.php");
    exit;
}

// AMBIL DATA USER DARI SESSION //
$id_pengguna = $_SESSION['id_pengguna'];
$nama = $_SESSION['nama'];
$email = $_SESSION['email'];
$kelas = isset($_SESSION['kelas']) ? $_SESSION['kelas'] : '-';

// AMBIL DATA KATEGORI DARI DATABASE //
$query_kategori = mysqli_query($conn, "SELECT * FROM kategori ORDER BY nama_kategori ASC");
$daftar_kategori = [];
if ($query_kategori && mysqli_num_rows($query_kategori) > 0) {
    while ($row = mysqli_fetch_assoc($query_kategori)) {
        $daftar_kategori[] = $row;
    }
}

// PROSES TAMBAH PENGADUAN //
$success = false;
$error = '';

if (isset($_POST['simpan'])) {
    // Ambil data dari form //
    $nama_pengadu = mysqli_real_escape_string($conn, $_POST['nama']);
    $id_kategori = !empty($_POST['id_kategori']) ? (int)$_POST['id_kategori'] : 'NULL';
    $tanggal = mysqli_real_escape_string($conn, $_POST['tanggal']);
    $lokasi = mysqli_real_escape_string($conn, $_POST['lokasi']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    $status = 'Menunggu';
    
    // Validasi input //
    $errors = [];
    
    if (empty($nama_pengadu)) $errors[] = "Nama pengadu harus diisi";
    if (empty($tanggal)) $errors[] = "Tanggal harus diisi";
    if (empty($lokasi)) $errors[] = "Lokasi harus diisi";
    if (empty($deskripsi)) $errors[] = "Deskripsi pengaduan harus diisi";
    
    // Proses upload foto - PERBAIKAN PATH KE UPLOADS DI ROOT //
    $foto_bukti = '';
    if (isset($_FILES['foto_bukti']) && $_FILES['foto_bukti']['error'] == 0) {
        // PATH ke folder uploads di ROOT (naik 1 tingkat dari folder pengguna)
        $target_dir = __DIR__ . "/../uploads/";
        
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $file_name = time() . '_' . basename($_FILES["foto_bukti"]["name"]);
        $target_file = $target_dir . $file_name;
        $fileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        
        $allowed_image_types = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (in_array($fileType, $allowed_image_types)) {
            if ($_FILES["foto_bukti"]["size"] <= 2000000) {
                if (move_uploaded_file($_FILES["foto_bukti"]["tmp_name"], $target_file)) {
                    $foto_bukti = $file_name;
                } else {
                    $errors[] = "Gagal mengupload file";
                }
            } else {
                $errors[] = "Ukuran file maksimal 2MB";
            }
        } else {
            $errors[] = "Hanya file gambar (JPG, JPEG, PNG, GIF) yang diizinkan";
        }
    }
    
    // Jika tidak ada error, simpan ke database //
    if (empty($errors)) {
        if ($id_kategori == 'NULL') {
            $query = "INSERT INTO pengaduan (id_pengguna, nama, id_kategori, tanggal, lokasi, deskripsi, foto_bukti, status) 
                      VALUES ('$id_pengguna', '$nama_pengadu', NULL, '$tanggal', '$lokasi', '$deskripsi', '$foto_bukti', '$status')";
        } else {
            $query = "INSERT INTO pengaduan (id_pengguna, nama, id_kategori, tanggal, lokasi, deskripsi, foto_bukti, status) 
                      VALUES ('$id_pengguna', '$nama_pengadu', '$id_kategori', '$tanggal', '$lokasi', '$deskripsi', '$foto_bukti', '$status')";
        }
        
        if (mysqli_query($conn, $query)) {
            $success = true;

            // TAMBAH LOG DI SINI //
            tambahLog($id_pengguna, null, "Mengirim pengaduan");
            $_POST = array();
        } else {
            $error = "Gagal menyimpan pengaduan: " . mysqli_error($conn);
        }
    } else {
        $error = implode("<br>", $errors);
    }
}

// PROSES LOGOUT //
if (isset($_GET['logout'])) {

    $id_pengguna = $_SESSION['id_pengguna'] ?? null;

    // log dulu //
    tambahLog($id_pengguna, null, "Logout");

    session_destroy();
    header("Location: ../pengguna/index.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes" />
    <title>Buat Pengaduan | LaporSarana</title>

    <!-- Bootstrap CSS (HARUS PERTAMA) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Animate.css -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <!-- Custom CSS (PALING AKHIR) -->
    <link rel="stylesheet" href="../css/buat_pengaduan.css">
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
                        <a class="nav-link "href="../pengguna/alur.php">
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

<!-- HERO SECTION -->
<section class="hero-section">
    <div class="hero-card animate__animated animate__fadeInUp">
        <h1 class="hero-title">Buat Pengaduan Baru</h1>
        <p class="hero-subtitle">
            Sampaikan keluhan atau aspirasi Anda terkait sarana dan prasarana sekolah. 
            Setiap laporan akan segera kami tindak lanjuti dengan cepat dan profesional.
        </p>
    </div>
</section>

<!-- FORM SECTION -->
<section class="form-section">
    <div class="form-card animate__animated animate__fadeInUp">
        <div class="form-header">
            <h3>
                <i class="fa-regular fa-pen-to-square"></i>
                Form Pengaduan
            </h3>
        </div>

        <!-- Info Card -->
        <div class="info-card">
            <div class="info-icon">
                <i class="fa-solid fa-circle-info"></i>
            </div>
            <div class="info-content">
                <h5>Informasi Penting</h5>
                <p>Isi data dengan lengkap dan jelas agar pengaduan dapat diproses dengan cepat. Foto bukti bersifat opsional, namun sangat membantu.</p>
            </div>
        </div>

        <!-- Alert Messages -->
        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fa-regular fa-circle-check"></i>
                <span>Pengaduan berhasil dikirim! Terima kasih telah melaporkan. Anda akan dialihkan ke halaman riwayat.</span>
            </div>
            <script>
                setTimeout(() => window.location.href = '../pengguna/riwayat.php', 2000);
            </script>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <i class="fa-regular fa-circle-exclamation"></i>
                <span><?php echo $error; ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="" enctype="multipart/form-data" id="formPengaduan">
            <!-- Nama -->
            <div class="mb-4">
                <label class="form-label">
                    <i class="fa-regular fa-user"></i> Nama Lengkap
                </label>
                <input type="text" 
                       name="nama" 
                       class="form-control" 
                       placeholder="Masukkan nama lengkap" 
                       value="<?php echo isset($_POST['nama']) ? htmlspecialchars($_POST['nama']) : htmlspecialchars($nama); ?>" 
                       required>
            </div>

            <!-- Kategori -->
            <div class="mb-4">
                <label class="form-label">
                    <i class="fa-solid fa-layer-group"></i> Kategori (Opsional)
                </label>
                <select name="id_kategori" class="form-select">
                    <option value="">-- Pilih Kategori --</option>
                    <?php foreach ($daftar_kategori as $kat): ?>
                        <option value="<?php echo $kat['id_kategori']; ?>" 
                            <?php echo (isset($_POST['id_kategori']) && $_POST['id_kategori'] == $kat['id_kategori']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($kat['nama_kategori']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small class="text-muted">Pilih kategori yang sesuai dengan masalah Anda</small>
            </div>

            <!-- Tanggal -->
            <div class="mb-4">
                <label class="form-label">
                    <i class="fa-regular fa-calendar"></i> Tanggal Kejadian
                </label>
                <input type="date" 
                       name="tanggal" 
                       class="form-control" 
                       value="<?php echo isset($_POST['tanggal']) ? $_POST['tanggal'] : date('Y-m-d'); ?>" 
                       required>
            </div>

            <!-- Lokasi -->
            <div class="mb-4">
                <label class="form-label">
                    <i class="fa-solid fa-location-dot"></i> Lokasi
                </label>
                <input type="text" 
                       name="lokasi" 
                       class="form-control" 
                       placeholder="Contoh: Gedung A Lantai 2, Kelas XII Multimedia, Laboratorium, dll" 
                       value="<?php echo isset($_POST['lokasi']) ? htmlspecialchars($_POST['lokasi']) : ''; ?>" 
                       required>
            </div>

            <!-- Deskripsi -->
            <div class="mb-4">
                <label class="form-label">
                    <i class="fa-regular fa-file-lines"></i> Deskripsi Pengaduan
                </label>
                <textarea name="deskripsi" 
                          class="form-control" 
                          placeholder="Jelaskan secara detail masalah yang Anda alami... Semakin detail semakin baik" 
                          rows="5" 
                          required><?php echo isset($_POST['deskripsi']) ? htmlspecialchars($_POST['deskripsi']) : ''; ?></textarea>
            </div>

            <!-- Camera Section -->
            <div class="camera-section">
                <label class="form-label">
                    <i class="fa-solid fa-camera"></i> Foto Bukti
                </label>

                <div class="camera-wrapper">
                    <!-- Kolom Kiri: Camera -->
                    <div class="camera-box">
                        <div class="camera-container" id="cameraContainer">
                            <video id="video" autoplay playsinline></video>
                            <canvas id="canvas"></canvas>
                            <div class="camera-overlay" id="cameraOverlay">
                                <div>
                                    <i class="fa-solid fa-camera"></i>
                                    <p>Kamera belum aktif</p>
                                </div>
                            </div>
                        </div>

                        <!-- Camera Controls -->
                        <div class="camera-controls">
                            <button type="button" class="btn-camera btn-camera-primary" id="btnBukaKamera" onclick="bukaKamera()">
                                <i class="fa-solid fa-video"></i>
                                Buka Kamera
                            </button>
                            
                            <button type="button" class="btn-camera btn-camera-secondary" id="btnAmbilFoto" onclick="ambilFoto()" disabled>
                                <i class="fa-solid fa-camera"></i>
                                Ambil Foto
                            </button>
                            
                            <button type="button" class="btn-camera btn-camera-secondary" id="btnTutupKamera" onclick="tutupKamera()" disabled>
                                <i class="fa-solid fa-stop"></i>
                                Tutup Kamera
                            </button>
                        </div>

                        <!-- Info Text -->
                        <div class="info-text" id="cameraInfo">
                            <i class="fa-solid fa-circle-info"></i>
                            Klik "Buka Kamera" untuk mulai menggunakan kamera
                        </div>

                        <!-- File Upload -->
                        <div class="file-upload">
                            <label class="file-label" for="foto_bukti">
                                <i class="fa-solid fa-cloud-upload-alt"></i>
                                <span id="fileLabel">Atau upload dari galeri (max 2MB)</span>
                            </label>
                            <input type="file" id="foto_bukti" name="foto_bukti" accept="image/*">
                        </div>
                    </div>

                    <!-- Kolom Kanan: Preview Foto -->
                    <div class="preview-box">
                        <label class="form-label">
                            <i class="fa-regular fa-image"></i> Preview Foto
                        </label>
                        <div class="preview-container empty" id="previewContainer">
                            <i class="fa-solid fa-camera"></i>
                            <p>Belum ada foto</p>
                            <img id="previewImage" class="preview-image" src="" alt="Preview" style="display: none;">
                            <button type="button" class="preview-remove" onclick="hapusPreview()" style="display: none;">
                                <i class="fa-solid fa-times"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Form Actions -->
            <div class="form-actions">
                <a href="../pengguna/beranda.php" class="btn btn-secondary">
                    <i class="fa-solid fa-arrow-left"></i>
                    Kembali
                </a>
                <button type="submit" name="simpan" class="btn btn-primary">
                    <i class="fa-regular fa-paper-plane"></i>
                    Kirim Pengaduan
                </button>
            </div>
        </form>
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
            © 2026 LaporSarana — Sistem Pengaduan Sekolah
        </div>
    </div>
</footer>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>

// NAVBAR SCROLL EFFECT //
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
        if (navbarCollapse.classList.contains('show')) {
            navbarCollapse.classList.remove('show');
        }
    });
});


// KAMERA //
const video = document.getElementById('video');
const canvas = document.getElementById('canvas');
const overlay = document.getElementById('cameraOverlay');
const previewContainer = document.getElementById('previewContainer');
const previewImage = document.getElementById('previewImage');
const fileInput = document.getElementById('foto_bukti');
const fileLabel = document.getElementById('fileLabel');
const cameraInfo = document.getElementById('cameraInfo');

let mediaStream = null;
let kameraAktif = false;

const btnBuka = document.getElementById('btnBukaKamera');
const btnAmbil = document.getElementById('btnAmbilFoto');
const btnTutup = document.getElementById('btnTutupKamera');

// Buka kamera //
async function bukaKamera() {
    try {
        overlay.innerHTML = `
            <div>
                <i class="fa-regular fa-spinner spinner"></i>
                <p>Mengakses kamera...</p>
            </div>
        `;
        
        mediaStream = await navigator.mediaDevices.getUserMedia({ 
            video: { 
                facingMode: { ideal: 'environment' } 
            }, 
            audio: false 
        });
        
        video.srcObject = mediaStream;
        
        await new Promise((resolve) => {
            video.onloadedmetadata = () => {
                video.play();
                resolve();
            };
        });
        
        kameraAktif = true;
        overlay.style.display = 'none';
        
        btnBuka.disabled = true;
        btnAmbil.disabled = false;
        btnTutup.disabled = false;
        
        cameraInfo.innerHTML = '<i class="fa-regular fa-circle-check" style="color: #10b981;"></i> Kamera aktif. Klik "Ambil Foto" untuk mengambil gambar.';
        
    } catch (error) {
        console.error(error);
        
        let pesan = 'Gagal mengakses kamera. ';
        if (error.name === 'NotAllowedError') {
            pesan += 'Izin kamera ditolak. Izinkan akses kamera di browser Anda.';
        } else if (error.name === 'NotFoundError') {
            pesan += 'Tidak ada kamera ditemukan.';
        } else {
            pesan += error.message;
        }
        
        alert(pesan);
        
        overlay.innerHTML = `
            <div>
                <i class="fa-regular fa-circle-exclamation"></i>
                <p>Gagal akses kamera</p>
            </div>
        `;
    }
}

// Ambil foto //
function ambilFoto() {
    if (!kameraAktif || !mediaStream) {
        alert('Kamera belum aktif');
        return;
    }
    
    try {
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        
        const context = canvas.getContext('2d');
        context.drawImage(video, 0, 0, canvas.width, canvas.height);
        
        canvas.toBlob((blob) => {
            const file = new File([blob], `foto_${Date.now()}.jpg`, { type: 'image/jpeg' });
            
            const dataTransfer = new DataTransfer();
            dataTransfer.items.add(file);
            fileInput.files = dataTransfer.files;
            
            fileLabel.textContent = file.name;
            
            // Update preview
            previewContainer.classList.remove('empty');
            previewImage.style.display = 'block';
            previewImage.src = URL.createObjectURL(blob);
            
            const removeBtn = previewContainer.querySelector('.preview-remove');
            if (removeBtn) removeBtn.style.display = 'flex';
            
            cameraInfo.innerHTML = '<i class="fa-regular fa-circle-check" style="color: #10b981;"></i> Foto berhasil diambil!';
            
        }, 'image/jpeg', 0.9);
        
    } catch (error) {
        alert('Gagal mengambil foto: ' + error.message);
    }
}

// Tutup kamera //
function tutupKamera() {
    if (mediaStream) {
        mediaStream.getTracks().forEach(track => track.stop());
        mediaStream = null;
        video.srcObject = null;
        kameraAktif = false;
    }
    
    overlay.style.display = 'flex';
    overlay.innerHTML = `
        <div>
            <i class="fa-regular fa-camera"></i>
            <p>Kamera belum aktif</p>
        </div>
    `;
    
    btnBuka.disabled = false;
    btnAmbil.disabled = true;
    btnTutup.disabled = true;
    
    cameraInfo.innerHTML = '<i class="fa-regular fa-circle-info"></i> Klik "Buka Kamera" untuk mulai menggunakan kamera';
}

// Hapus preview //
function hapusPreview() {
    previewContainer.classList.add('empty');
    previewImage.style.display = 'none';
    previewImage.src = '';
    fileInput.value = '';
    fileLabel.textContent = 'Atau upload dari galeri (max 2MB)';
    
    const removeBtn = previewContainer.querySelector('.preview-remove');
    if (removeBtn) removeBtn.style.display = 'none';
    
    if (!kameraAktif) {
        cameraInfo.innerHTML = '<i class="fa-regular fa-circle-info"></i> Klik "Buka Kamera" untuk mulai menggunakan kamera';
    }
}

// Event listener file upload //
fileInput.addEventListener('change', function(e) {
    const file = e.target.files[0];
    
    if (file) {
        if (file.size > 2000000) {
            alert('Ukuran file maksimal 2MB');
            this.value = '';
            return;
        }
        
        fileLabel.textContent = file.name;
        
        previewContainer.classList.remove('empty');
        previewImage.style.display = 'block';
        previewImage.src = URL.createObjectURL(file);
        
        const removeBtn = previewContainer.querySelector('.preview-remove');
        if (removeBtn) removeBtn.style.display = 'flex';
        
        if (kameraAktif) {
            tutupKamera();
        }
    } else {
        hapusPreview();
    }
});

// Cleanup //
window.addEventListener('beforeunload', function() {
    if (mediaStream) {
        mediaStream.getTracks().forEach(track => track.stop());
    }
});

// Cek dukungan kamera //
document.addEventListener('DOMContentLoaded', function() {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        btnBuka.disabled = true;
        btnBuka.title = 'Browser tidak mendukung kamera';
        overlay.innerHTML = `
            <div>
                <i class="fa-regular fa-circle-exclamation"></i>
                <p>Browser tidak mendukung kamera</p>
            </div>
        `;
    }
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
document.querySelectorAll('.form-card, .info-card').forEach(el => {
    observer.observe(el);
});
</script>

</body>
</html>