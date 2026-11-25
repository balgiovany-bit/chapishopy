import { iniciarAlertas, iniciarDesplegables, iniciarEnvioUnico } from '../comun/interfaz.js';

/**
 * Vitrina pública. Todo funciona sin JavaScript (formularios normales y un
 * <select> de combinaciones); esto solo lo hace más cómodo. Ningún monto que
 * se calcule aquí viaja al servidor: el precio se muestra, el servidor cobra.
 */

/** "1234.50" → "Q1,234.50" sin pasar por números de punto flotante. */
function formatearMonto(monto) {
    const [entero, decimales = '00'] = String(monto).split('.');
    const conComas = entero.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    return `Q${conComas}.${decimales.padEnd(2, '0').slice(0, 2)}`;
}

/** Misma huella que el servidor: ids de valores ordenados de menor a mayor, unidos con guion. */
function huellaDe(ids) {
    return [...ids].map(Number).sort((a, b) => a - b).join('-');
}

/**
 * Selector de variantes: [data-selector-variantes] con un JSON en
 * [data-selector-datos]. Elegir valores arma la huella, encuentra la variante,
 * actualiza precio y disponibilidad, y marca los valores que con lo ya elegido
 * llevan a una combinación agotada o inexistente.
 */
function iniciarSelectorVariantes() {
    const contenedor = document.querySelector('[data-selector-variantes]');
    const datos = contenedor?.querySelector('[data-selector-datos]');
    const botones = contenedor?.querySelector('[data-selector-botones]');
    if (!contenedor || !datos || !botones) {
        return;
    }

    let selector;
    try {
        selector = JSON.parse(datos.textContent);
    } catch {
        return;
    }

    const formulario = contenedor.closest('form');
    const lista = contenedor.querySelector('[data-selector-lista]');
    const campoVariante = contenedor.querySelector('[data-variante-select]');
    const precio = document.querySelector('[data-precio]');
    const comparacion = document.querySelector('[data-precio-comparacion]');
    const estado = document.querySelector('[data-estado-variante]');
    const botonAgregar = formulario?.querySelector('[data-boton-agregar]');
    const textoAgregar = formulario?.querySelector('[data-texto-agregar]');
    const radios = [...botones.querySelectorAll('[data-valor-opcion]')];
    const porHuella = new Map(selector.variantes.map((variante) => [variante.huella, variante]));

    botones.hidden = false;
    if (lista) {
        lista.hidden = true;
    }

    const elegidos = () => {
        const valores = new Map();
        radios.filter((radio) => radio.checked).forEach((radio) => valores.set(radio.dataset.opcion, radio.value));
        return valores;
    };

    const pintar = () => {
        const seleccion = elegidos();
        const completa = seleccion.size === selector.opciones.length;
        const variante = completa ? porHuella.get(huellaDe(seleccion.values())) : undefined;

        // Marca cada valor según la combinación que produciría con lo demás ya elegido.
        radios.forEach((radio) => {
            const prueba = new Map(seleccion);
            prueba.set(radio.dataset.opcion, radio.value);
            const candidata = prueba.size === selector.opciones.length ? porHuella.get(huellaDe(prueba.values())) : undefined;
            const agotado = prueba.size === selector.opciones.length && (!candidata || !candidata.disponible);
            radio.toggleAttribute('data-agotado', agotado);
        });

        selector.opciones.forEach((opcion) => {
            const marcado = radios.find((radio) => radio.dataset.opcion === String(opcion.id) && radio.checked);
            const destino = botones.querySelector(`[data-opcion-elegida="${opcion.id}"]`);
            if (destino) {
                destino.textContent = marcado ? marcado.dataset.etiqueta : '';
            }
        });

        const vendible = Boolean(variante && variante.disponible);
        if (campoVariante) {
            campoVariante.value = variante ? String(variante.id) : '';
        }
        if (variante && precio) {
            precio.textContent = formatearMonto(variante.precio);
        }
        if (comparacion) {
            comparacion.hidden = !(variante && variante.precio_comparacion);
            if (variante?.precio_comparacion) {
                comparacion.textContent = formatearMonto(variante.precio_comparacion);
            }
        }
        if (estado) {
            estado.textContent = !completa ? 'Elija una opción' : variante ? (variante.disponible ? 'Disponible' : 'Agotado') : 'Esta combinación no existe';
            estado.classList.toggle('text-red-600', completa && !vendible);
            estado.classList.toggle('text-tienda-tinta', vendible);
        }
        if (botonAgregar) {
            botonAgregar.disabled = !vendible;
        }
        if (textoAgregar) {
            textoAgregar.textContent = vendible ? 'Agregar al carrito' : completa ? 'No disponible' : 'Elija una opción';
        }
    };

    radios.forEach((radio) => radio.addEventListener('change', pintar));
    pintar();
}

