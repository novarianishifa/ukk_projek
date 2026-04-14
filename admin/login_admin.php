<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/log.php';

// CEK SUDAH LOGIN //
if (isset($_SESSION['id_admin'])) {
    header("Location: dashboard.php");
    exit;
}

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];

    $query = mysqli_query($conn, "SELECT * FROM admin WHERE username='$username'");
    $data  = mysqli_fetch_assoc($query);

    if ($data) {
        if (password_verify($password, $data['password'])) {

            // SESSION //
            $_SESSION['id_admin']   = $data['id_admin'];
            $_SESSION['username']   = $data['username'];  // Ganti dari nama_admin ke username
            $_SESSION['nama_admin'] = $data['nama_admin']; // Tetap simpan nama untuk tampilan

            // SIMPAN LOG //
            tambahLog(null, $data['id_admin'], "Admin login");

            header("Location: dashboard.php");
            exit;

        } else {
            $error = "Password salah!";
        }
    } else {
        $error = "Username tidak ditemukan!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login Admin | LaporSarana</title>

<!-- CSS External -->
<link rel="stylesheet" href="../css/login_admin.css">

<!-- Font Awesome CDN -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body>

<div class="login-wrapper">
    <div class="login-card">

        <!-- HEADER -->
        <div class="card-header">
            <div class="logo">
                <i class="fa fa-clipboard"></i>
            </div>
            <h2>LaporSarana</h2>
            <small>Portal Administrator</small>
        </div>

        <!-- FORM -->
        <div class="card-form">
            <?php if (isset($error)): ?>
                <div style="background:#fee;color:#c00;padding:10px;border-radius:8px;margin-bottom:15px;">
                    <?= $error ?>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label>Username</label>
                    <div class="input-wrapper">
                        <i class="fa fa-user input-icon"></i>
                        <input type="text" name="username" placeholder="Masukkan username" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <div class="input-wrapper">
                        <i class="fa fa-lock input-icon"></i>
                        <input type="password" name="password" id="passwordInput" placeholder="Masukkan password" required>
                        <span class="toggle-password" onclick="togglePassword()">
                            <i class="fa fa-eye-slash" id="toggleIcon"></i>
                        </span>
                    </div>
                </div>

                <button type="submit" name="login" class="btn-login">
                    Login
                </button>
            </form>
        </div>

        <!-- FOOTER -->
        <div class="card-footer">
            Sistem Informasi Pengaduan Sarana & Prasarana
        </div>

    </div>
</div>

<script>
function togglePassword(){
    let input = document.getElementById("passwordInput");
    let icon = document.getElementById("toggleIcon");

    if(input.type === "password"){
        input.type = "text";
        icon.classList.replace("fa-eye-slash","fa-eye");
    }else{
        input.type = "password";
        icon.classList.replace("fa-eye","fa-eye-slash");
    }
}
</script>

</body>
</html>