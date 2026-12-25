<?php
// session_start();
// db config included in router

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$room_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$room = null;

require_once __DIR__ . '/../../Models/RoomModel.php';
$roomModel = new RoomModel($conn);

// جلب بيانات الغرفة
if ($room_id > 0) {
    $room = $roomModel->getRoomById($room_id);
    if ($room) {
        $room['services_array'] = is_string($room['services']) ? (json_decode($room['services'], true) ?: []) : [];
    } else {
        header("Location: manage_rooms.php");
        exit();
    }
} else {
    header("Location: manage_rooms.php");
    exit();
}

// ========== تعريف أنواع الغرف بالعربي ==========
$roomTypes = [
    'single' => [
        'name' => 'غرفة فردية',
        'name_en' => 'Single Room',
        'description' => 'غرفة فردية مريحة ومجهزة بكل ما تحتاجه لإقامة ممتعة.',
        'price_default' => 250,
        'services' => ['wifi', 'tv', 'ac', 'coffee', 'desk', 'clock']
    ],
    'double' => [
        'name' => 'غرفة زوجية',
        'name_en' => 'Double Room',
        'description' => 'غرفة زوجية فسيحة مع سرير مزدوج كبير الحجم.',
        'price_default' => 450,
        'services' => ['wifi', 'tv', 'ac', 'coffee', 'bath', 'champagne', 'minibar']
    ],
    'suite' => [
        'name' => 'جناح فاخر',
        'name_en' => 'Luxury Suite',
        'description' => 'جناح فاخر يتكون من غرفة نوم منفصلة وغرفة معيشة واسعة.',
        'price_default' => 850,
        'services' => ['wifi', 'tv', 'ac', 'coffee', 'spa', 'champagne', 'concierge', 'minibar', 'bath']
    ],
    'family' => [
        'name' => 'غرفة عائلية',
        'name_en' => 'Family Room',
        'description' => 'غرفة عائلية كبيرة تتسع لـ 4-6 أشخاص.',
        'price_default' => 600,
        'services' => ['wifi', 'tv', 'ac', 'coffee', 'room_service', 'minibar', 'clock', 'parking']
    ],
    'presidential' => [
        'name' => 'الجناح الرئاسي',
        'name_en' => 'Presidential Suite',
        'description' => 'الجناح الرئاسي - أفخم إقامة في الفندق.',
        'price_default' => 1500,
        'services' => ['wifi', 'tv', 'ac', 'coffee', 'spa', 'champagne', 'concierge', 'gym', 'pool', 'fireplace', 'minibar', 'bath']
    ]
];

// ========== تعريف جميع الخدمات ==========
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
    
    $new_image_name = $room['image']; // الاحتفاظ بالصورة القديمة افتراضياً
    
    // التحقق من عدم تكرار اسم/رقم الغرفة (بصرف النظر عن هذه الغرفة نفسها)
    // التحقق من عدم تكرار اسم/رقم الغرفة
    $check_schema = $conn->query("SHOW TABLES LIKE 'room_types'");
    if ($check_schema->num_rows == 0) {
        $stmt_check = $conn->prepare("SELECT id FROM rooms WHERE title = ? AND id != ?");
        $stmt_check->bind_param("si", $title, $room_id);
    } else {
        // Find room_type_id to exclude
        $type_query = $conn->query("SELECT room_type_id FROM rooms WHERE id = " . intval($room_id));
        $rt_id = $type_query->num_rows > 0 ? $type_query->fetch_assoc()['room_type_id'] : 0;
        $stmt_check = $conn->prepare("SELECT id FROM room_types WHERE title = ? AND id != ?");
        $stmt_check->bind_param("si", $title, $rt_id);
    }
    $stmt_check->execute();
    $check_result = $stmt_check->get_result();
    
    if ($check_result->num_rows > 0) {
        $message = "رقم/اسم الغرفة موجود مسبقاً لغرفة أخرى، الرجاء اختيار اسم آخر.";
        $messageType = "error";
    } else {
        // معالجة الصورة الجديدة إذا تم رفعها
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0 && !empty($_FILES['image']['name'])) {
            $target_dir = "public/uploads/";
            $imageFileType = strtolower(pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION));
            $new_image_name = uniqid() . '.' . $imageFileType;
            $target_file = $target_dir . $new_image_name;
            $uploadOk = 1;
            
            $check = getimagesize($_FILES["image"]["tmp_name"]);
            if($check !== false) {
                $uploadOk = 1;
            } else {
                $message = "الملف المرفوع ليس صورة.";
                $messageType = "error";
                $uploadOk = 0;
            }
            
            if ($uploadOk == 1 && move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
                // حذف الصورة القديمة
                $old_image_path = "public/uploads/" . $room['image'];
                if (file_exists($old_image_path)) {
                    unlink($old_image_path);
                }
            } else {
                $new_image_name = $room['image'];
            }
        }
        
    if ($roomModel->updateRoom($room_id, $title, $description, $price, $new_image_name, $room_type_key, $selected_services)) {
        $message = "تم تعديل الغرفة بنجاح!";
        $messageType = "success";
        
        // إعادة تحميل البيانات الجديدة
        $room = $roomModel->getRoomById($room_id);
        $room['services_array'] = is_string($room['services']) ? (json_decode($room['services'], true) ?: []) : [];
    } else {
        $message = "خطأ أثناء التحديث.";
        $messageType = "error";
    }
    } // إغلاق else للتحقق من عدم التكرار
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تعديل غرفة | لوحة التحكم</title>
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
        <li><a href="/Hotel_/manage_rooms.php" class="active"><i class="fa-solid fa-bed"></i> إدارة الغرف</a></li>
        <li><a href="/Hotel_/manage_offers.php"><i class="fa-solid fa-tags"></i> العروض</a></li>
        <li><a href="/Hotel_/manage_services.php"><i class="fa-solid fa-concierge-bell"></i> الخدمات</a></li>
        <li><a href="/Hotel_/index.php" target="_blank"><i class="fa-solid fa-globe"></i> زيارة الموقع</a></li>
    </ul>
