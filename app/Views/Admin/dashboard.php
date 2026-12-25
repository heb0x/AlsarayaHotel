<?php
// 1. إدارة الجلسة
if (session_status() === PHP_SESSION_NONE) { 
    session_start(); 
}

// 2. حماية الصفحة: التأكد من أن المستخدم أدمن
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// 3. جلب البيانات من AdminController
$rooms_count = $rooms_count ?? 0;
$bookings_count = $bookings_count ?? 0;
$services_count = $services_count ?? 0;
$offers_count = $offers_count ?? 0;
$approved_count = $approved_count ?? 0;
$available_rooms = $available_rooms ?? 0;
$recent_bookings = $recent_bookings ?? [];

$admin_name = isset($_SESSION['username']) ? $_SESSION['username'] : 'أدمن';
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم | الفندق</title>
    <link rel="stylesheet" href="/Hotel_/public/css/style.css?v=<?php echo time(); ?>">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
  
</head>
<body>

    <!-- السايد بار -->
    <aside class="sidebar">
        <div>
            <div class="sidebar-header">
                <h2><i class="fa-solid fa-hotel"></i> إدارة الفندق</h2>
            </div>
            <ul class="sidebar-menu">
                <li><a href="/Hotel_/dashboard.php" class="active"><i class="fa-solid fa-chart-line"></i> الرئيسية</a></li>
                <li><a href="/Hotel_/manage_bookings.php"><i class="fa-solid fa-calendar-check"></i> الحجوزات</a></li>
                <li><a href="/Hotel_/manage_rooms.php"><i class="fa-solid fa-bed"></i> إدارة الغرف</a></li>
                <li><a href="/Hotel_/manage_offers.php"><i class="fa-solid fa-tags"></i> العروض</a></li>
                <li><a href="/Hotel_/manage_services.php"><i class="fa-solid fa-concierge-bell"></i> الخدمات</a></li>
                <li><a href="/Hotel_/index.php" target="_blank"><i class="fa-solid fa-globe"></i> زيارة الموقع</a></li>
            </ul>
        </div>
        <!-- زر تسجيل الخروج في الأسفل -->
        <div class="sidebar-footer">
            <a href="/Hotel_/logout.php">
                <i class="fa-solid fa-right-from-bracket"></i> تسجيل الخروج
            </a>
        </div>
    </aside>

    <!-- المحتوى الرئيسي -->
    <main class="main-content">
        <h1 class="page-title"><i class="fa-solid fa-chart-line"></i> لوحة التحكم</h1>

        <div class="welcome-section">
            <div class="welcome-text">
                <h2><i class="fa-regular fa-hand-wave"></i> مرحباً بك، <?php echo htmlspecialchars($admin_name); ?> !</h2>
                <p>مرحباً بعودتك إلى لوحة التحكم. إليك ملخص سريع لأداء الفندق اليوم.</p>
            </div>
            <div class="welcome-date">
                <i class="fa-regular fa-calendar"></i>
                <?php 
                $weekdays = ['الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
                $months = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];
                echo $weekdays[date('w')] . '، ' . date('d') . ' ' . $months[date('n')-1] . ' ' . date('Y');
                ?>
            </div>
        </div>

        <div style="text-align: left; margin-bottom: 15px;">
            <button class="refresh-btn" onclick="refreshDashboard()">
                <i class="fa-solid fa-rotate-right"></i> تحديث البيانات
            </button>
        </div>

        <div class="cards-container">
            <!-- إجمالي الغرف -->
            <div class="card" onclick="location.href='/Hotel_/manage_rooms.php'">
                <div class="card-info">
                    <h3><i class="fa-solid fa-bed"></i> إجمالي الغرف</h3>
                    <h1 id="roomsCount"><?php echo $rooms_count; ?></h1>
                </div>
                <div class="card-icon"><i class="fa-solid fa-bed"></i></div>
            </div>
            
            <!-- إجمالي الحجوزات -->
            <div class="card" onclick="location.href='/Hotel_/manage_bookings.php'">
                <div class="card-info">
                    <h3><i class="fa-solid fa-calendar-check"></i> إجمالي الحجوزات</h3>
                    <h1 id="bookingsCount"><?php echo $bookings_count; ?></h1>
                </div>
                <div class="card-icon"><i class="fa-solid fa-calendar-check"></i></div>
            </div>
            
            <!-- حجوزات مؤكدة -->
            <div class="card" onclick="location.href='/Hotel_/manage_bookings.php?status=approved'">
                <div class="card-info">
                    <h3><i class="fa-solid fa-check-circle"></i> حجوزات مؤكدة</h3>
                    <h1 id="approvedCount"><?php echo $approved_count; ?></h1>
                </div>
                <div class="card-icon"><i class="fa-solid fa-check-circle"></i></div>
            </div>
            
            <!-- الغرف المتاحة اليوم -->
          
            <div class="card" onclick="location.href='/Hotel_/rooms.php?in=<?php echo date('Y-m-d'); ?>&out=<?php echo date('Y-m-d', strtotime('+1 day')); ?>'">
                <div class="card-info">
                    <h3><i class="fa-solid fa-door-open"></i> غرف متاحة اليوم</h3>
                    <h1 id="availableRooms"><?php echo $available_rooms; ?></h1>
                </div>
                <div class="card-icon"><i class="fa-solid fa-door-open"></i></div>
            </div>
            
            <!-- الخدمات المتاحة -->
            <div class="card" onclick="location.href='/Hotel_/manage_services.php'">
                <div class="card-info">
                    <h3><i class="fa-solid fa-concierge-bell"></i> الخدمات المتاحة</h3>
                    <h1 id="servicesCount"><?php echo $services_count; ?></h1>
                </div>
                <div class="card-icon"><i class="fa-solid fa-concierge-bell"></i></div>
            </div>
            
            <!-- العروض الحالية -->
            <div class="card" onclick="location.href='/Hotel_/manage_offers.php'">
                <div class="card-info">
                    <h3><i class="fa-solid fa-tags"></i> العروض الحالية</h3>
                    <h1 id="offersCount"><?php echo $offers_count; ?></h1>
                </div>
                <div class="card-icon"><i class="fa-solid fa-tags"></i></div>
            </div>
        </div>

        <div class="recent-section">
            <h3><i class="fa-solid fa-clock-rotate-left"></i> آخر الحجوزات</h3>
            <table class="recent-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>العميل</th>
                        <th>الغرفة</th>
                        <th>تاريخ الوصول</th>
                        <th>المبلغ</th>
                        <th>الحالة</th>
                    </tr>
                </thead>
                <tbody id="recentBookingsTable">
                    <?php if (!empty($recent_bookings)): ?>
                        <?php foreach($recent_bookings as $booking): ?>
                            <tr>
                                <td>#<?php echo $booking['id']; ?></td>
                                <td><?php echo htmlspecialchars($booking['username']); ?></td>
                                <td><?php echo htmlspecialchars($booking['room_name']); ?></td>
                                <td><?php echo $booking['check_in']; ?></td>
                                <td>$<?php echo number_format($booking['total_price'] ?? 0, 2); ?></td>
                                <td class="status-approved">
                                    <i class="fa-solid fa-circle-check"></i> مؤكد
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6" style="text-align:center;">لا توجد حجوزات حديثة</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <div id="loadingOverlay" class="loading-overlay">
        <div class="spinner"></div>
    </div>

    <script src="/Hotel_/public/js/dashboard.js?v=<?php echo time(); ?>"></script>
</body>
</html>