import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            // Un archivo de entrada por módulo: cada vista carga solo el suyo.
            input: [
                'resources/css/app.css',
                'resources/js/inicio/inicio.js',
                'resources/js/autenticacion/autenticacion.js',
                'resources/js/panel/panel.js',
                'resources/js/plataforma/plataforma.js',
                'resources/js/catalogo/catalogo.js',
                'resources/js/vitrina/vitrina.js',
                'resources/js/contenido/contenido.js',
            ],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600, 700],
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        // IPv4 explícito: sin esto Vite puede escuchar en [::1], y la CSP no admite
        // direcciones IPv6 literales, así que el navegador bloquearía sus scripts y estilos.
        host: '127.0.0.1',
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
