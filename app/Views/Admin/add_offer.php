<?php
// session_start();
// db config included in router

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// التأكد من وجود الأعمدة في جدول offers
$conn->query("ALTER TABLE offers ADD COLUMN IF NOT EXISTS original_price DECIMAL(10,2) DEFAULT 0");
$conn->query("ALTER TABLE offers ADD COLUMN IF NOT EXISTS discounted_price DECIMAL(10,2) DEFAULT 0");
$conn->query("ALTER TABLE offers ADD COLUMN IF NOT EXISTS end_date DATE DEFAULT NULL");
$conn->query("ALTER TABLE offers ADD COLUMN IF NOT EXISTS start_date DATE DEFAULT NULL");
$conn->query("ALTER TABLE offers ADD COLUMN IF NOT EXISTS stay_start_date DATE DEFAULT NULL");
$conn->query("ALTER TABLE offers ADD COLUMN IF NOT EXISTS stay_end_date DATE DEFAULT NULL");
$conn->query("ALTER TABLE offers ADD COLUMN IF NOT EXISTS room_id INT NULL");

$message = '';
$messageType = '';

// جلب قائمة الغرف للاختيار
require_once __DIR__ . '/../../Models/RoomModel.php';
$roomModel = new RoomModel($conn);
$rooms_list = $roomModel->getAllRooms('title ASC');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $discount_percentage = (int)$_POST['discount_percentage'];
    $room_type = !empty($_POST['room_type']) ? $_POST['room_type'] : null;
    $room_id = null; // نضعها كفارغ دائمًا لأن العرض الآن للأنواع
    
    // لم نعد نحسب السعر الأصلي والمخفض هنا، لأنها أصبحت تعتمد على النسبة فقط
    $original_price = 0;
    $discounted_price = 0;
    
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $stay_start_date = !empty($_POST['stay_start_date']) ? $_POST['stay_start_date'] : null;
    $stay_end_date = !empty($_POST['stay_end_date']) ? $_POST['stay_end_date'] : null;
    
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
        // معالجة الصورة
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
            // إضافة عمود room_type في جدول offers إذا لم يكن موجوداً
            $conn->query("ALTER TABLE offers ADD COLUMN IF NOT EXISTS room_type VARCHAR(50) NULL");

            $stmt = $conn->prepare("INSERT INTO offers (title, description, discount_percentage, image, original_price, discounted_price, room_id, room_type, start_date, end_date, stay_start_date, stay_end_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssisddisssss", $title, $description, $discount_percentage, $new_image_name, $original_price, $discounted_price, $room_id, $room_type, $start_date, $end_date, $stay_start_date, $stay_end_date);
            
            if ($stmt->execute()) {
                $message = "تم إضافة العرض بنجاح!";
                $messageType = "success";
            } else {
                $message = "خطأ: " . $stmt->error;
                $messageType = "error";
            }
            $stmt->close();
        } else {
            $message = "حدث خطأ أثناء رفع الصورة.";
            $messageType = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>إضافة عرض | لوحة التحكم</title>
    <link rel="stylesheet" href="/Hotel_/public/css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
   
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
        <h1 class="page-title"><i class="fa-solid fa-tags"></i> إضافة عرض جديد</h1>
        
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
                    <input type="text" name="title" class="form-control" required placeholder="مثال: عرض نصف الموسم">
                </div>
                
                <div class="form-group">
                    <label><i class="fa-solid fa-file-lines"></i> وصف العرض</label>
                    <textarea name="description" class="form-control" required placeholder="وصف مفصل للعرض..."></textarea>
                </div>
                
                <div class="form-group">
                    <label><i class="fa-solid fa-percent"></i> نسبة التخفيض (%)</label>
                    <input type="number" name="discount_percentage" id="discount_percentage" class="form-control" required placeholder="مثال: 20" min="1" max="99">
                    <div id="discountHint" class="discount-hint">
                        <i class="fa-solid fa-info-circle"></i> أدخل نسبة التخفيض التي سيتم تطبيقها على السعر الأساسي للغرفة.
                    </div>
                </div>
                
                <div class="room-row">
                    <div class="form-group">
                        <label><i class="fa-solid fa-bed"></i> نوع الغرفة المعنية بالعرض</label>
                        <select name="room_type" id="room_type" class="form-control">
                            <option value="">جميع الأنواع (كل الغرف)</option>
                            <option value="single">غرفة فردية</option>
                            <option value="double">غرفة زوجية</option>
                            <option value="suite">جناح فاخر</option>
                            <option value="family">غرفة عائلية</option>
                            <option value="presidential">الجناح الرئاسي</option>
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
                        <input type="date" name="start_date" id="start_date" class="form-control" required min="<?php echo date('Y-m-d'); ?>">
                        <small style="color:#96806c;">✓ يمكن الحجز بدءاً من هذا التاريخ</small>
                    </div>
                    <div class="form-group">
                        <label><i class="fa-solid fa-calendar-times"></i> نهاية صلاحية العرض</label>
                        <input type="date" name="end_date" id="end_date" class="form-control" required>
                        <small style="color:#96806c;">✓ آخر يوم للحجز بالعرض</small>
                    </div>
                </div>
                
                <div class="section-divider"></div>
                <div class="section-title-small"><i class="fa-regular fa-calendar-check"></i> فترة الإقامة المطلوبة (اختياري)</div>
                
                <div class="stay-row">
                    <div class="form-group">
                        <label><i class="fa-solid fa-calendar-week"></i> بداية فترة الإقامة</label>
                        <input type="date" name="stay_start_date" id="stay_start_date" class="form-control">
                        <small style="color:#96806c;">✓ تاريخ بدء الإقامة المطلوبة (اختياري)</small>
                    </div>
                    <div class="form-group">
                        <label><i class="fa-solid fa-calendar-week"></i> نهاية فترة الإقامة</label>
                        <input type="date" name="stay_end_date" id="stay_end_date" class="form-control">
                        <small style="color:#96806c;">✓ تاريخ انتهاء الإقامة المطلوبة (اختياري)</small>
                    </div>
                </div>
                <div class="info-note" style="margin-top: 0;">
                    <i class="fa-solid fa-lightbulb"></i> إذا تركت حقول "فترة الإقامة المطلوبة" فارغة، فالعرض صالح لأي تواريخ إقامة (ضمن فترة صلاحية العرض)
                </div>
                
                <div class="form-group" style="margin-top: 20px;">
                    <label><i class="fa-solid fa-image"></i> صورة العرض</label>
                    <input type="file" name="image" class="form-control" accept="image/*" required>
                    <small style="color:#96806c;">يُفضل صورة بحجم 800×600 بكسل</small>
                </div>
                
                <button type="submit" class="btn-primary"><i class="fa-solid fa-save"></i> حفظ العرض</button>
            </form>
        </div>
    </main>
    <script src="/Hotel_/public/js/dialog.js"></script>
    <script src="/Hotel_/public/js/add_offer.js?v=<?php echo time(); ?>"></script>
    <!-- <script>
        // حساب نسبة التخفيض تلقائياً
        const originalPriceInput = document.getElementById('original_price');
        const discountedPriceInput = document.getElementById('discounted_price');
        const discountPercentInput = document.getElementById('discount_percentage');
        const discountHint = document.getElementById('discountHint');
        
        // ضبط الحد الأدنى لتاريخ نهاية العرض بناءً على تاريخ البداية
        const startDateInput = document.getElementById('start_date');
        const endDateInput = document.getElementById('end_date');
        
        if (startDateInput && endDateInput) {
            startDateInput.addEventListener('change', function() {
                if (this.value) {
                    endDateInput.min = this.value;
                    if (endDateInput.value && endDateInput.value < this.value) {
                        endDateInput.value = '';
                    }
                }
            });
        }
        
        // ضبط الحد الأدنى لتاريخ نهاية فترة الإقامة
        const stayStartInput = document.getElementById('stay_start_date');
        const stayEndInput = document.getElementById('stay_end_date');
        
        if (stayStartInput && stayEndInput) {
            stayStartInput.addEventListener('change', function() {
                if (this.value) {
                    stayEndInput.min = this.value;
                    if (stayEndInput.value && stayEndInput.value < this.value) {
                        stayEndInput.value = '';
                    }
                }
            });
        }
        
        function calculateDiscount() {
            const originalPrice = parseFloat(originalPriceInput.value);
            const discountedPrice = parseFloat(discountedPriceInput.value);
            
            if (originalPrice > 0 && discountedPrice > 0 && discountedPrice < originalPrice) {
                const discount = ((originalPrice - discountedPrice) / originalPrice * 100).toFixed(0);
                discountPercentInput.value = discount;
                discountHint.innerHTML = `<i class="fa-solid fa-percent"></i> نسبة التخفيض المحسوبة: ${discount}%`;
                discountHint.style.background = "#d4edda";
                discountHint.style.color = "#155724";
            } else if (originalPrice > 0 && discountedPrice > 0 && discountedPrice >= originalPrice) {
                discountHint.innerHTML = `<i class="fa-solid fa-warning"></i> السعر بعد التخفيض يجب أن يكون أقل من السعر الأصلي!`;
                discountHint.style.background = "#f8d7da";
                discountHint.style.color = "#721c24";
                discountPercentInput.value = '';
            } else {
                discountHint.innerHTML = `<i class="fa-solid fa-info-circle"></i> أدخل السعر الأصلي والسعر بعد التخفيض لحساب النسبة تلقائياً`;
                discountHint.style.background = "#f3e6d4";
                discountHint.style.color = "#4a2c2a";
            }
        }
        
        originalPriceInput.addEventListener('input', calculateDiscount);
        discountedPriceInput.addEventListener('input', calculateDiscount);
    </script> -->
</body>
</html>