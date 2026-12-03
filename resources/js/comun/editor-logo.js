/**
 * Editor del logo de la tienda, en el navegador y sin dependencias. Al elegir
 * el archivo (o al pulsar «Ajustar el logo actual») se abre un <canvas> donde
 * se quitan los márgenes vacíos, se acerca, se mueve y se gira. Lo que se sube
 * es un PNG nuevo con el recorte aplicado: PNG y no JPEG, para que un logo con
 * fondo transparente lo conserve. El servidor lo valida igual que cualquier
 * otro archivo.
 *
 * Todo se dibuja en canvas: no hay URL blob: ni estilos en línea, así que la
 * CSP no necesita relajarse. Sin soporte del navegador, el campo sube el
 * archivo tal cual, como antes.
 */

const ANCHO_LIENZO = 600; // unidades lógicas del lienzo del editor
const ALTO_LIENZO = 360;
const MARGEN_MARCO = 30;
const LADO_MAXIMO_FUENTE = 2000; // para leer los píxeles sin gastar demasiada memoria
const LADO_MAXIMO_SALIDA = 1200; // el logo se ve a lo sumo a 320 px de ancho
const ZOOM_MAXIMO = 4;
const CUADRO_DAMERO = 12;

/** Clases del tamaño en la vista previa; las mismas que usa la vitrina (PersonalizacionVitrina::claseLogo). */
const CLASES_TAMANO = {
    chico: ['h-8', 'max-w-40'],
    mediano: ['h-10', 'max-w-48'],
    grande: ['h-14', 'max-w-64'],
};

/** Copia en un canvas, reducida si hace falta. */
function aLienzo(fuente, ladoMaximo = LADO_MAXIMO_FUENTE) {
    const factor = Math.min(1, ladoMaximo / Math.max(fuente.width, fuente.height));
    const lienzo = document.createElement('canvas');
    lienzo.width = Math.max(1, Math.round(fuente.width * factor));
    lienzo.height = Math.max(1, Math.round(fuente.height * factor));
    const contexto = lienzo.getContext('2d');
    contexto.imageSmoothingQuality = 'high';
    contexto.drawImage(fuente, 0, 0, lienzo.width, lienzo.height);

    return lienzo;
}

/**
 * Rectángulo con contenido, sin los márgenes vacíos. Si la imagen tiene
 * transparencia, vacío es lo transparente; si no, lo casi blanco (un logo en
 * JPG sobre fondo blanco). Deja un respiro del 3 %.
 */
function areaConContenido(lienzo) {
    const { width: ancho, height: alto } = lienzo;
    const datos = lienzo.getContext('2d').getImageData(0, 0, ancho, alto).data;

    let transparente = false;
    for (let i = 3; i < datos.length; i += 4 * 7) {
        if (datos[i] < 250) {
            transparente = true;
            break;
        }
    }
    const vacio = transparente
        ? (i) => datos[i + 3] < 16
        : (i) => datos[i] > 244 && datos[i + 1] > 244 && datos[i + 2] > 244;

    let x0 = ancho;
    let y0 = alto;
    let x1 = -1;
    let y1 = -1;
    for (let y = 0; y < alto; y++) {
        for (let x = 0; x < ancho; x++) {
            if (!vacio((y * ancho + x) * 4)) {
                if (x < x0) x0 = x;
                if (x > x1) x1 = x;
                if (y < y0) y0 = y;
                if (y > y1) y1 = y;
            }
        }
    }
    if (x1 < 0) {
        return { x: 0, y: 0, ancho, alto }; // todo vacío: se deja como está
    }

    const respiro = Math.round(Math.max(x1 - x0, y1 - y0) * 0.03);
    x0 = Math.max(0, x0 - respiro);
    y0 = Math.max(0, y0 - respiro);
    x1 = Math.min(ancho - 1, x1 + respiro);
    y1 = Math.min(alto - 1, y1 + respiro);

    return { x: x0, y: y0, ancho: x1 - x0 + 1, alto: y1 - y0 + 1 };
}

