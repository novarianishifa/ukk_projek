<?php
session_start();
include '../config/koneksi.php';
include '../config/log.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

$errors = [];

// CEK LOGIN
if (isset($_SESSION['login'])) {
    header("Location: ../pengguna/beranda.php");
    exit;
}

// PROSES REGISTER
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {

    $role       = $_POST['role'] ?? '';
    $nama       = trim($_POST['nama'] ?? '');
    $password   = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi_password'] ?? '';

    // Validasi dasar
    if ($nama === '') $errors[] = "Nama wajib diisi";
    if (strlen($password) < 6) $errors[] = "Password minimal 6 karakter";
    if ($password !== $konfirmasi) $errors[] = "Konfirmasi password tidak cocok";

    $email = '';
    $nip = '';
    $nisn = '';
    $kelas = '';

    if ($role === 'siswa') {
        $nisn  = trim($_POST['nisn'] ?? '');
        $kelas = trim($_POST['kelas'] ?? '');
        $email = trim($_POST['email_siswa'] ?? '');

        if ($nisn === '' || !preg_match('/^[0-9]{10}$/', $nisn)) {
            $errors[] = "NISN harus 10 digit angka";
        }

        if ($kelas === '') $errors[] = "Kelas wajib diisi";

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Email tidak valid";
        }

    } else {
        $email = trim($_POST['email'] ?? '');
        $nip   = trim($_POST['nip'] ?? '');

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Email tidak valid";
        }

        if ($nip !== '' && !preg_match('/^[0-9]{18}$/', $nip)) {
            $errors[] = "NIP harus 18 digit angka (kosongkan jika tidak punya)";
        }
    }

    // Jika tidak ada error, proses insert
    if (empty($errors)) {

        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        if ($role === 'siswa') {
            // Cek apakah NISN sudah terdaftar
            $cek_nisn = mysqli_query($conn, "SELECT id_pengguna FROM pengguna WHERE nisn = '$nisn'");
            if (mysqli_num_rows($cek_nisn) > 0) {
                $errors[] = "NISN sudah terdaftar!";
            } else {
                // Cek email sudah terdaftar
                $cek_email = mysqli_query($conn, "SELECT id_pengguna FROM pengguna WHERE email = '$email'");
                if (mysqli_num_rows($cek_email) > 0) {
                    $errors[] = "Email sudah terdaftar!";
                } else {
                    $query = "INSERT INTO pengguna (nama, nisn, kelas, email, password, role, status) 
                              VALUES ('$nama','$nisn','$kelas','$email','$password_hash','siswa', 'aktif')";
                    
                    if (mysqli_query($conn, $query)) {
                        // Ambil ID pengguna yang baru dibuat
                        $id_pengguna = mysqli_insert_id($conn);
                        
                        // Set session
                        $_SESSION['login'] = true;
                        $_SESSION['id_pengguna'] = $id_pengguna;
                        $_SESSION['nama'] = $nama;
                        $_SESSION['email'] = $email;
                        $_SESSION['role'] = 'siswa';
                        
                        // Catat log aktivitas
                        tambahLog($id_pengguna, null, "Mendaftar sebagai siswa: $nama");
                        
                        // Redirect dengan JavaScript
                        echo "<script>
                            alert('Registrasi berhasil! Selamat datang, $nama');
                            window.location.href='../pengguna/beranda.php';
                        </script>";
                        exit;
                    } else {
                        $errors[] = "Error: " . mysqli_error($conn);
                    }
                }
            }
        } else {
            // Untuk guru/staff
            // Cek email sudah terdaftar
            $cek_email = mysqli_query($conn, "SELECT id_pengguna FROM pengguna WHERE email = '$email'");
            if (mysqli_num_rows($cek_email) > 0) {
                $errors[] = "Email sudah terdaftar!";
            } else {
                $nip_value = ($nip !== '') ? "'$nip'" : "NULL";
                $query = "INSERT INTO pengguna (nama, email, nip, password, role, status) 
                          VALUES ('$nama','$email',$nip_value,'$password_hash','$role', 'aktif')";
                
                if (mysqli_query($conn, $query)) {
                    $id_pengguna = mysqli_insert_id($conn);
                    
                    $_SESSION['login'] = true;
                    $_SESSION['id_pengguna'] = $id_pengguna;
                    $_SESSION['nama'] = $nama;
                    $_SESSION['email'] = $email;
                    $_SESSION['role'] = $role;
                    
                    $role_text = ($role == 'guru') ? 'Guru' : 'Staff';
                    tambahLog($id_pengguna, null, "Mendaftar sebagai $role_text: $nama");
                    
                    echo "<script>
                        alert('Registrasi berhasil! Selamat datang, $nama');
                        window.location.href='../pengguna/beranda.php';
                    </script>";
                    exit;
                } else {
                    $errors[] = "Error: " . mysqli_error($conn);
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Daftar | LaporSarana</title>

    <!-- CSS External -->
    <link rel="stylesheet" href="../css/register.css">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Animate.css -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
</head>
<body>

<div class="register-wrapper">
    <div class="register-card animate__animated animate__fadeInUp">
        <!-- Logo -->
        <div class="logo-wrapper">
            <div class="logo-icon">
                <i class="fa-regular fa-compass"></i>
            </div>
            <span class="logo-text">LaporSarana</span>
        </div>

        <h3 class="register-title">Buat Akun Baru</h3>
        <p class="register-subtitle">Pilih peran Anda untuk mendaftar</p>

        <!-- Tampilkan error jika ada -->
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fa-regular fa-circle-exclamation me-2"></i>
                <strong>Gagal Mendaftar!</strong>
                <ul class="mb-0 ps-3 mt-2">
                    <?php foreach ($errors as $error): ?>
                        <li style="font-size: 13px;"><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- FORM REGISTER -->
        <form method="POST" id="registerForm" onsubmit="return validateForm()">
            <!-- Pilihan Role (Custom selector) -->
            <div class="role-selector">
                <div class="role-option active" onclick="setRole('siswa')" id="roleSiswaBtn">
                    <i class="fa-solid fa-graduation-cap"></i>
                    <span>Siswa</span>
                </div>
                <div class="role-option" onclick="setRole('guru')" id="roleGuruBtn">
                    <i class="fa-solid fa-chalkboard-user"></i>
                    <span>Guru</span>
                </div>
                <div class="role-option" onclick="setRole('staff')" id="roleStaffBtn">
                    <i class="fa-solid fa-user-tie"></i>
                    <span>Staff</span>
                </div>
            </div>
            
            <!-- Hidden input untuk role -->
            <input type="hidden" name="role" id="roleInput" value="siswa">

            <!-- Nama Lengkap (untuk semua) -->
            <div class="mb-3">
                <label class="form-label">
                    <i class="fa-regular fa-user"></i>
                    Nama Lengkap
                    <span class="required-badge">Wajib</span>
                </label>
                <input type="text" 
                       name="nama" 
                       id="nama"
                       class="form-control" 
                       placeholder="Masukkan nama lengkap" 
                       value="<?php echo isset($_POST['nama']) ? htmlspecialchars($_POST['nama']) : ''; ?>"
                       required>
                <div class="input-hint">
                    <i class="fa-solid fa-circle-info"></i>
                    Nama sesuai identitas resmi
                </div>
            </div>

            <!-- FORM UNTUK SISWA (NISN, EMAIL, & KELAS WAJIB) -->
            <div id="formSiswa" class="form-section">
                <div class="mb-3">
                    <label class="form-label">
                        <i class="fa-regular fa-id-card"></i>
                        NISN
                        <span class="required-badge">Wajib</span>
                        <span class="info-tooltip" title="Nomor Induk Siswa Nasional - 10 digit angka">
                            <i class="fa-regular fa-question-circle"></i>
                        </span>
                    </label>
                    <input type="text" 
                           name="nisn" 
                           id="nisn"
                           class="form-control" 
                           placeholder="Contoh: 1234567890"
                           maxlength="10"
                           inputmode="numeric"
                           value="<?php echo isset($_POST['nisn']) ? htmlspecialchars($_POST['nisn']) : ''; ?>">
                    <div class="input-hint" id="nisnHint">
                        <i class="fa-regular fa-keyboard"></i>
                        Masukkan 10 digit angka NISN
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">
                        <i class="fa-regular fa-envelope"></i>
                        Email
                        <span class="required-badge">Wajib</span>
                    </label>
                    <input type="email" 
                           name="email_siswa" 
                           id="emailSiswa"
                           class="form-control" 
                           placeholder="contoh@email.com" 
                           value="<?php echo isset($_POST['email_siswa']) ? htmlspecialchars($_POST['email_siswa']) : ''; ?>">
                    <div class="input-hint" id="emailSiswaHint">
                        <i class="fa-regular fa-envelope"></i>
                        Gunakan email aktif untuk menerima notifikasi
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">
                        <i class="fa-solid fa-layer-group"></i>
                        Kelas
                        <span class="required-badge">Wajib</span>
                    </label>
                    <input type="text" 
                           name="kelas" 
                           id="kelas"
                           class="form-control" 
                           placeholder="Contoh: X IPA 1, XI IPS 2, XII" 
                           value="<?php echo isset($_POST['kelas']) ? htmlspecialchars($_POST['kelas']) : ''; ?>">
                    <div class="input-hint" id="kelasHint">
                        <i class="fa-solid fa-school"></i>
                        Masukkan kelas Anda (wajib diisi)
                    </div>
                </div>
            </div>

            <!-- FORM UNTUK GURU/STAFF -->
            <div id="formStaff" class="form-section" style="display: none;">
                <div class="mb-3">
                    <label class="form-label">
                        <i class="fa-regular fa-envelope"></i>
                        Email
                        <span class="required-badge">Wajib</span>
                    </label>
                    <input type="email" 
                           name="email" 
                           id="email"
                           class="form-control" 
                           placeholder="contoh@sekolah.sch.id" 
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    <div class="input-hint" id="emailHint">
                        <i class="fa-regular fa-envelope"></i>
                        Gunakan email aktif
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">
                        <i class="fa-regular fa-id-card"></i>
                        NIP
                        <span class="optional-badge">Opsional</span>
                        <span class="info-tooltip" title="Nomor Induk Pegawai - 18 digit angka (khusus PNS)">
                            <i class="fa-regular fa-question-circle"></i>
                        </span>
                    </label>
                    <input type="text" 
                           name="nip" 
                           id="nip"
                           class="form-control" 
                           placeholder="Masukkan NIP (jika ada)"
                           maxlength="18"
                           inputmode="numeric"
                           value="<?php echo isset($_POST['nip']) ? htmlspecialchars($_POST['nip']) : ''; ?>">
                    <div class="input-hint" id="nipHint">
                        <i class="fa-solid fa-info-circle"></i>
                        Khusus guru PNS (18 digit angka) - opsional
                    </div>
                </div>
            </div>

            <!-- Password (untuk semua) -->
            <div class="mb-3">
                <label class="form-label">
                    <i class="fa-solid fa-lock"></i>
                    Password
                    <span class="required-badge">Wajib</span>
                </label>
                <input type="password" 
                       name="password" 
                       id="password"
                       class="form-control" 
                       placeholder="Minimal 6 karakter" 
                       required>
                <div class="password-strength">
                    <div class="password-strength-bar" id="passwordStrengthBar"></div>
                </div>
                <div class="strength-text" id="passwordStrengthText"></div>
            </div>

            <div class="mb-4">
                <label class="form-label">
                    <i class="fa-solid fa-lock"></i>
                    Konfirmasi Password
                    <span class="required-badge">Wajib</span>
                </label>
                <input type="password" 
                       name="konfirmasi_password" 
                       id="confirmPassword"
                       class="form-control" 
                       placeholder="Ulangi password" 
                       required>
                <div class="input-hint" id="passwordMatchMessage"></div>
            </div>

            <button type="submit" name="register" class="btn-register" id="registerBtn">
                <i class="fa-solid fa-user-plus"></i>
                <span class="btn-text">Daftar</span>
            </button>

            <div class="divider">
                <span>atau</span>
            </div>

            <div class="login-link">
                Sudah punya akun? 
                <a href="../pengguna/login.php">
                    Login di sini <i class="fa-solid fa-arrow-right ms-1"></i>
                </a>
            </div>

            <div class="text-center">
                <a href="../pengguna/index.php" class="back-home">
                    <i class="fa-solid fa-chevron-left"></i>
                    Kembali ke Beranda
                </a>
            </div>
        </form>
    </div>

    <!-- Footer -->
    <div class="footer-text">
        <i class="fa-regular fa-sparkles me-1"></i>
        Sistem Pengaduan Sekolah
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Fungsi untuk mengganti role (Siswa/Guru/Staff) //
function setRole(role) {
    document.getElementById('roleInput').value = role;

    const siswaBtn = document.getElementById('roleSiswaBtn');
    const guruBtn = document.getElementById('roleGuruBtn');
    const staffBtn = document.getElementById('roleStaffBtn');

    const formSiswa = document.getElementById('formSiswa');
    const formStaff = document.getElementById('formStaff');

    // Reset semua
    siswaBtn.classList.remove('active');
    guruBtn.classList.remove('active');
    staffBtn.classList.remove('active');

    if (role === 'siswa') {
        siswaBtn.classList.add('active');
        formSiswa.style.display = 'block';
        formStaff.style.display = 'none';
    } else {
        // guru & staff pakai form yang sama
        if (role === 'guru') guruBtn.classList.add('active');
        if (role === 'staff') staffBtn.classList.add('active');

        formSiswa.style.display = 'none';
        formStaff.style.display = 'block';
    }
}

// Validasi NISN (WAJIB 10 digit angka) //
document.getElementById('nisn')?.addEventListener('input', function() {
    let nisn = this.value.replace(/\D/g, '');
    if (nisn.length > 10) nisn = nisn.slice(0, 10);
    this.value = nisn;
    
    const hint = document.getElementById('nisnHint');
    if (nisn.length === 10) {
        hint.innerHTML = '<i class="fa-regular fa-circle-check" style="color: #10b981;"></i> <span style="color: #10b981;">Format NISN valid</span>';
        this.classList.add('is-valid');
        this.classList.remove('is-invalid');
    } else if (nisn.length > 0) {
        hint.innerHTML = '<i class="fa-regular fa-circle-exclamation" style="color: #ef4444;"></i> <span style="color: #ef4444;">NISN harus 10 digit</span>';
        this.classList.add('is-invalid');
        this.classList.remove('is-valid');
    } else {
        hint.innerHTML = '<i class="fa-regular fa-keyboard"></i> Masukkan 10 digit angka NISN';
        this.classList.remove('is-valid', 'is-invalid');
    }
});

// Validasi Email Siswa //
document.getElementById('emailSiswa')?.addEventListener('input', function() {
    const email = this.value;
    const hint = document.getElementById('emailSiswaHint');
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    
    if (email.length > 0) {
        if (emailRegex.test(email)) {
            hint.innerHTML = '<i class="fa-regular fa-circle-check" style="color: #10b981;"></i> <span style="color: #10b981;">Format email valid</span>';
            this.classList.add('is-valid');
            this.classList.remove('is-invalid');
        } else {
            hint.innerHTML = '<i class="fa-solid fa-circle-exclamation" style="color: #ef4444;"></i> <span style="color: #ef4444;">Format email tidak valid</span>';
            this.classList.add('is-invalid');
            this.classList.remove('is-valid');
        }
    } else {
        hint.innerHTML = '<i class="fa-regular fa-envelope"></i> Gunakan email aktif untuk menerima notifikasi';
        this.classList.remove('is-valid', 'is-invalid');
    }
});

// Validasi Kelas (WAJIB diisi) //
document.getElementById('kelas')?.addEventListener('input', function() {
    const kelas = this.value.trim();
    const hint = document.getElementById('kelasHint');
    
    if (kelas.length > 0) {
        hint.innerHTML = '<i class="fa-regular fa-circle-check" style="color: #10b981;"></i> <span style="color: #10b981;">Kelas valid</span>';
        this.classList.add('is-valid');
        this.classList.remove('is-invalid');
    } else {
        hint.innerHTML = '<i class="fa-regular fa-school"></i> Masukkan kelas Anda (wajib diisi)';
        this.classList.remove('is-valid', 'is-invalid');
    }
});

// Validasi Email Staff //
document.getElementById('email')?.addEventListener('input', function() {
    const email = this.value;
    const hint = document.getElementById('emailHint');
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    
    if (email.length > 0) {
        if (emailRegex.test(email)) {
            hint.innerHTML = '<i class="fa-regular fa-circle-check" style="color: #10b981;"></i> <span style="color: #10b981;">Format email valid</span>';
            this.classList.add('is-valid');
            this.classList.remove('is-invalid');
        } else {
            hint.innerHTML = '<i class="fa-regular fa-circle-exclamation" style="color: #ef4444;"></i> <span style="color: #ef4444;">Format email tidak valid</span>';
            this.classList.add('is-invalid');
            this.classList.remove('is-valid');
        }
    } else {
        hint.innerHTML = '<i class="fa-regular fa-envelope"></i> Gunakan email aktif';
        this.classList.remove('is-valid', 'is-invalid');
    }
});

// Validasi NIP (OPSIONAL, jika diisi harus 18 digit) //
document.getElementById('nip')?.addEventListener('input', function() {
    let nip = this.value.replace(/\D/g, '');
    if (nip.length > 18) nip = nip.slice(0, 18);
    this.value = nip;
    
    const hint = document.getElementById('nipHint');
    
    if (nip.length > 0) {
        if (nip.length === 18) {
            hint.innerHTML = '<i class="fa-regular fa-circle-check" style="color: #10b981;"></i> <span style="color: #10b981;">Format NIP valid</span>';
            this.classList.add('is-valid');
            this.classList.remove('is-invalid');
        } else {
            hint.innerHTML = '<i class="fa-regular fa-circle-exclamation" style="color: #f59e0b;"></i> <span style="color: #f59e0b;">NIP harus 18 digit (kosongkan jika tidak punya)</span>';
            this.classList.add('is-invalid');
            this.classList.remove('is-valid');
        }
    } else {
        hint.innerHTML = '<i class="fa-regular fa-info-circle"></i> Khusus guru PNS (18 digit angka) - opsional';
        this.classList.remove('is-valid', 'is-invalid');
    }
});

// Password strength checker //
document.getElementById('password').addEventListener('input', function() {
    const password = this.value;
    const strengthBar = document.getElementById('passwordStrengthBar');
    const strengthText = document.getElementById('passwordStrengthText');
    
    strengthBar.className = 'password-strength-bar';
    
    if (password.length === 0) {
        strengthBar.style.width = '0';
        strengthText.textContent = '';
        return;
    }
    
    let strength = 0;
    if (password.length >= 6) strength++;
    if (password.length >= 8) strength++;
    if (/\d/.test(password)) strength++;
    if (/[A-Z]/.test(password)) strength++;
    if (/[!@#$%^&*(),.?":{}|<>]/.test(password)) strength++;
    
    if (strength <= 2) {
        strengthBar.classList.add('strength-weak');
        strengthText.innerHTML = '<i class="fa-regular fa-circle me-1"></i> Lemah';
        strengthText.style.color = '#ef4444';
    } else if (strength <= 4) {
        strengthBar.classList.add('strength-medium');
        strengthText.innerHTML = '<i class="fa-regular fa-circle me-1"></i> Sedang';
        strengthText.style.color = '#f59e0b';
    } else {
        strengthBar.classList.add('strength-strong');
        strengthText.innerHTML = '<i class="fa-regular fa-circle-check me-1"></i> Kuat';
        strengthText.style.color = '#10b981';
    }
});

// Cek kecocokan password //
document.getElementById('confirmPassword').addEventListener('input', function() {
    const password = document.getElementById('password').value;
    const confirmPassword = this.value;
    const message = document.getElementById('passwordMatchMessage');
    
    if (confirmPassword.length === 0) {
        message.innerHTML = '';
        return;
    }
    
    if (password === confirmPassword) {
        message.innerHTML = '<i class="fa-regular fa-check-circle me-1" style="color: #10b981;"></i> <span style="color: #10b981;">Password cocok</span>';
        this.classList.add('is-valid');
        this.classList.remove('is-invalid');
    } else {
        message.innerHTML = '<i class="fa-regular fa-circle-exclamation me-1" style="color: #ef4444;"></i> <span style="color: #ef4444;">Password tidak cocok</span>';
        this.classList.add('is-invalid');
        this.classList.remove('is-valid');
    }
});

// Validasi form sebelum submit //
function validateForm() {
    const role = document.getElementById('roleInput').value;
    const nama = document.getElementById('nama').value.trim();
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirmPassword').value;
    
    // Validasi nama
    if (nama === '') {
        alert('Nama lengkap harus diisi!');
        document.getElementById('nama').focus();
        return false;
    }
    
    // Validasi password
    if (password.length < 6) {
        alert('Password minimal 6 karakter!');
        document.getElementById('password').focus();
        return false;
    }
    
    if (password !== confirmPassword) {
        alert('Password dan konfirmasi password harus sama!');
        document.getElementById('confirmPassword').focus();
        return false;
    }
    
    // Validasi khusus role
    if (role === 'siswa') {
        const nisn = document.getElementById('nisn').value;
        const emailSiswa = document.getElementById('emailSiswa').value;
        const kelas = document.getElementById('kelas').value.trim();
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        
        if (nisn.length !== 10) {
            alert('NISN harus 10 digit angka!');
            document.getElementById('nisn').focus();
            return false;
        }
        
        if (!emailRegex.test(emailSiswa)) {
            alert('Format email tidak valid!');
            document.getElementById('emailSiswa').focus();
            return false;
        }
        
        if (kelas === '') {
            alert('Kelas harus diisi!');
            document.getElementById('kelas').focus();
            return false;
        }
    } else {
        const email = document.getElementById('email').value;
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        
        if (!emailRegex.test(email)) {
            alert('Format email tidak valid!');
            document.getElementById('email').focus();
            return false;
        }
        
        const nip = document.getElementById('nip').value;
        if (nip.length > 0 && nip.length !== 18) {
            alert('NIP harus 18 digit angka (kosongkan jika tidak punya)!');
            document.getElementById('nip').focus();
            return false;
        }
    }
    
    // Jika semua validasi lolos
    return true;
}

// Tooltip untuk mobile
if ('ontouchstart' in window) {
    document.querySelectorAll('.info-tooltip').forEach(tooltip => {
        tooltip.addEventListener('touchstart', function(e) {
            e.preventDefault();
            alert(this.getAttribute('title'));
        });
    });
}

// Auto-hide alert setelah 5 detik
setTimeout(() => {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        alert.style.transition = 'opacity 0.5s ease';
        alert.style.opacity = '0';
        setTimeout(() => alert.remove(), 500);
    });
}, 5000);

// Set default role siswa
setRole('siswa');
</script>

</body>
</html>