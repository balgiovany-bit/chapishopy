/**
 * Campanita del panel y de la plataforma ([data-campanita-contenedor]).
 *
 * - Al tocarla abre un desplegable con los últimos avisos (sin JavaScript sigue
 *   siendo un enlace a la lista completa).
 * - Pregunta cada 30 s si hay algo nuevo, solo con la pestaña a la vista y si la
 *   persona usó la página en los últimos 10 minutos: así no mantiene viva para
 *   siempre una sesión olvidada.
 * - Lo nuevo sale en un aviso flotante y la campanita se sacude.
 *
 * Todo texto del servidor entra con textContent; nunca innerHTML.
 */
import { notificar } from './dialogos.js';

const INTERVALO = 30_000;
const INACTIVIDAD = 10 * 60_000;
const TONO_AVISO = { peligro: 'peligro', aviso: 'aviso', info: 'info' };

function nodo(etiqueta, clase, texto) {
    const elemento = document.createElement(etiqueta);
    if (clase) {
        elemento.className = clase;
    }
    if (texto) {
        elemento.textContent = texto;
    }
    return elemento;
}

/** Un aviso del desplegable: un formulario POST que lo marca leído y lleva a lo que avisa. */
function renglon(aviso, csrf) {
    const item = nodo('li');
    const formulario = nodo('form');
    formulario.method = 'POST';
    formulario.action = aviso.abrir;
    const token = nodo('input');
    token.type = 'hidden';
    token.name = '_token';
    token.value = csrf;

    const boton = nodo('button', `flex w-full items-start gap-3 px-4 py-3 text-left transition hover:bg-stone-50 ${aviso.leido ? '' : 'bg-marca-50/50'}`);
    boton.type = 'submit';
    const punto = nodo('span', `mt-1.5 size-2.5 shrink-0 rounded-full ${aviso.leido ? 'bg-stone-200' : { peligro: 'bg-red-500', aviso: 'bg-acento-500' }[aviso.tono] ?? 'bg-marca-600'}`);
    const cuerpo = nodo('span', 'min-w-0 flex-1');
    const cabeza = nodo('span', 'flex items-baseline justify-between gap-3');
    cabeza.append(
        nodo('span', `text-sm ${aviso.leido ? 'font-medium text-stone-700' : 'font-semibold text-stone-900'}`, aviso.titulo),
        nodo('span', 'shrink-0 text-xs text-stone-500', aviso.hace),
    );
    cuerpo.append(cabeza, nodo('span', 'mt-0.5 line-clamp-2 block text-sm text-stone-600', aviso.texto));
    boton.append(punto, cuerpo);
    formulario.append(token, boton);
    item.append(formulario);

    return item;
}

