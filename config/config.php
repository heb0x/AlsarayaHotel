<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- نظام الحماية المركزي ضد ثغرة الـ CSRF ---
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function get_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_token_field() {
    echo '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(get_csrf_token()) . '">';
}

function verify_csrf_token($token) {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "hotel_db";
$port = 3307; 

$conn = new mysqli($servername, $username, $password, $dbname, $port);

if ($conn->connect_error) {
    die("فشل الاتصال: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

// كود التذكر التلقائي الموحد (يشتغل في كل الصفحات)
if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_user_id'])) {
    $c_user_id = $_COOKIE['remember_user_id'];
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param("i", $c_user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res && $row = $res->fetch_assoc()) {
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['username'] = $row['username'];
        $_SESSION['role'] = $row['role'];
    }
    $stmt->close();
}

/**
 * يعرض نافذة حوار مخصصة وفاخرة من خلال PHP مع توجيه المستخدم لصفحة حقيقية
 * ليظهر الـ Dialog فوق تلك الصفحة بدلاً من شاشة فارغة.
 */
function show_php_dialog($message, $redirect_url = null, $is_back = false) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    $_SESSION['dialog_message'] = $message;
    
    // تحديد الأيقونة والعنوان تلقائياً
    if (strpos($message, '✓') !== false || strpos($message, 'بنجاح') !== false || strpos($message, 'مرحباً') !== false) {
        $_SESSION['dialog_title'] = 'نجاح العملية';
        $_SESSION['dialog_icon'] = 'fa-circle-check success';
    } elseif (strpos($message, '❌') !== false || strpos($message, 'خطأ') !== false || strpos($message, 'غير صحيحة') !== false || strpos($message, 'فشل') !== false) {
        $_SESSION['dialog_title'] = 'عذراً، خطأ';
        $_SESSION['dialog_icon'] = 'fa-circle-xmark error';
    } else {
        $_SESSION['dialog_title'] = 'تنبيه';
        $_SESSION['dialog_icon'] = 'fa-triangle-exclamation';
    }
    
    if ($is_back) {
        $referrer = $_SERVER['HTTP_REFERER'] ?? 'index.php';
        // لتفادي الحلقات اللانهائية إذا كان المرجع هو نفس الصفحة بطريقة خاطئة
        if (strpos($referrer, 'logout.php') !== false) {
            $referrer = 'index.php';
        }
        header("Location: " . $referrer);
    } elseif ($redirect_url) {
        header("Location: " . $redirect_url);
    } else {
        header("Location: index.php");
    }
    exit();
}

// فحص وعرض رسائل الحوار المخزنة في الجلسة فوق الصفحة الحالية بعد اكتمال تحميلها
if (isset($_SESSION['dialog_message'])) {
    $msg = $_SESSION['dialog_message'];
    $title = $_SESSION['dialog_title'] ?? 'تنبيه';
    $icon = $_SESSION['dialog_icon'] ?? 'fa-circle-exclamation';
    $callback = $_SESSION['dialog_callback'] ?? '';
    
    unset($_SESSION['dialog_message']);
    unset($_SESSION['dialog_title']);
    unset($_SESSION['dialog_icon']);
    unset($_SESSION['dialog_callback']);

    echo "<script>
        document.addEventListener('DOMContentLoaded', function() {
            function triggerDialog() {
                if (typeof showCustomDialog === 'function') {
                    showCustomDialog('" . addslashes($msg) . "', '" . addslashes($title) . "', '" . addslashes($icon) . "', function() {
                        " . $callback . "
                    });
                } else {
                    // إذا لم تكن مكتبة dialog.js محملة في الصفحة الهدف، نقوم بتحميلها ديناميكياً
                    var script = document.createElement('script');
                    script.src = '/Hotel_/public/js/dialog.js';
                    script.onload = function() {
                        showCustomDialog('" . addslashes($msg) . "', '" . addslashes($title) . "', '" . addslashes($icon) . "', function() {
                            " . $callback . "
                        });
                    };
                    document.head.appendChild(script);
                }
            }
            
            // ننتظر تحميل الصفحة بالكامل (بما فيها التنسيقات والخطوط والصور الخلفية)
            if (document.readyState === 'complete') {
                triggerDialog();
            } else {
                window.addEventListener('load', triggerDialog);
            }
        });
    </script>";
}
?>