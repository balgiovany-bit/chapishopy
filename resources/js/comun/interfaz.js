/**
 * Comportamientos de interfaz compartidos por todos los módulos.
 * Se activan con atributos data-*; ninguna función queda global y nunca se
 * inserta HTML: solo textContent y atributos.
 */
import { iniciarCampanita } from './campanita.js';
import { confirmar, notificar } from './dialogos.js';
import { iniciarRecorrido } from './recorrido.js';

/** Menú lateral en pantallas chicas: [data-menu-abrir], [data-menu-cerrar], [data-menu]. */
export function iniciarMenuMovil() {
    const menu = document.querySelector('[data-menu]');
    const fondo = document.querySelector('[data-menu-fondo]');
    if (!menu) {
        return;
    }

    const alternar = (abierto) => {
        menu.dataset.abierto = abierto ? 'si' : 'no';
        menu.classList.toggle('-translate-x-full', !abierto);
        fondo?.toggleAttribute('hidden', !abierto);
        document.body.classList.toggle('overflow-hidden', abierto);
    };

    // En la computadora el menú no se abre encima: se oculta o se muestra, y se recuerda
    // con una cookie (menu_lateral) para que la página siguiente nazca igual, sin parpadeo.
    const contenedor = menu.closest('[data-menu-lateral]');
    const escritorio = window.matchMedia('(min-width: 64rem)');
    const ocultarEnEscritorio = (oculto) => {
        contenedor.dataset.menuLateral = oculto ? 'oculto' : 'visible';
        const segura = window.location.protocol === 'https:' ? '; Secure' : '';
        document.cookie = `menu_lateral=${oculto ? 'oculto' : 'visible'}; path=/; max-age=31536000; SameSite=Lax${segura}`;
        const destino = oculto ? document.querySelector('[data-encabezado-movil] [data-menu-abrir]') : menu.querySelector('[data-menu-ocultar]');
        destino?.focus();
    };

    document.querySelectorAll('[data-menu-abrir]').forEach((boton) => boton.addEventListener('click', () => {
        if (contenedor && escritorio.matches) {
            ocultarEnEscritorio(false);
            return;
        }
        alternar(true);
    }));
    document.querySelectorAll('[data-menu-ocultar]').forEach((boton) => boton.addEventListener('click', () => {
        if (contenedor) {
            ocultarEnEscritorio(true);
        }
    }));
    document.querySelectorAll('[data-menu-cerrar]').forEach((boton) => boton.addEventListener('click', () => alternar(false)));
    fondo?.addEventListener('click', () => alternar(false));
    document.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape' && menu.dataset.abierto === 'si') {
            alternar(false);
        }
    });
}

/**
 * Barra de soporte ([data-barra-soporte]): publica su altura real en --alto-soporte
 * para que el menú lateral y el encabezado empiecen debajo de ella. El CSS trae un
 * valor aproximado; esto lo corrige si el texto ocupa más de una línea.
 */
export function iniciarBarraSoporte() {
    const barra = document.querySelector('[data-barra-soporte]');
    if (!barra || !('ResizeObserver' in window)) {
        return;
    }
    const medir = () => document.body.style.setProperty('--alto-soporte', `${barra.offsetHeight}px`);
    new ResizeObserver(medir).observe(barra);
    medir();
}

/** Menús desplegables: [data-desplegable] con un [data-desplegable-boton] y un [data-desplegable-contenido]. */
export function iniciarDesplegables() {
    document.querySelectorAll('[data-desplegable]').forEach((contenedor) => {
        const boton = contenedor.querySelector('[data-desplegable-boton]');
        const contenido = contenedor.querySelector('[data-desplegable-contenido]');
        if (!boton || !contenido) {
            return;
        }

        const cerrar = () => {
            contenido.hidden = true;
            boton.setAttribute('aria-expanded', 'false');
        };

        boton.addEventListener('click', (evento) => {
            evento.stopPropagation();
            const abrir = contenido.hidden;
            contenido.hidden = !abrir;
            boton.setAttribute('aria-expanded', String(abrir));
        });
        document.addEventListener('click', (evento) => {
            if (!contenedor.contains(evento.target)) {
                cerrar();
            }
        });
        document.addEventListener('keydown', (evento) => evento.key === 'Escape' && cerrar());
    });
}

