<?php
if (session_status() === PHP_SESSION_NONE) {
// session_start();
}
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
// db config included in router

// نظام تذكرني
if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_user_id'])) {
    $user = $_COOKIE['remember_user_id'];
    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->bind_param("s", $user);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['role'] = $row['role'];
    }
}

// ========== تعريف أنواع الغرف بالعربي ==========
$roomTypes = [
    'single' => [
        'name' => 'غرفة فردية',
        'name_en' => 'Single Room',
        'description' => 'غرفة فردية مريحة ومجهزة بكل ما تحتاجه لإقامة ممتعة. تحتوي على سرير فردي مفرد مع إطلالة هادئة، مثالية للمسافرين من رجال الأعمال.',
        'price_default' => 250,
        'services' => ['wifi', 'tv', 'ac', 'coffee', 'desk', 'clock']
    ],
    'double' => [
        'name' => 'غرفة زوجية',
        'name_en' => 'Double Room',
        'description' => 'غرفة زوجية فسيحة مع سرير مزدوج كبير الحجم (King Size)، ديكورات أنيقة وإضاءة رومانسية. مناسبة للأزواج والعرسان.',
        'price_default' => 450,
        'services' => ['wifi', 'tv', 'ac', 'coffee', 'bath', 'champagne', 'minibar']
    ],
    'suite' => [
        'name' => 'جناح فاخر',
        'name_en' => 'Luxury Suite',
        'description' => 'جناح فاخر يتكون من غرفة نوم منفصلة وغرفة معيشة واسعة. يتميز بإطلالة بانورامية على المدينة وجاكوزي خاص وخدمة كونسيرج على مدار الساعة.',
        'price_default' => 850,
        'services' => ['wifi', 'tv', 'ac', 'coffee', 'spa', 'champagne', 'concierge', 'minibar', 'bath']
    ],
    'family' => [
        'name' => 'غرفة عائلية',
        'name_en' => 'Family Room',
        'description' => 'غرفة عائلية كبيرة تتسع لـ 4-6 أشخاص، تحتوي على سرير مزدوج وسريرين مفردين. مناسبة للعائلات مع أطفال.',
        'price_default' => 600,
        'services' => ['wifi', 'tv', 'ac', 'coffee', 'room_service', 'minibar', 'clock', 'parking']
    ],
    'presidential' => [
        'name' => 'الجناح الرئاسي',
        'name_en' => 'Presidential Suite',
        'description' => 'الجناح الرئاسي - أفخم إقامة في الفندق. يضم غرفتي نوم وصالة طعام ومطبخ متكامل وحمام سبا خاص وشرفة بإطلالة ساحرة.',
        'price_default' => 1500,
        'services' => ['wifi', 'tv', 'ac', 'coffee', 'spa', 'champagne', 'concierge', 'gym', 'pool', 'fireplace', 'minibar', 'bath']
    ]
];

