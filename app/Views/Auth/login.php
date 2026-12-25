<?php
// session_start(); // يتم تشغيلها من router
// db config included in router

// التحقق من وجود رابط العودة (من صفحة الحجز)
$redirect_url = isset($_GET['redirect']) ? $_GET['redirect'] : '';
if (empty($redirect_url) && isset($_SESSION['redirect_after_login'])) {
    $redirect_url = $_SESSION['redirect_after_login'];
    unset($_SESSION['redirect_after_login']);
}

// دالة التحقق من قوة كلمة المرور
function isStrongPassword($password) {
    // يجب أن تكون كلمة المرور:
    // - 8 خانات على الأقل
    // - تحتوي على حرف كبير واحد على الأقل (A-Z)
    // - تحتوي على حرف صغير واحد على الأقل (a-z)
    // - تحتوي على رقم واحد على الأقل (0-9)
    // - تحتوي على رمز خاص واحد على الأقل (!@#$%^&*)
    
    if (strlen($password) < 8) {
        return false;
    }
    if (!preg_match("/[A-Z]/", $password)) {
        return false;
    }
    if (!preg_match("/[a-z]/", $password)) {
        return false;
    }
    if (!preg_match("/[0-9]/", $password)) {
        return false;
    }
    if (!preg_match("/[!@#$%^&*()_+\-=\[\]{};':\"\\|,.<>\/?]/", $password)) {
        return false;
    }
    return true;
}