/**
 * Alertas que se cierran: [data-alerta] con un [data-alerta-cerrar]. Las de
 * éxito se van solas; las de éxito que deja el controlador en la sesión
 * ([data-alertas-sesion]) salen como aviso flotante. Los errores se quedan en
 * la página: hay que leerlos.
 */
export function iniciarAlertas() {
    document.querySelectorAll('[data-alertas-sesion] [data-alerta="exito"]').forEach((alerta) => {
        notificar(alerta.textContent.trim(), 'exito');
        const grupo = alerta.closest('[data-alertas-sesion]');
        alerta.remove();
        if (grupo && grupo.children.length === 0) {
            grupo.remove();
        }
    });

    document.querySelectorAll('[data-alerta]').forEach((alerta) => {
        alerta.querySelector('[data-alerta-cerrar]')?.addEventListener('click', () => alerta.remove());
        if (alerta.dataset.alerta === 'exito') {
            window.setTimeout(() => alerta.remove(), 6000);
        }
    });
}

/**
 * Formularios que piden confirmación: <form data-confirmar="¿Seguro?">, con
 * data-confirmar-texto, data-confirmar-boton y data-confirmar-tipo opcionales.
 * Un botón de peligro hace la ventana de peligro. Se pregunta antes de que el
 * bloqueo de doble envío actúe: si se cancela, los botones quedan como estaban.
 */
export function iniciarConfirmaciones() {
    document.querySelectorAll('form[data-confirmar]').forEach((formulario) => {
        formulario.addEventListener('submit', async (evento) => {
            if (formulario.dataset.confirmado === 'si') {
                delete formulario.dataset.confirmado;
                return;
            }
            evento.preventDefault();

            const boton = evento.submitter instanceof HTMLButtonElement ? evento.submitter : null;
            const peligro = formulario.dataset.confirmarTipo === 'peligro' || boton?.classList.contains('boton-peligro');
            const aceptar = await confirmar({
                titulo: formulario.dataset.confirmar,
                texto: formulario.dataset.confirmarTexto ?? '',
                tipo: formulario.dataset.confirmarTipo ?? (peligro ? 'peligro' : 'pregunta'),
                aceptar: formulario.dataset.confirmarBoton ?? (peligro ? 'Sí, hacerlo' : 'Sí, continuar'),
            });

            if (aceptar) {
                formulario.dataset.confirmado = 'si';
                formulario.requestSubmit(boton ?? undefined);
            }
        });
    });
}

/** Evita el doble envío: deshabilita los botones del formulario al enviarlo. */
/** Estado de un formulario para saber si cambió: valores de sus campos (sin el token) y nombres de archivos. */
function estadoDe(formulario) {
    const pares = [];
    new FormData(formulario).forEach((valor, nombre) => {
        if (nombre !== '_token' && nombre !== '_method') {
            pares.push(`${nombre}=${valor instanceof File ? valor.name : valor}`);
        }
    });
    return pares.join('&');
}

/**
 * En los formularios de edición (método PUT o PATCH) el botón de guardar
 * queda desactivado hasta que cambie algún dato: así nadie guarda sin
 * querer ni cree que guardó algo que no cambió. Solo si el formulario tiene
 * campos visibles; uno de un solo botón (por ejemplo, activar o desactivar)
 * no se toca. Un formulario puede excluirse con data-siempre-activo.
 */
