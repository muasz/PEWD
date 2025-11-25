<?php
/**
 * RESTful API untuk Room Reservation System
 * Endpoint: /api/rooms.php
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
 * GET - Read rooms
 * /api/rooms.php - Get all rooms
 * /api/rooms.php?id=1 - Get specific room
 * /api/rooms.php?status=available - Filter by status
 */
function handleGet() {
    $conn = getDBConnection();
    
    if (isset($_GET['id'])) {
        // Get single room
        $id = intval($_GET['id']);
        $stmt = $conn->prepare("SELECT * FROM rooms WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            sendResponse(200, true, 'Room found', $result->fetch_assoc());
        } else {
            sendResponse(404, false, 'Room not found');
        }
    } else {
        // Get all rooms or filtered
        $sql = "SELECT * FROM rooms";
        $params = [];
        
        if (isset($_GET['status'])) {
            $sql .= " WHERE status = ?";
            $params[] = $_GET['status'];
        }
        
        $sql .= " ORDER BY created_at DESC";
        
        if (!empty($params)) {
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $conn->query($sql);
        }
        
        $rooms = [];
        while ($row = $result->fetch_assoc()) {
            $rooms[] = $row;
        }
        
        sendResponse(200, true, 'Rooms retrieved', $rooms);
    }
    
    $conn->close();
}

/**
 * POST - Create new room
 * Requires: Admin authentication
 */
function handlePost() {
    requireAdmin();
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    $name = trim($data['name'] ?? '');
    $description = trim($data['description'] ?? '');
    $capacity = intval($data['capacity'] ?? 0);
    $status = $data['status'] ?? 'available';
    
    // Validation
    if (empty($name)) {
        sendResponse(400, false, 'Room name is required');
        return;
    }
    
    if ($capacity < 1) {
        sendResponse(400, false, 'Capacity must be at least 1');
        return;
    }
    
    if (!in_array($status, ['available', 'unavailable'])) {
        sendResponse(400, false, 'Invalid status');
        return;
    }
    
    $conn = getDBConnection();
    $stmt = $conn->prepare("INSERT INTO rooms (name, description, capacity, status) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssis", $name, $description, $capacity, $status);
    
    if ($stmt->execute()) {
        $newId = $conn->insert_id;
        sendResponse(201, true, 'Room created successfully', ['id' => $newId]);
    } else {
        sendResponse(500, false, 'Failed to create room');
    }
    
    $stmt->close();
    $conn->close();
}

/**
 * PUT - Update room
 * Requires: Admin authentication
 */
function handlePut() {
    requireAdmin();
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    $id = intval($data['id'] ?? 0);
    $name = trim($data['name'] ?? '');
    $description = trim($data['description'] ?? '');
    $capacity = intval($data['capacity'] ?? 0);
    $status = $data['status'] ?? 'available';
    
    // Validation
    if ($id < 1) {
        sendResponse(400, false, 'Valid room ID is required');
        return;
    }
    
    if (empty($name) || $capacity < 1) {
        sendResponse(400, false, 'Name and capacity are required');
        return;
    }
    
    $conn = getDBConnection();
    
    // Check if room exists
    $stmt = $conn->prepare("SELECT id FROM rooms WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        sendResponse(404, false, 'Room not found');
        $stmt->close();
        $conn->close();
        return;
    }
    
    // Update room
    $stmt = $conn->prepare("UPDATE rooms SET name = ?, description = ?, capacity = ?, status = ? WHERE id = ?");
    $stmt->bind_param("ssisi", $name, $description, $capacity, $status, $id);
    
    if ($stmt->execute()) {
        sendResponse(200, true, 'Room updated successfully');
    } else {
        sendResponse(500, false, 'Failed to update room');
    }
    
    $stmt->close();
    $conn->close();
}

/**
 * DELETE - Delete room
 * Requires: Admin authentication
 */
function handleDelete() {
    requireAdmin();
    
    $data = json_decode(file_get_contents('php://input'), true);
    $id = intval($data['id'] ?? $_GET['id'] ?? 0);
    
    if ($id < 1) {
        sendResponse(400, false, 'Valid room ID is required');
        return;
    }
    
    $conn = getDBConnection();
    
    // Check if room exists
    $stmt = $conn->prepare("SELECT id FROM rooms WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        sendResponse(404, false, 'Room not found');
        $stmt->close();
        $conn->close();
        return;
    }
    
    // Delete room
    $stmt = $conn->prepare("DELETE FROM rooms WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        sendResponse(200, true, 'Room deleted successfully');
    } else {
        sendResponse(500, false, 'Failed to delete room');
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
