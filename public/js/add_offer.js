// add_offer.js - خاص بصفحة إضافة عرض جديد

document.addEventListener("DOMContentLoaded", function() {
    // ضبط الحد الأدنى لتاريخ نهاية العرض بناءً على تاريخ البداية
    const startDateInput = document.getElementById('start_date');
    const endDateInput = document.getElementById('end_date');
    
    // ضبط الحد الأدنى لتاريخ نهاية فترة الإقامة
    const stayStartInput = document.getElementById('stay_start_date');
    const stayEndInput = document.getElementById('stay_end_date');
    
    // دالة ضبط تواريخ العرض
    function setupDateConstraints() {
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
    }
    
    // دالة ضبط تواريخ فترة الإقامة
    function setupStayDateConstraints() {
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
    }
    
    // دالة التحقق من صحة النموذج قبل الإرسال
    function validateForm() {
        const startDate = startDateInput ? startDateInput.value : '';
        const endDate = endDateInput ? endDateInput.value : '';
        const discountPercentInput = document.getElementById('discount_percentage');
        
        if (!startDate || !endDate) {
            if (typeof showCustomDialog === 'function') {
                showCustomDialog("⚠️ الرجاء تحديد تاريخ بدء العرض وتاريخ انتهاء العرض");
            } else {
                alert("⚠️ الرجاء تحديد تاريخ بدء العرض وتاريخ انتهاء العرض");
            }
            return false;
        }
        
        if (startDate > endDate) {
            if (typeof showCustomDialog === 'function') {
                showCustomDialog("⚠️ تاريخ بدء العرض يجب أن يكون قبل تاريخ انتهاء العرض");
            } else {
                alert("⚠️ تاريخ بدء العرض يجب أن يكون قبل تاريخ انتهاء العرض");
            }
            return false;
        }
        
        if (discountPercentInput) {
            const percentage = parseInt(discountPercentInput.value);
            if (isNaN(percentage) || percentage <= 0 || percentage >= 100) {
                if (typeof showCustomDialog === 'function') {
                    showCustomDialog("⚠️ نسبة التخفيض يجب أن تكون بين 1 و 99");
                } else {
                    alert("⚠️ نسبة التخفيض يجب أن تكون بين 1 و 99");
                }
                return false;
            }
        }
        
        return true;
    }
    
    // تفعيل ضبط التواريخ
    setupDateConstraints();
    setupStayDateConstraints();
    
    // التحقق من صحة النموذج عند الإرسال
    const form = document.querySelector('form');
    if (form) {
        form.addEventListener('submit', function(e) {
            if (!validateForm()) {
                e.preventDefault();
            }
        });
    }
});