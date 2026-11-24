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

iniciarInterfazComun();
iniciarSlugAutomatico();
iniciarCampoCodigo();
