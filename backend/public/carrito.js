const pedido = document.querySelector('[data-pedido]');
const avisoBolsa = document.querySelector('[data-bolsa-aviso]');
const espera = new Map();
let colaBolsa = Promise.resolve();
let pendientes = 0;
let permitido = pedido && !pedido.querySelector('button').disabled;
let temporizador;

function avisarBolsa(texto) {
    clearTimeout(temporizador);
    avisoBolsa.textContent = texto;
    temporizador = setTimeout(() => avisoBolsa.textContent = '', 4500);
}

function bloquearPedido() {
    if (pedido) pedido.querySelector('button').disabled = !permitido || pendientes > 0 || espera.size > 0;
}

function guardarBolsa(form, quitar = false) {
    clearTimeout(espera.get(form));
    espera.delete(form);
    const datos = new FormData(form);
    const input = form.elements.cantidad;
    if (quitar) datos.set('cantidad', '0');
    const boton = form.querySelector('.button-primary');
    if (boton) boton.disabled = true;
    if (quitar) form.inert = true;
    pendientes++;
    bloquearPedido();

    // Una sola escritura en curso para conservar el orden de los cambios de sesión.
    colaBolsa = colaBolsa.then(async () => {
        try {
            const respuesta = await fetch(form.action, {
                method: 'POST', body: datos, headers: {Accept: 'application/json'}
            });
            const resultado = await respuesta.json();
            if (!respuesta.ok) {
                if (input && !boton) input.value = input.defaultValue;
                form.inert = false;
                avisarBolsa(resultado.errors?.carrito?.[0] || 'No se pudo guardar. Actualiza la página para revisar la disponibilidad.');
                if (pedido) permitido = false;
                return;
            }

            document.querySelectorAll('[data-unidades]').forEach(el => el.textContent = resultado.unidades);
            if (boton) {
                form.querySelector('[data-en-bolsa]').textContent = resultado.cantidad + ' en tu carrito';
                avisarBolsa(form.dataset.nombre + ' · ' + resultado.cantidad + ' en tu carrito');
                return;
            }
            if (quitar) {
                form.closest('article').remove();
                avisarBolsa(form.dataset.nombre + ' se eliminó del carrito.');
            } else {
                input.defaultValue = resultado.cantidad;
                form.closest('article').querySelector('[data-stock]')?.remove();
            }
            if (!resultado.unidades) {
                pedido.closest('.checkout-grid').hidden = true;
                document.querySelector('[data-bolsa-vacia]').hidden = false;
                document.querySelector('[data-bolsa-vacia] a').focus();
                return;
            }
            for (const el of document.querySelectorAll('[data-subtotal]')) {
                const subtotal = resultado.subtotales[el.dataset.subtotal];
                el.textContent = subtotal ? 'L ' + subtotal : '—';
            }
            pedido.elements.clave_solicitud.value = resultado.clave;
            pedido.querySelector('[data-total]').textContent = 'L ' + resultado.total;
            permitido = resultado.disponible;
            pedido.querySelector('[data-revisar]').hidden = permitido;
        } catch {
            permitido = false;
            form.inert = false;
            avisarBolsa('No se pudo verificar el carrito. Recarga la página antes de continuar.');
        } finally {
            if (boton) boton.disabled = false;
            pendientes--;
            bloquearPedido();
        }
    });
}

for (const form of document.querySelectorAll('[data-bolsa]')) {
    const input = form.elements.cantidad;
    form.addEventListener('submit', evento => {
        evento.preventDefault();
        guardarBolsa(form, evento.submitter?.name === 'quitar');
    });
    if (!input || input.type === 'hidden') continue;
    for (const paso of form.querySelectorAll('[data-paso]')) {
        paso.addEventListener('click', () => {
            if (paso.dataset.paso === '1' && input.valueAsNumber >= Number(input.max)) {
                avisarBolsa('Has alcanzado la cantidad disponible.');
                return;
            }
            input.stepUp(Number(paso.dataset.paso));
            input.dispatchEvent(new Event('input'));
        });
    }
    input.addEventListener('input', () => {
        clearTimeout(espera.get(form));
        espera.set(form, setTimeout(() => {
            if (input.reportValidity()) guardarBolsa(form);
        }, 350));
        bloquearPedido();
    });
}

window.addEventListener('pageshow', evento => {
    if (evento.persisted) location.reload();
});