function iniciarGuardarSiCambia(formulario) {
    const metodo = formulario.querySelector('input[name="_method"]')?.value?.toUpperCase();
    const editables = formulario.querySelectorAll('input:not([type="hidden"]), textarea, select');
    if (!['PUT', 'PATCH'].includes(metodo) || editables.length === 0 || 'siempreActivo' in formulario.dataset) {
        return;
    }

    const botones = formulario.querySelectorAll('button[type="submit"]');
    const inicial = estadoDe(formulario);
    const revisar = () => {
        const cambio = estadoDe(formulario) !== inicial;
        botones.forEach((boton) => {
            boton.disabled = !cambio;
            boton.title = cambio ? '' : 'No hay cambios que guardar';
        });
    };

    formulario.addEventListener('input', revisar);
    formulario.addEventListener('change', revisar);
    revisar();
}

/**
 * Evita el doble envío en TODO formulario POST: al enviarlo se bloquean sus
 * botones hasta que llega la página siguiente. Así un doble clic al cobrar,
 * validar un comprobante o reembolsar no manda dos solicitudes. (El servidor
 * se protege aparte con llaves de idempotencia; esto es para la persona.)
 *
 * Se escucha en el documento: corre después de los manejadores del propio
 * formulario, así que respeta una confirmación cancelada o un envío por fetch.
 * Se excluyen los formularios con data-envio-libre o con target (vista previa).
 */
let envioUnicoIniciado = false;

function bloquearBotones(formulario, pulsado) {
    // Un botón deshabilitado ya no envía su name/value: se copia a un campo oculto.
    if (pulsado?.name && !formulario.querySelector(`input[type="hidden"][data-valor-pulsado]`)) {
        const copia = document.createElement('input');
        copia.type = 'hidden';
        copia.name = pulsado.name;
        copia.value = pulsado.value;
        copia.dataset.valorPulsado = '';
        formulario.append(copia);
    }

    formulario.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]').forEach((boton) => {
        boton.disabled = true;
        boton.dataset.bloqueadoPorEnvio = '';
        boton.setAttribute('aria-busy', 'true');
        if (boton.dataset.textoEnviando && boton === pulsado) {
            boton.dataset.textoOriginal = boton.textContent;
            boton.textContent = boton.dataset.textoEnviando;
        }
    });
}

export function iniciarEnvioUnico() {
    document.querySelectorAll('form[data-envio-unico]').forEach(iniciarGuardarSiCambia);

    if (envioUnicoIniciado) {
        return;
    }
    envioUnicoIniciado = true;

    document.addEventListener('submit', (evento) => {
        const formulario = evento.target;
        if (evento.defaultPrevented
            || !(formulario instanceof HTMLFormElement)
            || formulario.method.toLowerCase() !== 'post'
            || 'envioLibre' in formulario.dataset
            || formulario.hasAttribute('target')
            // Una vista previa en otra pestaña (formtarget) deja esta página donde estaba.
            || evento.submitter?.hasAttribute('formtarget')) {
            return;
        }
        bloquearBotones(formulario, evento.submitter);
    });

    // Al volver con el botón «Atrás», el navegador restaura la página tal cual: se reactivan los botones.
    window.addEventListener('pageshow', (evento) => {
        if (!evento.persisted) {
            return;
        }
        document.querySelectorAll('[data-bloqueado-por-envio]').forEach((boton) => {
            boton.disabled = false;
            boton.removeAttribute('aria-busy');
            delete boton.dataset.bloqueadoPorEnvio;
            if (boton.dataset.textoOriginal) {
                boton.textContent = boton.dataset.textoOriginal;
            }
        });
        document.querySelectorAll('input[data-valor-pulsado]').forEach((campo) => campo.remove());
    });
}

/** Mostrar u ocultar contraseña: <button data-ver-contrasena="id-del-input">. */
export function iniciarVerContrasena() {
    document.querySelectorAll('[data-ver-contrasena]').forEach((boton) => {
        const campo = document.getElementById(boton.dataset.verContrasena);
        if (!campo) {
            return;
        }
        boton.addEventListener('click', () => {
            const visible = campo.type === 'text';
            campo.type = visible ? 'password' : 'text';
            boton.setAttribute('aria-pressed', String(!visible));
            boton.textContent = visible ? 'Mostrar' : 'Ocultar';
        });
    });
}

