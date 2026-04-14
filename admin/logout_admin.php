<?php
session_start();

include '../config/koneksi.php';
include '../config/log.php';

// SIMPAN DATA SEBELUM SESSION DIHAPUS //
$id_pengguna = $_SESSION['id_pengguna'] ?? null;
$id_admin    = $_SESSION['id_admin'] ?? null;

// SIMPAN LOG //
tambahLog($id_pengguna, $id_admin, "Logout");

// HAPUS SESSION //
session_destroy();
 
// REDIRECT //
header("Location: login_admin.php");
exit;
?>