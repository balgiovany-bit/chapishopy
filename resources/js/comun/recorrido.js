/**
 * Recorrido guiado: burbujas cortas que señalan qué hacer en cada pantalla.
 *
 * Los pasos se declaran en la vista:
 *   data-guia="2"                 orden del paso (se admiten repetidos: manda el orden del documento)
 *   data-guia-texto="…"           lo que se explica (obligatorio)
 *   data-guia-titulo="…"          título corto (opcional)
 *   data-guia-objetivo="selector" señalar otro elemento, p. ej. la campanita del layout (opcional)
 *
 * La primera vez que una persona ve un paso, el recorrido arranca solo y
 * muestra los pasos que no ha visto. El botón [data-recorrido-repetir] los
 * muestra todos otra vez. Lo visto se guarda en este navegador (no en la base),
 * así que nunca falla una página si el almacenamiento no está disponible.
 * Como soporte ([data-recorrido-apagado]) no aparece nada.
 * Solo textContent: los textos vienen de la vista, pero nunca se insertan como HTML.
 */

import { notificar } from './dialogos.js';

const CLAVE = 'chapishopy:recorrido';
const MAXIMO_GUARDADOS = 400;
const MARGEN = 8;

/** Huella corta y estable de un texto (djb2), para recordar qué pasos ya se vieron. */
function huella(texto) {
    let valor = 5381;
    for (let i = 0; i < texto.length; i++) {
        valor = ((valor << 5) + valor + texto.charCodeAt(i)) | 0;
    }
    return (valor >>> 0).toString(36);
}

function leerVistos() {
    try {
        const guardado = JSON.parse(window.localStorage.getItem(CLAVE) ?? '[]');
        return new Set(Array.isArray(guardado) ? guardado : []);
    } catch {
        return new Set();
    }
}

function guardarVistos(pasos) {
    try {
        const vistos = [...leerVistos()];
        pasos.forEach((paso) => {
            if (!vistos.includes(paso.huella)) {
                vistos.push(paso.huella);
            }
        });
        window.localStorage.setItem(CLAVE, JSON.stringify(vistos.slice(-MAXIMO_GUARDADOS)));
    } catch {
        // Sin almacenamiento (modo privado, bloqueado): el recorrido volverá a salir, nada más.
    }
}

function esVisible(elemento) {
    if (!elemento || elemento.closest('[hidden]') || elemento.getClientRects().length === 0) {
        return false;
    }
    // El menú lateral en el teléfono existe, pero corrido fuera de la pantalla.
    const caja = elemento.getBoundingClientRect();
    if (caja.right <= 0 || caja.left >= window.innerWidth) {
        return false;
    }
    const estilo = window.getComputedStyle(elemento);
    return estilo.visibility !== 'hidden' && estilo.display !== 'none';
}

/** El elemento que se señala: el propio, o el primero visible del selector de data-guia-objetivo. */
function objetivoDe(elemento) {
    const selector = elemento.dataset.guiaObjetivo;
    if (!selector) {
        return esVisible(elemento) ? elemento : null;
    }
    try {
        return [...document.querySelectorAll(selector)].find(esVisible) ?? null;
    } catch {
        return null;
    }
}

/** Pasos de la página que se pueden señalar ahora mismo, en orden. */
function pasosDeLaPagina() {
    return [...document.querySelectorAll('[data-guia][data-guia-texto]')]
        .map((elemento, posicion) => ({
            elemento,
            posicion,
            orden: Number.parseInt(elemento.dataset.guia, 10) || 0,
            titulo: (elemento.dataset.guiaTitulo ?? '').trim(),
            texto: elemento.dataset.guiaTexto.trim(),
        }))
        .filter((paso) => paso.texto !== '' && objetivoDe(paso.elemento) !== null)
        .sort((a, b) => a.orden - b.orden || a.posicion - b.posicion)
        .map((paso) => ({ ...paso, huella: huella(`${paso.titulo}|${paso.texto}`) }));
}

function crear(etiqueta, clase, texto = '') {
    const nodo = document.createElement(etiqueta);
    if (clase) {
        nodo.className = clase;
    }
    if (texto) {
        nodo.textContent = texto;
    }
    return nodo;
}

