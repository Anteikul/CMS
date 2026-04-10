(function () {
    const storageKey = 'cms-theme';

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
        return localStorage.getItem(storageKey) || 'light';
    }

    function updateButton(theme) {
        const button = document.getElementById('theme-toggle');
        if (!button) return;
        button.textContent = theme === 'dark' ? '☀ Light mode' : '🌙 Dark mode';
    }

    function toggleTheme() {
        const current = getSavedTheme();
        const next = current === 'dark' ? 'light' : 'dark';
        localStorage.setItem(storageKey, next);
        applyTheme(next);
        updateButton(next);
        window.dispatchEvent(new CustomEvent('cms-theme-changed', { detail: { theme: next } }));
    }

    document.addEventListener('DOMContentLoaded', function () {
        const theme = getSavedTheme();
        applyTheme(theme);
        updateButton(theme);

        const button = document.getElementById('theme-toggle');
        if (button) {
            button.addEventListener('click', toggleTheme);
        }
    });
})();