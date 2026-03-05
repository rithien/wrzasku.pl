document.addEventListener('DOMContentLoaded', () => {
    // Set current year in footer
    document.getElementById('year').textContent = new Date().getFullYear();

    // Intersection Observer for scroll animations
    const observerOptions = {
        root: null,
        rootMargin: '0px',
        threshold: 0.10
    };

    const observer = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('show');
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);

    const hiddenElements = document.querySelectorAll('.hidden');
    hiddenElements.forEach((el, index) => {
        // Add a slight stagger delay based on index for elements appearing together
        el.style.transitionDelay = `${index * 0.1}s`;
        observer.observe(el);
    });

    // Parallax Effect Background
    const parallaxBg = document.getElementById('parallax-bg');
    if (parallaxBg) {
        const updateParallax = () => {
            let scrollY = window.scrollY;
            let maxScroll = document.documentElement.scrollHeight - window.innerHeight;
            if (maxScroll <= 0) maxScroll = 1;
            let scrollRatio = Math.min(Math.max(scrollY / maxScroll, 0), 1);
            
            // Move from +10vh to -10vh to keep it perfectly centered and never expose edges
            let yOffset = 10 - (scrollRatio * 20);
            parallaxBg.style.transform = `translate3d(0, ${yOffset}vh, 0)`;
        };
        
        window.addEventListener('scroll', updateParallax);
        window.addEventListener('resize', updateParallax);
        // Initial setup
        updateParallax();
    }

    // Embers Particle System (Path of Exile theme)
    const embersContainer = document.getElementById('embers');
    if (embersContainer) {
        const createEmber = () => {
            const ember = document.createElement('div');
            ember.classList.add('ember');
            
            // Random properties
            const size = Math.random() * 4 + 2; // 2px to 6px
            const left = Math.random() * 100; // 0% to 100%
            const duration = Math.random() * 5 + 3; // 3s to 8s
            const delay = Math.random() * 2; // 0s to 2s
            
            ember.style.width = `${size}px`;
            ember.style.height = `${size}px`;
            ember.style.left = `${left}vw`;
            ember.style.animationDuration = `${duration}s`;
            ember.style.animationDelay = `${delay}s`;
            
            embersContainer.appendChild(ember);
            
            // Remove ember after animation completes to avoid memory leak
            setTimeout(() => {
                ember.remove();
            }, (duration + delay) * 1000);
        };
        
        // Initial embers populate immediately
        for (let i = 0; i < 30; i++) {
            setTimeout(createEmber, Math.random() * 3000);
        }
        
        // Continuously generate
        setInterval(createEmber, 300);
    }
});
