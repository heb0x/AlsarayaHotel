<?php
// session_start(); // يتم تشغيلها من router
// db config included in router

// التحقق من وجود عمود price في جدول services وإضافته إذا لم يكن موجوداً
$check_column = $conn->query("SHOW COLUMNS FROM services LIKE 'price'");
if ($check_column && $check_column->num_rows == 0) {
    $conn->query("ALTER TABLE services ADD COLUMN price DECIMAL(10,2) DEFAULT 0");
}

// ========== 1. استقبال البيانات من الرابط أو POST ==========
$booking_type = $_POST['booking_type'] ?? $_GET['type'] ?? 'room';
$item_id = $_POST['item_id'] ?? $_GET['item_id'] ?? $_GET['room_id'] ?? $_GET['id'] ?? null;
$check_in = $_POST['check_in'] ?? $_GET['in'] ?? '';
$check_out = $_POST['check_out'] ?? $_GET['out'] ?? '';
$guests = $_POST['guests'] ?? $_GET['guests'] ?? 1;

// ========== حساب عدد الليالي ==========
$date1 = new DateTime($check_in);
$date2 = new DateTime($check_out);
$nights = $date1->diff($date2)->days;
if ($nights == 0) $nights = 1;

// ========== 2. التأكد من أن المستخدم مسجل دخول ==========
if (!isset($_SESSION['user_id'])) {
    show_php_dialog('الرجاء تسجيل الدخول أولاً لإتمام الحجز', 'login.php');
}

// ========== 3. جلب بيانات العنصر (غرفة أو عرض) ==========
$item = null;
$item_title = '';
$item_price = 0;
$is_offer = false;

if ($booking_type == 'offer' && $item_id) {
    // جلب بيانات العرض
    $stmt = $conn->prepare("SELECT *, discounted_price as price FROM offers WHERE id = ?");
    $stmt->bind_param("i", $item_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result && $result->num_rows > 0) {
        $item = $result->fetch_assoc();
        $stmt->close();
        $item_title = $item['title'];
        $item_price = $item['discounted_price'];
        $is_offer = true;
    } else {
        header("Location: offers.php");
        exit();
    }
} elseif ($item_id) {
    // جلب بيانات الغرفة
    require_once __DIR__ . '/../../Models/RoomModel.php';
    $roomModel = new RoomModel($conn);
    $item = $roomModel->getRoomById($item_id);
    
    if ($item) {
        $item_title = $item['title'];
        $item_price = $item['price'];
        $is_offer = false;
    } else {
        header("Location: rooms.php");
        exit();
    }
} else {
    header("Location: " . ($booking_type == 'offer' ? 'offers.php' : 'rooms.php'));
    exit();
}

// حساب سعر الغرفة × عدد الليالي
$room_total_price = $item_price * $nights;

// ========== 4. جلب الخدمات من قاعدة البيانات ==========
$services_result = $conn->query("SELECT * FROM services ORDER BY title");
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تأكيد الحجز - FIVE STARS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/Hotel_/public/css/make_booking.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/Hotel_/public/css/layout.css?v=<?php echo time(); ?>">
</head>
<body class="has-site-layout">

<?php $active_page = 'booking'; include __DIR__ . '/partials/navbar.php'; ?>

