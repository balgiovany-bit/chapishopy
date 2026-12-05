import { aBlob, crearLienzoEncuadre, dibujarRecorte, girar, limitarDesplazamiento } from '../comun/encuadre.js';

/**
 * Recorte de las imágenes de las secciones antes de subirlas (aprobado el
 * 04/12/2026). Mismo encuadre que las fotos de producto (comun/encuadre.js):
 * forma, acercar, mover y girar. El diálogo se arma con createElement y
 * textContent; no hay HTML ni estilos en línea.
 *
 * recortarImagen(archivo, forma) devuelve el archivo recortado, el original
 * si eligió «Usar sin recortar», o null si canceló.
 */

const FORMAS = { original: 'Original', panoramica: 'Panorámica', ancha: 'Ancha', horizontal: 'Horizontal', cuadrada: 'Cuadrada', vertical: 'Vertical' };
// El almacén guarda hasta 1600 px de lado: más solo hace más lenta la subida.
const LADO_MAXIMO_SALIDA = 1600;
const PESO_MAXIMO = 5 * 1024 * 1024;

function el(etiqueta, atributos = {}, ...hijos) {
    const elemento = document.createElement(etiqueta);
    for (const [nombre, valor] of Object.entries(atributos)) {
        if (nombre === 'text') elemento.textContent = valor;
        else if (nombre.startsWith('on')) elemento.addEventListener(nombre.slice(2), valor);
        else if (valor !== null && valor !== undefined && valor !== false) elemento.setAttribute(nombre, valor === true ? '' : valor);
    }
    elemento.append(...hijos.filter(Boolean));
    return elemento;
}

/**
 * Un PNG o WebP puede traer transparencia (un logo): se conserva en WebP, o en
 * PNG si el navegador no codifica WebP. Si así pesa demasiado, va en JPEG.
 */
async function archivoDe(foto, transparencia) {
    if (transparencia) {
        const blob = await aBlob(dibujarRecorte(foto, LADO_MAXIMO_SALIDA, null), 'image/webp', 0.9);
        if (blob.size <= PESO_MAXIMO) {
            const extension = blob.type === 'image/webp' ? 'webp' : 'png';
            return new File([blob], `imagen-${Date.now()}.${extension}`, { type: blob.type });
        }
    }
    const blob = await aBlob(dibujarRecorte(foto, LADO_MAXIMO_SALIDA), 'image/jpeg', 0.85);
    return new File([blob], `imagen-${Date.now()}.jpg`, { type: 'image/jpeg' });
}

