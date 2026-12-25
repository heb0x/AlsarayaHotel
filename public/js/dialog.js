/**
 * Alsaraya Hotel - Custom Elegant Dialog System
 * Replaces default browser alert() with beautiful, responsive, and animated modal dialogs.
 */

function showCustomDialog(message, title = "تنبيه", icon = "fa-warning", callback = null) {
    // 1. إزالة أي نافذة سابقة متبقية
    const oldDialog = document.getElementById('globalCustomDialog');
    if (oldDialog) {
        oldDialog.remove();
    }

    // 2. حقن التنسيقات الفاخرة للنافذة إذا لم تكن موجودة مسبقاً
    if (!document.getElementById('globalCustomDialogStyles')) {
        const styles = document.createElement('style');
        styles.id = 'globalCustomDialogStyles';
        styles.innerHTML = `
            .global-dialog-overlay {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(46, 28, 26, 0.6);
                display: flex;
                justify-content: center;
                align-items: center;
                z-index: 999999;
                opacity: 0;
                transition: opacity 0.3s ease;
                backdrop-filter: blur(8px);
                font-family: 'Tajawal', sans-serif;
            }
            .global-dialog-box {
                background: #ffffff;
                border-radius: 24px;
                padding: 35px 30px;
                max-width: 440px;
                width: 90%;
                box-shadow: 0 20px 50px rgba(74, 44, 42, 0.25);
                text-align: center;
                transform: scale(0.8);
                transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
                border-top: 6px solid #4a2c2a;
                direction: rtl;
            }
            .global-dialog-overlay.show {
                opacity: 1;
            }
            .global-dialog-overlay.show .global-dialog-box {
                transform: scale(1);
            }
            .global-dialog-icon {
                font-size: 55px;
                color: #e67e22;
                margin-bottom: 20px;
                display: inline-block;
                animation: popIcon 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            }
            .global-dialog-icon.success {
                color: #27ae60;
            }
            .global-dialog-icon.error {
                color: #c0392b;
            }
            .global-dialog-icon.info {
                color: #2980b9;
            }
            .global-dialog-title {
                font-size: 22px;
                color: #4a2c2a;
                margin: 0 0 12px 0;
                font-weight: 700;
            }
            .global-dialog-message {
                font-size: 16px;
                color: #5d4f4d;
                line-height: 1.7;
                margin-bottom: 25px;
            }
            .global-dialog-btn {
                background: linear-gradient(135deg, #4a2c2a 0%, #2e1c1a 100%);
                color: #f3e6d4;
                border: none;
                padding: 12px 35px;
                font-size: 16px;
                border-radius: 30px;
                cursor: pointer;
                font-family: 'Tajawal', sans-serif;
                transition: all 0.25s ease;
                font-weight: bold;
                outline: none;
                box-shadow: 0 6px 15px rgba(74, 44, 42, 0.3);
                display: inline-block;
            }
            .global-dialog-btn:hover {
                background: linear-gradient(135deg, #96806c 0%, #4a2c2a 100%);
                color: #ffffff;
                transform: translateY(-2px);
                box-shadow: 0 8px 20px rgba(74, 44, 42, 0.4);
            }
            .global-dialog-btn:active {
                transform: translateY(1px) scale(0.98);
            }
            @keyframes popIcon {
                0% { transform: scale(0); opacity: 0; }
                90% { transform: scale(1.2); }
                100% { transform: scale(1); opacity: 1; }
            }
        `;
        document.head.appendChild(styles);
    }

    // 3. تحليل المحتوى لاختيار الأيقونة والألوان تلقائياً إذا لم تحدد
    let finalIcon = icon;
    let finalTitle = title;
    
    // تنظيف رسالة التنبيه من الرموز التعبيرية التقليدية لعرضها في الأيقونة بدلاً من ذلك
    let displayMessage = message.replace(/[⚠️✓❌]/g, '').trim();

    if (message.includes('✓') || message.includes('نجاح') || message.includes('نجحت') || message.includes('بنجاح')) {
        if (finalIcon === "fa-warning") finalIcon = "fa-circle-check success";
        if (finalTitle === "تنبيه") finalTitle = "نجاح العملية";
    } else if (message.includes('❌') || message.includes('خطأ') || message.includes('فشل') || message.includes('نأسف') || message.includes('عذراً') || message.includes('غير صحيح')) {
        if (finalIcon === "fa-warning") finalIcon = "fa-circle-xmark error";
        if (finalTitle === "تنبيه") finalTitle = "عذراً، خطأ";
    }

    // بناء الأيقونة البرمجية
    let iconClass = "global-dialog-icon fa-solid " + finalIcon;
    if (finalIcon.includes('success') && !iconClass.includes('success')) {
        iconClass += " success";
    }
    if (finalIcon.includes('error') && !iconClass.includes('error')) {
        iconClass += " error";
    }

    // 4. إنشاء العناصر وتضمينها في الصفحة
    const overlay = document.createElement('div');
    overlay.id = 'globalCustomDialog';
    overlay.className = 'global-dialog-overlay';
    
    overlay.innerHTML = `
        <div class="global-dialog-box">
            <i class="${iconClass}"></i>
            <h3 class="global-dialog-title">${finalTitle}</h3>
            <p class="global-dialog-message">${displayMessage}</p>
            <button class="global-dialog-btn" id="globalDialogBtn">حسناً</button>
        </div>
    `;

    document.body.appendChild(overlay);

    // 5. إظهار النافذة بحركة سلسة
    setTimeout(() => {
        overlay.classList.add('show');
    }, 20);

    // 6. تركيز زر الإغلاق لسهولة الضغط (تسهيل التفاعل)
    const btn = document.getElementById('globalDialogBtn');
    if (btn) btn.focus();

    // 7. دالة الإغلاق والأحداث المرتدة
    const closeDialog = () => {
        overlay.classList.remove('show');
        setTimeout(() => {
            overlay.remove();
            if (callback && typeof callback === 'function') {
                callback();
            }
        }, 300);
    };

    btn.addEventListener('click', closeDialog);
    
    // إغلاق عند الضغط على مفتاح Enter أو Escape
    const keyHandler = (e) => {
        if (e.key === 'Enter' || e.key === 'Escape') {
            e.preventDefault();
            document.removeEventListener('keydown', keyHandler);
            closeDialog();
        }
    };
    document.addEventListener('keydown', keyHandler);
    
    // إغلاق عند النقر على المساحة الفارغة خارج الصندوق الحواري
    overlay.addEventListener('click', (e) => {
        if (e.target === overlay) {
            document.removeEventListener('keydown', keyHandler);
            closeDialog();
        }
    });
}

