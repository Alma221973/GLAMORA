const cotizador = document.querySelector('[data-cotizador]');

if (cotizador) {
    const categorias = cotizador.querySelectorAll('[data-grupo]');
    const grupos = cotizador.querySelectorAll('.cotizar-grupos > section');
    categorias.forEach(boton => boton.addEventListener('click', () => {
        categorias.forEach(item => item.setAttribute('aria-pressed', String(item === boton)));
        grupos.forEach(grupo => {
            grupo.hidden = !!boton.dataset.grupo && grupo.querySelector('h3').id !== boton.dataset.grupo;
        });
    }));

    const opciones = [...cotizador.querySelectorAll('input[type="checkbox"]')];
    const lineas = cotizador.querySelector('[data-cotizacion-lineas]');
    const aviso = cotizador.querySelector('[data-cotizacion-aviso]');
    const reservar = cotizador.querySelector('[data-cotizacion-reservar]');
    const totalMovil = cotizador.querySelector('[data-cotizacion-total-movil]');
    const formato = new Intl.NumberFormat('es-HN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const moneda = (centavos) => 'L ' + formato.format(centavos / 100);

    function actualizar() {
        const seleccion = opciones.filter((opcion) => opcion.checked);
        let total = 0;
        let minutos = 0;

        for (const opcion of opciones) {
            opcion.closest('label').querySelector('[data-accion]').textContent = opcion.checked ? 'Quitar' : 'Agregar';
        }
        lineas.replaceChildren();
        for (const opcion of seleccion) {
            const fila = document.createElement('li');
            const nombre = document.createElement('span');
            const precio = document.createElement('strong');
            nombre.textContent = opcion.dataset.nombre;
            precio.textContent = moneda(Number(opcion.dataset.centavos));
            const quitar = document.createElement('button');
            quitar.type = 'button';
            quitar.textContent = '×';
            quitar.setAttribute('aria-label', 'Quitar ' + opcion.dataset.nombre);
            quitar.addEventListener('click', () => opcion.click());
            fila.append(nombre, precio, quitar);
            lineas.append(fila);
            total += Number(opcion.dataset.centavos);
            minutos += Number(opcion.dataset.minutos);
        }

        if (!seleccion.length) {
            const vacio = document.createElement('li');
            vacio.textContent = 'Selecciona un servicio para comenzar.';
            lineas.append(vacio);
        }

        cotizador.querySelector('[data-cotizacion-conteo]').textContent = seleccion.length + ' de 10 seleccionados';
        cotizador.querySelector('[data-cotizacion-total]').textContent = moneda(total);
        totalMovil.textContent = moneda(total);
        cotizador.querySelector('[data-cotizacion-duracion]').textContent = minutos + ' min';
        if (reservar) reservar.disabled = seleccion.length === 0;
    }

    let guardado = Promise.resolve();
    function guardar() {
        actualizar();
        cotizador.setAttribute('aria-busy', 'true');
        const datos = new FormData(cotizador);
        guardado = guardado.then(async () => {
            const respuesta = await fetch(cotizador.action, {
                method: 'POST', body: datos, keepalive: true,
                headers: {'X-CSRF-TOKEN': cotizador.dataset.csrf, Accept: 'application/json'}
            });
            if (!respuesta.ok) throw Error();
        }).catch(() => aviso.textContent = 'No se pudo guardar tu selección. Actualiza la página e inténtalo de nuevo.');
        const actual = guardado;
        actual.then(() => {
            if (actual === guardado) cotizador.removeAttribute('aria-busy');
        });
    }

    // Esperar la última selección antes de navegar desde el menú.
    document.addEventListener('click', async evento => {
        const enlace = evento.target.closest('a[href]');
        if (!enlace || evento.defaultPrevented || !cotizador.hasAttribute('aria-busy') ||
            evento.ctrlKey || evento.metaKey || enlace.origin !== location.origin || enlace.hash) return;
        evento.preventDefault();
        await guardado;
        location.assign(enlace.href);
    });

    cotizador.addEventListener('change', (evento) => {
        if (!opciones.includes(evento.target)) return;
        if (opciones.filter((opcion) => opcion.checked).length > 10) {
            evento.target.checked = false;
            aviso.textContent = 'Puedes incluir hasta 10 servicios en una cotización.';
        } else {
            aviso.textContent = '';
        }
        guardar();
    });

    cotizador.querySelector('[data-cotizacion-limpiar]').addEventListener('click', (evento) => {
        evento.preventDefault();
        for (const opcion of opciones) opcion.checked = false;
        aviso.textContent = 'Cotización restablecida.';
        guardar();
        opciones[0]?.focus();
    });

    cotizador.querySelector('[data-cotizacion-calcular]').hidden = true;
    actualizar();
}
