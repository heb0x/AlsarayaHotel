<?php
// يتم تجهيز $rooms_result و $message و $messageType من AdminController
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الغرف | لوحة التحكم</title>
    <link rel="stylesheet" href="/Hotel_/public/css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
</head>
<body>

    <aside class="sidebar">
        <div class="sidebar-header">
            <h2 style="color: white;"><i class="fa-solid fa-hotel" ></i> إدارة الفندق</h2>
        </div>
        <ul class="sidebar-menu">
            <li><a href="/Hotel_/dashboard.php"><i class="fa-solid fa-chart-line"></i> الرئيسية</a></li>
            <li><a href="/Hotel_/manage_bookings.php"><i class="fa-solid fa-calendar-check"></i> الحجوزات</a></li>
            <li><a href="/Hotel_/manage_rooms.php" class="active"><i class="fa-solid fa-bed"></i> إدارة الغرف</a></li>
            <li><a href="/Hotel_/manage_offers.php"><i class="fa-solid fa-tags"></i> العروض</a></li>
            <li><a href="/Hotel_/manage_services.php"><i class="fa-solid fa-concierge-bell"></i> الخدمات</a></li>
            <li><a href="/Hotel_/index.php" target="_blank"><i class="fa-solid fa-globe"></i> زيارة الموقع</a></li>
            <li style="margin-top: 200px;"><a href="/Hotel_/logout.php"><i class="fa-solid fa-right-from-bracket"></i> تسجيل الخروج</a></li>

        </ul>
    </aside>

    <main class="main-content">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h1 class="page-title" style="margin-bottom: 0;">إدارة الغرف</h1>
            <a href="/Hotel_/add_room.php" class="btn btn-primary"><i class="fa-solid fa-plus"></i> إضافة غرفة جديدة</a>
        </div>

        <?php if ($message != ''): ?>
            <div class="alert alert-<?php echo $messageType; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>الصورة</th>
                        <th>اسم الغرفة</th>
                        <th>نوع الغرفة</th>
                        <th>السعر</th>
                        <th>تاريخ الإضافة</th>
                        <th>إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($rooms_result->num_rows > 0): ?>
                        <?php 
                        $roomTypesMap = [
                            'single' => 'غرفة فردية',
                            'double' => 'غرفة زوجية',
                            'suite' => 'جناح فاخر',
                            'family' => 'غرفة عائلية',
                            'presidential' => 'الجناح الرئاسي'
                        ];
                        while($row = $rooms_result->fetch_assoc()): 
                            $type_ar = isset($row['room_type']) && isset($roomTypesMap[$row['room_type']]) ? $roomTypesMap[$row['room_type']] : 'غير محدد';
                            
                            $defaultImage = 'default_single.png';
                            if (isset($row['room_type'])) {
                                if ($row['room_type'] === 'double') $defaultImage = 'default_double.png';
                                else if ($row['room_type'] === 'family') $defaultImage = 'default_family.png';
                                else if ($row['room_type'] === 'suite') $defaultImage = 'default_suite.png';
                                else if ($row['room_type'] === 'presidential') $defaultImage = 'default_presidential.png';
                            }
                            
                            $imagePath = !empty($row['image']) ? "/Hotel_/public/uploads/" . htmlspecialchars($row['image']) : "/Hotel_/public/uploads/" . $defaultImage;
                        ?>
                            <tr>
                                <td><?php echo $row['id']; ?></td>
                                <td><img src="<?php echo $imagePath; ?>" alt="صورة الغرفة" class="room-img" style="width: 80px; height: 60px; object-fit: cover; border-radius: 5px;"></td>
                                <td><?php echo htmlspecialchars($row['title']); ?></td>
                                <td><span style="background: #f3e6d4; padding: 4px 8px; border-radius: 4px; font-size: 13px; color: #4a2c2a; font-weight: bold;"><i class="fa-solid fa-building"></i> <?php echo $type_ar; ?></span></td>
                                <td>$<?php echo number_format($row['price'], 2); ?></td>
                                <td><?php echo isset($row['created_at']) ? date('Y-m-d', strtotime($row['created_at'])) : 'غير متوفر'; ?></td>                                
                                <td class="action-btns" style="white-space: nowrap;">
                                    <a href="/Hotel_/edit_room.php?id=<?php echo $row['id']; ?>" class="btn-edit" style="background:#f39c12; color:white; padding:5px 12px; border-radius:5px; margin-left:8px; text-decoration:none; display:inline-block;">
                                        <i class="fa-solid fa-edit"></i> تعديل
                                    </a>
                                    <a href="/Hotel_/manage_rooms.php?delete=<?php echo $row['id']; ?>&csrf_token=<?php echo get_csrf_token(); ?>" class="btn btn-danger" onclick="return confirm('هل أنت متأكد من حذف هذه الغرفة؟');" style="background:#e74c3c; color:white; padding:5px 12px; border-radius:5px; text-decoration:none; display:inline-block;">
                                        <i class="fa-solid fa-trash"></i> حذف
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center;">لا توجد غرف مضافة حالياً.<?php echo 'cdc' ?></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <script src="/Hotel_/public/js/dialog.js"></script>
</body>
</html>