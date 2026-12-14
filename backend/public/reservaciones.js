const formulario = document.querySelector('[data-reserva-form]');
if (formulario) {
    const contenedor = formulario.querySelector('[data-tramos]');
    const fecha = formulario.querySelector('[data-fecha]');
    const hora = formulario.querySelector('[data-hora]');
    const estado = formulario.querySelector('[data-estado]');
    const consultar = formulario.querySelector('[data-consultar]');
    let consulta = 0;
    const reloj = minutos => String(Math.floor(minutos / 60)).padStart(2, '0') + ':' + String(minutos % 60).padStart(2, '0');

    const estimado = formulario.querySelector('[data-estimado]');
    const confirmar = formulario.querySelector('[data-confirmar]');
    const horarios = formulario.querySelector('[data-horas]');
    const cuando = formulario.querySelector('[data-cuando]');
    const desglose = formulario.querySelector('[data-desglose]');
    function profesionales(fila) {
        const servicio = fila.querySelector('[data-elegir]');
        const selector = fila.querySelector('[data-par]');
        const anterior = selector.value;
        selector.dataset.inicial = servicio.value;
        const opciones = formulario.querySelector('[data-tramo-nuevo]').content.querySelector('[data-par]').options;
        const compatibles = [...opciones].filter(o => o.value.startsWith(servicio.value + ':'));
        selector.replaceChildren(new Option('Elige profesional', ''), ...compatibles.map(o => o.cloneNode(true)));
        selector.disabled = !servicio.value;
        fila.querySelector('[data-etiqueta]').textContent = servicio.value ? 'Profesional para ' + servicio.selectedOptions[0].text : 'Profesional';
        if (compatibles.length === 1) selector.selectedIndex = 1;
        else if (compatibles.some(o => o.value === anterior)) selector.value = anterior;
    }
    if (estimado) contenedor.querySelectorAll('[data-tramo]').forEach(profesionales);
    const dialogo = document.querySelector('.cita-selector');
    const clienteElegido = formulario.elements.namedItem('cliente_id');
    if (clienteElegido) {
        presentar(clienteElegido);
        clienteElegido.onchange = () => presentar(clienteElegido);
    }
    function elegir(select) {
        const panel = dialogo.querySelector('[data-alternativas]');
        const buscar = dialogo.querySelector('input');
        const esCliente = select.name === 'cliente_id';
        dialogo.querySelector('h2').textContent = esCliente ? 'Buscar cliente' : select.matches('[data-elegir]') ? 'Elige un servicio' : 'Elige un profesional';
        dialogo.querySelector('button').onclick = () => dialogo.close();
        const opciones = [...select.options].filter(o => o.value && !o.disabled);
        dialogo.querySelector('h2').textContent += ' (' + opciones.length + ')';
        buscar.value = '';
        buscar.hidden = !esCliente && opciones.length < 6;
        buscar.placeholder = esCliente ? 'Código, nombre o teléfono' : 'Buscar por nombre';
        buscar.oninput = () => {
            panel.replaceChildren();
            let grupo = '';
            for (const o of opciones) {
                const categoria = o.closest('optgroup')?.label || '';
                if (esCliente ? !selectorCliente.coincide(o, buscar.value)
                    : !(categoria + ' ' + o.text).toLowerCase().includes(buscar.value.trim().toLowerCase())) continue;
                if (categoria !== grupo) {
                    grupo = categoria;
                    const titulo = document.createElement('h3');
                    titulo.textContent = grupo;
                    panel.append(titulo);
                }
                const boton = document.createElement('button');
                boton.type = 'button';
                if (esCliente) selectorCliente.presentar(boton, o);
                else boton.textContent = o.text;
                if (o.dataset.info) {
                    const info = document.createElement('small');
                    info.textContent = o.dataset.info;
                    boton.append(info);
                }
                boton.setAttribute('aria-pressed', String(o.selected));
                boton.onclick = () => {
                    dialogo.close();
                    if (o.selected) return;
                    select.value = o.value;
                    select.dispatchEvent(new Event('change', {bubbles:true}));
                };
                panel.append(boton);
            }
            if (!panel.children.length) panel.textContent = 'No hay coincidencias.';
        };
        buscar.oninput();
        dialogo.showModal();
        (buscar.hidden ? panel.querySelector('[aria-pressed=true], button') : buscar)?.focus();
    }

    function presentar(select) {
        if (!dialogo?.showModal) return;
        const campo = select.closest('label');
        let boton = campo.querySelector('button');
        if (!boton) {
            boton = document.createElement('button');
            boton.type = 'button';
            boton.className = 'control cita-elegir';
            boton.setAttribute('aria-haspopup', 'dialog');
            boton.onclick = () => elegir(select);
            select.hidden = true;
            select.before(boton);
        }
        boton.disabled = select.disabled;
        boton.textContent = select.selectedOptions[0]?.text || 'Seleccionar';
        boton.setAttribute('aria-label', (select.name === 'cliente_id' ? 'Cliente: ' : select.matches('[data-elegir]') ? 'Servicio: ' : 'Profesional: ') + boton.textContent);
    }

    let guardado = Promise.resolve();
    function sincronizar(guardar = false) {
        let centavos = 0;
        let minutos = 0;
        const ids = [];
        desglose?.replaceChildren();
        const filas = [...contenedor.querySelectorAll('[data-tramo]')];
        filas.forEach((fila, indice) => {
            if (estimado) fila.querySelectorAll('select').forEach(presentar);
            const [servicio = '', empleado = ''] = fila.querySelector('[data-par]').value.split(':');
            if (estimado) {
                const select = fila.querySelector('[data-par]');
                const id = servicio || select.dataset.inicial;
                select.setCustomValidity(id && ids.includes(id) ? 'Ya seleccionaste este servicio.' : '');
                const opcion = [...select.options].find(o => o.value.startsWith(id + ':'));
                if (opcion) {
                    centavos += Number(opcion.dataset.centavos);
                    minutos += Number(opcion.dataset.minutos);
                    ids.push(id);
                    const linea = document.createElement('p');
                    linea.textContent = fila.querySelector('[data-elegir]').selectedOptions[0].text + ' · ' + opcion.dataset.minutos + ' min · L ' + (Number(opcion.dataset.centavos) / 100).toFixed(2);
                    desglose.append(linea);
                }
            }
            for (const [campo, valor] of [['servicio', servicio], ['empleado', empleado]]) {
                const input = fila.querySelector('[data-' + campo + ']');
                input.name = 'detalles[' + indice + '][' + campo + '_id]';
                input.value = valor;
            }
            fila.querySelector('[data-quitar]').hidden = filas.length === 1;
        });
        if (estimado) {
            estimado.dataset.minutos = minutos;
            estimado.textContent = 'Total estimado · L ' + (centavos / 100).toFixed(2) + ' · ' + minutos + ' min';
            for (const opcion of contenedor.querySelectorAll('[data-elegir] option')) {
                opcion.disabled = !opcion.selected && ids.includes(opcion.value);
            }
            formulario.querySelector('[data-agregar]').disabled = filas.length >= Math.min(10, filas[0].querySelector('[data-elegir]').options.length - 1);
            if (formulario.dataset.cita || !estimado.dataset.url) return;
            const url = new URL(estimado.dataset.url);
            ids.forEach(id => url.searchParams.append('servicios[]', id));
            document.querySelector('[data-editar-cotizacion]').href = url;
            if (guardar && new Set(ids).size === ids.length) {
                guardado = guardado.then(async () => {
                    const respuesta = await fetch(estimado.dataset.url, {
                        method: 'POST', keepalive: true, body: JSON.stringify({servicios: ids}),
                        headers: {'Content-Type':'application/json', Accept:'application/json', 'X-CSRF-TOKEN': formulario.elements._token.value}
                    });
                    if (!respuesta.ok) throw Error();
                }).catch(() => estado.textContent = 'Revisa tu selección. Cada servicio puede incluirse una sola vez.');
            }
        }
        if (!estimado) formulario.querySelector('[data-agregar]').disabled = filas.length >= 10;
    }

    function reiniciar() {
        consulta++;
        consultar.disabled = false;
        if (estimado) {
            hora.value = '';
            confirmar.disabled = true;
            consultar.hidden = true;
            horarios.replaceChildren();
            cuando.textContent = 'Selecciona fecha y hora';
            estado.textContent = 'Elige servicio, profesional y fecha para ver las horas disponibles.';
            return;
        }
        hora.dataset.previa = '';
        hora.replaceChildren(new Option('Consulta los horarios primero', ''));
        estado.textContent = '';
    }

    formulario.addEventListener('change', (evento) => {
        if (evento.target.matches('[data-elegir]')) profesionales(evento.target.closest('[data-tramo]'));
        if (!evento.target.matches('[data-elegir], [data-par], [data-fecha], [name="cliente_id"]')) return;
        sincronizar(evento.target.matches('[data-elegir]'));
        reiniciar();
        if (estimado && fecha.value && [...contenedor.querySelectorAll('[data-par]')].every(c => c.value)) consultar.click();
    });
    formulario.querySelector('[data-agregar]').addEventListener('click', () => {
        const tramo = formulario.querySelector('[data-tramo-nuevo]').content.cloneNode(true);
        if (estimado) profesionales(tramo.querySelector('[data-tramo]'));
        const selector = tramo.querySelector(estimado ? '[data-elegir]' : '[data-par]');
        contenedor.append(tramo);
        sincronizar();
        reiniciar();
        (selector.parentElement.querySelector('button') || selector).focus();
    });
    contenedor.addEventListener('click', (evento) => {
        if (!evento.target.matches('[data-quitar]')) return;
        evento.target.closest('[data-tramo]').remove();
        sincronizar(true);
        reiniciar();
        if (estimado && fecha.value && [...contenedor.querySelectorAll('[data-par]')].every(c => c.value)) consultar.click();
        contenedor.querySelector('.cita-elegir, [data-par]').focus();
    });
    consultar.addEventListener('click', async () => {
        if (![fecha, ...contenedor.querySelectorAll('[data-par]')].every((campo) => campo.reportValidity())) return;
        reiniciar();
        if (estimado) {
            const dia = new Date(fecha.value + 'T12:00:00').getDay() || 7;
            if (!fecha.dataset.dias.split(',').includes(String(dia))) {
                estado.textContent = 'Ese día el salón está cerrado. Elige otra fecha.';
                return;
            }
        }
        const actual = consulta;
        const parametros = new URLSearchParams({inicio: fecha.value + 'T00:00'});
        if (formulario.dataset.cita) parametros.set('cita_id', formulario.dataset.cita);
        const cliente = formulario.elements.namedItem('cliente_id');
        if (cliente && !cliente.value) {
            estado.textContent = 'Elige un cliente para consultar la disponibilidad.';
            return;
        }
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
            if (estimado) {
                const bloques = new Map();
                for (const valor of data) {
                    const inicio = Number(valor.slice(11, 13)) < 12 ? 'Mañana' : 'Tarde';
                    if (!bloques.has(inicio)) {
                        const bloque = document.createElement('details');
                        bloque.name = 'horas-cita';
                        bloque.open = bloques.size === 0;
                        const titulo = document.createElement('summary');
                        titulo.textContent = inicio;
                        const opciones = document.createElement('div');
                        bloque.append(titulo, opciones);
                        horarios.append(bloque);
                        bloques.set(inicio, opciones);
                    }
                    const boton = document.createElement('button');
                    boton.type = 'button';
                    boton.textContent = valor.slice(11);
                    boton.setAttribute('aria-pressed', 'false');
                    boton.onclick = () => {
                        horarios.querySelector('button[aria-pressed=true]')?.setAttribute('aria-pressed', 'false');
                        boton.setAttribute('aria-pressed', 'true');
                        horarios.querySelectorAll('details').forEach(d => d.classList.toggle('elegido', d.contains(boton)));
                        hora.value = valor;
                        const [h, m] = boton.textContent.split(':').map(Number);
                        const fin = reloj(h * 60 + m + Number(estimado.dataset.minutos));
                        cuando.textContent = fecha.value.split('-').reverse().join('/') + ' · ' + boton.textContent + ' a ' + fin;
                        estado.textContent = 'Tu cita comienza a las ' + boton.textContent + ' y termina a las ' + fin + '.';
                        confirmar.disabled = false;
                    };
                    bloques.get(inicio).append(boton);
                }
            } else for (const valor of data) hora.add(new Option(valor.slice(11), valor, false, valor === hora.dataset.previa));
            estado.textContent = data.length ? 'Solo se muestran horas disponibles para tu selección.' : 'No hay horarios para esta selección. Prueba otra fecha o profesional.';
        } catch {
            if (actual === consulta && estimado) consultar.hidden = false;
            if (actual === consulta) estado.textContent = 'No se pudieron consultar los horarios. Intenta otra vez.';
        } finally {
            if (actual === consulta) consultar.disabled = false;
        }
    });
    formulario.addEventListener('submit', async evento => {
        if (!estimado) return;
        evento.preventDefault();
        await guardado;
        if (hora.value && !confirmar.disabled && formulario.reportValidity()) {
            confirmar.disabled = true;
            formulario.submit();
        }
    });
    sincronizar();
    if (estimado) {
        reiniciar();
        if (fecha.value && [...contenedor.querySelectorAll('[data-par]')].every(c => c.value)) consultar.click();
    }
}
