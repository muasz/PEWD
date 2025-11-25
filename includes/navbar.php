<?php
require_once __DIR__ . '/../config/auth.php';
$user = getCurrentUser();
?>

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
                <?php if (isLoggedIn()): ?>
                    <?php if (isAdmin()): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="/PEWD/room-reservation/admin/index.php">Dashboard</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/PEWD/room-reservation/admin/rooms.php">Kelola Ruangan</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/PEWD/room-reservation/admin/reservations.php">Kelola Reservasi</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="/PEWD/room-reservation/user/index.php">Home</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/PEWD/room-reservation/user/reservations.php">Reservasi Saya</a>
                        </li>
                    <?php endif; ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle"></i> <?php echo htmlspecialchars($user['name']); ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="/PEWD/room-reservation/logout.php">Logout</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="/PEWD/room-reservation/login.php">Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/PEWD/room-reservation/register.php">Register</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