function recortar(lienzo, area) {
    const salida = document.createElement('canvas');
    salida.width = area.ancho;
    salida.height = area.alto;
    salida.getContext('2d').drawImage(lienzo, area.x, area.y, area.ancho, area.alto, 0, 0, area.ancho, area.alto);

    return salida;
}

/** Copia girada 90° a la derecha. */
function girar(fuente) {
    const lienzo = document.createElement('canvas');
    lienzo.width = fuente.height;
    lienzo.height = fuente.width;
    const contexto = lienzo.getContext('2d');
    contexto.translate(lienzo.width, 0);
    contexto.rotate(Math.PI / 2);
    contexto.drawImage(fuente, 0, 0);

    return lienzo;
}

/** El marco tiene la proporción del logo y es lo más grande que cabe. */
function marcoDe(estado) {
    const utilAncho = ANCHO_LIENZO - MARGEN_MARCO * 2;
    const utilAlto = ALTO_LIENZO - MARGEN_MARCO * 2;
    const escala = Math.min(utilAncho / estado.fuente.width, utilAlto / estado.fuente.height);
    const ancho = estado.fuente.width * escala;
    const alto = estado.fuente.height * escala;

    return { x: (ANCHO_LIENZO - ancho) / 2, y: (ALTO_LIENZO - alto) / 2, ancho, alto, escala };
}

function limitarDesplazamiento(estado) {
    const marco = marcoDe(estado);
    const holguraX = (marco.ancho * estado.zoom - marco.ancho) / 2;
    const holguraY = (marco.alto * estado.zoom - marco.alto) / 2;
    estado.dx = Math.min(holguraX, Math.max(-holguraX, estado.dx));
    estado.dy = Math.min(holguraY, Math.max(-holguraY, estado.dy));
}

/** Parte de la fuente que queda dentro del marco, en píxeles de la fuente. */
function recorteDe(estado) {
    const marco = marcoDe(estado);
    const escala = marco.escala * estado.zoom;
    const ancho = marco.ancho / escala;
    const alto = marco.alto / escala;

    return {
        x: Math.max(0, estado.fuente.width / 2 - estado.dx / escala - ancho / 2),
        y: Math.max(0, estado.fuente.height / 2 - estado.dy / escala - alto / 2),
        ancho,
        alto,
    };
}

/** Resultado final, con fondo transparente. */
function resultado(estado, ladoMaximo) {
    const recorte = recorteDe(estado);
    const factor = Math.min(1, ladoMaximo / Math.max(recorte.ancho, recorte.alto));
    const lienzo = document.createElement('canvas');
    lienzo.width = Math.max(1, Math.round(recorte.ancho * factor));
    lienzo.height = Math.max(1, Math.round(recorte.alto * factor));
    const contexto = lienzo.getContext('2d');
    contexto.imageSmoothingQuality = 'high';
    contexto.drawImage(estado.fuente, recorte.x, recorte.y, recorte.ancho, recorte.alto, 0, 0, lienzo.width, lienzo.height);

    return lienzo;
}

function dibujarDamero(contexto, area) {
    contexto.fillStyle = '#ffffff';
    contexto.fillRect(area.x, area.y, area.ancho, area.alto);
    contexto.fillStyle = '#e7e5e4';
    for (let y = 0; y < area.alto; y += CUADRO_DAMERO) {
        for (let x = (y / CUADRO_DAMERO) % 2 === 0 ? 0 : CUADRO_DAMERO; x < area.ancho; x += CUADRO_DAMERO * 2) {
            contexto.fillRect(area.x + x, area.y + y, Math.min(CUADRO_DAMERO, area.ancho - x), Math.min(CUADRO_DAMERO, area.alto - y));
        }
    }
}

