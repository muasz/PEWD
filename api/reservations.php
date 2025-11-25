<?php
/**
 * RESTful API untuk Reservations
 * Endpoint: /api/reservations.php
 * Methods: GET, POST, PUT, DELETE
 */

require_once '../config/database.php';
require_once '../config/auth.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');

$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            handleGet();
            break;
        case 'POST':
            handlePost();
            break;
        case 'PUT':
            handlePut();
            break;
        case 'DELETE':
            handleDelete();
            break;
        default:
            sendResponse(405, false, 'Method not allowed');
    }
} catch (Exception $e) {
    sendResponse(500, false, 'Internal server error: ' . $e->getMessage());
}

/**
 * GET - Read reservations
 */
function handleGet() {
    requireLogin();
    
    $conn = getDBConnection();
    $user_id = $_SESSION['user_id'];
    $is_admin = isAdmin();
    
    if (isset($_GET['id'])) {
        // Get single reservation
        $id = intval($_GET['id']);
        
        if ($is_admin) {
            $sql = "SELECT r.*, u.name as user_name, u.email as user_email, rm.name as room_name 
                    FROM reservations r
                    JOIN users u ON r.user_id = u.id
                    JOIN rooms rm ON r.room_id = rm.id
                    WHERE r.id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id);
        } else {
            $sql = "SELECT r.*, rm.name as room_name 
                    FROM reservations r
                    JOIN rooms rm ON r.room_id = rm.id
                    WHERE r.id = ? AND r.user_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ii", $id, $user_id);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            sendResponse(200, true, 'Reservation found', $result->fetch_assoc());
        } else {
            sendResponse(404, false, 'Reservation not found');
        }
    } else {
        // Get all reservations
        if ($is_admin) {
            $sql = "SELECT r.*, u.name as user_name, u.email as user_email, rm.name as room_name 
                    FROM reservations r
                    JOIN users u ON r.user_id = u.id
                    JOIN rooms rm ON r.room_id = rm.id";
            
            if (isset($_GET['status'])) {
                $sql .= " WHERE r.status = ?";
            }
            
            $sql .= " ORDER BY r.created_at DESC";
            
            if (isset($_GET['status'])) {
                $stmt = $conn->prepare($sql);
                $status = $_GET['status'];
                $stmt->bind_param("s", $status);
                $stmt->execute();
                $result = $stmt->get_result();
            } else {
                $result = $conn->query($sql);
            }
        } else {
            $sql = "SELECT r.*, rm.name as room_name, rm.description as room_description
                    FROM reservations r
                    JOIN rooms rm ON r.room_id = rm.id
                    WHERE r.user_id = ?";
            
            if (isset($_GET['status'])) {
                $sql .= " AND r.status = ?";
            }
            
            $sql .= " ORDER BY r.created_at DESC";
            
            $stmt = $conn->prepare($sql);
            if (isset($_GET['status'])) {
                $status = $_GET['status'];
                $stmt->bind_param("is", $user_id, $status);
            } else {
                $stmt->bind_param("i", $user_id);
            }
            $stmt->execute();
            $result = $stmt->get_result();
        }
        
        $reservations = [];
        while ($row = $result->fetch_assoc()) {
            $reservations[] = $row;
        }
        
        sendResponse(200, true, 'Reservations retrieved', $reservations);
    }
    
    $conn->close();
}

/**
 * POST - Create new reservation
 */
function handlePost() {
    requireLogin();
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    $user_id = $_SESSION['user_id'];
    $room_id = intval($data['room_id'] ?? 0);
    $date = $data['date'] ?? '';
    $start_time = $data['start_time'] ?? '';
    $end_time = $data['end_time'] ?? '';
    $purpose = trim($data['purpose'] ?? '');
    
    // Validation
    if ($room_id < 1 || empty($date) || empty($start_time) || empty($end_time) || empty($purpose)) {
        sendResponse(400, false, 'All fields are required');
        return;
    }
    
    // Check time conflict
    $conn = getDBConnection();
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
        sendResponse(409, false, 'Room is already booked at this time');
        $stmt->close();
        $conn->close();
        return;
    }
    
    // Insert reservation
    $stmt = $conn->prepare("INSERT INTO reservations (user_id, room_id, date, start_time, end_time, purpose) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iissss", $user_id, $room_id, $date, $start_time, $end_time, $purpose);
    
    if ($stmt->execute()) {
        $newId = $conn->insert_id;
        sendResponse(201, true, 'Reservation created successfully', ['id' => $newId]);
    } else {
        sendResponse(500, false, 'Failed to create reservation');
    }
    
    $stmt->close();
    $conn->close();
}

/**
 * PUT - Update reservation (approve/reject)
 */
function handlePut() {
    requireAdmin();
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    $id = intval($data['id'] ?? 0);
    $status = $data['status'] ?? '';
    
    if ($id < 1) {
        sendResponse(400, false, 'Valid reservation ID is required');
        return;
    }
    
    if (!in_array($status, ['pending', 'approved', 'rejected'])) {
        sendResponse(400, false, 'Invalid status');
        return;
    }
    
    $conn = getDBConnection();
    
    // Check if reservation exists
    $stmt = $conn->prepare("SELECT id FROM reservations WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        sendResponse(404, false, 'Reservation not found');
        $stmt->close();
        $conn->close();
        return;
    }
    
    // Update status
    $stmt = $conn->prepare("UPDATE reservations SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $id);
    
    if ($stmt->execute()) {
        sendResponse(200, true, 'Reservation status updated successfully');
    } else {
        sendResponse(500, false, 'Failed to update reservation');
    }
    
    $stmt->close();
    $conn->close();
}

/**
 * DELETE - Cancel/delete reservation
 */
function handleDelete() {
    requireLogin();
    
    $data = json_decode(file_get_contents('php://input'), true);
    $id = intval($data['id'] ?? $_GET['id'] ?? 0);
    
    if ($id < 1) {
        sendResponse(400, false, 'Valid reservation ID is required');
        return;
    }
    
    $conn = getDBConnection();
    $user_id = $_SESSION['user_id'];
    $is_admin = isAdmin();
    
    // Check if reservation exists and user has permission
    if ($is_admin) {
        $stmt = $conn->prepare("SELECT id FROM reservations WHERE id = ?");
        $stmt->bind_param("i", $id);
    } else {
        // User can only delete their own pending reservations
        $stmt = $conn->prepare("SELECT id FROM reservations WHERE id = ? AND user_id = ? AND status = 'pending'");
        $stmt->bind_param("ii", $id, $user_id);
    }
    
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        sendResponse(404, false, 'Reservation not found or cannot be deleted');
        $stmt->close();
        $conn->close();
        return;
    }
    
    // Delete reservation
    $stmt = $conn->prepare("DELETE FROM reservations WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        sendResponse(200, true, 'Reservation deleted successfully');
    } else {
        sendResponse(500, false, 'Failed to delete reservation');
    }
    
    $stmt->close();
    $conn->close();
}

/**
 * Send JSON response
 */
function sendResponse($statusCode, $success, $message, $data = null) {
    http_response_code($statusCode);
    
    $response = [
        'success' => $success,
        'message' => $message,
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    if ($data !== null) {
        $response['data'] = $data;
    }
    
    echo json_encode($response, JSON_PRETTY_PRINT);
    exit;
}
?>