function movimientoReducido() {
    return window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;
}

/** Lleva el elemento a la vista: centrado si cabe, desde arriba si es más alto que la pantalla. */
function traerALaVista(elemento) {
    const caja = elemento.getBoundingClientRect();
    const alto = window.innerHeight;
    const destino = caja.height > alto * 0.6
        ? window.scrollY + caja.top - 96
        : window.scrollY + caja.top - (alto - caja.height) / 2;
    window.scrollTo({ top: Math.max(0, destino), behavior: 'instant' });
}

function mostrar(pasos, alTerminar) {
    if (pasos.length === 0) {
        return;
    }

    const anterior = document.activeElement;
    const capa = crear('div', 'recorrido-capa');
    const foco = crear('div', 'recorrido-foco');
    const burbuja = crear('div', 'recorrido-burbuja');
    burbuja.setAttribute('role', 'dialog');
    burbuja.setAttribute('aria-modal', 'true');
    burbuja.setAttribute('aria-labelledby', 'recorrido-titulo');
    burbuja.setAttribute('aria-describedby', 'recorrido-texto');
    if (movimientoReducido()) {
        foco.classList.add('recorrido-sin-movimiento');
    }

    const contador = crear('p', 'recorrido-contador');
    const titulo = crear('p', 'recorrido-titulo');
    titulo.id = 'recorrido-titulo';
    const texto = crear('p', 'recorrido-texto');
    texto.id = 'recorrido-texto';
    const acciones = crear('div', 'recorrido-acciones');
    const saltar = crear('button', 'recorrido-saltar', 'Saltar guía');
    const atras = crear('button', 'recorrido-atras', 'Anterior');
    const seguir = crear('button', 'recorrido-seguir', 'Siguiente');
    [saltar, atras, seguir].forEach((boton) => { boton.type = 'button'; });
    acciones.append(saltar, atras, seguir);
    burbuja.append(contador, titulo, texto, acciones);
    document.body.append(capa, foco, burbuja);

    let actual = 0;

    const ubicar = () => {
        const objetivo = objetivoDe(pasos[actual].elemento);
        if (!objetivo) {
            return;
        }
        const caja = objetivo.getBoundingClientRect();
        const arriba = Math.max(caja.top - 6, MARGEN);
        const abajo = Math.min(caja.bottom + 6, window.innerHeight - MARGEN);
        const izquierda = Math.max(caja.left - 6, MARGEN);
        const derecha = Math.min(caja.right + 6, window.innerWidth - MARGEN);
        Object.assign(foco.style, {
            top: `${arriba}px`,
            left: `${izquierda}px`,
            width: `${Math.max(derecha - izquierda, 0)}px`,
            height: `${Math.max(abajo - arriba, 0)}px`,
        });

        const anchoBurbuja = burbuja.offsetWidth;
        const altoBurbuja = burbuja.offsetHeight;
        const cabeAbajo = window.innerHeight - abajo >= altoBurbuja + 12 + MARGEN;
        const cabeArriba = arriba >= altoBurbuja + 12 + MARGEN;
        let top;
        if (cabeAbajo) {
            top = abajo + 12;
        } else if (cabeArriba) {
            top = arriba - 12 - altoBurbuja;
        } else {
            // Ni arriba ni abajo: la burbuja va al pie de la pantalla, sobre el elemento.
            top = window.innerHeight - altoBurbuja - 16;
        }
        const left = Math.min(Math.max(izquierda, 16), Math.max(window.innerWidth - anchoBurbuja - 16, 16));
        Object.assign(burbuja.style, { top: `${Math.max(top, MARGEN)}px`, left: `${left}px` });
    };

    const pintar = () => {
        const paso = pasos[actual];
        const ultimo = actual === pasos.length - 1;
        contador.textContent = pasos.length > 1 ? `Paso ${actual + 1} de ${pasos.length}` : 'Guía rápida';
        titulo.textContent = paso.titulo;
        titulo.hidden = paso.titulo === '';
        burbuja.setAttribute('aria-labelledby', titulo.hidden ? 'recorrido-texto' : 'recorrido-titulo');
        texto.textContent = paso.texto;
        atras.hidden = actual === 0;
        saltar.hidden = ultimo;
        seguir.textContent = ultimo ? 'Entendido' : 'Siguiente';

        const objetivo = objetivoDe(paso.elemento);
        if (objetivo) {
            traerALaVista(objetivo);
        }
        ubicar();
        seguir.focus({ preventScroll: true });
    };

    const cerrar = () => {
        window.removeEventListener('resize', ubicar);
        window.removeEventListener('scroll', ubicar, true);
        document.removeEventListener('keydown', teclado, true);
        capa.remove();
        foco.remove();
        burbuja.remove();
        guardarVistos(pasos);
        if (anterior instanceof HTMLElement && document.contains(anterior)) {
            anterior.focus({ preventScroll: true });
        }
        alTerminar?.();
    };

    const avanzar = (direccion) => {
        const siguiente = actual + direccion;
        if (siguiente < 0) {
            return;
        }
        if (siguiente >= pasos.length) {
            cerrar();
            return;
        }
        actual = siguiente;
        pintar();
    };

    function teclado(evento) {
        if (evento.key === 'Escape') {
            evento.preventDefault();
            cerrar();
        } else if (evento.key === 'ArrowRight') {
            avanzar(1);
        } else if (evento.key === 'ArrowLeft') {
            avanzar(-1);
        } else if (evento.key === 'Tab') {
            // El foco no sale de la burbuja mientras está abierta.
            const botones = [saltar, atras, seguir].filter((boton) => !boton.hidden);
            const posicion = botones.indexOf(document.activeElement);
            evento.preventDefault();
            const siguiente = evento.shiftKey
                ? (posicion <= 0 ? botones.length - 1 : posicion - 1)
                : (posicion + 1) % botones.length;
            botones[siguiente].focus();
        }
    }

    saltar.addEventListener('click', cerrar);
    atras.addEventListener('click', () => avanzar(-1));
    seguir.addEventListener('click', () => avanzar(1));
    window.addEventListener('resize', ubicar);
    window.addEventListener('scroll', ubicar, { capture: true, passive: true });
    document.addEventListener('keydown', teclado, true);

    pintar();
}