export function iniciarCampanita() {
    const contenedores = [...document.querySelectorAll('[data-campanita-contenedor][data-campanita-recientes]')];
    if (contenedores.length === 0) {
        return;
    }

    const url = contenedores[0].dataset.campanitaRecientes;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const memoria = `campanita:${url}`;
    let ultimaActividad = Date.now();
    let detenida = false;

    const pintar = (datos) => {
        contenedores.forEach((contenedor) => {
            const enlace = contenedor.querySelector('[data-campanita]');
            const numero = contenedor.querySelector('[data-campanita-numero]');
            const pulso = contenedor.querySelector('[data-campanita-pulso]');
            const leerTodas = contenedor.querySelector('[data-campanita-leer-todas]');
            const lista = contenedor.querySelector('[data-campanita-lista]');
            const hay = datos.sin_leer > 0;

            numero.textContent = datos.sin_leer > 99 ? '99+' : String(datos.sin_leer);
            numero.hidden = !hay;
            pulso.hidden = !hay;
            if (leerTodas) {
                leerTodas.hidden = !hay;
            }
            const etiqueta = hay ? `${datos.sin_leer} ${datos.sin_leer === 1 ? 'notificación sin leer' : 'notificaciones sin leer'}` : 'Notificaciones';
            enlace.setAttribute('aria-label', etiqueta);
            enlace.title = etiqueta;

            lista.replaceChildren();
            if (datos.avisos.length === 0) {
                lista.append(nodo('li', 'px-4 py-8 text-center text-sm text-stone-500', 'Sin notificaciones por ahora.'));
            } else {
                datos.avisos.forEach((aviso) => lista.append(renglon(aviso, csrf)));
            }
        });
    };

    const sacudir = () => contenedores.forEach((contenedor) => {
        const icono = contenedor.querySelector('[data-campanita] svg');
        icono?.classList.remove('campana-sacudir');
        // Fuerza el reinicio de la animación.
        void icono?.getBoundingClientRect();
        icono?.classList.add('campana-sacudir');
    });

    /** Avisa lo que llegó desde la última consulta de esta pestaña; la primera vez, solo cuántos hay. */
    const avisarLoNuevo = (datos) => {
        const anterior = sessionStorage.getItem(memoria);
        const masReciente = datos.avisos[0]?.creado ?? '';
        if (anterior === null) {
            if (datos.sin_leer > 0) {
                notificar(datos.sin_leer === 1 ? 'Tiene 1 notificación sin leer.' : `Tiene ${datos.sin_leer} notificaciones sin leer.`, 'info', 6000);
            }
        } else {
            const nuevos = datos.avisos.filter((aviso) => !aviso.leido && aviso.creado > anterior).reverse();
            nuevos.forEach((aviso) => notificar(`${aviso.titulo}: ${aviso.texto}`, TONO_AVISO[aviso.tono] ?? 'info', 8000));
            if (nuevos.length > 0) {
                sacudir();
            }
        }
        if (masReciente !== '' || anterior === null) {
            sessionStorage.setItem(memoria, masReciente > (anterior ?? '') ? masReciente : (anterior ?? ''));
        }
    };

    const consultar = async ({ avisar = true } = {}) => {
        if (detenida) {
            return;
        }
        try {
            const respuesta = await fetch(url, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
            if (respuesta.status === 401 || respuesta.status === 419) {
                // La sesión terminó: no se insiste.
                detenida = true;
                return;
            }
            if (!respuesta.ok) {
                return;
            }
            const datos = await respuesta.json();
            pintar(datos);
            if (avisar) {
                avisarLoNuevo(datos);
            }
        } catch {
            // Sin red: se reintenta en la próxima vuelta.
        }
    };

    ['pointerdown', 'keydown', 'scroll', 'mousemove'].forEach((evento) => {
        window.addEventListener(evento, () => { ultimaActividad = Date.now(); }, { passive: true });
    });

    window.setInterval(() => {
        if (document.visibilityState === 'visible' && Date.now() - ultimaActividad < INACTIVIDAD) {
            consultar();
        }
    }, INTERVALO);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible' && Date.now() - ultimaActividad < INACTIVIDAD) {
            consultar();
        }
    });

    // Desplegable: abre con clic o Enter; se cierra fuera, con Escape o con el mismo botón.
    const cerrarTodos = () => contenedores.forEach((contenedor) => {
        contenedor.querySelector('[data-campanita-panel]').hidden = true;
        contenedor.querySelector('[data-campanita]').setAttribute('aria-expanded', 'false');
    });
    contenedores.forEach((contenedor) => {
        const enlace = contenedor.querySelector('[data-campanita]');
        const panel = contenedor.querySelector('[data-campanita-panel]');
        enlace.addEventListener('click', (evento) => {
            evento.preventDefault();
            const abrir = panel.hidden;
            cerrarTodos();
            if (abrir) {
                panel.hidden = false;
                enlace.setAttribute('aria-expanded', 'true');
                consultar({ avisar: false });
            }
        });
    });
    document.addEventListener('click', (evento) => {
        if (!contenedores.some((contenedor) => contenedor.contains(evento.target))) {
            cerrarTodos();
        }
    });
    document.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape') {
            cerrarTodos();
        }
    });

    consultar();
}
