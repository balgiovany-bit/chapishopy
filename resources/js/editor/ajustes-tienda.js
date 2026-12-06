import { PATRON_COLOR, legibleSobreBlanco } from '../comun/colores.js';
import { aplicarTamano } from '../comun/editor-logo.js';

/**
 * Pestañas Estilo, Logo, Menú y Pie del editor de la tienda. Su borrador es
 * el formulario mismo: leer() lo convierte en { nombre: valor } y escribir()
 * lo devuelve a los campos, para que Deshacer y Rehacer valgan también aquí.
 * Nada se guarda desde este módulo: el editor manda todo junto al pulsar
 * «Guardar y aplicar cambios», y el servidor vuelve a validar cada campo.
 *
 * Solo se cambian valores, atributos y textContent; nunca se inserta HTML.
 *
 * @param {{ formulario: HTMLFormElement, csrf: string, urlLogo: string, alCambiar: (datos: Record<string, string>, opciones: {agrupar: boolean}) => void, avisar: (texto: string, error?: boolean) => void }} opciones
 */
export function iniciarAjustesTienda({ formulario, csrf, urlLogo, alCambiar, avisar }) {
    const q = (selector) => formulario.querySelector(selector);
    const todos = (selector) => [...formulario.querySelectorAll(selector)];

    // ---------- Leer y escribir el borrador ----------
    /** Como lo recibiría el servidor: con casilla y campo oculto del mismo nombre, gana el último. */
    function leer() {
        const datos = {};
        for (const [nombre, valor] of new FormData(formulario)) {
            if (typeof valor === 'string') datos[nombre] = valor;
        }
        return datos;
    }

    function escribir(datos) {
        const casillas = new Set(todos('input[type="checkbox"][name]').map((c) => c.name));
        for (const campo of todos('[name]')) {
            const valor = datos[campo.name];
            if (campo.type === 'radio' || campo.type === 'checkbox') {
                campo.checked = valor === campo.value;
            } else if (campo.type === 'hidden' && casillas.has(campo.name)) {
                continue; // el «0» de la casilla no cambia
            } else if (campo.type !== 'file') {
                campo.value = valor ?? '';
            }
        }
        refrescar();
        sincronizado();
    }

    /** Lo que depende de los valores: colores, paletas, menú y logo. */
    function refrescar() {
        refrescarColores();
        refrescarEstilos();
        todos('[data-destino]').forEach(mostrarUrl);
        refrescarMenu();
        pintarLogo();
    }

    let ultimoAviso = '';
    function notificar(agrupar) {
        limpiarErrores();
        const datos = leer();
        const firma = JSON.stringify(datos);
        if (firma === ultimoAviso) return;
        ultimoAviso = firma;
        alCambiar(datos, { agrupar });
    }

    /** Tras deshacer o guardar, el formulario ya coincide con el estado del editor. */
    function sincronizado() {
        ultimoAviso = JSON.stringify(leer());
    }

    formulario.addEventListener('input', (evento) => {
        const campo = evento.target;
        if (!campo.name || campo.type === 'file') return;
        if (campo.matches('[data-color-hex]') && PATRON_COLOR.test(campo.value)) {
            const selector = q(`[data-selector-color="${CSS.escape(campo.id)}"]`);
            if (selector) selector.value = campo.value.toLowerCase();
        }
        refrescarColores();
        refrescarEstilos();
        notificar(true);
    });
    formulario.addEventListener('change', (evento) => {
        const campo = evento.target;
        if (!campo.name || campo.type === 'file') return;
        if (campo.matches('[data-destino]')) mostrarUrl(campo);
        if (campo.matches('[data-modo-menu]')) refrescarMenu();
        refrescarEstilos();
        notificar(false);
    });
    formulario.addEventListener('submit', (evento) => evento.preventDefault());

    // ---------- Colores ----------
    todos('[data-muestra-color]').forEach((muestra) => {
        if (PATRON_COLOR.test(muestra.dataset.muestraColor)) muestra.style.backgroundColor = muestra.dataset.muestraColor;
    });

    const campoColor = (campo) => q(`[data-color-hex="${campo}"]`);

    function refrescarColores() {
        const primario = campoColor('color_primario')?.value ?? '';
        const secundario = campoColor('color_secundario')?.value ?? '';
        todos('[data-selector-color]').forEach((selector) => {
            const campo = document.getElementById(selector.dataset.selectorColor);
            if (campo && PATRON_COLOR.test(campo.value)) selector.value = campo.value.toLowerCase();
        });
        todos('[data-paleta]').forEach((boton) => {
            const igual = boton.dataset.primario.toUpperCase() === primario.toUpperCase() && boton.dataset.secundario.toUpperCase() === secundario.toUpperCase();
            boton.setAttribute('aria-pressed', igual ? 'true' : 'false');
        });
        // Las muestras del logo usan los colores de la tienda, no los del panel.
        todos('[data-colores-tienda]').forEach((zona) => {
            if (PATRON_COLOR.test(primario)) {
                zona.style.setProperty('--color-tienda', primario);
                zona.style.setProperty('--color-tienda-texto', legibleSobreBlanco(primario) ? '#ffffff' : '#1c1917');
            }
            if (PATRON_COLOR.test(secundario)) zona.style.setProperty('--color-tienda-secundario', secundario);
        });
        const aviso = q('[data-aviso-contraste]');
        const claro = PATRON_COLOR.test(primario) && !legibleSobreBlanco(primario);
        aviso?.classList.toggle('hidden', !claro);
        aviso?.classList.toggle('flex', claro);
    }

    // El selector de color no tiene nombre: escribe en su campo hexadecimal.
    todos('[data-selector-color]').forEach((selector) => {
        selector.addEventListener('input', () => {
            const campo = document.getElementById(selector.dataset.selectorColor);
            if (!campo) return;
            campo.value = selector.value.toUpperCase();
            refrescarColores();
            notificar(true);
        });
    });

    q('[data-paletas]')?.addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-paleta]');
        if (!boton) return;
        campoColor('color_primario').value = boton.dataset.primario;
        campoColor('color_secundario').value = boton.dataset.secundario;
        refrescarColores();
        refrescarEstilos();
        notificar(false);
    });

    // ---------- Estilos de un clic ----------
    /** { nombre del campo: valor } de un botón de estilo; nada si el atributo no es lo esperado. */
    function camposDeEstilo(boton) {
        try {
            const campos = JSON.parse(boton.dataset.estilo);
            return campos && typeof campos === 'object' ? Object.entries(campos) : [];
        } catch {
            return [];
        }
    }

    /** Marca el estilo cuyos campos coinciden todos con el formulario. */
    function refrescarEstilos() {
        const datos = leer();
        todos('[data-estilo]').forEach((boton) => {
            const campos = camposDeEstilo(boton);
            const igual = campos.length > 0 && campos.every(([nombre, valor]) => (datos[nombre] ?? '').toUpperCase() === String(valor).toUpperCase());
            boton.setAttribute('aria-pressed', igual ? 'true' : 'false');
        });
    }

    q('[data-estilos]')?.addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-estilo]');
        if (!boton) return;
        for (const [nombre, valor] of camposDeEstilo(boton)) {
            for (const campo of formulario.querySelectorAll(`[name="${CSS.escape(nombre)}"]`)) {
                if (campo.type === 'radio') campo.checked = campo.value === valor;
                else if (campo.type !== 'checkbox' && campo.type !== 'file') campo.value = valor;
            }
        }
        refrescar();
        notificar(false);
        avisar(`Estilo «${boton.dataset.nombreEstilo}» aplicado. Puede ajustarlo o deshacerlo; se guarda al aplicar los cambios.`);
    });

    // ---------- Menú ----------
    function mostrarUrl(selector) {
        const url = selector.parentElement.querySelector('[data-url-otro]');
        if (url) url.hidden = selector.value !== 'otro';
    }

    const filas = () => todos('[data-fila-menu]');
    const valoresFila = (fila) => Object.fromEntries([...fila.querySelectorAll('[data-campo-fila]')].map((c) => [c.dataset.campoFila, c.value]));
    function ponerFila(fila, datos) {
        fila.querySelectorAll('[data-campo-fila]').forEach((campo) => (campo.value = datos[campo.dataset.campoFila] ?? ''));
        mostrarUrl(fila.querySelector('[data-destino]'));
    }

    function refrescarMenu() {
        const propio = q('[data-modo-menu]:checked')?.value === 'propio';
        q('[data-menu-propio]')?.classList.toggle('opacity-50', !propio);
        const lista = filas();
        lista.forEach((fila, i) => {
            fila.querySelector('[data-subir]').disabled = i === 0;
            fila.querySelector('[data-bajar]').disabled = i === lista.length - 1;
        });
    }

    // Al mover se intercambian los valores, no los nodos: los nombres elementos[0..7] siguen en orden.
    q('[data-filas-menu]')?.addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-subir], [data-bajar], [data-vaciar]');
        if (!boton) return;
        const lista = filas();
        const fila = boton.closest('[data-fila-menu]');
        if ('vaciar' in boton.dataset) {
            ponerFila(fila, { texto: '', destino: '', url: '' });
        } else {
            const otra = lista[lista.indexOf(fila) + ('subir' in boton.dataset ? -1 : 1)];
            if (!otra) return;
            const datos = valoresFila(fila);
            ponerFila(fila, valoresFila(otra));
            ponerFila(otra, datos);
            otra.querySelector('[data-campo-fila="texto"]').focus();
        }
        notificar(false);
    });

    // ---------- Logo ----------
    const valorLogo = q('[data-logo-valor]');
    const entradaLogo = q('[data-subir-logo]');
    const subiendo = q('[data-logo-subiendo]');
    const ajustarActual = q('[data-logo-ajustar-actual]');
    const quitarLogo = q('[data-quitar-logo]');
    const quitarFondo = q('[data-quitar-fondo]');
    const procesando = q('[data-logo-procesando]');
    const opcionesPresentacion = todos('input[data-clase-logo]');
    const clasesPresentacion = [...new Set(opcionesPresentacion.flatMap((opcion) => opcion.dataset.claseLogo.split(' ').filter(Boolean)))];
    /** public_id => { url, grande }: lo subido en esta sesión y el logo guardado. */
    const logos = {};
    if (valorLogo?.value) {
        logos[valorLogo.value] = { url: q('[data-logo-imagen]')?.getAttribute('src') ?? '', grande: ajustarActual?.dataset.logoAjustarActual ?? '' };
    }

    function pintarLogo() {
        if (!valorLogo) return;
        const id = valorLogo.value;
        const logo = id ? logos[id] : null;
        todos('[data-logo-muestra]').forEach((muestra) => {
            const oscuro = muestra.dataset.fondoMuestra === 'oscuro';
            if (logo) {
                const imagen = document.createElement('img');
                imagen.src = logo.url;
                imagen.alt = oscuro ? 'Logo sobre fondo de color' : 'Logo';
                imagen.dataset.logoImagen = '';
                imagen.className = 'w-auto';
                muestra.replaceChildren(imagen);
            } else {
                const texto = document.createElement('span');
                texto.className = `text-xs ${oscuro ? 'text-stone-400' : 'text-stone-500'}`;
                texto.textContent = 'Sin logo: se muestra el nombre';
                muestra.replaceChildren(texto);
            }
        });
        aplicarTamano();
        aplicarPresentacion();
        if (ajustarActual) {
            ajustarActual.hidden = !logo;
            ajustarActual.dataset.logoAjustarActual = logo?.grande ?? '';
        }
        if (quitarLogo) quitarLogo.hidden = !id;
        if (quitarFondo) quitarFondo.hidden = !id;
    }

    /** Forma, placa y contorno elegidos, con las mismas clases que la vitrina. */
    function aplicarPresentacion() {
        const elegidas = opcionesPresentacion.filter((opcion) => opcion.checked);
        const sinContorno = elegidas.some((opcion) => opcion.name.endsWith('[logo_contorno]') && opcion.value === 'ninguno');
        const clases = elegidas
            .filter((opcion) => !(sinContorno && opcion.name.endsWith('[logo_contorno_color]')))
            .flatMap((opcion) => opcion.dataset.claseLogo.split(' ').filter(Boolean));
        todos('[data-logo-muestra] [data-logo-imagen]').forEach((imagen) => {
            imagen.classList.remove(...clasesPresentacion);
            imagen.classList.add(...clases);
        });
    }
    opcionesPresentacion.forEach((opcion) => opcion.addEventListener('change', aplicarPresentacion));

    async function subirLogo(archivo) {
        if (!archivo) return;
        subiendo.hidden = false;
        entradaLogo.disabled = true;
        try {
            const cuerpo = new FormData();
            cuerpo.append('imagen', archivo);
            const respuesta = await fetch(urlLogo, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
                body: cuerpo,
                credentials: 'same-origin',
            });
            const datos = await respuesta.json().catch(() => ({}));
            if (!respuesta.ok) {
                const errores = datos?.errors ? Object.values(datos.errors).flat() : [];
                throw new Error(errores[0] ?? datos?.mensaje ?? 'No pudimos subir el logo. Intente de nuevo.');
            }
            logos[datos.public_id] = { url: datos.url, grande: datos.grande };
            valorLogo.value = datos.public_id;
            pintarLogo();
            notificar(false);
            avisar('Logo listo. Se aplica al guardar los cambios.');
        } catch (error) {
            pintarLogo();
            avisar(error.message, true);
        } finally {
            subiendo.hidden = true;
            entradaLogo.disabled = false;
            entradaLogo.value = '';
        }
    }

    // El editor de logo deja el PNG ajustado en el campo y avisa con «logo-ajustado».
    entradaLogo?.addEventListener('logo-ajustado', () => subirLogo(entradaLogo.files?.[0]));
    // Sin el editor de logo (navegador sin soporte), el archivo se sube tal cual.
    if (typeof DataTransfer === 'undefined' || typeof createImageBitmap === 'undefined') {
        entradaLogo?.addEventListener('change', () => subirLogo(entradaLogo.files?.[0]));
    }
    // Quitar el fondo crea un logo nuevo en el servidor; el anterior sigue hasta guardar.
    quitarFondo?.addEventListener('click', async () => {
        if (!valorLogo.value) return;
        quitarFondo.disabled = true;
        procesando.hidden = false;
        try {
            const respuesta = await fetch(quitarFondo.dataset.quitarFondo, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify({ logo: valorLogo.value }),
                credentials: 'same-origin',
            });
            const datos = await respuesta.json().catch(() => ({}));
            if (!respuesta.ok) {
                const errores = datos?.errors ? Object.values(datos.errors).flat() : [];
                throw new Error(datos?.mensaje ?? errores[0] ?? 'No pudimos quitar el fondo. Intente de nuevo.');
            }
            logos[datos.public_id] = { url: datos.url, grande: datos.grande };
            valorLogo.value = datos.public_id;
            pintarLogo();
            notificar(false);
            avisar('Fondo quitado. Se aplica al guardar los cambios; puede deshacerlo.');
        } catch (error) {
            avisar(error.message, true);
        } finally {
            quitarFondo.disabled = false;
            procesando.hidden = true;
        }
    });

    quitarLogo?.addEventListener('click', () => {
        valorLogo.value = '';
        pintarLogo();
        notificar(false);
    });

    // ---------- Errores del servidor ----------
    /** apariencia.vitrina.redes.facebook -> apariencia[vitrina][redes][facebook] */
    const nombreDe = (clave) => clave.split('.').map((parte, i) => (i === 0 ? parte : `[${parte}]`)).join('');

    function limpiarErrores() {
        todos('[data-error-servidor]').forEach((mensaje) => mensaje.remove());
        todos('[aria-invalid="true"]').forEach((campo) => campo.removeAttribute('aria-invalid'));
    }

    /** Marca el campo y devuelve la pestaña donde está, para que el editor la abra. */
    function mostrarError(clave, mensaje) {
        limpiarErrores();
        const campo = formulario.querySelector(`[name="${CSS.escape(nombreDe(clave))}"]:not([type="hidden"])`) ?? formulario.querySelector(`[name="${CSS.escape(nombreDe(clave))}"]`);
        if (!campo) return null;
        const aviso = document.createElement('p');
        aviso.className = 'error-campo';
        aviso.dataset.errorServidor = '';
        aviso.setAttribute('role', 'alert');
        aviso.textContent = mensaje;
        campo.setAttribute('aria-invalid', 'true');
        (campo.closest('label, [data-fila-menu]') ?? campo).after(aviso);
        return { pestana: campo.closest('[data-panel-pestana]')?.dataset.panelPestana ?? null, campo };
    }

    /** Pestaña de cada campo, para marcar las que tienen cambios sin guardar. */
    const pestanaDe = Object.fromEntries(todos('[name]').map((campo) => [campo.name, campo.closest('[data-panel-pestana]')?.dataset.panelPestana]));

    refrescar();
    sincronizado();

    return { leer, escribir, sincronizado, mostrarError, pestanaDe };
}
