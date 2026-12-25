// rooms.js - تحديث قائمة الغرف عبر AJAX مع فلتر نوع الغرفة

document.addEventListener("DOMContentLoaded", function() {
    const searchForm = document.getElementById('searchForm');
    const searchBtn = document.getElementById('searchBtn');
    const roomsGrid = document.getElementById('roomsGrid');
    const checkInInput = document.getElementById('search_in');
    const checkOutInput = document.getElementById('search_out');
    const roomTypeFilter = document.getElementById('roomTypeFilter');
    const resetFilterBtn = document.getElementById('resetFilterBtn');
    const today = new Date().toISOString().split('T')[0];
    
    // تعريف جميع الخدمات
    const allServicesList = {
        'wifi': { icon: 'fa-wifi', label: 'واي فاي مجاني' },
        'tv': { icon: 'fa-tv', label: 'شاشة ذكية 4K' },
        'ac': { icon: 'fa-snowflake', label: 'تكييف مركزي' },
        'coffee': { icon: 'fa-coffee', label: 'ماكينة قهوة' },
        'spa': { icon: 'fa-spa', label: 'جاكوزي / سبا' },
        'champagne': { icon: 'fa-champagne-glasses', label: 'شمبانيا ترحيبية' },
        'concierge': { icon: 'fa-person-walking-luggage', label: 'خدمة كونسيرج' },
        'gym': { icon: 'fa-dumbbell', label: 'نادي صحي' },
        'pool': { icon: 'fa-water-ladder', label: 'مسبح خاص' },
        'parking': { icon: 'fa-car', label: 'موقف سيارات خاص' },
        'medical': { icon: 'fa-kit-medical', label: 'خدمة طبية' },
        'room_service': { icon: 'fa-concierge-bell', label: 'خدمة الغرف 24/7' },
        'desk': { icon: 'fa-laptop', label: 'مكتب عمل' },
        'minibar': { icon: 'fa-wine-bottle', label: 'ميني بار' },
        'bath': { icon: 'fa-bath', label: 'حمام سبا' },
        'clock': { icon: 'fa-clock', label: 'تسجيل مرن' },
        'breakfast': { icon: 'fa-utensils', label: 'إفطار مجاني' }
    };
    
    // دالة لتحويل خدمات JSON
    function getRoomServices(servicesJson) {
        if (!servicesJson) return [];
        try {
            const servicesKeys = JSON.parse(servicesJson);
            if (!Array.isArray(servicesKeys)) return [];
            return servicesKeys.map(key => allServicesList[key]).filter(s => s);
        } catch(e) {
            return [];
        }
    }
    
    // دالة حماية النصوص
    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    // دالة إظهار رسالة عدم وجود نتائج (الوجه الحزين)
    function showNoResultsMessage(message) {
        if (!roomsGrid) return;
        roomsGrid.innerHTML = `
            <div class="no-rooms-msg">
                <i class="fa-regular fa-face-frown" style="font-size: 3rem; color: #96806c;"></i>
                <h3 style="color:#4a2c2a; margin-top: 15px;">${message}</h3>
                <p style="color:#96806c; margin-top: 10px;">يرجى تغيير التواريخ أو اختيار غرفة أخرى</p>
            </div>
        `;
    }
    
    // دالة إظهار شاشة التحميل
    function showLoading() {
        if (!roomsGrid) return;
        roomsGrid.innerHTML = `
            <div class="loading-spinner">
                <i class="fa-solid fa-spinner fa-spin"></i>
                <p>جاري البحث عن الغرف المتاحة...</p>
            </div>
        `;
        if (searchBtn) {
            searchBtn.disabled = true;
            searchBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> جاري البحث...';
        }
    }
    
    // دالة إخفاء شاشة التحميل
    function hideLoading() {
        if (searchBtn) {
            searchBtn.disabled = false;
            searchBtn.innerHTML = '<i class="fa-solid fa-search"></i> بحث';
        }
    }
    
    // دالة تطبيق فلتر نوع الغرفة على النتائج الحالية
    function applyRoomTypeFilter() {
        const selectedType = roomTypeFilter?.value;
        if (!selectedType) {
            // عرض جميع الغرف
            document.querySelectorAll('.luxury-card').forEach(card => {
                card.style.display = 'block';
            });
            // التحقق إذا كان هناك غرف بعد إزالة الفلتر
            const visibleCards = document.querySelectorAll('.luxury-card:not([style*="display: none"])');
            if (visibleCards.length === 0 && document.querySelectorAll('.luxury-card').length > 0) {
                showNoResultsMessage('لا توجد غرف متاحة حالياً');
            }
            return;
        }
        
        let visibleCount = 0;
        document.querySelectorAll('.luxury-card').forEach(card => {
            const roomType = card.getAttribute('data-room-type') || '';
            if (roomType.includes(selectedType)) {
                card.style.display = 'block';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });
        
        // إذا لم تظهر أي غرفة بعد الفلتر، اعرض رسالة الوجه الحزين
        if (visibleCount === 0 && document.querySelectorAll('.luxury-card').length > 0) {
            showNoResultsMessage(`لا توجد غرف من نوع "${selectedType}" متاحة حالياً`);
        }
    }
    
    // مصفوفة تعريب أنواع الغرف
    const roomTypesMap = {
        'single': 'غرفة فردية',
        'double': 'غرفة زوجية',
        'suite': 'جناح فاخر',
        'family': 'غرفة عائلية',
        'presidential': 'الجناح الرئاسي'
    };

    // دالة عرض جميع الغرف (بدون فلترة التواريخ)
    function displayAllRooms() {
        // إظهار مؤشر تحميل بسيط
        if (roomsGrid) {
            roomsGrid.innerHTML = `
                <div class="loading-spinner">
                    <i class="fa-solid fa-spinner fa-spin"></i>
                    <p>جاري تحميل الغرف...</p>
                </div>
            `;
        }
        
        // جلب جميع الغرف من الخادم
        fetch('/Hotel_/api/get_all_rooms.php')
            .then(response => response.json())
            .then(data => {
                if (data.success && data.rooms.length > 0) {
                    let html = '';
                    data.rooms.forEach(room => {
                        const services = getRoomServices(room.services);
                        const typeAr = roomTypesMap[room.room_type] || 'غير محدد';
                        
                        // تحديد الصورة الافتراضية بناءً على نوع الغرفة
                        let defaultImage = 'default_single.png';
                        if (room.room_type === 'double') defaultImage = 'default_double.png';
                        else if (room.room_type === 'family') defaultImage = 'default_family.png';
                        else if (room.room_type === 'suite') defaultImage = 'default_suite.png';
                        else if (room.room_type === 'presidential') defaultImage = 'default_presidential.png';
                        
                        const imagePath = room.image ? `public/uploads/${room.image}` : `public/uploads/${defaultImage}`;
                        const bookingUrl = `/Hotel_/Booking.php?room_id=${room.id}`;
                        
                        html += `
                            <div class="luxury-card" data-room-id="${room.id}" data-room-type="${escapeHtml(typeAr)}">
                                <!-- بدون تاج حالة -->
                                <div class="card-image">
                                    <img src="${imagePath}" alt="${escapeHtml(room.title)}" loading="lazy">
                                    <div class="price-badge">
                                        $${parseFloat(room.price).toFixed(2)} <small>/ ليلة</small>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <h3 class="room-title">${escapeHtml(typeAr)} - ${escapeHtml(room.title)}</h3>
                                    <p class="room-description">${escapeHtml(room.description)}</p>
                        `;
                        
                        if (services.length > 0) {
                            html += `<div class="services-icons">`;
                            services.forEach(service => {
                                html += `
                                    <div class="service-item">
                                        <i class="fa-solid ${service.icon}"></i>
                                        <span>${service.label}</span>
                                    </div>
                                `;
                            });
                            html += `</div>`;
                        }
                        
                        html += `
                                    <a href="${bookingUrl}" class="book-btn">
                                        <i class="fa-regular fa-calendar-plus"></i> احجز الآن
                                        <i class="fa-solid fa-arrow-left"></i>
                                    </a>
                                </div>
                            </div>
                        `;
                    });
                    roomsGrid.innerHTML = html;
                } else {
                    showNoResultsMessage('لا توجد غرف مضافة حالياً');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNoResultsMessage('حدث خطأ في تحميل البيانات');
            });
    }
    
    // دالة تحديث شبكة الغرف (للنتائج بعد البحث)
    function updateRoomsGrid(rooms, checkIn, checkOut) {
        if (!roomsGrid) return;
        
        if (rooms.length === 0) {
            showNoResultsMessage('لا توجد غرف متاحة في هذه الفترة');
            hideLoading();
            return;
        }
        
        let html = '';
        rooms.forEach(room => {
            const services = getRoomServices(room.services);
            const typeAr = roomTypesMap[room.room_type] || 'غير محدد';
            
            // تحديد الصورة الافتراضية بناءً على نوع الغرفة
            let defaultImage = 'default_single.png';
            if (room.room_type === 'double') defaultImage = 'default_double.png';
            else if (room.room_type === 'family') defaultImage = 'default_family.png';
            else if (room.room_type === 'suite') defaultImage = 'default_suite.png';
            else if (room.room_type === 'presidential') defaultImage = 'default_presidential.png';
            
            const imagePath = room.image ? `public/uploads/${room.image}` : `public/uploads/${defaultImage}`;
            const bookingUrl = `/Hotel_/Booking.php?room_id=${room.id}&in=${checkIn}&out=${checkOut}`;
            
            html += `
                <div class="luxury-card" data-room-id="${room.id}" data-room-type="${escapeHtml(typeAr)}">
                    <div class="status-badge status-available">متاحة</div>
                    <div class="card-image">
                        <img src="${imagePath}" alt="${escapeHtml(room.title)}" loading="lazy">
                        <div class="price-badge">
                            $${parseFloat(room.price).toFixed(2)} <small>/ ليلة</small>
                        </div>
                    </div>
                    <div class="card-body">
                        <h3 class="room-title">${escapeHtml(typeAr)} - ${escapeHtml(room.title)}</h3>
                        <p class="room-description">${escapeHtml(room.description)}</p>
            `;
            
            if (services.length > 0) {
                html += `<div class="services-icons">`;
                services.forEach(service => {
                    html += `
                        <div class="service-item">
                            <i class="fa-solid ${service.icon}"></i>
                            <span>${service.label}</span>
                        </div>
                    `;
                });
                html += `</div>`;
            }
            
            html += `
                        <a href="${bookingUrl}" class="book-btn">
                            <i class="fa-regular fa-calendar-plus"></i> احجز الآن
                            <i class="fa-solid fa-arrow-left"></i>
                        </a>
                    </div>
                </div>
            `;
        });
        
        roomsGrid.innerHTML = html;
        hideLoading();
        
        // تطبيق الفلتر بعد تحديث النتائج
        if (roomTypeFilter && roomTypeFilter.value) {
            applyRoomTypeFilter();
        }
    }
    
    // دالة البحث عبر AJAX
    async function searchRooms(checkIn, checkOut) {
        if (!checkIn || !checkOut) {
            showCustomDialog("⚠️ الرجاء تحديد تاريخ الدخول وتاريخ الخروج");
            hideLoading();
            return false;
        }
        
        if (checkIn >= checkOut) {
            showCustomDialog("⚠️ تاريخ المغادرة يجب أن يكون بعد تاريخ الدخول");
            hideLoading();
            return false;
        }
        
        showLoading();
        
        setTimeout(async () => {
            try {
                const response = await fetch(`/Hotel_/api/get_available_rooms.php?in=${encodeURIComponent(checkIn)}&out=${encodeURIComponent(checkOut)}`);
                const data = await response.json();
                
                if (data.success) {
                    updateRoomsGrid(data.rooms, data.check_in, data.check_out);
                } else {
                    showNoResultsMessage(data.message || 'لا توجد غرف متاحة في هذه الفترة');
                    hideLoading();
                }
            } catch (error) {
                console.error('Error:', error);
                showNoResultsMessage('حدث خطأ في الاتصال، الرجاء المحاولة مرة أخرى');
                hideLoading();
            }
        }, 300);
    }
    
    // التحقق من صحة التواريخ
    if (checkInInput && checkOutInput) {
        checkInInput.addEventListener('change', function() {
            if (this.value) {
                let checkInDate = new Date(this.value);
                let minCheckOutDate = checkInDate.toISOString().split("T")[0];
                checkOutInput.setAttribute("min", minCheckOutDate);
                if (checkOutInput.value && checkOutInput.value < minCheckOutDate) {
                    checkOutInput.value = "";
                }
            }
        });
    }
    
    // معالجة إرسال نموذج البحث
    if (searchForm) {
        searchForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const checkIn = checkInInput.value;
            const checkOut = checkOutInput.value;
            await searchRooms(checkIn, checkOut);
        });
    }
    
    // فلتر نوع الغرفة
    if (roomTypeFilter) {
        roomTypeFilter.addEventListener('change', function() {
            applyRoomTypeFilter();
        });
    }
    
    // زر إعادة تعيين الفلتر
    if (resetFilterBtn) {
        resetFilterBtn.addEventListener('click', function() {
            if (roomTypeFilter) roomTypeFilter.value = '';
            applyRoomTypeFilter();
        });
    }
    
    // إذا كان هناك تواريخ محددة مسبقاً في الرابط، قم بالبحث
    const urlParams = new URLSearchParams(window.location.search);
    const urlCheckIn = urlParams.get('in');
    const urlCheckOut = urlParams.get('out');
    
    if (urlCheckIn && urlCheckOut && checkInInput && checkOutInput) {
        checkInInput.value = urlCheckIn;
        checkOutInput.value = urlCheckOut;
        setTimeout(() => {
            searchRooms(urlCheckIn, urlCheckOut);
        }, 300);
    } else {
        // إذا لم تكن هناك تواريخ في الرابط، عرض جميع الغرف
        displayAllRooms();
    }
});