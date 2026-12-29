// Toggle tema terang/gelap (Bootstrap 5.3 `data-bs-theme`).
// Nilai awal diset di <head> (inline script) agar tidak berkedip saat load.
const STORAGE_KEY = 'theme';

function currentTheme() {
    return document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'light';
}

function setTheme(theme) {
    document.documentElement.setAttribute('data-bs-theme', theme);
    localStorage.setItem(STORAGE_KEY, theme);
    syncIcons(theme);
}

function syncIcons(theme) {
    document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
        const sun = btn.querySelector('.theme-icon-sun');
        const moon = btn.querySelector('.theme-icon-moon');
        // Light -> tampilkan ikon bulan (klik untuk jadi gelap), sebaliknya matahari.
        if (sun) sun.classList.toggle('d-none', theme !== 'dark');
        if (moon) moon.classList.toggle('d-none', theme !== 'light');
    });
}

document.addEventListener('DOMContentLoaded', () => {
    syncIcons(currentTheme());
    document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            setTheme(currentTheme() === 'dark' ? 'light' : 'dark');
        });
    });
});
