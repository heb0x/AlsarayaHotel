<?php
if (!isset($active_page)) {
    $current_uri = $_SERVER['REQUEST_URI'] ?? '';
    $active_page = '';
    if (stripos($current_uri, 'services.php') !== false) $active_page = 'services';
    elseif (stripos($current_uri, 'offers.php') !== false) $active_page = 'offers';
    elseif (stripos($current_uri, 'rooms.php') !== false) $active_page = 'rooms';
    elseif (stripos($current_uri, 'Booking.php') !== false || stripos($current_uri, 'make_booking.php') !== false || stripos($current_uri, 'simulate_payment.php') !== false) $active_page = 'booking';
    elseif (stripos($current_uri, 'user_profile.php') !== false) $active_page = 'profile';
    elseif (stripos($current_uri, 'login.php') !== false) $active_page = 'login';
    else $active_page = 'home';
}
$nav_user_logged_in = isset($_SESSION['user_id']);
$nav_user_role = $_SESSION['role'] ?? '';
?>
<header class="site-navbar">
    <div class="site-navbar-inner">
        <a href="/Hotel_/index.php" class="site-brand" aria-label="ALSARAYA HOTEL">
            <img src="/Hotel_/public/images/Screenshot 2026-05-05 004307.png" width="85" height="85" alt="ALSARAYA HOTEL">
        </a>

        <button type="button" class="site-menu-toggle" id="siteMenuToggle" aria-label="فتح القائمة" aria-expanded="false">
            <i class="fas fa-bars"></i>
        </button>

        <nav class="site-nav" id="siteNav">
            <a class="site-nav-link <?php echo ($active_page === 'home') ? 'active' : ''; ?>" href="/Hotel_/index.php" data-tooltip="الذهاب إلى الصفحة الرئيسية">
                <i class="fa-solid fa-house"></i> الرئيسية
            </a>
            <a class="site-nav-link <?php echo ($active_page === 'services') ? 'active' : ''; ?>" href="/Hotel_/services.php" data-tooltip="استعراض الخدمات المتاحة">
                <i class="fa-solid fa-bell-concierge"></i> الخدمات
            </a>
            <a class="site-nav-link <?php echo ($active_page === 'offers') ? 'active' : ''; ?>" href="/Hotel_/offers.php" data-tooltip="عروض وتخفيضات حصرية">
                <i class="fa-solid fa-tags"></i> العروض
            </a>
            <a class="site-nav-link <?php echo ($active_page === 'rooms') ? 'active' : ''; ?>" href="/Hotel_/rooms.php" data-tooltip="استعراض الغرف المتاحة">
                <i class="fa-solid fa-bed"></i> الغرف
            </a>
            <a class="site-nav-link <?php echo ($active_page === 'booking') ? 'active' : ''; ?>" href="/Hotel_/Booking.php" data-tooltip="احجز غرفتك الآن">
                <i class="fa-solid fa-calendar-check"></i> الحجز
            </a>

            <?php if ($nav_user_logged_in): ?>
                <?php if ($nav_user_role === 'admin'): ?>
                    <a class="site-nav-link" href="/Hotel_/dashboard.php">
                        <i class="fa-solid fa-gauge-high"></i> لوحة التحكم
                    </a>
                <?php else: ?>
                    <a class="site-nav-link <?php echo ($active_page === 'profile') ? 'active' : ''; ?>" href="/Hotel_/user_profile.php">
                        <i class="fa-solid fa-circle-user"></i> صفحتي الشخصية
                    </a>
                <?php endif; ?>
                <a class="site-nav-link" href="/Hotel_/logout.php" data-tooltip="تسجيل الخروج">
                    <i class="fa-solid fa-arrow-right-to-bracket"></i> خروج
                </a>
            <?php else: ?>
                <a class="site-nav-link <?php echo ($active_page === 'login') ? 'active' : ''; ?>" href="/Hotel_/login.php" data-tooltip="تسجيل الدخول">
                    <i class="fa-solid fa-arrow-right-to-bracket"></i> تسجيل دخول
                </a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<script>
(function () {
    const btn = document.getElementById('siteMenuToggle');
    const nav = document.getElementById('siteNav');
    if (btn && nav) {
        btn.addEventListener('click', function () {
            const isOpen = nav.classList.toggle('open');
            btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }
})();
</script>
