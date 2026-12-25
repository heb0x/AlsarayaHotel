// booking.js - خاص بصفحة حجز الغرفة أو العرض

document.addEventListener("DOMContentLoaded", function() {
    // المتغيرات تأتي من PHP عبر window
    const bookingType = window.currentBookingType || 'room';
    const userLoggedIn = window.isLoggedIn || false;
    
    const checkInInput = document.getElementById("check_in");
    const checkOutInput = document.getElementById("check_out");
    const itemSelect = document.getElementById("itemSelect");
    const bookingForm = document.getElementById("bookingForm");
    const submitBtn = document.getElementById("submitBtn");
    const priceInput = document.getElementById("priceInput");
    const guestsCount = document.getElementById("guestsCount");
    const decrementBtn = document.getElementById("decrementGuests");
    const incrementBtn = document.getElementById("incrementGuests");
    const guestWarning = document.getElementById("guestWarning");
    const warningText = document.getElementById("warningText");
    const maxGuestsInput = document.getElementById("maxGuests");
    
    let maxGuests = maxGuestsInput ? parseInt(maxGuestsInput.value) : 2;
    
    // دالة تحديث العدد الأقصى للنزلاء حسب نوع الغرفة
    function updateMaxGuests(roomTitle) {
        if (!roomTitle) return;
        const title = roomTitle.toLowerCase();
        if (title.includes('فردية') || title.includes('single')) maxGuests = 1;
        else if (title.includes('زوجية') || title.includes('double') || title.includes('زوجي')) maxGuests = 2;
        else if (title.includes('عائلية') || title.includes('family')) maxGuests = 5;
        else if (title.includes('جناح') || title.includes('suite')) maxGuests = 4;
        else maxGuests = 2;
        
        if (maxGuestsInput) maxGuestsInput.value = maxGuests;
        if (guestsCount) guestsCount.max = maxGuests;
        
        let currentVal = guestsCount ? parseInt(guestsCount.value) : 1;
        if (currentVal > maxGuests && guestsCount) guestsCount.value = maxGuests;
        
        let warningMsg = "";
        if (maxGuests === 1) warningMsg = "هذه الغرفة مخصصة لشخص واحد فقط";
        else if (maxGuests === 2) warningMsg = "العدد الأقصى لهذه الغرفة هو شخصان";
        else warningMsg = "العدد الأقصى لهذه الغرفة هو " + maxGuests + " أشخاص";
        if (warningText) warningText.textContent = warningMsg;
    }
    
    // دالة التحقق من صلاحية العرض
    function checkOfferValidity(selectedOption, checkIn, checkOut) {
        const startDate = selectedOption.dataset.startDate;
        const endDate = selectedOption.dataset.endDate;
        const stayStart = selectedOption.dataset.stayStart;
        const stayEnd = selectedOption.dataset.stayEnd;
        const today = new Date().toISOString().split('T')[0];
        
        // التحقق من صلاحية العرض (تاريخ الحجز)
        if (startDate && endDate) {
            if (today < startDate) {
                return { valid: false, message: "هذا العرض لم يبدأ بعد. تاريخ بدء العرض: " + startDate };
            }
            if (today > endDate) {
                return { valid: false, message: "هذا العرض انتهى صلاحيته في " + endDate };
            }
        }
        
        // التحقق من فترة الإقامة المطلوبة
        if (stayStart && stayEnd && checkIn && checkOut) {
            if (checkIn < stayStart) {
                return { valid: false, message: "تاريخ الدخول يجب أن يكون بعد " + stayStart + " لتفعيل هذا العرض" };
            }
            if (checkOut > stayEnd) {
                return { valid: false, message: "تاريخ المغادرة يجب أن يكون قبل " + stayEnd + " لتفعيل هذا العرض" };
            }
        }
        
        return { valid: true, message: "" };
    }
    
    // دالة إظهار الـ Modal
    function showDialog(message) {
        const modal = document.getElementById('availabilityModal');
        const msgElement = document.getElementById('availabilityMsg');
        if (msgElement) msgElement.textContent = message;
        if (modal) modal.classList.add('show');
    }
    
    // عند تغيير الغرفة/العرض
    if (itemSelect) {
        itemSelect.addEventListener('change', function() {
            const selected = this.options[this.selectedIndex];
            if (selected && selected.value) {
                if (priceInput) priceInput.value = selected.dataset.price;
                if (bookingType !== 'offer' && selected.dataset.title) {
                    updateMaxGuests(selected.dataset.title);
                }
                // إذا كان عرض، تحقق من صلاحيته مع التواريخ الحالية
                if (bookingType === 'offer' && checkInInput && checkInInput.value && checkOutInput && checkOutInput.value) {
                    const validity = checkOfferValidity(selected, checkInInput.value, checkOutInput.value);
                    if (!validity.valid) {
                        showDialog(validity.message);
                        if (submitBtn) {
                            submitBtn.disabled = true;
                            submitBtn.style.opacity = '0.6';
                        }
                    } else {
                        if (submitBtn) {
                            submitBtn.disabled = false;
                            submitBtn.style.opacity = '1';
                        }
                    }
                }
            }
        });
        
        // تعيين القيم الأولية
        if (itemSelect.value && bookingType !== 'offer') {
            const selectedOption = itemSelect.options[itemSelect.selectedIndex];
            if (selectedOption && selectedOption.dataset.title) {
                updateMaxGuests(selectedOption.dataset.title);
            }
        }
        if (itemSelect.value && priceInput) {
            priceInput.value = itemSelect.options[itemSelect.selectedIndex].dataset.price;
        }
    }
    
    // التحكم في عدد النزلاء
    if (decrementBtn && incrementBtn && guestsCount) {
        decrementBtn.addEventListener('click', function() {
            let currentVal = parseInt(guestsCount.value);
            if (currentVal > 1) {
                guestsCount.value = currentVal - 1;
                if (guestWarning) guestWarning.classList.remove('show');
            }
        });
        incrementBtn.addEventListener('click', function() {
            let currentVal = parseInt(guestsCount.value);
            if (currentVal < maxGuests) {
                guestsCount.value = currentVal + 1;
                if (guestWarning) guestWarning.classList.remove('show');
            } else if (guestWarning) {
                guestWarning.classList.add('show');
            }
        });
    }
    
    // التحقق من صحة التواريخ
    if (checkInInput && checkOutInput) {
        // إزالة أي min سابق
        checkOutInput.removeAttribute('min');
        
        checkInInput.addEventListener('change', function() {
            if (this.value) {
                let checkInDate = new Date(this.value);
                checkInDate.setDate(checkInDate.getDate() + 1);
                let minCheckOutDate = checkInDate.toISOString().split("T")[0];
                checkOutInput.setAttribute("min", minCheckOutDate);
                
                if (checkOutInput.value && checkOutInput.value < minCheckOutDate) {
                    checkOutInput.value = "";
                }
            }
            
            // عند تغيير تاريخ الدخول، تحقق من صلاحية العرض المختار
            if (bookingType === 'offer' && itemSelect && itemSelect.value && this.value && checkOutInput && checkOutInput.value) {
                const selected = itemSelect.options[itemSelect.selectedIndex];
                const validity = checkOfferValidity(selected, this.value, checkOutInput.value);
                if (!validity.valid) {
                    showDialog(validity.message);
                    if (submitBtn) {
                        submitBtn.disabled = true;
                        submitBtn.style.opacity = '0.6';
                    }
                } else {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.style.opacity = '1';
                    }
                }
            }
        });
        
        // إذا كان تاريخ الدخول موجود مسبقاً
        if (checkInInput.value) {
            let checkInDate = new Date(checkInInput.value);
            checkInDate.setDate(checkInDate.getDate() + 1);
            let minCheckOutDate = checkInDate.toISOString().split("T")[0];
            checkOutInput.setAttribute("min", minCheckOutDate);
        }
        
        // تحقق فوري عند تغيير تاريخ الخروج
        checkOutInput.addEventListener('change', function() {
            if (checkInInput && checkInInput.value && this.value) {
                if (this.value <= checkInInput.value) {
                    showCustomDialog("⚠️ تاريخ المغادرة يجب أن يكون بعد تاريخ الدخول");
                    let minDate = new Date(checkInInput.value);
                    minDate.setDate(minDate.getDate() + 1);
                    this.value = minDate.toISOString().split("T")[0];
                }
            }
            
            // عند تغيير تاريخ الخروج، تحقق من صلاحية العرض المختار
            if (bookingType === 'offer' && itemSelect && itemSelect.value && checkInInput && checkInInput.value && this.value) {
                const selected = itemSelect.options[itemSelect.selectedIndex];
                const validity = checkOfferValidity(selected, checkInInput.value, this.value);
                if (!validity.valid) {
                    showDialog(validity.message);
                    if (submitBtn) {
                        submitBtn.disabled = true;
                        submitBtn.style.opacity = '0.6';
                    }
                } else {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.style.opacity = '1';
                    }
                }
            }
        });
    }
    
    // معالجة إرسال النموذج
    if (bookingForm) {
        bookingForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const itemId = itemSelect ? itemSelect.value : null;
            const checkIn = checkInInput ? checkInInput.value : null;
            const checkOut = checkOutInput ? checkOutInput.value : null;
            const guests = guestsCount ? parseInt(guestsCount.value) : 1;
            
            // التحقق من صحة المدخلات
            if (!itemId) {
                showCustomDialog("⚠️ الرجاء اختيار " + (bookingType == 'offer' ? 'العرض' : 'الغرفة'));
                return false;
            }
            if (!checkIn) {
                showCustomDialog("⚠️ الرجاء تحديد تاريخ الدخول");
                return false;
            }
            if (!checkOut) {
                showCustomDialog("⚠️ الرجاء تحديد تاريخ المغادرة");
                return false;
            }
            if (checkIn >= checkOut) {
                showCustomDialog("⚠️ تاريخ المغادرة يجب أن يكون بعد تاريخ الدخول");
                return false;
            }
            if (guests > maxGuests) {
                showCustomDialog("⚠️ العدد الأقصى للنزلاء هو " + maxGuests + " أشخاص");
                return false;
            }
            if (guests < 1) {
                showCustomDialog("⚠️ يجب أن يكون عدد النزلاء شخص واحد على الأقل");
                return false;
            }
            
            // إذا كان عرض، تحقق من صلاحيته مرة أخيرة
            if (bookingType === 'offer') {
                const selected = itemSelect.options[itemSelect.selectedIndex];
                const validity = checkOfferValidity(selected, checkIn, checkOut);
                if (!validity.valid) {
                    showDialog(validity.message);
                    return false;
                }
            }
            
            // التحقق من تسجيل الدخول
            if (!userLoggedIn) {
                sessionStorage.setItem('pending_booking_room', itemId);
                sessionStorage.setItem('pending_booking_type', bookingType);
                sessionStorage.setItem('pending_booking_check_in', checkIn);
                sessionStorage.setItem('pending_booking_check_out', checkOut);
                sessionStorage.setItem('pending_booking_guests', guests);
                
                showCustomDialog("⚠️ الرجاء تسجيل الدخول أولاً لإتمام عملية الحجز", "تنبيه", "fa-warning", function() {
                    window.location.href = '/Hotel_/login.php';
                });
                return false;
            }
            
            // إذا كان مسجلاً، نتحقق من توفر الغرفة أولاً (للغرف فقط)
            if (bookingType === 'room') {
                const formData = new FormData();
                formData.append('room_id', itemId);
                formData.append('check_in', checkIn);
                formData.append('check_out', checkOut);
                
                // إلحاق توكن CSRF بالطلب
                const csrfTokenInput = bookingForm.querySelector('input[name="csrf_token"]');
                if (csrfTokenInput) {
                    formData.append('csrf_token', csrfTokenInput.value);
                }
                
                fetch('/Hotel_/check_room_availability.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.text())
                .then(text => {
                    const jsonMatch = text.match(/\{[\s\S]*\}/);
                    if (!jsonMatch) throw new Error("Invalid JSON response");
                    const data = JSON.parse(jsonMatch[0]);
                    if (data.available) {
                        bookingForm.submit();
                    } else {
                        showDialog(data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showDialog('حدث خطأ أثناء التحقق من التوفر. يرجى المحاولة مرة أخرى.');
                });
            } else {
                bookingForm.submit();
            }
        });
    }
});