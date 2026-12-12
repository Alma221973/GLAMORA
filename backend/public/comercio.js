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
        let total = 0;
        [...lineas.children].forEach((linea, i) => {
            for (const control of linea.querySelectorAll('[data-campo]')) {
                control.name = 'items[' + i + '][' + control.dataset.campo + ']';
            }
            total += centavos(linea.dataset.precio) * Number(linea.querySelector('[data-campo="cantidad"]').value);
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
        }
        const quitar = evento.target.closest('[data-quitar]');
        if (quitar) {
            quitar.closest('[data-linea]').remove();
            pos.querySelector('[data-buscar]').focus();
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
    actualizar();
}