/** Copiar al portapapeles: <button data-copiar="texto">. */
export function iniciarCopiar() {
    document.querySelectorAll('[data-copiar]').forEach((boton) => {
        const textoOriginal = boton.textContent;
        boton.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(boton.dataset.copiar);
                boton.textContent = 'Copiado';
            } catch {
                boton.textContent = 'No se pudo copiar';
            }
            window.setTimeout(() => {
                boton.textContent = textoOriginal;
            }, 2000);
        });
    });
}

/** Convierte un texto libre en una dirección válida: minúsculas, sin tildes, con guiones. */
export function generarSlug(texto) {
    return texto
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .slice(0, 60)
        .replace(/-+$/g, '');
}

/**
 * Rellena un campo slug a partir de otro mientras el usuario no lo edite a mano.
 * <input data-slug-origen="nombre_tienda"> en el campo destino, y opcionalmente
 * un [data-slug-vista] donde se muestra la dirección resultante.
 */
export function iniciarSlugAutomatico() {
    // Solo vista: <span data-slug-desde="nombre_tienda"> muestra el enlace que saldrá del nombre.
    document.querySelectorAll('[data-slug-desde]').forEach((vista) => {
        const origen = document.getElementById(vista.dataset.slugDesde);
        if (!origen) {
            return;
        }
        const pintar = () => {
            vista.textContent = generarSlug(origen.value) || 'su-tienda';
        };
        origen.addEventListener('input', pintar);
        pintar();
    });

    document.querySelectorAll('[data-slug-origen]').forEach((destino) => {
        const origen = document.getElementById(destino.dataset.slugOrigen);
        const vista = document.querySelector('[data-slug-vista]');
        if (!origen) {
            return;
        }

        let editadoAMano = destino.value.trim() !== '';
        const pintar = () => {
            if (vista) {
                vista.textContent = destino.value || 'su-tienda';
            }
        };

        origen.addEventListener('input', () => {
            if (!editadoAMano) {
                destino.value = generarSlug(origen.value);
                pintar();
            }
        });
        destino.addEventListener('input', () => {
            editadoAMano = destino.value.trim() !== '';
            destino.value = generarSlug(destino.value.replace(/\s/g, '-')) + (destino.value.endsWith('-') ? '-' : '');
            pintar();
        });
        pintar();
    });
}

/**
 * Municipios dependientes del departamento: <select data-departamento-selector="id-del-select-de-municipios">.
 * Solo filtra la lista; el servidor valida que el municipio pertenezca al departamento.
 */
