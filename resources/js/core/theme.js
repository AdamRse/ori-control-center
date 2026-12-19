// Theme: light / dark / system (default). Persisted in localStorage; mirrors the inline anti-flash script.
const KEY = 'occ-theme';
const MODES = ['light', 'dark', 'system'];
const media = window.matchMedia('(prefers-color-scheme: dark)');

export function getTheme() {
    try {
        const mode = localStorage.getItem(KEY);
        return MODES.includes(mode) ? mode : 'system';
    } catch {
        return 'system';
    }
}

export function applyTheme(mode = getTheme()) {
    const dark = mode === 'dark' || (mode === 'system' && media.matches);
    document.documentElement.classList.toggle('dark', dark);
}

function notify(mode) {
    document.dispatchEvent(new CustomEvent('theme:change', { detail: mode }));
}

export function setTheme(mode) {
    if (!MODES.includes(mode)) return;

    try {
        mode === 'system' ? localStorage.removeItem(KEY) : localStorage.setItem(KEY, mode);
    } catch {
        // Storage unavailable (private mode): theme applies to this page only.
    }

    applyTheme(mode);
    notify(mode);
}

// Follows OS changes in system mode and theme changes made in other tabs.
export function watchTheme() {
    media.addEventListener('change', () => applyTheme());
    window.addEventListener('storage', (event) => {
        if (event.key !== KEY && event.key !== null) return;
        applyTheme();
        notify(getTheme());
    });
}
