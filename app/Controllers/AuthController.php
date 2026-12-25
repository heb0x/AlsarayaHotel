<?php
require_once __DIR__ . '/../Models/UserModel.php';
require_once __DIR__ . '/../Models/BookingModel.php';

class AuthController {
    public function login() {
        global $conn; require_once __DIR__ . '/../Views/Auth/login.php';
    }
    public function logout() {
        global $conn; require_once __DIR__ . '/../Views/Auth/logout.php';
    }
    public function profile() {
        global $conn;
        if (!isset($_SESSION['user_id'])) {
            header("Location: login.php");
            exit();
        }

        $userModel = new UserModel($conn);
        $bookingModel = new BookingModel($conn);

        $user_id = $_SESSION['user_id'];
        $user = $userModel->getUserById($user_id);
        $bookings_result = $bookingModel->getUserBookingsWithRoomTitle($user_id);

        require_once __DIR__ . '/../Views/Auth/user_profile.php';
    }
}

