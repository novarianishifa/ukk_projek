<?php
session_start();
include '../config/koneksi.php';
require_once '../config/log.php'; 

// CEK LOGIN ADMIN //
if (!isset($_SESSION['id_admin'])) {
    header("Location: login_admin.php");
    exit;
}

// UPDATE STATUS + LOG + NOTIF //
if (isset($_POST['update_status'])) {
    $id_pengaduan = $_POST['id_pengaduan'];
    $status_baru  = $_POST['status'];
    $status_lama  = $_POST['status_lama'];

    // UPDATE STATUS PENGADUAN
    mysqli_query(
        $conn,
        "UPDATE pengaduan 
         SET status='$status_baru' 
         WHERE id_pengaduan='$id_pengaduan'"
    );

    //  AMBIL DATA PENGADUAN //
    $query_pengaduan = mysqli_query($conn, "SELECT id_pengguna, deskripsi FROM pengaduan WHERE id_pengaduan='$id_pengaduan'");
    $data_pengaduan = mysqli_fetch_assoc($query_pengaduan);

    $id_pengguna = $data_pengaduan['id_pengguna'];
    $deskripsi_singkat = substr($data_pengaduan['deskripsi'], 0, 50) . '...';

    // LOG AKTIVITAS //
    $id_admin = $_SESSION['id_admin'];
    $aktivitas = "Mengubah status pengaduan \"$deskripsi_singkat\" dari $status_lama ke $status_baru";

    tambahLog(null, $id_admin, $aktivitas);
    
    // NOTIFIKASI //
    if ($status_lama != $status_baru) {
        $judul = "";
        $pesan = "";
        $jenis = "info";

        if ($status_baru == 'Diproses') {
            $judul = "✅ Pengaduan Diproses";
            $pesan = "Pengaduan \"$deskripsi_singkat\" sedang diproses oleh admin.";
            $jenis = "warning";
        } elseif ($status_baru == 'Selesai') {
            $judul = "🎉 Pengaduan Selesai";
            $pesan = "Pengaduan \"$deskripsi_singkat\" telah selesai diproses.";
            $jenis = "success";
        } elseif ($status_baru == 'Menunggu') {
            $judul = "⏳ Status Pengaduan Berubah";
            $pesan = "Pengaduan \"$deskripsi_singkat\" dikembalikan ke Menunggu.";
            $jenis = "info";
        }

        if (!empty($judul)) {
            mysqli_query($conn, 
                "INSERT INTO notifikasi (id_pengguna, id_pengaduan, judul, pesan, jenis) 
                 VALUES ('$id_pengguna', '$id_pengaduan', '$judul', '$pesan', '$jenis')"
            );
        }
    }

    header("Location: data_pengaduan.php?notifikasi=1");
    exit;
}


