<?php
session_start();

require_once __DIR__ . '/../config/log.php';

// SIMPAN DATA SEBELUM DIHAPUS
$id_pengguna = $_SESSION['id_pengguna'] ?? null;
$id_admin    = $_SESSION['id_admin'] ?? null;

// SIMPAN LOG
tambahLog($id_pengguna, $id_admin, "Logout");

// HAPUS SEMUA SESSION
session_unset();   // 🔥 ini penting
session_destroy();

// REDIRECT KE LOGIN
header("Location: ../pengguna/login.php");  
exit;
?>