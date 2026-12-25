// تنظيف بيانات الحجز المؤقتة بعد إتمام العملية بنجاح لمنع ظهور التحذيرات اللاحقة
sessionStorage.removeItem('pending_booking_room');
sessionStorage.removeItem('pending_booking_type');
sessionStorage.removeItem('pending_booking_check_in');
sessionStorage.removeItem('pending_booking_check_out');
sessionStorage.removeItem('pending_booking_guests');

// إخفاء شاشة التحميل وعرض بطاقة النجاح
setTimeout(function() {
    const loadingOverlay = document.getElementById('loadingOverlay');
    const successCard = document.getElementById('successCard');
    
    if (loadingOverlay) {
        loadingOverlay.style.opacity = '0';
        setTimeout(function() {
            loadingOverlay.style.display = 'none';
            if (successCard) {
                successCard.classList.add('show');
            }
        }, 500);
    } else {
        if (successCard) {
            successCard.classList.add('show');
        }
    }
}, 2000); // 2 ثانية لمحاكاة إرسال الإيميل
