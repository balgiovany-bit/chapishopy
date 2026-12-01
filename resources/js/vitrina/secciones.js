/**
 * Comportamiento de las secciones del editor de la tienda: aparecer al
 * desplazarse, carrusel de portadas, filas deslizables de productos, cuenta
 * regresiva y formularios que se envían al cambiar. Sin dependencias; todo
 * respeta «reducir movimiento» del sistema.
 */

const reducirMovimiento = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/** Las secciones aparecen suavemente al entrar en pantalla. */
function iniciarRevelar() {
    const elementos = document.querySelectorAll('.revelar');
    if (elementos.length === 0) {
        return;
    }
    if (!('IntersectionObserver' in window) || reducirMovimiento()) {
        elementos.forEach((elemento) => elemento.classList.add('revelado'));
        return;
    }
    const observador = new IntersectionObserver(
        (entradas) => {
            entradas.forEach((entrada) => {
                if (entrada.isIntersecting) {
                    entrada.target.classList.add('revelado');
                    observador.unobserve(entrada.target);
                }
            });
        },
        { rootMargin: '0px 0px -8% 0px', threshold: 0.08 },
    );
    elementos.forEach((elemento, indice) => {
        // Las tarjetas de una misma fila entran escalonadas.
        elemento.style.transitionDelay = `${Math.min(indice % 4, 3) * 70}ms`;
        observador.observe(elemento);
    });
}

/** Carrusel de portadas: desplazamiento nativo con imán, puntos, flechas y paso automático. */
function iniciarCarruseles() {
    document.querySelectorAll('[data-carrusel]').forEach((carrusel) => {
        const pista = carrusel.querySelector('[data-carrusel-pista]');
        const diapositivas = [...carrusel.querySelectorAll('[data-diapositiva]')];
        const puntos = [...carrusel.querySelectorAll('[data-carrusel-punto]')];
        if (!pista || diapositivas.length < 2) {
            return;
        }

        const actual = () => Math.round(pista.scrollLeft / pista.clientWidth);
        const ir = (indice) => {
            const destino = (indice + diapositivas.length) % diapositivas.length;
            pista.scrollTo({ left: destino * pista.clientWidth, behavior: reducirMovimiento() ? 'auto' : 'smooth' });
        };
        const marcar = () => {
            const indice = actual();
            puntos.forEach((punto, i) => punto.setAttribute('aria-current', i === indice ? 'true' : 'false'));
        };

        puntos.forEach((punto) => punto.addEventListener('click', () => ir(Number(punto.dataset.carruselPunto))));
        carrusel.querySelector('[data-carrusel-anterior]')?.addEventListener('click', () => ir(actual() - 1));
        carrusel.querySelector('[data-carrusel-siguiente]')?.addEventListener('click', () => ir(actual() + 1));
        pista.addEventListener('scroll', () => window.requestAnimationFrame(marcar), { passive: true });
        pista.addEventListener('keydown', (evento) => {
            if (evento.key === 'ArrowLeft' || evento.key === 'ArrowRight') {
                evento.preventDefault();
                ir(actual() + (evento.key === 'ArrowRight' ? 1 : -1));
            }
        });

        if (carrusel.dataset.automatico !== 'si' || reducirMovimiento()) {
            return;
        }
        const segundos = Math.min(10, Math.max(3, Number(carrusel.dataset.segundos) || 5));
        let pausado = false;
        const pausar = () => (pausado = true);
        const seguir = () => (pausado = false);
        carrusel.addEventListener('pointerenter', pausar);
        carrusel.addEventListener('pointerleave', seguir);
        carrusel.addEventListener('focusin', pausar);
        carrusel.addEventListener('focusout', seguir);
        window.setInterval(() => {
            if (!pausado && document.visibilityState === 'visible') {
                ir(actual() + 1);
            }
        }, segundos * 1000);
    });
}

/** Filas de productos deslizables con flechas que avanzan una pantalla. */
function iniciarDeslizables() {
    document.querySelectorAll('[data-deslizable]').forEach((contenedor) => {
        const pista = contenedor.querySelector('[data-deslizable-pista]');
        const anterior = contenedor.querySelector('[data-deslizable-anterior]');
        const siguiente = contenedor.querySelector('[data-deslizable-siguiente]');
        if (!pista) {
            return;
        }
        const actualizar = () => {
            const maximo = pista.scrollWidth - pista.clientWidth - 2;
            if (anterior) anterior.disabled = pista.scrollLeft <= 2;
            if (siguiente) siguiente.disabled = pista.scrollLeft >= maximo;
        };
        const mover = (sentido) => pista.scrollBy({ left: sentido * pista.clientWidth * 0.85, behavior: reducirMovimiento() ? 'auto' : 'smooth' });
        anterior?.addEventListener('click', () => mover(-1));
        siguiente?.addEventListener('click', () => mover(1));
        pista.addEventListener('scroll', () => window.requestAnimationFrame(actualizar), { passive: true });
        window.addEventListener('resize', actualizar);
        actualizar();
    });
}

/** Cuenta regresiva de una promoción; al terminar, se oculta. */
function iniciarCuentasRegresivas() {
    document.querySelectorAll('[data-cuenta-regresiva]').forEach((reloj) => {
        const fin = Date.parse(reloj.dataset.cuentaRegresiva);
        if (Number.isNaN(fin)) {
            reloj.hidden = true;
            return;
        }
        const campos = {};
        reloj.querySelectorAll('[data-unidad]').forEach((campo) => (campos[campo.dataset.unidad] = campo));
        const dos = (numero) => String(numero).padStart(2, '0');

        const pintar = () => {
            const restante = Math.max(0, fin - Date.now());
            if (restante === 0) {
                reloj.hidden = true;
                window.clearInterval(intervalo);
                return;
            }
            const segundos = Math.floor(restante / 1000);
            if (campos.dias) campos.dias.textContent = dos(Math.floor(segundos / 86400));
            if (campos.horas) campos.horas.textContent = dos(Math.floor((segundos % 86400) / 3600));
            if (campos.minutos) campos.minutos.textContent = dos(Math.floor((segundos % 3600) / 60));
            if (campos.segundos) campos.segundos.textContent = dos(segundos % 60);
        };
        const intervalo = window.setInterval(pintar, 1000);
        pintar();
    });
}

/** Un <select> que envía su formulario al cambiar (orden del catálogo). */
function iniciarEnviarAlCambiar() {
    document.querySelectorAll('[data-enviar-al-cambiar]').forEach((campo) => {
        campo.addEventListener('change', () => campo.form?.requestSubmit());
    });
}

export function iniciarSecciones() {
    iniciarRevelar();
    iniciarCarruseles();
    iniciarDeslizables();
    iniciarCuentasRegresivas();
    iniciarEnviarAlCambiar();
}
