<?php
session_start();
include '../config/koneksi.php';
require_once '../config/log.php'; // TAMBAHKAN INI

if (!isset($_SESSION['id_admin'])) {
    header("Location: login_admin.php");
    exit;
}

$id_admin = $_SESSION['id_admin'];
$nama_admin = $_SESSION['nama_admin'] ?? 'Administrator';

/* ================= DATA ================= */
$users = [];

// Ambil data dari tabel pengguna
$q = mysqli_query($conn, "SELECT id_pengguna AS id, nama, email, nisn, nip, kelas, role, status FROM pengguna");
while ($r = mysqli_fetch_assoc($q)) {
    $r['source'] = 'pengguna';
    $users[] = $r;
}

// Ambil data dari tabel admin (hanya untuk ditampilkan)
$q_admin = mysqli_query($conn, "SELECT id_admin AS id, username AS nama, email, 'admin' AS role, status FROM admin");
while ($r = mysqli_fetch_assoc($q_admin)) {
    $r['source'] = 'admin';
    $r['nisn'] = '-';
    $r['nip'] = '-';
    $r['kelas'] = '-';
    $users[] = $r;
}

/* ================= TAMBAH PENGGUNA ================= */
if (isset($_POST['tambah'])) {
    $source = $_POST['source'];
    
    if ($source == 'admin') {
        $nama = mysqli_real_escape_string($conn, $_POST['nama']);
        $email = mysqli_real_escape_string($conn, $_POST['email']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $status = 'aktif';
        
        $stmt = mysqli_prepare($conn, "INSERT INTO admin (username, email, password, status) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssss", $nama, $email, $password, $status);
        
        if (mysqli_stmt_execute($stmt)) {
            // TAMBAH LOG AKTIVITAS
            $aktivitas = "Menambahkan admin baru: " . $nama . " (Email: " . $email . ")";
            tambahLog(null, $id_admin, $aktivitas);
            $_SESSION['success'] = "tambah";
        }
        mysqli_stmt_close($stmt);
    } 
    else {
        $nama = mysqli_real_escape_string($conn, $_POST['nama']);
        $email = mysqli_real_escape_string($conn, $_POST['email']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $role = mysqli_real_escape_string($conn, $_POST['role']);
        $status = 'aktif';
        
        $nisn = ($role == 'siswa') ? mysqli_real_escape_string($conn, $_POST['nisn']) : NULL;
        $nip  = ($role == 'guru' || $role == 'staff') ? mysqli_real_escape_string($conn, $_POST['nip']) : NULL;
        $kelas = ($role == 'siswa') ? mysqli_real_escape_string($conn, $_POST['kelas']) : NULL;
        
        $stmt = mysqli_prepare($conn, "INSERT INTO pengguna (nama, email, password, role, status, nisn, nip, kelas) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssssssss", $nama, $email, $password, $role, $status, $nisn, $nip, $kelas);
        
        if (mysqli_stmt_execute($stmt)) {
            // TAMBAH LOG AKTIVITAS
            $role_text = ($role == 'siswa') ? 'Siswa' : (($role == 'guru') ? 'Guru' : 'Staff');
            $aktivitas = "Menambahkan pengguna baru: " . $nama . " (Role: " . $role_text . ", Email: " . $email . ")";
            tambahLog(null, $id_admin, $aktivitas);
            $_SESSION['success'] = "tambah";
        }
        mysqli_stmt_close($stmt);
    }
    
    header("Location: data_pengguna.php");
    exit;
}

/* ================= EDIT PENGGUNA ================= */
if (isset($_POST['edit'])) {
    $id = $_POST['id'];
    $nama = mysqli_real_escape_string($conn, $_POST['nama']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $role = mysqli_real_escape_string($conn, $_POST['role']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);

    // Ambil data lama untuk log
    $query_old = mysqli_query($conn, "SELECT nama, email, role FROM pengguna WHERE id_pengguna='$id'");
    $old_data = mysqli_fetch_assoc($query_old);
    $nama_lama = $old_data['nama'];
    $email_lama = $old_data['email'];
    $role_lama = $old_data['role'];

    $nisn = ($role == 'siswa') ? mysqli_real_escape_string($conn, $_POST['nisn']) : NULL;
    $nip  = ($role == 'guru' || $role == 'staff') ? mysqli_real_escape_string($conn, $_POST['nip']) : NULL;
    $kelas = ($role == 'siswa') ? mysqli_real_escape_string($conn, $_POST['kelas']) : NULL;

    $stmt = mysqli_prepare($conn,
        "UPDATE pengguna SET nama=?, email=?, role=?, status=?, nisn=?, nip=?, kelas=? WHERE id_pengguna=?"
    );

    mysqli_stmt_bind_param($stmt, "sssssssi",
        $nama, $email, $role, $status, $nisn, $nip, $kelas, $id
    );

    if (mysqli_stmt_execute($stmt)) {
        // TAMBAH LOG AKTIVITAS
        $perubahan = [];
        if ($nama_lama != $nama) $perubahan[] = "Nama: $nama_lama → $nama";
        if ($email_lama != $email) $perubahan[] = "Email: $email_lama → $email";
        if ($role_lama != $role) $perubahan[] = "Role: $role_lama → $role";
        
        $aktivitas = "Mengedit pengguna: " . $nama_lama;
        if (!empty($perubahan)) {
            $aktivitas .= " (" . implode(", ", $perubahan) . ")";
        }
        tambahLog(null, $id_admin, $aktivitas);
        $_SESSION['success'] = "edit";
    }
    mysqli_stmt_close($stmt);

    header("Location: data_pengguna.php");
    exit;
}

/* ================= UBAH STATUS ================= */
if (isset($_POST['ubah_status'])) {
    $id = $_POST['id'];
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $source = $_POST['source'];
    $nama_pengguna = "";
    
    if ($source == 'admin') {
        // Ambil nama admin untuk log
        $query_old = mysqli_query($conn, "SELECT username FROM admin WHERE id_admin='$id'");
        $old_data = mysqli_fetch_assoc($query_old);
        $nama_pengguna = $old_data['username'];
        
        $stmt = mysqli_prepare($conn, "UPDATE admin SET status=? WHERE id_admin=?");
        mysqli_stmt_bind_param($stmt, "si", $status, $id);
        
        if (mysqli_stmt_execute($stmt)) {
            // TAMBAH LOG AKTIVITAS
            $status_text = ($status == 'aktif') ? 'Aktif' : 'Nonaktif';
            $aktivitas = "Mengubah status admin: " . $nama_pengguna . " menjadi " . $status_text;
            tambahLog(null, $id_admin, $aktivitas);
            $_SESSION['success'] = "status";
        }
        mysqli_stmt_close($stmt);
    } 
    else {
        // Ambil nama pengguna untuk log
        $query_old = mysqli_query($conn, "SELECT nama FROM pengguna WHERE id_pengguna='$id'");
        $old_data = mysqli_fetch_assoc($query_old);
        $nama_pengguna = $old_data['nama'];
        
        $stmt = mysqli_prepare($conn, "UPDATE pengguna SET status=? WHERE id_pengguna=?");
        mysqli_stmt_bind_param($stmt, "si", $status, $id);
        
        if (mysqli_stmt_execute($stmt)) {
            // TAMBAH LOG AKTIVITAS
            $status_text = ($status == 'aktif') ? 'Aktif' : 'Nonaktif';
            $aktivitas = "Mengubah status pengguna: " . $nama_pengguna . " menjadi " . $status_text;
            tambahLog(null, $id_admin, $aktivitas);
            $_SESSION['success'] = "status";
        }
        mysqli_stmt_close($stmt);
    }
    
    header("Location: data_pengguna.php");
    exit;
}

// Hitung statistik
$total_pengguna = count(array_filter($users, fn($u) => $u['source'] == 'pengguna'));
$total_admin = count(array_filter($users, fn($u) => $u['source'] == 'admin'));
$total_user = count($users);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes, viewport-fit=cover">
    <title>Kelola User | LaporSarana Admin</title>
    
    <!-- CSS External -->
    <link rel="stylesheet" href="../css/data_pengguna.css">
    
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Google Fonts - Poppins -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        /* CSS untuk toggle password */
        .password-wrapper {
            position: relative;
            width: 100%;
        }
        
        .password-wrapper .form-control {
            padding-right: 45px;
        }
        
        .toggle-password {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: #64748b;
            font-size: 16px;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            z-index: 10;
        }
        
        .toggle-password:hover {
            color: #4361ee;
        }
        
        .toggle-password:focus {
            outline: none;
        }
    </style>
</head>
<body>

<!-- Menu Toggle Untuk Mobile -->
<div class="menu-toggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</div>
<div class="overlay" id="overlay" onclick="toggleSidebar()"></div>

<!-- SIDEBAR -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <h2><i class="fa-regular fa-message"></i> LaporSarana</h2>
        <p>
            <i class="fa-solid fa-crown"></i>
            Admin Panel
            <i class="fa-solid fa-crown"></i>
        </p>
    </div>

    <div class="sidebar-menu">
        <a href="dashboard.php">
            <i class="fa-solid fa-gauge"></i>
            Dashboard
        </a>
        <a href="kategori.php">
            <i class="fa-solid fa-layer-group"></i>
            Data Kategori
        </a>
        <a href="data_pengaduan.php">
            <i class="fa-solid fa-file-lines"></i>
            Data Pengaduan
        </a>
        <a href="laporan_admin.php">
            <i class="fa-solid fa-chart-line"></i>
            Laporan
        </a>
        <a href="data_pengguna.php" class="active">
            <i class="fa-solid fa-users"></i>
            Kelola User
        </a>
        <a href="log_aktivitas.php">
            <i class="fa-solid fa-clock-rotate-left"></i>
            Log Aktivitas
        </a>
        <a href="logout_admin.php" class="logout">
            <i class="fa-solid fa-right-from-bracket"></i>
            Logout
        </a>
    </div>
</div>

<!-- MAIN CONTENT -->
<div class="main">
    <!-- Header -->
    <div class="header">
        <div class="header-left">
            <h1>
                <i class="fa-solid fa-users"></i>
                Kelola User
            </h1>
            <p>Selamat datang, <?= htmlspecialchars($nama_admin) ?></p>
        </div>
        <div class="admin-profile">
            <div class="admin-info">
                <div class="admin-name"><?= htmlspecialchars($nama_admin) ?></div>
                <div class="admin-role">Administrator</div>
            </div>
            <div class="admin-avatar">
                <i class="fa-regular fa-user"></i>
            </div>
        </div>
    </div>

    <!-- Notifikasi Sukses -->
    <?php if(isset($_SESSION['success'])): ?>
    <div class="notification" id="notif">
        <i class="fas fa-check-circle"></i>
        <?php 
            if($_SESSION['success'] == 'tambah') echo "Pengguna berhasil ditambahkan!";
            elseif($_SESSION['success'] == 'edit') echo "Data pengguna berhasil diperbarui!";
            elseif($_SESSION['success'] == 'status') echo "Status berhasil diubah!";
        ?>
    </div>
    <?php unset($_SESSION['success']); ?>
    <script>setTimeout(() => { let n = document.getElementById('notif'); if(n) n.remove(); }, 3000);</script>
    <?php endif; ?>

    <!-- Stats Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fa-solid fa-users"></i>
            </div>
            <div class="stat-info">
                <h3>Total User</h3>
                <p><?= number_format($total_user, 0, ',', '.') ?></p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fa-solid fa-user-shield"></i>
            </div>
            <div class="stat-info">
                <h3>Admin</h3>
                <p><?= number_format($total_admin, 0, ',', '.') ?></p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fa-solid fa-user"></i>
            </div>
            <div class="stat-info">
                <h3>Pengguna</h3>
                <p><?= number_format($total_pengguna, 0, ',', '.') ?></p>
            </div>
        </div>
    </div>

    <!-- Table Section -->
    <div class="table-section">
        <div class="table-header">
            <h3>
                <i class="fa-solid fa-clipboard-list"></i>
                Daftar User
            </h3>
            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchInput" placeholder="Cari nama, email...">
                </div>
                <button class="btn-tambah" onclick="openTambahModal()">
                    <i class="fas fa-user-plus"></i> Tambah Pengguna
                </button>
            </div>
        </div>

        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th><i class="fa-regular fa-hashtag"></i> No</th>
                        <th><i class="fa-solid fa-user"></i> Nama</th>
                        <th><i class="fa-solid fa-envelope"></i> Email</th>
                        <th><i class="fa-solid fa-tag"></i> Role</th>
                        <th><i class="fa-solid fa-id-card"></i> NISN / NIP</th>
                        <th><i class="fa-solid fa-circle"></i> Status</th>
                        <th><i class="fa-solid fa-gear"></i> Aksi</th>
                    </tr>
                </thead>
                <tbody id="userTableBody">
                    <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 50px;">
                            <div class="empty-state">
                                <i class="fa-regular fa-folder-open fa-2x"></i>
                                <p>Belum ada data user</p>
                                <button class="btn-tambah" onclick="openTambahModal()" style="margin-top: 10px;">Tambah User Pertama</button>
                            </div>
                        </td>
                    </tr>
                    <?php else: foreach ($users as $index => $user): ?>
                    <tr>
                        <td><i class="fa-regular fa-hashtag" style="color: #0061a8; opacity: 0.5;"></i> <?= $index + 1 ?></td>
                        <td><strong><?= htmlspecialchars($user['nama']) ?></strong></td>
                        <td><?= htmlspecialchars($user['email']) ?></td>
                        <td>
                            <?php if ($user['source'] == 'admin'): ?>
                                <span class="badge-admin">
                                    <i class="fas fa-shield-alt"></i> Admin
                                </span>
                            <?php else: ?>
                                <span class="badge-<?= $user['role'] == 'siswa' ? 'siswa' : 'guru' ?>">
                                    <i class="fas <?= $user['role'] == 'siswa' ? 'fa-user-graduate' : 'fa-chalkboard-user' ?>"></i>
                                    <?= ucfirst($user['role']) ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php
                            if ($user['source'] == 'admin') {
                                echo '-';
                            } elseif ($user['role'] == 'siswa') {
                                echo htmlspecialchars($user['nisn'] ?? '-');
                            } elseif ($user['role'] == 'guru' || $user['role'] == 'staff') {
                                echo htmlspecialchars($user['nip'] ?? '-');
                            } else {
                                echo '-';
                            }
                            ?>
                        </td>
                        <td>
                            <span class="status-badge status-<?= strtolower($user['status'] ?? 'aktif') ?>">
                                <i class="fas <?= ($user['status'] ?? 'aktif') == 'aktif' ? 'fa-check-circle' : 'fa-ban' ?>"></i>
                                <?= ($user['status'] ?? 'aktif') == 'aktif' ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <?php if ($user['source'] == 'pengguna'): ?>
                                    <button class="btn-action btn-edit" onclick="openEdit(
                                        '<?= $user['id'] ?>',
                                        '<?= htmlspecialchars($user['nama'], ENT_QUOTES) ?>',
                                        '<?= htmlspecialchars($user['email'], ENT_QUOTES) ?>',
                                        '<?= $user['role'] ?>',
                                        '<?= addslashes($user['nisn'] ?? '') ?>',
                                        '<?= addslashes($user['nip'] ?? '') ?>',
                                        '<?= addslashes($user['kelas'] ?? '') ?>',
                                        '<?= $user['status'] ?? ['aktif'] ?? 'aktif' ?>'
                                    )">
                                        <i class="fa-regular fa-pen-to-square"></i> Edit
                                    </button>
                                <?php endif; ?>
                                <button class="btn-action btn-status" onclick="openStatusModal(
                                    '<?= $user['id'] ?>',
                                    '<?= htmlspecialchars($user['nama'], ENT_QUOTES) ?>',
                                    '<?= $user['status'] ?? 'aktif' ?>',
                                    '<?= $user['source'] ?>'
                                )">
                                    <i class="fas fa-toggle-on"></i> Status
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ================= MODAL TAMBAH (DENGAN TOGGLE PASSWORD) ================= -->
<div id="tambahModal" class="modal">
    <div class="modal-content">
        <form method="POST">
            <div class="modal-header">
                <h3><i class="fas fa-user-plus"></i> Tambah Pengguna</h3>
                <span class="close" onclick="closeTambahModal()">&times;</span>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label><i class="fas fa-user-tag"></i> Tipe Pengguna</label>
                    <select name="source" id="tambah_source" class="form-control" onchange="toggleTambahForm()" required>
                        <option value="siswa">Siswa</option>
                        <option value="guru">Guru</option>
                        <option value="staff">Staff</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Nama Lengkap</label>
                    <input type="text" name="nama" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-envelope"></i> Email</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                
                <div id="tambah_form_siswa">
                    <div class="form-group">
                        <label><i class="fas fa-id-card"></i> NISN</label>
                        <input type="text" name="nisn" class="form-control" placeholder="Nomor Induk Siswa Nasional">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-building"></i> Kelas</label>
                        <input type="text" name="kelas" class="form-control" placeholder="Contoh: XII RPL 2">
                    </div>
                    <input type="hidden" name="role" value="siswa">
                </div>
                
                <div id="tambah_form_guru" style="display: none;">
                    <div class="form-group">
                        <label><i class="fas fa-id-card"></i> NIP</label>
                        <input type="text" name="nip" class="form-control" placeholder="Nomor Induk Pegawai">
                    </div>
                    <input type="hidden" name="role" value="guru">
                </div>
                
                <div id="tambah_form_staff" style="display: none;">
                    <div class="form-group">
                        <label><i class="fas fa-id-card"></i> NIP</label>
                        <input type="text" name="nip" class="form-control" placeholder="Nomor Induk Pegawai">
                    </div>
                    <input type="hidden" name="role" value="staff">
                </div>
                
                <div id="tambah_form_admin" style="display: none;">
                    <input type="hidden" name="role" value="admin">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-lock"></i> Password</label>
                    <div class="password-wrapper">
                        <input type="password" name="password" id="password_tambah" class="form-control" required>
                        <button type="button" class="toggle-password" onclick="togglePassword('password_tambah')">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <small class="form-hint">Minimal 6 karakter</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closeTambahModal()">Batal</button>
                <button type="submit" name="tambah" class="btn-save">
                    <i class="fas fa-save"></i> Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ================= MODAL EDIT ================= -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <form method="POST">
            <div class="modal-header">
                <h3><i class="fas fa-pen"></i> Edit Pengguna</h3>
                <span class="close" onclick="closeEditModal()">&times;</span>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="edit_id">
                
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Nama Lengkap</label>
                    <input type="text" name="nama" id="edit_nama" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-envelope"></i> Email</label>
                    <input type="email" name="email" id="edit_email" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Role</label>
                    <select name="role" id="edit_role" class="form-control" onchange="toggleRoleFields()" required>
                        <option value="siswa">Siswa</option>
                        <option value="guru">Guru</option>
                        <option value="staff">Staff</option>
                    </select>
                </div>
                
                <div id="edit_boxSiswa">
                    <div class="form-group">
                        <label><i class="fas fa-id-card"></i> NISN</label>
                        <input type="text" name="nisn" id="edit_nisn" class="form-control">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-building"></i> Kelas</label>
                        <input type="text" name="kelas" id="edit_kelas" class="form-control">
                    </div>
                </div>
                
                <div id="edit_boxGuru" style="display: none;">
                    <div class="form-group">
                        <label><i class="fas fa-id-card"></i> NIP</label>
                        <input type="text" name="nip" id="edit_nip" class="form-control">
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-circle"></i> Status</label>
                    <select name="status" id="edit_status" class="form-control" required>
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closeEditModal()">Batal</button>
                <button type="submit" name="edit" class="btn-save">
                    <i class="fas fa-save"></i> Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ================= MODAL STATUS ================= -->
<div id="statusModal" class="modal">
    <div class="modal-content">
        <form method="POST">
            <div class="modal-header">
                <h3><i class="fas fa-toggle-on"></i> Ubah Status</h3>
                <span class="close" onclick="closeStatusModal()">&times;</span>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="status_id">
                <input type="hidden" name="source" id="status_source">
                
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Nama Pengguna</label>
                    <input type="text" id="status_nama" class="form-control" readonly>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-circle"></i> Status Akun</label>
                    <select name="status" id="status_value" class="form-control" required>
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>
                
                <div class="alert-info">
                    <i class="fas fa-info-circle"></i>
                    <small>Mengubah status menjadi nonaktif akan membuat user tidak bisa login, namun datanya tetap tersimpan.</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closeStatusModal()">Batal</button>
                <button type="submit" name="ubah_status" class="btn-save">
                    <i class="fas fa-save"></i> Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Toggle password visibility
function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    const button = input.nextElementSibling;
    const icon = button.querySelector('i');
    
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

// Toggle sidebar untuk mobile //
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('overlay');
    
    sidebar.classList.toggle('active');
    overlay.classList.toggle('active');
    
    if (sidebar.classList.contains('active')) {
        document.body.style.overflow = 'hidden';
    } else {
        document.body.style.overflow = '';
    }
}

