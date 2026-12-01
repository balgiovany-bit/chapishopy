/**
 * Editor de fotos de producto, en el navegador y sin dependencias: cada foto
 * elegida se encuadra (forma, acercamiento, posición y giro) en un <canvas>
 * antes de subirla. Lo que se sube es un JPEG nuevo con el recorte aplicado;
 * el servidor lo valida igual que cualquier otro archivo.
 *
 * Todo se dibuja en canvas: no hay estilos en línea ni URL blob:, así que la
 * CSP no necesita relajarse.
 */

const PROPORCIONES = { cuadrada: 1, vertical: 4 / 5, horizontal: 4 / 3 };
const LADO_LIENZO = 600; // unidades lógicas del lienzo del editor
const MARGEN_MARCO = 40;
// 1600 px es el ancho mayor que guarda el almacén: enviar más solo hace más lenta la subida.
// Con calidad 0.85 cada foto queda por debajo de 1 MB y seis caben en un solo envío.
const LADO_MAXIMO_SALIDA = 1600;
const CALIDAD_JPEG = 0.85;
const ZOOM_MAXIMO = 4;

function proporcionDe(foto) {
    return PROPORCIONES[foto.forma] ?? foto.fuente.width / foto.fuente.height;
}

/** Marco de recorte centrado en el lienzo, del tamaño máximo que cabe. */
function marcoDe(foto) {
    const util = LADO_LIENZO - MARGEN_MARCO * 2;
    const proporcion = proporcionDe(foto);
    const ancho = proporcion >= 1 ? util : util * proporcion;
    const alto = proporcion >= 1 ? util / proporcion : util;

    return { x: (LADO_LIENZO - ancho) / 2, y: (LADO_LIENZO - alto) / 2, ancho, alto };
}

/** Escala que hace que la foto cubra el marco por completo (zoom 1). */
function escalaDe(foto) {
    const marco = marcoDe(foto);
    const cubrir = Math.max(marco.ancho / foto.fuente.width, marco.alto / foto.fuente.height);

    return cubrir * foto.zoom;
}

/** Impide que el marco quede con huecos fuera de la foto. */
function limitarDesplazamiento(foto) {
    const marco = marcoDe(foto);
    const escala = escalaDe(foto);
    const holguraX = Math.max(0, (foto.fuente.width * escala - marco.ancho) / 2);
    const holguraY = Math.max(0, (foto.fuente.height * escala - marco.alto) / 2);
    foto.dx = Math.min(holguraX, Math.max(-holguraX, foto.dx));
    foto.dy = Math.min(holguraY, Math.max(-holguraY, foto.dy));
}

/** Rectángulo de la foto original que queda dentro del marco, en píxeles de la foto. */
function recorteDe(foto) {
    const marco = marcoDe(foto);
    const escala = escalaDe(foto);
    const ancho = marco.ancho / escala;
    const alto = marco.alto / escala;
    const x = foto.fuente.width / 2 - foto.dx / escala - ancho / 2;
    const y = foto.fuente.height / 2 - foto.dy / escala - alto / 2;

    return { x: Math.max(0, x), y: Math.max(0, y), ancho, alto };
}

/** Dibuja el recorte en un canvas nuevo del tamaño pedido (el fondo blanco cubre transparencias). */
function dibujarRecorte(foto, ladoMaximo) {
    const recorte = recorteDe(foto);
    const factor = Math.min(1, ladoMaximo / Math.max(recorte.ancho, recorte.alto));
    const lienzo = document.createElement('canvas');
    lienzo.width = Math.max(1, Math.round(recorte.ancho * factor));
    lienzo.height = Math.max(1, Math.round(recorte.alto * factor));

    const contexto = lienzo.getContext('2d');
    contexto.fillStyle = '#ffffff';
    contexto.fillRect(0, 0, lienzo.width, lienzo.height);
    contexto.imageSmoothingQuality = 'high';
    contexto.drawImage(foto.fuente, recorte.x, recorte.y, recorte.ancho, recorte.alto, 0, 0, lienzo.width, lienzo.height);

    return lienzo;
}

/** Copia de la fuente girada 90° a la derecha. */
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

function aBlob(lienzo) {
    return new Promise((resolver, rechazar) => {
        lienzo.toBlob((blob) => (blob ? resolver(blob) : rechazar(new Error('toBlob'))), 'image/jpeg', CALIDAD_JPEG);
    });
}

