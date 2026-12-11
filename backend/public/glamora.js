const toggle = document.querySelector('[data-theme-toggle]');
const root = document.documentElement;
const systemTheme = matchMedia('(prefers-color-scheme: dark)');

if (toggle) {
    const isDark = () => root.dataset.theme ? root.dataset.theme === 'dark' : systemTheme.matches;
    const updateButton = () => toggle.setAttribute('aria-pressed', String(isDark()));

    updateButton();
    toggle.hidden = false;
    systemTheme.addEventListener('change', updateButton);
    toggle.addEventListener('click', () => {
        root.dataset.theme = isDark() ? 'light' : 'dark';
        try {
            localStorage.setItem('glamora-theme', root.dataset.theme);
        } catch {
            // El tema elegido sigue activo en esta página.
        }
        updateButton();
    });
}
