// Páginas y apariencia viven dentro del panel: heredan sus comportamientos y agregan los suyos.
import '../panel/panel.js';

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

const PATRON_COLOR = /^#[0-9a-f]{6}$/i;

/** Luminancia relativa (WCAG): solo para elegir el texto legible en la vista previa. */
function luminancia(hex) {
    const canales = [1, 3, 5].map((inicio) => {
        const c = Number.parseInt(hex.slice(inicio, inicio + 2), 16) / 255;
        return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
    });
    return 0.2126 * canales[0] + 0.7152 * canales[1] + 0.0722 * canales[2];
}

function textoSobre(hex) {
    const fondo = luminancia(hex);
    const contraBlanco = 1.05 / (fondo + 0.05);
    const contraOscuro = (fondo + 0.05) / (luminancia('#1c1917') + 0.05);
    return contraBlanco >= contraOscuro ? '#ffffff' : '#1c1917';
}

/**
 * Apariencia: el selector de color y el campo hexadecimal se sincronizan, y la
 * vista previa toma los colores como variables CSS (setProperty no es un estilo
 * en línea: la CSP lo permite).
 */
function iniciarApariencia() {
    const formulario = document.querySelector('[data-apariencia]');
    if (!formulario) {
        return;
    }

    const aplicar = () => {
        const primario = formulario.querySelector('[data-color-hex="color_primario"]')?.value ?? '';
        const secundario = formulario.querySelector('[data-color-hex="color_secundario"]')?.value ?? '';
        if (PATRON_COLOR.test(primario)) {
            formulario.style.setProperty('--vista-primario', primario);
            formulario.style.setProperty('--vista-primario-texto', textoSobre(primario));
        }
        if (PATRON_COLOR.test(secundario)) {
            formulario.style.setProperty('--vista-secundario', secundario);
            formulario.style.setProperty('--vista-secundario-texto', textoSobre(secundario));
        }
    };

    formulario.querySelectorAll('[data-selector-color]').forEach((selector) => {
        const campo = document.getElementById(selector.dataset.selectorColor);
        if (!campo) {
            return;
        }
        selector.hidden = false;
        selector.addEventListener('input', () => {
            campo.value = selector.value.toUpperCase();
            aplicar();
        });
        campo.addEventListener('input', () => {
            if (PATRON_COLOR.test(campo.value)) {
                selector.value = campo.value.toLowerCase();
            }
            aplicar();
        });
    });

    aplicar();
}

iniciarBarraFormato();
iniciarApariencia();
