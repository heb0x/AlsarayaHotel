<?php
// يتم تمرير $offers_result من PageController
// في PageController يجب تعديل الاستعلام لجلب العروض النشطة فقط

// حساب أقرب تاريخ انتهاء للتايمر
$nearest_end_date = null;
$offers_array = [];

if ($offers_result && $offers_result->num_rows > 0) {
    while ($row = $offers_result->fetch_assoc()) {
        $offers_array[] = $row;
        if ($row['end_date'] && ($nearest_end_date === null || $row['end_date'] < $nearest_end_date)) {
            $nearest_end_date = $row['end_date'];
        }
    }
    // إعادة تعيين المؤشر لعرض العروض مرة أخرى
    $offers_result->data_seek(0);
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>عروض فندق Five-Stars | فخامة بلا حدود</title>

    <!-- أيقونات Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <!-- خط Tajawal من Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;700;900&display=swap" rel="stylesheet">
    <!-- ملف CSS خارجي للعروض -->
    <link rel="stylesheet" href="/Hotel_/public/css/offers.css">
    <link rel="stylesheet" href="/Hotel_/public/css/layout.css?v=<?php echo time(); ?>">
</head>
<body class="has-site-layout">

    <?php $active_page = 'offers'; include __DIR__ . '/partials/navbar.php'; ?>

    <!-- =======================
         المحتوى الرئيسي للصفحة
         ======================= -->
    <div class="wrapper">

        <!-- عنوان القسم -->
        <h1 class="section-title reveal">عروض الإقامة الحصرية</h1>

        <!-- =======================
             كروت العروض
             ======================= -->
        <div class="offers-container">

            <!-- كروت العروض الديناميكية -->
            <?php
            if (!empty($offers_array)) {
                $count = 0;
                foreach($offers_array as $row) {
                    $activeClass = ($count == 0) ? 'active' : '';
                    $title = htmlspecialchars($row['title']);
                    $discount = htmlspecialchars($row['discount_percentage']);
                    $original_price = isset($row['original_price']) ? number_format($row['original_price'], 2) : '0.00';
                    $discounted_price = isset($row['discounted_price']) ? number_format($row['discounted_price'], 2) : '0.00';
                    $image = "public/uploads/" . htmlspecialchars($row['image']);
                    ?>
                    <div class="offer-card <?php echo $activeClass; ?>" style="background-image:url('<?php echo $image; ?>')">
                        <div class="offer-content">
                            <h2><?php echo $title; ?></h2>
<p><?php echo htmlspecialchars($row['description']); ?></p>                            
                            <!-- عرض الأسعار -->
                            <div class="price-box">
                                <?php 
                                    $roomTypesMap = [
                                        'single' => 'غرفة فردية',
                                        'double' => 'غرفة زوجية',
                                        'suite' => 'جناح فاخر',
                                        'family' => 'غرفة عائلية',
                                        'presidential' => 'الجناح الرئاسي'
                                    ];
                                    $type_key = $row['room_type'] ?? '';
                                    $discountText = !empty($type_key) && isset($roomTypesMap[$type_key]) ? 'خصم على ' . $roomTypesMap[$type_key] : 'خصم على إقامتك';
                                ?>
                                <span class="new-price" style="font-size: 1.2rem; color: #d4af37;"><?php echo $discountText; ?></span>
                                <span class="discount-badge" dir="ltr">-<?php echo $discount; ?>%</span>
                            </div>
                            
                            <?php if(isset($row['end_date']) && $row['end_date']): ?>
                                <div class="offer-expiry">
                                    <i class="fa-regular fa-clock"></i> ينتهي في: <?php echo date('d/m/Y', strtotime($row['end_date'])); ?>
                                </div>
                            <?php endif; ?>
                            
                            <a href="/Hotel_/Booking.php?type=offer&id=<?php echo $row['id']; ?>" class="btn-claim" style="text-decoration:none; display:inline-block;">احجز الآن</a>
                        </div>
                    </div>
                    <?php
                    $count++;
                }
            } else {
                echo "<p style='color:white; text-align:center; padding:50px;'>لا توجد عروض متاحة حالياً.</p>";
            }
            ?>
        </div>

        <!-- =======================
             العداد التنازلي لأقرب عرض
             ======================= -->
        <?php if ($nearest_end_date): ?>
        <section class="timer-wrap reveal">
            <div class="timer-info">
                <h2><i class="fa-regular fa-hourglass-half"></i> ينتهي العرض قريباً!</h2>
                <p>أسرع بالحجز قبل انتهاء صلاحية هذا العرض المميز</p>
            </div>
            <div class="timer-grid" dir="ltr">
                <div class="t-slot"><h2 id="days">00</h2><span>أيام</span></div>
                <div class="t-slot"><h2 id="hours">00</h2><span>ساعات</span></div>
                <div class="t-slot"><h2 id="minutes">00</h2><span>دقائق</span></div>
                <div class="t-slot"><h2 id="seconds">00</h2><span>ثواني</span></div>
            </div>
        </section>
        <?php endif; ?>

        <!-- =======================
             ميزات العروض (Features)
             ======================= -->
        <section class="features">
            <div class="f-card reveal">
                <div class="f-icon"><i class="fa-solid fa-bolt"></i></div>
                <h3>تأكيد فوري</h3>
                <p>احصل على رسالة التأكيد فور إتمام عملية الدفع مباشرة.</p>
            </div>
            <div class="f-card reveal">
                <div class="f-icon"><i class="fa-solid fa-van-shuttle"></i></div>
                <h3>توصيل مجاني</h3>
                <p>خدمة التوصيل من وإلى المطار مجانية لعملاء العروض.</p>
            </div>
            <div class="f-card reveal">
                <div class="f-icon"><i class="fa-solid fa-utensils"></i></div>
                <h3>إفطار ملكي</h3>
                <p>جميع العروض تشمل بوفيه إفطار عالمي لشخصين يومياً.</p>
            </div>
            <div class="f-card reveal">
                <div class="f-icon"><i class="fa-solid fa-clock-rotate-left"></i></div>
                <h3>إلغاء مرن</h3>
                <p>خطط بكل راحة مع ميزة الإلغاء المجاني قبل موعد الوصول.</p>
            </div>
        </section>
    </div>

  

<?php include __DIR__ . '/partials/footer.php'; ?>

<script>
    // تمرير أقرب تاريخ انتهاء من PHP إلى JavaScript
    <?php if ($nearest_end_date): ?>
        window.targetDate = "<?php echo $nearest_end_date; ?>T23:59:59";
    <?php endif; ?>
</script>

<script src="/Hotel_/public/js/offers.js?v=<?php echo time(); ?>"></script>

</body>
</html>