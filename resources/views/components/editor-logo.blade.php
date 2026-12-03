{{-- Diálogo del editor de logo (resources/js/comun/editor-logo.js). Una vez por página. --}}
<dialog data-dialogo-logo aria-labelledby="titulo-editor-logo"
    class="m-auto w-[min(38rem,calc(100%-1.5rem))] max-h-[calc(100dvh-1.5rem)] overflow-y-auto rounded-2xl bg-white p-0 shadow-xl backdrop:bg-stone-900/60">
    <form method="dialog" class="space-y-4 p-5">
        <h2 id="titulo-editor-logo" class="text-base font-semibold text-stone-900">Ajustar el logo</h2>

        <canvas data-logo-lienzo tabindex="0" aria-label="Vista previa del logo. Arrástrelo o use las flechas para moverlo."
            class="block aspect-[5/3] w-full cursor-grab touch-none rounded-xl bg-stone-800 outline-none focus-visible:ring-2 focus-visible:ring-marca-500 active:cursor-grabbing"></canvas>
        <p class="text-xs text-stone-500">Lo que queda dentro del marco es su logo. Los cuadritos grises son fondo transparente: ahí se verá el color de su tienda.</p>

        <label class="flex items-start gap-2.5 text-sm text-stone-700">
            <input type="checkbox" data-logo-margenes checked class="mt-0.5 size-4 rounded accent-marca-700">
            <span><span class="font-medium">Quitar márgenes</span><span class="block text-xs text-stone-500">Recorta el espacio vacío o blanco alrededor, para que el logo se vea más grande.</span></span>
        </label>

        <div class="flex flex-wrap items-center gap-3">
            <label for="zoom-logo" class="text-sm font-medium text-stone-700">Acercar</label>
            <input id="zoom-logo" type="range" min="1" max="4" step="0.01" value="1" data-logo-zoom class="min-w-0 flex-1 accent-marca-600">
            <button type="button" data-logo-girar class="boton boton-secundario boton-chico" aria-label="Girar a la derecha">Girar</button>
            <button type="button" data-logo-centrar class="boton boton-secundario boton-chico">Centrar</button>
        </div>

        <p data-logo-aviso hidden class="error-campo" role="alert"></p>

        <div class="flex flex-wrap justify-end gap-2 border-t border-stone-100 pt-4">
            <button type="button" data-logo-descartar class="boton boton-secundario mr-auto">Cancelar</button>
            <button type="button" data-logo-aplicar class="boton boton-primario">Usar este logo</button>
        </div>
    </form>
</dialog>
