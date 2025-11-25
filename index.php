<?php
require_once 'config/auth.php';
require_once 'config/database.php';

// Redirect jika sudah login
if (isLoggedIn()) {
    if (isAdmin()) {
        header('Location: /PEWD/room-reservation/admin/index.php');
    } else {
        header('Location: /PEWD/room-reservation/user/index.php');
    }
    exit();
}

// Get available rooms untuk ditampilkan
$conn = getDBConnection();
$rooms = $conn->query("SELECT * FROM rooms WHERE status = 'available' ORDER BY name LIMIT 6");
$total_rooms = $conn->query("SELECT COUNT(*) as count FROM rooms WHERE status = 'available'")->fetch_assoc()['count'];

$pageTitle = 'Room Reservation System';
require_once 'includes/header.php';
?>

<!-- Navbar untuk public -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand" href="/PEWD/room-reservation/">
            <i class="bi bi-door-open"></i> Room Reservation
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link text-white" href="#rooms">Ruangan</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white" href="#about">Tentang</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="/PEWD/room-reservation/register.php">
                        <span class="btn btn-outline-light">
                            <i class="bi bi-person-plus"></i> Daftar
                        </span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="/PEWD/room-reservation/login.php">
                        <span class="btn btn-light text-primary">
                            <i class="bi bi-box-arrow-in-right"></i> Login
                        </span>
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- Hero Section -->
<div class="bg-primary text-white py-5">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6 mb-4 mb-lg-0">
                <h1 class="display-4 fw-bold mb-3">Reservasi Ruangan Mudah & Cepat</h1>
                <p class="lead mb-4">Sistem booking ruangan online yang memudahkan Anda untuk memesan ruangan sesuai kebutuhan. Tersedia berbagai pilihan ruangan dengan kapasitas yang berbeda.</p>
                <div class="d-grid d-sm-flex gap-2">
                    <a href="/PEWD/room-reservation/register.php" class="btn btn-light btn-lg px-4">
                        <i class="bi bi-person-plus"></i> Daftar Sekarang
                    </a>
                    <a href="#rooms" class="btn btn-outline-light btn-lg px-4">
                        <i class="bi bi-eye"></i> Lihat Ruangan
                    </a>
                </div>
            </div>
            <div class="col-lg-6 text-center">
                <i class="bi bi-building" style="font-size: 15rem; opacity: 0.2;"></i>
            </div>
        </div>
    </div>
</div>

<!-- Stats Section -->
<div class="container my-5">
    <div class="row text-center">
        <div class="col-md-4 mb-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <i class="bi bi-door-closed text-primary" style="font-size: 3rem;"></i>
                    <h3 class="mt-3 mb-2"><?php echo $total_rooms; ?>+</h3>
                    <p class="text-muted mb-0">Ruangan Tersedia</p>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <i class="bi bi-clock-history text-primary" style="font-size: 3rem;"></i>
                    <h3 class="mt-3 mb-2">24/7</h3>
                    <p class="text-muted mb-0">Booking Online</p>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <i class="bi bi-shield-check text-primary" style="font-size: 3rem;"></i>
                    <h3 class="mt-3 mb-2">100%</h3>
                    <p class="text-muted mb-0">Aman & Terpercaya</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Rooms Section -->
<div class="bg-light py-5" id="rooms">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="display-5 fw-bold">Ruangan Tersedia</h2>
            <p class="lead text-muted">Pilih ruangan sesuai kebutuhan Anda</p>
        </div>
        
        <div class="row">
            <?php if ($rooms->num_rows > 0): ?>
                <?php while ($room = $rooms->fetch_assoc()): ?>
                    <div class="col-md-4 mb-4">
                        <div class="card room-card h-100 border-0 shadow">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <h5 class="card-title mb-0"><?php echo htmlspecialchars($room['name']); ?></h5>
                                    <span class="badge bg-success">Available</span>
                                </div>
                                <p class="card-text text-muted"><?php echo htmlspecialchars($room['description']); ?></p>
                                <div class="d-flex align-items-center mb-3">
                                    <i class="bi bi-people me-2 text-primary"></i>
                                    <span><strong>Kapasitas:</strong> <?php echo $room['capacity']; ?> orang</span>
                                </div>
                                <a href="/PEWD/room-reservation/login.php" class="btn btn-primary w-100">
                                    <i class="bi bi-calendar-plus"></i> Book Sekarang
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-info text-center">Tidak ada ruangan tersedia saat ini.</div>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="text-center mt-4">
            <a href="/PEWD/room-reservation/login.php" class="btn btn-outline-primary btn-lg">
                Login untuk Lihat Semua Ruangan <i class="bi bi-arrow-right"></i>
            </a>
        </div>
    </div>
