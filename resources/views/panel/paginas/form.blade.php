@php($nueva = ! $pagina->exists)
<x-layouts.panel :titulo="$nueva ? 'Nueva página' : $pagina->titulo" modulo="contenido">
    <a href="{{ route('panel.paginas.index') }}" class="inline-flex items-center gap-1 text-sm font-medium text-stone-500 hover:text-stone-800">
        <x-icono nombre="chevron-izquierda" clase="size-4" /> Páginas
    </a>
    <x-encabezado-pagina class="mt-3" :titulo="$nueva ? 'Nueva página' : $pagina->titulo"
        :descripcion="$nueva ? 'Escriba el texto como en un correo. Puede usar la barra para dar formato.' : '/paginas/'.$pagina->slug">
        @if (! $nueva && $pagina->publicada && ($tiendaActiva?->esPublica() ?? false))
            <x-slot:acciones>
                <x-boton variante="secundario" icono="flecha-externa" :href="route('vitrina.pagina', ['tienda' => $tiendaActiva->slug, 'pagina' => $pagina->slug])" target="_blank" rel="noopener">Ver en la vitrina</x-boton>
            </x-slot:acciones>
        @endif
    </x-encabezado-pagina>

    <div class="mt-8 grid gap-6 lg:grid-cols-[1fr_20rem] lg:items-start">
        <form method="POST" action="{{ $nueva ? route('panel.paginas.store') : route('panel.paginas.update', $pagina) }}" class="tarjeta" data-envio-unico id="formulario-pagina">
            @csrf
            @unless ($nueva) @method('PUT') @endunless
            <div class="space-y-5 p-6">
                <x-campo nombre="titulo" etiqueta="Título" :valor="$pagina->titulo" requerido maxlength="120" placeholder="Envíos y entregas" />

                <div>
                    <label for="campo-contenido" class="etiqueta">Contenido</label>
                    <div class="mt-1.5 overflow-hidden rounded-lg ring-1 ring-stone-300 focus-within:ring-2 focus-within:ring-marca-600 {{ $errors->has('contenido') ? 'ring-red-400' : '' }}">
                        <div class="flex flex-wrap gap-1 border-b border-stone-200 bg-stone-50 px-2 py-1.5" role="toolbar" aria-label="Formato" data-barra-formato="campo-contenido" hidden>
                            <button type="button" data-formato="h2" class="rounded-md px-2.5 py-1 text-xs font-bold text-stone-700 hover:bg-white hover:shadow-suave">Título</button>
                            <button type="button" data-formato="strong" class="rounded-md px-2.5 py-1 text-xs font-bold text-stone-700 hover:bg-white hover:shadow-suave">Negrita</button>
                            <button type="button" data-formato="em" class="rounded-md px-2.5 py-1 text-xs text-stone-700 italic hover:bg-white hover:shadow-suave">Cursiva</button>
                            <button type="button" data-formato="ul" class="rounded-md px-2.5 py-1 text-xs text-stone-700 hover:bg-white hover:shadow-suave">• Lista</button>
                            <button type="button" data-formato="a" class="rounded-md px-2.5 py-1 text-xs text-stone-700 underline hover:bg-white hover:shadow-suave">Enlace</button>
                        </div>
                        <textarea id="campo-contenido" name="contenido" rows="16" required maxlength="{{ App\Http\Requests\Panel\GuardarPaginaRequest::LARGO_MAXIMO_CONTENIDO }}"
                            class="block w-full resize-y border-0 bg-white px-3.5 py-3 font-mono text-sm leading-relaxed text-stone-900 focus:ring-0 focus:outline-none"
                            @error('contenido') aria-invalid="true" aria-describedby="contenido-error" @else aria-describedby="contenido-ayuda" @enderror>{{ old('contenido', $pagina->contenido) }}</textarea>
                    </div>
                    @error('contenido')
                        <p id="contenido-error" class="error-campo">{{ $message }}</p>
                    @else
                        <p id="contenido-ayuda" class="ayuda">Texto simple o HTML básico: títulos, párrafos, negritas, listas y enlaces. Por seguridad, cualquier otra etiqueta (scripts, imágenes, estilos) se elimina al guardar.</p>
                    @enderror
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <x-campo nombre="slug" etiqueta="Dirección" :valor="$pagina->slug" maxlength="120" ayuda="Se genera del título si la deja vacía." />
                    <x-campo nombre="orden" etiqueta="Orden en el menú" tipo="number" min="0" max="9999" :valor="$pagina->orden" />
                </div>

                <details class="group rounded-xl bg-stone-50 p-4 ring-1 ring-stone-200">
                    <summary class="cursor-pointer text-sm font-semibold text-stone-800">Buscadores (opcional)</summary>
                    <div class="mt-4 space-y-4">
                        <x-campo nombre="meta_titulo" etiqueta="Título para buscadores" :valor="$pagina->meta_titulo" maxlength="70" />
                        <x-campo nombre="meta_descripcion" etiqueta="Descripción para buscadores" :valor="$pagina->meta_descripcion" maxlength="160" />
                    </div>
                </details>

                <label class="flex items-center gap-3 text-sm text-stone-700">
                    <input type="hidden" name="publicada" value="0">
                    <input type="checkbox" name="publicada" value="1" class="size-4 rounded accent-marca-700" @checked(old('publicada', $pagina->publicada))>
                    Publicada: visible en la vitrina
                </label>
            </div>
            <div class="flex justify-end gap-3 border-t border-stone-100 bg-stone-50/60 px-6 py-4">
                <x-boton variante="secundario" :href="route('panel.paginas.index')">Cancelar</x-boton>
                <x-boton data-texto-enviando="Guardando…">{{ $nueva ? 'Crear página' : 'Guardar' }}</x-boton>
            </div>
        </form>

        <div class="space-y-6">
            <aside class="tarjeta p-5 text-sm text-stone-600">
                <h2 class="font-semibold text-stone-900">Ideas de páginas</h2>
                <ul class="mt-3 list-disc space-y-1.5 pl-5">
                    <li>Quiénes somos</li>
                    <li>Envíos y tiempos de entrega</li>
                    <li>Cambios y devoluciones</li>
                    <li>Formas de pago</li>
                    <li>Preguntas frecuentes</li>
                </ul>
            </aside>

            @if (! $nueva)
                @can('delete', $pagina)
                    <form method="POST" action="{{ route('panel.paginas.destroy', $pagina) }}" class="tarjeta p-5" data-confirmar="¿Eliminar la página {{ $pagina->titulo }}? Dejará de verse en la vitrina.">
                        @csrf
                        @method('DELETE')
                        <p class="text-sm font-semibold text-stone-900">Eliminar página</p>
                        <p class="mt-1 text-xs text-stone-500">Deja de verse y su dirección queda libre.</p>
                        <x-boton variante="peligro" chico class="mt-4">Eliminar</x-boton>
                    </form>
                @endcan
            @endif
        </div>
    </div>
</x-layouts.panel>
