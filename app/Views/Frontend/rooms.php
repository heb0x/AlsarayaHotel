<?php
// يتم إدارة الجلسة والكوكي في الـ Router

$today = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));

// استقبال تواريخ من الرابط (إذا جاء من البحث)
$check_in = $_GET['in'] ?? '';
$check_out = $_GET['out'] ?? '';
$selected_room_type = $_GET['type'] ?? '';

// جلب الغرف لمرة واحدة (للعرض الأولي)
require_once __DIR__ . '/../../Models/RoomModel.php';
$roomModel = new RoomModel($conn);
$rooms_result = $roomModel->getAllRooms('rooms.id DESC');

// تحديد ما إذا كان هناك بحث نشط (تم إدخال تواريخ)
$is_search_active = !empty($check_in) && !empty($check_out);

// تعريف جميع الخدمات
$allServicesList = [
    'wifi' => ['icon' => 'fa-wifi', 'label' => 'واي فاي مجاني'],
    'tv' => ['icon' => 'fa-tv', 'label' => 'شاشة ذكية 4K'],
    'ac' => ['icon' => 'fa-snowflake', 'label' => 'تكييف مركزي'],
    'coffee' => ['icon' => 'fa-coffee', 'label' => 'ماكينة قهوة'],
    'spa' => ['icon' => 'fa-spa', 'label' => 'جاكوزي / سبا'],
    'champagne' => ['icon' => 'fa-champagne-glasses', 'label' => 'شمبانيا ترحيبية'],
    'concierge' => ['icon' => 'fa-person-walking-luggage', 'label' => 'خدمة كونسيرج'],
    'gym' => ['icon' => 'fa-dumbbell', 'label' => 'نادي صحي'],
    'pool' => ['icon' => 'fa-water-ladder', 'label' => 'مسبح خاص'],
    'parking' => ['icon' => 'fa-car', 'label' => 'موقف سيارات خاص'],
    'medical' => ['icon' => 'fa-kit-medical', 'label' => 'خدمة طبية'],
    'room_service' => ['icon' => 'fa-concierge-bell', 'label' => 'خدمة الغرف 24/7'],
    'desk' => ['icon' => 'fa-laptop', 'label' => 'مكتب عمل'],
    'minibar' => ['icon' => 'fa-wine-bottle', 'label' => 'ميني بار'],
    'bath' => ['icon' => 'fa-bath', 'label' => 'حمام سبا'],
    'clock' => ['icon' => 'fa-clock', 'label' => 'تسجيل مرن'],
    'breakfast' => ['icon' => 'fa-utensils', 'label' => 'إفطار مجاني']
];

