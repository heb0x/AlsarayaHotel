<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/config/config.php';

// التحقق العالمي من توكن CSRF لجميع طلبات POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($token)) {
        http_response_code(403);
        // التحقق مما إذا كان الطلب عبارة عن AJAX/JSON
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || 
                  (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) ||
                  (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false);
        
        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'available' => false, 
                'success' => false, 
                'message' => 'عذراً، انتهت صلاحية الجلسة الأمنيّة (CSRF). يرجى تحديث الصفحة وإعادة المحاولة.'
            ], JSON_UNESCAPED_UNICODE);
        } else {
            header('Content-Type: text/html; charset=utf-8');
            echo "<div style='font-family: \"Tajawal\", Tahoma, Arial, sans-serif; text-align: center; margin: 100px auto; padding: 30px; max-width: 500px; border: 1px solid #f5c6cb; background-color: #f8d7da; color: #721c24; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); direction: rtl;'>";
            echo "<h2 style='margin-top: 0; color: #721c24;'><i class='fa-solid fa-triangle-exclamation'></i> حماية أمنية (CSRF)</h2>";
            echo "<p style='font-size: 16px; line-height: 1.6; color: #491217;'>فشل التحقق من صلاحية الطلب المرسل أو انتهت صلاحية الجلسة المفتوحة لحمايتك.</p>";
            echo "<hr style='border-top: 1px solid #f5c6cb; margin: 20px 0;'>";
            echo "<p style='font-size: 14px; color: #6c757d;'>الرجاء العودة إلى الصفحة السابقة، وتحديثها، ثم المحاولة مرة أخرى.</p>";
            echo "<button onclick='history.back()' style='padding: 10px 20px; background-color: #721c24; color: white; border: none; border-radius: 4px; font-weight: bold; cursor: pointer; transition: background 0.2s;'>العودة للخلف</button>";
            echo "</div>";
        }
        exit();
    }
}

$uri = $_SERVER['REQUEST_URI'];
$basePath = '/Hotel_';
$path = str_replace($basePath, '', $uri);
$path = trim(strtok($path, '?'), '/');

if ($path === 'index.php' && isset($_GET['route'])) {
    $path = trim($_GET['route'], '/');
}

$routes = [
    '' => ['HomeController', 'index'],
    'index.php' => ['HomeController', 'index'],
    
    // Auth
    'login.php' => ['AuthController', 'login'],
    'logout.php' => ['AuthController', 'logout'],
    'user_profile.php' => ['AuthController', 'profile'],
    
    // Frontend
    'rooms.php' => ['PageController', 'rooms'],
    'offers.php' => ['PageController', 'offers'],
    'services.php' => ['PageController', 'services'],
    
    // Booking
    'Booking.php' => ['BookingController', 'index'],
    'make_booking.php' => ['BookingController', 'makeBooking'],
    'simulate_payment.php' => ['BookingController', 'simulatePayment'],  
    'check_room_availability.php' => ['BookingController', 'checkAvailability'],
    'submit_booking.php' => ['BookingController', 'submitBooking'],
    
    // Admin
    'dashboard.php' => ['AdminController', 'dashboard'],
    'manage_rooms.php' => ['AdminController', 'manageRooms'],
    'manage_bookings.php' => ['AdminController', 'manageBookings'],
    'manage_offers.php' => ['AdminController', 'manageOffers'],
    'manage_services.php' => ['AdminController', 'manageServices'],
    'add_room.php' => ['AdminController', 'addRoom'],
    'add_offer.php' => ['AdminController', 'addOffer'],
    'add_service.php' => ['AdminController', 'addService'],
    'api/dashboard_stats.php' => ['ApiController', 'dashboardStats'],
    'edit_offer.php' => ['AdminController', 'editOffer'],
    'edit_service.php' => ['AdminController', 'editService'],
    'edit_room.php' => ['AdminController', 'editRoom'],
    // ... باقي المسارات ...
    
    // Social Login
    'social/google' => ['SocialAuthController', 'googleLogin'],
    'social/facebook' => ['SocialAuthController', 'facebookLogin'],
    'social/callback' => ['SocialAuthController', 'callback'],
];

if (array_key_exists($path, $routes)) {
    $controllerName = $routes[$path][0];
    $methodName = $routes[$path][1];
    require_once __DIR__ . "/app/Controllers/{$controllerName}.php";
    $controller = new $controllerName();
    $controller->$methodName();
} else {
    http_response_code(404);
    echo "<h2>خطأ 404 - الصفحة غير موجودة</h2>";
    echo "<p>المسار غير موجود: $path</p>";
}
?>