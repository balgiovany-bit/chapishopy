/**
 * Editor de texto visual para las páginas de texto simple. La persona
 * selecciona y pulsa «Negrita», «Título», «Lista»… y ve el resultado al
 * momento, sin símbolos. Por dentro se sigue guardando Markdown: al escribir,
 * el contenido del editor se traduce a Markdown y se copia al <textarea>
 * real, que es lo único que viaja al servidor. El servidor nunca acepta HTML
 * y lo vuelve a escapar al mostrar.
 *
 * Sin JavaScript (o si el navegador no permite editar), queda el <textarea>
 * con su barra de formato de siempre.
 *
 * Marcado: <div data-editor-visual="id-del-textarea" contenteditable hidden>
 * y una barra <div data-barra-visual="id-del-textarea"> con botones
 * [data-comando]. Una vista previa opcional: <form data-form-vista-previa>.
 */
import { notificar } from '../comun/dialogos.js';

const ENLACE_PERMITIDO = /^(https?:\/\/|mailto:|tel:)/i;

/** Escapa lo que Markdown leería como formato, para que el texto quede tal cual. */
function escapar(texto) {
    return texto.replace(/([\\`*_[\]])/g, '\\$1');
}

/** Al inicio de un párrafo, «# », «> », «- » o «1. » serían título, cita o lista. */
function escaparInicio(linea) {
    return linea.replace(/^(\s*)(#{1,6}\s|>|[-+]\s|\d+\.\s)/, (_, espacio, marca) => `${espacio}\\${marca}`);
}

function enLinea(nodo) {
    let salida = '';
    nodo.childNodes.forEach((hijo) => {
        if (hijo.nodeType === Node.TEXT_NODE) {
            salida += escapar(hijo.textContent.replace(/ /g, ' ').replace(/\s+/g, ' '));
            return;
        }
        if (hijo.nodeType !== Node.ELEMENT_NODE) {
            return;
        }
        const etiqueta = hijo.tagName;
        const interior = enLinea(hijo);
        if (etiqueta === 'BR') {
            salida += '  \n';
        } else if (interior.trim() === '') {
            salida += interior;
        } else if (etiqueta === 'STRONG' || etiqueta === 'B') {
            salida += `**${interior.trim()}**${/\s$/.test(interior) ? ' ' : ''}`;
        } else if (etiqueta === 'EM' || etiqueta === 'I') {
            salida += `*${interior.trim()}*${/\s$/.test(interior) ? ' ' : ''}`;
        } else if (etiqueta === 'A') {
            const destino = (hijo.getAttribute('href') ?? '').trim();
            salida += ENLACE_PERMITIDO.test(destino)
                ? `[${interior}](${destino.replace(/\s/g, '%20').replace(/\(/g, '%28').replace(/\)/g, '%29')})`
                : interior;
        } else {
            salida += interior;
        }
    });
    return salida;
}

function bloques(raiz) {
    const salida = [];
    let suelto = '';
    const cerrarSuelto = () => {
        if (suelto.trim() !== '') {
            salida.push(escaparInicio(suelto.trim()));
        }
        suelto = '';
    };

    raiz.childNodes.forEach((nodo) => {
        if (nodo.nodeType === Node.TEXT_NODE || ['STRONG', 'B', 'EM', 'I', 'A', 'SPAN', 'BR'].includes(nodo.tagName)) {
            const envoltorio = document.createElement('span');
            envoltorio.append(nodo.cloneNode(true));
            suelto += enLinea(envoltorio);
            return;
        }
        if (nodo.nodeType !== Node.ELEMENT_NODE) {
            return;
        }
        cerrarSuelto();
        const texto = enLinea(nodo).trim();
        switch (nodo.tagName) {
            case 'H1':
            case 'H2':
                if (texto) salida.push(`## ${texto}`);
                break;
            case 'H3':
            case 'H4':
            case 'H5':
            case 'H6':
                if (texto) salida.push(`### ${texto}`);
                break;
            case 'UL':
            case 'OL': {
                const items = [...nodo.children].filter((hijo) => hijo.tagName === 'LI');
                const lineas = items.map((li, i) => `${nodo.tagName === 'OL' ? `${i + 1}.` : '-'} ${enLinea(li).trim()}`).filter((l) => !/^(-|\d+\.)\s*$/.test(l));
                if (lineas.length) salida.push(lineas.join('\n'));
                break;
            }
            case 'BLOCKQUOTE': {
                const interior = bloques(nodo);
                if (interior.trim()) salida.push(interior.split('\n').map((l) => (l ? `> ${l}` : '>')).join('\n'));
                break;
            }
            default: {
                // P, DIV y cualquier otro contenedor: un párrafo (o los bloques que tenga dentro).
                const tieneBloques = [...nodo.children].some((hijo) => ['P', 'DIV', 'UL', 'OL', 'H2', 'H3', 'BLOCKQUOTE'].includes(hijo.tagName));
                if (tieneBloques) {
                    const interior = bloques(nodo);
                    if (interior.trim()) salida.push(interior);
                } else if (texto) {
                    salida.push(escaparInicio(texto));
                }
            }
        }
    });
    cerrarSuelto();
    return salida.join('\n\n');
}

