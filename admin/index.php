<?php
require_once '../config/auth.php';
require_once '../config/database.php';
requireAdmin();

$conn = getDBConnection();

// Statistik
$total_rooms = $conn->query("SELECT COUNT(*) as count FROM rooms")->fetch_assoc()['count'];
$available_rooms = $conn->query("SELECT COUNT(*) as count FROM rooms WHERE status = 'available'")->fetch_assoc()['count'];
$total_users = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'user'")->fetch_assoc()['count'];
$pending_reservations = $conn->query("SELECT COUNT(*) as count FROM reservations WHERE status = 'pending'")->fetch_assoc()['count'];
$approved_reservations = $conn->query("SELECT COUNT(*) as count FROM reservations WHERE status = 'approved'")->fetch_assoc()['count'];

// Reservasi terbaru
$recent_reservations = $conn->query("
    SELECT r.*, u.name as user_name, rm.name as room_name 
    FROM reservations r
    JOIN users u ON r.user_id = u.id
    JOIN rooms rm ON r.room_id = rm.id
    ORDER BY r.created_at DESC
    LIMIT 5
");

$conn->close();

$pageTitle = 'Dashboard Admin';
require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<div class="container mt-4">
    <h2 class="mb-4"><i class="bi bi-speedometer2"></i> Dashboard Admin</h2>
    
    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1">Total Ruangan</h6>
                            <h3 class="mb-0"><?php echo $total_rooms; ?></h3>
                        </div>
                        <i class="bi bi-door-closed" style="font-size: 2.5rem; color: var(--primary-color);"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-3">
            <div class="card stats-card success">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1">Ruangan Tersedia</h6>
                            <h3 class="mb-0"><?php echo $available_rooms; ?></h3>
                        </div>
                        <i class="bi bi-check-circle" style="font-size: 2.5rem; color: var(--success-color);"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-3">
            <div class="card stats-card warning">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1">Pending</h6>
                            <h3 class="mb-0"><?php echo $pending_reservations; ?></h3>
                        </div>
                        <i class="bi bi-clock-history" style="font-size: 2.5rem; color: var(--warning-color);"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-3">
            <div class="card stats-card success">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1">Disetujui</h6>
                            <h3 class="mb-0"><?php echo $approved_reservations; ?></h3>
                        </div>
                        <i class="bi bi-calendar-check" style="font-size: 2.5rem; color: var(--success-color);"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Reservations -->
    <div class="card">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="bi bi-calendar"></i> Reservasi Terbaru</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Ruangan</th>
                            <th>Tanggal</th>
                            <th>Waktu</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($recent_reservations->num_rows > 0): ?>
                            <?php while ($reservation = $recent_reservations->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($reservation['user_name']); ?></td>
                                    <td><?php echo htmlspecialchars($reservation['room_name']); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($reservation['date'])); ?></td>
                                    <td>
                                        <?php echo date('H:i', strtotime($reservation['start_time'])); ?> - 
                                        <?php echo date('H:i', strtotime($reservation['end_time'])); ?>
                                    </td>
                                    <td>
                                        <?php
                                        $badge_class = 'secondary';
                                        if ($reservation['status'] === 'approved') $badge_class = 'success';
                                        elseif ($reservation['status'] === 'rejected') $badge_class = 'danger';
                                        elseif ($reservation['status'] === 'pending') $badge_class = 'warning';
                                        ?>
                                        <span class="badge bg-<?php echo $badge_class; ?>">
                                            <?php echo ucfirst($reservation['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="reservations.php" class="btn btn-sm btn-primary">
                                            <i class="bi bi-eye"></i> Lihat
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center">Belum ada reservasi</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