// Tutup sidebar saat resize ke ukuran desktop //
window.addEventListener('resize', function() {
    if (window.innerWidth > 768) {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('overlay');
        sidebar.classList.remove('active');
        overlay.classList.remove('active');
        document.body.style.overflow = '';
    }
});

// ================= MODAL TAMBAH ================= //
function openTambahModal() {
    document.getElementById('tambahModal').classList.add('show');
    document.body.style.overflow = 'hidden';
    toggleTambahForm();
}

function closeTambahModal() {
    document.getElementById('tambahModal').classList.remove('show');
    document.body.style.overflow = '';
}

function toggleTambahForm() {
    let source = document.getElementById('tambah_source').value;
    
    document.getElementById('tambah_form_siswa').style.display = 'none';
    document.getElementById('tambah_form_guru').style.display = 'none';
    document.getElementById('tambah_form_staff').style.display = 'none';
    document.getElementById('tambah_form_admin').style.display = 'none';
    
    if (source === 'siswa') {
        document.getElementById('tambah_form_siswa').style.display = 'block';
    } else if (source === 'guru') {
        document.getElementById('tambah_form_guru').style.display = 'block';
    } else if (source === 'staff') {
        document.getElementById('tambah_form_staff').style.display = 'block';
    } else if (source === 'admin') {
        document.getElementById('tambah_form_admin').style.display = 'block';
    }
}