</div>

<!-- Features Section -->
<div class="container my-5" id="about">
    <div class="text-center mb-5">
        <h2 class="display-5 fw-bold">Kenapa Pilih Kami?</h2>
        <p class="lead text-muted">Kemudahan dan kenyamanan dalam satu platform</p>
    </div>
    
    <div class="row">
        <div class="col-md-3 mb-4">
            <div class="text-center">
                <div class="bg-primary bg-opacity-10 rounded-circle d-inline-flex align-items-center justify-content-center mb-3" 
                     style="width: 80px; height: 80px;">
                    <i class="bi bi-lightning-charge text-primary" style="font-size: 2rem;"></i>
                </div>
                <h5>Booking Cepat</h5>
                <p class="text-muted">Proses reservasi yang mudah dan cepat hanya dalam beberapa klik</p>
            </div>
        </div>
        <div class="col-md-3 mb-4">
            <div class="text-center">
                <div class="bg-primary bg-opacity-10 rounded-circle d-inline-flex align-items-center justify-content-center mb-3" 
                     style="width: 80px; height: 80px;">
                    <i class="bi bi-calendar-check text-primary" style="font-size: 2rem;"></i>
                </div>
                <h5>Real-time Update</h5>
                <p class="text-muted">Status reservasi Anda diupdate secara real-time</p>
            </div>
        </div>
        <div class="col-md-3 mb-4">
            <div class="text-center">
                <div class="bg-primary bg-opacity-10 rounded-circle d-inline-flex align-items-center justify-content-center mb-3" 
                     style="width: 80px; height: 80px;">
                    <i class="bi bi-bell text-primary" style="font-size: 2rem;"></i>
                </div>
                <h5>Notifikasi</h5>
                <p class="text-muted">Dapatkan notifikasi untuk setiap perubahan status booking</p>
            </div>
        </div>
        <div class="col-md-3 mb-4">
            <div class="text-center">
                <div class="bg-primary bg-opacity-10 rounded-circle d-inline-flex align-items-center justify-content-center mb-3" 
                     style="width: 80px; height: 80px;">
                    <i class="bi bi-headset text-primary" style="font-size: 2rem;"></i>
                </div>
                <h5>Support 24/7</h5>
                <p class="text-muted">Tim support siap membantu Anda kapan saja</p>
            </div>
        </div>
    </div>
</div>

<!-- CTA Section -->
<div class="bg-primary text-white py-5">
    <div class="container text-center">
        <h2 class="display-5 fw-bold mb-3">Siap Untuk Booking?</h2>
        <p class="lead mb-4">Daftar sekarang dan nikmati kemudahan reservasi ruangan</p>
        <a href="/PEWD/room-reservation/register.php" class="btn btn-light btn-lg px-5">
            <i class="bi bi-person-plus"></i> Daftar Gratis
        </a>
    </div>
</div>

<!-- Footer -->
<footer class="bg-dark text-white py-4 mt-5">
    <div class="container text-center">
        <p class="mb-0">&copy; 2025 Room Reservation System. All rights reserved.</p>
        <p class="mb-0 mt-2">
            <a href="#" class="text-white text-decoration-none me-3">Privacy Policy</a>
            <a href="#" class="text-white text-decoration-none me-3">Terms of Service</a>
            <a href="#" class="text-white text-decoration-none">Contact Us</a>
        </p>
    </div>
</footer>

<?php 
$conn->close();
require_once 'includes/footer.php'; 
?>
