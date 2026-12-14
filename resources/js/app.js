let homeHeroInterval = null;

const initializeSitePage = () => {
    const inquiryType = document.querySelector('#type');
    const demoFields = document.querySelector('#demo-fields');

    if (inquiryType && demoFields && inquiryType.dataset.behaviorInitialized !== 'true') {
        const syncDemoFields = () => {
            demoFields.hidden = inquiryType.value !== 'demo';
        };

        inquiryType.addEventListener('change', syncDemoFields);
        inquiryType.dataset.behaviorInitialized = 'true';
        syncDemoFields();
    }

    if (homeHeroInterval !== null) {
        window.clearInterval(homeHeroInterval);
        homeHeroInterval = null;
    }

    const heroSlides = [...document.querySelectorAll('.hero-slide')];
    if (heroSlides.length < 2 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    let activeSlide = Math.max(heroSlides.findIndex((slide) => slide.classList.contains('is-active')), 0);
    homeHeroInterval = window.setInterval(() => {
        if (document.hidden) {
            return;
        }

        heroSlides[activeSlide].classList.remove('is-active');
        activeSlide = (activeSlide + 1) % heroSlides.length;
        heroSlides[activeSlide].classList.add('is-active');
    }, 6500);
};

document.addEventListener('DOMContentLoaded', initializeSitePage, { once: true });
document.addEventListener('turbo:load', initializeSitePage);
