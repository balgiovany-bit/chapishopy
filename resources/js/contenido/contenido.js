// Páginas y apariencia viven dentro del panel: heredan sus comportamientos y agregan los suyos.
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

const PATRON_COLOR = /^#[0-9a-f]{6}$/i;
const TINTA_OSCURA = '#1c1917';

/** Luminancia relativa (WCAG): solo para elegir el texto legible en la vista previa. */
function luminancia(hex) {
    const canales = [1, 3, 5].map((inicio) => {
        const c = Number.parseInt(hex.slice(inicio, inicio + 2), 16) / 255;
        return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
    });
    return 0.2126 * canales[0] + 0.7152 * canales[1] + 0.0722 * canales[2];
}

function contraste(a, b) {
    const claro = Math.max(luminancia(a), luminancia(b));
    const oscuro = Math.min(luminancia(a), luminancia(b));
    return (claro + 0.05) / (oscuro + 0.05);
}

/** Mismo criterio que TemaVitrina: blanco u oscuro, el que se lea mejor. */
function textoSobre(hex) {
    return contraste(hex, '#ffffff') >= contraste(hex, TINTA_OSCURA) ? '#ffffff' : TINTA_OSCURA;
}

/** Proporción de la foto de las tarjetas. Las mismas clases que PersonalizacionVitrina::claseFoto. */
const ASPECTOS = { cuadrada: 'aspect-square', vertical: 'aspect-4/5', horizontal: 'aspect-4/3' };

/**
 * Apariencia: colores, paletas, vista previa en vivo y orden de secciones.
 * La vista previa usa las mismas clases que la vitrina; aquí solo se cambian
 * atributos data-*, variables CSS (setProperty no es un estilo en línea: la
 * CSP lo permite) y textContent. Nunca se inserta HTML.
 */
