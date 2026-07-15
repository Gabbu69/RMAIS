const applyTheme = (theme) => {
    const isDark = theme === 'dark';
    document.documentElement.classList.toggle('dark', isDark);
    document.documentElement.classList.toggle('light', !isDark);

    document.querySelectorAll('[data-theme-label]').forEach((label) => {
        label.textContent = isDark ? 'Light mode' : 'Dark mode';
    });

    document.querySelectorAll('[data-theme-moon]').forEach((icon) => {
        icon.classList.toggle('hidden', isDark);
    });

    document.querySelectorAll('[data-theme-sun]').forEach((icon) => {
        icon.classList.toggle('hidden', !isDark);
    });

    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        const label = isDark ? 'Switch to light mode' : 'Switch to dark mode';
        button.setAttribute('aria-label', label);
        button.setAttribute('title', label);
        button.setAttribute('aria-pressed', String(isDark));
    });
};

const storedTheme = () => {
    try {
        return localStorage.getItem('rmais-theme');
    } catch (error) {
        return null;
    }
};

const saveTheme = (theme) => {
    try {
        localStorage.setItem('rmais-theme', theme);
    } catch (error) {
        // Theme switching still works for this page when storage is unavailable.
    }
};

const savedTheme = storedTheme();
applyTheme(savedTheme || 'light');

window.addEventListener('DOMContentLoaded', () => {
    applyTheme(storedTheme() || 'light');

    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const nextTheme = document.documentElement.classList.contains('dark') ? 'light' : 'dark';
            saveTheme(nextTheme);
            applyTheme(nextTheme);
        });
    });

    const connectivityNotice = document.querySelector('[data-connectivity]');
    const updateConnectivity = () => {
        if (connectivityNotice) {
            connectivityNotice.hidden = navigator.onLine;
        }
    };

    updateConnectivity();
    window.addEventListener('online', updateConnectivity);
    window.addEventListener('offline', updateConnectivity);

    document.querySelector('[data-error-summary]')?.focus();
});

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/service-worker.js').catch(() => {
            // The website remains fully usable when service-worker support is unavailable.
        });
    });
}
