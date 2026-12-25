<footer class="site-footer">
    <div class="site-footer-inner">
        <div class="site-footer-brand">
            <i class="fa-solid fa-hotel"></i>
            <span>ALSARAYA HOTEL</span>
        </div>
        <div class="site-footer-links">
            <a href="/Hotel_/index.php">الرئيسية</a>
            <a href="/Hotel_/services.php">الخدمات</a>
            <a href="/Hotel_/offers.php">العروض</a>
            <a href="/Hotel_/rooms.php">الغرف</a>
            <a href="/Hotel_/Booking.php">الحجز</a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                    <a href="/Hotel_/dashboard.php">لوحة التحكم</a>
                <?php else: ?>
                    <a href="/Hotel_/user_profile.php">صفحتي الشخصية</a>
                <?php endif; ?>
            <?php else: ?>
                <a href="/Hotel_/login.php">تسجيل دخول</a>
            <?php endif; ?>
        </div>
        <p class="site-footer-copy">
            <i class="fa-regular fa-copyright"></i> 2026 ALSARAYA HOTEL - جميع الحقوق محفوظة | أرقى تجربة إقامة
        </p>
    </div>
</footer>
