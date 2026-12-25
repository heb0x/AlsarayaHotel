<?php
// session_start();
// db config included in router

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$service_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$service = null;

// جلب بيانات الخدمة
if ($service_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM services WHERE id = ?");
    $stmt->bind_param("i", $service_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result && $result->num_rows > 0) {
        $service = $result->fetch_assoc();
        $stmt->close();
    } else {
        header("Location: manage_services.php");
        exit();
    }
} else {
    header("Location: manage_services.php");
    exit();
}

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $price = (float)$_POST['price'];
    
    $new_image_name = $service['image']; // الاحتفاظ بالصورة القديمة افتراضياً
    
    // معالجة الصورة الجديدة إذا تم رفعها
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "public/uploads/";
        $imageFileType = strtolower(pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION));
        $new_image_name = 'service_' . uniqid() . '.' . $imageFileType;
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
            $old_image_path = "public/uploads/" . $service['image'];
            if (file_exists($old_image_path)) {
                unlink($old_image_path);
            }
        } else {
            $new_image_name = $service['image']; // استخدم الصورة القديمة إذا فشل الرفع
        }
    }
    
    $stmt_update = $conn->prepare("UPDATE services SET title = ?, description = ?, price = ?, image = ? WHERE id = ?");
    $stmt_update->bind_param("ssdsi", $title, $description, $price, $new_image_name, $service_id);
    
    if ($stmt_update->execute()) {
        $stmt_update->close();
        $message = "تم تعديل الخدمة بنجاح!";
        $messageType = "success";
        
        // إعادة تحميل البيانات الجديدة
        $stmt_get = $conn->prepare("SELECT * FROM services WHERE id = ?");
        $stmt_get->bind_param("i", $service_id);
        $stmt_get->execute();
        $result = $stmt_get->get_result();
        $service = $result->fetch_assoc();
        $stmt_get->close();
    } else {
        $message = "خطأ: " . $conn->error;
        $messageType = "error";
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تعديل خدمة | لوحة التحكم</title>
    <link rel="stylesheet" href="/Hotel_/public/css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
            <li><a href="/Hotel_/manage_services.php" class="active"><i class="fa-solid fa-concierge-bell"></i> الخدمات</a></li>
            <li><a href="/Hotel_/index.php" target="_blank"><i class="fa-solid fa-globe"></i> زيارة الموقع</a></li>
            <li style="margin-top: 200px;"><a href="/Hotel_/logout.php"><i class="fa-solid fa-right-from-bracket"></i> تسجيل الخروج</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <h1 class="page-title"><i class="fa-solid fa-edit"></i> تعديل خدمة</h1>
        
        <?php if ($message != ''): ?>
            <div class="alert alert-<?php echo $messageType; ?>" style="padding:12px; border-radius:8px; margin-bottom:20px; <?php echo ($messageType == 'success') ? 'background:#d4edda;color:#155724;' : 'background:#f8d7da;color:#721c24;'; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <div class="form-container" style="background:white; padding:25px; border-radius:15px; box-shadow:0 5px 15px rgba(0,0,0,0.1);">
            <form action="" method="POST" enctype="multipart/form-data">
                <?php csrf_token_field(); ?>
                <div class="form-group">
                    <label><i class="fa-solid fa-heading"></i> عنوان الخدمة</label>
                    <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($service['title']); ?>" required placeholder="مثال: إفطار يومي">
                </div>

                <div class="form-group">
                    <label><i class="fa-solid fa-file-lines"></i> وصف الخدمة</label>
                    <textarea name="description" class="form-control" required placeholder="وصف الخدمة..."><?php echo htmlspecialchars($service['description']); ?></textarea>
                </div>

                <div class="form-group">
                    <label><i class="fa-solid fa-dollar-sign"></i> السعر (دولار)</label>
                    <input type="number" step="0.01" name="price" class="form-control" value="<?php echo $service['price']; ?>" required placeholder="مثال: 25.00">
                </div>

                <div class="form-group">
                    <label><i class="fa-solid fa-image"></i> صورة الخدمة الحالية</label>
                    <div style="margin-bottom: 10px;">
                        <img src="/Hotel_/public/uploads/<?php echo $service['image']; ?>" alt="صورة الخدمة" style="width: 100px; height: 100px; object-fit: cover; border-radius: 10px;">
                    </div>
                    <label><i class="fa-solid fa-upload"></i> تغيير الصورة (اختياري)</label>
                    <input type="file" name="image" class="form-control" accept="image/*">
                    <small style="color:#96806c;">اتركه فارغاً للحفاظ على الصورة الحالية</small>
                </div>

                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save"></i> حفظ التعديلات</button>
                <a href="/Hotel_/manage_services.php" class="btn btn-warning" style="background:#e67e22; color:white;">إلغاء</a>
            </form>
        </div>
    </main>
    <script src="/Hotel_/public/js/dialog.js"></script>
</body>
</html>