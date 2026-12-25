// make_booking.js - كامل مع حساب الإجمالي (سعر الغرفة × عدد الليالي + الخدمات)

document.addEventListener("DOMContentLoaded", function() {
    // جلب العناصر من الصفحة
    const roomTotalPriceElem = document.getElementById('room_total_price');
    const totalSpan = document.getElementById('totalPrice');
    const priceBreakdownSpan = document.getElementById('priceBreakdown');
    const checkboxes = document.querySelectorAll('.service-checkbox');
    const paymentOptions = document.querySelectorAll('.payment-option');
    const paymentMethodInput = document.getElementById('payment_method');
    const bookingForm = document.getElementById('bookingForm');
    const loadingOverlay = document.getElementById('loadingOverlay');
    
    // التحقق من وجود العناصر الأساسية
    if (!roomTotalPriceElem || !totalSpan) {
        console.error('❌ عناصر الأسعار غير موجودة في الصفحة');
        return;
    }
    
    // قراءة سعر الغرفة الإجمالي (السعر × عدد الليالي)
    let roomTotalPrice = parseFloat(roomTotalPriceElem.value);
    if (isNaN(roomTotalPrice)) roomTotalPrice = 0;
    
    console.log('✅ سعر الغرفة الإجمالي (بعد الضرب في عدد الليالي): ' + roomTotalPrice);
    
    // دالة تحديث الإجمالي النهائي
    function updateTotalPrice() {
        let servicesTotal = 0;
        let selectedServices = [];
        
        // جمع أسعار الخدمات المختارة
        checkboxes.forEach(checkbox => {
            if (checkbox.checked) {
                let price = parseFloat(checkbox.getAttribute('data-price'));
                if (!isNaN(price)) {
                    servicesTotal += price;
                    // جلب اسم الخدمة للعرض
                    const serviceItem = checkbox.closest('.service-item');
                    if (serviceItem) {
                        const serviceName = serviceItem.querySelector('.service-details h4');
                        if (serviceName) selectedServices.push(serviceName.innerText);
                    }
                }
            }
        });
        
        // حساب الإجمالي النهائي
        const grandTotal = roomTotalPrice + servicesTotal;
        
        // عرض الإجمالي
        const fmt = (n) => '$' + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        totalSpan.textContent = grandTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        
        // تحديث التفصيل
        if (priceBreakdownSpan) {
            let breakdownText = `(سعر الغرفة: ${fmt(roomTotalPrice)}`;
            if (servicesTotal > 0) {
                breakdownText += ` + خدمات: ${fmt(servicesTotal)}`;
            }
            breakdownText += ` = ${fmt(grandTotal)})`;
            priceBreakdownSpan.textContent = breakdownText;
        }
        
        console.log('📊 تم التحديث: الغرفة=' + roomTotalPrice.toFixed(2) + ', خدمات=' + servicesTotal.toFixed(2) + ', إجمالي=' + grandTotal.toFixed(2));
    }
    
    // حدث عند تغيير الغرفة (للعروض الشاملة لجميع الغرف)
    const selectedRoomSelect = document.getElementById('selected_room_id');
    const discountPercentageInput = document.getElementById('discount_percentage');
    const itemPriceInput = document.getElementById('item_price');
    
    if (selectedRoomSelect && discountPercentageInput) {
        selectedRoomSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const basePrice = parseFloat(selectedOption.getAttribute('data-price'));
            const discountPercentage = parseFloat(discountPercentageInput.value);
            
            if (!isNaN(basePrice) && !isNaN(discountPercentage)) {
                // حساب السعر بعد التخفيض
                const discountedPrice = basePrice - (basePrice * (discountPercentage / 100));
                
                // تحديث المدخلات المخفية
                itemPriceInput.value = discountedPrice;
                
                // حساب إجمالي الغرفة
                const nights = parseInt(document.querySelector('input[name="nights"]').value) || 1;
                roomTotalPrice = discountedPrice * nights;
                roomTotalPriceElem.value = roomTotalPrice;
                
                // تحديث العرض في الشاشة
                const displayItemPrice = document.getElementById('display_item_price');
                const dynamicPriceContainer = document.getElementById('dynamic_price_container');
                const displayItemPriceCalc = document.getElementById('display_item_price_calc');
                const displayRoomTotal = document.getElementById('display_room_total');
                
                if (displayItemPrice) {
                    displayItemPrice.textContent = discountedPrice.toFixed(2);
                    if (dynamicPriceContainer) dynamicPriceContainer.style.display = 'inline';
                }
                if (displayItemPriceCalc) displayItemPriceCalc.textContent = discountedPrice.toFixed(2);
                if (displayRoomTotal) displayRoomTotal.textContent = roomTotalPrice.toFixed(2);
                
                // إعادة حساب الإجمالي الكلي
                updateTotalPrice();
            }
        });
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
            if (paymentMethodInput) {
                paymentMethodInput.value = this.getAttribute('data-method');
            }
            console.log('✅ طريقة الدفع المختارة: ' + paymentMethodInput.value);
        });
    });
    
    // دالة إظهار شاشة التحميل
    function showLoading(message = 'جاري معالجة طلبك...') {
        const loadingText = document.querySelector('.loading-text');
        if (loadingText) loadingText.textContent = message;
        if (loadingOverlay) {
            loadingOverlay.classList.add('show');
            loadingOverlay.style.display = 'flex';
        }
    }
    
    // دالة إخفاء شاشة التحميل
    function hideLoading() {
        if (loadingOverlay) {
            loadingOverlay.classList.remove('show');
            loadingOverlay.style.display = 'none';
        }
    }
    
    // التحقق من صحة النموذج قبل الإرسال
    if (bookingForm) {
        bookingForm.addEventListener('submit', function(e) {
            // التحقق من طريقة الدفع
            if (!paymentMethodInput || !paymentMethodInput.value) {
                e.preventDefault();
                if (typeof showCustomDialog === 'function') {
                    showCustomDialog("⚠️ الرجاء اختيار طريقة الدفع");
                } else {
                    alert("⚠️ الرجاء اختيار طريقة الدفع");
                }
                return false;
            }
            
            // التحقق من الاسم الكامل
            const fullName = document.querySelector('input[name="full_name"]');
            if (fullName && !fullName.value.trim()) {
                e.preventDefault();
                if (typeof showCustomDialog === 'function') {
                    showCustomDialog("⚠️ الرجاء إدخال الاسم الكامل");
                } else {
                    alert("⚠️ الرجاء إدخال الاسم الكامل");
                }
                fullName.focus();
                return false;
            }
            
            // التحقق من رقم الهاتف
            const phone = document.querySelector('input[name="phone"]');
            if (phone && !phone.value.trim()) {
                e.preventDefault();
                if (typeof showCustomDialog === 'function') {
                    showCustomDialog("⚠️ الرجاء إدخال رقم الهاتف");
                } else {
                    alert("⚠️ الرجاء إدخال رقم الهاتف");
                }
                phone.focus();
                return false;
            }
            
            // التحقق من رقم جواز السفر
            const passportNumber = document.querySelector('input[name="passport_number"]');
            if (passportNumber && !passportNumber.value.trim()) {
                e.preventDefault();
                if (typeof showCustomDialog === 'function') {
                    showCustomDialog("⚠️ الرجاء إدخال رقم جواز السفر");
                } else {
                    alert("⚠️ الرجاء إدخال رقم جواز السفر");
                }
                passportNumber.focus();
                return false;
            }
            
            // إظهار شاشة التحميل
            showLoading('جاري تجهيز حجزك...');
            
            // تغيير الـ action حسب طريقة الدفع
            if (paymentMethodInput.value === 'cash') {
                bookingForm.action = '/Hotel_/submit_booking.php';
            } else {
                bookingForm.action = '/Hotel_/simulate_payment.php';
            }
            
            console.log('🚀 إرسال النموذج بشكل طبيعي إلى: ' + bookingForm.action);
            
            // تعطيل زر الإرسال لمنع النقر المزدوج (بعد مهلة قصيرة للسماح للمتصفح بإرسال النموذج أولاً)
            const submitBtn = document.querySelector('.btn-confirm');
            if (submitBtn) {
                setTimeout(() => {
                    submitBtn.disabled = true;
                }, 50);
            }
            
            // لا نمنع الإرسال الافتراضي (e.preventDefault()) حتى يقوم المتصفح بإرسال النموذج بنفسه
        });
    }
    
    // تشغيل الحساب الأولي عند تحميل الصفحة
    updateTotalPrice();
    
    console.log('✅ make_booking.js تم تحميله بنجاح');
});