// 1. معالجة تسجيل الدخول (Login)
if (isset($_POST['login_btn'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $user_data = $result->fetch_assoc();
        
        if (password_verify($password, $user_data['password'])) {
            
            $_SESSION['user_id'] = $user_data['id'];
            $_SESSION['username'] = $user_data['username'];
            $_SESSION['role'] = $user_data['role'];

            if (isset($_POST['remember_reg']) || $user_data['remember_me'] == 1) { 
                $expiry = time() + (7 * 24 * 60 * 60); 
                setcookie('remember_user_id', $user_data['id'], $expiry, "/","",true,true);
            }

            // استقبال بيانات الحجز من الحقول المخفية
            $pending_room = isset($_POST['pending_room_id']) ? $_POST['pending_room_id'] : '';
            $pending_type = isset($_POST['pending_type']) ? $_POST['pending_type'] : 'room';
            $pending_in = isset($_POST['pending_check_in']) ? $_POST['pending_check_in'] : '';
            $pending_out = isset($_POST['pending_check_out']) ? $_POST['pending_check_out'] : '';
            $pending_guests = isset($_POST['pending_guests']) ? $_POST['pending_guests'] : 1;
            
            // إذا كانت هناك بيانات حجز محفوظة، ننتقل مباشرة إلى make_booking.php
            if (!empty($pending_room) && !empty($pending_in) && !empty($pending_out)) {
                $booking_url = "make_booking.php?type={$pending_type}&id={$pending_room}&in={$pending_in}&out={$pending_out}&guests={$pending_guests}";
                show_php_dialog('✓ تم تسجيل الدخول بنجاح', $booking_url);
            } 
            // إذا كان هناك رابط تحويل في الـ URL
            elseif (!empty($redirect_url)) {
                show_php_dialog('✓ تم تسجيل الدخول بنجاح', $redirect_url);
            } 
            else {
                show_php_dialog('✓ تم تسجيل الدخول بنجاح', 'index.php');
            }
            
        } else {
            show_php_dialog('❌ كلمة المرور غير صحيحة', null, true);
        }
    } else {
        show_php_dialog('❌ اسم المستخدم أو كلمة المرور غير صحيحة', null, true);
    }
}

// 2. معالجة إنشاء حساب جديد (Register)
if (isset($_POST['register_btn'])) {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $raw_password = $_POST['password'];
    $remember = isset($_POST['remember_reg']) ? 1 : 0;
    $role = 'user';

    // ========== التحقق من قوة كلمة المرور ==========
    if (!isStrongPassword($raw_password)) {
        show_php_dialog('❌ كلمة المرور ضعيفة! يجب أن تحتوي على: 8 خانات على الأقل، حرف كبير، حرف صغير، رقم، ورمز خاص (!@#$%^&*)', null, true);
    }

    $hashed_password = password_hash($raw_password, PASSWORD_DEFAULT);

    $stmt_check = $conn->prepare("SELECT id FROM users WHERE username=? OR email=?");
    $stmt_check->bind_param("ss", $username, $email);
    $stmt_check->execute();
    $check_result = $stmt_check->get_result();
    
    if ($check_result->num_rows > 0) {
        $stmt_check->close();
        show_php_dialog('❌ اسم المستخدم أو البريد الإلكتروني مسجل مسبقاً', null, true);
    } else {
        $stmt_check->close();
        $stmt_insert = $conn->prepare("INSERT INTO users (username, email, password, role, remember_me) VALUES (?, ?, ?, ?, ?)");
        $stmt_insert->bind_param("ssssi", $username, $email, $hashed_password, $role, $remember);
        
        if ($stmt_insert->execute()) {
            $new_id = $conn->insert_id;
            $stmt_insert->close();
            $_SESSION['user_id'] = $new_id;
            $_SESSION['username'] = $username;
            $_SESSION['role'] = $role;

            if($remember == 1) {
                setcookie('remember_user_id', $new_id, time() + (7 * 86400), "/","",true,true);
            }
            
            // استقبال بيانات الحجز من الحقول المخفية
            $pending_room = isset($_POST['pending_room_id']) ? $_POST['pending_room_id'] : '';
            $pending_type = isset($_POST['pending_type']) ? $_POST['pending_type'] : 'room';
            $pending_in = isset($_POST['pending_check_in']) ? $_POST['pending_check_in'] : '';
            $pending_out = isset($_POST['pending_check_out']) ? $_POST['pending_check_out'] : '';
            $pending_guests = isset($_POST['pending_guests']) ? $_POST['pending_guests'] : 1;
            
            // إذا كانت هناك بيانات حجز محفوظة، ننتقل مباشرة إلى make_booking.php
            if (!empty($pending_room) && !empty($pending_in) && !empty($pending_out)) {
                $booking_url = "make_booking.php?type={$pending_type}&id={$pending_room}&in={$pending_in}&out={$pending_out}&guests={$pending_guests}";
                show_php_dialog('✓ مرحباً بك! تم التسجيل بنجاح', $booking_url);
            }
            // إذا كان هناك رابط تحويل في الـ URL
            elseif (!empty($redirect_url)) {
                show_php_dialog('✓ مرحباً بك! تم التسجيل بنجاح', $redirect_url);
            } 
            else {
                show_php_dialog('✓ مرحباً بك! تم التسجيل بنجاح', 'index.php');
            }
        } else {
            echo "خطأ في التسجيل: " . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول والاشتراك - FIVE STARS</title>
    <link rel="stylesheet" href="/Hotel_/public/css/logIn.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
    <!-- <style>
        .no-extra-messages { display: none; }
        
        /* تلميحات كلمة المرور */
        .password-requirements {
            font-size: 12px;
            color: #96806c;
            margin-top: 5px;
            text-align: right;
            padding-right: 5px;
        }
        .password-requirements ul {
            list-style: none;
            padding-right: 0;
            margin: 5px 0;
        }
        .password-requirements li {
            margin: 3px 0;
        }
        .password-requirements .valid {
            color: #27ae60;
        }
        .password-requirements .invalid {
            color: #e74c3c;
        }
        .password-hint {
            font-size: 11px;
            color: #96806c;
            margin-top: 3px;
        }
    </style> -->
</head>
<body>
    <div class="container">
        <div class="form-box login">
            <form action="/Hotel_/login.php" method="POST" id="loginForm">
                <?php csrf_token_field(); ?>
                <h1>تسجيل دخول</h1>
                <div class="input-box">
                    <input type="text" name="username" placeholder="اسم المستخدم" required>
                    <i class="fa-solid fa-user"></i>
                </div>
                <div class="input-box">
                    <input type="password" name="password" placeholder="كلمة المرور" required>
                    <i class="fa-solid fa-lock"></i>
                </div>
                
                <!-- حقول مخفية لتخزين بيانات الحجز -->
                <input type="hidden" name="pending_room_id" id="pending_room_id" value="">
                <input type="hidden" name="pending_type" id="pending_type" value="">
                <input type="hidden" name="pending_check_in" id="pending_check_in" value="">
                <input type="hidden" name="pending_check_out" id="pending_check_out" value="">
                <input type="hidden" name="pending_guests" id="pending_guests" value="">
                
                <div class="forgot-link">
                    <a href="#">هل نسيت كلمة المرور؟</a>
                </div>
                <button type="submit" name="login_btn" class="btn">تسجيل الدخول</button>
                <p>أو سجل الدخول عبر منصات التواصل الاجتماعي</p>
                <div class="social-icons">
                    <a href="/Hotel_/social/google">
                        <i class="fa-brands fa-google"></i>
                        <span>المتابعة باستخدام Google</span>
                    </a>
                    <!-- <a href="/Hotel_/social/facebook">
                        <i class="fa-brands fa-facebook"></i>
                    </a> -->
                </div>
            </form>
        </div>

        <div class="form-box register">
            <form action="/Hotel_/login.php" method="POST" id="registerForm">
                <?php csrf_token_field(); ?>
                <h1>إنشاء حساب</h1>
                <div class="input-box">
                    <input type="text" name="username" pattern="^[A-Za-z][A-Za-z0-9_]*$" title="يجب أن يبدأ بحرف ويحتوي حروف وأرقام و _ فقط" placeholder="اسم المستخدم" required>
                    <i class="fa-solid fa-user"></i>
                </div>
                <div class="input-box">
                    <input type="email" name="email" placeholder="البريد الالكتروني" required>
                    <i class="fa-solid fa-envelope"></i>
                </div>
                <div class="input-box">
                    <input type="password" name="password" id="register_password" placeholder="كلمة المرور" required>
                    <i class="fa-solid fa-lock"></i>
                </div>
                <!-- حقول مخفية لتخزين بيانات الحجز -->
                <input type="hidden" name="pending_room_id" id="reg_pending_room_id" value="">
                <input type="hidden" name="pending_type" id="reg_pending_type" value="">
                <input type="hidden" name="pending_check_in" id="reg_pending_check_in" value="">
                <input type="hidden" name="pending_check_out" id="reg_pending_check_out" value="">
                <input type="hidden" name="pending_guests" id="reg_pending_guests" value="">
                
                <div style="text-align: right; margin: 10px 0; display: flex; align-items: center; gap: 8px;">
                    <input type="checkbox" name="remember_reg" id="remember_reg">
                    <label for="remember_reg" style="font-size: 14px; color: #4a2c2a;">تذكرني بعد التسجيل</label>
                </div>
                <button type="submit" name="register_btn" class="btn">إنشاء حساب</button>
                <p>أو سجل عبر منصات التواصل الاجتماعي</p>
                <div class="social-icons">
                    <!-- <a href="/Hotel_/social/facebook?mode=register">
                        <i class="fa-brands fa-facebook"></i>
                    </a> -->
                    <a href="/Hotel_/social/google?mode=register">
                        <i class="fa-brands fa-google"></i>
                        <span>المتابعة باستخدام Google</span>
                    </a>
                </div>
            </form>
        </div>

        <div class="toggle-box">
            <div class="toggle-panel toggle-left">
                <h1>أهلاً بك!</h1>
                <p>ليس لديك حساب؟</p>
                <button class="btn register-btn">إنشاء حساب</button>
            </div>
            <div class="toggle-panel toggle-right">
                <h1>مرحباً بعودتك!</h1>
                <p>هل لديك حساب بالفعل؟</p>
                <button class="btn login-btn">تسجيل دخول</button>
            </div>
        </div>
    </div>

    <script src="/Hotel_/public/js/dialog.js"></script>
    <script src="/Hotel_/public/js/login.js?v=<?php echo time(); ?>"></script>
    <!-- <script>
        // التحقق المباشر من قوة كلمة المرور أثناء الكتابة
        const passwordInput = document.getElementById('register_password');
        if (passwordInput) {
            passwordInput.addEventListener('input', function() {
                const password = this.value;
                
                const reqLength = document.getElementById('req-length');
                const reqUpper = document.getElementById('req-upper');
                const reqLower = document.getElementById('req-lower');
                const reqNumber = document.getElementById('req-number');
                const reqSpecial = document.getElementById('req-special');
                
                if (reqLength) reqLength.style.color = password.length >= 8 ? '#27ae60' : '#e74c3c';
                if (reqUpper) reqUpper.style.color = /[A-Z]/.test(password) ? '#27ae60' : '#e74c3c';
                if (reqLower) reqLower.style.color = /[a-z]/.test(password) ? '#27ae60' : '#e74c3c';
                if (reqNumber) reqNumber.style.color = /[0-9]/.test(password) ? '#27ae60' : '#e74c3c';
                if (reqSpecial) reqSpecial.style.color = /[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]/.test(password) ? '#27ae60' : '#e74c3c';
            });
        }
    </script> -->
</body>
</html>