// AMBIL DATA PENGADUAN //
$query = mysqli_query(
    $conn,
    "SELECT p.*, k.nama_kategori 
     FROM pengaduan p
     LEFT JOIN kategori k ON p.id_kategori = k.id_kategori
     ORDER BY p.tanggal DESC"
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes, viewport-fit=cover">
    <title>Data Pengaduan | LaporSarana</title>
    
    <!-- CSS External -->
    <link rel="stylesheet" href="../css/data_pengaduan.css">
    
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Google Fonts - Poppins -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>

<!-- Menu toggle untuk mobile -->
<div class="menu-toggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</div>
<div class="overlay" id="overlay" onclick="toggleSidebar()"></div>

<!-- Sidebar -->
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
        <a href="data_pengaduan.php" class="active">
            <i class="fa-solid fa-file-lines"></i>
            Data Pengaduan
        </a>
        <a href="laporan_admin.php">
            <i class="fa-solid fa-chart-line"></i>
            Laporan
        </a>
        <a href="data_pengguna.php">
            <i class="fa-solid fa-users"></i>
            Kelola User
        </a>
        <a href="log_aktivitas.php">
            <i class="fa-solid fa-clock-rotate-left"></i>
            Log Aktivitas
        </a>
        <a href="logout.php" class="logout">
            <i class="fa-solid fa-right-from-bracket"></i>
            Logout
        </a>
    </div>
</div>

<!-- CONTENT -->
<div class="content">
    <!-- Header -->
    <div class="header">
        <div class="header-left">
            <h1>
                <i class="fa-solid fa-file-lines"></i>
                Data Pengaduan
            </h1>
            <p><i class="fa-solid fa-inbox"></i> Kelola semua pengaduan yang masuk</p>
        </div>
        <div class="admin-profile">
            <div class="admin-info">
                <div class="admin-name"><?= $_SESSION['nama_admin'] ?? 'Admin' ?></div>
                <div class="admin-role">Administrator</div>
            </div>
            <div class="admin-avatar">
                <i class="fa-regular fa-user"></i>
            </div>
        </div>
    </div>

    <!-- Notifikasi -->
    <?php if (isset($_GET['notifikasi'])): ?>
    <div class="notification show" id="notification">
        <i class="fa-regular fa-circle-check"></i>
        <span>Status pengaduan berhasil diubah! Notifikasi telah dikirim ke siswa.</span>
        <i class="fa-regular fa-xmark close" onclick="this.parentElement.classList.remove('show')"></i>
    </div>
    <?php endif; ?>

    <!-- CONTENT CARD -->
    <div class="content-card">
        <div class="content-header">
            <h3>
                <i class="fa-solid fa-list"></i>
                Daftar Pengaduan Siswa
            </h3>
            <div class="search-box">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="searchInput" placeholder="Cari pengaduan...">
                <i class="fa-solid fa-filter" style="cursor: pointer;" onclick="alert('Fitur filter akan segera hadir!')"></i>
            </div>
        </div>

        <div class="table-container">
            <table id="dataTable">
                <thead>
                    <tr>
                        <th><i class="fa-regular fa-hashtag"></i> No</th>
                        <th><i class="fa-regular fa-user"></i> Nama Siswa</th>
                        <th><i class="fa-solid fa-tag"></i> Kategori</th>
                        <th><i class="fa-regular fa-message"></i> Deskripsi</th>
                        <th><i class="fa-regular fa-calendar"></i> Tanggal</th>
                        <th><i class="fa-solid fa-chart-simple"></i> Status</th>
                        <th><i class="fa-solid fa-gear"></i> Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $no = 1;
                    while ($row = mysqli_fetch_assoc($query)) {
                        $status_class = strtolower($row['status']);
                    ?>
                    <tr>
                        <td><i class="fa-regular fa-hashtag" style="color: #0061a8; opacity: 0.5;"></i> <?= $no++ ?></td>
                        <td><i class="fa-regular fa-user" style="color: #0061a8;"></i> <?= htmlspecialchars($row['nama']) ?></td>
                        <td>
                            <?php if (!empty($row['nama_kategori'])): ?>
                                <span class="kategori-badge">
                                    <i class="fa-solid fa-tag"></i>
                                    <?= htmlspecialchars($row['nama_kategori']) ?>
                                </span>
                            <?php else: ?>
                                <span style="color: #94a3b8;"><i class="fa-regular fa-minus"></i> Tidak ada</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <i class="fa-solid fa-quote-left" style="color: #0061a8; opacity: 0.5;"></i>
                            <?= htmlspecialchars(substr($row['deskripsi'], 0, 50)) . (strlen($row['deskripsi']) > 50 ? '...' : '') ?>
                        </td>
                        <td><i class="fa-regular fa-calendar"></i> <?= date('d/m/Y', strtotime($row['tanggal'])) ?></td>
                        <td>
                            <form method="POST" class="status-form" onsubmit="return false;">
                                <input type="hidden" name="id_pengaduan" value="<?= $row['id_pengaduan'] ?>">
                                <input type="hidden" name="status_lama" value="<?= $row['status'] ?>">
                                <select name="status"
                                        class="status-select status-<?= $status_class ?>"
                                        onchange="confirmStatusChange(this, '<?= $row['status'] ?>')">
                                    <option value="Menunggu" <?= $row['status']=='Menunggu'?'selected':'' ?>>
                                        ⏳ Menunggu
                                    </option>
                                    <option value="Diproses" <?= $row['status']=='Diproses'?'selected':'' ?>>
                                        🔄 Diproses
                                    </option>
                                    <option value="Selesai" <?= $row['status']=='Selesai'?'selected':'' ?>>
                                        ✅ Selesai
                                    </option>
                                </select>
                                <input type="hidden" name="update_status">
                            </form>
                         </td>
                        <td>
                            <a href="detail.php?id=<?= $row['id_pengaduan'] ?>"
                               class="btn-detail">
                                <i class="fa-regular fa-eye"></i>
                                Detail
                            </a>
                         </td>
                     </tr>
                    <?php } ?>

                    <?php if (mysqli_num_rows($query) == 0) { ?>
                     <tr>
                        <td colspan="7">
                            <div class="empty-state">
                                <i class="fa-regular fa-inbox"></i>
                                <p><i class="fa-regular fa-face-frown"></i> Belum ada data pengaduan</p>
                            </div>
                          </td>
                      </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi -->
<div class="modal-overlay" id="confirmModal">
    <div class="modal-content">
        <div class="modal-icon" id="modalIcon">
            <i class="fa-regular fa-circle-question"></i>
        </div>
        <h4 id="modalTitle">Konfirmasi Ubah Status</h4>
        <p id="modalMessage">Apakah Anda yakin ingin mengubah status pengaduan ini?</p>
        <div class="modal-actions">
            <button class="btn-yes" id="confirmYes">
                <i class="fa-solid fa-check"></i> Ya, Ubah
            </button>
            <button class="btn-no" onclick="closeModal()">
                <i class="fa-solid fa-xmark"></i> Batal
            </button>
        </div>
    </div>
</div>

<script>
// Toggle Sidebar Untuk Mobile //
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

// Tutup Sidebar Saat Resize ke ukuran desktop //
window.addEventListener('resize', function() {
    if (window.innerWidth > 768) {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('overlay');
        sidebar.classList.remove('active');
        overlay.classList.remove('active');
        document.body.style.overflow = '';
    }
});

// Data Uuntuk Modal Konfirmasi // 
let currentForm = null;
let currentSelect = null;
let oldValue = '';

// Fungsi untuk konfirmasi perubahan status
function confirmStatusChange(select, oldStatus) {
    const newStatus = select.value;
    
    if (newStatus === oldStatus) return;
    
    currentForm = select.closest('form');
    currentSelect = select;
    oldValue = oldStatus;
    
    const modalIcon = document.getElementById('modalIcon');
    const modalTitle = document.getElementById('modalTitle');
    const modalMessage = document.getElementById('modalMessage');
    const confirmYes = document.getElementById('confirmYes');
    
    if (newStatus === 'Diproses') {
        modalIcon.innerHTML = '<i class="fa-solid fa-spinner fa-spin-pulse" style="color: #f59e0b; font-size: 50px;"></i>';
        modalTitle.textContent = 'Proses Pengaduan';
        modalMessage.textContent = 'Pengaduan akan ditandai sebagai DIPROSES. Siswa akan mendapat notifikasi.';
        confirmYes.style.background = 'linear-gradient(135deg, #f59e0b, #d97706)';
    } else if (newStatus === 'Selesai') {
        modalIcon.innerHTML = '<i class="fa-regular fa-circle-check" style="color: #10b981; font-size: 50px;"></i>';
        modalTitle.textContent = 'Selesaikan Pengaduan';
        modalMessage.textContent = 'Pengaduan akan ditandai sebagai SELESAI. Siswa akan mendapat notifikasi.';
        confirmYes.style.background = 'linear-gradient(135deg, #10b981, #059669)';
    } else {
        modalIcon.innerHTML = '<i class="fa-regular fa-clock" style="color: #0061a8; font-size: 50px;"></i>';
        modalTitle.textContent = 'Ubah Status Pengaduan';
        modalMessage.textContent = `Apakah Anda yakin ingin mengubah status pengaduan ini menjadi ${newStatus}?`;
        confirmYes.style.background = 'linear-gradient(135deg, #0061a8, #003b6f)';
    }
    
    document.getElementById('confirmModal').classList.add('active');
    document.body.style.overflow = 'hidden';
}

// Fungsi untuk menutup modal // 
function closeModal() {
    document.getElementById('confirmModal').classList.remove('active');
    document.body.style.overflow = '';
    
    if (currentSelect) {
        currentSelect.value = oldValue;
    }
}

// Fungsi untuk submit form //
document.getElementById('confirmYes').addEventListener('click', function() {
    if (currentForm) {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'update_status';
        input.value = '1';
        currentForm.appendChild(input);
        currentForm.submit();
    }
    closeModal();
});

// Tutup modal jika klik di luar //
window.onclick = function(event) {
    const modal = document.getElementById('confirmModal');
    if (event.target == modal) {
        closeModal();
    }
}

// Search functionality //
const searchInput = document.getElementById('searchInput');
const table = document.getElementById('dataTable');
const rows = table.getElementsByTagName('tr');

if (searchInput) {
    searchInput.addEventListener('keyup', function() {
        const searchText = this.value.toLowerCase();
        
        for (let i = 1; i < rows.length; i++) {
            const row = rows[i];
            const cells = row.getElementsByTagName('td');
            let found = false;
            
            for (let j = 0; j < cells.length - 1; j++) {
                const cell = cells[j];
                if (cell) {
                    const text = cell.textContent.toLowerCase();
                    if (text.includes(searchText)) {
                        found = true;
                        break;
                    }
                }
            }
            
            row.style.display = found ? '' : 'none';
        }
    });
}

// Auto hide notifikasi after 3 second //
setTimeout(function() {
    const notification = document.getElementById('notification');
    if (notification) {
        notification.classList.remove('show');
    }
}, 3000);
</script>

</body>
</html>