<?php
require_once '../config/auth.php';
require_once '../config/database.php';
requireLogin();

$conn = getDBConnection();
$success = '';
$error = '';

// Handle booking
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $room_id = intval($_POST['room_id'] ?? 0);
    $date = $_POST['date'] ?? '';
    $start_time = $_POST['start_time'] ?? '';
    $end_time = $_POST['end_time'] ?? '';
    $purpose = $_POST['purpose'] ?? '';
    $user_id = $_SESSION['user_id'];
    
    if ($room_id > 0 && !empty($date) && !empty($start_time) && !empty($end_time) && !empty($purpose)) {
        // Cek apakah ruangan tersedia pada waktu tersebut
        $stmt = $conn->prepare("
            SELECT COUNT(*) as count FROM reservations 
            WHERE room_id = ? AND date = ? AND status != 'rejected'
            AND ((start_time <= ? AND end_time > ?) OR (start_time < ? AND end_time >= ?))
        ");
        $stmt->bind_param("isssss", $room_id, $date, $start_time, $start_time, $end_time, $end_time);
        $stmt->execute();
        $result = $stmt->get_result();
        $conflict = $result->fetch_assoc()['count'];
        
        if ($conflict > 0) {
            $error = 'Ruangan sudah dibooking pada waktu tersebut!';
        } else {
            // Insert reservation
            $stmt = $conn->prepare("INSERT INTO reservations (user_id, room_id, date, start_time, end_time, purpose) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("iissss", $user_id, $room_id, $date, $start_time, $end_time, $purpose);
            
            if ($stmt->execute()) {
                $success = 'Reservasi berhasil dibuat! Menunggu persetujuan admin.';
            } else {
                $error = 'Gagal membuat reservasi!';
            }
        }
        $stmt->close();
    } else {
        $error = 'Silakan isi semua field!';
    }
}

// Get available rooms
$rooms = $conn->query("SELECT * FROM rooms WHERE status = 'available' ORDER BY name");

$pageTitle = 'Home - User';
require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<div class="container mt-4">
    <div class="jumbotron bg-light p-5 rounded-3 mb-4">
        <h1 class="display-4">Selamat Datang, <?php echo htmlspecialchars($_SESSION['name']); ?>!</h1>
        <p class="lead">Silakan pilih ruangan yang ingin Anda booking.</p>
        <hr class="my-4">
        <p>Reservasi Anda akan diproses oleh admin. Cek status reservasi Anda di menu "Reservasi Saya".</p>
    </div>
    
    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="mb-0"><i class="bi bi-door-open"></i> Ruangan Tersedia</h3>
        <div class="input-group" style="max-width: 300px;">
            <span class="input-group-text"><i class="bi bi-search"></i></span>
            <input type="text" class="form-control" id="searchRoom" placeholder="Cari ruangan...">
        </div>
    </div>
    
    <div id="searchLoading" class="alert alert-info d-none">
        <i class="bi bi-hourglass-split"></i> Mencari ruangan...
    </div>
    
    <div class="row" id="roomsContainer">
        <?php if ($rooms->num_rows > 0): ?>
            <?php while ($room = $rooms->fetch_assoc()): ?>
                <div class="col-md-4 mb-4">
                    <div class="card room-card h-100">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($room['name']); ?></h5>
                            <p class="card-text text-muted"><?php echo htmlspecialchars($room['description']); ?></p>
                            <div class="mb-3">
                                <i class="bi bi-people"></i> <strong>Kapasitas:</strong> <?php echo $room['capacity']; ?> orang
                            </div>
                            <button class="btn btn-primary w-100" onclick="bookRoom(<?php echo htmlspecialchars(json_encode($room)); ?>)">
                                <i class="bi bi-calendar-plus"></i> Book Sekarang
                            </button>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="alert alert-info">Tidak ada ruangan tersedia saat ini.</div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Booking Modal -->
<div class="modal fade" id="bookingModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" class="needs-validation" novalidate>
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Book Ruangan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="room_id" id="room_id">
                    
                    <div class="alert alert-info" id="roomInfo"></div>
                    
                    <div class="mb-3">
                        <label for="date" class="form-label">Tanggal</label>
                        <input type="date" class="form-control" id="date" name="date" 
                               min="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="start_time" class="form-label">Waktu Mulai</label>
                            <input type="time" class="form-control" id="start_time" name="start_time" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="end_time" class="form-label">Waktu Selesai</label>
                            <input type="time" class="form-control" id="end_time" name="end_time" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="purpose" class="form-label">Keperluan</label>
                        <textarea class="form-control" id="purpose" name="purpose" rows="3" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-send"></i> Kirim Reservasi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function bookRoom(room) {
    document.getElementById('room_id').value = room.id;
    document.getElementById('roomInfo').innerHTML = `
        <strong>${room.name}</strong><br>
        ${room.description}<br>
        <i class="bi bi-people"></i> Kapasitas: ${room.capacity} orang
    `;
    
    // Reset form
    document.getElementById('date').value = '';
    document.getElementById('start_time').value = '';
    document.getElementById('end_time').value = '';
    document.getElementById('purpose').value = '';
    
    const modal = new bootstrap.Modal(document.getElementById('bookingModal'));
    modal.show();
}

// AJAX Live Search Ruangan
let searchTimeout;
const searchInput = document.getElementById('searchRoom');
const roomsContainer = document.getElementById('roomsContainer');
const searchLoading = document.getElementById('searchLoading');

searchInput.addEventListener('input', function() {
    clearTimeout(searchTimeout);
    const searchTerm = this.value.trim();
    
    searchTimeout = setTimeout(() => {
        searchRooms(searchTerm);
    }, 500); // Debounce 500ms
});

function searchRooms(searchTerm) {
    // Show loading
    searchLoading.classList.remove('d-none');
    
    // Fetch API untuk search
    fetch(`api_search_rooms.php?search=${encodeURIComponent(searchTerm)}`)
        .then(response => response.json())
        .then(data => {
            searchLoading.classList.add('d-none');
            
            if (data.success) {
                renderRooms(data.rooms);
            } else {
                roomsContainer.innerHTML = '<div class="col-12"><div class="alert alert-danger">Terjadi kesalahan saat mencari ruangan.</div></div>';
            }
        })
        .catch(error => {
            searchLoading.classList.add('d-none');
            console.error('Error:', error);
            roomsContainer.innerHTML = '<div class="col-12"><div class="alert alert-danger">Terjadi kesalahan koneksi.</div></div>';
        });
}

function renderRooms(rooms) {
    if (rooms.length === 0) {
        roomsContainer.innerHTML = '<div class="col-12"><div class="alert alert-info">Tidak ada ruangan ditemukan.</div></div>';
        return;
    }
    
    let html = '';
    rooms.forEach(room => {
        html += `
            <div class="col-md-4 mb-4">
                <div class="card room-card h-100">
                    <div class="card-body">
                        <h5 class="card-title">${escapeHtml(room.name)}</h5>
                        <p class="card-text text-muted">${escapeHtml(room.description)}</p>
                        <div class="mb-3">
                            <i class="bi bi-people"></i> <strong>Kapasitas:</strong> ${room.capacity} orang
                        </div>
                        <button class="btn btn-primary w-100" onclick='bookRoom(${JSON.stringify(room)})'>
                            <i class="bi bi-calendar-plus"></i> Book Sekarang
                        </button>
                    </div>
                </div>
            </div>
        `;
    });
    
    roomsContainer.innerHTML = html;
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
</script>

<?php 
$conn->close();
require_once '../includes/footer.php'; 
?>
