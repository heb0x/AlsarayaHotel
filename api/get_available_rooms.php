<?php
session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/Models/RoomModel.php';

header('Content-Type: application/json');

$check_in = isset($_GET['in']) ? $_GET['in'] : '';
$check_out = isset($_GET['out']) ? $_GET['out'] : '';

if (empty($check_in) || empty($check_out)) {
    echo json_encode(['success' => false, 'message' => 'الرجاء تحديد التواريخ']);
    exit();
}

$roomModel = new RoomModel($conn);
$result = $roomModel->getAvailableRoomsList($check_in, $check_out);

$rooms = [];
if ($result) {
    while ($room = $result->fetch_assoc()) {
        $room['is_available'] = true;
        $rooms[] = $room;
    }
}

echo json_encode([
    'success' => true,
    'rooms' => $rooms,
    'check_in' => $check_in,
    'check_out' => $check_out
]);

$conn->close();
?>