// ================= MODAL EDIT ================= //
function openEdit(id, nama, email, role, nisn, nip, kelas, status) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_nama').value = nama;
    document.getElementById('edit_email').value = email;
    document.getElementById('edit_role').value = role;
    document.getElementById('edit_nisn').value = nisn;
    document.getElementById('edit_nip').value = nip;
    document.getElementById('edit_kelas').value = kelas;
    document.getElementById('edit_status').value = status;
    
    toggleRoleFields();
    document.getElementById('editModal').classList.add('show');
    document.body.style.overflow = 'hidden';
}

function closeEditModal() {
    document.getElementById('editModal').classList.remove('show');
    document.body.style.overflow = '';
}

function toggleRoleFields() {
    let role = document.getElementById('edit_role').value;
    let boxSiswa = document.getElementById('edit_boxSiswa');
    let boxGuru = document.getElementById('edit_boxGuru');
    
    if (role === 'siswa') {
        boxSiswa.style.display = 'block';
        boxGuru.style.display = 'none';
    } else {
        boxSiswa.style.display = 'none';
        boxGuru.style.display = 'block';
    }
}

// ================= MODAL STATUS ================= //
function openStatusModal(id, nama, status, source) {
    document.getElementById('status_id').value = id;
    document.getElementById('status_nama').value = nama;
    document.getElementById('status_value').value = status;
    document.getElementById('status_source').value = source;
    
    document.getElementById('statusModal').classList.add('show');
    document.body.style.overflow = 'hidden';
}

function closeStatusModal() {
    document.getElementById('statusModal').classList.remove('show');
    document.body.style.overflow = '';
}

// Search functionality //
document.getElementById('searchInput').addEventListener('keyup', function() {
    const filter = this.value.toLowerCase();
    const rows = document.querySelectorAll('#userTableBody tr');
    rows.forEach(row => {
        if (row.cells) {
            const text = (row.cells[1]?.innerText + ' ' + row.cells[2]?.innerText).toLowerCase();
            row.style.display = text.includes(filter) ? '' : 'none';
        }
    });
});

// Close modal when clicking outside //
window.onclick = function(event) {
    if (event.target.classList && event.target.classList.contains('modal')) {
        event.target.classList.remove('show');
        document.body.style.overflow = '';
    }
};
</script>

</body>
</html>