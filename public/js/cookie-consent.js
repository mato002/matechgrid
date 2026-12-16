(() => {
    const cookieName = 'matechgrid_cookie_consent';
    const maxAgeSeconds = 60 * 60 * 24 * 180;
    const banner = document.querySelector('[data-cookie-banner]');
    const dialog = document.getElementById('cookie-settings-dialog');

    if (!banner || !dialog) {
        return;
    }

    const readPreferences = () => {
        const cookie = document.cookie.split('; ').find((part) => part.startsWith(`${cookieName}=`));

        if (!cookie) {
            return null;
        }

        try {
            return JSON.parse(decodeURIComponent(cookie.slice(cookieName.length + 1)));
        } catch {
            return null;
        }
    };

    const updateCategoryInputs = (preferences = {}) => {
        dialog.querySelectorAll('[data-cookie-category]').forEach((input) => {
            input.checked = preferences[input.dataset.cookieCategory] === true;
        });
    };

    const savePreferences = (analytics, marketing) => {
        const preferences = {
            essential: true,
            analytics: analytics === true,
            marketing: marketing === true,
            updatedAt: new Date().toISOString(),
        };
        const secure = window.location.protocol === 'https:' ? '; Secure' : '';

        document.cookie = `${cookieName}=${encodeURIComponent(JSON.stringify(preferences))}; Max-Age=${maxAgeSeconds}; Path=/; SameSite=Lax${secure}`;
        banner.hidden = true;

        if (dialog.open) {
            dialog.close();
        }

        window.dispatchEvent(new CustomEvent('matechgrid:cookie-consent', { detail: preferences }));
    };

    const openSettings = () => {
        updateCategoryInputs(readPreferences() || {});

        if (!dialog.open) {
            dialog.showModal();
        }
    };

    document.querySelectorAll('[data-cookie-open]').forEach((button) => {
        button.addEventListener('click', openSettings);
    });

    document.querySelectorAll('[data-cookie-accept]').forEach((button) => {
        button.addEventListener('click', () => savePreferences(true, true));
    });

    document.querySelectorAll('[data-cookie-reject]').forEach((button) => {
        button.addEventListener('click', () => savePreferences(false, false));
    });

    dialog.querySelector('[data-cookie-save]')?.addEventListener('click', () => {
        savePreferences(
            dialog.querySelector('[data-cookie-category="analytics"]')?.checked,
            dialog.querySelector('[data-cookie-category="marketing"]')?.checked,
        );
    });

    const preferences = readPreferences();
    banner.hidden = Boolean(preferences);
    updateCategoryInputs(preferences || {});

    if (preferences) {
        window.dispatchEvent(new CustomEvent('matechgrid:cookie-consent', { detail: preferences }));
    }
})();
