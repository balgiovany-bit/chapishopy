import { iniciarInterfazComun, iniciarMunicipiosPorDepartamento } from '../comun/interfaz.js';
import { iniciarEditorLogo } from '../comun/editor-logo.js';

/**
 * Cuenta regresiva de la sesión de soporte: [data-impersonacion-expira="ISO-8601"].
 * Al llegar a cero recarga la página; el servidor es quien la cierra.
 */
function iniciarCuentaRegresiva() {
    const reloj = document.querySelector('[data-impersonacion-expira]');
    if (!reloj) {
        return;
    }

    const expira = Date.parse(reloj.dataset.impersonacionExpira);
    if (Number.isNaN(expira)) {
        return;
    }

    const pintar = () => {
        const restante = Math.max(0, Math.floor((expira - Date.now()) / 1000));
        const minutos = String(Math.floor(restante / 60)).padStart(2, '0');
        const segundos = String(restante % 60).padStart(2, '0');
        reloj.textContent = `${minutos}:${segundos}`;

        if (restante === 0) {
            window.clearInterval(intervalo);
            window.location.reload();
        }
    };

    const intervalo = window.setInterval(pintar, 1000);
    pintar();
}

/** Los filtros de un listado (categoría, estado) se aplican al elegir, sin buscar el botón. */
function iniciarEnvioAlCambiar() {
    document.querySelectorAll('[data-enviar-al-cambiar]').forEach((campo) => {
        campo.addEventListener('change', () => campo.form?.requestSubmit());
    });
}

iniciarInterfazComun();
iniciarCuentaRegresiva();
iniciarEnvioAlCambiar();
iniciarMunicipiosPorDepartamento();
iniciarEditorLogo();
