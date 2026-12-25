<?php
// session_start();
// db config included in router

// 1. التأكد من أن المستخدم مسجل دخول
// (تم نقل التحقق إلى AuthController)
// بيانات المستخدم ($user) وحجوزاته ($bookings_result) يتم إرسالها من AuthController
// 4. حساب إجمالي المبلغ لجميع الحجوزات (اختياري)
$total_spent = 0;
$bookings_array = [];
if ($bookings_result && $bookings_result->num_rows > 0) {
    while ($row = $bookings_result->fetch_assoc()) {
        $total_spent += $row['total_price'] ?? 0;
        $bookings_array[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>صفحتي الشخصية - FIVE-STARS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;700&display=swap" rel="stylesheet">
   <link rel="stylesheet" href="/Hotel_/public/css/user_profile.css?v=<?php echo time(); ?>">
   <link rel="stylesheet" href="/Hotel_/public/css/layout.css?v=<?php echo time(); ?>">
   
</head>
<body class="has-site-layout">

<?php $active_page = 'profile'; include __DIR__ . '/../Frontend/partials/navbar.php'; ?>

<main class="site-page-main" style="padding: 24px 16px;">

<div class="container">
    <div class="user-header">
        <div class="user-avatar"><i class="fa-solid fa-user"></i></div>
        <div>
            <h2 style="margin: 0;">مرحباً، <?php echo htmlspecialchars($user['username']); ?></h2>
            <p style="margin: 5px 0; color: #666;"><?php echo htmlspecialchars($user['email']); ?></p>
        </div>
        <div class="total-spent">
            <i class="fa-solid fa-coins"></i> إجمالي ما أنفقته: $<?php echo number_format($total_spent, 2); ?>
        </div>
    </div>

    <h3 style="margin-bottom: 20px;"><i class="fa-solid fa-clock-rotate-left"></i> تاريخ حجوزاتي</h3>

    <?php if (!empty($bookings_array)): ?>
        <?php foreach($bookings_array as $row): ?>
            <div class="booking-card" style="border-right-color: <?php echo ($row['status'] == 'approved') ? '#27ae60' : '#f39c12'; ?>">
                <div>
                    <h4 style="margin: 0 0 10px 0;"><?php echo htmlspecialchars($row['room_name']); ?></h4>
                    <p style="margin: 5px 0; font-size: 0.9rem; color: #555;">
                        <i class="fa-solid fa-calendar-days"></i> من <strong><?php echo $row['check_in']; ?></strong> إلى <strong><?php echo $row['check_out']; ?></strong>
                    </p>
                    <p style="margin: 5px 0; font-size: 0.8rem; color: #888;">رقم الحجز: #<?php echo $row['id']; ?></p>
                    <p style="margin: 5px 0; font-size: 0.8rem; color: var(--light-blue);">الخدمات الإضافية: <?php echo $row['additional_services'] ?? 'أساسية فقط'; ?></p>
                    <p style="margin: 5px 0; font-size: 0.8rem; color: #888;">رقم المعاملة: <?php echo $row['transaction_id'] ?? '—'; ?></p>
                </div>

                <div style="text-align: left;">
                    <div class="price-tag">
                        <i class="fa-solid fa-dollar-sign"></i> <?php echo number_format($row['total_price'] ?? 0, 2); ?>
                    </div>
                    <div style="margin-top: 10px;">
                        <?php if($row['status'] == 'pending'): ?>
                            <span class="status-pending"><i class="fa-solid fa-clock"></i> قيد المراجعة</span>
                        <?php elseif($row['status'] == 'approved'): ?>
                            <span class="status-approved"><i class="fa-solid fa-circle-check"></i> مؤكد</span>
                        <?php else: ?>
                            <span class="status-rejected"><i class="fa-solid fa-circle-xmark"></i> مرفوض</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        
        <!-- إجمالي المبلغ -->
        <div style="background: #f3e6d4; border-radius: 15px; padding: 15px 20px; margin-top: 20px; text-align: center;">
            <strong><i class="fa-solid fa-calculator"></i> إجمالي المبلغ المدفوع في جميع الحجوزات:</strong>
            <span style="color: #d4af37; font-size: 1.3rem; font-weight: bold;">$<?php echo number_format($total_spent, 2); ?></span>
        </div>
        
    <?php else: ?>
        <div style="text-align: center; padding: 50px; background: white; border-radius: 15px;">
            <i class="fa-solid fa-calendar-xmark" style="font-size: 3rem; color: #ccc;"></i>
            <p style="color: #888; margin-top: 15px;">ليس لديك أي حجوزات حالياً.</p>
            <a href="/Hotel_/Booking.php" style="color: var(--light-blue); text-decoration: none; font-weight: bold;">ابدأ رحلتك واحجز الآن!</a>
        </div>
    <?php endif; ?>
</div>
</main>

<?php include __DIR__ . '/../Frontend/partials/footer.php'; ?>

</body>
</html>