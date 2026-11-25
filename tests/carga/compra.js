// Prueba de carga de Tienda Universal con k6 (docs/prueba-de-carga.md).
//
// 150 compradores simultáneos recorren la vitrina de la tienda "carga":
// portada → ficha → agregar al carrito → checkout con retiro y contra entrega.
// Tres de cada diez van por la "Edición limitada" (50 unidades): ahí compiten
// por las últimas unidades, y el sistema debe vender exactamente las que hay.
// Al terminar, `php artisan inventario:verificar` comprueba el inventario.
import http from 'k6/http';
import { check, sleep } from 'k6';
import { Counter, Trend } from 'k6/metrics';

const BASE = `${__ENV.BASE || 'http://web'}/tienda/carga`;

export const options = {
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
        http_req_failed: ['rate<0.01'],
        'http_req_duration{tipo:pagina}': ['p(95)<2000'],
        'http_req_duration{tipo:checkout}': ['p(95)<3000'],
        checks: ['rate>0.99'],
    },
};

const pedidos = new Counter('pedidos_creados');
const pedidosLimitada = new Counter('pedidos_edicion_limitada');
const rechazos = new Counter('rechazos_sin_stock');
const duracionCompra = new Trend('compra_completa_ms', true);

const campo = (html, patron) => (html.match(patron) || [])[1];
const token = (html) => campo(html, /name="csrf-token" content="([^"]+)"/);

export default function () {
    const inicio = Date.now();
    const limitada = Math.random() < 0.3;

    let r = http.get(`${BASE}/`, { tags: { tipo: 'pagina' } });
    check(r, { 'portada 200': (x) => x.status === 200 });
    sleep(1);

    r = http.get(`${BASE}/producto/${limitada ? 'edicion-limitada' : 'cafe-de-carga'}`, { tags: { tipo: 'pagina' } });
    check(r, { 'ficha 200': (x) => x.status === 200 });
    const variante = campo(r.body, /name="variante_id" value="(\d+)"/);
    sleep(1);

    r = http.post(`${BASE}/carrito/items`, { _token: token(r.body), variante_id: variante, cantidad: '1' }, { redirects: 0, tags: { tipo: 'carrito' } });
    check(r, { 'agregar responde': (x) => x.status === 302 || x.status === 200 });

    r = http.get(`${BASE}/checkout`, { tags: { tipo: 'pagina' } });
    if (!r.body || !r.body.includes('name="llave_idempotencia"')) {
        // La edición limitada se agotó antes de agregarla: el carrito quedó vacío.
        rechazos.add(1);
        return;
    }
    const punto = campo(r.body, /name="punto_retiro_id" value="(\d+)"/);
    sleep(2);

    r = http.post(`${BASE}/checkout`, {
        _token: token(r.body),
        llave_idempotencia: campo(r.body, /name="llave_idempotencia" value="([^"]+)"/),
        nombre: `Comprador ${__VU}`,
        email: `comprador${__VU}-${__ITER}@carga.test`,
        telefono: '55551234',
        metodo_entrega: 'retiro',
        punto_retiro_id: punto,
        nit: 'CF',
        nombre_facturacion: 'Consumidor final',
        metodo_pago: 'contra_entrega',
    }, { redirects: 0, tags: { tipo: 'checkout' } });

    const ubicacion = r.headers.Location || '';
    const creado = r.status === 302 && ubicacion.includes('/pedidos/');
    check(r, { 'checkout responde sin error de servidor': (x) => x.status < 500 });

    if (creado) {
        pedidos.add(1);
        if (limitada) pedidosLimitada.add(1);
        duracionCompra.add(Date.now() - inicio);
    } else {
        rechazos.add(1);
    }
    sleep(1);
}
