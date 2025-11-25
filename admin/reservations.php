<?php
require_once '../config/auth.php';
require_once '../config/database.php';
requireAdmin();

$conn = getDBConnection();
$success = '';
$error = '';

// Handle approve/reject
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $status = $_GET['action'] === 'approve' ? 'approved' : 'rejected';
    
    $stmt = $conn->prepare("UPDATE reservations SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $id);
    
    if ($stmt->execute()) {
        $success = 'Status reservasi berhasil diupdate!';
    } else {
        $error = 'Gagal mengupdate status!';
    }
    $stmt->close();
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM reservations WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $success = 'Reservasi berhasil dihapus!';
    } else {
        $error = 'Gagal menghapus reservasi!';
    }
    $stmt->close();
}

// Get all reservations
$reservations = $conn->query("
    SELECT r.*, u.name as user_name, u.email as user_email, rm.name as room_name
    FROM reservations r
    JOIN users u ON r.user_id = u.id
    JOIN rooms rm ON r.room_id = rm.id
    ORDER BY r.created_at DESC
");

$pageTitle = 'Kelola Reservasi';
require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<!-- Alert Container untuk AJAX -->
<div id="alertContainer" class="container mt-4"></div>

<div class="container mt-4">
    <h2 class="mb-4"><i class="bi bi-calendar-check"></i> Kelola Reservasi</h2>
    
    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Ruangan</th>
                            <th>Tanggal</th>
                            <th>Waktu</th>
                            <th>Keperluan</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($reservations->num_rows > 0): ?>
                            <?php while ($reservation = $reservations->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($reservation['user_name']); ?></strong><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($reservation['user_email']); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($reservation['room_name']); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($reservation['date'])); ?></td>
                                    <td>
                                        <?php echo date('H:i', strtotime($reservation['start_time'])); ?> - 
                                        <?php echo date('H:i', strtotime($reservation['end_time'])); ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($reservation['purpose']); ?></td>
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
                                        <?php if ($reservation['status'] === 'pending'): ?>
                                            <button class="btn btn-sm btn-success" 
                                                    onclick="updateReservationStatus(<?php echo $reservation['id']; ?>, 'approve', this)" 
                                                    title="Setujui">
                                                <i class="bi bi-check-circle"></i>
                                            </button>
                                            <button class="btn btn-sm btn-danger" 
                                                    onclick="updateReservationStatus(<?php echo $reservation['id']; ?>, 'reject', this)" 
                                                    title="Tolak">
                                                <i class="bi bi-x-circle"></i>
                                            </button>
                                        <?php endif; ?>
                                        <a href="?delete=<?php echo $reservation['id']; ?>" 
                                           class="btn btn-sm btn-outline-danger"
                                           onclick="return confirmDelete('Hapus reservasi ini?')" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center">Belum ada reservasi</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
// AJAX untuk Approve/Reject Reservasi tanpa reload
function updateReservationStatus(id, action, button) {
    // Disable button
    button.disabled = true;
    const originalHtml = button.innerHTML;
    button.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
    
    // Create FormData
    const formData = new FormData();
    formData.append('id', id);
    formData.append('action', action);
    
    // Fetch API
    fetch('api_update_reservation.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('success', data.message);
            
            // Update UI - ubah badge status
            const row = button.closest('tr');
            const statusBadge = row.querySelector('.badge');
            
            if (data.status === 'approved') {
                statusBadge.className = 'badge bg-success';
                statusBadge.textContent = 'Approved';
            } else {
                statusBadge.className = 'badge bg-danger';
                statusBadge.textContent = 'Rejected';
            }
            
            // Hapus tombol approve/reject
            const actionCell = button.closest('td');
            const approveBtn = actionCell.querySelector('.btn-success');
            const rejectBtn = actionCell.querySelector('.btn-danger');
            if (approveBtn) approveBtn.remove();
            if (rejectBtn) rejectBtn.remove();
            
        } else {
            showAlert('danger', data.message);
            button.disabled = false;
            button.innerHTML = originalHtml;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('danger', 'Terjadi kesalahan koneksi!');
        button.disabled = false;
        button.innerHTML = originalHtml;
    });
}

function showAlert(type, message) {
    const alertContainer = document.getElementById('alertContainer');
    const alert = document.createElement('div');
    alert.className = `alert alert-${type} alert-dismissible fade show`;
    alert.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    alertContainer.appendChild(alert);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        alert.remove();
    }, 5000);
}
</script>

<?php 
$conn->close();
require_once '../includes/footer.php'; 
?>