export function aMarkdown(raiz) {
    return bloques(raiz).replace(/\n{3,}/g, '\n\n').trim();
}

function iniciarVistaPrevia(campo, titulo) {
    const formulario = document.querySelector('[data-form-vista-previa]');
    if (!formulario) {
        return () => {};
    }
    let espera;
    let ultimo = null;
    const enviar = () => {
        const valor = `${titulo?.value ?? ''}\n${campo.value}`;
        if (valor === ultimo) {
            return;
        }
        ultimo = valor;
        formulario.querySelector('[name="titulo"]').value = titulo?.value ?? '';
        formulario.querySelector('[name="contenido"]').value = campo.value;
        formulario.submit();
    };
    titulo?.addEventListener('input', () => {
        window.clearTimeout(espera);
        espera = window.setTimeout(enviar, 1500);
    });
    enviar();
    return () => {
        window.clearTimeout(espera);
        espera = window.setTimeout(enviar, 1500);
    };
}

export function iniciarEditorTexto() {
    document.querySelectorAll('[data-editor-visual]').forEach((editor) => {
        const campo = document.getElementById(editor.dataset.editorVisual);
        const barra = document.querySelector(`[data-barra-visual="${editor.dataset.editorVisual}"]`);
        const barraMarkdown = document.querySelector(`[data-barra-formato="${editor.dataset.editorVisual}"]`);
        if (!campo || !barra || typeof document.execCommand !== 'function' || !('isContentEditable' in editor)) {
            return;
        }
        const titulo = campo.form?.querySelector('[name="titulo"]');

        // Desde aquí manda el editor visual; el textarea queda oculto y recibe el Markdown.
        editor.hidden = false;
        barra.hidden = false;
        campo.hidden = true;
        if (barraMarkdown) {
            barraMarkdown.remove();
        }
        document.execCommand('defaultParagraphSeparator', false, 'p');
        document.execCommand('styleWithCSS', false, false);

        const refrescarVistaPrevia = iniciarVistaPrevia(campo, titulo);
        const sincronizar = () => {
            campo.value = aMarkdown(editor);
            campo.dispatchEvent(new Event('input', { bubbles: true }));
            refrescarVistaPrevia();
        };
        const marcarActivos = () => {
            barra.querySelectorAll('[data-comando]').forEach((boton) => {
                const comando = boton.dataset.comando;
                let activo = false;
                if (['bold', 'italic', 'insertUnorderedList', 'insertOrderedList'].includes(comando)) {
                    activo = document.queryCommandState(comando);
                } else if (comando === 'formatBlock') {
                    activo = String(document.queryCommandValue('formatBlock')).toLowerCase() === boton.dataset.valor;
                }
                boton.setAttribute('aria-pressed', String(activo));
            });
        };

        editor.addEventListener('input', sincronizar);
        document.addEventListener('selectionchange', () => {
            if (editor.contains(document.getSelection()?.anchorNode ?? null)) {
                marcarActivos();
            }
        });

        // Pegar trae solo el texto: nada de estilos ni HTML de otro sitio.
        editor.addEventListener('paste', (evento) => {
            evento.preventDefault();
            const texto = evento.clipboardData?.getData('text/plain') ?? '';
            document.execCommand('insertText', false, texto);
        });
        editor.addEventListener('drop', (evento) => evento.preventDefault());

        barra.addEventListener('mousedown', (evento) => {
            // Que pulsar un botón no le quite la selección al texto.
            if (evento.target.closest('[data-comando]')) {
                evento.preventDefault();
            }
        });
        barra.addEventListener('click', (evento) => {
            const boton = evento.target.closest('[data-comando]');
            if (!boton) {
                return;
            }
            editor.focus();
            const { comando, valor } = boton.dataset;
            if (comando === 'formatBlock') {
                // Pulsar otra vez el mismo título lo vuelve párrafo.
                const actual = String(document.queryCommandValue('formatBlock')).toLowerCase();
                document.execCommand('formatBlock', false, actual === valor ? 'p' : valor);
            } else if (comando === 'createLink') {
                const direccion = window.prompt('Dirección del enlace (https://…, mailto: o tel:)', 'https://');
                if (!direccion) {
                    return;
                }
                if (!ENLACE_PERMITIDO.test(direccion.trim())) {
                    notificar('El enlace debe empezar con https://, mailto: o tel:', 'aviso');
                    return;
                }
                if (document.getSelection()?.isCollapsed) {
                    document.execCommand('insertText', false, direccion.trim());
                    return;
                }
                document.execCommand('createLink', false, direccion.trim());
            } else if (comando === 'removeFormat') {
                document.execCommand('removeFormat');
                document.execCommand('unlink');
                document.execCommand('formatBlock', false, 'p');
            } else {
                document.execCommand(comando, false, valor ?? null);
            }
            sincronizar();
            marcarActivos();
        });

        // Si el formulario volvió con errores, el textarea trae lo escrito: se respeta.
        campo.value = campo.value.trim() === '' && editor.textContent.trim() !== '' ? aMarkdown(editor) : campo.value;
        marcarActivos();
    });
}
