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

iniciarInterfazComun();
iniciarSlugAutomatico();
iniciarContadores();
