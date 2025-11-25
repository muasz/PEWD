<?php
require_once '../config/auth.php';
require_once '../config/database.php';
requireAdmin();

$conn = getDBConnection();
$success = '';
$error = '';

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM rooms WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $success = 'Ruangan berhasil dihapus!';
    } else {
        $error = 'Gagal menghapus ruangan!';
    }
    $stmt->close();
}

// Handle add/edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $description = $_POST['description'] ?? '';
    $capacity = intval($_POST['capacity'] ?? 0);
    $status = $_POST['status'] ?? 'available';
    $id = intval($_POST['id'] ?? 0);
    
    if (!empty($name) && $capacity > 0) {
        if ($id > 0) {
            // Update
            $stmt = $conn->prepare("UPDATE rooms SET name = ?, description = ?, capacity = ?, status = ? WHERE id = ?");
            $stmt->bind_param("ssisi", $name, $description, $capacity, $status, $id);
        } else {
            // Insert
            $stmt = $conn->prepare("INSERT INTO rooms (name, description, capacity, status) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssis", $name, $description, $capacity, $status);
        }
        
        if ($stmt->execute()) {
            $success = $id > 0 ? 'Ruangan berhasil diupdate!' : 'Ruangan berhasil ditambahkan!';
        } else {
            $error = 'Terjadi kesalahan!';
        }
        $stmt->close();
    } else {
        $error = 'Silakan isi semua field!';
    }
}

// Get all rooms
$rooms = $conn->query("SELECT * FROM rooms ORDER BY created_at DESC");

$pageTitle = 'Kelola Ruangan';
require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-door-closed"></i> Kelola Ruangan</h2>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#roomModal" onclick="resetForm()">
            <i class="bi bi-plus-circle"></i> Tambah Ruangan
        </button>
    </div>
    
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
                            <th>Nama Ruangan</th>
                            <th>Deskripsi</th>
                            <th>Kapasitas</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($rooms->num_rows > 0): ?>
                            <?php while ($room = $rooms->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($room['name']); ?></td>
                                    <td><?php echo htmlspecialchars($room['description']); ?></td>
                                    <td><?php echo $room['capacity']; ?> orang</td>
                                    <td>
                                        <span class="badge bg-<?php echo $room['status'] === 'available' ? 'success' : 'secondary'; ?>">
                                            <?php echo ucfirst($room['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-warning" onclick="editRoom(<?php echo htmlspecialchars(json_encode($room)); ?>)">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <a href="?delete=<?php echo $room['id']; ?>" class="btn btn-sm btn-danger" 
                                           onclick="return confirmDelete('Hapus ruangan ini?')">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center">Belum ada ruangan</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="roomModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Tambah Ruangan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" id="room_id">
                    
                    <div class="mb-3">
                        <label for="name" class="form-label">Nama Ruangan</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Deskripsi</label>
                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="capacity" class="form-label">Kapasitas</label>
                        <input type="number" class="form-control" id="capacity" name="capacity" min="1" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="available">Available</option>
                            <option value="unavailable">Unavailable</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function resetForm() {
    document.getElementById('modalTitle').innerText = 'Tambah Ruangan';
    document.getElementById('room_id').value = '';
    document.getElementById('name').value = '';
    document.getElementById('description').value = '';
    document.getElementById('capacity').value = '';
    document.getElementById('status').value = 'available';
}

function editRoom(room) {
    document.getElementById('modalTitle').innerText = 'Edit Ruangan';
    document.getElementById('room_id').value = room.id;
    document.getElementById('name').value = room.name;
    document.getElementById('description').value = room.description;
    document.getElementById('capacity').value = room.capacity;
    document.getElementById('status').value = room.status;
    
    const modal = new bootstrap.Modal(document.getElementById('roomModal'));
    modal.show();
}
</script>

<?php 
$conn->close();
require_once '../includes/footer.php'; 
?>
