const formulario = document.querySelector('[data-reserva-form]');
if (formulario) {
    const contenedor = formulario.querySelector('[data-tramos]');
    const fecha = formulario.querySelector('[data-fecha]');
    const hora = formulario.querySelector('[data-hora]');
    const estado = formulario.querySelector('[data-estado]');
    const consultar = formulario.querySelector('[data-consultar]');
    let consulta = 0;

    function sincronizar() {
        const filas = [...contenedor.querySelectorAll('[data-tramo]')];
        filas.forEach((fila, indice) => {
            const [servicio = '', empleado = ''] = fila.querySelector('[data-par]').value.split(':');
            for (const [campo, valor] of [['servicio', servicio], ['empleado', empleado]]) {
                const input = fila.querySelector('[data-' + campo + ']');
                input.name = 'detalles[' + indice + '][' + campo + '_id]';
                input.value = valor;
            }
            fila.querySelector('[data-quitar]').hidden = filas.length === 1;
        });
        formulario.querySelector('[data-agregar]').disabled = filas.length >= 10;
    }

    function reiniciar() {
        consulta++;
        consultar.disabled = false;
        hora.replaceChildren(new Option('Consulta los horarios primero', ''));
        estado.textContent = '';
    }

    formulario.addEventListener('change', (evento) => {
        if (!evento.target.matches('[data-par], [data-fecha], [name="cliente_id"]')) return;
        sincronizar();
        reiniciar();
    });
    formulario.querySelector('[data-agregar]').addEventListener('click', () => {
        const tramo = formulario.querySelector('[data-tramo-nuevo]').content.cloneNode(true);
        const selector = tramo.querySelector('[data-par]');
        contenedor.append(tramo);
        sincronizar();
        reiniciar();
        selector.focus();
    });
    contenedor.addEventListener('click', (evento) => {
        if (!evento.target.matches('[data-quitar]')) return;
        evento.target.closest('[data-tramo]').remove();
        sincronizar();
        reiniciar();
        contenedor.querySelector('[data-par]').focus();
    });
    consultar.addEventListener('click', async () => {
        if (![fecha, ...contenedor.querySelectorAll('[data-par]')].every((campo) => campo.reportValidity())) return;
        reiniciar();
        const actual = consulta;
        const parametros = new URLSearchParams({inicio: fecha.value + 'T00:00'});
        if (formulario.dataset.cita) parametros.set('cita_id', formulario.dataset.cita);
        const cliente = formulario.elements.namedItem('cliente_id');
        if (cliente?.value) parametros.set('cliente_id', cliente.value);
        for (const campo of contenedor.querySelectorAll('input')) parametros.set(campo.name, campo.value);
        consultar.disabled = true;
        estado.textContent = 'Consultando horarios…';
        try {
            const respuesta = await fetch(formulario.dataset.disponibilidad + '?' + parametros, {
                headers: {Accept: 'application/json'}
            });
            if (!respuesta.ok) throw new Error('Consulta fallida');
            const {data} = await respuesta.json();
            if (actual !== consulta) return;
            for (const valor of data) hora.add(new Option(valor.slice(11), valor, false, valor === hora.dataset.previa));
            estado.textContent = data.length ? 'Selecciona una hora disponible.' : 'No hay horarios para esta selección. Prueba otra fecha o profesional.';
        } catch {
            if (actual === consulta) estado.textContent = 'No se pudieron consultar los horarios. Intenta otra vez.';
        } finally {
            if (actual === consulta) consultar.disabled = false;
        }
    });
    sincronizar();
}
