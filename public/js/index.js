
document.addEventListener("DOMContentLoaded", function() {
    /* القائمة المتنقلة */
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const navMenu = document.getElementById('navMenu');

    if (mobileMenuBtn && navMenu) {
        mobileMenuBtn.addEventListener('click', function () {
            navMenu.classList.toggle('active');
            const icon = this.querySelector('i');
            icon.classList.toggle('fa-bars');
            icon.classList.toggle('fa-times');
        });
    }

    /* العدادات */
    const counters = document.querySelectorAll('.counter');

    function animateCounter(counter, target, duration) {
        let start = 0;
        const increment = target / (duration / 20);
        const timer = setInterval(() => {
            start += increment;
            if (start >= target) {
                counter.textContent = formatNumber(target);
                clearInterval(timer);
            } else {
                counter.textContent = formatNumber(Math.floor(start));
            }
        }, 20);
    }

    function formatNumber(value) {
        if (value === 250) return value + '+';
        if (value === 15) return value + '+';
        if (value === 98) return value + '%';
        return value;
    }

    const statsContainer = document.querySelector('.promo-content .stats-container');
    let counted = false;

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting && !counted) {
                counted = true;
                counters.forEach(counter => {
                    const target = parseInt(counter.dataset.target);
                    let duration;
                    switch (target) {
                        case 250: duration = 2500; break;
                        case 98:  duration = 2000; break;
                        case 15:  duration = 1500; break;
                        default:  duration = 2000;
                    }
                    animateCounter(counter, target, duration);
                });
            }
        });
    }, { threshold: 0.3 });

    if (statsContainer) observer.observe(statsContainer);
});
