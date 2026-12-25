<?php
// يتم تجهيز بيانات الحجز وإرسال البريد الإلكتروني في BookingController
?>

<!DOCTYPE html>
<html dir='rtl' lang='ar'>
<head>
    <meta charset='UTF-8'>
    <title>تم الحجز بنجاح - FIVE STARS</title>
    <link href='https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap' rel='stylesheet'>
    <link rel='stylesheet' href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css'>
    <link rel='stylesheet' href='/Hotel_/public/css/submit_booking.css?v=<?php echo time(); ?>'>
  
</head>
<body>
    <!-- شاشة التحميل -->
    <div id="loadingOverlay" class="loading-overlay">
        <div class="spinner"></div>
        <div class="loading-text" id="loadingText">جاري إرسال إيميل التأكيد...</div>
    </div>
    
    <div id="successCard" class="success-card">
        <div class="success-card-inner">
            <div class="success-icon">
                <i class="fa-solid fa-circle-check"></i>
            </div>
            <h1>تم الحجز بنجاح!</h1>
            <p class="booking-id">رقم الحجز: <strong>#<?php echo str_pad($booking_id, 6, '0', STR_PAD_LEFT); ?></strong></p>
            
            <div class="booking-details">
                <p><strong><i class="fa-solid <?php echo ($booking_type == 'offer' ? 'fa-tag' : 'fa-hotel'); ?>"></i> <?php echo ($booking_type == 'offer' ? 'العرض' : 'الغرفة'); ?>:</strong> <?php echo htmlspecialchars($room_name); ?></p>
                <p><strong><i class="fa-regular fa-calendar"></i> تاريخ الدخول:</strong> <?php echo htmlspecialchars($check_in); ?></p>
                <p><strong><i class="fa-regular fa-calendar"></i> تاريخ المغادرة:</strong> <?php echo htmlspecialchars($check_out); ?></p>
                <p><strong><i class="fa-solid fa-users"></i> عدد النزلاء:</strong> <?php echo htmlspecialchars($guests); ?> شخص</p>
                <p><strong><i class="fa-solid fa-dollar-sign"></i> المبلغ المدفوع:</strong> $<?php echo number_format($total_price, 2); ?></p>
                <p><strong><i class="fa-solid fa-credit-card"></i> طريقة الدفع:</strong> <?php echo ($payment_method == 'card' ? 'بطاقة ائتمان' : 'دفع نقدي'); ?></p>
                <p><strong><i class="fa-solid fa-receipt"></i> رقم المعاملة:</strong> <?php echo htmlspecialchars($transaction_id); ?></p>
            </div>
            
            <div>
                <a href="/Hotel_/user_profile.php" class="btn"><i class="fa-solid fa-user"></i> صفحتي الشخصية</a>
                <a href="/Hotel_/index.php" class="btn"><i class="fa-solid fa-home"></i> الرئيسية</a>
            </div>
        </div>
    </div>
    <script src='/Hotel_/public/js/submit_booking.js?v=<?php echo time(); ?>'></script>
    <!-- <script>
        // إخفاء شاشة التحميل وعرض بطاقة النجاح
        setTimeout(function() {
            const loadingOverlay = document.getElementById('loadingOverlay');
            const successCard = document.getElementById('successCard');
            
            if (loadingOverlay) {
                loadingOverlay.style.opacity = '0';
                setTimeout(function() {
                    loadingOverlay.style.display = 'none';
                    if (successCard) {
                        successCard.classList.add('show');
                    }
                }, 500);
            } else {
                if (successCard) {
                    successCard.classList.add('show');
                }
            }
        }, 2000); // 2 ثانية لمحاكاة إرسال الإيميل
    </script> -->
</body>
</html>