/** Galería: las miniaturas cambian la foto principal. */
function iniciarGaleria() {
    const galeria = document.querySelector('[data-galeria]');
    const principal = galeria?.querySelector('[data-galeria-principal]');
    if (!galeria || !principal) {
        return;
    }

    galeria.querySelectorAll('[data-galeria-miniatura]').forEach((miniatura, _indice, todas) => {
        miniatura.addEventListener('click', () => {
            principal.src = miniatura.dataset.src;
            principal.alt = miniatura.dataset.alt;
            todas.forEach((otra) => otra.setAttribute('aria-pressed', String(otra === miniatura)));
        });
    });
}

/** Botones + y − alrededor de un campo de cantidad: [data-cantidad]. */
function iniciarCantidades() {
    document.querySelectorAll('[data-cantidad]').forEach((grupo) => {
        const campo = grupo.querySelector('input[type="number"]');
        if (!campo) {
            return;
        }
        const ajustar = (paso) => {
            const minimo = Number(campo.min) || 1;
            const maximo = Number(campo.max) || 99;
            const actual = Number.parseInt(campo.value, 10) || minimo;
            campo.value = String(Math.min(maximo, Math.max(minimo, actual + paso)));
        };
        grupo.querySelector('[data-cantidad-menos]')?.addEventListener('click', () => ajustar(-1));
        grupo.querySelector('[data-cantidad-mas]')?.addEventListener('click', () => ajustar(1));
    });

    // En el carrito, cambiar la cantidad la guarda sin tener que pulsar "Actualizar".
    document.querySelectorAll('form[data-cantidad-carrito]').forEach((formulario) => {
        const campo = formulario.querySelector('input[name="cantidad"]');
        formulario.querySelector('[data-cantidad-actualizar]')?.classList.add('sr-only');
        campo?.addEventListener('change', () => formulario.requestSubmit());
    });
}

/**
 * Agregar al carrito sin salir de la página. Si algo no sale como se espera,
 * se envía el formulario de la forma normal y responde el servidor.
 */
function iniciarAgregarAlCarrito() {
    const formulario = document.querySelector('form[data-agregar-carrito]');
    const aviso = document.querySelector('[data-aviso-carrito]');
    if (!formulario || !aviso || !window.fetch) {
        return;
    }
    const textoAviso = aviso.querySelector('[data-aviso-carrito-texto]');
    const boton = formulario.querySelector('[data-boton-agregar]');
    const textoBoton = formulario.querySelector('[data-texto-agregar]');
    let temporizador;

    // El envío único lo maneja este módulo: reactiva el botón al terminar.
    formulario.removeAttribute('data-envio-unico');

    const mostrarAviso = (mensaje, esError) => {
        textoAviso.textContent = mensaje;
        aviso.classList.toggle('bg-red-700', esError);
        aviso.classList.toggle('bg-stone-950', !esError);
        aviso.hidden = false;
        window.clearTimeout(temporizador);
        temporizador = window.setTimeout(() => {
            aviso.hidden = true;
        }, 5000);
    };

    formulario.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        const textoOriginal = textoBoton?.textContent;
        boton.disabled = true;
        if (textoBoton) {
            textoBoton.textContent = 'Agregando…';
        }

        try {
            const respuesta = await fetch(formulario.action, {
                method: 'POST',
                body: new FormData(formulario),
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            const cuerpo = await respuesta.json().catch(() => ({}));

            if (respuesta.ok) {
                document.querySelectorAll('[data-unidades-carrito]').forEach((contador) => {
                    contador.textContent = String(cuerpo.unidades ?? '');
                    contador.hidden = !cuerpo.unidades;
                });
                mostrarAviso(cuerpo.mensaje || 'Producto agregado al carrito.', false);
            } else if (respuesta.status === 422) {
                const primerError = Object.values(cuerpo.errors || {})[0];
                mostrarAviso((Array.isArray(primerError) ? primerError[0] : cuerpo.message) || 'No se pudo agregar.', true);
            } else {
                formulario.submit();
                return;
            }
        } catch {
            formulario.submit();
            return;
        }

        boton.disabled = false;
        if (textoBoton) {
            textoBoton.textContent = textoOriginal;
        }
    });
}

iniciarAgregarAlCarrito();
iniciarDesplegables();
iniciarAlertas();
iniciarEnvioUnico();
iniciarSelectorVariantes();
iniciarGaleria();
iniciarCantidades();
