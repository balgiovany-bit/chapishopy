import { iniciarInterfazComun } from '../comun/interfaz.js';

/** Encabezado que gana fondo al desplazarse: [data-encabezado-flotante]. */
function iniciarEncabezado() {
    const encabezado = document.querySelector('[data-encabezado-flotante]');
    if (!encabezado) {
        return;
    }
    const pintar = () => encabezado.classList.toggle('encabezado-desplazado', window.scrollY > 8);
    window.addEventListener('scroll', pintar, { passive: true });
    pintar();
}

/** Aparición suave de secciones al entrar en pantalla: [data-revelar]. */
function iniciarRevelado() {
    const elementos = document.querySelectorAll('[data-revelar]');
    if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    elementos.forEach((elemento) => elemento.classList.add('opacity-0', 'translate-y-3'));

    const observador = new IntersectionObserver(
        (entradas) => {
            entradas.forEach((entrada) => {
                if (entrada.isIntersecting) {
                    entrada.target.classList.remove('opacity-0', 'translate-y-3');
                    observador.unobserve(entrada.target);
                }
            });
        },
        { threshold: 0.15 },
    );

    elementos.forEach((elemento) => {
        elemento.classList.add('transition', 'duration-700', 'ease-out');
        observador.observe(elemento);
    });
}

iniciarInterfazComun();
iniciarEncabezado();
iniciarRevelado();
