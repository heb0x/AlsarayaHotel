<?php
// session_start();
// db config included in router

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// إذا لم تكن هناك جلسة، نبحث عن الكوكي (تذكرني)
if (!isset($_SESSION['user_id']) && isset($_COOKIE['user_login'])) {
    $user = $_COOKIE['user_login'];
    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->bind_param("s", $user);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['role'] = $row['role'];
    }
}

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $price = (float)$_POST['price']; // إضافة السعر

    // معالجة الصورة المرفوعة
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

    if ($uploadOk == 1) {
        if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
            // إضافة عمود price إذا لم يكن موجود
            $conn->query("ALTER TABLE services ADD COLUMN IF NOT EXISTS price DECIMAL(10,2) DEFAULT 0");
            
            $stmt = $conn->prepare("INSERT INTO services (title, description, image, price) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("sssd", $title, $description, $new_image_name, $price);
            
            if ($stmt->execute()) {
                $message = "تم إضافة الخدمة بنجاح!";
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إضافة خدمة | لوحة التحكم</title>
    <link rel="stylesheet" href="/Hotel_/public/css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
   
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
</head>
<body>

    <aside class="sidebar">
        <div class="sidebar-header">
            <h2 style="color: white;"><i class="fa-solid fa-hotel"></i> إدارة الفندق</h2>
        </div>
        <ul class="sidebar-menu">
            <li><a href="/Hotel_/dashboard.php"><i class="fa-solid fa-chart-line"></i> الرئيسية</a></li>
            <li><a href="/Hotel_/manage_bookings.php"><i class="fa-solid fa-calendar-check"></i> الحجوزات</a></li>
            <li><a href="/Hotel_/manage_rooms.php"><i class="fa-solid fa-bed"></i> إدارة الغرف</a></li>
            <li><a href="/Hotel_/manage_offers.php"><i class="fa-solid fa-tags"></i> العروض</a></li>
            <li><a href="/Hotel_/manage_services.php" class="active"><i class="fa-solid fa-concierge-bell"></i> الخدمات</a></li>
            <li><a href="/Hotel_/index.php" target="_blank"><i class="fa-solid fa-globe"></i> زيارة الموقع</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <h1 class="page-title">إضافة خدمة جديدة</h1>

        <?php if ($message != ''): ?>
            <div class="alert alert-<?php echo $messageType; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="form-container">
            <form action="" method="POST" enctype="multipart/form-data">
                <?php csrf_token_field(); ?>
                <div class="form-group">
                    <label>عنوان الخدمة</label>
                    <input type="text" name="title" class="form-control" required placeholder="مثال: إفطار يومي">
                </div>

                <div class="form-group">
                    <label>الوصف</label>
                    <textarea name="description" class="form-control" required placeholder="وصف الخدمة..."></textarea>
                </div>

                <div class="form-group">
                    <label>السعر (دولار)</label>
                    <input type="number" step="0.01" name="price" class="form-control" required placeholder="مثال: 25.00">
                </div>

                <div class="form-group">
                    <label>صورة الخدمة</label>
                    <input type="file" name="image" class="form-control" accept="image/*" required>
                </div>

                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save"></i> حفظ الخدمة</button>
                <a href="/Hotel_/manage_services.php" class="btn btn-warning" style="background:#e67e22; color:white;">رجوع للخدمات</a>
            </form>
        </div>
    </main>

    <script src="/Hotel_/public/js/dialog.js"></script>
</body>
</html>




