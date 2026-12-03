import { iniciarAlertas, iniciarDesplegables, iniciarEnvioUnico, iniciarMapasSiHay, iniciarMunicipiosPorDepartamento } from '../comun/interfaz.js';
import { iniciarSecciones } from './secciones.js';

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

/** Tope de unidades por renglón del carrito (CarritoItem::CANTIDAD_MAXIMA). */
const CANTIDAD_MAXIMA = 99;

/** Mismo texto que la vista: "quedan" solo llega cuando son pocas unidades. */
function textoDisponibilidad(variante) {
    if (!variante.disponible) {
        return 'Agotado';
    }
    if (variante.quedan === 1) {
        return '¡Última unidad!';
    }
    if (variante.quedan) {
        return `¡Últimas ${variante.quedan} unidades!`;
    }
    return variante.disponibles >= CANTIDAD_MAXIMA ? `Más de ${CANTIDAD_MAXIMA} disponibles` : `${variante.disponibles} disponibles`;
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
    const campoCantidad = formulario?.querySelector('[data-cantidad-producto]');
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
            estado.textContent = !completa ? 'Elija una opción' : variante ? textoDisponibilidad(variante) : 'Esta combinación no existe';
            estado.classList.toggle('text-red-600', completa && !vendible);
            estado.classList.toggle('text-tienda-tinta', vendible);
        }
        if (botonAgregar) {
            botonAgregar.disabled = !vendible;
        }
        // La cantidad no pasa de lo que hay de esta variante.
        if (campoCantidad && vendible) {
            campoCantidad.max = String(variante.disponibles);
            if ((Number.parseInt(campoCantidad.value, 10) || 1) > variante.disponibles) {
                campoCantidad.value = String(variante.disponibles);
            }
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
    formulario.dataset.envioLibre = '';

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

/**
 * Checkout: muestra la sección del método de entrega elegido (la otra se
 * deshabilita para que sus campos no viajen) y pide al servidor los totales
 * cada vez que cambia la zona, el punto o el cupón. Los montos que llegan son
 * solo para mostrar; el pedido los vuelve a calcular al confirmarse.
 */
function iniciarCheckout() {
    const formulario = document.querySelector('form[data-checkout]');
    if (!formulario) {
        return;
    }

    const secciones = {
        envio: formulario.querySelector('[data-seccion-envio]'),
        retiro: formulario.querySelector('[data-seccion-retiro]'),
    };
    const salida = (nombre) => formulario.querySelector(`[data-resumen="${nombre}"]`);
    const filaDescuento = formulario.querySelector('[data-fila-descuento]');
    const errores = {
        cupon: formulario.querySelector('[data-error-campo="cupon"]'),
        municipio_id: formulario.querySelector('[data-error-campo="municipio_id"]'),
        punto_retiro_id: formulario.querySelector('[data-error-campo="municipio_id"]'),
    };
    let solicitud = 0;

    const metodoElegido = () => formulario.querySelector('[data-metodo]:checked')?.value ?? '';

    const mostrarSeccion = () => {
        const metodo = metodoElegido();
        Object.entries(secciones).forEach(([nombre, seccion]) => {
            if (!seccion) {
                return;
            }
            const activa = nombre === metodo;
            seccion.hidden = !activa;
            seccion.querySelectorAll('input, select, textarea').forEach((campo) => {
                campo.disabled = !activa;
            });
        });
    };

    const cotizar = async () => {
        const datos = new FormData(formulario);
        const parametros = new URLSearchParams();
        ['metodo_entrega', 'departamento_id', 'municipio_id', 'punto_retiro_id', 'cupon'].forEach((campo) => {
            const valor = datos.get(campo);
            if (valor) {
                parametros.set(campo, String(valor));
            }
        });

        const numero = ++solicitud;
        try {
            const respuesta = await fetch(`${formulario.dataset.cotizacionUrl}?${parametros.toString()}`, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (!respuesta.ok || numero !== solicitud) {
                return;
            }
            const cotizacion = await respuesta.json();

            const hayDescuento = cotizacion.descuento && cotizacion.descuento !== '0.00';
            if (filaDescuento) {
                filaDescuento.hidden = !hayDescuento;
            }
            if (hayDescuento) {
                salida('descuento').textContent = formatearMonto(cotizacion.descuento);
            }
            salida('envio').textContent = cotizacion.envio === null ? 'Elija la entrega' : cotizacion.envio === '0.00' ? 'Gratis' : formatearMonto(cotizacion.envio);
            salida('total').textContent = cotizacion.total === null ? '—' : formatearMonto(cotizacion.total);
            salida('dias').textContent = cotizacion.dias ? `Entrega estimada: ${cotizacion.dias} ${cotizacion.dias === 1 ? 'día hábil' : 'días hábiles'}.` : '';

            Object.values(errores).forEach((elemento) => elemento && (elemento.hidden = true));
            Object.entries(cotizacion.errores ?? {}).forEach(([campo, mensaje]) => {
                const destino = errores[campo];
                if (destino) {
                    destino.textContent = mensaje;
                    destino.hidden = false;
                }
            });
        } catch {
            // Sin cotización en vivo el formulario sigue funcionando: el servidor calcula al confirmar.
        }
    };

    formulario.querySelectorAll('[data-metodo]').forEach((radio) => radio.addEventListener('change', () => {
        mostrarSeccion();
        cotizar();
    }));
    formulario.querySelectorAll('[data-cotizar]').forEach((campo) => campo.addEventListener('change', cotizar));
    formulario.querySelector('[data-aplicar-cupon]')?.addEventListener('click', cotizar);
    formulario.querySelector('#campo-cupon')?.addEventListener('keydown', (evento) => {
        if (evento.key === 'Enter') {
            evento.preventDefault();
            cotizar();
        }
    });

    mostrarSeccion();
    cotizar();
}

/**
 * NIT del checkout: al salir del campo, el servidor comprueba el dígito
 * verificador y, si conoce el nombre, se llena «Nombre en la factura», salvo
 * que el comprador ya haya escrito otro. Es comodidad: al pagar se valida de
 * nuevo en el servidor.
 */
function iniciarConsultaNit() {
    const contenedor = document.querySelector('[data-consulta-nit]');
    const campoNit = contenedor?.querySelector('[name="nit"]');
    const campoNombre = contenedor?.querySelector('[name="nombre_facturacion"]');
    const estado = contenedor?.querySelector('[data-nit-estado]');
    if (!campoNit || !campoNombre || !estado) {
        return;
    }

    let solicitud = 0;
    let ultimo = campoNit.value.trim();
    let autollenado = '';

    const mostrar = (texto, valido) => {
        estado.textContent = texto;
        estado.hidden = texto === '';
        estado.classList.toggle('text-red-700', !valido);
        estado.classList.toggle('text-emerald-700', valido);
    };

    const consultar = async () => {
        const nit = campoNit.value.trim();
        if (nit === ultimo) {
            return;
        }
        ultimo = nit;
        if (nit === '') {
            mostrar('', true);
            return;
        }

        const numero = ++solicitud;
        try {
            const respuesta = await fetch(`${contenedor.dataset.consultaNit}?nit=${encodeURIComponent(nit)}`, {
                headers: { Accept: 'application/json' },
            });
            if (numero !== solicitud) {
                return;
            }
            if (!respuesta.ok) {
                // Límite de consultas u otra falla: el servidor valida el NIT al pagar.
                mostrar('', true);
                return;
            }

            const datos = await respuesta.json();
            mostrar(datos.mensaje, datos.valido);

            const nombreActual = campoNombre.value.trim();
            const puedeReemplazar = nombreActual === '' || nombreActual === autollenado;
            if (datos.valido && datos.nombre && puedeReemplazar) {
                campoNombre.value = datos.nombre;
                autollenado = datos.nombre;
            } else if (puedeReemplazar && autollenado !== '') {
                // El nombre que pusimos era de otro NIT: no se deja.
                campoNombre.value = '';
                autollenado = '';
            }
        } catch {
            if (numero === solicitud) {
                mostrar('', true);
            }
        }
    };

    campoNit.addEventListener('change', consultar);
    campoNit.addEventListener('blur', consultar);
}

/**
 * Desplegables de subcategorías del menú ([data-submenu], un <details>): uno
 * abierto a la vez, y se cierran al pulsar fuera o con Escape.
 */
/** Anuncio con varios mensajes: uno a la vez, cada cinco segundos, en pausa bajo el puntero. */
function iniciarAnuncios() {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    document.querySelectorAll('[data-anuncios-rotan]').forEach((franja) => {
        const textos = [...franja.querySelectorAll('[data-anuncio-texto]')];
        let actual = 0;
        let pausa = false;
        franja.addEventListener('pointerenter', () => (pausa = true));
        franja.addEventListener('pointerleave', () => (pausa = false));
        window.setInterval(() => {
            if (pausa || document.hidden) return;
            textos[actual].hidden = true;
            actual = (actual + 1) % textos.length;
            textos[actual].hidden = false;
            textos[actual].animate?.([{ opacity: 0, transform: 'translateY(4px)' }, { opacity: 1, transform: 'none' }], { duration: 350, easing: 'ease-out' });
        }, 5000);
    });
}

function iniciarSubmenus() {
    const submenus = [...document.querySelectorAll('details[data-submenu]')];
    if (submenus.length === 0) {
        return;
    }
    const cerrar = (salvo) => submenus.forEach((submenu) => {
        if (submenu !== salvo) {
            submenu.open = false;
        }
    });
    submenus.forEach((submenu) => submenu.addEventListener('toggle', () => {
        if (submenu.open) {
            cerrar(submenu);
        }
    }));
    document.addEventListener('click', (evento) => {
        if (!evento.target.closest('details[data-submenu]')) {
            cerrar(null);
        }
    });
    document.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape') {
            cerrar(null);
        }
    });
}

iniciarAgregarAlCarrito();
iniciarCheckout();
iniciarConsultaNit();
iniciarSubmenus();
iniciarAnuncios();
iniciarMapasSiHay();
iniciarMunicipiosPorDepartamento();
iniciarDesplegables();
iniciarAlertas();
iniciarEnvioUnico();
iniciarSelectorVariantes();
iniciarGaleria();
iniciarCantidades();
iniciarSecciones();
