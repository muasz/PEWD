<?php
require_once '../config/auth.php';
require_once '../config/database.php';
requireLogin();

$conn = getDBConnection();
$success = '';
$error = '';

// Handle cancel
if (isset($_GET['cancel'])) {
    $id = intval($_GET['cancel']);
    $user_id = $_SESSION['user_id'];
    
    // Pastikan reservasi milik user ini dan masih pending
    $stmt = $conn->prepare("DELETE FROM reservations WHERE id = ? AND user_id = ? AND status = 'pending'");
    $stmt->bind_param("ii", $id, $user_id);
    
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        $success = 'Reservasi berhasil dibatalkan!';
    } else {
        $error = 'Gagal membatalkan reservasi!';
    }
    $stmt->close();
}

// Get user's reservations
$user_id = $_SESSION['user_id'];
$reservations = $conn->query("
    SELECT r.*, rm.name as room_name, rm.description as room_description, rm.capacity
    FROM reservations r
    JOIN rooms rm ON r.room_id = rm.id
    WHERE r.user_id = $user_id
    ORDER BY r.created_at DESC
");

$pageTitle = 'Reservasi Saya';
require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<div class="container mt-4">
    <h2 class="mb-4"><i class="bi bi-calendar-check"></i> Reservasi Saya</h2>
    
    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if ($reservations->num_rows > 0): ?>
        <?php while ($reservation = $reservations->fetch_assoc()): ?>
            <div class="card mb-3">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-8">
                            <h5 class="card-title"><?php echo htmlspecialchars($reservation['room_name']); ?></h5>
                            <p class="text-muted mb-2"><?php echo htmlspecialchars($reservation['room_description']); ?></p>
                            
                            <div class="row mb-2">
                                <div class="col-md-6">
                                    <i class="bi bi-calendar3"></i> <strong>Tanggal:</strong> 
                                    <?php echo date('d/m/Y', strtotime($reservation['date'])); ?>
                                </div>
                                <div class="col-md-6">
                                    <i class="bi bi-clock"></i> <strong>Waktu:</strong> 
                                    <?php echo date('H:i', strtotime($reservation['start_time'])); ?> - 
                                    <?php echo date('H:i', strtotime($reservation['end_time'])); ?>
                                </div>
                            </div>
                            
                            <div class="mb-2">
                                <i class="bi bi-chat-left-text"></i> <strong>Keperluan:</strong> 
                                <?php echo htmlspecialchars($reservation['purpose']); ?>
                            </div>
                            
                            <div>
                                <i class="bi bi-info-circle"></i> <strong>Dibuat:</strong> 
                                <?php echo date('d/m/Y H:i', strtotime($reservation['created_at'])); ?>
                            </div>
                        </div>
                        
                        <div class="col-md-4 text-end">
                            <div class="mb-3">
                                <?php
                                $badge_class = 'secondary';
                                $status_text = 'Unknown';
                                $status_icon = 'question-circle';
                                
                                if ($reservation['status'] === 'approved') {
                                    $badge_class = 'success';
                                    $status_text = 'Disetujui';
                                    $status_icon = 'check-circle';
                                } elseif ($reservation['status'] === 'rejected') {
                                    $badge_class = 'danger';
                                    $status_text = 'Ditolak';
                                    $status_icon = 'x-circle';
                                } elseif ($reservation['status'] === 'pending') {
                                    $badge_class = 'warning';
                                    $status_text = 'Menunggu';
                                    $status_icon = 'clock-history';
                                }
                                ?>
                                <span class="badge bg-<?php echo $badge_class; ?> badge-status">
                                    <i class="bi bi-<?php echo $status_icon; ?>"></i> <?php echo $status_text; ?>
                                </span>
                            </div>
                            
                            <?php if ($reservation['status'] === 'pending'): ?>
                                <a href="?cancel=<?php echo $reservation['id']; ?>" 
                                   class="btn btn-sm btn-outline-danger"
                                   onclick="return confirmDelete('Batalkan reservasi ini?')">
                                    <i class="bi bi-x-circle"></i> Batalkan
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="alert alert-info">
            <i class="bi bi-info-circle"></i> Anda belum memiliki reservasi. 
            <a href="index.php" class="alert-link">Book ruangan sekarang</a>
        </div>
    <?php endif; ?>
</div>

<?php 
$conn->close();
require_once '../includes/footer.php'; 
?>
