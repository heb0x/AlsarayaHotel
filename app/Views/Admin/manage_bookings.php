<?php
// يتم تجهيز $bookings_result و $message و $messageType من AdminController
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الحجوزات | لوحة التحكم</title>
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
            <li><a href="/Hotel_/manage_bookings.php" class="active"><i class="fa-solid fa-calendar-check"></i> الحجوزات</a></li>
            <li><a href="/Hotel_/manage_rooms.php"><i class="fa-solid fa-bed"></i> إدارة الغرف</a></li>
            <li><a href="/Hotel_/manage_offers.php"><i class="fa-solid fa-tags"></i> العروض</a></li>
            <li><a href="/Hotel_/manage_services.php"><i class="fa-solid fa-concierge-bell"></i> الخدمات</a></li>
            <li><a href="/Hotel_/index.php" target="_blank"><i class="fa-solid fa-globe"></i> زيارة الموقع</a></li>
            <li style="margin-top: 200px;"><a href="/Hotel_/logout.php"><i class="fa-solid fa-right-from-bracket"></i> تسجيل الخروج</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <h1 class="page-title">إدارة طلبات الحجز</h1>
        
        <!-- ملاحظة توضيحية -->
        <div class="info-note">
            <i class="fa-solid fa-info-circle"></i> 
            ملاحظة: جميع الحجوزات يتم تأكيدها تلقائياً بعد إتمام عملية الدفع. لا توجد حاجة لموافقة يدوية.
        </div>

        <?php if ($message != ''): ?>
            <div class="alert alert-<?php echo $messageType; ?>" style="padding:10px; border-radius:5px; margin-bottom:10px; background:#d4edda; color:#155724;">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>اسم الزبون</th>
                        <th>الهاتف</th>
                        <th>الغرفة</th>
                        <th>الوصول / المغادرة</th>
                        <th>عدد النزلاء</th>
                        <th>المبلغ</th>
                        <th>رقم المعاملة</th>
                        <th>الحالة</th>
                        <th>إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($bookings_result && $bookings_result->num_rows > 0): ?>
                        <?php while($row = $bookings_result->fetch_assoc()): ?>
                            <tr>
                                <td>#<?php echo $row['id']; ?></td>
                                <td><?php echo htmlspecialchars($row['customer_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['phone']); ?></td>
                                <td><?php echo htmlspecialchars($row['room_name']); ?></td>
                                <td><small><?php echo $row['check_in'] . ' → ' . $row['check_out']; ?></small></td>
                                <td><?php echo $row['guests'] ?? 1; ?> شخص</td>
                                <td><strong>$<?php echo number_format($row['total_price'] ?? 0, 2); ?></strong></td>
                                <td><small><?php echo $row['transaction_id'] ?? '—'; ?></small></td>
                                <td>
                                    <?php 
                                        if($row['status'] == 'approved'): 
                                            echo '<span class="status-approved"><i class="fa-solid fa-circle-check"></i> مؤكد</span>';
                                        elseif($row['status'] == 'pending'): 
                                            echo '<span class="status-pending"><i class="fa-solid fa-clock"></i> قيد الانتظار</span>';
                                        else: 
                                            echo '<span>' . htmlspecialchars($row['status']) . '</span>';
                                        endif;
                                    ?>
                                </td>
                                <td class="action-btns">
                                    <a href="/Hotel_/manage_bookings.php?action=delete&id=<?php echo $row['id']; ?>&csrf_token=<?php echo get_csrf_token(); ?>" class="btn-danger" onclick="return confirm('هل أنت متأكد من الحذف؟');">
                                        <i class="fa-solid fa-trash"></i> حذف
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="10" style="text-align: center;">لا توجد طلبات حجز حالياً.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>