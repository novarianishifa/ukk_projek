<?php
session_start();
include '../config/koneksi.php';

// CEK KONEKSI //
if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

//  CEK LOGIN USER //
if (!isset($_SESSION['id_pengguna'])) {
    header("Location: ../pengguna/login.php");
    exit;
}

// AMANKAN SESSION ADMIN //
unset($_SESSION['id_admin'], $_SESSION['nama_admin'], $_SESSION['username_admin'], $_SESSION['tipe_admin']);

// AMBIL DATA USER //
$id_pengguna = (int) $_SESSION['id_pengguna'];
$nama = $_SESSION['nama'] ?? 'User';
$email = $_SESSION['email'] ?? '-';
$kelas = $_SESSION['kelas'] ?? '-';

//  STATISTIK (LEBIH CEPAT & AMAN) //
$query_stat = mysqli_query($conn, "
    SELECT 
        COUNT(*) as total,
        SUM(status='menunggu') as menunggu,
        SUM(status='diproses') as diproses,
        SUM(status='selesai') as selesai
    FROM pengaduan 
    WHERE id_pengguna = $id_pengguna
");

$data_stat = mysqli_fetch_assoc($query_stat);

$total_pengaduan = $data_stat['total'] ?? 0;
$menunggu = $data_stat['menunggu'] ?? 0;
$diproses = $data_stat['diproses'] ?? 0;
$selesai = $data_stat['selesai'] ?? 0;

//  PENGADUAN TERBARU //
$query_pengaduan = mysqli_query($conn, "
    SELECT * FROM pengaduan 
    WHERE id_pengguna = $id_pengguna 
    ORDER BY tanggal DESC 
    LIMIT 5
");

$pengaduan_terbaru = [];
while ($row = mysqli_fetch_assoc($query_pengaduan)) {
    $pengaduan_terbaru[] = $row;
}

//  NOTIFIKASI  //
$query_unread = mysqli_query($conn, "
    SELECT COUNT(*) as total 
    FROM notifikasi 
    WHERE id_pengguna = $id_pengguna 
    AND status = 'belum_dibaca'
");

$unread_count = mysqli_fetch_assoc($query_unread)['total'] ?? 0;

// AMBIL NOTIFIKASI UNTUK USER //
$query_notifikasi = mysqli_query($conn, 
    "SELECT n.*, p.deskripsi as pengaduan_deskripsi, p.status as status_pengaduan
     FROM notifikasi n 
     LEFT JOIN pengaduan p ON n.id_pengaduan = p.id_pengaduan 
     WHERE n.id_pengguna = '$id_pengguna' 
     ORDER BY n.created_at DESC 
     LIMIT 10"
);

$notifikasi = [];
if ($query_notifikasi && mysqli_num_rows($query_notifikasi) > 0) {
    while ($row = mysqli_fetch_assoc($query_notifikasi)) {
        $notifikasi[] = $row;
    }
}

//  MARK ALL READ //
if (isset($_POST['mark_all_read'])) {
    mysqli_query($conn, "
        UPDATE notifikasi 
        SET status='sudah_dibaca' 
        WHERE id_pengguna=$id_pengguna
    ");

    echo json_encode(['success' => true]);
    exit;
}

//  HAPUS NOTIF //
if (isset($_POST['delete_notification'])) {
    $id_notifikasi = (int) $_POST['id_notifikasi'];

    mysqli_query($conn, "
        DELETE FROM notifikasi 
        WHERE id_notifikasi=$id_notifikasi 
        AND id_pengguna=$id_pengguna
    ");

    echo json_encode(['success' => true]);
    exit;
}

//  AJAX CEK NOTIF  //
if (isset($_GET['check_notifications'])) {
    $last_id = (int) ($_GET['last_id'] ?? 0);

    $query = mysqli_query($conn, "
        SELECT n.*, p.deskripsi, p.status as status_pengaduan
        FROM notifikasi n
        LEFT JOIN pengaduan p ON n.id_pengaduan = p.id_pengaduan
        WHERE n.id_pengguna = $id_pengguna
        AND n.id_notifikasi > $last_id
        ORDER BY n.id_notifikasi DESC
    ");

    $data = [];
    while ($row = mysqli_fetch_assoc($query)) {
        $data[] = $row;
    }
    
    // Hitung ulang unread count //
    $query_unread = mysqli_query($conn, "
        SELECT COUNT(*) as total 
        FROM notifikasi 
        WHERE id_pengguna = $id_pengguna 
        AND status = 'belum_dibaca'
    ");
    $unread_count = mysqli_fetch_assoc($query_unread)['total'] ?? 0;

    echo json_encode([
        'success' => true,
        'notifications' => $data,
        'unread_count' => $unread_count
    ]);
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Beranda | LaporSarana</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Animate.css -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
     <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/beranda.css">
</head>
<body>

<!-- NAVBAR -->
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
                        <a class="nav-link active" href="../pengguna/beranda.php">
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
                        <a class="nav-link" href="../pengguna/alur.php">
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
                    <!-- NOTIFICATION BELL -->
                    <div class="notification-bell" onclick="toggleNotification()">
                        <i class="fa-regular fa-bell"></i>
                        <span class="notification-badge" id="notificationBadge" style="<?php echo $unread_count == 0 ? 'display:none' : 'display:flex'; ?>">
                            <?php echo $unread_count; ?>
                        </span>
                    </div>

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


<!-- Notification Dropdown -->
<div class="notification-overlay" id="notificationOverlay" onclick="closeNotification()"></div>
<div class="notification-dropdown" id="notificationDropdown">
    <div class="notification-header">
        <h5>
            <i class="fa-regular fa-bell"></i>
            Notifikasi
            <span class="badge bg-primary" id="unreadCountBadge" style="font-size: 11px; <?php echo $unread_count == 0 ? 'display:none' : ''; ?>"><?php echo $unread_count; ?> baru</span>
        </h5>
        <button class="mark-all-read" onclick="markAllRead()" id="markAllReadBtn" <?php echo $unread_count == 0 ? 'style="display:none"' : ''; ?>>
            <i class="fa-solid fa-check-double me-1"></i>
            Tandai semua dibaca
        </button>
    </div>

    <div class="notification-list" id="notificationList">
        <?php if (empty($notifikasi)): ?>
            <div class="empty-notification" id="emptyNotification">
                <i class="fa-solid fa-bell-slash"></i>
                <p>Tidak ada notifikasi</p>
            </div>
        <?php else: ?>
            <?php foreach ($notifikasi as $notif): 
                $unread_class = $notif['status'] == 'belum_dibaca' ? 'unread' : '';
                
                $icon_class = 'info';
                $icon = 'fa-solid fa-circle-info';
                
                if ($notif['status_pengaduan'] == 'diproses') {
                    $icon_class = 'warning';
                    $icon = 'fa-regular fa-spinner';
                } elseif ($notif['status_pengaduan'] == 'selesai') {
                    $icon_class = 'success';
                    $icon = 'fa-regular fa-circle-check';
                } elseif ($notif['status_pengaduan'] == 'ditolak') {
                    $icon_class = 'danger';
                    $icon = 'fa-regular fa-circle-exclamation';
                }
                
                $waktu = strtotime($notif['created_at']);
                $sekarang = time();
                $diff = $sekarang - $waktu;
                
                if ($diff < 60) {
                    $waktu_text = 'Baru saja';
                } elseif ($diff < 3600) {
                    $menit = floor($diff / 60);
                    $waktu_text = $menit . ' menit yang lalu';
                } elseif ($diff < 86400) {
                    $jam = floor($diff / 3600);
                    $waktu_text = $jam . ' jam yang lalu';
                } else {
                    $hari = floor($diff / 86400);
                    $waktu_text = $hari . ' hari yang lalu';
                }
            ?>
                <div class="notification-item <?php echo $unread_class; ?>" data-id="<?php echo $notif['id_notifikasi']; ?>">
                    <div class="notification-icon <?php echo $icon_class; ?>">
                        <i class="<?php echo $icon; ?>"></i>
                    </div>
                    <div class="notification-content">
                        <div class="notification-title"><?php echo htmlspecialchars($notif['judul']); ?></div>
                        <div class="notification-message"><?php echo htmlspecialchars($notif['pesan']); ?></div>
                        <div class="notification-time">
                            <i class="fa-regular fa-clock"></i>
                            <?php echo $waktu_text; ?>
                        </div>
                    </div>
                    <div class="notification-delete" onclick="deleteNotification(event, <?php echo $notif['id_notifikasi']; ?>)">
                        <i class="fa-regular fa-trash-can"></i>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="notification-footer">
        <a href="riwayat.php">
            <i class="fa-solid fa-clock-rotate-left me-1"></i>
            Lihat semua riwayat pengaduan
        </a>
    </div>
</div>

<!-- Toast Container -->
<div id="toastContainer"></div>

<!--  WELCOME SECTION  -->
<section class="welcome-section">
    <div class="welcome-card animate__animated animate__fadeInUp">
        <div class="welcome-content">
            <div class="user-badge">
                <i class="fa-regular fa-user me-2"></i>
                <?php echo $kelas !== '-' ? htmlspecialchars($kelas) : 'Member'; ?>
            </div>
            
            <h1 class="welcome-title">
                Selamat Datang, <span class="user-name"><?php echo htmlspecialchars(explode(' ', $nama)[0]); ?></span>!
            </h1>
            
            <p class="welcome-subtitle">
                Senang melihat Anda kembali di <strong>LaporSarana</strong>. Sampaikan pengaduan atau aspirasi Anda untuk membantu menciptakan pelayanan publik yang lebih baik.
            </p>
            
            <div class="quick-stats">
                <div class="stat-item">
                    <div class="stat-icon">
                        <i class="fa-regular fa-file-lines"></i>
                    </div>
                    <div class="stat-info">
                        <h4>Total</h4>
                        <div class="count"><?php echo $total_pengaduan; ?></div>
                    </div>
                </div>
                
                <div class="stat-item">
                    <div class="stat-icon">
                        <i class="fa-regular fa-clock"></i>
                    </div>
                    <div class="stat-info">
                        <h4>Menunggu</h4>
                        <div class="count"><?php echo $menunggu; ?></div>
                    </div>
                </div>
                
                <div class="stat-item">
                    <div class="stat-icon">
                        <i class="fa-solid fa-spinner"></i>
                    </div>
                    <div class="stat-info">
                        <h4>Diproses</h4>
                        <div class="count"><?php echo $diproses; ?></div>
                    </div>
                </div>
                
                <div class="stat-item">
                    <div class="stat-icon">
                        <i class="fa-regular fa-circle-check"></i>
                    </div>
                    <div class="stat-info">
                        <h4>Selesai</h4>
                        <div class="count"><?php echo $selesai; ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!--  ACTION SECTION  -->
<section class="action-section">
    <h2 class="section-title">
        <i class="fa-regular fa-compass"></i>
        Aksi Cepat
    </h2>
    
    <div class="row g-4">
        <div class="col-12 col-md-4">
            <div class="action-card animate__animated animate__fadeInUp">
                <div class="action-icon">
                    <i class="fa-regular fa-pen-to-square"></i>
                </div>
                <h3 class="action-title">Buat Pengaduan</h3>
                <p class="action-description">
                    Laporkan masalah pelayanan publik atau sampaikan aspirasi Anda.
                </p>
                <a href="buat_pengaduan.php" class="btn-action">
                    <i class="fa-regular fa-pen-to-square"></i>
                    Buat Pengaduan
                </a>
            </div>
        </div>
        
        <div class="col-12 col-md-4">
            <div class="action-card animate__animated animate__fadeInUp" style="animation-delay: 0.1s;">
                <div class="action-icon">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                </div>
                <h3 class="action-title">Lihat Riwayat</h3>
                <p class="action-description">
                    Pantau perkembangan pengaduan Anda dari waktu ke waktu.
                </p>
                <a href="riwayat.php" class="btn-action">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                    Lihat Riwayat
                </a>
            </div>
        </div>
        
        <div class="col-12 col-md-4">
            <div class="action-card animate__animated animate__fadeInUp" style="animation-delay: 0.2s;">
                <div class="action-icon">
                    <i class="fa-regular fa-circle-question"></i>
                </div>
                <h3 class="action-title">Panduan</h3>
                <p class="action-description">
                    Pelajari alur dan tata cara pengaduan yang benar.
                </p>
                <a href="alur.php" class="btn-action">
                    <i class="fa-solid fa-book-open"></i>
                    Lihat Panduan
                </a>
            </div>
        </div>
    </div>
</section>

<!--  RECENT COMPLAINTS  -->
<section class="recent-section">
    <div class="section-header">
        <h2 class="section-title">
            <i class="fa-solid fa-clock-rotate-left"></i>
            Pengaduan Terbaru
        </h2>
        <?php if ($total_pengaduan > 0): ?>
        <a href="riwayat.php" class="view-all">
            Lihat Semua
            <i class="fa-solid fa-arrow-right"></i>
        </a>
        <?php endif; ?>
    </div>
    
    <div class="complaints-card">
        <div class="complaints-header">
            <h5>
                <i class="fa-solid fa-list"></i>
                Pengaduan Terakhir
            </h5>
        </div>
        
        <div class="complaints-body">
            <?php if (empty($pengaduan_terbaru)): ?>
                <div class="empty-state">
                    <i class="fa-solid fa-inbox"></i>
                    <p>Belum ada pengaduan. Yuk buat pengaduan pertama kamu!</p>
                    <a href="buat_pengaduan.php" class="btn-action" style="width: auto; display: inline-flex; margin-top: 10px;">
                        Buat Pengaduan
                    </a>
                </div>
            <?php else: ?>
                <?php foreach ($pengaduan_terbaru as $index => $pengaduan): 
                    $tanggal = date('d M Y', strtotime($pengaduan['tanggal']));
                    
                    $status_class = '';
                    $status_icon = '';
                    switch ($pengaduan['status']) {
                        case 'menunggu':
                            $status_class = 'status-menunggu';
                            $status_icon = 'fa-regular fa-clock';
                            break;
                        case 'diproses':
                            $status_class = 'status-diproses';
                            $status_icon = 'fa-regular fa-spinner';
                            break;
                        case 'selesai':
                            $status_class = 'status-selesai';
                            $status_icon = 'fa-regular fa-circle-check';
                            break;
                        default:
                            $status_class = 'status-menunggu';
                            $status_icon = 'fa-regular fa-clock';
                    }
                ?>
                <div class="complaint-item">
                    <div class="complaint-info">
                        <h6 class="complaint-title">
                            <i class="fa-regular fa-file-lines"></i>
                            <?php echo htmlspecialchars(substr($pengaduan['deskripsi'], 0, 100)) . (strlen($pengaduan['deskripsi']) > 100 ? '...' : ''); ?>
                        </h6>
                        <div class="complaint-date">
                            <i class="fa-regular fa-calendar"></i>
                            <?php echo $tanggal; ?>
                        </div>
                    </div>
                    
                    <div class="complaint-footer">
                        <span class="status-badge <?php echo $status_class; ?>">
                            <i class="<?php echo $status_icon; ?>"></i>
                            <?php echo ucfirst($pengaduan['status']); ?>
                        </span>
                        
                        <a href="detail_pengaduan.php?id=<?php echo $pengaduan['id_pengaduan']; ?>" class="btn-detail">
                            <i class="fa-regular fa-eye"></i>
                            Detail
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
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
            © 2026 LaporSarana — Sistem Pengaduan Masyarakat
        </div>
    </div>
</footer>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
// State untuk menyimpan ID notifikasi terakhir //
let lastNotificationId = <?php echo !empty($notifikasi) ? $notifikasi[0]['id_notifikasi'] : 0; ?>;

// Fungsi untuk menampilkan toast notification //
function showToast(notification) {
    const toastContainer = document.getElementById('toastContainer');
    
    let iconClass = 'info';
    let icon = 'fa-regular fa-circle-info';
    
    if (notification.status_pengaduan === 'diproses') {
        iconClass = 'warning';
        icon = 'fa-regular fa-spinner';
    } else if (notification.status_pengaduan === 'selesai') {
        iconClass = 'success';
        icon = 'fa-regular fa-circle-check';
    } else if (notification.status_pengaduan === 'ditolak') {
        iconClass = 'danger';
        icon = 'fa-regular fa-circle-exclamation';
    }
    
    const toast = document.createElement('div');
    toast.className = `toast-notification ${iconClass}`;
    toast.innerHTML = `
        <div class="toast-icon ${iconClass}">
            <i class="${icon}"></i>
        </div>
        <div class="toast-content">
            <div class="toast-title">${notification.judul}</div>
            <div class="toast-message">${notification.pesan.substring(0, 50)}${notification.pesan.length > 50 ? '...' : ''}</div>
        </div>
        <div class="toast-close" onclick="this.parentElement.remove()">
            <i class="fa-regular fa-xmark"></i>
        </div>
    `;
    
    toastContainer.appendChild(toast);
    
    setTimeout(() => {
        if (toast.parentElement) {
            toast.remove();
        }
    }, 5000);
}

// Fungsi untuk mengecek notifikasi baru //
function checkNewNotifications() {
    fetch(`beranda.php?check_notifications=1&last_id=${lastNotificationId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.notifications.length > 0) {
                lastNotificationId = data.notifications[0].id_notifikasi;
                
                document.getElementById('notificationBadge').textContent = data.unread_count;
                document.getElementById('notificationBadge').style.display = data.unread_count > 0 ? 'flex' : 'none';
                document.getElementById('unreadCountBadge').textContent = data.unread_count + ' baru';
                document.getElementById('unreadCountBadge').style.display = data.unread_count > 0 ? 'inline-block' : 'none';
                document.getElementById('markAllReadBtn').style.display = data.unread_count > 0 ? 'inline-block' : 'none';
                
                const emptyNotif = document.getElementById('emptyNotification');
                if (emptyNotif) {
                    emptyNotif.remove();
                }
                
                data.notifications.forEach(notification => {
                    showToast(notification);
                    
                    let iconClass = 'info';
                    let icon = 'fa-regular fa-circle-info';
                    
                    if (notification.status_pengaduan === 'diproses') {
                        iconClass = 'warning';
                        icon = 'fa-regular fa-spinner';
                    } else if (notification.status_pengaduan === 'selesai') {
                        iconClass = 'success';
                        icon = 'fa-regular fa-circle-check';
                    } else if (notification.status_pengaduan === 'ditolak') {
                        iconClass = 'danger';
                        icon = 'fa-regular fa-circle-exclamation';
                    }
                    
                    const now = new Date();
                    const created = new Date(notification.created_at);
                    const diff = Math.floor((now - created) / 1000);
                    
                    let waktuText = '';
                    if (diff < 60) {
                        waktuText = 'Baru saja';
                    } else if (diff < 3600) {
                        waktuText = Math.floor(diff / 60) + ' menit yang lalu';
                    } else if (diff < 86400) {
                        waktuText = Math.floor(diff / 3600) + ' jam yang lalu';
                    } else {
                        waktuText = Math.floor(diff / 86400) + ' hari yang lalu';
                    }
                    
                    const notificationList = document.getElementById('notificationList');
                    const newNotif = document.createElement('div');
                    newNotif.className = 'notification-item unread';
                    newNotif.setAttribute('data-id', notification.id_notifikasi);
                    newNotif.innerHTML = `
                        <div class="notification-icon ${iconClass}">
                            <i class="${icon}"></i>
                        </div>
                        <div class="notification-content">
                            <div class="notification-title">${notification.judul}</div>
                            <div class="notification-message">${notification.pesan}</div>
                            <div class="notification-time">
                                <i class="fa-regular fa-clock"></i>
                                ${waktuText}
                            </div>
                        </div>
                        <div class="notification-delete" onclick="deleteNotification(event, ${notification.id_notifikasi})">
                            <i class="fa-regular fa-trash-can"></i>
                        </div>
                    `;
                    
                    notificationList.prepend(newNotif);
                });
            }
        })
        .catch(error => console.log('Error checking notifications:', error));
}

function markAllRead() {
    fetch('beranda.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: 'mark_all_read=1'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.querySelectorAll('.notification-item').forEach(item => {
                item.classList.remove('unread');
            });
            
            document.getElementById('notificationBadge').style.display = 'none';
            document.getElementById('unreadCountBadge').style.display = 'none';
            document.getElementById('markAllReadBtn').style.display = 'none';
        }
    });
}

function deleteNotification(event, id) {
    event.preventDefault();
    event.stopPropagation();
    
    if (!confirm('Hapus notifikasi ini?')) {
        return;
    }
    
    fetch('beranda.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: 'delete_notification=1&id_notifikasi=' + id
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const notificationItem = document.querySelector(`.notification-item[data-id="${id}"]`);
            if (notificationItem) {
                notificationItem.remove();
            }
            
            const currentBadge = document.getElementById('notificationBadge');
            const currentCount = parseInt(currentBadge.textContent) || 0;
            const newCount = currentCount - 1;
            
            if (newCount > 0) {
                currentBadge.textContent = newCount;
                document.getElementById('unreadCountBadge').textContent = newCount + ' baru';
            } else {
                currentBadge.style.display = 'none';
                document.getElementById('unreadCountBadge').style.display = 'none';
                document.getElementById('markAllReadBtn').style.display = 'none';
                
                if (document.querySelectorAll('.notification-item').length === 0) {
                    const notificationList = document.getElementById('notificationList');
                    notificationList.innerHTML = `
                        <div class="empty-notification" id="emptyNotification">
                            <i class="fa-regular fa-bell-slash"></i>
                            <p>Tidak ada notifikasi</p>
                        </div>
                    `;
                }
            }
        }
    });
}

// Cek notifikasi baru setiap 5 detik //
setInterval(checkNewNotifications, 5000);

// Navbar scroll effect //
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
        const navbarCollapse = document.getElementById('navbarNav');
        if (navbarCollapse && navbarCollapse.classList.contains('show')) {
            navbarCollapse.classList.remove('show');
        }
    });
});

// Notification toggle //
function toggleNotification() {
    const dropdown = document.getElementById('notificationDropdown');
    const overlay = document.getElementById('notificationOverlay');
    
    dropdown.classList.toggle('show');
    overlay.classList.toggle('show');
}

function closeNotification() {
    document.getElementById('notificationDropdown').classList.remove('show');
    document.getElementById('notificationOverlay').classList.remove('show');
}

// Close notification when clicking outside //
document.addEventListener('click', function(event) {
    const dropdown = document.getElementById('notificationDropdown');
    const bell = document.querySelector('.notification-bell');
    
    if (dropdown && bell && !dropdown.contains(event.target) && !bell.contains(event.target)) {
        dropdown.classList.remove('show');
        document.getElementById('notificationOverlay').classList.remove('show');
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

document.querySelectorAll('.action-card, .complaint-item, .stat-item').forEach(el => {
    observer.observe(el);
});
</script>

</body>
</html>