function getRoomServicesFromJson($servicesJson, $allServices) {
    if (empty($servicesJson)) return [];
    $servicesKeys = json_decode($servicesJson, true);
    if (!is_array($servicesKeys)) return [];
    $result = [];
    foreach ($servicesKeys as $key) {
        if (isset($allServices[$key])) {
            $result[] = $allServices[$key];
        }
    }
    return $result;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الغرف المتاحة - FIVE-STARS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/Hotel_/public/css/rooms.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/Hotel_/public/css/layout.css?v=<?php echo time(); ?>">
    <style>
        /* تنسيق خاص لعرض حالة الغرفة فقط عند البحث */
        .availability-tag {
            position: absolute;
            top: 15px;
            left: 15px;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: bold;
            z-index: 10;
        }
        .availability-available {
            background: #27ae60;
            color: white;
        }
        .availability-unavailable {
            background: #e74c3c;
            color: white;
        }
        .availability-hidden {
            display: none;
        }
    </style>
</head>
<body class="has-site-layout">

<?php $active_page = 'rooms'; include __DIR__ . '/partials/navbar.php'; ?>

<div class="hero-header">
    <h1><i class="fa-regular fa-calendar-check"></i> الغرف الفندقية</h1>
    <p>ابحث عن التواريخ ونوع الغرفة المناسب لك</p>
</div>

<div class="search-form-container">
    <form id="searchForm" class="search-form">
        <div class="form-group">
            <label><i class="fa-solid fa-calendar-import"></i> تاريخ الدخول</label>
            <input type="date" name="in" id="search_in" value="<?php echo htmlspecialchars($check_in); ?>" min="<?php echo $today; ?>">
        </div>
        <div class="form-group">
            <label><i class="fa-solid fa-calendar-export"></i> تاريخ المغادرة</label>
            <input type="date" name="out" id="search_out" value="<?php echo htmlspecialchars($check_out); ?>" min="<?php echo $tomorrow; ?>">
        </div>
        <div class="form-group">
            <label><i class="fa-solid fa-filter"></i> نوع الغرفة</label>
            <select id="roomTypeFilter">
                <option value="">جميع الأنواع</option>
                <option value="فردية">غرفة فردية</option>
                <option value="زوجية">غرفة زوجية</option>
                <option value="جناح فاخر">جناح فاخر</option>
                <option value="عائلية">غرفة عائلية</option>
                <option value="رئاسي">الجناح الرئاسي</option>
            </select>
        </div>
        <div class="form-group btn-group">
            <button type="submit" id="searchBtn"><i class="fa-solid fa-search"></i> بحث</button>
        </div>
    </form>
</div>

<div id="roomsGrid" class="rooms-grid">
    <?php
    if ($rooms_result && $rooms_result->num_rows > 0) {
        while ($room = $rooms_result->fetch_assoc()) {
            $roomId = $room['id'];
            $title = htmlspecialchars($room['title']);
            $desc = htmlspecialchars($room['description']);
            $price = number_format($room['price'], 2);
            // جلب الاسم العربي للنوع
            $roomTypesMap = [
                'single' => 'غرفة فردية',
                'double' => 'غرفة زوجية',
                'suite' => 'جناح فاخر',
                'family' => 'غرفة عائلية',
                'presidential' => 'الجناح الرئاسي'
            ];
            $type_key = $room['room_type'] ?? '';
            $type_ar = isset($roomTypesMap[$type_key]) ? $roomTypesMap[$type_key] : 'غير محدد';
            
            // تحديد الصورة الافتراضية بناءً على نوع الغرفة
            $defaultImage = 'default_single.png';
            if ($type_key === 'double') $defaultImage = 'default_double.png';
            else if ($type_key === 'family') $defaultImage = 'default_family.png';
            else if ($type_key === 'suite') $defaultImage = 'default_suite.png';
            else if ($type_key === 'presidential') $defaultImage = 'default_presidential.png';
            
            $imagePath = !empty($room['image']) ? "public/uploads/" . htmlspecialchars($room['image']) : "public/uploads/" . $defaultImage;
            
            $servicesJson = $room['services'] ?? '';
            $services = getRoomServicesFromJson($servicesJson, $allServicesList);
            
            // رابط الحجز (بدون تواريخ مسبقة)
            $bookingLink = "/Hotel_/Booking.php?room_id=" . $roomId;
            ?>
            <div class="luxury-card" data-room-id="<?php echo $roomId; ?>" data-room-type="<?php echo htmlspecialchars($type_ar); ?>">
                <!-- تاج حالة الغرفة - يظهر فقط عند البحث -->
                <div class="availability-tag availability-hidden" id="availability-tag-<?php echo $roomId; ?>"></div>
                <div class="card-image">
                    <img src="<?php echo $imagePath; ?>" alt="<?php echo $title; ?>" loading="lazy">
                    <div class="price-badge" data-tooltip="سعر الليلة الواحدة">
                        <span dir="ltr">$<?php echo $price; ?></span> <small>/ ليلة</small>
                    </div>
                </div>
                <div class="card-body">
                    <h3 class="room-title"><?php echo htmlspecialchars($type_ar) . " - " . $title; ?></h3>
                    <p class="room-description"><?php echo $desc; ?></p>
                    
                    <?php if (!empty($services)): ?>
                    <div class="services-icons">
                        <?php foreach ($services as $service): ?>
                            <div class="service-item">
                                <i class="fa-solid <?php echo $service['icon']; ?>"></i>
                                <span><?php echo $service['label']; ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    
                    <a href="<?php echo $bookingLink; ?>" class="book-btn">
                        <i class="fa-regular fa-calendar-plus"></i> احجز الآن
                        <i class="fa-solid fa-arrow-left"></i>
                    </a>
                </div>
            </div>
            <?php
        }
    } else {
        echo '<div class="no-rooms-msg">
                <i class="fa-regular fa-face-frown" style="font-size: 3rem; color: #96806c;"></i>
                <h3 style="color:#4a2c2a;">لا توجد غرف مضافة بعد</h3>
                <p>سيتم إضافة غرف جديدة قريباً</p>
              </div>';
    }
    ?>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>

<script src="/Hotel_/public/js/dialog.js"></script>
<script src="/Hotel_/public/js/rooms.js?v=<?php echo time(); ?>"></script>

</body>
</html>