export function iniciarMunicipiosPorDepartamento() {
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

/** Activa todo lo común. Cada módulo lo llama una vez. */
/**
 * Memoria al volver (en la sesión del navegador, nunca en el servidor):
 * - El menú lateral ([data-menu-memoria]) conserva su desplazamiento entre
 *   páginas y, si el enlace activo quedó fuera de vista, lo muestra.
 * - Cada página anota su última dirección con filtros y número de página.
 *   Los enlaces «← Productos» ([data-volver]) regresan a esa dirección y a
 *   la misma altura de la pantalla en que estaba la persona.
 * Solo se guardan direcciones del mismo sitio.
 */
function leerMemoria(clave) {
    try {
        return window.sessionStorage.getItem(clave);
    } catch {
        return null;
    }
}

function guardarMemoria(clave, valor) {
    try {
        window.sessionStorage.setItem(clave, valor);
    } catch {
        // Navegación privada o almacenamiento lleno: sin memoria, todo sigue funcionando.
    }
}

export function iniciarMemoriaNavegacion() {
    document.querySelectorAll('[data-menu-memoria]').forEach((menu) => {
        const clave = `memoria:menu:${menu.dataset.menuMemoria}`;
        const guardado = Number.parseInt(leerMemoria(clave) ?? '', 10);
        if (Number.isFinite(guardado)) {
            menu.scrollTop = guardado;
        }
        menu.querySelector('[aria-current="page"]')?.scrollIntoView({ block: 'nearest' });
        window.addEventListener('pagehide', () => guardarMemoria(clave, String(Math.round(menu.scrollTop))));
    });

    const aqui = `${window.location.pathname}${window.location.search}`;
    guardarMemoria(`memoria:ultima:${window.location.pathname}`, aqui);
    window.addEventListener('pagehide', () => guardarMemoria(`memoria:altura:${aqui}`, String(Math.round(window.scrollY))));

    // Si se llegó aquí con «volver», se baja a donde estaba.
    if (leerMemoria('memoria:restaurar') === aqui) {
        guardarMemoria('memoria:restaurar', '');
        const altura = Number.parseInt(leerMemoria(`memoria:altura:${aqui}`) ?? '', 10);
        if (Number.isFinite(altura) && altura > 0) {
            window.requestAnimationFrame(() => window.scrollTo(0, altura));
        }
    }

    document.querySelectorAll('a[data-volver]').forEach((enlace) => {
        const destino = new URL(enlace.href, window.location.href);
        if (destino.origin !== window.location.origin || destino.search !== '') {
            return;
        }
        const ultima = leerMemoria(`memoria:ultima:${destino.pathname}`);
        if (ultima && ultima.startsWith(`${destino.pathname}`)) {
            enlace.href = ultima;
        }
        enlace.addEventListener('click', () => {
            const url = new URL(enlace.href, window.location.href);
            guardarMemoria('memoria:restaurar', `${url.pathname}${url.search}`);
        });
    });
}

/** Imprimir la página: <button data-imprimir>. Sin onclick en línea por la CSP. */
export function iniciarImprimir() {
    document.querySelectorAll('[data-imprimir]').forEach((boton) => {
        boton.addEventListener('click', () => window.print());
    });
}

/**
 * Carga el módulo del mapa (Leaflet, unos 40 KB) solo en las páginas que
 * tienen uno: [data-mapa-elegir], [data-mapa-ver] o [data-mapa-varios].
 */
export function iniciarMapasSiHay() {
    if (document.querySelector('[data-mapa-elegir], [data-mapa-ver], [data-mapa-varios]')) {
        import('./mapa.js').then(({ iniciarMapas }) => iniciarMapas());
    }
}

/**
 * Panel oscuro y letra grande: preferencia de esta persona en este navegador.
 * Se aplica al momento en el <html> y se recuerda en una cookie que el
 * servidor lee para que la página siguiente nazca igual (PreferenciasPanel).
 */
function iniciarPreferenciasPanel() {
    const cookies = { tema: 'panel_tema', letra: 'panel_letra' };
    document.querySelectorAll('[data-preferencia-panel]').forEach((boton) => {
        boton.addEventListener('click', () => {
            const clave = boton.dataset.preferenciaPanel;
            const valor = boton.dataset.valor;
            if (!Object.hasOwn(cookies, clave) || !valor) return;
            const activa = boton.getAttribute('aria-pressed') !== 'true';
            if (activa) document.documentElement.dataset[clave] = valor;
            else delete document.documentElement.dataset[clave];
            boton.setAttribute('aria-pressed', activa ? 'true' : 'false');
            const segura = window.location.protocol === 'https:' ? '; Secure' : '';
            document.cookie = activa
                ? `${cookies[clave]}=${encodeURIComponent(valor)}; path=/; max-age=31536000; SameSite=Lax${segura}`
                : `${cookies[clave]}=; path=/; max-age=0; SameSite=Lax${segura}`;
        });
    });
}

export function iniciarInterfazComun() {
    iniciarPreferenciasPanel();
    iniciarMapasSiHay();
    iniciarMemoriaNavegacion();
    iniciarImprimir();
    iniciarBarraSoporte();
    iniciarMenuMovil();
    iniciarCampanita();
    iniciarDesplegables();
    iniciarAlertas();
    iniciarConfirmaciones();
    iniciarEnvioUnico();
    iniciarVerContrasena();
    iniciarCopiar();
    iniciarRecorrido();
}
