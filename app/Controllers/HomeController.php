<?php
require_once __DIR__ . '/../Models/UserModel.php';
require_once __DIR__ . '/../Models/RoomModel.php';

class HomeController {
    
    public function index() {
        global $conn; // استخدام الاتصال بقاعدة البيانات

        $userModel = new UserModel($conn);
        $roomModel = new RoomModel($conn);

        // 1. منطق العمل (Business Logic) وتجهيز البيانات
        // التحقق من تذكر الدخول
        if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_user_id'])) {
            $user = $userModel->getUserById($_COOKIE['remember_user_id']);
            if ($user) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
            }
        }

        // جلب أسماء الغرف باستخدام RoomModel
        $rooms_result = $roomModel->getDistinctRoomTitles();

        // 2. استدعاء واجهة المستخدم (View) وتمرير البيانات لها ضمناً
        require_once __DIR__ . '/../Views/Frontend/index.php';
    }
}
