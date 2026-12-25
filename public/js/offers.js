// offers.js - خاص بصفحة العروض

document.addEventListener("DOMContentLoaded", function() {
    // =======================
    // تفعيل الكروت عند المرور أو الضغط
    // =======================
    const cards = document.querySelectorAll('.offer-card');
    if (cards.length > 0) {
        cards.forEach(card => {
            const activate = () => {
                cards.forEach(c => c.classList.remove('active'));
                card.classList.add('active');
            };
            card.addEventListener('mouseenter', activate);
            card.addEventListener('click', activate);
        });
    }
    
    // =======================
    // العداد التنازلي لأقرب عرض
    // =======================
    // المتغير targetDate يتم تمريره من PHP عبر window
    if (window.targetDate) {
        const targetDate = new Date(window.targetDate).getTime();
        
        function runTimer() {
            const now = new Date().getTime();
            const diff = targetDate - now;
            
            const daysElement = document.getElementById('days');
            const hoursElement = document.getElementById('hours');
            const minutesElement = document.getElementById('minutes');
            const secondsElement = document.getElementById('seconds');
            
            if (!daysElement || !hoursElement || !minutesElement || !secondsElement) return;
            
            if (diff <= 0) {
                daysElement.innerText = '00';
                hoursElement.innerText = '00';
                minutesElement.innerText = '00';
                secondsElement.innerText = '00';
                return;
            }
            
            const days = Math.floor(diff / (1000 * 60 * 60 * 24));
            const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((diff % (1000 * 60)) / 1000);
            
            daysElement.innerText = days.toString().padStart(2, '0');
            hoursElement.innerText = hours.toString().padStart(2, '0');
            minutesElement.innerText = minutes.toString().padStart(2, '0');
            secondsElement.innerText = seconds.toString().padStart(2, '0');
        }
        
        // تشغيل المؤقت فوراً
        runTimer();
        // تحديث كل ثانية
        setInterval(runTimer, 1000);
    }
    
    // =======================
    // مراقب الظهور التدريجي للعناصر
    // =======================
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('active-reveal');
            }
        });
    }, { threshold: 0.1 });
    
    document.querySelectorAll('.reveal').forEach(el => observer.observe(el));
});