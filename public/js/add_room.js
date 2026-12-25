// add_room.js - يعمل مع صفحتي إضافة وتعديل الغرفة

document.addEventListener("DOMContentLoaded", function() {
    // بيانات أنواع الغرف تأتي من PHP
    const roomTypesData = typeof window.roomTypesData !== 'undefined' ? window.roomTypesData : {};
    
    // الحصول على عناصر الصفحة
    const roomTypeSelect = document.getElementById('roomTypeSelect');
    const roomTitle = document.getElementById('roomTitle');
    const roomDescription = document.getElementById('roomDescription');
    const roomPrice = document.getElementById('roomPrice');
    const serviceCheckboxes = document.querySelectorAll('.service-check');
    
    // معرفة ما إذا كنا في صفحة تعديل (edit) أم إضافة (add)
    const isEditPage = window.location.pathname.includes('edit_room.php');
    
    // تخزين القيم الأصلية في صفحة التعديل
    let originalValues = {
        title: '',
        description: '',
        price: '',
        services: []
    };
    
    // حفظ القيم الأصلية إذا كانت صفحة تعديل
    if (isEditPage && roomTitle && roomDescription && roomPrice) {
        originalValues.title = roomTitle.value;
        originalValues.description = roomDescription.value;
        originalValues.price = roomPrice.value;
        
        serviceCheckboxes.forEach(checkbox => {
            if (checkbox.checked) {
                originalValues.services.push(checkbox.value);
            }
        });
    }
    
    // دالة لتحديث الحقول بناءً على نوع الغرفة المختار
    function updateRoomFields(selectedType) {
        if (selectedType && roomTypesData[selectedType]) {
            const data = roomTypesData[selectedType];
            
            if (isEditPage) {
                if (confirm('⚠️ تحذير: تغيير نوع الغرفة سيؤدي إلى تعبئة الحقول بالقيم الافتراضية الجديدة وسيتم فقدان التعديلات الحالية. هل تريد المتابعة؟')) {
                    // تعبئة الوصف والسعر الافتراضي (لا نغير الاسم/رقم الغرفة)
                    if (roomDescription) roomDescription.value = data.description;
                    if (roomPrice) roomPrice.value = data.price_default;
                    
                    // تحديث الخدمات
                    serviceCheckboxes.forEach(checkbox => {
                        checkbox.checked = data.services.includes(checkbox.value);
                    });
                    
                    // تحديث القيم الأصلية بعد التغيير
                    originalValues.description = roomDescription.value;
                    originalValues.price = roomPrice.value;
                    originalValues.services = [...data.services];
                } else {
                    // إذا ألغى المستخدم، نعيد تحديد النوع القديم
                    roomTypeSelect.value = '';
                }
            } else {
                // في صفحة الإضافة: نعبيء مباشرة (بدون تغيير رقم الغرفة)
                if (roomDescription) roomDescription.value = data.description;
                if (roomPrice) roomPrice.value = data.price_default;
                
                // تحديث الخدمات
                serviceCheckboxes.forEach(checkbox => {
                    checkbox.checked = data.services.includes(checkbox.value);
                });
            }
        } else if (!selectedType) {
            // إذا لم يتم اختيار أي نوع
            if (!isEditPage) {
                // في صفحة الإضافة: افرغ الحقول (بدون مسح رقم الغرفة)
                if (roomDescription) roomDescription.value = '';
                if (roomPrice) roomPrice.value = '';
                serviceCheckboxes.forEach(checkbox => {
                    checkbox.checked = false;
                });
            }
            // في صفحة التعديل: لا نفعل شيئاً
        }
    }
    
    // دالة للتحقق من صحة النموذج قبل الإرسال
    function validateForm() {
        if (!roomTypeSelect.value) {
            alert('الرجاء اختيار نوع الغرفة');
            roomTypeSelect.focus();
            return false;
        }
        if (!roomTitle.value.trim()) {
            alert('الرجاء إدخال اسم الغرفة');
            roomTitle.focus();
            return false;
        }
        if (!roomDescription.value.trim()) {
            alert('الرجاء إدخال وصف الغرفة');
            roomDescription.focus();
            return false;
        }
        if (!roomPrice.value || parseFloat(roomPrice.value) <= 0) {
            alert('الرجاء إدخال سعر صحيح للغرفة');
            roomPrice.focus();
            return false;
        }
        return true;
    }
    
    // عند اختيار نوع الغرفة
    if (roomTypeSelect) {
        roomTypeSelect.addEventListener('change', function() {
            updateRoomFields(this.value);
        });
        
        // إذا كان هناك نوع محدد مسبقاً في صفحة الإضافة، فعّل التعبئة فوراً
        if (!isEditPage && roomTypeSelect.value) {
            updateRoomFields(roomTypeSelect.value);
        }
    }
    
    // إضافة التحقق من صحة النموذج قبل الإرسال
    const roomForm = document.getElementById('roomForm');
    if (roomForm) {
        roomForm.addEventListener('submit', function(e) {
            if (!validateForm()) {
                e.preventDefault();
            }
        });
    }
    
    // في صفحة التعديل: إظهار رسالة إذا حاول المستخدم الخروج بدون حفظ
    if (isEditPage) {
        let formChanged = false;
        
        function checkFormChanges() {
            let currentTitle = roomTitle ? roomTitle.value : '';
            let currentDesc = roomDescription ? roomDescription.value : '';
            let currentPrice = roomPrice ? roomPrice.value : '';
            let currentServices = [];
            serviceCheckboxes.forEach(checkbox => {
                if (checkbox.checked) {
                    currentServices.push(checkbox.value);
                }
            });
            
            formChanged = (currentTitle !== originalValues.title) ||
                         (currentDesc !== originalValues.description) ||
                         (currentPrice !== originalValues.price) ||
                         (JSON.stringify(currentServices) !== JSON.stringify(originalValues.services));
        }
        
        // مراقبة التغييرات في الحقول
        if (roomTitle) roomTitle.addEventListener('input', checkFormChanges);
        if (roomDescription) roomDescription.addEventListener('input', checkFormChanges);
        if (roomPrice) roomPrice.addEventListener('input', checkFormChanges);
        serviceCheckboxes.forEach(checkbox => {
            checkbox.addEventListener('change', checkFormChanges);
        });
        
        // تحذير عند محاولة مغادرة الصفحة مع تغييرات غير محفوظة
        window.addEventListener('beforeunload', function(e) {
            checkFormChanges();
            if (formChanged) {
                e.preventDefault();
                e.returnValue = 'لديك تغييرات غير محفوظة. هل تريد المغادرة دون حفظ؟';
                return e.returnValue;
            }
        });
        
        // عند إرسال النموذج، نزيل التحذير
        if (roomForm) {
            roomForm.addEventListener('submit', function() {
                window.removeEventListener('beforeunload', function() {});
                formChanged = false;
            });
        }
    }
});