import { iniciarInterfazComun, iniciarSlugAutomatico } from '../comun/interfaz.js';

/** Contador de caracteres para el motivo de impersonación: [data-contador="id-del-textarea"]. */
function iniciarContadores() {
    document.querySelectorAll('[data-contador]').forEach((contador) => {
        const campo = document.getElementById(contador.dataset.contador);
        if (!campo) {
            return;
        }
        const maximo = Number(campo.getAttribute('maxlength')) || 0;
        const pintar = () => {
            contador.textContent = maximo ? `${campo.value.length} / ${maximo}` : String(campo.value.length);
        };
        campo.addEventListener('input', pintar);
        pintar();
    });
}

/** Un selector que envía su formulario al cambiar (el mes del balance). */
function iniciarEnvioAlCambiar() {
    document.querySelectorAll('[data-enviar-al-cambiar]').forEach((campo) => {
        campo.addEventListener('change', () => campo.form?.requestSubmit());
    });
}

/**
 * Tooltip de las gráficas: cada [data-punto] trae su título y sus líneas; se
 * pintan con textContent. Aparece con el cursor y con el foco del teclado.
 */
function iniciarGraficas() {
    document.querySelectorAll('[data-grafica]').forEach((grafica) => {
        const globo = grafica.querySelector('[data-tooltip]');
        if (!globo) {
            return;
        }

        const mostrar = (punto) => {
            globo.replaceChildren();
            const titulo = document.createElement('p');
            titulo.className = 'font-semibold text-stone-900';
            titulo.textContent = punto.dataset.titulo ?? '';
            globo.append(titulo);
            JSON.parse(punto.dataset.lineas ?? '[]').forEach((texto) => {
                const linea = document.createElement('p');
                linea.className = 'mt-0.5 tabular-nums';
                linea.textContent = texto;
                globo.append(linea);
            });
            globo.hidden = false;

            const marco = grafica.getBoundingClientRect();
            const caja = punto.getBoundingClientRect();
            const izquierda = Math.min(Math.max(caja.left - marco.left + caja.width / 2 - globo.offsetWidth / 2, 0), marco.width - globo.offsetWidth);
            globo.style.left = `${izquierda}px`;
            globo.style.top = `${Math.max(caja.top - marco.top - 8, 0)}px`;
        };
        const ocultar = () => {
            globo.hidden = true;
        };

        grafica.querySelectorAll('[data-punto]').forEach((punto) => {
            punto.addEventListener('pointerenter', () => mostrar(punto));
            punto.addEventListener('focus', () => mostrar(punto));
            punto.addEventListener('pointerleave', ocultar);
            punto.addEventListener('blur', ocultar);
        });
    });
}

iniciarInterfazComun();
iniciarSlugAutomatico();
iniciarContadores();
iniciarEnvioAlCambiar();
iniciarGraficas();