// ========== تعريف جميع الخدمات مع أيقوناتها ==========
$allServices = [
    'wifi' => ['label' => 'واي فاي مجاني', 'icon' => 'fa-wifi'],
    'tv' => ['label' => 'شاشة ذكية 4K', 'icon' => 'fa-tv'],
    'ac' => ['label' => 'تكييف مركزي', 'icon' => 'fa-snowflake'],
    'coffee' => ['label' => 'ماكينة قهوة', 'icon' => 'fa-coffee'],
    'spa' => ['label' => 'جاكوزي / سبا', 'icon' => 'fa-spa'],
    'concierge' => ['label' => 'خدمة كونسيرج', 'icon' => 'fa-person-walking-luggage'],
    'gym' => ['label' => 'نادي صحي', 'icon' => 'fa-dumbbell'],
    'pool' => ['label' => 'مسبح خاص', 'icon' => 'fa-water-ladder'],
    'parking' => ['label' => 'موقف سيارات خاص', 'icon' => 'fa-car'],
    'medical' => ['label' => 'خدمة طبية', 'icon' => 'fa-kit-medical'],
    'room_service' => ['label' => 'خدمة الغرف 24/7', 'icon' => 'fa-concierge-bell'],
    'desk' => ['label' => 'مكتب عمل', 'icon' => 'fa-laptop'],
    'mountain' => ['label' => 'إطلالة طبيعية', 'icon' => 'fa-mountain-sun'],
    'fireplace' => ['label' => 'مدفئة', 'icon' => 'fa-fire'],
    'bath' => ['label' => 'حمام سبا', 'icon' => 'fa-bath'],
    'clock' => ['label' => 'تسجيل مرن', 'icon' => 'fa-clock'],
    'breakfast' => ['label' => 'إفطار مجاني', 'icon' => 'fa-utensils'],
    'view' => ['label' => 'إطلالة على البحر', 'icon' => 'fa-water']
];

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $room_type_key = $_POST['room_type'];
    $title = $_POST['title'];
    $description = $_POST['description'];
    $price = (float)$_POST['price'];
    $selected_services = isset($_POST['services']) ? $_POST['services'] : [];
    $services_json = json_encode($selected_services);
    
    // معالجة الصورة (اختياري)
    $new_image_name = "";
    $uploadOk = 1;
    
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0 && $_FILES['image']['size'] > 0) {
        $target_dir = "public/uploads/";
        $imageFileType = strtolower(pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION));
        $new_image_name = uniqid() . '.' . $imageFileType;
        $target_file = $target_dir . $new_image_name;
        
        $check = getimagesize($_FILES["image"]["tmp_name"]);
        if($check !== false) {
            if (!move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
                $message = "حدث خطأ أثناء رفع الصورة.";
                $messageType = "error";
                $uploadOk = 0;
            }
        } else {
            $message = "الملف المرفوع ليس صورة.";
            $messageType = "error";
            $uploadOk = 0;
        }
    }

    if ($uploadOk == 1) {
        // التحقق من عدم تكرار اسم/رقم الغرفة
        require_once __DIR__ . '/../../Models/RoomModel.php';
        $roomModel = new RoomModel($conn);
        
        $check_schema = $conn->query("SHOW TABLES LIKE 'room_types'");
        if ($check_schema->num_rows == 0) {
            $stmt_check = $conn->prepare("SELECT id FROM rooms WHERE title = ?");
        } else {
            $stmt_check = $conn->prepare("SELECT id FROM room_types WHERE title = ?");
        }
        $stmt_check->bind_param("s", $title);
        $stmt_check->execute();
        $check_result = $stmt_check->get_result();
        
        if ($check_result->num_rows > 0) {
            $message = "رقم/اسم الغرفة موجود مسبقاً، الرجاء اختيار اسم آخر.";
            $messageType = "error";
        } else {
            if ($roomModel->addRoom($title, $description, $price, $new_image_name, $room_type_key, $selected_services)) {
                $message = "تم إضافة الغرفة بنجاح!";
                $messageType = "success";
            } else {
                $message = "خطأ في الإضافة";
                $messageType = "error";
            }
        }
    }
}

