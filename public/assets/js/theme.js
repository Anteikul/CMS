(function () {
    const themeStorageKey = 'cms-theme';
    const scrollStorageKey = 'cms-scroll-position';

    function applyTheme(theme) {
        const html = document.documentElement;
        const body = document.body;

        if (theme === 'dark') {
            html.classList.add('theme-dark');
            body.classList.add('theme-dark');
        } else {
            html.classList.remove('theme-dark');
            body.classList.remove('theme-dark');
        }
    }

    function getSavedTheme() {
        return localStorage.getItem(themeStorageKey) || 'light';
    }

    function updateButton(theme) {
        const button = document.getElementById('theme-toggle');
        if (!button) {
            return;
        }

        const lightLabel = button.dataset.lightLabel || '☀ Light mode';
        const darkLabel = button.dataset.darkLabel || '🌙 Dark mode';

        button.textContent = theme === 'dark' ? lightLabel : darkLabel;
    }

    function toggleTheme() {
        const current = getSavedTheme();
        const next = current === 'dark' ? 'light' : 'dark';

        localStorage.setItem(themeStorageKey, next);
        applyTheme(next);
        updateButton(next);

        window.dispatchEvent(new CustomEvent('cms-theme-changed', {
            detail: { theme: next }
        }));
    }

    function saveScrollPosition() {
        const payload = {
            path: window.location.pathname,
            scrollY: window.scrollY || window.pageYOffset || 0
        };

        sessionStorage.setItem(scrollStorageKey, JSON.stringify(payload));
    }

    function restoreScrollPosition() {
        const raw = sessionStorage.getItem(scrollStorageKey);

        if (!raw) {
            return;
        }

        try {
            const saved = JSON.parse(raw);

            if (!saved || saved.path !== window.location.pathname) {
                return;
            }

            const scrollY = Number(saved.scrollY || 0);

            window.requestAnimationFrame(function () {
                window.scrollTo(0, scrollY);
            });

            setTimeout(function () {
                window.scrollTo(0, scrollY);
            }, 60);

            setTimeout(function () {
                window.scrollTo(0, scrollY);
            }, 180);
        } catch (error) {
            // Ignore invalid sessionStorage data.
        }

        sessionStorage.removeItem(scrollStorageKey);
    }

    function bindFormScrollSaving() {
        document.addEventListener('submit', function (event) {
            const form = event.target;

            if (!(form instanceof HTMLFormElement)) {
                return;
            }

            saveScrollPosition();
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        const theme = getSavedTheme();

        applyTheme(theme);
        updateButton(theme);
        restoreScrollPosition();
        bindFormScrollSaving();

        const button = document.getElementById('theme-toggle');
        if (button) {
            button.addEventListener('click', toggleTheme);
        }
    });
})();