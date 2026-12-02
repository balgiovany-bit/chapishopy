// Prueba de carga de Chapishopy con k6 (docs/prueba-de-carga.md).
//
// 150 compradores simultáneos recorren la vitrina de la tienda "carga":
// portada → ficha → agregar al carrito → checkout con retiro y contra entrega.
// Comprar exige cuenta: cada usuario virtual inicia sesión una vez con su
// comprador de CargaSeeder (comprador{N}@carga.test) y conserva sus cookies.
// Tres de cada diez van por la "Edición limitada" (50 unidades): ahí compiten
// por las últimas unidades, y el sistema debe vender exactamente las que hay.
//
// Lo que esta prueba evalúa es la CORRECCIÓN, no la velocidad. Con 2 núcleos,
// 150 usuarios saturan el CPU y la latencia sube: eso es esperado y no reprueba.
// El único umbral de k6 es que la aplicación no responda con errores propios
// (HTTP 500). El resto del criterio de éxito se comprueba en la base al terminar:
// `php artisan inventario:verificar --tienda=carga` (ver docs/prueba-de-carga.md).
import http from 'k6/http';
import { check, sleep } from 'k6';
import { Counter, Trend } from 'k6/metrics';

const BASE = `${__ENV.BASE || 'http://web'}/tienda/carga`;

export const options = {
    // La sesión del comprador se conserva entre vueltas del mismo usuario virtual.
    noCookiesReset: true,
    scenarios: {
        compradores: {
            executor: 'ramping-vus',
            startVUs: 0,
            stages: [
                { duration: '30s', target: 150 },
                { duration: '2m', target: 150 },
                { duration: '20s', target: 0 },
            ],
            gracefulRampDown: '30s',
        },
    },
    thresholds: {
        // Único criterio de k6: ningún error de la aplicación. La latencia y las respuestas
        // por saturación (502/503/504) se reportan pero no reprueban.
        errores_aplicacion: ['count==0'],
    },
};

const pedidos = new Counter('pedidos_creados');
const pedidosLimitada = new Counter('pedidos_edicion_limitada');
const intentosLimitada = new Counter('intentos_edicion_limitada');
const rechazos = new Counter('rechazos_sin_stock');
const erroresAplicacion = new Counter('errores_aplicacion');
const saturacion = new Counter('respuestas_saturacion');
const duracionCompra = new Trend('compra_completa_ms', true);

const campo = (html, patron) => ((html || '').match(patron) || [])[1];
const token = (html) => campo(html, /name="csrf-token" content="([^"]+)"/);

/** Clasifica la respuesta: 500 es un error de la aplicación; 502/503/504, saturación. */
function registrar(respuesta) {
    if (respuesta.status === 500) erroresAplicacion.add(1);
    if ([502, 503, 504].includes(respuesta.status) || respuesta.status === 0) saturacion.add(1);

    return respuesta;
}

/** Inicia sesión con el comprador de este usuario virtual. Devuelve si quedó con sesión. */
function ingresar() {
    let r = registrar(http.get(`${BASE}/cuenta/ingresar`, { tags: { tipo: 'pagina' } }));
    if (r.status !== 200) return false;
    r = registrar(http.post(`${BASE}/cuenta/ingresar`, {
        _token: token(r.body),
        email: `comprador${__VU}@carga.test`,
        password: __ENV.CONTRASENA_COMPRADORES || 'Compra-de-carga-2026',
    }, { redirects: 0, tags: { tipo: 'ingreso' } }));

    return r.status === 302 && !(r.headers.Location || '').includes('/ingresar');
}

let conSesion = false;

export default function () {
    if (!conSesion) {
        conSesion = ingresar();
        if (!conSesion) return;
    }

    const inicio = Date.now();
    const limitada = Math.random() < 0.3;

    let r = registrar(http.get(`${BASE}/`, { tags: { tipo: 'pagina' } }));
    check(r, { 'portada 200': (x) => x.status === 200 });
    sleep(1);

    r = registrar(http.get(`${BASE}/producto/${limitada ? 'edicion-limitada' : 'cafe-de-carga'}`, { tags: { tipo: 'pagina' } }));
    if (!check(r, { 'ficha 200': (x) => x.status === 200 })) return;
    const variante = campo(r.body, /name="variante_id" value="(\d+)"/);
    sleep(1);

    r = registrar(http.post(`${BASE}/carrito/items`, { _token: token(r.body), variante_id: variante, cantidad: '1' }, { redirects: 0, tags: { tipo: 'carrito' } }));
    check(r, { 'agregar responde': (x) => x.status === 302 || x.status === 200 });

    r = registrar(http.get(`${BASE}/checkout`, { tags: { tipo: 'pagina' } }));
    if (!r.body || !r.body.includes('name="llave_idempotencia"')) {
        // La edición limitada se agotó antes de agregarla (carrito vacío), o la página no llegó.
        if (r.status === 200 || r.status === 302) rechazos.add(1);
        return;
    }
    const punto = campo(r.body, /name="punto_retiro_id" value="(\d+)"/);
    sleep(2);

    if (limitada) intentosLimitada.add(1);
    r = registrar(http.post(`${BASE}/checkout`, {
        _token: token(r.body),
        llave_idempotencia: campo(r.body, /name="llave_idempotencia" value="([^"]+)"/),
        nombre: `Comprador ${__VU}`,
        telefono: '55551234',
        metodo_entrega: 'retiro',
        punto_retiro_id: punto,
        nit: 'CF',
        nombre_facturacion: 'Consumidor final',
        metodo_pago: 'contra_entrega',
    }, { redirects: 0, tags: { tipo: 'checkout' } }));

    const ubicacion = r.headers.Location || '';
    check(r, { 'checkout sin error de la aplicación': (x) => x.status !== 500 });

    if (r.status === 302 && ubicacion.includes('/pedidos/')) {
        pedidos.add(1);
        if (limitada) pedidosLimitada.add(1);
        duracionCompra.add(Date.now() - inicio);
    } else if (r.status === 302) {
        rechazos.add(1);
    }
    sleep(1);
}
