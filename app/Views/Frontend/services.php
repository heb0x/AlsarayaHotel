<?php
// يتم تمرير $services_result من PageController
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>خدمات الفندق</title>

<!-- روابط الخطوط وأيقونات Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;700;900&display=swap" rel="stylesheet">
<!-- رابط CSS الخارجي -->
<link rel="stylesheet" href="/Hotel_/public/css/services.css">
<link rel="stylesheet" href="/Hotel_/public/css/layout.css?v=<?php echo time(); ?>">
</head>

<body class="has-site-layout">

<?php $active_page = 'services'; include __DIR__ . '/partials/navbar.php'; ?>

<!-- ====== قسم عنوان الخدمات ====== -->
<section class="services-header">
    <h1 class="services-title">خدماتنا الفندقية</h1>
    <p class="services-subtitle">أضف لمسة من الرفاهية لإقامتك مع خدماتنا الإضافية</p>
</section>

<!-- ====== حاوية الكروت (Cards Container) ====== -->
<div class="cards-container">
    <?php
    if ($services_result && $services_result->num_rows > 0) {
        while($row = $services_result->fetch_assoc()) {
            $title = htmlspecialchars($row['title']);
            $desc = htmlspecialchars($row['description']);
            $image = "public/uploads/" . htmlspecialchars($row['image']);
            $price = isset($row['price']) ? number_format($row['price'], 2) : '0.00';
            ?>
            <div class="flip-card">
                <div class="flip-card-inner">
                    <div class="flip-card-front" style="background-image:url('<?php echo $image; ?>');"></div>
                    <div class="flip-card-back">
                        <div class="content">
                            <h2><?php echo $title; ?></h2>
                            <p><?php echo $desc; ?></p>
                            <div class="service-price">
                                <span dir="ltr">$<?php echo $price; ?></span>
                                <span style="font-size:0.7rem;">/ للخدمة</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php
        }
    } else {
        echo "<p style='text-align:center; width:100%; color:#4a2c2a; padding:50px;'>لا توجد خدمات متاحة حالياً.</p>";
    }
    ?>
</div>

<!-- ====== تذييل الصفحة ====== -->
<?php include __DIR__ . '/partials/footer.php'; ?>

</body>
</html>




