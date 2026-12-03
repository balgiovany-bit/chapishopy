import { iniciarInterfazComun, iniciarSlugAutomatico } from '../comun/interfaz.js';

/**
 * Campo de código de verificación: solo dígitos y envío automático al
 * completar los seis. Si el usuario escribe letras, asume que usa un código de
 * recuperación y deja de filtrar.
 */
function iniciarCampoCodigo() {
    const campo = document.querySelector('[data-codigo-verificacion]');
    if (!campo) {
        return;
    }

    campo.addEventListener('input', () => {
        const valor = campo.value.trim();
        if (/^\d{0,6}$/.test(valor.replace(/\s/g, ''))) {
            campo.value = valor.replace(/\D/g, '').slice(0, 6);
            if (campo.value.length === 6 && campo.form && campo.dataset.envioAutomatico === 'si') {
                campo.form.requestSubmit();
            }
        }
    });
}

/**
 * Registro de tienda por pasos ([data-registro-pasos]): muestra un paso a la
 * vez con su línea de progreso y no deja avanzar con un campo inválido. Es
 * comodidad: el servidor valida todo al crear la tienda. Si el servidor
 * devolvió errores, abre el primer paso que los tiene.
 */
function iniciarRegistroPorPasos() {
    const formulario = document.querySelector('form[data-registro-pasos]');
    if (!formulario) {
        return;
    }

    const pasos = [...formulario.querySelectorAll('[data-paso]')];
    const marcas = [...formulario.querySelectorAll('[data-progreso-paso]')];
    const texto = formulario.querySelector('[data-progreso-texto]');
    const atras = formulario.querySelector('[data-paso-atras]');
    const siguiente = formulario.querySelector('[data-paso-siguiente]');
    const final = formulario.querySelector('[data-paso-final]');
    const ultimo = pasos.length;
    let actual = 1;

    formulario.querySelector('[data-progreso]').hidden = false;
    texto.hidden = false;

    const titulo = (numero) => pasos[numero - 1].querySelector('h2')?.textContent.trim() ?? '';

    const mostrar = (numero, enfocar = true) => {
        actual = numero;
        pasos.forEach((paso, indice) => {
            paso.hidden = indice + 1 !== numero;
        });
        marcas.forEach((marca, indice) => {
            marca.dataset.estado = indice + 1 < numero ? 'hecho' : (indice + 1 === numero ? 'actual' : 'pendiente');
            marca.toggleAttribute('aria-current', indice + 1 === numero);
        });
        texto.textContent = `Paso ${numero} de ${ultimo}: ${titulo(numero)}`;
        atras.hidden = numero === 1;
        siguiente.hidden = numero === ultimo;
        final.hidden = numero !== ultimo;
        if (enfocar) {
            pasos[numero - 1].querySelector('input:not([type=hidden]), select, textarea')?.focus();
        }
    };

    const pasoValido = (numero) => {
        const paso = pasos[numero - 1];

        // Grupos de opciones (el tipo de tienda): al menos una elegida.
        const radios = [...paso.querySelectorAll('input[type=radio][required]')];
        const aviso = paso.querySelector('[data-error-paso]');
        if (radios.length > 0 && !radios.some((radio) => radio.checked)) {
            if (aviso) {
                aviso.hidden = false;
            }
            radios[0].focus();
            return false;
        }
        if (aviso) {
            aviso.hidden = true;
        }

        const confirmacion = paso.querySelector('[name=password_confirmation]');
        if (confirmacion) {
            const clave = formulario.querySelector('[name=password]');
            confirmacion.setCustomValidity(confirmacion.value !== '' && confirmacion.value !== clave.value ? 'Las contraseñas no coinciden.' : '');
        }

        for (const campo of paso.querySelectorAll('input:not([type=radio]):not([type=hidden]), select, textarea')) {
            if (!campo.checkValidity()) {
                campo.reportValidity();
                return false;
            }
        }
        return true;
    };

    siguiente.addEventListener('click', () => {
        if (pasoValido(actual)) {
            mostrar(actual + 1);
        }
    });
    atras.addEventListener('click', () => mostrar(actual - 1));

    // Enter en un paso intermedio avanza en vez de enviar el formulario a medias.
    formulario.addEventListener('keydown', (evento) => {
        if (evento.key === 'Enter' && actual < ultimo && evento.target instanceof HTMLInputElement) {
            evento.preventDefault();
            siguiente.click();
        }
    });
    formulario.addEventListener('submit', (evento) => {
        if (actual < ultimo || !pasoValido(actual)) {
            evento.preventDefault();
        }
    });

    const conError = pasos.findIndex((paso) => paso.hasAttribute('data-paso-con-error'));
    mostrar(conError === -1 ? 1 : conError + 1, conError !== -1);
}

iniciarRegistroPorPasos();
iniciarInterfazComun();
iniciarSlugAutomatico();
iniciarCampoCodigo();
