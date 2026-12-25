 
        const container = document.querySelector('.container');
        const registerBtn = document.querySelector('.register-btn');
        const loginBtn = document.querySelector('.login-btn');

        // ====== معالجة أخطاء OAuth من الـ URL ======
        const urlParams = new URLSearchParams(window.location.search);
        const errorParam = urlParams.get('error');

        if (errorParam === 'email_already_exists') {
            const email = urlParams.get('email') || '';
            const msg = email
                ? `❌ البريد الإلكتروني (${email}) مسجّل مسبقاً!\nيرجى تسجيل الدخول بدلاً من إنشاء حساب جديد.`
                : '❌ هذا الحساب مسجّل مسبقاً! يرجى تسجيل الدخول.';
            // الانتقال لقسم تسجيل الدخول
            container.classList.remove('active');
            setTimeout(() => showCustomDialog(msg), 300);
            // مسح الـ error من الـ URL بدون إعادة تحميل الصفحة
            history.replaceState(null, '', window.location.pathname);
        } else if (errorParam === 'social_login_failed') {
            const msg = urlParams.get('msg') || '';
            showCustomDialog('❌ فشل تسجيل الدخول عبر وسائل التواصل الاجتماعي.' + (msg ? '\n' + decodeURIComponent(msg) : ''));
            history.replaceState(null, '', window.location.pathname);
        } else if (errorParam === 'state_mismatch') {
            showCustomDialog('❌ فشل التحقق الأمني. يرجى المحاولة مرة أخرى.');
            history.replaceState(null, '', window.location.pathname);
        }
        
        const loginForm = document.getElementById('loginForm');
        const registerForm = document.getElementById('registerForm');
        // في ملف login.js
const passwordInput = document.getElementById('register_password');
if (passwordInput) {
    passwordInput.addEventListener('input', function() {
        const password = this.value;
        
        document.getElementById('req-length').style.color = password.length >= 8 ? '#27ae60' : '#e74c3c';
        document.getElementById('req-upper').style.color = /[A-Z]/.test(password) ? '#27ae60' : '#e74c3c';
        document.getElementById('req-lower').style.color = /[a-z]/.test(password) ? '#27ae60' : '#e74c3c';
        document.getElementById('req-number').style.color = /[0-9]/.test(password) ? '#27ae60' : '#e74c3c';
        document.getElementById('req-special').style.color = /[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]/.test(password) ? '#27ae60' : '#e74c3c';
    });
}
        // استرجاع بيانات الحجز من sessionStorage (نفس المفاتيح المستخدمة في Booking.php)
        let pendingRoom = sessionStorage.getItem('pending_booking_room');
        let pendingType = sessionStorage.getItem('pending_booking_type');
        let pendingCheckIn = sessionStorage.getItem('pending_booking_check_in');
        let pendingCheckOut = sessionStorage.getItem('pending_booking_check_out');
        let pendingGuests = sessionStorage.getItem('pending_booking_guests');
        
        // إذا كانت البيانات موجودة، نضيفها في الحقول المخفية
        if (pendingRoom && pendingCheckIn && pendingCheckOut) {
            // تعبئة الحقول المخفية في Form login
            document.getElementById('pending_room_id').value = pendingRoom;
            document.getElementById('pending_type').value = pendingType || 'room';
            document.getElementById('pending_check_in').value = pendingCheckIn;
            document.getElementById('pending_check_out').value = pendingCheckOut;
            document.getElementById('pending_guests').value = pendingGuests || 1;
            
            // تعبئة الحقول المخفية في Form register
            document.getElementById('reg_pending_room_id').value = pendingRoom;
            document.getElementById('reg_pending_type').value = pendingType || 'room';
            document.getElementById('reg_pending_check_in').value = pendingCheckIn;
            document.getElementById('reg_pending_check_out').value = pendingCheckOut;
            document.getElementById('reg_pending_guests').value = pendingGuests || 1;
            
            // عرض تنبيه للمستخدم
            showCustomDialog("⚠️ الرجاء تسجيل الدخول أولاً لإتمام عملية الحجز");
        }

        registerBtn.addEventListener('click', () => {
            container.classList.add('active');
        });

        loginBtn.addEventListener('click', () => {
            container.classList.remove('active');
        });
