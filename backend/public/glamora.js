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
    const lateral = menu.id === 'gestion';
    const mostrar = (abierto, animar = false) => {
        if (lateral) {
            menu.hidden = false;
            menu.inert = !abierto;
            menu.classList.toggle('plegado', !abierto);
            menu.parentElement.classList.toggle('animar-menu', animar);
            boton.setAttribute('aria-label', abierto ? 'Ocultar menú' : 'Mostrar menú');
        } else {
            menu.hidden = !abierto;
        }
        boton.setAttribute('aria-expanded', String(abierto));
    };
    const adaptar = () => {
        boton.hidden = !lateral && !estrecho.matches;
        let plegado = false;
        if (lateral) {
            try { plegado = localStorage.getItem('glamora-menu') === 'cerrado'; } catch {}
        }
        mostrar(!estrecho.matches && !plegado);
    };
    if (lateral) {
        document.addEventListener('click', evento => {
            if (estrecho.matches && !menu.contains(evento.target) && !boton.contains(evento.target)) mostrar(false, true);
        });
        menu.addEventListener('focusout', evento => {
            if (estrecho.matches && evento.relatedTarget && !menu.contains(evento.relatedTarget) && !boton.contains(evento.relatedTarget)) mostrar(false, true);
        });
    }
    adaptar();
    estrecho.addEventListener('change', adaptar);
    boton.addEventListener('click', () => {
        mostrar(lateral ? menu.inert : menu.hidden, true);
        if (lateral && !estrecho.matches) {
            try { localStorage.setItem('glamora-menu', menu.inert ? 'cerrado' : 'abierto'); } catch {}
        }
    });
    menu.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape' && (estrecho.matches || lateral)) {
            mostrar(false, true);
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

for (const form of document.querySelectorAll('[data-inventario]')) {
    const {tipo, cantidad, motivo} = form.elements;
    const validar = () => {
        const ajuste = tipo.value === 'ajuste';
        motivo.required = ajuste;
        cantidad.min = ajuste ? '-1000000' : '1';
        cantidad.setCustomValidity(cantidad.valueAsNumber === 0 ? 'Indica una cantidad distinta de cero.' : '');
    };
    form.addEventListener('input', validar);
    validar();
}

// Mantener los valores de botones con nombre al enviar el formulario.
for (const form of document.querySelectorAll('.admin-content form[method="post" i]:not([data-reserva-form])')) {
    form.addEventListener('submit', evento => {
        if (evento.defaultPrevented) return;
        if (form.getAttribute('aria-busy') === 'true') evento.preventDefault();
        else form.setAttribute('aria-busy', 'true');
    });
}
window.addEventListener('pageshow', () => {
    document.querySelectorAll('.admin-content form[aria-busy]').forEach(form => form.removeAttribute('aria-busy'));
});

// Selector de clientes compartido por agenda y caja.
const selectorCliente = {
    coincide(opcion, texto) {
        const normalizar = valor => valor.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase().trim();
        const numero = texto.replace(/\D/g, '');
        return normalizar(opcion.text).includes(normalizar(texto))
            || (numero && /^[+\d\s()-]+$/.test(texto) && (opcion.dataset.telefono || '').replace(/\D/g, '').includes(numero));
    },
    presentar(boton, opcion) {
        if (!opcion.dataset.codigo) {
            boton.textContent = opcion.text;
            return;
        }
        boton.classList.add('persona-opcion');
        for (const campo of ['codigo', 'nombre', 'telefono']) {
            if (!opcion.dataset[campo]) continue;
            const parte = document.createElement('span');
            parte.className = 'persona-' + campo;
            if (campo === 'codigo' && opcion.dataset.foto) {
                const foto = document.createElement('img');
                foto.src = opcion.dataset.foto;
                foto.alt = '';
                foto.loading = 'lazy';
                foto.className = 'persona-foto';
                parte.append(foto);
            }
            parte.append(document.createTextNode(opcion.dataset[campo]));
            boton.append(parte);
        }
    }
};
