const STORAGE_KEY = 'ak_theme';

/**
 * Resolve the active theme from the root dataset or persisted storage.
 */
function getActiveTheme() {
    if (document.documentElement.dataset.theme === 'dark') {
        return 'dark';
    }
    if (document.documentElement.dataset.theme === 'light') {
        return 'light';
    }
    try {
        return window.localStorage.getItem(STORAGE_KEY) === 'dark' ? 'dark' : 'light';
    } catch {
        return 'light';
    }
}

/**
 * Sync all theme toggle buttons in the current document with the active theme.
 */
function syncThemeToggles(theme) {
    const isDark = theme === 'dark';
    document.querySelectorAll('[data-ak-theme-toggle]').forEach((button) => {
        button.setAttribute('aria-pressed', isDark ? 'true' : 'false');
        const nextLabel = isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap';
        button.setAttribute('aria-label', nextLabel);
        button.setAttribute('title', isDark ? 'Mode terang' : 'Mode gelap');

        const darkIcon = button.querySelector('[data-ak-theme-icon-dark]');
        const lightIcon = button.querySelector('[data-ak-theme-icon-light]');
        const textLabel = button.querySelector('[data-ak-theme-label]');

        if (darkIcon) {
            darkIcon.classList.toggle('hidden', isDark);
        }
        if (lightIcon) {
            lightIcon.classList.toggle('hidden', !isDark);
        }
        if (textLabel) {
            textLabel.textContent = isDark ? 'Mode Terang' : 'Mode Gelap';
        }
    });
}

/**
 * Apply and persist the selected theme across navigations and tabs.
 */
function applyTheme(theme) {
    const normalized = theme === 'dark' ? 'dark' : 'light';
    document.documentElement.dataset.theme = normalized;
    try {
        window.localStorage.setItem(STORAGE_KEY, normalized);
    } catch {
        // Ignore storage errors in restricted browsing contexts.
    }
    syncThemeToggles(normalized);
}

if (!window.__akThemeInitialized) {
    window.__akThemeInitialized = true;

    const initialTheme = getActiveTheme();
    document.documentElement.dataset.theme = initialTheme;
    syncThemeToggles(initialTheme);

    document.addEventListener('click', (event) => {
        const toggle = event.target.closest('[data-ak-theme-toggle]');
        if (!toggle) {
            return;
        }
        const nextTheme = getActiveTheme() === 'dark' ? 'light' : 'dark';
        applyTheme(nextTheme);
    });

    window.addEventListener('storage', (event) => {
        if (event.key === STORAGE_KEY) {
            const nextTheme = event.newValue === 'dark' ? 'dark' : 'light';
            document.documentElement.dataset.theme = nextTheme;
            syncThemeToggles(nextTheme);
        }
    });

    window.addEventListener('ak:navigated', () => {
        syncThemeToggles(getActiveTheme());
    });
}