function iniciarEditor(entrada) {
    const dialogo = document.querySelector('[data-dialogo-logo]');
    if (!dialogo || typeof DataTransfer === 'undefined' || typeof createImageBitmap === 'undefined') {
        return;
    }

    const lienzo = dialogo.querySelector('[data-logo-lienzo]');
    const contexto = lienzo.getContext('2d');
    const zoom = dialogo.querySelector('[data-logo-zoom]');
    const margenes = dialogo.querySelector('[data-logo-margenes]');
    const aviso = dialogo.querySelector('[data-logo-aviso]');
    const vista = document.querySelector('[data-logo-vista]');
    const ajustarActual = document.querySelector('[data-logo-ajustar-actual]');

    /** @type {{original: HTMLCanvasElement, fuente: HTMLCanvasElement, giros: number, zoom: number, dx: number, dy: number}|null} */
    let estado = null;
    let listo = null; // último resultado aplicado, para la vista previa

    /*
     * Cambiar entrada.files o vaciar el campo desde aquí no dispara eventos, así que el
     * formulario no se enteraba: «Guardar» seguía apagado con el logo ajustado, o encendido
     * después de «Cancelar» sin logo que subir (reporte del usuario, 03/12/2026). «input» y no
     * «change»: este último volvería a abrir el editor.
     */
    const avisarAlFormulario = () => entrada.dispatchEvent(new Event('input', { bubbles: true }));

    const avisar = (mensaje) => {
        aviso.textContent = mensaje;
        aviso.hidden = mensaje === '';
    };

    /** Rehace la fuente desde el original: márgenes y giros, en ese orden. */
    const prepararFuente = () => {
        let fuente = margenes.checked ? recortar(estado.original, areaConContenido(estado.original)) : estado.original;
        for (let i = 0; i < estado.giros; i++) {
            fuente = girar(fuente);
        }
        estado.fuente = fuente;
        estado.zoom = 1;
        estado.dx = 0;
        estado.dy = 0;
        zoom.value = '1';
    };

    const dibujar = () => {
        if (!estado) {
            return;
        }
        const densidad = window.devicePixelRatio || 1;
        const anchoPixeles = Math.round(ANCHO_LIENZO * densidad);
        if (lienzo.width !== anchoPixeles) {
            lienzo.width = anchoPixeles;
            lienzo.height = Math.round(ALTO_LIENZO * densidad);
        }
        contexto.setTransform(densidad, 0, 0, densidad, 0, 0);
        contexto.fillStyle = '#292524';
        contexto.fillRect(0, 0, ANCHO_LIENZO, ALTO_LIENZO);

        const marco = marcoDe(estado);
        // El damero deja ver qué parte del logo es transparente.
        dibujarDamero(contexto, marco);

        const ancho = marco.ancho * estado.zoom;
        const alto = marco.alto * estado.zoom;
        contexto.save();
        contexto.beginPath();
        contexto.rect(marco.x, marco.y, marco.ancho, marco.alto);
        contexto.clip();
        contexto.imageSmoothingQuality = 'high';
        contexto.drawImage(estado.fuente, ANCHO_LIENZO / 2 + estado.dx - ancho / 2, ALTO_LIENZO / 2 + estado.dy - alto / 2, ancho, alto);
        contexto.restore();

        contexto.strokeStyle = '#ffffff';
        contexto.lineWidth = 2;
        contexto.strokeRect(marco.x, marco.y, marco.ancho, marco.alto);
    };

    const cambiarZoom = (nuevo) => {
        const anterior = estado.zoom;
        estado.zoom = Math.min(ZOOM_MAXIMO, Math.max(1, nuevo));
        estado.dx *= estado.zoom / anterior;
        estado.dy *= estado.zoom / anterior;
        limitarDesplazamiento(estado);
        zoom.value = String(estado.zoom);
        dibujar();
    };

    const abrir = (fuente) => {
        estado = { original: aLienzo(fuente), fuente: null, giros: 0, zoom: 1, dx: 0, dy: 0 };
        margenes.checked = true;
        prepararFuente();
        avisar('');
        if (!dialogo.open) {
            dialogo.showModal();
        }
        dibujar();
        lienzo.focus();
    };

    /** Pinta el resultado en cada muestra de la vista previa, al tamaño elegido. */
    const pintarVista = () => {
        if (!vista || !listo) {
            return;
        }
        vista.querySelectorAll('[data-logo-muestra]').forEach((muestra) => {
            const copia = aLienzo(listo, 640);
            copia.setAttribute('role', 'img');
            copia.setAttribute('aria-label', 'Su logo ajustado');
            copia.dataset.logoImagen = '';
            copia.className = 'block w-auto object-contain';
            muestra.replaceChildren(copia);
        });
        aplicarTamano();
    };

    const aplicar = async () => {
        if (!estado) {
            return;
        }
        try {
            const salida = resultado(estado, LADO_MAXIMO_SALIDA);
            const blob = await new Promise((resolver, rechazar) => {
                salida.toBlob((b) => (b ? resolver(b) : rechazar(new Error('toBlob'))), 'image/png');
            });
            const transferencia = new DataTransfer();
            transferencia.items.add(new File([blob], `logo-${Date.now()}.png`, { type: 'image/png' }));
            entrada.files = transferencia.files;
            listo = salida;
            pintarVista();
            entrada.dispatchEvent(new CustomEvent('logo-ajustado', { bubbles: true }));
            avisarAlFormulario();
        } catch {
            avisar('No pudimos preparar el logo. Intente con otro archivo.');

            return;
        }
        estado = null;
        dialogo.close();
    };

    const descartar = () => {
        entrada.value = '';
        estado = null;
        dialogo.close();
        avisarAlFormulario();
    };

    entrada.addEventListener('change', async () => {
        const archivo = entrada.files?.[0];
        if (!archivo) {
            return;
        }
        try {
            abrir(await createImageBitmap(archivo));
        } catch {
            entrada.value = '';
            const mensaje = document.getElementById(entrada.dataset.avisoLogo ?? '');
            if (mensaje) {
                mensaje.textContent = `No pudimos abrir «${archivo.name}». Use un logo JPG, PNG o WebP.`;
                mensaje.hidden = false;
            }
        }
    });

    // Volver a encuadrar el logo que ya está guardado, sin tener el archivo a mano.
    ajustarActual?.addEventListener('click', async () => {
        ajustarActual.disabled = true;
        try {
            const respuesta = await fetch(ajustarActual.dataset.logoAjustarActual, { credentials: 'same-origin' });
            if (!respuesta.ok) {
                throw new Error(String(respuesta.status));
            }
            abrir(await createImageBitmap(await respuesta.blob()));
        } catch {
            const mensaje = document.getElementById(entrada.dataset.avisoLogo ?? '');
            if (mensaje) {
                mensaje.textContent = 'No pudimos abrir el logo guardado. Súbalo de nuevo desde su archivo.';
                mensaje.hidden = false;
            }
        } finally {
            ajustarActual.disabled = false;
        }
    });

    margenes.addEventListener('change', () => {
        if (estado) {
            prepararFuente();
            dibujar();
        }
    });
    zoom.addEventListener('input', () => estado && cambiarZoom(Number(zoom.value)));
    dialogo.querySelector('[data-logo-girar]').addEventListener('click', () => {
        if (estado) {
            estado.giros = (estado.giros + 1) % 4;
            prepararFuente();
            dibujar();
        }
    });
    dialogo.querySelector('[data-logo-centrar]').addEventListener('click', () => {
        if (estado) {
            estado.zoom = 1;
            estado.dx = 0;
            estado.dy = 0;
            zoom.value = '1';
            dibujar();
        }
    });
    dialogo.querySelector('[data-logo-aplicar]').addEventListener('click', aplicar);
    dialogo.querySelector('[data-logo-descartar]').addEventListener('click', descartar);
    dialogo.addEventListener('cancel', (evento) => {
        evento.preventDefault();
        descartar();
    });

    // Arrastrar con el mouse o un dedo; pellizcar o la rueda para acercar.
    const punteros = new Map();
    let distanciaInicial = 0;
    let zoomInicial = 1;
    const unidadesPorPixel = () => ANCHO_LIENZO / lienzo.getBoundingClientRect().width;
    const distancia = () => {
        const [a, b] = [...punteros.values()];

        return Math.hypot(a.x - b.x, a.y - b.y);
    };
    lienzo.addEventListener('pointerdown', (evento) => {
        if (!estado) {
            return;
        }
        lienzo.setPointerCapture(evento.pointerId);
        punteros.set(evento.pointerId, { x: evento.clientX, y: evento.clientY });
        if (punteros.size === 2) {
            distanciaInicial = distancia();
            zoomInicial = estado.zoom;
        }
    });
    lienzo.addEventListener('pointermove', (evento) => {
        const anterior = punteros.get(evento.pointerId);
        if (!estado || !anterior) {
            return;
        }
        const nuevo = { x: evento.clientX, y: evento.clientY };
        punteros.set(evento.pointerId, nuevo);
        if (punteros.size === 2 && distanciaInicial > 0) {
            cambiarZoom(zoomInicial * (distancia() / distanciaInicial));

            return;
        }
        const factor = unidadesPorPixel();
        estado.dx += (nuevo.x - anterior.x) * factor;
        estado.dy += (nuevo.y - anterior.y) * factor;
        limitarDesplazamiento(estado);
        dibujar();
    });
    const soltar = (evento) => {
        punteros.delete(evento.pointerId);
        if (punteros.size < 2) {
            distanciaInicial = 0;
        }
    };
    lienzo.addEventListener('pointerup', soltar);
    lienzo.addEventListener('pointercancel', soltar);
    lienzo.addEventListener(
        'wheel',
        (evento) => {
            if (estado) {
                evento.preventDefault();
                cambiarZoom(estado.zoom * (evento.deltaY < 0 ? 1.08 : 1 / 1.08));
            }
        },
        { passive: false },
    );
    lienzo.addEventListener('keydown', (evento) => {
        if (!estado) {
            return;
        }
        const paso = evento.shiftKey ? 40 : 10;
        const movimiento = { ArrowLeft: [-paso, 0], ArrowRight: [paso, 0], ArrowUp: [0, -paso], ArrowDown: [0, paso] }[evento.key];
        if (movimiento) {
            evento.preventDefault();
            estado.dx += movimiento[0];
            estado.dy += movimiento[1];
            limitarDesplazamiento(estado);
            dibujar();
        } else if (evento.key === '+' || evento.key === '-') {
            evento.preventDefault();
            cambiarZoom(estado.zoom + (evento.key === '+' ? 0.1 : -0.1));
        }
    });
    window.addEventListener('resize', dibujar);
}

/**
 * Cambia el tamaño de las muestras según la opción elegida. El campo se llama
 * vitrina[logo_tamano] en el asistente y apariencia[vitrina][logo_tamano] en
 * el editor de la tienda.
 */
export function aplicarTamano() {
    const vista = document.querySelector('[data-logo-vista]');
    const elegido = document.querySelector('input[name$="vitrina[logo_tamano]"]:checked')?.value ?? 'mediano';
    vista?.querySelectorAll('[data-logo-imagen]').forEach((imagen) => {
        Object.values(CLASES_TAMANO).flat().forEach((clase) => imagen.classList.remove(clase));
        imagen.classList.add(...(CLASES_TAMANO[elegido] ?? CLASES_TAMANO.mediano));
    });
}

export function iniciarEditorLogo() {
    document.querySelectorAll('[data-editor-logo]').forEach(iniciarEditor);
    document.querySelectorAll('input[name$="vitrina[logo_tamano]"]').forEach((radio) => radio.addEventListener('change', aplicarTamano));
    aplicarTamano();
}
