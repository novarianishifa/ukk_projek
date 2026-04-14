<?php
// Panggil koneksi database (di folder yang sama) //
require_once __DIR__ . '/koneksi.php';

function tambahLog($id_pengguna = null, $id_admin = null, $aktivitas = "")
{
    global $conn;

    // Escape string untuk menghindari SQL injection //
    $aktivitas = mysqli_real_escape_string($conn, $aktivitas);
    
    // Handle NULL values dengan benar
    $id_pengguna_sql = ($id_pengguna !== null && $id_pengguna !== 'null' && $id_pengguna != '') ? "'$id_pengguna'" : "NULL";
    $id_admin_sql    = ($id_admin !== null && $id_admin !== 'null' && $id_admin != '') ? "'$id_admin'" : "NULL";

    $query = "INSERT INTO log_aktivitas (id_pengguna, id_admin, aktivitas, waktu)
              VALUES ($id_pengguna_sql, $id_admin_sql, '$aktivitas', NOW())";

    $result = mysqli_query($conn, $query);
    
    if (!$result) {
        error_log("Error tambahLog: " . mysqli_error($conn));
    }
    
    return $result;
}
?>