function iniciarApariencia() {
    const formulario = document.querySelector('[data-apariencia]');
    if (!formulario) {
        return;
    }
    const previa = formulario.querySelector('[data-vista-previa]');

    const elegido = (nombre) => formulario.querySelector(`input[name="${nombre}"]:checked`)?.value ?? '';
    const marcado = (nombre) => formulario.querySelector(`input[type="checkbox"][name="${nombre}"]`)?.checked ?? false;
    const texto = (nombre) => (formulario.querySelector(`[name="${nombre}"]`)?.value ?? '').trim();
    const campoColor = (campo) => formulario.querySelector(`[data-color-hex="${campo}"]`);

    const aplicarColores = () => {
        const primario = campoColor('color_primario')?.value ?? '';
        const secundario = campoColor('color_secundario')?.value ?? '';

        if (PATRON_COLOR.test(primario)) {
            const legible = contraste(primario, '#ffffff') >= 3;
            formulario.style.setProperty('--color-tienda', primario);
            formulario.style.setProperty('--color-tienda-texto', textoSobre(primario));
            formulario.style.setProperty('--color-tienda-tinta', legible ? primario : TINTA_OSCURA);
            const aviso = formulario.querySelector('[data-aviso-contraste]');
            aviso?.classList.toggle('hidden', legible);
            aviso?.classList.toggle('flex', !legible);
        }
        if (PATRON_COLOR.test(secundario)) {
            formulario.style.setProperty('--color-tienda-secundario', secundario);
            formulario.style.setProperty('--color-tienda-secundario-texto', textoSobre(secundario));
        }

        formulario.querySelectorAll('[data-paleta]').forEach((boton) => {
            const igual = boton.dataset.primario.toUpperCase() === primario.toUpperCase()
                && boton.dataset.secundario.toUpperCase() === secundario.toUpperCase();
            boton.setAttribute('aria-pressed', igual ? 'true' : 'false');
        });
    };

    const actualizarVentajas = () => {
        const lista = previa.querySelector('[data-vp-ventajas]');
        if (!lista) {
            return;
        }
        const filas = [...formulario.querySelectorAll('[data-ventaja-texto]')]
            .map((entrada) => ({
                texto: entrada.value.trim(),
                icono: formulario.querySelector(`[data-ventaja-icono="${entrada.dataset.ventajaTexto}"]`)?.value ?? '',
            }))
            .filter((fila) => fila.texto !== '');

        lista.replaceChildren(...filas.map((fila) => {
            const elemento = document.createElement('li');
            elemento.className = 'flex items-center gap-1.5 rounded-caja bg-white/80 px-2 py-1.5 text-[9px] font-medium text-stone-700 ring-1 ring-stone-200/70';
            const circulo = document.createElement('span');
            circulo.className = 'grid size-5 shrink-0 place-items-center rounded-full bg-tienda/10 text-tienda-tinta';
            const icono = [...formulario.querySelectorAll('template[data-plantilla-icono]')].find((t) => t.dataset.plantillaIcono === fila.icono);
            if (icono) {
                circulo.append(icono.content.cloneNode(true));
            }
            const etiqueta = document.createElement('span');
            etiqueta.textContent = fila.texto;
            elemento.append(circulo, etiqueta);
            return elemento;
        }));
        lista.hidden = !marcado('vitrina[secciones][ventajas][visible]') || filas.length === 0;
    };

    const actualizarPrevia = () => {
        if (!previa) {
            return;
        }
        const plantilla = elegido('plantilla');
        const tipografia = elegido('vitrina[tipografia]');
        const foto = elegido('vitrina[foto_producto]');

        previa.dataset.plantilla = plantilla;
        previa.dataset.tipografia = tipografia === 'plantilla' ? (plantilla === 'minimalista' ? 'elegante' : 'moderna') : tipografia;
        previa.dataset.esquinas = elegido('vitrina[esquinas]');
        previa.dataset.fondo = elegido('vitrina[fondo]');

        previa.querySelectorAll('[data-vp-cabecera]').forEach((cabecera) => {
            cabecera.hidden = (cabecera.dataset.vpCabecera === 'color') !== (plantilla === 'moderna');
        });

        const portada = plantilla === 'minimalista' ? 'minimalista' : elegido('vitrina[portada_estilo]');
        previa.querySelectorAll('[data-vp-portada]').forEach((bloque) => {
            bloque.hidden = bloque.dataset.vpPortada !== portada;
        });

        previa.querySelectorAll('[data-vp-texto]').forEach((elemento) => {
            const valor = texto(`vitrina[${elemento.dataset.vpTexto}]`);
            elemento.textContent = valor || elemento.dataset.defecto || '';
            elemento.hidden = elemento.textContent === '';
        });

        const anuncio = previa.querySelector('[data-vp-anuncio]');
        if (anuncio) {
            anuncio.textContent = texto('vitrina[anuncio]');
            anuncio.hidden = anuncio.textContent === '';
        }

        const efectiva = foto === 'plantilla' ? (plantilla === 'clasica' ? 'cuadrada' : 'vertical') : foto;
        previa.querySelectorAll('[data-vp-foto]').forEach((marco) => {
            marco.classList.remove(...Object.values(ASPECTOS));
            marco.classList.add(ASPECTOS[efectiva] ?? ASPECTOS.cuadrada);
        });
        previa.querySelectorAll('[data-vp-descripcion]').forEach((descripcion) => {
            descripcion.hidden = !marcado('vitrina[mostrar_descripcion]');
        });
        previa.querySelectorAll('[data-vp-pie]').forEach((pie) => {
            pie.hidden = pie.dataset.vpPie !== elegido('vitrina[pie]');
        });

        actualizarVentajas();
    };

    // Selector de color y campo hexadecimal, sincronizados.
    formulario.querySelectorAll('[data-selector-color]').forEach((selector) => {
        const campo = document.getElementById(selector.dataset.selectorColor);
        if (!campo) {
            return;
        }
        selector.hidden = false;
        selector.addEventListener('input', () => {
            campo.value = selector.value.toUpperCase();
            aplicarColores();
        });
        campo.addEventListener('input', () => {
            if (PATRON_COLOR.test(campo.value)) {
                selector.value = campo.value.toLowerCase();
            }
        });
    });

    // Paletas sugeridas: sus colores son constantes del servidor.
    const paletas = formulario.querySelector('[data-paletas]');
    if (paletas) {
        paletas.hidden = false;
        paletas.querySelectorAll('[data-muestra-color]').forEach((muestra) => {
            if (PATRON_COLOR.test(muestra.dataset.muestraColor)) {
                muestra.style.backgroundColor = muestra.dataset.muestraColor;
            }
        });
        paletas.addEventListener('click', (evento) => {
            const boton = evento.target.closest('[data-paleta]');
            if (!boton) {
                return;
            }
            [['color_primario', boton.dataset.primario], ['color_secundario', boton.dataset.secundario]].forEach(([campo, color]) => {
                const entrada = campoColor(campo);
                if (entrada) {
                    entrada.value = color;
                    // Avisa del cambio (vista previa y botón de guardar).
                    entrada.dispatchEvent(new Event('input', { bubbles: true }));
                    const selector = formulario.querySelector(`[data-selector-color="${entrada.id}"]`);
                    if (selector) {
                        selector.value = color.toLowerCase();
                    }
                }
            });
            aplicarColores();
        });
    }

    formulario.addEventListener('input', () => {
        aplicarColores();
        actualizarPrevia();
    });
    formulario.addEventListener('change', actualizarPrevia);

    aplicarColores();
    actualizarPrevia();
}

