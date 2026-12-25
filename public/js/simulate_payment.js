// تنسيق رقم البطاقة
const cardNumberInput = document.getElementById('card_number');
if (cardNumberInput) {
    cardNumberInput.addEventListener('input', function (e) {
        let value = this.value.replace(/\s/g, '');
        if (value.length > 16) value = value.slice(0, 16);
        let formatted = '';
        for (let i = 0; i < value.length; i++) {
            if (i > 0 && i % 4 === 0) formatted += ' ';
            formatted += value[i];
        }
        this.value = formatted;
    });
}

// تنسيق تاريخ الانتهاء
const expiryInput = document.getElementById('expiry_date');
if (expiryInput) {
    expiryInput.addEventListener('input', function (e) {
        let value = this.value.replace(/\//g, '');
        if (value.length > 2 && value.length <= 4) {
            value = value.slice(0, 2) + '/' + value.slice(2);
        }
        if (value.length > 5) value = value.slice(0, 5);
        this.value = value;
    });
}

// ✅ دالة التحقق من صلاحية تاريخ الانتهاء (ترفض التاريخ المنتهي)
function isExpiryDateValid(expiry) {
    const parts = expiry.split('/');
    if (parts.length !== 2) return false;
    
    const month = parseInt(parts[0], 10);
    const year = parseInt(parts[1], 10);
    
    // التحقق من أن الشهر بين 1 و 12
    if (isNaN(month) || isNaN(year)) return false;
    if (month < 1 || month > 12) return false;
    
    // الحصول على التاريخ الحالي
    const now = new Date();
    const currentYear = now.getFullYear() % 100; // آخر رقمين من السنة (مثال: 2026 -> 26)
    const currentMonth = now.getMonth() + 1; // أشهر من 1 إلى 12
    
    // التحقق من صلاحية التاريخ
    if (year < currentYear) {
        return false; // سنة منتهية
    }
    
    if (year === currentYear && month < currentMonth) {
        return false; // نفس السنة ولكن الشهر مضى
    }
    
    return true; // التاريخ صالح
}

// التحقق من صحة المدخلات
function validatePaymentForm() {
    const cardNumber = document.getElementById('card_number').value.replace(/\s/g, '');
    const expiry = document.getElementById('expiry_date').value;
    const cvv = document.getElementById('cvv').value;
    const cardName = document.getElementById('card_name').value;

    // التحقق من رقم البطاقة
    if (cardNumber.length < 16) {
        showCustomDialog("⚠️ الرجاء إدخال رقم بطاقة صحيح (16 رقم)");
        return false;
    }

    // التحقق من صيغة تاريخ الانتهاء
    if (!expiry.match(/^(0[1-9]|1[0-2])\/([0-9]{2})$/)) {
        showCustomDialog("⚠️ الرجاء إدخال تاريخ انتهاء صحيح (MM/YY)");
        return false;
    }

    // ✅ التحقق من أن تاريخ الانتهاء ليس قديماً
    if (!isExpiryDateValid(expiry)) {
        showCustomDialog("❌ تاريخ انتهاء البطاقة منتهي الصلاحية. الرجاء استخدام بطاقة أخرى.");
        return false;
    }

    // التحقق من رمز الأمان
    if (cvv.length < 3) {
        showCustomDialog("⚠️ الرجاء إدخال رمز الأمان (CVV) المكون من 3 أرقام");
        return false;
    }

    // التحقق من اسم صاحب البطاقة
    if (cardName.trim() === "") {
        showCustomDialog("⚠️ الرجاء إدخال اسم صاحب البطاقة");
        return false;
    }

    return true;
}

// معالجة الدفع عبر حدث إرسال النموذج (submit event)
const paymentForm = document.getElementById('paymentForm');
if (paymentForm) {
    paymentForm.addEventListener('submit', function(e) {
        if (!validatePaymentForm()) {
            e.preventDefault();
            return false;
        }

        const loadingOverlay = document.getElementById('loadingOverlay');
        if (loadingOverlay) {
            loadingOverlay.classList.add('show');
        }
        
        // تعطيل زر الدفع لمنع النقر المزدوج (مع السماح بإرسال النموذج أولاً)
        const payBtn = document.querySelector('.btn-pay');
        if (payBtn) {
            setTimeout(() => {
                payBtn.disabled = true;
            }, 50);
        }

        // لا نقوم بإيقاف الإرسال الافتراضي (e.preventDefault) حتى يقوم المتصفح 
        // بتنفيذ الإرسال بشكل طبيعي. لا نستخدم setTimeout لإرسال النموذج
        // لأن ذلك قد يتعارض مع قواعد أمان المتصفحات للنماذج.
    });
}