<?php
// 1. بدء الجلسة للتمكن من مسحها
// session_start();

// 2. تفريغ جميع متغيرات الجلسة
$_SESSION = array();

// 3. تدمير الجلسة بالكامل من السيرفر
if (session_id() != "" || isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 2592000, '/');
}
session_destroy();

// 4. مسح كوكيز "تذكرني" (لأننا أضفناها سابقاً)
if (isset($_COOKIE['remember_user_id'])) {
    setcookie('remember_user_id', '', time() - 3600, '/');
}

// 5. تفريغ الـ sessionStorage في المتصفح والتوجيه للصفحة الرئيسية
echo "<script>
    sessionStorage.clear();
    window.location.href = 'index.php';
</script>";
exit(); // مهم جداً لإيقاف السكربت هنا
?>




