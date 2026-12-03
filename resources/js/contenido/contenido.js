// Las páginas viven dentro del panel: heredan sus comportamientos y agregan los suyos.
import '../panel/panel.js';
import { iniciarEditorTexto } from './editor-texto.js';

/**
 * Barra de formato del contenido de una página: inserta sintaxis Markdown
 * alrededor de la selección del <textarea>. Solo edita texto; el servidor
 * lo renderiza con el HTML escapado.
 */
function iniciarBarraFormato() {
    document.querySelectorAll('[data-barra-formato]').forEach((barra) => {
        const campo = document.getElementById(barra.dataset.barraFormato);
        if (!campo) {
            return;
        }
        barra.hidden = false;

        const envolver = (antes, despues, relleno) => {
            const inicio = campo.selectionStart;
            const fin = campo.selectionEnd;
            const elegido = campo.value.slice(inicio, fin) || relleno;
            campo.setRangeText(antes + elegido + despues, inicio, fin, 'end');
            campo.focus();
            campo.setSelectionRange(inicio + antes.length, inicio + antes.length + elegido.length);
            campo.dispatchEvent(new Event('input', { bubbles: true }));
        };

        barra.querySelectorAll('[data-formato]').forEach((boton) => {
            boton.addEventListener('click', () => {
                switch (boton.dataset.formato) {
                    case 'h2': {
                        // Un título va en su propia línea, separado del texto anterior.
                        const antes = campo.selectionStart > 0 && campo.value[campo.selectionStart - 1] !== '\n' ? '\n\n' : '';
                        envolver(`${antes}## `, '\n\n', 'Título');
                        break;
                    }
                    case 'strong':
                        envolver('**', '**', 'texto');
                        break;
                    case 'em':
                        envolver('*', '*', 'texto');
                        break;
                    case 'ul': {
                        const lineas = (campo.value.slice(campo.selectionStart, campo.selectionEnd) || 'Primer punto\nSegundo punto')
                            .split('\n')
                            .filter((linea) => linea.trim() !== '');
                        const lista = `\n${lineas.map((linea) => `- ${linea.trim().replace(/^[-*]\s+/, '')}`).join('\n')}\n\n`;
                        campo.setRangeText(lista, campo.selectionStart, campo.selectionEnd, 'end');
                        campo.focus();
                        break;
                    }
                    case 'a': {
                        const direccion = window.prompt('Dirección del enlace (https://…, mailto: o tel:)', 'https://');
                        if (direccion && /^(https?:\/\/|mailto:|tel:)/i.test(direccion.trim())) {
                            // Espacios y paréntesis romperían la sintaxis del enlace.
                            const destino = direccion.trim().replace(/\s/g, '%20').replace(/\(/g, '%28').replace(/\)/g, '%29');
                            envolver('[', `](${destino})`, 'texto del enlace');
                        }
                        break;
                    }
                    default:
                        break;
                }
            });
        });
    });
}

/**
 * Nueva página: con «Con secciones» se ocultan el texto y la guía de formato
 * (se arma después en el editor visual). Lo oculto se deshabilita para que
 * no viaje en el formulario.
 */
function iniciarModoPagina() {
    const radios = document.querySelectorAll('[data-modo-pagina]');
    if (radios.length === 0) {
        return;
    }
    const aplicar = () => {
        const modo = document.querySelector('[data-modo-pagina]:checked')?.value ?? 'texto';
        document.querySelectorAll('[data-solo-modo]').forEach((bloque) => {
            const visible = bloque.dataset.soloModo === modo;
            bloque.hidden = !visible;
            bloque.querySelectorAll('textarea, input, select').forEach((campo) => (campo.disabled = !visible));
        });
    };
    radios.forEach((radio) => radio.addEventListener('change', aplicar));
    aplicar();
}

iniciarBarraFormato();
iniciarModoPagina();
iniciarEditorTexto();
