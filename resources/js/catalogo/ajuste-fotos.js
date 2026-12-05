import { aBlob, crearLienzoEncuadre, dibujarRecorte, girar, limitarDesplazamiento } from '../comun/encuadre.js';

/**
 * Editor de fotos de producto, en el navegador y sin dependencias: cada foto
 * elegida se encuadra (forma, acercamiento, posición y giro) antes de
 * subirla. La geometría y el lienzo viven en comun/encuadre.js; aquí, la cola
 * de fotos, el diálogo y el <input> del formulario.
 */

const FORMAS = ['cuadrada', 'vertical', 'horizontal'];
// 1600 px es el ancho mayor que guarda el almacén: enviar más solo hace más lenta la subida.
// Con calidad 0.85 cada foto queda por debajo de 1 MB y seis caben en un solo envío.
const LADO_MAXIMO_SALIDA = 1600;

function iniciarEditor(entrada) {
    const dialogo = document.querySelector('[data-editor-foto]');
    const lista = document.getElementById(entrada.dataset.lista);
    const aviso = document.getElementById(entrada.dataset.aviso);
    const plantilla = document.querySelector('[data-plantilla-foto-elegida]');
    if (!dialogo || !lista || !plantilla || typeof DataTransfer === 'undefined' || typeof createImageBitmap === 'undefined') {
        return; // Sin soporte: el formulario sube las fotos tal cual, como antes.
    }

    const lienzo = dialogo.querySelector('[data-editor-lienzo]');
    const zoom = dialogo.querySelector('[data-editor-zoom]');
    const formas = [...dialogo.querySelectorAll('[data-editor-forma]')];
    const contador = dialogo.querySelector('[data-editor-contador]');
    const maximo = Number(entrada.dataset.maximo) || 6;
    const formaInicial = FORMAS.includes(entrada.dataset.forma) ? entrada.dataset.forma : 'cuadrada';

    /** @type {Array<import('../comun/encuadre.js').Foto & {archivo: File|null}>} */
    let fotos = [];
    let cola = []; // índices pendientes de revisar en el editor
    let actual = null;
    let ultimaForma = formaInicial;

    const encuadre = crearLienzoEncuadre(lienzo, {
        actual: () => actual,
        alCambiarZoom: (valor) => (zoom.value = String(valor)),
    });
    const { dibujar } = encuadre;

    const avisar = (mensaje) => {
        aviso.textContent = mensaje;
        aviso.hidden = mensaje === '';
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

    zoom.addEventListener('input', () => actual && encuadre.cambiarZoom(Number(zoom.value)));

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
}

export function iniciarAjusteFotos() {
    document.querySelectorAll('[data-ajuste-fotos]').forEach(iniciarEditor);
}