export async function recortarImagen(archivo, formaInicial = 'original') {
    if (typeof createImageBitmap === 'undefined' || typeof HTMLDialogElement === 'undefined') {
        return archivo; // Sin soporte: se sube como viene, como antes.
    }

    let fuente;
    try {
        fuente = await createImageBitmap(archivo);
    } catch {
        return archivo; // Que el servidor diga qué tiene el archivo.
    }

    /** @type {import('../comun/encuadre.js').Foto} */
    const foto = { fuente, forma: formaInicial in FORMAS ? formaInicial : 'original', zoom: 1, dx: 0, dy: 0 };
    const transparencia = archivo.type === 'image/png' || archivo.type === 'image/webp';

    const lienzo = el('canvas', {
        tabindex: '0',
        'aria-label': 'Vista previa. Arrastre la imagen o use las flechas para encuadrarla.',
        class: 'block aspect-square w-full cursor-grab touch-none rounded-xl bg-stone-800 outline-none focus-visible:ring-2 focus-visible:ring-marca-500 active:cursor-grabbing',
    });
    const zoom = el('input', { type: 'range', id: 'zoom-recorte', min: '1', max: '4', step: '0.01', value: '1', class: 'min-w-0 flex-1 accent-marca-600' });
    const encuadre = crearLienzoEncuadre(lienzo, { actual: () => foto, alCambiarZoom: (valor) => (zoom.value = String(valor)) });

    const formas = Object.entries(FORMAS).map(([valor, etiqueta]) => {
        const radio = el('input', { type: 'radio', name: 'forma_recorte', value: valor, class: 'sr-only', checked: valor === foto.forma });
        radio.addEventListener('change', () => {
            foto.forma = valor;
            limitarDesplazamiento(foto);
            encuadre.dibujar();
        });
        return el(
            'label',
            { class: 'flex cursor-pointer items-center justify-center rounded-lg px-2 py-1.5 text-xs font-medium text-stone-700 ring-1 ring-stone-200 has-checked:bg-marca-50 has-checked:text-marca-800 has-checked:ring-marca-400' },
            radio,
            etiqueta,
        );
    });

    const dialogo = el(
        'dialog',
        {
            'aria-labelledby': 'titulo-recorte',
            class: 'm-auto w-[min(34rem,calc(100%-1.5rem))] max-h-[calc(100dvh-1.5rem)] overflow-y-auto rounded-2xl bg-white p-0 shadow-xl backdrop:bg-stone-900/60',
        },
        el(
            'div',
            { class: 'space-y-4 p-5' },
            el('h2', { id: 'titulo-recorte', class: 'text-base font-semibold text-stone-900', text: 'Recortar imagen' }),
            lienzo,
            el('p', { class: 'text-xs text-stone-500', text: 'Arrastre la imagen para encuadrarla. Lo que queda dentro del marco es lo que se sube. En una portada, la vitrina puede recortar un poco las orillas según la pantalla.' }),
            el('fieldset', {}, el('legend', { class: 'text-sm font-medium text-stone-700', text: 'Forma' }), el('div', { class: 'mt-2 grid grid-cols-3 gap-2' }, ...formas)),
            el(
                'div',
                { class: 'flex items-center gap-3' },
                el('label', { for: 'zoom-recorte', class: 'text-sm font-medium text-stone-700', text: 'Acercar' }),
                zoom,
                el('button', { type: 'button', 'data-recorte-girar': true, class: 'boton boton-secundario boton-chico', 'aria-label': 'Girar a la derecha', text: 'Girar' }),
            ),
            el(
                'div',
                { class: 'flex flex-wrap justify-end gap-2 border-t border-stone-100 pt-4' },
                el('button', { type: 'button', 'data-recorte-cancelar': true, class: 'boton boton-secundario mr-auto', text: 'Cancelar' }),
                el('button', { type: 'button', 'data-recorte-original': true, class: 'boton boton-secundario', text: 'Usar sin recortar' }),
                el('button', { type: 'button', 'data-recorte-aplicar': true, class: 'boton boton-primario', text: 'Recortar y subir' }),
            ),
        ),
    );

    zoom.addEventListener('input', () => encuadre.cambiarZoom(Number(zoom.value)));
    dialogo.querySelector('[data-recorte-girar]').addEventListener('click', () => {
        foto.fuente = girar(foto.fuente);
        foto.dx = 0;
        foto.dy = 0;
        encuadre.dibujar();
    });

    document.body.append(dialogo);
    dialogo.showModal();
    encuadre.dibujar();
    lienzo.focus();

    const resultado = await new Promise((resolver) => {
        dialogo.querySelector('[data-recorte-cancelar]').addEventListener('click', () => resolver(null));
        dialogo.querySelector('[data-recorte-original]').addEventListener('click', () => resolver(archivo));
        dialogo.addEventListener('cancel', (evento) => {
            evento.preventDefault();
            resolver(null);
        });
        dialogo.querySelector('[data-recorte-aplicar]').addEventListener('click', async () => {
            try {
                resolver(await archivoDe(foto, transparencia));
            } catch {
                resolver(archivo);
            }
        });
    });

    encuadre.destruir();
    dialogo.close();
    dialogo.remove();
    return resultado;
}
