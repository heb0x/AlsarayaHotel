<?php
// session_start();
// db config included in router

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$offer_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$offer = null;

// جلب بيانات العرض
if ($offer_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM offers WHERE id = ?");
    $stmt->bind_param("i", $offer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result && $result->num_rows > 0) {
        $offer = $result->fetch_assoc();
        $stmt->close();
    } else {
        header("Location: manage_offers.php");
        exit();
    }
} else {
    header("Location: manage_offers.php");
    exit();
}

// جلب قائمة الغرف للاختيار
require_once __DIR__ . '/../../Models/RoomModel.php';
$roomModel = new RoomModel($conn);
$rooms_list = $roomModel->getAllRooms('title ASC');

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $discount_percentage = (int)$_POST['discount_percentage'];
    $room_type = !empty($_POST['room_type']) ? $_POST['room_type'] : null;
    $room_id = null; // نضعها كفارغ دائمًا لأن العرض الآن للأنواع
    
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $stay_start_date = !empty($_POST['stay_start_date']) ? $_POST['stay_start_date'] : null;
    $stay_end_date = !empty($_POST['stay_end_date']) ? $_POST['stay_end_date'] : null;
    
    // لم نعد نحسب السعر الأصلي والمخفض هنا، لأنها أصبحت تعتمد على النسبة فقط
    $original_price = 0;
    $discounted_price = 0;
    
    // التحقق من صحة المدخلات
    if ($discount_percentage <= 0 || $discount_percentage >= 100) {
        $message = "نسبة التخفيض يجب أن تكون بين 1 و 99!";
        $messageType = "error";
    } elseif (empty($start_date) || empty($end_date)) {
        $message = "الرجاء تحديد تاريخ بدء العرض وتاريخ انتهاء العرض!";
        $messageType = "error";
    } elseif ($start_date > $end_date) {
        $message = "تاريخ بدء العرض يجب أن يكون قبل تاريخ انتهاء العرض!";
        $messageType = "error";
    } else {
        
        $new_image_name = $offer['image']; // الاحتفاظ بالصورة القديمة افتراضياً
        
        // معالجة الصورة الجديدة إذا تم رفعها
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $target_dir = "public/uploads/";
            $imageFileType = strtolower(pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION));
            $new_image_name = 'offer_' . uniqid() . '.' . $imageFileType;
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
                $old_image_path = "public/uploads/" . $offer['image'];
                if (file_exists($old_image_path)) {
                    unlink($old_image_path);
                }
            } else {
                $new_image_name = $offer['image'];
            }
        }
        
        $stmt_update = $conn->prepare("UPDATE offers SET title = ?, description = ?, discount_percentage = ?, original_price = ?, discounted_price = ?, image = ?, start_date = ?, end_date = ?, stay_start_date = ?, stay_end_date = ?, room_id = ?, room_type = ? WHERE id = ?");
        $stmt_update->bind_param("ssidssssssisi", $title, $description, $discount_percentage, $original_price, $discounted_price, $new_image_name, $start_date, $end_date, $stay_start_date, $stay_end_date, $room_id, $room_type, $offer_id);
        
        if ($stmt_update->execute()) {
            $stmt_update->close();
            $message = "تم تعديل العرض بنجاح!";
            $messageType = "success";
            
            // إعادة تحميل البيانات الجديدة
            $stmt_get = $conn->prepare("SELECT * FROM offers WHERE id = ?");
            $stmt_get->bind_param("i", $offer_id);
            $stmt_get->execute();
            $result = $stmt_get->get_result();
            $offer = $result->fetch_assoc();
            $stmt_get->close();
        } else {
            $message = "خطأ: " . $conn->error;
            $messageType = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تعديل عرض | لوحة التحكم</title>
    <link rel="stylesheet" href="/Hotel_/public/css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
    <!-- <style>
        .price-row, .date-row, .stay-row, .room-row {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .price-row .form-group, .date-row .form-group, .stay-row .form-group, .room-row .form-group {
            flex: 1;
            min-width: 200px;
        }
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-family: inherit;
        }
        .info-note {
            background: #f3e6d4;
            padding: 10px;
            border-radius: 8px;
            margin-top: 5px;
            font-size: 0.75rem;
            color: #4a2c2a;
        }
        .info-note i {
            color: #d4af37;
            margin-left: 5px;
        }
        .section-divider {
            border-top: 1px dashed #ddd;
            margin: 20px 0 15px;
            padding-top: 10px;
        }
        .section-title-small {
            font-weight: bold;
            color: #4a2c2a;
            margin-bottom: 15px;
            font-size: 0.9rem;
        }
        .section-title-small i {
            color: #d4af37;
            margin-left: 5px;
        }
        .current-image {
            margin-bottom: 15px;
        }
        .current-image img {
            width: 150px;
            height: 100px;
            object-fit: cover;
            border-radius: 10px;
            border: 1px solid #ddd;
        }
    </style> -->
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-header"><h2 style="color: white;"><i class="fa-solid fa-hotel"></i> إدارة الفندق</h2></div>
        <ul class="sidebar-menu">
            <li><a href="/Hotel_/dashboard.php"><i class="fa-solid fa-chart-line"></i> الرئيسية</a></li>
            <li><a href="/Hotel_/manage_bookings.php"><i class="fa-solid fa-calendar-check"></i> الحجوزات</a></li>
            <li><a href="/Hotel_/manage_rooms.php"><i class="fa-solid fa-bed"></i> إدارة الغرف</a></li>
            <li><a href="/Hotel_/manage_offers.php" class="active"><i class="fa-solid fa-tags"></i> العروض</a></li>
            <li><a href="/Hotel_/manage_services.php"><i class="fa-solid fa-concierge-bell"></i> الخدمات</a></li>
            <li><a href="/Hotel_/index.php" target="_blank"><i class="fa-solid fa-globe"></i> زيارة الموقع</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <h1 class="page-title"><i class="fa-solid fa-edit"></i> تعديل عرض</h1>
        
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?>" style="padding:12px; border-radius:8px; margin-bottom:20px; <?php echo ($messageType == 'success') ? 'background:#d4edda;color:#155724;' : 'background:#f8d7da;color:#721c24;'; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <div class="form-container" style="background:white; padding:25px; border-radius:15px; box-shadow:0 5px 15px rgba(0,0,0,0.1);">
            <form action="" method="POST" enctype="multipart/form-data">
                <?php csrf_token_field(); ?>
                <div class="form-group">
                    <label><i class="fa-solid fa-heading"></i> عنوان العرض</label>
                    <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($offer['title']); ?>" required placeholder="مثال: عرض نصف الموسم">
                </div>
                
                <div class="form-group">
                    <label><i class="fa-solid fa-file-lines"></i> وصف العرض</label>
                    <textarea name="description" class="form-control" required placeholder="وصف مفصل للعرض..."><?php echo htmlspecialchars($offer['description']); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label><i class="fa-solid fa-percent"></i> نسبة التخفيض (%)</label>
                    <input type="number" name="discount_percentage" id="discount_percentage" class="form-control" value="<?php echo $offer['discount_percentage']; ?>" required placeholder="مثال: 20" min="1" max="99">
                    <div id="discountHint" class="discount-hint">
                        <i class="fa-solid fa-info-circle"></i> أدخل نسبة التخفيض التي سيتم تطبيقها على السعر الأساسي للغرفة.
                    </div>
                </div>
                
                <div class="room-row">
                    <div class="form-group">
                        <label><i class="fa-solid fa-bed"></i> نوع الغرفة المعنية بالعرض</label>
                        <select name="room_type" id="room_type" class="form-control">
                            <option value="">جميع الأنواع (كل الغرف)</option>
                            <option value="single" <?php echo ($offer['room_type'] == 'single') ? 'selected' : ''; ?>>غرفة فردية</option>
                            <option value="double" <?php echo ($offer['room_type'] == 'double') ? 'selected' : ''; ?>>غرفة زوجية</option>
                            <option value="suite" <?php echo ($offer['room_type'] == 'suite') ? 'selected' : ''; ?>>جناح فاخر</option>
                            <option value="family" <?php echo ($offer['room_type'] == 'family') ? 'selected' : ''; ?>>غرفة عائلية</option>
                            <option value="presidential" <?php echo ($offer['room_type'] == 'presidential') ? 'selected' : ''; ?>>الجناح الرئاسي</option>
                        </select>
                        <div class="info-note">
                            <i class="fa-solid fa-info-circle"></i> اختر نوع الغرفة ليطبق العرض عليها، أو اتركه فارغاً ليشمل جميع الأنواع
                        </div>
                    </div>
                </div>
                
                <div class="section-divider"></div>
                <div class="section-title-small"><i class="fa-regular fa-calendar"></i> صلاحية العرض (فترة الحجز)</div>
                
                <div class="date-row">
                    <div class="form-group">
                        <label><i class="fa-solid fa-calendar-alt"></i> بداية صلاحية العرض</label>
                        <input type="date" name="start_date" id="start_date" class="form-control" value="<?php echo $offer['start_date']; ?>" required>
                        <small style="color:#96806c;">✓ يمكن الحجز بدءاً من هذا التاريخ</small>
                    </div>
                    <div class="form-group">
                        <label><i class="fa-solid fa-calendar-times"></i> نهاية صلاحية العرض</label>
                        <input type="date" name="end_date" id="end_date" class="form-control" value="<?php echo $offer['end_date']; ?>" required>
                        <small style="color:#96806c;">✓ آخر يوم للحجز بالعرض</small>
                    </div>
                </div>
                
                <div class="section-divider"></div>
                <div class="section-title-small"><i class="fa-regular fa-calendar-check"></i> فترة الإقامة المطلوبة (اختياري)</div>
                
                <div class="stay-row">
                    <div class="form-group">
                        <label><i class="fa-solid fa-calendar-week"></i> بداية فترة الإقامة</label>
                        <input type="date" name="stay_start_date" id="stay_start_date" class="form-control" value="<?php echo $offer['stay_start_date']; ?>">
                        <small style="color:#96806c;">✓ تاريخ بدء الإقامة المطلوبة (اختياري)</small>
                    </div>
                    <div class="form-group">
                        <label><i class="fa-solid fa-calendar-week"></i> نهاية فترة الإقامة</label>
                        <input type="date" name="stay_end_date" id="stay_end_date" class="form-control" value="<?php echo $offer['stay_end_date']; ?>">
                        <small style="color:#96806c;">✓ تاريخ انتهاء الإقامة المطلوبة (اختياري)</small>
                    </div>
                </div>
                <div class="info-note" style="margin-top: 0;">
                    <i class="fa-solid fa-lightbulb"></i> إذا تركت حقول "فترة الإقامة المطلوبة" فارغة، فالعرض صالح لأي تواريخ إقامة (ضمن فترة صلاحية العرض)
                </div>
                
                <div class="form-group" style="margin-top: 20px;">
                    <label><i class="fa-solid fa-image"></i> الصورة الحالية</label>
                    <div class="current-image">
                        <img src="/Hotel_/public/uploads/<?php echo $offer['image']; ?>" alt="صورة العرض">
                    </div>
                    <label><i class="fa-solid fa-upload"></i> تغيير الصورة (اختياري)</label>
                    <input type="file" name="image" class="form-control" accept="image/*">
                    <small style="color:#96806c;">اتركه فارغاً للحفاظ على الصورة الحالية</small>
                </div>
                
                <button type="submit" class="btn-primary"><i class="fa-solid fa-save"></i> حفظ التعديلات</button>
                <a href="/Hotel_/manage_offers.php" class="btn btn-warning" style="background:#e67e22; color:white; padding:12px 25px; border-radius:8px; text-decoration:none; margin-right:10px;">إلغاء</a>
            </form>
        </div>
    </main>
    <script src="/Hotel_/public/js/dialog.js"></script>
    <script src="/Hotel_/public/js/add_offer.js?v=<?php echo time(); ?>"></script>
  
</body>
</html>