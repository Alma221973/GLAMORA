const formularioClientes = document.querySelector('[data-validacion-clientes]');

if (formularioClientes) {
    formularioClientes.addEventListener('invalid', (evento) => {
        const campo = evento.target;
        const error = document.getElementById(campo.id + '-error');
        if (!error) return;

        const estado = campo.validity;
        let mensaje = 'Revisa este campo.';

        if (estado.valueMissing) mensaje = campo.name === 'telefono' ? 'Escribe el teléfono del cliente.' : 'Escribe el nombre del cliente.';
        else if (estado.typeMismatch) mensaje = 'Escribe un correo electrónico válido.';
        else if (estado.patternMismatch) mensaje = campo.dataset.errorFormato || mensaje;
        else if (estado.rangeOverflow) mensaje = 'La fecha de nacimiento no puede estar en el futuro.';
        else if (estado.badInput) mensaje = 'Selecciona una fecha de nacimiento válida.';
        else if (estado.tooLong) mensaje = 'Usa como máximo ' + campo.maxLength + ' caracteres.';

        error.textContent = mensaje;
        error.hidden = false;
        campo.setAttribute('aria-invalid', 'true');
    }, true);

    formularioClientes.addEventListener('input', (evento) => {
        const campo = evento.target;
        const error = document.getElementById(campo.id + '-error');
        if (!error || !campo.validity.valid) return;

        error.textContent = '';
        error.hidden = true;
        campo.removeAttribute('aria-invalid');
    });
}
