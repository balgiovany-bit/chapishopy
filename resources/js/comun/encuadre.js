/**
 * Encuadre de fotos en un <canvas>, sin dependencias: geometría del recorte
 * (forma, acercamiento, posición y giro) y la interacción del lienzo
 * (arrastrar, pellizcar, rueda y teclado). Lo usan el editor de fotos de
 * producto (catalogo/ajuste-fotos.js) y el de imágenes de secciones
 * (editor/recorte-imagen.js).
 *
 * Todo se dibuja en canvas: no hay estilos en línea ni URL blob:, así que la
 * CSP no necesita relajarse. Lo que se sube es un archivo nuevo con el
 * recorte aplicado; el servidor lo valida igual que cualquier otro.
 */

/** Formas de recorte. Una forma desconocida («original») conserva la proporción de la foto. */
export const PROPORCIONES = { cuadrada: 1, vertical: 4 / 5, horizontal: 4 / 3, ancha: 16 / 9, panoramica: 21 / 9 };
export const LADO_LIENZO = 600; // unidades lógicas del lienzo del editor
const MARGEN_MARCO = 40;
export const ZOOM_MAXIMO = 4;

/** @typedef {{fuente: CanvasImageSource & {width: number, height: number}, forma: string, zoom: number, dx: number, dy: number}} Foto */

export function proporcionDe(foto) {
    return PROPORCIONES[foto.forma] ?? foto.fuente.width / foto.fuente.height;
}

/** Marco de recorte centrado en el lienzo, del tamaño máximo que cabe. */
export function marcoDe(foto) {
    const util = LADO_LIENZO - MARGEN_MARCO * 2;
    const proporcion = proporcionDe(foto);
    const ancho = proporcion >= 1 ? util : util * proporcion;
    const alto = proporcion >= 1 ? util / proporcion : util;

    return { x: (LADO_LIENZO - ancho) / 2, y: (LADO_LIENZO - alto) / 2, ancho, alto };
}

/** Escala que hace que la foto cubra el marco por completo (zoom 1). */
export function escalaDe(foto) {
    const marco = marcoDe(foto);
    const cubrir = Math.max(marco.ancho / foto.fuente.width, marco.alto / foto.fuente.height);

    return cubrir * foto.zoom;
}

/** Impide que el marco quede con huecos fuera de la foto. */
export function limitarDesplazamiento(foto) {
    const marco = marcoDe(foto);
    const escala = escalaDe(foto);
    const holguraX = Math.max(0, (foto.fuente.width * escala - marco.ancho) / 2);
    const holguraY = Math.max(0, (foto.fuente.height * escala - marco.alto) / 2);
    foto.dx = Math.min(holguraX, Math.max(-holguraX, foto.dx));
    foto.dy = Math.min(holguraY, Math.max(-holguraY, foto.dy));
}

/** Rectángulo de la foto original que queda dentro del marco, en píxeles de la foto. */
export function recorteDe(foto) {
    const marco = marcoDe(foto);
    const escala = escalaDe(foto);
    const ancho = marco.ancho / escala;
    const alto = marco.alto / escala;
    const x = foto.fuente.width / 2 - foto.dx / escala - ancho / 2;
    const y = foto.fuente.height / 2 - foto.dy / escala - alto / 2;

    return { x: Math.max(0, x), y: Math.max(0, y), ancho, alto };
}

/**
 * Dibuja el recorte en un canvas nuevo del tamaño pedido. Con fondo (por
 * defecto blanco) se cubren las transparencias, como pide un JPEG; con
 * fondo null se conservan.
 */
export function dibujarRecorte(foto, ladoMaximo, fondo = '#ffffff') {
    const recorte = recorteDe(foto);
    const factor = Math.min(1, ladoMaximo / Math.max(recorte.ancho, recorte.alto));
    const lienzo = document.createElement('canvas');
    lienzo.width = Math.max(1, Math.round(recorte.ancho * factor));
    lienzo.height = Math.max(1, Math.round(recorte.alto * factor));

    const contexto = lienzo.getContext('2d');
    if (fondo) {
        contexto.fillStyle = fondo;
        contexto.fillRect(0, 0, lienzo.width, lienzo.height);
    }
    contexto.imageSmoothingQuality = 'high';
    contexto.drawImage(foto.fuente, recorte.x, recorte.y, recorte.ancho, recorte.alto, 0, 0, lienzo.width, lienzo.height);

    return lienzo;
}

/** Copia de la fuente girada 90° a la derecha. */
export function girar(fuente) {
    const lienzo = document.createElement('canvas');
    lienzo.width = fuente.height;
    lienzo.height = fuente.width;
    const contexto = lienzo.getContext('2d');
    contexto.translate(lienzo.width, 0);
    contexto.rotate(Math.PI / 2);
    contexto.drawImage(fuente, 0, 0);

    return lienzo;
}

/** El navegador que no sabe codificar el tipo pedido entrega PNG: el Blob dice cuál es. */
export function aBlob(lienzo, tipo = 'image/jpeg', calidad = 0.85) {
    return new Promise((resolver, rechazar) => {
        lienzo.toBlob((blob) => (blob ? resolver(blob) : rechazar(new Error('toBlob'))), tipo, calidad);
    });
}

/**
 * Interacción del lienzo de encuadre. actual() devuelve la foto que se
 * edita (o null); alCambiarZoom avisa el zoom nuevo para mover el control.
 * Devuelve dibujar() y cambiarZoom(valor) para los botones de cada editor, y
 * destruir() para un lienzo que se quita de la página.
 */
