import { iniciarAlertas, iniciarDesplegables, iniciarEnvioUnico, iniciarMapasSiHay, iniciarMunicipiosPorDepartamento, iniciarVerContrasena } from '../comun/interfaz.js';
import { iniciarRecorrido } from '../comun/recorrido.js';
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
    // «Avísame cuando haya»: va aparte del formulario de compra y sigue a la variante elegida.
    const aviso = document.querySelector('[data-aviso-existencia]');
    let avisosPendientes = [];
    try {
        avisosPendientes = JSON.parse(aviso?.dataset.avisosPendientes ?? '[]').map(Number);
    } catch {
        avisosPendientes = [];
    }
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
        if (aviso) {
            const agotada = Boolean(variante && !variante.disponible);
            aviso.hidden = !agotada;
            if (agotada) {
                const campo = aviso.querySelector('[data-aviso-variante]');
                if (campo) {
                    campo.value = String(variante.id);
                }
                const yaPedido = avisosPendientes.includes(Number(variante.id));
                aviso.querySelector('[data-aviso-pendiente]')?.toggleAttribute('hidden', !yaPedido);
                aviso.querySelector('[data-aviso-formulario]')?.toggleAttribute('hidden', yaPedido);
            }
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

/**
 * Pestañas de la ficha de producto, si la tienda las activó: el servidor deja
 * Descripción, Especificaciones, Detalles y Envíos una debajo de otra
 * ([data-ficha-seccion]) y aquí se convierten en pestañas. Sin JavaScript se
 * siguen leyendo completas. Los títulos salen del propio HTML con textContent.
 */
function iniciarPestanasFicha() {
    const contenedor = document.querySelector('[data-ficha-pestanas]');
    const secciones = contenedor ? [...contenedor.querySelectorAll(':scope > [data-ficha-seccion]')] : [];
    if (secciones.length < 2) return;

    const lista = document.createElement('div');
    lista.setAttribute('role', 'tablist');
    lista.setAttribute('aria-label', 'Información del producto');
    lista.className = 'mt-8 flex gap-5 overflow-x-auto border-b border-stone-200';

    const botones = secciones.map((seccion, indice) => {
        const titulo = seccion.querySelector('h2');
        const boton = document.createElement('button');
        boton.type = 'button';
        boton.id = `ficha-pestana-${indice}`;
        boton.setAttribute('role', 'tab');
        boton.textContent = titulo?.textContent.trim() ?? '';
        boton.className = '-mb-px shrink-0 border-b-2 border-transparent pb-3 text-sm font-semibold text-stone-500 hover:text-stone-900 aria-selected:border-tienda aria-selected:text-stone-900';

        seccion.id ||= `ficha-panel-${indice}`;
        seccion.setAttribute('role', 'tabpanel');
        seccion.setAttribute('aria-labelledby', boton.id);
        seccion.classList.remove('mt-8', 'border-t', 'pt-6');
        seccion.classList.add('pt-5');
        titulo?.classList.add('sr-only');
        boton.setAttribute('aria-controls', seccion.id);
        lista.append(boton);
        return boton;
    });

    const elegir = (elegido, enfocar = false) => {
        botones.forEach((boton, indice) => {
            const activo = indice === elegido;
            boton.setAttribute('aria-selected', String(activo));
            boton.tabIndex = activo ? 0 : -1;
            secciones[indice].hidden = !activo;
        });
        if (enfocar) botones[elegido].focus();
    };

    botones.forEach((boton, indice) => {
        boton.addEventListener('click', () => elegir(indice));
        boton.addEventListener('keydown', (evento) => {
            const paso = { ArrowRight: 1, ArrowLeft: -1 }[evento.key];
            if (!paso) return;
            evento.preventDefault();
            elegir((indice + paso + botones.length) % botones.length, true);
        });
    });

    contenedor.prepend(lista);
    elegir(0);
}

/**
 * Filtros de la categoría: con JavaScript se aplican al elegir, sin pulsar
 * «Filtrar». Los que quedan en «Todos» no viajan, así la dirección queda limpia.
 */
function iniciarFiltrosCategoria() {
    const formulario = document.querySelector('[data-filtros-especificacion]');
    if (!formulario) return;

    const listas = [...formulario.querySelectorAll('[data-filtro-auto]')];
    formulario.querySelector('[data-filtro-boton]')?.setAttribute('hidden', '');
    formulario.addEventListener('submit', () => listas.forEach((lista) => (lista.disabled = lista.value === '')));
    listas.forEach((lista) => lista.addEventListener('change', () => formulario.requestSubmit()));
    // Al volver con «Atrás», el navegador puede restaurar la página con las listas apagadas.
    window.addEventListener('pageshow', () => listas.forEach((lista) => (lista.disabled = false)));
}

/**
 * Encabezado transparente sobre la portada. El script que va justo después
 * del <header> ya lo activó y midió; aquí se mantiene el alto al día (fuentes,
 * giro del teléfono) y el encabezado toma su color cuando la foto ya quedó
 * atrás. Abrir el menú del teléfono también le da su color, para que se lea.
 */
function iniciarEncabezadoTransparente() {
    const encabezado = document.querySelector('header[data-transparente-activo]');
    const portada = document.querySelector('#contenido > [data-bajo-encabezado]');
    if (!encabezado || !portada) return;

    const raiz = document.documentElement;
    let pendiente = false;

    const actualizar = () => {
        pendiente = false;
        const alto = encabezado.offsetHeight;
        raiz.style.setProperty('--alto-encabezado', `${alto}px`);
        const fotoAtras = portada.getBoundingClientRect().bottom <= alto;
        const menuAbierto = encabezado.querySelector('[data-desplegable-boton][aria-expanded="true"]') !== null;
        encabezado.toggleAttribute('data-solido', fotoAtras || menuAbierto);
    };
    const pedir = () => {
        if (!pendiente) {
            pendiente = true;
            requestAnimationFrame(actualizar);
        }
    };

    window.addEventListener('scroll', pedir, { passive: true });
    window.addEventListener('resize', pedir);
    // Los desplegables cambian con clic o Escape; se revisa después de que actúen.
    document.addEventListener('click', pedir);
    document.addEventListener('keydown', pedir);
    new ResizeObserver(pedir).observe(encabezado);
    actualizar();
}

/**
 * Pestañas de «Mi cuenta»: una sección a la vez y la pestaña activa marcada.
 * Al cargar elige la que trae un error de validación, la del ancla de la
 * dirección (los formularios vuelven con #datos, #direcciones…) o la primera.
 * Sin JavaScript se ve toda la cuenta y las pestañas son anclas.
 */
function iniciarPestanasCuenta() {
    const barra = document.querySelector('[data-pestanas-cuenta]');
    const secciones = [...document.querySelectorAll('[data-seccion-cuenta]')];
    if (!barra || secciones.length === 0) return;

    const pestanas = [...barra.querySelectorAll('a[data-pestana]')];
    const seccionDe = (elemento) => elemento?.closest('[data-seccion-cuenta]')?.dataset.seccionCuenta ?? null;
    const delAncla = () => {
        const ancla = decodeURIComponent(window.location.hash.slice(1));
        return ancla ? seccionDe(document.getElementById(ancla)) : null;
    };

    const mostrar = (nombre) => {
        secciones.forEach((seccion) => seccion.toggleAttribute('data-visible', seccion.dataset.seccionCuenta === nombre));
        pestanas.forEach((pestana) => {
            const activa = pestana.dataset.pestana === nombre;
            pestana.toggleAttribute('aria-current', activa);
            if (activa) {
                pestana.setAttribute('aria-current', 'page');
                // En el teléfono la barra se desliza: la activa queda a la vista.
                pestana.scrollIntoView({ block: 'nearest', inline: 'nearest' });
            }
        });
    };

    pestanas.filter((pestana) => pestana.getAttribute('href').startsWith('#')).forEach((pestana) => {
        pestana.addEventListener('click', (evento) => {
            evento.preventDefault();
            mostrar(pestana.dataset.pestana);
            window.history.replaceState(null, '', `#${encodeURIComponent(pestana.dataset.pestana)}`);
        });
    });
    window.addEventListener('hashchange', () => {
        const nombre = delAncla();
        if (nombre) mostrar(nombre);
    });

    const conError = seccionDe(document.querySelector('[data-seccion-cuenta] .error-campo, [data-seccion-cuenta] [aria-invalid="true"]'));
    mostrar(conError ?? delAncla() ?? secciones[0].dataset.seccionCuenta);
}

iniciarAgregarAlCarrito();
iniciarPestanasCuenta();
iniciarPestanasFicha();
iniciarFiltrosCategoria();
iniciarCheckout();
iniciarConsultaNit();
iniciarSubmenus();
iniciarAnuncios();
iniciarMapasSiHay();
iniciarMunicipiosPorDepartamento();
iniciarDesplegables();
iniciarAlertas();
iniciarEnvioUnico();
iniciarVerContrasena();
iniciarSelectorVariantes();
iniciarGaleria();
iniciarCantidades();
iniciarSecciones();
iniciarEncabezadoTransparente();
iniciarRecorrido();
