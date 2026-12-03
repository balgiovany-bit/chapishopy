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
                'resources/js/editor/editor.js',
            ],
            refresh: true,
            // Se descargan al compilar y se sirven desde el propio dominio (la CSP
            // no abre font-src a terceros). Cada página carga solo las que usa:
            // ver TemaVitrina::fuentes() y el parámetro "fuentes" de layouts.base.
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600, 700],
                }),
                bunny('Lora', {
                    weights: [400, 500, 600],
                }),
                bunny('Nunito', {
                    weights: [400, 600, 700],
                }),
                bunny('Playfair Display', {
                    weights: [500, 600, 700],
                }),
                bunny('Oswald', {
                    weights: [400, 500, 600],
                }),
                bunny('Montserrat', {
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
