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

for (const boton of document.querySelectorAll('[data-menu-toggle]')) {
    const menu = document.getElementById(boton.dataset.menuToggle);
    if (!menu) continue;
    const estrecho = matchMedia('(max-width: 47.99rem)');
    const mostrar = (abierto) => {
        menu.hidden = !abierto;
        boton.setAttribute('aria-expanded', String(abierto));
    };
    const adaptar = () => {
        boton.hidden = !estrecho.matches;
        mostrar(!estrecho.matches);
    };
    adaptar();
    estrecho.addEventListener('change', adaptar);
    boton.addEventListener('click', () => mostrar(menu.hidden));
    menu.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape' && estrecho.matches) {
            mostrar(false);
            boton.focus();
        }
    });
}

for (const boton of document.querySelectorAll('[data-password]')) {
    const campo = document.getElementById(boton.dataset.password);
    if (!campo) continue;
    boton.hidden = false;
    boton.addEventListener('click', () => {
        const mostrar = campo.type === 'password';
        campo.type = mostrar ? 'text' : 'password';
        boton.textContent = mostrar ? 'Ocultar' : 'Mostrar';
    });
}