export function crearLienzoEncuadre(lienzo, { actual, alCambiarZoom = () => {} }) {
    const contexto = lienzo.getContext('2d');

    const dibujar = () => {
        const foto = actual();
        if (!foto) {
            return;
        }
        const escalaPantalla = window.devicePixelRatio || 1;
        const lado = Math.round(LADO_LIENZO * escalaPantalla);
        if (lienzo.width !== lado) {
            lienzo.width = lado;
            lienzo.height = lado;
        }
        contexto.setTransform(escalaPantalla, 0, 0, escalaPantalla, 0, 0);
        contexto.clearRect(0, 0, LADO_LIENZO, LADO_LIENZO);

        const marco = marcoDe(foto);
        const escala = escalaDe(foto);
        const ancho = foto.fuente.width * escala;
        const alto = foto.fuente.height * escala;
        contexto.imageSmoothingQuality = 'high';
        contexto.drawImage(foto.fuente, LADO_LIENZO / 2 + foto.dx - ancho / 2, LADO_LIENZO / 2 + foto.dy - alto / 2, ancho, alto);

        // Oscurece lo que queda fuera del marco.
        contexto.fillStyle = 'rgba(28, 25, 23, 0.6)';
        contexto.beginPath();
        contexto.rect(0, 0, LADO_LIENZO, LADO_LIENZO);
        contexto.rect(marco.x, marco.y, marco.ancho, marco.alto);
        contexto.fill('evenodd');

        contexto.strokeStyle = '#ffffff';
        contexto.lineWidth = 2;
        contexto.strokeRect(marco.x, marco.y, marco.ancho, marco.alto);

        // Guías de tercios para encuadrar.
        contexto.strokeStyle = 'rgba(255, 255, 255, 0.35)';
        contexto.lineWidth = 1;
        contexto.beginPath();
        for (const tercio of [1 / 3, 2 / 3]) {
            contexto.moveTo(marco.x + marco.ancho * tercio, marco.y);
            contexto.lineTo(marco.x + marco.ancho * tercio, marco.y + marco.alto);
            contexto.moveTo(marco.x, marco.y + marco.alto * tercio);
            contexto.lineTo(marco.x + marco.ancho, marco.y + marco.alto * tercio);
        }
        contexto.stroke();
    };

    const cambiarZoom = (nuevo) => {
        const foto = actual();
        if (!foto) {
            return;
        }
        const anterior = escalaDe(foto);
        foto.zoom = Math.min(ZOOM_MAXIMO, Math.max(1, nuevo));
        const proporcion = escalaDe(foto) / anterior;
        foto.dx *= proporcion;
        foto.dy *= proporcion;
        limitarDesplazamiento(foto);
        alCambiarZoom(foto.zoom);
        dibujar();
    };

    const mover = (dx, dy) => {
        const foto = actual();
        foto.dx += dx;
        foto.dy += dy;
        limitarDesplazamiento(foto);
        dibujar();
    };

    // Arrastrar con el mouse o un dedo; pellizcar con dos dedos para acercar.
    const punteros = new Map();
    let distanciaInicial = 0;
    let zoomInicial = 1;
    const unidadesPorPixel = () => LADO_LIENZO / lienzo.getBoundingClientRect().width;
    const distancia = () => {
        const [a, b] = [...punteros.values()];

        return Math.hypot(a.x - b.x, a.y - b.y);
    };

    lienzo.addEventListener('pointerdown', (evento) => {
        if (!actual()) {
            return;
        }
        lienzo.setPointerCapture(evento.pointerId);
        punteros.set(evento.pointerId, { x: evento.clientX, y: evento.clientY });
        if (punteros.size === 2) {
            distanciaInicial = distancia();
            zoomInicial = actual().zoom;
        }
    });

    lienzo.addEventListener('pointermove', (evento) => {
        const anterior = punteros.get(evento.pointerId);
        if (!actual() || !anterior) {
            return;
        }
        const nuevo = { x: evento.clientX, y: evento.clientY };
        punteros.set(evento.pointerId, nuevo);

        if (punteros.size === 2 && distanciaInicial > 0) {
            cambiarZoom(zoomInicial * (distancia() / distanciaInicial));

            return;
        }
        const factor = unidadesPorPixel();
        mover((nuevo.x - anterior.x) * factor, (nuevo.y - anterior.y) * factor);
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
            if (!actual()) {
                return;
            }
            evento.preventDefault();
            cambiarZoom(actual().zoom * (evento.deltaY < 0 ? 1.08 : 1 / 1.08));
        },
        { passive: false },
    );

    lienzo.addEventListener('keydown', (evento) => {
        if (!actual()) {
            return;
        }
        const paso = evento.shiftKey ? 40 : 10;
        const movimientos = { ArrowLeft: [-paso, 0], ArrowRight: [paso, 0], ArrowUp: [0, -paso], ArrowDown: [0, paso] };
        const movimiento = movimientos[evento.key];
        if (movimiento) {
            evento.preventDefault();
            mover(movimiento[0], movimiento[1]);
        } else if (evento.key === '+' || evento.key === '-') {
            evento.preventDefault();
            cambiarZoom(actual().zoom + (evento.key === '+' ? 0.1 : -0.1));
        }
    });

    window.addEventListener('resize', dibujar);

    return { dibujar, cambiarZoom, destruir: () => window.removeEventListener('resize', dibujar) };
}
