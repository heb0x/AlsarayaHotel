<?php
session_start();
require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['error' => 'غير مصرح لك بالوصول', 'success' => false]);
    exit();
}

// ========== جلب الإحصائيات ==========

// إجمالي الغرف
$rooms_count = 0;
$rooms_result = $conn->query("SELECT COUNT(*) as total FROM rooms");
if ($rooms_result) {
    $rooms_count = $rooms_result->fetch_assoc()['total'];
}

// إجمالي الحجوزات
$bookings_count = 0;
$bookings_result = $conn->query("SELECT COUNT(*) as total FROM bookings");
if ($bookings_result) {
    $bookings_count = $bookings_result->fetch_assoc()['total'];
}

// الغرف المتاحة اليوم (الغرف غير المحجوزة في تاريخ اليوم فقط)
$today = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));

$available_rooms = 0;
$stmt_available = $conn->prepare("SELECT COUNT(*) as available FROM rooms WHERE id NOT IN (
    SELECT room_id FROM bookings 
    WHERE (status = 'approved' OR status = 'pending')
    AND (check_in < ? AND check_out > ?)
)");
$stmt_available->bind_param("ss", $tomorrow, $today);
$stmt_available->execute();
$available_result = $stmt_available->get_result();
if ($available_result) {
    $available_rooms = $available_result->fetch_assoc()['available'];
}
$stmt_available->close();

// حجوزات مؤكدة
$approved_count = 0;
$check_column = $conn->query("SHOW COLUMNS FROM bookings LIKE 'status'");
if ($check_column && $check_column->num_rows > 0) {
    $approved_result = $conn->query("SELECT COUNT(*) as total FROM bookings WHERE status = 'approved'");
    if ($approved_result) {
        $approved_count = $approved_result->fetch_assoc()['total'];
    }
} else {
    $approved_count = $bookings_count;
}

// الخدمات المتاحة
$services_count = 0;
$services_check = $conn->query("SHOW TABLES LIKE 'services'");
if ($services_check && $services_check->num_rows > 0) {
    $services_result = $conn->query("SELECT COUNT(*) as total FROM services");
    if ($services_result) {
        $services_count = $services_result->fetch_assoc()['total'];
    }
}

// العروض الحالية
$offers_count = 0;
$offers_check = $conn->query("SHOW TABLES LIKE 'offers'");
if ($offers_check && $offers_check->num_rows > 0) {
    $offers_result = $conn->query("SELECT COUNT(*) as total FROM offers");
    if ($offers_result) {
        $offers_count = $offers_result->fetch_assoc()['total'];
    }
}

// آخر 5 حجوزات
$recent_bookings = [];
$recent_query = "SELECT b.*, r.title as room_name, u.username 
                 FROM bookings b 
                 JOIN rooms r ON b.room_id = r.id 
                 JOIN users u ON b.user_id = u.id 
                 ORDER BY b.id DESC LIMIT 5";
$recent_result = $conn->query($recent_query);
if ($recent_result && $recent_result->num_rows > 0) {
    while ($row = $recent_result->fetch_assoc()) {
        $recent_bookings[] = [
            'id' => $row['id'],
            'username' => $row['username'],
            'room_name' => $row['room_name'],
            'check_in' => $row['check_in'],
            'total_price' => $row['total_price'] ?? 0,
            'status' => $row['status']
        ];
    }
}

echo json_encode([
    'success' => true,
    'rooms_count' => $rooms_count,
    'bookings_count' => $bookings_count,
    'services_count' => $services_count,
    'offers_count' => $offers_count,
    'approved_count' => $approved_count,
    'available_rooms' => $available_rooms,
    'recent_bookings' => $recent_bookings
]);

$conn->close();
?>