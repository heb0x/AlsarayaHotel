<?php
// يتم تجهيز $services_result و $message و $messageType من AdminController
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الخدمات | لوحة التحكم</title>
    <link rel="stylesheet" href="/Hotel_/public/css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
</head>
<body>

    <aside class="sidebar">
        <div class="sidebar-header">
            <h2 style="color: white;"><i class="fa-solid fa-hotel"></i> إدارة الفندق</h2>
        </div>
        <ul class="sidebar-menu">
            <li><a href="/Hotel_/dashboard.php"><i class="fa-solid fa-chart-line"></i> الرئيسية</a></li>
            <li><a href="/Hotel_/manage_bookings.php"><i class="fa-solid fa-calendar-check"></i> الحجوزات</a></li>
            <li><a href="/Hotel_/manage_rooms.php"><i class="fa-solid fa-bed"></i> إدارة الغرف</a></li>
            <li><a href="/Hotel_/manage_offers.php"><i class="fa-solid fa-tags"></i> العروض</a></li>
            <li><a href="/Hotel_/manage_services.php" class="active"><i class="fa-solid fa-concierge-bell"></i> الخدمات</a></li>
            <li><a href="/Hotel_/index.php" target="_blank"><i class="fa-solid fa-globe"></i> زيارة الموقع</a></li>
            <li style="margin-top: 200px;"><a href="/Hotel_/logout.php"><i class="fa-solid fa-right-from-bracket"></i> تسجيل الخروج</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 30px;">
            <h1 class="page-title" style="margin-bottom:0;">إدارة الخدمات</h1>
            <a href="/Hotel_/add_service.php" class="btn btn-primary"><i class="fa-solid fa-plus"></i> إضافة خدمة جديدة</a>
        </div>

        <?php if ($message != ''): ?>
            <div class="alert alert-<?php echo $messageType; ?>" style="padding:12px; border-radius:8px; margin-bottom:20px;">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>الصورة</th>
                        <th>عنوان الخدمة</th>
                        <th>الوصف</th>
                        <th>السعر</th>
                        <th>تاريخ الإضافة</th>
                        <th>إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($services_result && $services_result->num_rows > 0): ?>
                        <?php while($row = $services_result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $row['id']; ?></td>
                                <td>
                                    <img src="/Hotel_/public/uploads/<?php echo $row['image']; ?>" alt="صورة الخدمة" class="room-img" style="width: 60px; height: 60px; object-fit: cover; border-radius: 10px;">
                                 </td>
                                <td><?php echo htmlspecialchars($row['title']); ?></td>
                                <td><?php echo htmlspecialchars($row['description']); ?></td>
                                <td>$<?php echo number_format($row['price'], 2); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($row['created_at'])); ?></td>
                                <td class="action-btns" style="white-space: nowrap;">
                                    <a href="/Hotel_/edit_service.php?id=<?php echo $row['id']; ?>" class="btn-edit" style="background:#f39c12; color:white; padding:5px 12px; border-radius:5px; margin-left:8px; text-decoration:none; display:inline-block;">
                                        <i class="fa-solid fa-edit"></i> تعديل
                                    </a>
                                    <a href="/Hotel_/manage_services.php?delete=<?php echo $row['id']; ?>&csrf_token=<?php echo get_csrf_token(); ?>" class="btn-danger" onclick="return confirm('هل أنت متأكد من حذف هذه الخدمة؟');" style="background:#e74c3c; color:white; padding:5px 12px; border-radius:5px; text-decoration:none; display:inline-block;">
                                        <i class="fa-solid fa-trash"></i> حذف
                                    </a>
                                 </td>
                             </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 40px;">لا توجد خدمات مضافة حالياً.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <script src="/Hotel_/public/js/dialog.js"></script>
</body>
</html>