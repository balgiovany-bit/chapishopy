/**
 * Ventanas de confirmación y avisos flotantes con el estilo de la plataforma,
 * a la manera de SweetAlert pero sin dependencia (decisión del usuario,
 * 02/12/2026): <dialog> nativo, que ya atrapa el foco y se cierra con Escape;
 * ícono animado; y avisos que se van solos. Todo texto entra con textContent:
 * lo que escribe una persona nunca pasa por innerHTML.
 */

const SVG = 'http://www.w3.org/2000/svg';

/** Trazo del ícono dentro del círculo (viewBox de 52 × 52). */
const TRAZOS = {
    exito: 'M15 27l7 7 15-16',
    peligro: 'M26 14v15M26 36v1',
    aviso: 'M26 14v15M26 36v1',
    info: 'M26 23v15M26 15v1',
    pregunta: 'M20 20a6 6 0 1 1 9 5c-2 1-3 2-3 4v1M26 37v1',
};

function elemento(etiqueta, clase, texto) {
    const nodo = document.createElement(etiqueta);
    if (clase) {
        nodo.className = clase;
    }
    if (texto) {
        nodo.textContent = texto;
    }
    return nodo;
}

function icono(tipo) {
    const svg = document.createElementNS(SVG, 'svg');
    svg.setAttribute('viewBox', '0 0 52 52');
    svg.setAttribute('aria-hidden', 'true');
    svg.classList.add('dialogo-icono', `dialogo-icono-${tipo}`);

    const circulo = document.createElementNS(SVG, 'circle');
    circulo.setAttribute('cx', '26');
    circulo.setAttribute('cy', '26');
    circulo.setAttribute('r', '24');
    circulo.classList.add('dialogo-icono-circulo');

    const trazo = document.createElementNS(SVG, 'path');
    trazo.setAttribute('d', TRAZOS[tipo] ?? TRAZOS.info);
    trazo.classList.add('dialogo-icono-trazo');

    svg.append(circulo, trazo);
    return svg;
}

/**
 * Pregunta y espera la respuesta. Resuelve true solo si se pulsa el botón de aceptar.
 *
 * @param {{titulo: string, texto?: string, tipo?: string, aceptar?: string, cancelar?: string}} opciones
 * @returns {Promise<boolean>}
 */
export function confirmar({ titulo, texto = '', tipo = 'pregunta', aceptar = 'Sí, continuar', cancelar = 'Cancelar' }) {
    return new Promise((resolver) => {
        const dialogo = elemento('dialog', 'dialogo');
        dialogo.setAttribute('aria-labelledby', 'dialogo-titulo');

        const cuerpo = elemento('form', 'dialogo-cuerpo');
        cuerpo.method = 'dialog';

        const encabezado = elemento('h2', 'dialogo-titulo', titulo);
        encabezado.id = 'dialogo-titulo';
        cuerpo.append(icono(tipo), encabezado);
        if (texto) {
            cuerpo.append(elemento('p', 'dialogo-texto', texto));
        }

        const botones = elemento('div', 'dialogo-botones');
        const no = elemento('button', 'boton boton-secundario', cancelar);
        no.value = 'no';
        const si = elemento('button', `boton ${tipo === 'peligro' ? 'boton-peligro' : 'boton-primario'}`, aceptar);
        si.value = 'si';
        botones.append(no, si);
        cuerpo.append(botones);
        dialogo.append(cuerpo);

        // Clic en el fondo: como cancelar.
        dialogo.addEventListener('click', (evento) => {
            if (evento.target === dialogo) {
                dialogo.close('no');
            }
        });
        dialogo.addEventListener('close', () => {
            resolver(dialogo.returnValue === 'si');
            dialogo.remove();
        }, { once: true });

        document.body.append(dialogo);
        dialogo.showModal();
        // Lo destructivo empieza en «Cancelar»; lo demás, en aceptar.
        (tipo === 'peligro' ? no : si).focus();
    });
}

function contenedorAvisos() {
    let contenedor = document.querySelector('[data-avisos-flotantes]');
    if (!contenedor) {
        contenedor = elemento('div', 'avisos-flotantes');
        contenedor.dataset.avisosFlotantes = '';
        contenedor.setAttribute('role', 'status');
        contenedor.setAttribute('aria-live', 'polite');
        document.body.append(contenedor);
    }
    return contenedor;
}

/**
 * Aviso flotante en la esquina, que se va solo.
 *
 * @param {string} mensaje
 * @param {'exito'|'aviso'|'info'|'peligro'} tipo
 */
export function notificar(mensaje, tipo = 'exito', duracion = 5000) {
    const aviso = elemento('div', 'aviso-flotante');
    aviso.dataset.tipo = tipo;
    const cerrar = elemento('button', 'aviso-flotante-cerrar', '×');
    cerrar.type = 'button';
    cerrar.setAttribute('aria-label', 'Cerrar aviso');
    aviso.append(icono(tipo), elemento('p', 'aviso-flotante-texto', mensaje), cerrar);

    const quitar = () => {
        aviso.classList.add('aviso-flotante-saliendo');
        window.setTimeout(() => aviso.remove(), 200);
    };
    cerrar.addEventListener('click', quitar);
    window.setTimeout(quitar, duracion);

    contenedorAvisos().append(aviso);
}
