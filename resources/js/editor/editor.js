// El editor vive dentro del panel: hereda sus comportamientos (cuenta regresiva de soporte, avisos).
import '../panel/panel.js';
import { confirmar } from '../comun/dialogos.js';
import { iniciarAjustesTienda } from './ajustes-tienda.js';
import { recortarImagen } from './recorte-imagen.js';

/**
 * Editor de la página de inicio de la tienda, al estilo de un editor de temas:
 * lista de secciones que se agregan, ordenan, ocultan y duplican; ajustes de
 * cada una generados desde el esquema del servidor; vista previa en vivo de
 * la vitrina real con el borrador; y guardar y aplicar los cambios.
 *
 * En la página de inicio, Estilo, Logo, Menú y Pie son pestañas del mismo
 * editor (ajustes-tienda.js): su borrador viaja con las secciones a la vista
 * previa y al guardado, y Deshacer y Rehacer valen para todo.
 *
 * Todo el DOM se arma con createElement y textContent: nada de lo que escribe
 * el comercio pasa por innerHTML. El servidor vuelve a normalizar todo al
 * guardar y al pintar la vista previa; esto es solo comodidad.
 */

/**
 * La página del editor ocupa la ventana y no se desplaza: solo lo hacen el panel
 * lateral y la vista previa. Un foco o un desplazamiento dentro de la vista
 * previa puede correrla igual (overflow: hidden no lo impide), dejando el
 * encabezado fuera y un espacio en blanco abajo; si pasa, vuelve a su lugar.
 */
function fijarPagina() {
    const fijos = [document.scrollingElement, document.documentElement, document.body, document.body.firstElementChild].filter(Boolean);
    const volver = () => fijos.forEach((elemento) => {
        if (elemento.scrollTop !== 0) elemento.scrollTop = 0;
        if (elemento.scrollLeft !== 0) elemento.scrollLeft = 0;
    });
    window.addEventListener('scroll', volver, { passive: true });
    document.addEventListener('scroll', (evento) => fijos.includes(evento.target) && volver(), { capture: true, passive: true });
    volver();
}

const datos = JSON.parse(document.querySelector('[data-datos-editor]')?.textContent ?? 'null');
if (datos) {
    iniciarEditor(datos);
}

