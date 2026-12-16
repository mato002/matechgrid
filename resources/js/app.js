let homeHeroInterval = null;
const desktopHeroMedia = window.matchMedia('(min-width: 981px)');
const productImageSelector = '.product-visual img, .product-visual-premium img, .product-detail-hero-art img, .product-detail-gallery img';

const initializeProductImageViewer = () => {
    document.querySelectorAll(productImageSelector).forEach((image) => {
        image.closest('.product-visual, .product-visual-premium, .product-detail-hero-art, .product-detail-gallery figure')
            ?.classList.add('product-image-viewer-frame');
        image.classList.add('product-image-viewer-trigger');
        image.tabIndex = 0;
        image.setAttribute('role', 'button');
        image.setAttribute('aria-haspopup', 'dialog');
        image.setAttribute('aria-label', `View ${image.alt || 'product'} image full screen`);
    });

    if (document.documentElement.dataset.productImageViewerInitialized === 'true') {
        return;
    }

    const viewer = document.createElement('dialog');
    viewer.className = 'product-image-viewer';
    viewer.setAttribute('aria-label', 'Full-screen product image');

    const closeButton = document.createElement('button');
    closeButton.className = 'product-image-viewer-close';
    closeButton.type = 'button';
    closeButton.setAttribute('aria-label', 'Close full-screen image');
    closeButton.textContent = '×';

    viewer.append(closeButton);
    document.body.append(viewer);

    let activeImage = null;
    let activeImageParent = null;
    let activeImageNextSibling = null;
    let activeImageStyle = null;

    const openViewer = (image) => {
        activeImage = image;
        activeImageParent = image.parentNode;
        activeImageNextSibling = image.nextSibling;
        activeImageStyle = image.getAttribute('style');
        image.removeAttribute('style');
        image.removeAttribute('role');
        image.removeAttribute('tabindex');
        image.removeAttribute('aria-haspopup');
        image.removeAttribute('aria-label');
        viewer.append(image);
        viewer.showModal();
        closeButton.focus();
    };

    const closeViewer = () => {
        if (viewer.open) {
            viewer.close();
        }
    };

    closeButton.addEventListener('click', closeViewer);
    viewer.addEventListener('click', (event) => {
        if (event.target === viewer) {
            closeViewer();
        }
    });
    viewer.addEventListener('close', () => {
        if (activeImage && activeImageParent?.isConnected) {
            const insertionPoint = activeImageNextSibling?.parentNode === activeImageParent
                ? activeImageNextSibling
                : null;

            activeImageParent.insertBefore(activeImage, insertionPoint);
            if (activeImageStyle !== null) {
                activeImage.setAttribute('style', activeImageStyle);
            }
            initializeProductImageViewer();
        }

        activeImage?.focus({ preventScroll: true });
        activeImage = null;
        activeImageParent = null;
        activeImageNextSibling = null;
        activeImageStyle = null;
    });

    document.addEventListener('click', (event) => {
        const clickedElement = event.target instanceof Element ? event.target : null;
        const image = clickedElement?.closest(productImageSelector)
            ?? clickedElement?.closest('.product-image-viewer-frame')?.querySelector('img');

        if (image) {
            openViewer(image);
        }
    });
    document.addEventListener('keydown', (event) => {
        const image = event.target instanceof Element ? event.target.closest(productImageSelector) : null;

        if (image && (event.key === 'Enter' || event.key === ' ')) {
            event.preventDefault();
            openViewer(image);
        }
    });

    document.documentElement.dataset.productImageViewerInitialized = 'true';
};

const initializeSitePage = () => {
    initializeProductImageViewer();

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
