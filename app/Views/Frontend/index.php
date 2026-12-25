<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>التراث والتميّز | فندق خمس نجوم</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/Hotel_/public/css/style2.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/Hotel_/public/css/layout.css?v=<?php echo time(); ?>">
</head>
<body class="has-site-layout">

<?php $active_page = 'home'; include __DIR__ . '/partials/navbar.php'; ?>

<section class="home-section">
<header>

    <div class="promo-text">
        <img class="promo-image" src="/Hotel_/public/images/photo_2025-12-25_20-13-55.jpg" alt="صورة الفندق">

        <div class="promo-content">
            <h1>اكتشف الفخامة والراحة في فندقنا</h1>
            <p>انعم بإقامة لا تُنسى في قلب المدينة، حيث تلتقي الأناقة بالخدمة الشخصية</p>

            <div class="features-container" >
                <div class="f" data-tooltip="فندق مصنف 5 نجوم عالمياً">
                    <i class="fa-solid fa-star my-icon"></i>
                    <h4>فخامة خمس نجوم</h4>
                </div>
                <div class="f" data-tooltip="يقع في قلب المدينة القديمة">
                    <i class="fa-solid fa-location-dot my-icon"></i>
                    <h4>موقع مميز</h4>
                </div>
                <div class="f" data-tooltip="حاصل على جوائز في الضيافة">
                    <i class="fa-solid fa-award my-icon"></i>
                    <h4>حاصل على جوائز</h4>
                </div>
            </div>
            <div class="stats-container">
                <div class="stat-item">
                    <h1 class="counter" data-target="250">0</h1>
                    <p>غرفة فاخرة</p>
                </div>
                <div class="stat-item">
                    <h1 class="counter" data-target="15">0</h1>
                    <p>سنوات خبرة</p>
                </div>
                <div class="stat-item">
                    <h1 class="counter" data-target="98">0</h1>
                    <p>رضا النزلاء</p>
                </div>
            </div>
        </div>
    </div>
</header>
</section>

<section class="heritage-section"> 
    <div class="heritage-content">
        <h3 class="heritage-subtitle">التراث والتميّز</h3>
        <h1 class="heritage-title">اكتشف عالم الضيافة الراقية لدينا</h1>
        
        <div class="heritage-description">
            <p class="description-text">اختبر الفخامة التي لا تُضاهى في فندقنا، حيث يلتقي الرقي الكلاسيكي بالأناقة العصرية. لأكثر من أربعة عقود، نُقدّم تجارب لا تُنسى من خلال خدمة استثنائية واهتمام دقيق بكل التفاصيل.</p>
            <p class="description-text">لقد نال التزامنا بالتميّز تقديرًا من جوائز الضيافة العالمية المرموقة، مما يجعلنا الخيار المفضل للضيوف الباحثين عن الراحة والتميّز.</p>
        </div>
        
        <div class="features-row">
            <div class="feature-item">
                <div class="feature-icon-box">
                    <i class="fa-solid fa-hotel feature-icon"></i>
                </div>
                <div class="feature-content">
                    <h3 class="feature-title">الجناح الفاخر</h3>
                    <p class="feature-description">إقامات فاخرة مع إطلالات بانورامية على المدينة</p>
                </div>
            </div>
            
            <div class="feature-item">
                <div class="feature-icon-box">
                    <i class="fa-solid fa-star feature-icon"></i>
                </div>
                <div class="feature-content">
                    <h3 class="feature-title">خدمة حائزة على جوائز</h3>
                    <p class="feature-description">ضيافة شخصية تتجاوز كل التوقعات</p>
                </div>
            </div>
        </div>
        
        <div class="features-row second-row">
            <div class="feature-item">
                <div class="feature-icon-box">
                    <i class="fa-solid fa-utensils feature-icon"></i>
                </div>
                <div class="feature-content">
                    <h3 class="feature-title">مطاعم إيليت</h3>
                    <p class="feature-description">تجارب طهي استثنائية مقدمة من أشهر الطهاة</p>
                </div>
            </div>
            
            <div class="feature-item">
                <div class="feature-icon-box">
                    <i class="fa-solid fa-location-dot feature-icon"></i>
                </div>
                <div class="feature-content">
                    <h3 class="feature-title">الموقع المتميز</h3>
                    <p class="feature-description">يقع في قلب المنطقة الثقافية للمدينة</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/partials/footer.php'; ?>

<script src="/Hotel_/public/js/index.js?v=<?php echo time(); ?>"></script>
</body>
</html>