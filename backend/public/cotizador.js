const cotizador = document.querySelector('[data-cotizador]');

if (cotizador) {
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

        lineas.replaceChildren();
        for (const opcion of seleccion) {
            const fila = document.createElement('li');
            const nombre = document.createElement('span');
            const precio = document.createElement('strong');
            nombre.textContent = opcion.dataset.nombre;
            precio.textContent = moneda(Number(opcion.dataset.centavos));
            fila.append(nombre, precio);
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

    cotizador.addEventListener('change', (evento) => {
        if (!opciones.includes(evento.target)) return;
        if (opciones.filter((opcion) => opcion.checked).length > 10) {
            evento.target.checked = false;
            aviso.textContent = 'Puedes incluir hasta 10 servicios en una cotización.';
        } else {
            aviso.textContent = '';
        }
        actualizar();
    });

    cotizador.querySelector('[data-cotizacion-limpiar]').addEventListener('click', (evento) => {
        evento.preventDefault();
        for (const opcion of opciones) opcion.checked = false;
        aviso.textContent = 'Cotización restablecida.';
        actualizar();
        opciones[0]?.focus();
    });

    cotizador.querySelector('[data-cotizacion-calcular]').hidden = true;
    actualizar();
}
