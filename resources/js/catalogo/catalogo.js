// El catálogo vive dentro del panel: hereda sus comportamientos y agrega los suyos.
import '../panel/panel.js';
import { iniciarSlugAutomatico } from '../comun/interfaz.js';

/**
 * Alta de producto: muestra la sección de variante única o la de opciones.
 * La sección oculta se deshabilita para que sus campos requeridos no bloqueen
 * el envío (el servidor también los excluye).
 */
function iniciarAlternarOpciones() {
    const radios = document.querySelectorAll('[data-alternar-opciones]');
    const sinOpciones = document.querySelector('[data-seccion-sin-opciones]');
    const conOpciones = document.querySelector('[data-seccion-con-opciones]');
    if (radios.length === 0 || !sinOpciones || !conOpciones) {
        return;
    }

    const aplicar = () => {
        const elegido = document.querySelector('[data-alternar-opciones]:checked');
        const usaOpciones = elegido?.value === '1';
        sinOpciones.hidden = usaOpciones;
        conOpciones.hidden = !usaOpciones;
        sinOpciones.querySelectorAll('input').forEach((campo) => (campo.disabled = usaOpciones));
        conOpciones.querySelectorAll('input').forEach((campo) => (campo.disabled = !usaOpciones));
    };

    radios.forEach((radio) => radio.addEventListener('change', aplicar));
    aplicar();
}

/** Filas de opción adicionales desde un <template>, hasta el máximo permitido. */
function iniciarFilasDeOpcion() {
    const boton = document.querySelector('[data-agregar-opcion]');
    const lista = document.querySelector('[data-lista-opciones]');
    const plantilla = document.querySelector('[data-plantilla-opcion]');
    if (!boton || !lista || !plantilla) {
        return;
    }

    const maximo = Number(boton.dataset.maximo) || 3;
    const actualizarBoton = () => {
        boton.hidden = lista.querySelectorAll('[data-fila-opcion]').length >= maximo;
    };

    boton.addEventListener('click', () => {
        const indice = lista.querySelectorAll('[data-fila-opcion]').length;
        if (indice >= maximo) {
            return;
        }
        const fila = plantilla.content.firstElementChild.cloneNode(true);
        fila.querySelectorAll('[data-campo]').forEach((campo) => {
            const nombre = campo.dataset.campo;
            campo.name = `opciones[${indice}][${nombre}]`;
            campo.id = `opcion-${indice}-${nombre}`;
        });
        fila.querySelectorAll('[data-para]').forEach((etiqueta) => {
            etiqueta.htmlFor = `opcion-${indice}-${etiqueta.dataset.para}`;
        });
        lista.appendChild(fila);
        fila.querySelector('input')?.focus();
        actualizarBoton();
    });

    actualizarBoton();
}

/** "Todas" en el generador de combinaciones, con contador de marcadas. */
function iniciarMarcarTodas() {
    document.querySelectorAll('[data-marcar-todas]').forEach((maestro) => {
        const grupo = maestro.dataset.marcarTodas;
        const casillas = () => document.querySelectorAll(`[data-grupo="${grupo}"]`);
        const contador = document.querySelector(`[data-contador-marcadas="${grupo}"]`);

        const pintar = () => {
            const total = casillas().length;
            const marcadas = [...casillas()].filter((casilla) => casilla.checked).length;
            maestro.checked = marcadas === total;
            maestro.indeterminate = marcadas > 0 && marcadas < total;
            if (contador) {
                contador.textContent = `${marcadas} de ${total} marcadas`;
            }
        };

        maestro.addEventListener('change', () => {
            casillas().forEach((casilla) => (casilla.checked = maestro.checked));
            pintar();
        });
        casillas().forEach((casilla) => casilla.addEventListener('change', pintar));
        pintar();
    });
}

/** Lista los archivos elegidos (solo nombres, con textContent). */
function iniciarVistaArchivos() {
    document.querySelectorAll('[data-archivos-vista]').forEach((entrada) => {
        const lista = document.getElementById(entrada.dataset.archivosVista);
        if (!lista) {
            return;
        }
        entrada.addEventListener('change', () => {
            lista.replaceChildren();
            [...entrada.files].forEach((archivo) => {
                const elemento = document.createElement('li');
                elemento.textContent = `${archivo.name} · ${(archivo.size / 1024 / 1024).toFixed(1)} MB`;
                lista.appendChild(elemento);
            });
        });
    });
}

iniciarSlugAutomatico();
iniciarAlternarOpciones();
iniciarFilasDeOpcion();
iniciarMarcarTodas();
iniciarVistaArchivos();