/** No interrumpir a quien está corrigiendo un formulario, ni dentro de la vista previa del editor. */
function conviene() {
    return window.self === window.top
        && !document.body.hasAttribute('data-vista-previa')
        && ![...document.querySelectorAll('.error-campo')].some(esVisible);
}

/** «Volver a ver las guías» (Soporte): olvida lo visto en este navegador. */
function iniciarReinicio() {
    document.querySelectorAll('[data-recorrido-reiniciar]').forEach((boton) => {
        boton.closest('[data-recorrido-reiniciar-tarjeta]')?.removeAttribute('hidden');
        boton.addEventListener('click', () => {
            try {
                window.localStorage.removeItem(CLAVE);
                notificar('Listo: las guías volverán a salir en cada pantalla la próxima vez que la abra.');
            } catch {
                notificar('Este navegador no permite guardar datos; las guías salen siempre.', 'aviso');
            }
        });
    });
}

export function iniciarRecorrido() {
    if (document.querySelector('[data-recorrido-apagado]')) {
        return;
    }
    iniciarReinicio();

    const botones = [...document.querySelectorAll('[data-recorrido-repetir]')];
    let abierto = false;
    const abrir = (pasos) => {
        if (abierto || pasos.length === 0) {
            return;
        }
        abierto = true;
        mostrar(pasos, () => { abierto = false; });
    };

    const pasos = pasosDeLaPagina();
    if (pasos.length === 0) {
        return;
    }

    botones.forEach((boton) => {
        boton.hidden = false;
        boton.addEventListener('click', () => abrir(pasosDeLaPagina()));
    });

    if (!conviene()) {
        return;
    }
    const vistos = leerVistos();
    const nuevos = pasos.filter((paso) => !vistos.has(paso.huella));
    if (nuevos.length > 0) {
        // Un respiro para que la página termine de acomodarse antes de señalar.
        window.setTimeout(() => abrir(pasosDeLaPagina().filter((paso) => !leerVistos().has(paso.huella))), 600);
    }
}
