# 🏨 فندق السرايا - ALSARAYA HOTEL

موقع متكامل لحجز وإدارة الغرف الفندقية، مصمم بواجهة عربية (RTL) وتجربة مستخدم سلسة.

## ✨ المميزات
- **الصفحة الرئيسية:** استعراض مميزات الفندق، إحصائيات، وتصميم متجاوب.
- **تصفح الغرف والبحث:** فلترة الغرف حسب التواريخ المتاحة والنوع.
- **العروض الحصرية:** عرض التخفيضات مع عدّاد تنازلي لانتهاء العرض.
- **الخدمات الإضافية:** اختيار خدمات (سبا، مسبح، وغيرها) مع حساب تلقائي للسعر.
- **نظام الحجز والدفع:** نموذج حجز متكامل مع ملخص سعر ثابت ومحاكاة الدفع بالبطاقة أو نقداً.
- **حسابات المستخدمين:** تسجيل دخول/إنشاء حساب، صفحة شخصية لمتابعة الحجوزات، ودعم تسجيل الدخول بـ Google.
- **لوحة تحكم الأدمن:** إدارة الغرف، العروض، الخدمات، والحجوزات.

## 🛠️ التقنيات المستخدمة
- **Backend:** PHP, MySQL
- **Frontend:** HTML5, CSS3, JavaScript
- **الأيقونات والخطوط:** Font Awesome, Google Fonts (Tajawal)
- **الحزم:** Composer (PHPMailer / Google OAuth)

## 📸 لقطات من الموقع
| الصفحة الرئيسية | الغرف |
|---|---|
| <img alt="الصفحة الرئيسية" src="https://github.com/user-attachments/assets/d3f63e55-b3b0-462c-b463-564b3071beb3" /> | <img alt="الغرف" src="https://github.com/user-attachments/assets/0dfd9172-b99b-402e-a584-e640f22c69bd" /> |

| الحجز | الخدمات |
|---|---|
| <img alt="الحجز" src="https://github.com/user-attachments/assets/f90ff160-e999-4fd5-842c-2172ebefaf50" /> | <img alt="الخدمات" src="https://github.com/user-attachments/assets/0c932184-2dba-4a49-93e3-f3bb2efa16a7" /> |

## 🚀 طريقة التشغيل محلياً (XAMPP)
1. استنساخ المشروع داخل مجلد `htdocs`:
   ```bash
   git clone https://github.com/heb0x/AlsarayaHotel.git
   ```
2. تثبيت حزم Composer:
   ```bash
   composer install
   ```
3. إنشاء قاعدة البيانات واستيراد الجداول، وتعديل إعدادات الاتصال في `config/config.php`.
4. إعداد الملفات المستبعدة محلياً (الموجودة في `.gitignore`):
   - `app/config/send_email.php` (إعدادات البريد SMTP)
   - `app/Controllers/SocialAuthController.php` (إعدادات Google OAuth)
5. تشغيل Apache وMySQL من XAMPP وفتح:
   `http://localhost/Hotel_/`
