<?php
session_start();
include '../config/koneksi.php';
include '../config/log.php';

if (isset($_POST['login'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $query = mysqli_query($conn, "SELECT * FROM pengguna WHERE email='$email'");
    $data = mysqli_fetch_assoc($query);

    if ($data) {
        if (password_verify($password, $data['password'])) {
            $_SESSION['id_pengguna'] = $data['id_pengguna'];
            $_SESSION['nama'] = $data['nama'];
            $_SESSION['email'] = $data['email'];
            $_SESSION['login'] = true;

            tambahLog($_SESSION['id_pengguna'], null, "User login");

            header("Location: ../pengguna/beranda.php");
            exit;
        } else {
            $error = "Password salah!";
        }
    } else {
        $error = "Email tidak ditemukan!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Login | LaporSarana</title>

    <!-- CSS External  -->
    <link rel="stylesheet" href="../css/login.css">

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

<div class="login-wrapper">
    <div class="login-card animate__animated animate__fadeInUp">
        <div class="logo-wrapper">
            <div class="logo-icon">
                <i class="fa-regular fa-compass"></i>
            </div>
            <span class="logo-text">LaporSarana</span>
        </div>

        <h3 class="login-title">Selamat Datang Kembali</h3>
        <p class="login-subtitle">Silakan login untuk melanjutkan</p>

        <?php if (isset($error)) { ?>
            <div class="alert alert-danger">
                <i class="fa-regular fa-circle-exclamation me-2"></i>
                <?php echo $error; ?>
            </div>
        <?php } ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label">
                    <i class="fa-regular fa-envelope"></i>
                    Alamat Email
                    <span class="required-badge">Wajib</span>
                </label>
                <div class="input-group-custom">
                    <input type="email" 
                           name="email" 
                           class="form-control form-control-icon" 
                           placeholder="contoh@email.com" 
                           required>        
                </div>
                <div class="input-hint">
                    <i class="fa-solid fa-info-circle"></i>
                    Masukkan email yang terdaftar
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label">
                    <i class="fa-solid fa-lock"></i>
                    Password
                    <span class="required-badge">Wajib</span>
                </label>
                <div class="input-group-custom">
                    <input type="password" 
                           name="password" 
                           id="password"
                           class="form-control form-control-icon" 
                           placeholder="Masukkan password" 
                           required>
                    <i class="fa-regular fa-eye password-toggle" id="togglePassword"></i>
                </div>
                <div class="input-hint">
                    <i class="fa-solid fa-lock"></i>
                    Password minimal 6 karakter
                </div>
            </div>

            <button type="submit" name="login" class="btn-login">
                <i class="fa-solid fa-sign-in-alt"></i>
                Masuk
            </button>

            <div class="divider">
                <span>atau</span>
            </div>

            <div class="register-link">
                Belum punya akun? 
                <a href="register.php">
                    Daftar di sini <i class="fa-solid fa-arrow-right ms-1"></i>
                </a>
            </div>

            <div class="text-center">
                <a href="index.php" class="back-home">
                    <i class="fa-solid fa-chevron-left"></i>
                    Kembali ke Beranda
                </a>
            </div>
        </form>
    </div>

    <div class="footer-text">
        <i class="fa-regular fa-sparkles me-1"></i>
        Sistem Pengaduan Sekolah
    </div>
</div>

<script>
    const togglePassword = document.getElementById('togglePassword');
    const password = document.getElementById('password');

    if (togglePassword && password) {
        togglePassword.addEventListener('click', function() {
            const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
            password.setAttribute('type', type);
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });
    }
</script>

</body>
</html>