function iniciarEditor(datos) {
    fijarPagina();
    const esquema = datos.esquema;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    let bloques = datos.bloques;
    /** Borrador de las pestañas de la tienda ({ nombre: valor }); null en una página secundaria. */
    let ajustes = null;
    let ajustesTienda = null;
    let imagenes = { ...datos.imagenes };
    let seleccion = null;
    let sucio = false;
    let desplazarA = null;
    let scrollPrevio = 0;
    const historial = [];
    const porRehacer = [];
    let ultimoHistorial = 0;

    // ---------- Referencias ----------
    const q = (selector) => document.querySelector(selector);
    const lista = q('[data-lista-secciones]');
    const vistaLista = q('[data-vista-lista]');
    const vistaAjustes = q('[data-vista-ajustes]');
    const contenedorCampos = q('[data-campos]');
    const tituloAjustes = q('[data-titulo-ajustes]');
    const iframe = q('[data-vista-previa]');
    const formularioVistaPrevia = q('[data-formulario-vista-previa]');
    const cargando = q('[data-cargando]');
    const botonPublicar = q('[data-publicar]');
    const botonDeshacer = q('[data-deshacer]');
    const botonRehacer = q('[data-rehacer]');
    const textoEstado = q('[data-estado]');
    const marco = q('[data-marco]');
    const aviso = q('[data-aviso]');
    const avisoPlan = q('[data-aviso-plan]');
    const dialogoAgregar = q('[data-dialogo-agregar]');
    const dialogoDisenos = q('[data-dialogo-disenos]');
    const formularioAjustes = q('[data-ajustes-tienda]');
    const botonesPestana = [...document.querySelectorAll('[data-pestana]')];

    // ---------- Utilidades ----------
    function el(etiqueta, atributos = {}, ...hijos) {
        const elemento = document.createElement(etiqueta);
        for (const [nombre, valor] of Object.entries(atributos)) {
            if (valor === null || valor === undefined || valor === false) continue;
            if (nombre === 'class') elemento.className = valor;
            else if (nombre === 'text') elemento.textContent = valor;
            else if (nombre.startsWith('on')) elemento.addEventListener(nombre.slice(2), valor);
            else elemento.setAttribute(nombre, valor === true ? '' : String(valor));
        }
        for (const hijo of hijos.flat()) {
            if (hijo !== null && hijo !== undefined && hijo !== false) elemento.append(hijo);
        }
        return elemento;
    }

    function icono(nombre, clase = 'size-5') {
        const plantilla = q('template[data-plantilla-iconos]').content;
        const original = plantilla.querySelector(`[data-icono="${CSS.escape(nombre)}"]`) ?? plantilla.querySelector('[data-icono="alerta"]');
        const svg = original.cloneNode(true);
        svg.removeAttribute('data-icono');
        svg.setAttribute('class', clase);
        return svg;
    }

    const copiar = (valor) => JSON.parse(JSON.stringify(valor));
    const nuevoId = () => (Math.random().toString(36).slice(2) + Math.random().toString(36).slice(2)).slice(0, 10);
    const actual = () => bloques.find((b) => b.id === seleccion) ?? null;

    function mostrarAviso(texto, error = false) {
        aviso.textContent = texto;
        aviso.classList.toggle('bg-red-700', error);
        aviso.classList.toggle('bg-stone-900', !error);
        aviso.hidden = false;
        window.clearTimeout(mostrarAviso.temporizador);
        mostrarAviso.temporizador = window.setTimeout(() => (aviso.hidden = true), error ? 6000 : 3500);
    }

    function estado(texto) {
        textoEstado.textContent = texto;
    }

    // ---------- Plan ----------
    function bloqueadaPorPlan(bloque) {
        const tipo = esquema[bloque.tipo];
        if (tipo.avanzado && !datos.avanzadas) return 'Su plan no incluye esta sección';
        if (tipo.redes && !datos.redes) return 'Su plan no incluye WhatsApp';
        if (bloque.tipo === 'contacto' && !datos.tieneWhatsApp) return 'Falta el teléfono de la tienda';
        return null;
    }

    /** Ids de las secciones visibles que el plan básico deja fuera por número. */
    function fueraDelLimite() {
        if (datos.avanzadas) return new Set();
        const visibles = bloques.filter((b) => b.visible && !bloqueadaPorPlan(b));
        return new Set(visibles.slice(datos.maximoBasico).map((b) => b.id));
    }

    // ---------- Cambios, historial y estado ----------
    function cambiar(mutar, { agrupar = false, repintarLista = true } = {}) {
        const ahora = Date.now();
        if (!agrupar || ahora - ultimoHistorial > 1200) {
            historial.push(instantanea());
            if (historial.length > 60) historial.shift();
        }
        ultimoHistorial = ahora;
        // Un cambio nuevo abre otro camino: lo deshecho ya no se puede rehacer.
        porRehacer.length = 0;
        mutar();
        marcarSucio();
        if (repintarLista) pintarLista();
        programarVistaPrevia();
    }

    function actualizarHistorial() {
        botonDeshacer.disabled = historial.length === 0;
        botonRehacer.disabled = porRehacer.length === 0;
    }

    function marcarSucio() {
        sucio = true;
        botonPublicar.disabled = false;
        actualizarHistorial();
        estado('Cambios sin guardar');
        marcarPestanas();
    }

    /** Todo lo que se puede deshacer: las secciones y las pestañas de la tienda. */
    const instantanea = () => JSON.stringify({ bloques, ajustes });

    /** Pasa un estado de una pila a la otra: deshacer y rehacer son el mismo movimiento al revés. */
    function moverEnHistorial(desde, hacia) {
        if (desde.length === 0) return;
        hacia.push(instantanea());
        const anterior = JSON.parse(desde.pop());
        bloques = anterior.bloques;
        if (ajustesTienda && anterior.ajustes) {
            ajustes = anterior.ajustes;
            ajustesTienda.escribir(ajustes);
        }
        ultimoHistorial = 0;
        if (!actual()) volverALista();
        else pintarAjustes();
        marcarSucio();
        pintarLista();
        programarVistaPrevia(true);
    }

    const deshacer = () => moverEnHistorial(historial, porRehacer);
    const rehacer = () => moverEnHistorial(porRehacer, historial);

    // ---------- Pestañas ----------
    /** Lo último que se guardó, para marcar las pestañas con cambios pendientes. */
    let guardado = { bloques: JSON.stringify(bloques), ajustes: null };

    function mostrarPestana(clave, enfocar = false) {
        if (botonesPestana.length === 0) return;
        botonesPestana.forEach((boton) => {
            const elegida = boton.dataset.pestana === clave;
            boton.setAttribute('aria-selected', elegida ? 'true' : 'false');
            boton.tabIndex = elegida ? 0 : -1;
            if (elegida && enfocar) boton.focus();
        });
        document.querySelectorAll('[data-panel-pestana]').forEach((panel) => (panel.hidden = panel.dataset.panelPestana !== clave));
        const direccion = new URL(window.location.href);
        if (clave === 'secciones') direccion.searchParams.delete('pestana');
        else direccion.searchParams.set('pestana', clave);
        window.history.replaceState(null, '', direccion);
    }

    function marcarPestanas() {
        if (botonesPestana.length === 0) return;
        const conCambios = new Set();
        if (JSON.stringify(bloques) !== guardado.bloques) conCambios.add('secciones');
        if (ajustes && guardado.ajustes) {
            for (const nombre of new Set([...Object.keys(ajustes), ...Object.keys(guardado.ajustes)])) {
                if (ajustes[nombre] !== guardado.ajustes[nombre]) conCambios.add(ajustesTienda.pestanaDe[nombre]);
            }
        }
        botonesPestana.forEach((boton) => (boton.querySelector('[data-marca-cambio]').hidden = !conCambios.has(boton.dataset.pestana)));
    }

    botonesPestana.forEach((boton, i) => {
        boton.addEventListener('click', () => mostrarPestana(boton.dataset.pestana));
        // Flechas, Inicio y Fin recorren las pestañas, como en cualquier lista de pestañas.
        boton.addEventListener('keydown', (evento) => {
            const destino = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: botonesPestana.length - 1 }[evento.key];
            if (destino === undefined) return;
            evento.preventDefault();
            mostrarPestana(botonesPestana[(destino + botonesPestana.length) % botonesPestana.length].dataset.pestana, true);
        });
    });

    if (formularioAjustes) {
        ajustesTienda = iniciarAjustesTienda({
            formulario: formularioAjustes,
            csrf,
            urlLogo: datos.urls.logo,
            avisar: mostrarAviso,
            alCambiar: (nuevos, { agrupar }) => cambiar(() => (ajustes = nuevos), { agrupar, repintarLista: false }),
        });
        ajustes = ajustesTienda.leer();
        guardado.ajustes = { ...ajustes };
    }

    // ---------- Lista de secciones ----------
    function resumen(bloque) {
        const a = bloque.ajustes;
        const candidatos = [a.titulo, a.antetitulo, a.diapositivas?.[0]?.titulo, a.textos?.[0]?.texto, a.elementos?.[0]?.titulo];
        return candidatos.find((texto) => typeof texto === 'string' && texto.trim() !== '') ?? esquema[bloque.tipo].descripcion;
    }

    let arrastrado = null;

    function pintarLista() {
        const fuera = fueraDelLimite();
        lista.replaceChildren(
            ...bloques.map((bloque, indice) => {
                const tipo = esquema[bloque.tipo];
                const bloqueo = bloqueadaPorPlan(bloque) ?? (fuera.has(bloque.id) ? `Su plan muestra hasta ${datos.maximoBasico} secciones` : null);
                const elegido = bloque.id === seleccion;

                const item = el(
                    'li',
                    {
                        'data-id': bloque.id,
                        draggable: 'true',
                        class: `group flex items-center gap-2 rounded-xl px-2 py-2 ring-1 transition ${elegido ? 'bg-marca-50 ring-marca-300' : 'bg-white ring-transparent hover:bg-stone-50 hover:ring-stone-200'} ${bloque.visible ? '' : 'opacity-55'}`,
                    },
                    el('span', { class: 'cursor-grab text-stone-300 group-hover:text-stone-500 active:cursor-grabbing', 'aria-hidden': 'true' }, icono('arrastrar', 'size-4')),
                    el('span', { class: 'grid size-9 shrink-0 place-items-center rounded-lg bg-stone-100 text-stone-600' }, icono(tipo.icono, 'size-4.5')),
                    el(
                        'button',
                        { type: 'button', class: 'min-w-0 flex-1 text-left', onclick: () => abrirAjustes(bloque.id, true) },
                        el('span', { class: 'block truncate text-sm font-semibold text-stone-900', text: tipo.nombre }),
                        el('span', { class: `block truncate text-xs ${bloqueo ? 'text-amber-700' : 'text-stone-500'}`, text: bloqueo ?? resumen(bloque) }),
                    ),
                    el(
                        'span',
                        { class: 'flex shrink-0 items-center opacity-100 sm:opacity-0 sm:group-hover:opacity-100 sm:group-focus-within:opacity-100' },
                        botonIcono(indice === 0 ? null : 'arriba', 'Subir', () => mover(indice, indice - 1)),
                        botonIcono(indice === bloques.length - 1 ? null : 'abajo', 'Bajar', () => mover(indice, indice + 1)),
                        botonIcono(bloque.visible ? 'ojo' : 'ojo-tachado', bloque.visible ? 'Ocultar' : 'Mostrar', () =>
                            cambiar(() => (bloque.visible = !bloque.visible)),
                        ),
                    ),
                );

                item.addEventListener('dragstart', (evento) => {
                    arrastrado = bloque.id;
                    evento.dataTransfer.effectAllowed = 'move';
                    evento.dataTransfer.setData('text/plain', bloque.id);
                    item.classList.add('opacity-40');
                });
                item.addEventListener('dragend', () => {
                    arrastrado = null;
                    lista.querySelectorAll('li').forEach((li) => li.classList.remove('opacity-40', 'border-t-2', 'border-b-2', 'border-marca-500'));
                });
                item.addEventListener('dragover', (evento) => {
                    if (!arrastrado || arrastrado === bloque.id) return;
                    evento.preventDefault();
                    const caja = item.getBoundingClientRect();
                    const antes = evento.clientY < caja.top + caja.height / 2;
                    item.classList.add('border-marca-500');
                    item.classList.toggle('border-t-2', antes);
                    item.classList.toggle('border-b-2', !antes);
                });
                item.addEventListener('dragleave', () => item.classList.remove('border-t-2', 'border-b-2', 'border-marca-500'));
                item.addEventListener('drop', (evento) => {
                    evento.preventDefault();
                    const desde = bloques.findIndex((b) => b.id === arrastrado);
                    const caja = item.getBoundingClientRect();
                    let hasta = indice + (evento.clientY < caja.top + caja.height / 2 ? 0 : 1);
                    if (desde < hasta) hasta -= 1;
                    if (desde !== -1 && desde !== hasta) mover(desde, hasta);
                });

                return item;
            }),
        );

        if (bloques.length === 0) {
            lista.append(el('li', { class: 'px-3 py-10 text-center text-sm text-stone-500', text: 'Su página no tiene secciones. Agregue una o elija un diseño listo.' }));
        }

        const mensajes = [];
        if (!datos.avanzadas) mensajes.push(`Su plan incluye las secciones básicas y muestra hasta ${datos.maximoBasico}. Las demás se activan con un plan superior.`);
        avisoPlan.textContent = mensajes.join(' ');
        avisoPlan.classList.toggle('hidden', mensajes.length === 0);
    }

    function botonIcono(nombre, etiqueta, accion) {
        if (!nombre) return el('span', { class: 'size-7' });
        return el(
            'button',
            { type: 'button', class: 'grid size-7 place-items-center rounded-md text-stone-400 hover:bg-white hover:text-stone-900', title: etiqueta, 'aria-label': etiqueta, onclick: accion },
            icono(nombre, 'size-4'),
        );
    }

    function mover(desde, hasta) {
        if (hasta < 0 || hasta >= bloques.length) return;
        cambiar(() => {
            const [bloque] = bloques.splice(desde, 1);
            bloques.splice(hasta, 0, bloque);
        });
    }

    // ---------- Ajustes de una sección ----------
    function abrirAjustes(id, desplazar) {
        seleccion = id;
        vistaLista.hidden = true;
        vistaAjustes.hidden = false;
        pintarAjustes();
        pintarLista();
        resaltarEnVistaPrevia(desplazar);
    }

    function volverALista() {
        seleccion = null;
        vistaAjustes.hidden = true;
        vistaLista.hidden = false;
        pintarLista();
        resaltarEnVistaPrevia(false);
    }

    function pintarAjustes() {
        const bloque = actual();
        if (!bloque) return;
        const tipo = esquema[bloque.tipo];
        tituloAjustes.textContent = tipo.nombre;
        const desplazamiento = contenedorCampos.scrollTop;

        const campos = [];
        const bloqueo = bloqueadaPorPlan(bloque);
        if (bloqueo) {
            campos.push(el('p', { class: 'rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-900 ring-1 ring-amber-200', text: `${bloqueo}: se guarda, pero sus compradores no la ven.` }));
        }
        for (const [nombre, definicion] of Object.entries(tipo.campos)) {
            if (!cumpleCondicion(definicion, bloque.ajustes)) continue;
            campos.push(
                campo(definicion, bloque.ajustes[nombre], (valor, opciones = {}) => {
                    cambiar(() => (bloque.ajustes[nombre] = valor), { agrupar: opciones.agrupar, repintarLista: !opciones.agrupar });
                    if (opciones.repintar || Object.values(tipo.campos).some((c) => c.si && nombre in c.si)) pintarAjustes();
                }, bloque.tipo, nombre),
            );
        }
        contenedorCampos.replaceChildren(...campos);
        contenedorCampos.scrollTop = desplazamiento;
    }

    function cumpleCondicion(definicion, ajustes) {
        return !definicion.si || Object.entries(definicion.si).every(([campo, valor]) => ajustes[campo] === valor);
    }

    let contadorCampos = 0;

    /** Un campo del esquema con su etiqueta. alCambiar(valor, {agrupar, repintar}). */
    function campo(definicion, valor, alCambiar, tipoBloque, nombreCampo) {
        const id = `campo-${++contadorCampos}`;
        const control = control_(definicion, valor, alCambiar, id, tipoBloque, nombreCampo);
        const sinEtiqueta = ['bandera', 'lista'].includes(definicion.tipo);
        return el(
            'div',
            { class: 'space-y-1.5' },
            sinEtiqueta ? null : el('label', { for: id, class: 'block text-xs font-semibold text-stone-700', text: definicion.etiqueta }),
            control,
            definicion.ayuda ? el('p', { class: 'text-xs text-stone-500', text: definicion.ayuda }) : null,
        );
    }

    const claseEntrada = 'block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-stone-900 ring-1 ring-stone-300 ring-inset focus:ring-2 focus:ring-marca-500 focus:outline-none';

    function control_(definicion, valor, alCambiar, id, tipoBloque, nombreCampo) {
        switch (definicion.tipo) {
            case 'texto':
            case 'parrafo': {
                const entrada = el(definicion.tipo === 'texto' ? 'input' : 'textarea', {
                    id,
                    class: claseEntrada,
                    maxlength: definicion.max,
                    rows: definicion.tipo === 'parrafo' ? 4 : null,
                    type: definicion.tipo === 'texto' ? 'text' : null,
                });
                entrada.value = valor ?? '';
                entrada.addEventListener('input', () => alCambiar(entrada.value, { agrupar: true }));
                entrada.addEventListener('change', () => pintarLista());
                return entrada;
            }
            case 'opcion': {
                const opciones = Object.entries(definicion.opciones);
                if (opciones.length <= 3) {
                    return el(
                        'div',
                        { id, class: `grid gap-1 rounded-lg bg-stone-100 p-1 ${opciones.length === 2 ? 'grid-cols-2' : 'grid-cols-3'}`, role: 'radiogroup' },
                        ...opciones.map(([clave, etiqueta]) =>
                            el('button', {
                                type: 'button',
                                role: 'radio',
                                'aria-checked': clave === valor ? 'true' : 'false',
                                class: 'rounded-md px-2 py-1.5 text-xs font-semibold text-stone-600 aria-checked:bg-white aria-checked:text-stone-900 aria-checked:shadow-suave',
                                text: etiqueta,
                                onclick: () => alCambiar(clave, { repintar: true }),
                            }),
                        ),
                    );
                }
                const selector = el('select', { id, class: claseEntrada }, ...opciones.map(([clave, etiqueta]) => el('option', { value: clave, text: etiqueta, selected: clave === valor })));
                selector.addEventListener('change', () => alCambiar(selector.value, { repintar: true }));
                return selector;
            }
            case 'esquema': {
                const muestras = {
                    claro: ['#fbfaf7', '#1c1917'],
                    blanco: ['#ffffff', '#1c1917'],
                    tenue: [mezclar(datos.colores.primario, 0.1), '#1c1917'],
                    color: [datos.colores.primario, '#ffffff'],
                    acento: [datos.colores.secundario, '#1c1917'],
                    oscuro: ['#0c0a09', '#ffffff'],
                };
                return el(
                    'div',
                    { id, class: 'grid grid-cols-3 gap-2', role: 'radiogroup' },
                    ...Object.entries(datos.esquemas).map(([clave, etiqueta]) => {
                        const muestra = el('span', { class: 'grid h-9 place-items-center rounded-md text-xs font-bold ring-1 ring-stone-900/10', text: 'Aa' });
                        muestra.style.backgroundColor = muestras[clave][0];
                        muestra.style.color = muestras[clave][1];
                        return el(
                            'button',
                            {
                                type: 'button',
                                role: 'radio',
                                'aria-checked': clave === valor ? 'true' : 'false',
                                class: 'rounded-lg p-1 text-left ring-1 ring-stone-200 aria-checked:ring-2 aria-checked:ring-marca-600',
                                title: etiqueta,
                                onclick: () => alCambiar(clave, { repintar: true }),
                            },
                            muestra,
                            el('span', { class: 'mt-1 block truncate px-0.5 text-[11px] text-stone-600', text: etiqueta }),
                        );
                    }),
                );
            }
            case 'bandera': {
                const casilla = el('input', { type: 'checkbox', id, class: 'peer sr-only', checked: valor === true });
                casilla.addEventListener('change', () => alCambiar(casilla.checked, { repintar: true }));
                return el(
                    'label',
                    { for: id, class: 'flex cursor-pointer items-center justify-between gap-3' },
                    el('span', { class: 'text-xs font-semibold text-stone-700', text: definicion.etiqueta }),
                    casilla,
                    el('span', {
                        class: 'relative h-6 w-11 shrink-0 rounded-full bg-stone-300 transition peer-checked:bg-marca-600 peer-focus-visible:ring-2 peer-focus-visible:ring-marca-500 after:absolute after:top-0.5 after:left-0.5 after:size-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-5',
                        'aria-hidden': 'true',
                    }),
                );
            }
            case 'numero': {
                const salida = el('output', { for: id, class: 'w-12 shrink-0 text-right text-xs font-semibold tabular-nums text-stone-700', text: `${valor}${definicion.unidad ?? ''}` });
                const rango = el('input', { type: 'range', id, min: definicion.min, max: definicion.max, step: definicion.paso ?? 1, class: 'min-w-0 flex-1 accent-marca-600' });
                rango.value = valor;
                rango.addEventListener('input', () => {
                    salida.textContent = `${rango.value}${definicion.unidad ?? ''}`;
                    alCambiar(Number(rango.value), { agrupar: true });
                });
                return el('div', { class: 'flex items-center gap-3' }, rango, salida);
            }
            case 'imagen':
                return controlImagen(valor, alCambiar, id, tipoBloque);
            case 'enlace':
                return controlEnlace(valor, alCambiar, id);
            case 'icono':
                return el(
                    'div',
                    { id, class: 'grid grid-cols-8 gap-1', role: 'radiogroup' },
                    ...Object.entries(datos.iconos).map(([clave, etiqueta]) =>
                        el(
                            'button',
                            {
                                type: 'button',
                                role: 'radio',
                                'aria-checked': clave === valor ? 'true' : 'false',
                                title: etiqueta,
                                'aria-label': etiqueta,
                                class: 'grid aspect-square place-items-center rounded-md text-stone-500 ring-1 ring-stone-200 hover:text-stone-900 aria-checked:bg-marca-50 aria-checked:text-marca-800 aria-checked:ring-2 aria-checked:ring-marca-600',
                                onclick: () => alCambiar(clave, { repintar: true }),
                            },
                            icono(clave, 'size-4.5'),
                        ),
                    ),
                );
            case 'categoria': {
                const selector = el(
                    'select',
                    { id, class: claseEntrada },
                    el('option', { value: '', text: datos.categorias.length ? 'Elija una categoría' : 'Todavía no tiene categorías' }),
                    ...datos.categorias.map((c) => el('option', { value: c.id, text: c.nombre, selected: c.id === valor })),
                );
                selector.addEventListener('change', () => alCambiar(selector.value === '' ? null : Number(selector.value)));
                return selector;
            }
            case 'productos':
                return controlProductos(valor ?? [], alCambiar, id, definicion.max);
            case 'fecha': {
                const entrada = el('input', { type: 'datetime-local', id, class: claseEntrada });
                entrada.value = valor ?? '';
                entrada.addEventListener('change', () => alCambiar(entrada.value === '' ? null : entrada.value));
                return entrada;
            }
            case 'lista':
                return controlLista(definicion, valor ?? [], alCambiar, tipoBloque, nombreCampo);
            default:
                return el('p', { class: 'text-xs text-stone-500', text: 'Campo no disponible.' });
        }
    }

    function mezclar(hex, proporcion) {
        const canal = (i) => Math.round(parseInt(hex.slice(i, i + 2), 16) * proporcion + 251 * (1 - proporcion));
        return `rgb(${canal(1)}, ${canal(3)}, ${canal(5)})`;
    }

    function controlImagen(valor, alCambiar, id, tipoBloque) {
        const archivo = el('input', { type: 'file', id, accept: 'image/jpeg,image/png,image/webp', class: 'sr-only' });
        const estadoSubida = el('p', { class: 'text-xs text-stone-500', 'aria-live': 'polite' });
        archivo.addEventListener('change', async () => {
            const elegido = archivo.files?.[0];
            // Vaciar el campo deja volver a elegir el mismo archivo después de cancelar.
            archivo.value = '';
            if (!elegido) return;
            // Antes de subir, el recorte. Portada y carrusel son anchos; lo demás, como venga.
            const recortado = await recortarImagen(elegido, ['portada', 'carrusel'].includes(tipoBloque) ? 'ancha' : 'original');
            if (!recortado) return;
            estadoSubida.textContent = 'Subiendo…';
            try {
                const publicId = await subirImagen(recortado);
                estadoSubida.textContent = '';
                alCambiar(publicId, { repintar: true });
            } catch (error) {
                estadoSubida.textContent = error.message;
            }
        });

        const vista = valor && imagenes[valor]
            ? el('img', { src: imagenes[valor], alt: '', class: 'aspect-video w-full rounded-lg object-cover ring-1 ring-stone-200' })
            : el('div', { class: 'grid aspect-video w-full place-items-center rounded-lg bg-stone-100 text-stone-400 ring-1 ring-stone-200' }, icono('foto', 'size-7'));

        return el(
            'div',
            { class: 'space-y-2' },
            vista,
            el(
                'div',
                { class: 'flex gap-2' },
                archivo,
                el('label', { for: id, class: 'boton boton-secundario boton-chico flex-1 cursor-pointer justify-center', text: valor ? 'Cambiar imagen' : 'Subir imagen' }),
                valor ? el('button', { type: 'button', class: 'boton boton-secundario boton-chico', text: 'Quitar', onclick: () => alCambiar(null, { repintar: true }) }) : null,
            ),
            estadoSubida,
        );
    }

    async function subirImagen(archivo) {
        if (archivo.size > 5 * 1024 * 1024) {
            throw new Error('La imagen debe pesar como máximo 5 MB.');
        }
        const formulario = new FormData();
        formulario.append('imagen', archivo);
        const respuesta = await fetch(datos.urls.imagenes, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
            body: formulario,
            credentials: 'same-origin',
        });
        const cuerpo = await respuesta.json().catch(() => ({}));
        if (!respuesta.ok) {
            throw new Error(primerError(cuerpo) ?? 'No pudimos subir la imagen.');
        }
        imagenes[cuerpo.public_id] = cuerpo.url;
        return cuerpo.public_id;
    }

    function controlEnlace(valor, alCambiar, id) {
        valor = valor ?? '';
        const externo = valor.startsWith('https://');
        const selector = el(
            'select',
            { id, class: claseEntrada },
            el('option', { value: '', text: 'Sin enlace' }),
            el(
                'optgroup',
                { label: 'Tienda' },
                el('option', { value: 'catalogo', text: 'Todos los productos' }),
                el('option', { value: 'ofertas', text: 'Productos en oferta' }),
                el('option', { value: 'inicio', text: 'Página de inicio' }),
                datos.tieneWhatsApp ? el('option', { value: 'whatsapp', text: 'Escribir por WhatsApp' }) : null,
            ),
            grupoOpciones('Categorías', 'categoria', datos.categorias),
            grupoOpciones('Páginas', 'pagina', datos.paginas),
            grupoOpciones('Productos', 'producto', datos.productos),
            el('optgroup', { label: 'Otro sitio' }, el('option', { value: '__externo', text: 'Otra dirección (https://…)' })),
        );
        selector.value = externo ? '__externo' : valor;
        if (selector.value !== (externo ? '__externo' : valor)) selector.value = '';

        const direccion = el('input', { type: 'url', class: `${claseEntrada} mt-2`, placeholder: 'https://…', maxlength: 255, 'aria-label': 'Dirección del enlace', hidden: !externo });
        direccion.value = externo ? valor : '';

        selector.addEventListener('change', () => {
            if (selector.value === '__externo') {
                direccion.hidden = false;
                direccion.focus();
                return;
            }
            direccion.hidden = true;
            alCambiar(selector.value);
        });
        direccion.addEventListener('change', () => {
            const texto = direccion.value.trim();
            if (texto !== '' && !texto.startsWith('https://')) {
                mostrarAviso('La dirección debe empezar con https://', true);
                return;
            }
            alCambiar(texto);
        });

        return el('div', {}, selector, direccion);
    }

    function grupoOpciones(etiqueta, prefijo, elementos) {
        if (!elementos.length) return null;
        return el('optgroup', { label: etiqueta }, ...elementos.map((e) => el('option', { value: `${prefijo}:${e.id}`, text: e.nombre })));
    }

    function controlProductos(elegidos, alCambiar, id, maximo) {
        const nombres = new Map(datos.productos.map((p) => [p.id, p.nombre]));
        const quitar = (pid) => alCambiar(elegidos.filter((x) => x !== pid), { repintar: true });
        const subir = (i) => {
            if (i === 0) return;
            const nuevos = [...elegidos];
            [nuevos[i - 1], nuevos[i]] = [nuevos[i], nuevos[i - 1]];
            alCambiar(nuevos, { repintar: true });
        };

        const buscador = el('input', { type: 'search', id, class: claseEntrada, placeholder: elegidos.length >= maximo ? `Máximo ${maximo} productos` : 'Buscar un producto para agregar', disabled: elegidos.length >= maximo });
        const resultados = el('ul', { class: 'mt-1 max-h-48 overflow-y-auto rounded-lg ring-1 ring-stone-200 empty:hidden' });
        buscador.addEventListener('input', () => {
            const texto = buscador.value.trim().toLowerCase();
            const coincidencias = texto.length < 1 ? [] : datos.productos.filter((p) => !elegidos.includes(p.id) && p.nombre.toLowerCase().includes(texto)).slice(0, 8);
            resultados.replaceChildren(
                ...coincidencias.map((p) =>
                    el('li', {}, el('button', { type: 'button', class: 'block w-full px-3 py-2 text-left text-sm hover:bg-stone-50', text: p.nombre, onclick: () => alCambiar([...elegidos, p.id], { repintar: true }) })),
                ),
            );
        });

        return el(
            'div',
            { class: 'space-y-2' },
            elegidos.length
                ? el(
                      'ol',
                      { class: 'space-y-1' },
                      ...elegidos.map((pid, i) =>
                          el(
                              'li',
                              { class: 'flex items-center gap-2 rounded-lg bg-stone-50 px-2 py-1.5 text-sm ring-1 ring-stone-200' },
                              el('span', { class: 'min-w-0 flex-1 truncate', text: nombres.get(pid) ?? `Producto ${pid}` }),
                              botonIcono(i === 0 ? null : 'arriba', 'Subir', () => subir(i)),
                              botonIcono('cerrar', 'Quitar', () => quitar(pid)),
                          ),
                      ),
                  )
                : el('p', { class: 'text-xs text-stone-500', text: 'Todavía no eligió productos.' }),
            buscador,
            resultados,
        );
    }

    function controlLista(definicion, elementos, alCambiar, tipoBloque, nombreCampo) {
        const plantilla = datos.elementos[tipoBloque]?.[nombreCampo] ?? {};
        const actualizar = (nuevos, opciones = {}) => alCambiar(nuevos, opciones);

        const tarjetas = elementos.map((elemento, i) => {
            const titulo = Object.values(elemento).find((v) => typeof v === 'string' && v.trim() !== '' && !v.startsWith('tiendas/')) ?? `${definicion.elemento} ${i + 1}`;
            const subcampos = Object.entries(definicion.campos).map(([sub, subdef]) =>
                campo(subdef, elemento[sub], (valor, opciones = {}) => {
                    const nuevos = copiar(elementos);
                    nuevos[i][sub] = valor;
                    actualizar(nuevos, opciones);
                }, tipoBloque),
            );
            return el(
                'details',
                { class: 'group rounded-lg ring-1 ring-stone-200', open: elementos.length === 1 ? true : null },
                el(
                    'summary',
                    { class: 'flex cursor-pointer list-none items-center gap-2 px-3 py-2 text-sm font-medium [&::-webkit-details-marker]:hidden' },
                    el('span', { class: 'min-w-0 flex-1 truncate', text: titulo }),
                    botonIcono(i === 0 ? null : 'arriba', 'Subir', (e) => {
                        e.preventDefault();
                        const nuevos = copiar(elementos);
                        [nuevos[i - 1], nuevos[i]] = [nuevos[i], nuevos[i - 1]];
                        actualizar(nuevos, { repintar: true });
                    }),
                    elementos.length > (definicion.min ?? 0)
                        ? botonIcono('basura', 'Quitar', (e) => {
                              e.preventDefault();
                              actualizar(elementos.filter((_, j) => j !== i), { repintar: true });
                          })
                        : null,
                ),
                el('div', { class: 'space-y-4 border-t border-stone-100 p-3' }, ...subcampos),
            );
        });

        return el(
            'div',
            { class: 'space-y-2' },
            el('p', { class: 'text-xs font-semibold text-stone-700', text: `${definicion.etiqueta} (${elementos.length} de ${definicion.max})` }),
            ...tarjetas,
            elementos.length < definicion.max
                ? el(
                      'button',
                      {
                          type: 'button',
                          class: 'flex w-full items-center justify-center gap-1.5 rounded-lg border border-dashed border-stone-300 px-3 py-2 text-xs font-semibold text-stone-600 hover:border-marca-400 hover:text-marca-800',
                          onclick: () => actualizar([...copiar(elementos), copiar(plantilla)], { repintar: true }),
                      },
                      icono('mas', 'size-4'),
                      `Agregar ${definicion.elemento.toLowerCase()}`,
                  )
                : null,
        );
    }

    // ---------- Agregar, duplicar, eliminar ----------
    function agregar(tipo) {
        const nuevo = { id: nuevoId(), tipo, visible: true, ajustes: copiar(datos.defectos[tipo]) };
        const indice = seleccion ? bloques.findIndex((b) => b.id === seleccion) + 1 : bloques.length;
        if (bloques.length >= datos.maximo) {
            mostrarAviso(`La página admite hasta ${datos.maximo} secciones.`, true);
            return;
        }
        cambiar(() => bloques.splice(indice, 0, nuevo));
        dialogoAgregar.close();
        desplazarA = nuevo.id;
        abrirAjustes(nuevo.id, false);
    }

    function duplicar() {
        const bloque = actual();
        if (!bloque || bloques.length >= datos.maximo) return;
        const copia = { ...copiar(bloque), id: nuevoId() };
        cambiar(() => bloques.splice(bloques.indexOf(bloque) + 1, 0, copia));
        desplazarA = copia.id;
        abrirAjustes(copia.id, false);
        mostrarAviso('Sección duplicada.');
    }

    async function eliminar() {
        const bloque = actual();
        if (!bloque) return;
        const seguro = await confirmar({
            titulo: `¿Eliminar la sección «${esquema[bloque.tipo].nombre}»?`,
            texto: 'Puede deshacerlo antes de guardar.',
            tipo: 'peligro',
            aceptar: 'Sí, eliminar',
        });
        if (!seguro) return;
        cambiar(() => (bloques = bloques.filter((b) => b.id !== bloque.id)));
        volverALista();
    }

    function pintarTipos() {
        q('[data-tipos]').replaceChildren(
            ...Object.entries(esquema).map(([clave, tipo]) => {
                const bloqueado = (tipo.avanzado && !datos.avanzadas) || (tipo.redes && !datos.redes);
                return el(
                    'li',
                    {},
                    el(
                        'button',
                        {
                            type: 'button',
                            class: 'group flex h-full w-full gap-3 rounded-xl p-4 text-left ring-1 ring-stone-200 transition hover:-translate-y-0.5 hover:shadow-elevada hover:ring-marca-300',
                            onclick: () => agregar(clave),
                        },
                        el('span', { class: 'grid size-11 shrink-0 place-items-center rounded-xl bg-marca-50 text-marca-700 group-hover:bg-marca-600 group-hover:text-white' }, icono(tipo.icono, 'size-5.5')),
                        el(
                            'span',
                            { class: 'min-w-0' },
                            el('span', { class: 'flex items-center gap-1.5 text-sm font-semibold text-stone-900' }, tipo.nombre, bloqueado ? icono('candado', 'size-3.5 text-amber-600') : null),
                            el('span', { class: 'mt-1 block text-xs leading-relaxed text-stone-500', text: bloqueado ? `${tipo.descripcion} Requiere un plan superior para mostrarse.` : tipo.descripcion }),
                        ),
                    ),
                );
            }),
        );
    }

    function pintarDisenos() {
        q('[data-disenos]').replaceChildren(
            ...Object.values(datos.disenos).map((diseno) =>
                el(
                    'li',
                    {},
                    el(
                        'button',
                        {
                            type: 'button',
                            class: 'flex h-full w-full flex-col gap-3 rounded-xl p-4 text-left ring-1 ring-stone-200 transition hover:-translate-y-0.5 hover:shadow-elevada hover:ring-marca-300',
                            onclick: async () => {
                                const seguro = await confirmar({
                                    titulo: `¿Usar el diseño «${diseno.nombre}»?`,
                                    texto: 'Reemplaza las secciones del borrador; puede deshacerlo.',
                                    aceptar: 'Sí, usarlo',
                                });
                                if (!seguro) return;
                                cambiar(() => (bloques = copiar(diseno.bloques).map((b) => ({ ...b, id: nuevoId() }))));
                                dialogoDisenos.close();
                                volverALista();
                                window.setTimeout(() => iframe.contentWindow?.scrollTo(0, 0), 900);
                            },
                        },
                        el(
                            'span',
                            { class: 'flex flex-col gap-1 rounded-lg bg-stone-100 p-2' },
                            ...diseno.bloques.slice(0, 5).map((b) => el('span', { class: 'flex items-center gap-1.5 rounded bg-white px-2 py-1 text-[11px] text-stone-600' }, icono(esquema[b.tipo].icono, 'size-3.5'), esquema[b.tipo].nombre)),
                        ),
                        el('span', { class: 'text-sm font-semibold text-stone-900', text: diseno.nombre }),
                        el('span', { class: 'text-xs leading-relaxed text-stone-500', text: diseno.descripcion }),
                    ),
                ),
            ),
        );
    }

    // ---------- Vista previa ----------
    let temporizadorVistaPrevia;

    function programarVistaPrevia(inmediato = false) {
        window.clearTimeout(temporizadorVistaPrevia);
        temporizadorVistaPrevia = window.setTimeout(enviarVistaPrevia, inmediato ? 0 : 650);
    }

    function enviarVistaPrevia() {
        try {
            scrollPrevio = iframe.contentWindow?.scrollY ?? 0;
        } catch {
            scrollPrevio = 0;
        }
        formularioVistaPrevia.querySelector('[name="bloques"]').value = JSON.stringify(bloques);
        formularioVistaPrevia.querySelectorAll('[data-borrador-ajuste]').forEach((campo) => campo.remove());
        for (const [nombre, valor] of Object.entries(ajustes ?? {})) {
            formularioVistaPrevia.append(el('input', { type: 'hidden', name: nombre, value: valor, 'data-borrador-ajuste': true }));
        }
        cargando.classList.replace('hidden', 'flex');
        formularioVistaPrevia.submit();
    }

    iframe.addEventListener('load', () => {
        cargando.classList.replace('flex', 'hidden');
        let documento;
        try {
            documento = iframe.contentDocument;
        } catch {
            return;
        }
        if (!documento?.body) return;

        iframe.contentWindow.scrollTo(0, scrollPrevio);
        // En la vista previa nada navega: un clic elige la sección.
        documento.addEventListener(
            'click',
            (evento) => {
                if (evento.target.closest('a, button[type="submit"], input[type="submit"]')) evento.preventDefault();
                const seccion = evento.target.closest('[data-bloque]');
                if (seccion) {
                    mostrarPestana('secciones');
                    abrirAjustes(seccion.dataset.bloque, false);
                }
            },
            true,
        );
        documento.addEventListener('submit', (evento) => evento.preventDefault(), true);

        if (desplazarA) {
            seleccion = desplazarA;
            desplazarA = null;
            resaltarEnVistaPrevia(true);
        } else {
            resaltarEnVistaPrevia(false);
        }
    });

    function resaltarEnVistaPrevia(desplazar) {
        let documento;
        try {
            documento = iframe.contentDocument;
        } catch {
            return;
        }
        if (!documento) return;
        documento.querySelectorAll('.seccion-elegida').forEach((s) => s.classList.remove('seccion-elegida'));
        if (!seleccion) return;
        const seccion = documento.querySelector(`[data-bloque="${CSS.escape(seleccion)}"]`);
        if (!seccion) return;
        seccion.classList.add('seccion-elegida');
        if (!desplazar) return;
        // Solo se desplaza la ventana de la vista previa. scrollIntoView corría también la
        // página del editor (dejaba el encabezado fuera y un espacio en blanco abajo).
        const ventana = iframe.contentWindow;
        const encabezadoFijo = [...documento.querySelectorAll('header[data-encabezado]')].find((h) => ventana.getComputedStyle(h).position === 'sticky');
        const margen = encabezadoFijo ? encabezadoFijo.getBoundingClientRect().height : 0;
        ventana.scrollTo({ top: Math.max(0, seccion.getBoundingClientRect().top + ventana.scrollY - margen), behavior: 'smooth' });
    }

    document.querySelectorAll('[data-dispositivo]').forEach((boton) => {
        boton.addEventListener('click', () => {
            const movil = boton.dataset.dispositivo === 'movil';
            document.querySelectorAll('[data-dispositivo]').forEach((b) => b.setAttribute('aria-pressed', b === boton ? 'true' : 'false'));
            marco.classList.toggle('max-w-[390px]', movil);
            marco.classList.toggle('max-h-[844px]', movil);
            marco.classList.toggle('rounded-[2rem]', movil);
            marco.classList.toggle('ring-8', movil);
            marco.classList.toggle('ring-stone-900', movil);
        });
    });

    // ---------- Guardar y aplicar cambios ----------
    async function publicar() {
        botonPublicar.disabled = true;
        estado('Guardando…');
        try {
            const respuesta = await fetch(datos.urls.guardar, {
                method: 'PUT',
                headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json', 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
                body: new URLSearchParams([['bloques', JSON.stringify(bloques)], ...Object.entries(ajustes ?? {})]),
                credentials: 'same-origin',
            });
            const cuerpo = await respuesta.json().catch(() => ({}));
            if (!respuesta.ok) {
                if (respuesta.status === 422) senalarError(cuerpo);
                throw new Error(respuesta.status === 419 ? 'Su sesión expiró. Recargue la página para seguir.' : (primerError(cuerpo) ?? 'No pudimos guardar los cambios. Intente de nuevo.'));
            }
            bloques = cuerpo.bloques;
            guardado = { bloques: JSON.stringify(bloques), ajustes: ajustes ? { ...ajustes } : null };
            marcarPestanas();
            imagenes = { ...imagenes, ...cuerpo.imagenes };
            sucio = false;
            estado('Cambios aplicados');
            mostrarAviso(cuerpo.mensaje ?? 'Cambios guardados.');
            if (!actual()) volverALista();
            pintarLista();
        } catch (error) {
            botonPublicar.disabled = false;
            estado('Cambios sin guardar');
            mostrarAviso(error.message, true);
        }
    }

    /** Un error de una pestaña de la tienda: la abre y marca el campo. */
    function senalarError(cuerpo) {
        const [clave, mensajes] = Object.entries(cuerpo?.errors ?? {})[0] ?? [];
        if (!clave || !ajustesTienda) return;
        const encontrado = ajustesTienda.mostrarError(clave, mensajes[0]);
        if (!encontrado) return;
        if (encontrado.pestana) mostrarPestana(encontrado.pestana);
        encontrado.campo.focus();
    }

    function primerError(cuerpo) {
        const errores = cuerpo?.errors ? Object.values(cuerpo.errors).flat() : [];
        return errores[0] ?? cuerpo?.mensaje ?? cuerpo?.message ?? null;
    }

    // ---------- Eventos generales ----------
    botonPublicar.addEventListener('click', publicar);
    botonDeshacer.addEventListener('click', deshacer);
    botonRehacer.addEventListener('click', rehacer);
    q('[data-volver-lista]').addEventListener('click', volverALista);
    q('[data-duplicar-actual]').addEventListener('click', duplicar);
    q('[data-eliminar-actual]').addEventListener('click', eliminar);
    q('[data-abrir-agregar]').addEventListener('click', () => dialogoAgregar.showModal());
    q('[data-abrir-disenos]').addEventListener('click', () => dialogoDisenos.showModal());
    document.querySelectorAll('[data-cerrar-dialogo]').forEach((boton) => boton.addEventListener('click', () => boton.closest('dialog').close()));
    [dialogoAgregar, dialogoDisenos].forEach((dialogo) =>
        dialogo.addEventListener('click', (evento) => {
            if (evento.target === dialogo) dialogo.close();
        }),
    );

    document.addEventListener('keydown', (evento) => {
        const escribiendo = evento.target.closest('input, textarea, select');
        const tecla = evento.key.toLowerCase();
        if ((evento.ctrlKey || evento.metaKey) && !escribiendo && (tecla === 'y' || (tecla === 'z' && evento.shiftKey))) {
            evento.preventDefault();
            rehacer();
        } else if ((evento.ctrlKey || evento.metaKey) && tecla === 'z' && !escribiendo) {
            evento.preventDefault();
            deshacer();
        }
        if ((evento.ctrlKey || evento.metaKey) && evento.key.toLowerCase() === 's') {
            evento.preventDefault();
            if (sucio) publicar();
        }
    });

    window.addEventListener('beforeunload', (evento) => {
        if (sucio) evento.preventDefault();
    });

    pintarLista();
    pintarTipos();
    pintarDisenos();
    enviarVistaPrevia();
}
