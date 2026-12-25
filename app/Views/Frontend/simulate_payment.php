<?php
// يتم جلب البيانات وحساب الإجمالي في BookingController
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>إتمام الدفع - FIVE STARS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/Hotel_/public/css/simulate_payment.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/Hotel_/public/css/layout.css?v=<?php echo time(); ?>">
</head>
<body class="has-site-layout">
    <?php $active_page = 'booking'; include __DIR__ . '/partials/navbar.php'; ?>
    <main class="site-page-main" style="display:flex; justify-content:center; align-items:center; padding: 36px 20px;">
    <div class="payment-container">
        <div class="payment-header">
            <h2><i class="fa-solid fa-credit-card"></i> إتمام الدفع</h2>
            <p>أدخل بيانات بطاقتك لإتمام عملية الحجز</p>
        </div>
        
        <div class="payment-body">
            <div class="amount-info">
                <div class="label">المبلغ المستحق</div>
                <div class="amount">$<?php echo number_format($total_amount, 2); ?></div>
            </div>
            
            <form id="paymentForm" method="POST" action="submit_booking.php">
                <?php csrf_token_field(); ?>
                <input type="hidden" name="booking_type" value="<?php echo htmlspecialchars($booking_type); ?>">
                <input type="hidden" name="item_id" value="<?php echo $item_id; ?>">
                <input type="hidden" name="selected_room_id" value="<?php echo $_SESSION['temp_booking']['selected_room_id'] ?? 0; ?>">
                <input type="hidden" name="check_in" value="<?php echo htmlspecialchars($check_in); ?>">
                <input type="hidden" name="check_out" value="<?php echo htmlspecialchars($check_out); ?>">
                <input type="hidden" name="guests" value="<?php echo $guests; ?>">
                <input type="hidden" name="item_price" value="<?php echo $item_price; ?>">
                <input type="hidden" name="full_name" value="<?php echo htmlspecialchars($full_name); ?>">
                <input type="hidden" name="phone" value="<?php echo htmlspecialchars($phone); ?>">
                <input type="hidden" name="passport_number" value="<?php echo htmlspecialchars($passport_number); ?>">
                <input type="hidden" name="payment_method" value="<?php echo htmlspecialchars($payment_method); ?>">
                <?php foreach ($services as $service_id): ?>
                    <input type="hidden" name="services[]" value="<?php echo $service_id; ?>">
                <?php endforeach; ?>
                
                <div class="form-group">
                    <label><i class="fa-regular fa-credit-card"></i> رقم البطاقة</label>
                    <input type="text" id="card_number" placeholder="4242 4242 4242 4242" maxlength="19" required>
                </div>
                
                <div class="form-group">
                    <label><i class="fa-regular fa-calendar"></i> تاريخ الانتهاء</label>
                    <input type="text" id="expiry_date" placeholder="MM/YY" maxlength="5" required>
                </div>
                
                <div class="form-group">
                    <label><i class="fa-solid fa-lock"></i> رمز الأمان (CVV)</label>
                    <input type="password" id="cvv" placeholder="123" maxlength="4" required>
                </div>
                
                <div class="form-group">
                    <label><i class="fa-solid fa-user"></i> اسم صاحب البطاقة</label>
                    <input type="text" id="card_name" placeholder="<?php echo htmlspecialchars($full_name); ?>" required>
                </div>
                
                <div class="card-icons">
                    <i class="fa-brands fa-cc-visa"></i>
                    <i class="fa-brands fa-cc-mastercard"></i>
                    <i class="fa-brands fa-cc-amex"></i>
                    <i class="fa-brands fa-cc-discover"></i>
                </div>
                
                <button type="submit" class="btn-pay">
                    <i class="fa-solid fa-lock"></i> دفع $<?php echo number_format($total_amount, 2); ?>
                </button>
                
                <button type="button" class="btn-back" onclick="history.back()">
                    <i class="fa-solid fa-arrow-right"></i> العودة
                </button>
            </form>
        </div>
    </div>
    </main>

    <?php include __DIR__ . '/partials/footer.php'; ?>
    
    <div id="loadingOverlay" class="loading-overlay">
        <div class="spinner"></div>
        <div class="loading-text">جاري معالجة الدفع...</div>
    </div>
    <script src="/Hotel_/public/js/dialog.js"></script>
    <script src="/Hotel_/public/js/simulate_payment.js?v=<?php echo time(); ?>"></script>
    <!-- <script>
        // تنسيق رقم البطاقة
        const cardNumberInput = document.getElementById('card_number');
        cardNumberInput.addEventListener('input', function(e) {
            let value = this.value.replace(/\s/g, '');
            if (value.length > 16) value = value.slice(0, 16);
            let formatted = '';
            for (let i = 0; i < value.length; i++) {
                if (i > 0 && i % 4 === 0) formatted += ' ';
                formatted += value[i];
            }
            this.value = formatted;
        });
        
        // تنسيق تاريخ الانتهاء
        const expiryInput = document.getElementById('expiry_date');
        expiryInput.addEventListener('input', function(e) {
            let value = this.value.replace('/', '');
            if (value.length > 2 && value.length <= 4) {
                value = value.slice(0, 2) + '/' + value.slice(2);
            }
            if (value.length > 5) value = value.slice(0, 5);
            this.value = value;
        });
        
        // التحقق من صحة المدخلات
        function validatePaymentForm() {
            const cardNumber = document.getElementById('card_number').value.replace(/\s/g, '');
            const expiry = document.getElementById('expiry_date').value;
            const cvv = document.getElementById('cvv').value;
            const cardName = document.getElementById('card_name').value;
            
            if (cardNumber.length < 16) {
                alert("⚠️ الرجاء إدخال رقم بطاقة صحيح (16 رقم)");
                return false;
            }
            
            if (!expiry.match(/^(0[1-9]|1[0-2])\/([0-9]{2})$/)) {
                alert("⚠️ الرجاء إدخال تاريخ انتهاء صحيح (MM/YY)");
                return false;
            }
            
            if (cvv.length < 3) {
                alert("⚠️ الرجاء إدخال رمز الأمان (CVV) المكون من 3 أرقام");
                return false;
            }
            
            if (cardName.trim() === "") {
                alert("⚠️ الرجاء إدخال اسم صاحب البطاقة");
                return false;
            }
            
            return true;
        }
        
        // معالجة الدفع
        function processPayment() {
            if (!validatePaymentForm()) {
                return;
            }
            
            const loadingOverlay = document.getElementById('loadingOverlay');
            loadingOverlay.classList.add('show');
            
            // محاكاة تأخير معالجة الدفع (2 ثانية)
            setTimeout(function() {
                loadingOverlay.classList.remove('show');
                
                // محاكاة نجاح الدفع
                const form = document.getElementById('paymentForm');
                form.submit();
            }, 2000);
        }
    </script> -->
</body>
</html>