<main class="site-page-main" style="padding: 36px 20px;">
<div class="container">
    <h2><i class="fa-solid fa-file-signature"></i> تأكيد تفاصيل الحجز</h2>

    <div class="item-summary">
        <p><strong><i class="fa-solid <?php echo $is_offer ? 'fa-tag' : 'fa-hotel'; ?>"></i> 
            <?php echo $is_offer ? 'العرض:' : 'الغرفة:'; ?></strong> 
            <?php echo htmlspecialchars($item_title); ?>
        </p>
        <?php if ($is_offer): ?>
            <div class="price-compare">
                <?php if (!empty($item['room_id']) && $item['original_price'] > 0): ?>
                    <span class="old-price">$<span id="display_old_price"><?php echo number_format($item['original_price'], 2); ?></span></span>
                    <span class="new-price">$<span id="display_item_price"><?php echo number_format($item['discounted_price'], 2); ?></span></span>
                <?php else: ?>
                    <span class="new-price">خصم <span id="display_discount_percentage"><?php echo $item['discount_percentage']; ?></span>% <span id="dynamic_price_container" style="display:none;">- السعر: $<span id="display_item_price">0.00</span></span></span>
                <?php endif; ?>
                <span class="discount-badge" dir="ltr">-<?php echo $item['discount_percentage']; ?>%</span>
            </div>
            
            <?php if (empty($item['room_id'])): ?>
                <div class="form-group" style="margin-top: 15px;">
                    <label><i class="fa-solid fa-bed"></i> <strong>اختر الغرفة التي تفضلها:</strong></label>
                    <select name="selected_room_id" id="selected_room_id" class="form-control" style="width: 100%; padding: 10px; border-radius: 5px; border: 1px solid #ddd;" required form="bookingForm">
                        <option value="">-- يرجى اختيار الغرفة --</option>
                        <?php 
                        if (!empty($available_rooms_list)) {
                            foreach($available_rooms_list as $room): 
                        ?>
                                <option value="<?php echo $room['id']; ?>" data-price="<?php echo $room['price']; ?>"><?php echo htmlspecialchars($room['title']); ?></option>
                        <?php 
                            endforeach; 
                        } else {
                            echo '<option value="" disabled>لا توجد غرف متاحة تتسع لهذا العدد في هذه التواريخ</option>';
                        }
                        ?>
                    </select>
                </div>
            <?php else: ?>
                <p><strong><i class="fa-solid fa-bed"></i> الغرفة المخصصة:</strong> <?php echo isset($offer_room) ? htmlspecialchars($offer_room['title']) : ''; ?></p>
                <input type="hidden" name="selected_room_id" value="<?php echo $item['room_id']; ?>" form="bookingForm">
            <?php endif; ?>
            
        <?php else: ?>
            <p><strong><i class="fa-solid fa-dollar-sign"></i> سعر الليلة:</strong> <span dir="ltr">$<?php echo number_format($item_price, 2); ?></span></p>
        <?php endif; ?>
        <p><strong><i class="fa-regular fa-calendar"></i> تاريخ الدخول:</strong> <?php echo $check_in; ?></p>
        <p><strong><i class="fa-regular fa-calendar"></i> تاريخ المغادرة:</strong> <?php echo $check_out; ?></p>
        <p><strong><i class="fa-solid fa-chart-line"></i> عدد الليالي:</strong> <?php echo $nights; ?> ليلة</p>
        <p><strong><i class="fa-solid fa-users"></i> عدد النزلاء:</strong> <?php echo $guests; ?> شخص</p>
        <p class="room-total"><strong><i class="fa-solid fa-calculator"></i> إجمالي سعر الغرفة (<span dir="ltr"><span id="display_nights"><?php echo $nights; ?></span> × $<span id="display_item_price_calc"><?php echo number_format($item_price, 2); ?></span></span>):</strong> <span dir="ltr">$<span id="display_room_total"><?php echo number_format($room_total_price, 2); ?></span></span></p>
    </div>

    <form action="/Hotel_/simulate_payment.php" method="POST" id="bookingForm">
        <?php csrf_token_field(); ?>
        <input type="hidden" name="booking_type" value="<?php echo $booking_type; ?>">
        <input type="hidden" name="item_id" value="<?php echo $item_id; ?>">
        <?php if (!$is_offer): ?>
            <input type="hidden" name="selected_room_id" value="<?php echo $item_id; ?>">
        <?php endif; ?>
        <input type="hidden" name="check_in" value="<?php echo $check_in; ?>">
        <input type="hidden" name="check_out" value="<?php echo $check_out; ?>">
        <input type="hidden" name="guests" value="<?php echo $guests; ?>">
        <input type="hidden" name="nights" value="<?php echo $nights; ?>">
        <?php if ($is_offer): ?>
            <input type="hidden" name="discount_percentage" id="discount_percentage" value="<?php echo $item['discount_percentage']; ?>">
        <?php endif; ?>
        <input type="hidden" name="item_price" id="item_price" value="<?php echo $item_price; ?>">
        <input type="hidden" name="room_total_price" id="room_total_price" value="<?php echo $room_total_price; ?>">
        <input type="hidden" name="payment_method" id="payment_method" value="">

        <div class="section-title">
            <i class="fa-solid fa-list-check"></i> خدمات إضافية لإقامتك
        </div>
        <div class="services-grid">
            <?php
            if ($services_result && $services_result->num_rows > 0) {
                while ($service = $services_result->fetch_assoc()) {
                    $service_id = $service['id'];
                    $service_title = htmlspecialchars($service['title']);
                    $service_desc = htmlspecialchars($service['description']);
                    $service_price = isset($service['price']) ? floatval($service['price']) : 0;
                    $service_image = !empty($service['image']) ? "public/uploads/" . htmlspecialchars($service['image']) : "https://placehold.co/50x50/4a2c2a/f3e6d4?text=S";
                    ?>
                    <label class="service-item">
                        <input type="checkbox" name="services[]" value="<?php echo $service_id; ?>" data-price="<?php echo $service_price; ?>" class="service-checkbox">
                        <div class="service-info">
                            <img src="<?php echo $service_image; ?>" alt="<?php echo $service_title; ?>">
                            <div class="service-details">
                                <h4><?php echo $service_title; ?></h4>
                               
                            </div>
                        </div>
                        <div class="service-price" dir="ltr">+$<?php echo number_format($service_price, 2); ?></div>
                    </label>
                    <?php
                }
            } else {
                echo '<div style="grid-column:1/-1; text-align:center; padding:20px; color:#96806c;">لا توجد خدمات إضافية حالياً</div>';
            }
            ?>
        </div>

        <div class="section-title">
            <i class="fa-solid fa-user"></i> البيانات الشخصية
        </div>
        <div class="form-group">
            <label><i class="fa-solid fa-user"></i> الاسم الكامل (كما في جواز السفر)</label>
            <input type="text" name="full_name" required placeholder="مثال: أحمد محمد عبدالله">
        </div>
        <div class="form-group">
            <label><i class="fa-solid fa-phone"></i> رقم الهاتف للتواصل</label>
            <input type="text" name="phone" required placeholder="مثال: 0912345678">
        </div>

        <div class="section-title">
            <i class="fa-solid fa-passport"></i> معلومات جواز السفر
        </div>
        <div class="form-group">
            <label><i class="fa-solid fa-id-card"></i> رقم جواز السفر</label>
            <input type="text" name="passport_number" required placeholder="مثال: A12345678">
            <div class="info-note">✓ أدخل رقم جواز السفر كما هو مكتوب في الوثيقة الرسمية</div>
        </div>

        <div class="section-title">
            <i class="fa-solid fa-credit-card"></i> طريقة الدفع
        </div>
        <div class="payment-methods">
            <div class="payment-option" data-method="card">
                <i class="fa-regular fa-credit-card"></i>
                <h4>بطاقة ائتمان</h4>
                <p>فيزا / ماستركارد</p>
            </div>
            <div class="payment-option" data-method="cash">
                <i class="fa-solid fa-money-bill-wave"></i>
                <h4>دفع نقدي</h4>
                <p>عند الوصول إلى الفندق</p>
            </div>
        </div>

        <div class="total-price sticky-summary" id="totalPriceDiv">
            <strong><i class="fa-solid fa-calculator"></i> الإجمالي النهائي:</strong>
            <span dir="ltr">$<span id="totalPrice"><?php echo number_format($room_total_price, 2); ?></span></span>
            <span id="priceBreakdown" style="display:block; font-size:14px; margin-top:5px; color:#555;">
                (الغرفة: <span dir="ltr">$<?php echo number_format($room_total_price, 2); ?></span>)
            </span>
        </div>

        <button type="submit" class="btn-confirm">تأكيد الحجز ومتابعة الدفع</button>
    </form>