// ==========================================
// نظام الـ Tooltips المركزي الفاخر للموقع (محمي ومحسن)
// ==========================================
(function() {
    let tooltipEl = null;

    function showTooltip(e) {
        const text = this.getAttribute('data-custom-tooltip');
        if (!text) return;
        
        // إزالة أي تلميح معلق مسبقاً
        const oldTooltip = document.querySelector('.global-custom-tooltip');
        if (oldTooltip) {
            oldTooltip.remove();
        }

        tooltipEl = document.createElement('div');
        tooltipEl.className = 'global-custom-tooltip';
        tooltipEl.textContent = text;
        document.body.appendChild(tooltipEl);
        
        // تطبيق ستايل ديناميكي وتناسق فاخر يتطابق مع هوية الفندق
        tooltipEl.style.position = 'fixed';
        tooltipEl.style.background = 'rgba(74, 44, 42, 0.96)'; // لون البني الفاخر
        tooltipEl.style.color = '#f3e6d4'; // اللون البيج
        tooltipEl.style.padding = '8px 14px';
        tooltipEl.style.borderRadius = '8px';
        tooltipEl.style.fontSize = '12.5px';
        tooltipEl.style.fontFamily = "'Tajawal', sans-serif";
        tooltipEl.style.fontWeight = "bold";
        tooltipEl.style.zIndex = '9999999';
        tooltipEl.style.pointerEvents = 'none';
        tooltipEl.style.boxShadow = '0 6px 20px rgba(46, 28, 26, 0.3)';
        tooltipEl.style.border = '1px solid #d4af37'; // إطار ذهبي
        tooltipEl.style.opacity = '0';
        tooltipEl.style.transition = 'opacity 0.15s ease, transform 0.15s ease';
        tooltipEl.style.transform = 'translateY(10px)';
        tooltipEl.style.direction = 'rtl';
        
        // تأثير الظهور
        setTimeout(() => {
            if (tooltipEl) {
                tooltipEl.style.opacity = '1';
                tooltipEl.style.transform = 'translateY(0)';
            }
        }, 10);
        
        moveTooltip(e);
    }

    function moveTooltip(e) {
        if (tooltipEl) {
            const tooltipWidth = tooltipEl.offsetWidth;
            const xOffset = (e.clientX + tooltipWidth > window.innerWidth) ? (e.clientX - tooltipWidth - 10) : (e.clientX + 15);
            tooltipEl.style.left = xOffset + 'px';
            tooltipEl.style.top = (e.clientY + 15) + 'px';
        }
    }

    function hideTooltip() {
        if (tooltipEl) {
            const elToRemove = tooltipEl;
            elToRemove.style.opacity = '0';
            elToRemove.style.transform = 'translateY(10px)';
            setTimeout(() => {
                elToRemove.remove();
            }, 150);
            tooltipEl = null;
        }
    }

    function initTooltips() {
        const targets = document.querySelectorAll('i, a, button, .payment-option, .service-checkbox');
        targets.forEach(el => {
            let titleText = el.getAttribute('title') || el.getAttribute('data-custom-tooltip');
            
            if (!titleText) {
                // دالة مساعدة للتحقق من الكلاسات سواء في العنصر نفسه أو أبنائه
                const hasClass = (cls) => el.classList.contains(cls) || el.querySelector('.' + cls);
                
                if (hasClass('fa-house')) titleText = "الرئيسية | فندق السرايا";
                else if (hasClass('fa-bell-concierge') || hasClass('fa-concierge-bell')) titleText = "الخدمات الاستثنائية لضيوفنا";
                else if (hasClass('fa-tags')) titleText = "أحدث العروض والخصومات الحصرية";
                else if (hasClass('fa-bed')) titleText = "استعراض الغرف والأجنحة الفاخرة";
                else if (hasClass('fa-calendar-check')) titleText = "حجز غرفة أو عرض فوري";
                else if (hasClass('fa-circle-user')) titleText = "حسابي الشخصي وتفاصيل حجوزاتي";
                else if (hasClass('fa-arrow-right-to-bracket') || hasClass('fa-right-from-bracket')) titleText = "تسجيل الدخول / الخروج من النظام";
                else if (hasClass('fa-star')) titleText = "فئة خمس نجوم الفاخرة";
                else if (hasClass('fa-location-dot')) titleText = "موقعنا المتميز في قلب المدينة القديمة";
                else if (hasClass('fa-award')) titleText = "فندق حائز على جوائز عالمية للضيافة";
                else if (hasClass('fa-facebook')) titleText = "تابعنا على فيسبوك";
                else if (hasClass('fa-google')) titleText = "سجل دخولك عبر جوجل";
                else if (hasClass('fa-calculator')) titleText = "حساب السعر الإجمالي تلقائياً";
                else if (hasClass('fa-lock')) titleText = "اتصال آمن ومحمي بالكامل 100%";
            }
            
            if (titleText && titleText.trim().length > 1) {
                el.removeAttribute('title');
                el.setAttribute('data-custom-tooltip', titleText);
                
                // إزالة الأحداث مسبقاً لتفادي تكرارها عند استدعاء الدالة مجدداً
                el.removeEventListener('mouseenter', showTooltip);
                el.removeEventListener('mouseleave', hideTooltip);
                el.removeEventListener('mousemove', moveTooltip);
                
                el.addEventListener('mouseenter', showTooltip);
                el.addEventListener('mouseleave', hideTooltip);
                el.addEventListener('mousemove', moveTooltip);
            }
        });
    }

    // تشغيل آمن يتكيف مع حالة تحميل الصفحة
    if (document.readyState === 'interactive' || document.readyState === 'complete') {
        initTooltips();
    } else {
        document.addEventListener('DOMContentLoaded', initTooltips);
    }
})();