function iniciarEditor(entrada) {
    const dialogo = document.querySelector('[data-editor-foto]');
    const lista = document.getElementById(entrada.dataset.lista);
    const aviso = document.getElementById(entrada.dataset.aviso);
    const plantilla = document.querySelector('[data-plantilla-foto-elegida]');
    if (!dialogo || !lista || !plantilla || typeof DataTransfer === 'undefined' || typeof createImageBitmap === 'undefined') {
        return; // Sin soporte: el formulario sube las fotos tal cual, como antes.
    }

    const lienzo = dialogo.querySelector('[data-editor-lienzo]');
    const contexto = lienzo.getContext('2d');
    const zoom = dialogo.querySelector('[data-editor-zoom]');
    const formas = [...dialogo.querySelectorAll('[data-editor-forma]')];
    const contador = dialogo.querySelector('[data-editor-contador]');
    const maximo = Number(entrada.dataset.maximo) || 6;
    const formaInicial = entrada.dataset.forma in PROPORCIONES ? entrada.dataset.forma : 'cuadrada';

    /** @type {Array<{fuente: CanvasImageSource & {width: number, height: number}, forma: string, zoom: number, dx: number, dy: number, archivo: File|null}>} */
    let fotos = [];
    let cola = []; // índices pendientes de revisar en el editor
    let actual = null;
    let ultimaForma = formaInicial;

    const avisar = (mensaje) => {
        aviso.textContent = mensaje;
        aviso.hidden = mensaje === '';
    };

    const dibujar = () => {
        if (!actual) {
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

        const marco = marcoDe(actual);
        const escala = escalaDe(actual);
        const ancho = actual.fuente.width * escala;
        const alto = actual.fuente.height * escala;
        contexto.imageSmoothingQuality = 'high';
        contexto.drawImage(actual.fuente, LADO_LIENZO / 2 + actual.dx - ancho / 2, LADO_LIENZO / 2 + actual.dy - alto / 2, ancho, alto);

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
        const anterior = escalaDe(actual);
        actual.zoom = Math.min(ZOOM_MAXIMO, Math.max(1, nuevo));
        const proporcion = escalaDe(actual) / anterior;
        actual.dx *= proporcion;
        actual.dy *= proporcion;
        limitarDesplazamiento(actual);
        zoom.value = String(actual.zoom);
        dibujar();
    };

    const sincronizarControles = () => {
        formas.forEach((radio) => (radio.checked = radio.value === actual.forma));
        zoom.value = String(actual.zoom);
        const total = fotos.length;
        contador.textContent = total > 1 ? `Foto ${fotos.indexOf(actual) + 1} de ${total}` : '';
    };

    const abrir = (foto) => {
        actual = foto;
        sincronizarControles();
        if (!dialogo.open) {
            dialogo.showModal();
        }
        dibujar();
        lienzo.focus();
    };

    const siguienteDeLaCola = () => {
        const indice = cola.shift();
        if (indice !== undefined && fotos[indice]) {
            abrir(fotos[indice]);
        } else {
            actual = null;
            if (dialogo.open) {
                dialogo.close();
            }
        }
    };

    /** Vuelve a poner en el <input> los archivos ya ajustados y pinta las miniaturas. */
    const actualizarFormulario = () => {
        const transferencia = new DataTransfer();
        fotos.filter((foto) => foto.archivo).forEach((foto) => transferencia.items.add(foto.archivo));
        entrada.files = transferencia.files;

        lista.replaceChildren();
        fotos.forEach((foto) => {
            if (!foto.archivo) {
                return;
            }
            const elemento = plantilla.content.firstElementChild.cloneNode(true);
            const miniatura = dibujarRecorte(foto, 240);
            miniatura.className = 'block h-auto w-full';
            miniatura.setAttribute('role', 'img');
            miniatura.setAttribute('aria-label', 'Foto ajustada');
            elemento.querySelector('[data-miniatura]').appendChild(miniatura);
            elemento.querySelector('[data-ajustar]').addEventListener('click', () => {
                cola = [];
                abrir(foto);
            });
            elemento.querySelector('[data-quitar]').addEventListener('click', () => {
                fotos = fotos.filter((otra) => otra !== foto);
                actualizarFormulario();
            });
            lista.appendChild(elemento);
        });
    };

    const aplicar = async () => {
        if (!actual) {
            return;
        }
        const foto = actual;
        ultimaForma = foto.forma;
        try {
            const blob = await aBlob(dibujarRecorte(foto, LADO_MAXIMO_SALIDA));
            foto.archivo = new File([blob], `foto-${Date.now()}.jpg`, { type: 'image/jpeg' });
        } catch {
            avisar('No pudimos preparar esa foto. Intente con otra.');
            fotos = fotos.filter((otra) => otra !== foto);
        }
        actualizarFormulario();
        siguienteDeLaCola();
    };

    const descartar = () => {
        if (actual) {
            fotos = fotos.filter((otra) => otra !== actual);
            actualizarFormulario();
        }
        siguienteDeLaCola();
    };

    entrada.addEventListener('change', async () => {
        avisar('');
        const elegidos = [...entrada.files];
        const espacio = maximo - fotos.filter((foto) => foto.archivo).length;
        if (elegidos.length > espacio) {
            avisar(`Puede subir hasta ${maximo} fotos a la vez. Se tomaron las primeras ${Math.max(0, espacio)}.`);
        }

        const nuevas = [];
        for (const archivo of elegidos.slice(0, Math.max(0, espacio))) {
            try {
                const fuente = await createImageBitmap(archivo);
                nuevas.push({ fuente, forma: ultimaForma, zoom: 1, dx: 0, dy: 0, archivo: null });
            } catch {
                avisar(`No pudimos abrir «${archivo.name}». Use fotos JPG, PNG o WebP.`);
            }
        }

        // Mientras se revisan, el <input> conserva solo las ya ajustadas.
        actualizarFormulario();
        if (nuevas.length === 0) {
            return;
        }
        const inicio = fotos.length;
        fotos.push(...nuevas);
        cola = nuevas.map((_, posicion) => inicio + posicion);
        siguienteDeLaCola();
    });

    formas.forEach((radio) =>
        radio.addEventListener('change', () => {
            if (!actual || !radio.checked) {
                return;
            }
            actual.forma = radio.value;
            limitarDesplazamiento(actual);
            dibujar();
        }),
    );

    zoom.addEventListener('input', () => actual && cambiarZoom(Number(zoom.value)));

    dialogo.querySelector('[data-editor-girar]').addEventListener('click', () => {
        if (!actual) {
            return;
        }
        actual.fuente = girar(actual.fuente);
        actual.dx = 0;
        actual.dy = 0;
        dibujar();
    });

    dialogo.querySelector('[data-editor-centrar]').addEventListener('click', () => {
        if (!actual) {
            return;
        }
        actual.zoom = 1;
        actual.dx = 0;
        actual.dy = 0;
        sincronizarControles();
        dibujar();
    });

    dialogo.querySelector('[data-editor-aplicar]').addEventListener('click', aplicar);
    dialogo.querySelector('[data-editor-descartar]').addEventListener('click', descartar);

    // Esc no debe perder la foto: se usa con el encuadre que tenga.
    dialogo.addEventListener('cancel', (evento) => {
        evento.preventDefault();
        aplicar();
    });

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
        if (!actual) {
            return;
        }
        lienzo.setPointerCapture(evento.pointerId);
        punteros.set(evento.pointerId, { x: evento.clientX, y: evento.clientY });
        if (punteros.size === 2) {
            distanciaInicial = distancia();
            zoomInicial = actual.zoom;
        }
    });

    lienzo.addEventListener('pointermove', (evento) => {
        const anterior = punteros.get(evento.pointerId);
        if (!actual || !anterior) {
            return;
        }
        const nuevo = { x: evento.clientX, y: evento.clientY };
        punteros.set(evento.pointerId, nuevo);

        if (punteros.size === 2 && distanciaInicial > 0) {
            cambiarZoom(zoomInicial * (distancia() / distanciaInicial));

            return;
        }
        const factor = unidadesPorPixel();
        actual.dx += (nuevo.x - anterior.x) * factor;
        actual.dy += (nuevo.y - anterior.y) * factor;
        limitarDesplazamiento(actual);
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
            if (!actual) {
                return;
            }
            evento.preventDefault();
            cambiarZoom(actual.zoom * (evento.deltaY < 0 ? 1.08 : 1 / 1.08));
        },
        { passive: false },
    );

    lienzo.addEventListener('keydown', (evento) => {
        if (!actual) {
            return;
        }
        const paso = evento.shiftKey ? 40 : 10;
        const movimientos = { ArrowLeft: [-paso, 0], ArrowRight: [paso, 0], ArrowUp: [0, -paso], ArrowDown: [0, paso] };
        const movimiento = movimientos[evento.key];
        if (movimiento) {
            evento.preventDefault();
            actual.dx += movimiento[0];
            actual.dy += movimiento[1];
            limitarDesplazamiento(actual);
            dibujar();
        } else if (evento.key === '+' || evento.key === '-') {
            evento.preventDefault();
            cambiarZoom(actual.zoom + (evento.key === '+' ? 0.1 : -0.1));
        }
    });

    window.addEventListener('resize', dibujar);
}

export function iniciarAjusteFotos() {
    document.querySelectorAll('[data-ajuste-fotos]').forEach(iniciarEditor);
}
