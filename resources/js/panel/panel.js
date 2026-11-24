import { iniciarInterfazComun } from '../comun/interfaz.js';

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

/**
 * Municipios dependientes del departamento: <select data-departamento-selector="id-del-select-de-municipios">.
 * Solo filtra la lista; el servidor valida que el municipio pertenezca al departamento.
 */
function iniciarMunicipiosPorDepartamento() {
    document.querySelectorAll('[data-departamento-selector]').forEach((departamento) => {
        const municipio = document.getElementById(departamento.dataset.departamentoSelector);
        if (!municipio) {
            return;
        }

        const filtrar = () => {
            const elegido = departamento.value;
            municipio.querySelectorAll('option[data-departamento]').forEach((opcion) => {
                const visible = elegido !== '' && opcion.dataset.departamento === elegido;
                opcion.hidden = !visible;
                opcion.disabled = !visible;
            });
            const seleccionada = municipio.selectedOptions[0];
            if (seleccionada && seleccionada.disabled) {
                municipio.value = '';
            }
        };

        departamento.addEventListener('change', filtrar);
        filtrar();
    });
}

iniciarInterfazComun();
iniciarCuentaRegresiva();
iniciarMunicipiosPorDepartamento();
