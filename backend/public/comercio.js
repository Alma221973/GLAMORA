const pos = document.querySelector('[data-pos]');
if (pos) {
    const lineas = pos.querySelector('[data-lineas]');
    const cita = pos.querySelector('[data-cita]');
    const formato = new Intl.NumberFormat('es-HN', {minimumFractionDigits: 2});
    const centavos = (texto) => {
        const [entero, decimal = ''] = texto.split('.');
        return Number(entero) * 100 + Number(decimal.padEnd(2, '0'));
    };

    function actualizar() {
        const opcion = cita.selectedOptions[0];
        let total = Number(opcion.dataset.importe || 0);
        const ids = (opcion.dataset.servicios || '').split(',');
        const repetido = [...lineas.children].some(f => f.dataset.tipo === 'servicio' && ids.includes(f.dataset.id));
        const nota = pos.querySelector('[data-nota]');
        nota.textContent = repetido ? 'Quita el servicio repetido. Ya está incluido en la cita.' : 'Cita incluida · ' + opcion.text;
        const vacio = !lineas.children.length && !cita.value;
        pos.querySelector('[data-sin-lineas]').hidden = !vacio;
        pos.querySelector('[data-revisar]').disabled = vacio || repetido;
        for (const b of pos.querySelectorAll('[data-agregar][data-tipo="servicio"]')) {
            b.disabled = ids.includes(b.dataset.id);
            b.textContent = b.disabled ? 'Incluido en la cita' : 'Agregar';
        }
        [...lineas.children].forEach((linea, i) => {
            for (const control of linea.querySelectorAll('[data-campo]')) {
                control.name = 'items[' + i + '][' + control.dataset.campo + ']';
            }
            const importe = centavos(linea.dataset.precio) * Number(linea.querySelector('[data-campo="cantidad"]').value);
            total += importe;
            linea.querySelector('[data-subtotal]').textContent = 'L ' + formato.format(importe / 100);
        });
        pos.querySelector('[data-total]').textContent = 'L ' + formato.format(total / 100);
        pos.querySelector('[data-nota]').hidden = !cita.value;
    }

    pos.addEventListener('click', (evento) => {
        const agregar = evento.target.closest('[data-agregar]');
        if (agregar) {
            const datos = agregar.dataset;
            let linea = [...lineas.children].find((fila) => fila.dataset.tipo === datos.tipo && fila.dataset.id === datos.id);
            if (linea) {
                const cantidad = linea.querySelector('[data-campo="cantidad"]');
                cantidad.value = Math.min(Number(cantidad.value) + 1, 1000);
            } else {
                if (lineas.children.length >= 20) return;
                linea = pos.querySelector('[data-fila]').content.firstElementChild.cloneNode(true);
                Object.assign(linea.dataset, {tipo: datos.tipo, id: datos.id, precio: datos.precio});
                linea.querySelector('[data-nombre]').textContent = datos.nombre;
                linea.querySelector('[data-campo="tipo"]').value = datos.tipo;
                linea.querySelector('[data-campo="id"]').value = datos.id;
                lineas.append(linea);
            }
            actualizar();
            const lista = lineas.parentElement;
            lista.scrollTop += linea.getBoundingClientRect().bottom - lista.getBoundingClientRect().bottom;
        }
        const quitar = evento.target.closest('[data-quitar]');
        if (quitar) {
            quitar.closest('[data-linea]').remove();
            pos.querySelector('[data-persona]').focus({preventScroll:true});
            actualizar();
        }
    });
    lineas.addEventListener('input', actualizar);
    cita.addEventListener('input', actualizar);
    const limpiar = (texto) => texto.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase().trim();
    pos.querySelector('[data-buscar]').addEventListener('input', (evento) => {
        let visibles = 0;
        for (const articulo of pos.querySelectorAll('[data-articulo]')) {
            articulo.hidden = !limpiar(articulo.dataset.texto).includes(limpiar(evento.target.value));
            if (!articulo.hidden) visibles++;
        }
        pos.querySelector('[data-sin-resultados]').hidden = visibles !== 0;
    });
    const cliente = pos.elements.namedItem('cliente_id');
    const dialogo = pos.querySelector('dialog');
    const persona = pos.querySelector('[data-persona]');
    const buscador = dialogo.querySelector('input');
    const opciones = dialogo.querySelector('[data-personas]');

    function mostrarCliente() {
        persona.textContent = cliente.selectedOptions[0].text;
        const citas = [...cita.options].slice(1);
        for (const opcion of citas) {
            opcion.hidden = opcion.disabled = opcion.dataset.cliente !== cliente.value;
        }
        if (cita.selectedOptions[0]?.disabled) cita.value = '';
        pos.querySelector('[data-contenedor-cita]').hidden = !citas.some(o => !o.disabled);
        actualizar();
    }

    function buscarCliente() {
        opciones.replaceChildren();
        const texto = limpiar(buscador.value);
        for (const opcion of cliente.options) {
            if (!selectorCliente.coincide(opcion, texto)) continue;
            const boton = document.createElement('button');
            boton.type = 'button';
            selectorCliente.presentar(boton, opcion);
            boton.setAttribute('aria-pressed', String(opcion.selected));
            boton.onclick = () => {
                if (!opcion.selected) cita.value = '';
                cliente.value = opcion.value;
                mostrarCliente();
                dialogo.close();
            };
            opciones.append(boton);
        }
        dialogo.querySelector('[data-vacio]').hidden = !!opciones.childElementCount;
    }

    persona.onclick = () => {
        buscador.value = '';
        buscarCliente();
        dialogo.showModal();
    };
    dialogo.querySelector('[data-cerrar]').onclick = () => dialogo.close();
    buscador.oninput = buscarCliente;
    buscador.onkeydown = evento => {
        if (evento.key === 'Enter') {
            evento.preventDefault();
            opciones.firstElementChild?.click();
        }
    };
    mostrarCliente();
}
