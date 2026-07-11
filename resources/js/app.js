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
};

const savedTheme = localStorage.getItem('rmais-theme');
applyTheme(savedTheme || 'light');

window.addEventListener('DOMContentLoaded', () => {
    applyTheme(localStorage.getItem('rmais-theme') || 'light');

    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const nextTheme = document.documentElement.classList.contains('dark') ? 'light' : 'dark';
            localStorage.setItem('rmais-theme', nextTheme);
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
});

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/service-worker.js').catch(() => {
            // The website remains fully usable when service-worker support is unavailable.
        });
    });
}
