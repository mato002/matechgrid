let homeHeroInterval = null;
const desktopHeroMedia = window.matchMedia('(min-width: 981px)');

const initializeSitePage = () => {
    const menuButton = document.querySelector('.menu-toggle');
    const siteNavigation = document.querySelector('.nav-links');

    if (menuButton && siteNavigation && menuButton.dataset.navigationInitialized !== 'true') {
        const setNavigationOpen = (isOpen) => {
            siteNavigation.classList.toggle('open', isOpen);
            document.body.classList.toggle('mobile-nav-open', isOpen);
            menuButton.setAttribute('aria-expanded', String(isOpen));
        };

        menuButton.addEventListener('click', () => {
            setNavigationOpen(menuButton.getAttribute('aria-expanded') !== 'true');
        });
        siteNavigation.addEventListener('click', (event) => {
            if (event.target.closest('a') && window.matchMedia('(max-width: 980px)').matches) {
                setNavigationOpen(false);
            }
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && menuButton.getAttribute('aria-expanded') === 'true') {
                setNavigationOpen(false);
                menuButton.focus();
            }
        });
        document.addEventListener('turbo:before-visit', () => setNavigationOpen(false));
        window.matchMedia('(min-width: 981px)').addEventListener('change', (event) => {
            if (event.matches) {
                setNavigationOpen(false);
            }
        });
        menuButton.dataset.navigationInitialized = 'true';
    }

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
    if (heroSlides.length < 2 || !desktopHeroMedia.matches || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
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
desktopHeroMedia.addEventListener('change', initializeSitePage);