// AJAX للحصول على بيانات نوع الغرفة
if (isset($_GET['get_room_data']) && isset($_GET['room_type'])) {
    header('Content-Type: application/json');
    $room_type = $_GET['room_type'];
    if (isset($roomTypes[$room_type])) {
        echo json_encode([
            'title' => $roomTypes[$room_type]['name'],
            'title_en' => $roomTypes[$room_type]['name_en'],
            'description' => $roomTypes[$room_type]['description'],
            'price_default' => $roomTypes[$room_type]['price_default'],
            'services' => $roomTypes[$room_type]['services']
        ]);
    } else {
        echo json_encode(null);
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إضافة غرفة جديدة | لوحة التحكم</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/Hotel_/public/css/style.css?v=<?php echo time(); ?>">

    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
</head>
<body>

<aside class="sidebar">
    <div class="sidebar-header">
        <h2><i class="fa-solid fa-hotel"></i> إدارة الفندق</h2>
    </div>
    <ul class="sidebar-menu">
        <li><a href="/Hotel_/dashboard.php"><i class="fa-solid fa-chart-line"></i> الرئيسية</a></li>
        <li><a href="/Hotel_/manage_bookings.php"><i class="fa-solid fa-calendar-check"></i> الحجوزات</a></li>
        <li><a href="/Hotel_/manage_rooms.php"><i class="fa-solid fa-bed"></i> إدارة الغرف</a></li>
        <li><a href="/Hotel_/manage_offers.php"><i class="fa-solid fa-tags"></i> العروض</a></li>
        <li><a href="/Hotel_/manage_services.php"><i class="fa-solid fa-concierge-bell"></i> الخدمات</a></li>
        <li><a href="/Hotel_/index.php" target="_blank"><i class="fa-solid fa-globe"></i> زيارة الموقع</a></li>
    </ul>
</aside>

<main class="main-content">
    <h1 class="page-title"><i class="fa-solid fa-bed"></i> إضافة غرفة جديدة</h1>

    <?php if ($message != ''): ?>
        <div class="alert alert-<?php echo $messageType; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <div class="form-container">
        <form action="" method="POST" enctype="multipart/form-data" id="roomForm">
            <?php csrf_token_field(); ?>
            <div class="form-group">
                <label><i class="fa-solid fa-building"></i> نوع الغرفة</label>
                <select name="room_type" id="roomTypeSelect" class="form-control" required>
                    <option value="">-- اختر نوع الغرفة --</option>
                    <?php foreach ($roomTypes as $key => $type): ?>
                        <option value="<?php echo $key; ?>">
                            <?php echo $type['name']; ?> (<?php echo $type['name_en']; ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label><i class="fa-solid fa-hashtag"></i> رقم أو اسم الغرفة</label>
                <input type="text" name="title" id="roomTitle" class="form-control" required placeholder="مثال: 101 أو 304">
                <small class="price-hint">اكتب رقم الغرفة كما هو في الفندق الحقيقي لتمييزها</small>
            </div>

            <div class="form-group">
                <label><i class="fa-solid fa-file-lines"></i> وصف الغرفة</label>
                <textarea name="description" id="roomDescription" class="form-control" required placeholder="وصف مميزات ومحتويات الغرفة..."></textarea>
            </div>

            <div class="form-group">
                <label><i class="fa-solid fa-dollar-sign"></i> السعر (بالدولار) / ليلة</label>
                <input type="number" step="0.01" name="price" id="roomPrice" class="form-control" required placeholder="مثال: 450.00">
                <small class="price-hint">💡 السعر الافتراضي حسب نوع الغرفة سيظهر تلقائياً</small>
            </div>

            <div class="form-group">
                <label><i class="fa-solid fa-list-check"></i> خدمات ومميزات الغرفة</label>
                <div class="services-grid" id="servicesGrid">
                    <?php foreach ($allServices as $serviceKey => $serviceData): ?>
                        <label class="service-checkbox">
                            <input type="checkbox" name="services[]" value="<?php echo $serviceKey; ?>" class="service-check">
                            <i class="fa-solid <?php echo $serviceData['icon']; ?>" style="color: #96806c;"></i>
                            <span><?php echo $serviceData['label']; ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <small class="price-hint">✓ اختر الخدمات المتوفرة في هذه الغرفة (سيتم عرضها للمستخدم)</small>
            </div>

            <div class="form-group">
                <label><i class="fa-solid fa-image"></i> صورة الغرفة (اختياري)</label>
                <input type="file" name="image" class="form-control" accept="image/*">
                <small class="price-hint">إذا لم تقم برفع صورة، سيتم استخدام الصورة الافتراضية لنوع الغرفة.</small>
            </div>

            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save"></i> حفظ الغرفة</button>
        </form>
    </div>
</main>
<script>
    // هذه المتغيرات تأتي من PHP ويتم استخدامها في add_room.js
    window.roomTypesData = <?php echo json_encode($roomTypes); ?>;
</script>

<!-- استدعاء ملف JavaScript الخارجي -->
<script src="/Hotel_/public/js/dialog.js"></script>
<script src="/Hotel_/public/js/add_room.js?v=<?php echo time(); ?>"></script>


</body>
</html>