/**
 * Orden de las secciones de la portada: con JavaScript, flechas para subir y
 * bajar; sin JavaScript, el número de posición. Las dos formas envían lo mismo.
 */
function iniciarOrdenSecciones() {
    const lista = document.querySelector('[data-lista-secciones]');
    if (!lista) {
        return;
    }

    const renumerar = () => {
        [...lista.children].forEach((fila, indice) => {
            const posicion = fila.querySelector('[data-orden-seccion]');
            if (posicion) {
                posicion.value = String(indice + 1);
            }
        });
    };

    lista.querySelectorAll('[data-orden-seccion]').forEach((posicion) => {
        posicion.hidden = true;
    });
    lista.querySelectorAll('[data-flechas-seccion]').forEach((flechas) => {
        flechas.classList.replace('hidden', 'flex');
    });

    lista.addEventListener('click', (evento) => {
        const subir = evento.target.closest('[data-subir-seccion]');
        const bajar = evento.target.closest('[data-bajar-seccion]');
        const fila = evento.target.closest('[data-seccion]');
        if (!fila || (!subir && !bajar)) {
            return;
        }
        if (subir && fila.previousElementSibling) {
            fila.previousElementSibling.before(fila);
        }
        if (bajar && fila.nextElementSibling) {
            fila.nextElementSibling.after(fila);
        }
        renumerar();
        lista.dispatchEvent(new Event('change', { bubbles: true }));
        (subir ?? bajar).focus();
    });

    renumerar();
}

/**
 * Menú de la tienda. El enlace de «Otro sitio» se muestra solo al elegirlo;
 * los renglones se suben, bajan o vacían. Al mover se intercambian los
 * valores (no los nodos) para que los nombres elementos[0..7] sigan en orden.
 * Con «Sus categorías» se atenúa la lista de enlaces propios.
 */
function iniciarMenuVitrina() {
    const formulario = document.querySelector('form[data-menu-vitrina]');
    if (!formulario) {
        return;
    }

    const mostrarUrl = (selector) => {
        const url = selector.parentElement.querySelector('[data-url-otro]');
        if (url) {
            url.hidden = selector.value !== 'otro';
        }
    };
    formulario.querySelectorAll('[data-destino]').forEach((selector) => {
        selector.addEventListener('change', () => mostrarUrl(selector));
        mostrarUrl(selector);
    });

    const filas = () => [...formulario.querySelectorAll('[data-fila-menu]')];
    const valores = (fila) => Object.fromEntries([...fila.querySelectorAll('[data-campo-fila]')].map((c) => [c.dataset.campoFila, c.value]));
    const poner = (fila, datos) => {
        fila.querySelectorAll('[data-campo-fila]').forEach((campo) => {
            campo.value = datos[campo.dataset.campoFila] ?? '';
        });
        mostrarUrl(fila.querySelector('[data-destino]'));
    };
    const actualizarFlechas = () => {
        const todas = filas();
        todas.forEach((fila, i) => {
            fila.querySelector('[data-subir]').disabled = i === 0;
            fila.querySelector('[data-bajar]').disabled = i === todas.length - 1;
        });
    };

    formulario.querySelector('[data-filas-menu]')?.addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-subir], [data-bajar], [data-vaciar]');
        if (!boton) {
            return;
        }
        const todas = filas();
        const fila = boton.closest('[data-fila-menu]');
        const i = todas.indexOf(fila);

        if ('vaciar' in boton.dataset) {
            poner(fila, { texto: '', destino: '', url: '' });
        } else {
            const otra = todas[i + ('subir' in boton.dataset ? -1 : 1)];
            if (!otra) {
                return;
            }
            const datos = valores(fila);
            poner(fila, valores(otra));
            poner(otra, datos);
            otra.querySelector('[data-campo-fila="texto"]').focus();
        }
    });

    const propio = formulario.querySelector('[data-menu-propio]');
    const aplicarModo = () => {
        const elegido = formulario.querySelector('[data-modo-menu]:checked')?.value;
        propio?.classList.toggle('opacity-50', elegido !== 'propio');
    };
    formulario.querySelectorAll('[data-modo-menu]').forEach((radio) => radio.addEventListener('change', aplicarModo));

    actualizarFlechas();
    aplicarModo();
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
iniciarApariencia();
iniciarOrdenSecciones();
iniciarMenuVitrina();
iniciarModoPagina();
iniciarEditorTexto();
