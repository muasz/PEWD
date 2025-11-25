<?php
require_once '../config/database.php';

header('Content-Type: application/json');

$search = $_GET['search'] ?? '';
$conn = getDBConnection();

if (!empty($search)) {
    $stmt = $conn->prepare("SELECT * FROM rooms WHERE status = 'available' AND (name LIKE ? OR description LIKE ?) ORDER BY name");
    $searchTerm = "%$search%";
    $stmt->bind_param("ss", $searchTerm, $searchTerm);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query("SELECT * FROM rooms WHERE status = 'available' ORDER BY name");
}

$rooms = [];
while ($row = $result->fetch_assoc()) {
    $rooms[] = $row;
}

$conn->close();

echo json_encode([
    'success' => true,
    'count' => count($rooms),
    'rooms' => $rooms
]);
?>
