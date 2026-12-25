<?php
session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/Models/RoomModel.php';

header('Content-Type: application/json');

$roomModel = new RoomModel($conn);
$result = $roomModel->getAllRooms('title ASC');

$rooms = [];
if ($result) {
    while ($room = $result->fetch_assoc()) {
        $rooms[] = $room;
    }
}

echo json_encode([
    'success' => true,
    'rooms' => $rooms
]);

$conn->close();
?>