</div>
</main>

<?php include __DIR__ . '/partials/footer.php'; ?>

<!-- شاشة التحميل -->
<div id="loadingOverlay" class="loading-overlay">
    <div class="spinner"></div>
    <div class="loading-text">جاري معالجة طلبك وإرسال إيميل التأكيد...</div>
</div>

<script src="/Hotel_/public/js/dialog.js"></script>
<script src="/Hotel_/public/js/make_booking.js?v=<?php echo time(); ?>"></script>

<!-- <script>
    // متغيرات الأسعار
    const roomTotalPrice = parseFloat(document.getElementById('room_total_price').value);
    const totalSpan = document.getElementById('totalPrice');
    const priceBreakdownSpan = document.getElementById('priceBreakdown');
    const checkboxes = document.querySelectorAll('.service-checkbox');
    const paymentOptions = document.querySelectorAll('.payment-option');
    const paymentMethodInput = document.getElementById('payment_method');
    const bookingForm = document.getElementById('bookingForm');
    
    // دالة تحديث الإجمالي النهائي
    function updateTotalPrice() {
        let servicesTotal = 0;
        let selectedServicesList = [];
        
        checkboxes.forEach(checkbox => {
            if (checkbox.checked) {
                let price = parseFloat(checkbox.dataset.price);
                if (!isNaN(price)) {
                    servicesTotal += price;
                    selectedServicesList.push(checkbox.closest('.service-item').querySelector('.service-details h4').innerText);
                }
            }
        });
        
        const grandTotal = roomTotalPrice + servicesTotal;
        totalSpan.textContent = grandTotal.toFixed(2);
        
        // تحديث تفصيل السعر
        let breakdownText = `(${roomTotalPrice.toFixed(2)} للغرفة`;
        if (servicesTotal > 0) {
            breakdownText += ` + ${servicesTotal.toFixed(2)} للخدمات`;
        }
        breakdownText += ` = ${grandTotal.toFixed(2)})`;
        priceBreakdownSpan.textContent = breakdownText;
    }
    
    // إضافة حدث التغيير لكل شيك بوكس
    checkboxes.forEach(checkbox => {
        checkbox.addEventListener('change', updateTotalPrice);
    });
    
    // اختيار طريقة الدفع
    paymentOptions.forEach(option => {
        option.addEventListener('click', function() {
            paymentOptions.forEach(opt => opt.classList.remove('selected'));
            this.classList.add('selected');
            paymentMethodInput.value = this.dataset.method;
        });
    });
    
    // التحقق من صحة النموذج قبل الإرسال
    bookingForm.addEventListener('submit', function(e) {
        if (!paymentMethodInput.value) {
            e.preventDefault();
            alert("⚠️ الرجاء اختيار طريقة الدفع");
            return false;
        }
        
        const fullName = document.querySelector('input[name="full_name"]').value.trim();
        if (!fullName) {
            e.preventDefault();
            alert("⚠️ الرجاء إدخال الاسم الكامل");
            return false;
        }
        
        const phone = document.querySelector('input[name="phone"]').value.trim();
        if (!phone) {
            e.preventDefault();
            alert("⚠️ الرجاء إدخال رقم الهاتف");
            return false;
        }
        
        const passportNumber = document.querySelector('input[name="passport_number"]').value.trim();
        if (!passportNumber) {
            e.preventDefault();
            alert("⚠️ الرجاء إدخال رقم جواز السفر");
            return false;
        }
        
        // تحديد وجهة الإرسال حسب طريقة الدفع
        if (paymentMethodInput.value === 'cash') {
            bookingForm.action = '/Hotel_/submit_booking.php';
        } else {
            bookingForm.action = '/Hotel_/simulate_payment.php';
        }
        
        return true;
    });
    
    // تشغيل الحساب الأولي
    updateTotalPrice();
</script> -->

</body>
</html>