</aside>

<main class="main-content">
    <h1 class="page-title"><i class="fa-solid fa-edit"></i> تعديل غرفة</h1>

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
                        <option value="<?php echo $key; ?>" <?php echo ($room['room_type'] == $key) ? 'selected' : ''; ?>>
                            <?php echo $type['name']; ?> (<?php echo $type['name_en']; ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label><i class="fa-solid fa-hashtag"></i> رقم أو اسم الغرفة</label>
                <input type="text" name="title" id="roomTitle" class="form-control" value="<?php echo htmlspecialchars($room['title']); ?>" required placeholder="مثال: 101 أو 304">
                <small class="price-hint">اكتب رقم الغرفة كما هو في الفندق الحقيقي لتمييزها</small>
            </div>

            <div class="form-group">
                <label><i class="fa-solid fa-file-lines"></i> وصف الغرفة</label>
                <textarea name="description" id="roomDescription" class="form-control" required><?php echo htmlspecialchars($room['description']); ?></textarea>
            </div>

            <div class="form-group">
                <label><i class="fa-solid fa-dollar-sign"></i> السعر (بالدولار) / ليلة</label>
                <input type="number" step="0.01" name="price" id="roomPrice" class="form-control" value="<?php echo $room['price']; ?>" required>
                <small class="price-hint">💡 السعر الافتراضي حسب نوع الغرفة سيظهر تلقائياً</small>
            </div>

            <div class="form-group">
                <label><i class="fa-solid fa-list-check"></i> خدمات ومميزات الغرفة</label>
                <div class="services-grid" id="servicesGrid">
                    <?php foreach ($allServices as $serviceKey => $serviceData): ?>
                        <label class="service-checkbox">
                            <input type="checkbox" name="services[]" value="<?php echo $serviceKey; ?>" class="service-check" <?php echo in_array($serviceKey, $room['services_array']) ? 'checked' : ''; ?>>
                            <i class="fa-solid <?php echo $serviceData['icon']; ?>" style="color: #96806c;"></i>
                            <span><?php echo $serviceData['label']; ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <small class="price-hint">✓ اختر الخدمات المتوفرة في هذه الغرفة</small>
            </div>

            <div class="form-group">
                <label><i class="fa-solid fa-image"></i> الصورة الحالية</label>
                <div class="current-image">
                    <?php 
                        $defaultImage = 'default_single.png';
                        if ($room['room_type'] === 'double') $defaultImage = 'default_double.png';
                        else if ($room['room_type'] === 'family') $defaultImage = 'default_family.png';
                        else if ($room['room_type'] === 'suite') $defaultImage = 'default_suite.png';
                        else if ($room['room_type'] === 'presidential') $defaultImage = 'default_presidential.png';
                        
                        $imagePath = !empty($room['image']) ? "/Hotel_/public/uploads/" . htmlspecialchars($room['image']) : "/Hotel_/public/uploads/" . $defaultImage;
                    ?>
                    <img src="<?php echo $imagePath; ?>" alt="صورة الغرفة" style="max-width: 200px; border-radius: 8px;">
                </div>
                <label><i class="fa-solid fa-upload"></i> تغيير الصورة (اختياري)</label>
                <input type="file" name="image" class="form-control" accept="image/*">
                <small class="price-hint">اتركه فارغاً للحفاظ على الصورة الحالية</small>
            </div>

            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save"></i> حفظ التغييرات</button>
            <a href="/Hotel_/manage_rooms.php" class="btn btn-warning" style="background:#e67e22; color:white; padding:12px 25px; border-radius:8px; text-decoration:none; margin-right:10px;">إلغاء</a>
        </form>
    </div>
</main>
<!-- تعريف بيانات أنواع الغرف -->
<script>
    window.roomTypesData = <?php echo json_encode($roomTypes); ?>;
</script>

<!-- استدعاء ملفات الجافا سكريبت -->
<script src="/Hotel_/public/js/dialog.js"></script>
<script src="/Hotel_/public/js/add_room.js?v=<?php echo time(); ?>"></script>
</body>
</html>