import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

/**
 * Mapas con OpenStreetMap (Leaflet). Dos usos:
 *
 * - [data-mapa-elegir]: marcar un punto. Escribe la latitud y la longitud en
 *   los campos ocultos [data-mapa-latitud] y [data-mapa-longitud] del mismo
 *   contenedor; el servidor valida que estén en Guatemala.
 * - [data-mapa-ver]: mostrar un punto (data-latitud, data-longitud). Se arma
 *   cuando entra en pantalla, para no pedir mosaicos de mapas que nadie ve.
 *
 * Se usa un círculo y no el marcador de imagen de Leaflet: sus imágenes no se
 * empaquetan bien y no hacen falta.
 */

const CENTRO_GUATEMALA = [15.5, -90.25];
const MOSAICOS = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
const ATRIBUCION = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>';

function crearMapa(contenedor, opciones = {}) {
    const mapa = L.map(contenedor, { scrollWheelZoom: false, ...opciones });
    mapa.attributionControl.setPrefix('<a href="https://leafletjs.com">Leaflet</a>');
    L.tileLayer(MOSAICOS, { maxZoom: 19, attribution: ATRIBUCION }).addTo(mapa);
    return mapa;
}

function punto(latitud, longitud) {
    return L.circleMarker([latitud, longitud], { radius: 9, weight: 3, color: '#ffffff', fillColor: '#b91c1c', fillOpacity: 1 });
}

/** Seis decimales (unos 11 cm), como se guarda. */
const redondear = (valor) => Number(valor).toFixed(6);

function iniciarElegir(contenedor) {
    const lienzo = contenedor.querySelector('[data-mapa-lienzo]');
    const latitud = contenedor.querySelector('[data-mapa-latitud]');
    const longitud = contenedor.querySelector('[data-mapa-longitud]');
    const estado = contenedor.querySelector('[data-mapa-estado]');
    const botonUbicacion = contenedor.querySelector('[data-mapa-mi-ubicacion]');
    const botonQuitar = contenedor.querySelector('[data-mapa-quitar]');
    if (!lienzo || !latitud || !longitud) {
        return;
    }

    lienzo.hidden = false;
    const hayPunto = latitud.value !== '' && longitud.value !== '';
    const mapa = crearMapa(lienzo).setView(hayPunto ? [latitud.value, longitud.value] : CENTRO_GUATEMALA, hayPunto ? 16 : 7);
    let marcador = hayPunto ? punto(latitud.value, longitud.value).addTo(mapa) : null;

    const pintarEstado = () => {
        const marcado = latitud.value !== '';
        if (estado) {
            estado.textContent = marcado ? 'Punto marcado. Puede moverlo tocando otro lugar del mapa.' : 'Toque el mapa para marcar el punto.';
        }
        if (botonQuitar) {
            botonQuitar.hidden = !marcado;
        }
    };

    const marcar = (lat, lng, acercar = false) => {
        latitud.value = redondear(lat);
        longitud.value = redondear(lng);
        if (marcador) {
            marcador.setLatLng([lat, lng]);
        } else {
            marcador = punto(lat, lng).addTo(mapa);
        }
        if (acercar) {
            mapa.setView([lat, lng], 17);
        }
        latitud.dispatchEvent(new Event('change', { bubbles: true }));
        pintarEstado();
    };

    mapa.on('click', (evento) => marcar(evento.latlng.lat, evento.latlng.lng));

    botonQuitar?.addEventListener('click', () => {
        latitud.value = '';
        longitud.value = '';
        marcador?.remove();
        marcador = null;
        latitud.dispatchEvent(new Event('change', { bubbles: true }));
        pintarEstado();
    });

    if (botonUbicacion && 'geolocation' in navigator) {
        botonUbicacion.hidden = false;
        botonUbicacion.addEventListener('click', () => {
            if (estado) {
                estado.textContent = 'Buscando su ubicación…';
            }
            navigator.geolocation.getCurrentPosition(
                (posicion) => marcar(posicion.coords.latitude, posicion.coords.longitude, true),
                () => {
                    if (estado) {
                        estado.textContent = 'No pudimos obtener su ubicación. Marque el punto tocando el mapa.';
                    }
                },
                { enableHighAccuracy: true, timeout: 10000 },
            );
        });
    }

    // Un mapa que nace oculto (la sección de envío del checkout) se mide mal: se recalcula al mostrarse.
    new ResizeObserver(() => mapa.invalidateSize()).observe(lienzo);
    pintarEstado();
}

function iniciarVer(contenedor) {
    const latitud = Number(contenedor.dataset.latitud);
    const longitud = Number(contenedor.dataset.longitud);
    if (Number.isNaN(latitud) || Number.isNaN(longitud)) {
        return;
    }
    const mapa = crearMapa(contenedor, { dragging: !L.Browser.mobile, tap: false }).setView([latitud, longitud], 16);
    punto(latitud, longitud).addTo(mapa);
}

/**
 * Varios puntos en un mapa (data-puntos: [{nombre, latitud, longitud}]), con
 * el encuadre justo para verlos todos. El nombre va como texto, nunca como HTML.
 */
function iniciarVarios(contenedor) {
    let puntos;
    try {
        puntos = JSON.parse(contenedor.dataset.puntos ?? '[]')
            .filter((p) => Number.isFinite(p.latitud) && Number.isFinite(p.longitud));
    } catch {
        return;
    }
    if (puntos.length === 0) {
        return;
    }
    const mapa = crearMapa(contenedor, { dragging: !L.Browser.mobile, tap: false });
    const capas = puntos.map((p) => {
        const etiqueta = document.createElement('span');
        etiqueta.textContent = p.nombre;
        return punto(p.latitud, p.longitud).bindTooltip(etiqueta, { direction: 'top', offset: [0, -8] }).addTo(mapa);
    });
    if (capas.length === 1) {
        mapa.setView(capas[0].getLatLng(), 16);
    } else {
        mapa.fitBounds(L.featureGroup(capas).getBounds(), { padding: [40, 40], maxZoom: 16 });
    }
}

export function iniciarMapas() {
    document.querySelectorAll('[data-mapa-elegir]').forEach(iniciarElegir);

    const porVer = document.querySelectorAll('[data-mapa-ver], [data-mapa-varios]');
    if (porVer.length === 0) {
        return;
    }
    const observador = new IntersectionObserver((entradas) => {
        entradas.filter((entrada) => entrada.isIntersecting).forEach((entrada) => {
            observador.unobserve(entrada.target);
            if (entrada.target.hasAttribute('data-mapa-varios')) {
                iniciarVarios(entrada.target);
            } else {
                iniciarVer(entrada.target);
            }
        });
    }, { rootMargin: '200px' });
    porVer.forEach((contenedor) => observador.observe(contenedor));
}
