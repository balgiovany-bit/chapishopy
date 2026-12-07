<x-layouts.panel :titulo="$producto->nombre" modulo="catalogo">
    <a href="{{ route('panel.productos.index') }}" data-volver class="inline-flex items-center gap-1 text-sm font-medium text-stone-500 hover:text-stone-800">
        <x-icono nombre="chevron-izquierda" clase="size-4" /> Productos
    </a>
    <x-encabezado-pagina class="mt-3" :titulo="$producto->nombre" :descripcion="'/producto/'.$producto->slug">
        <x-slot:acciones>
            @if ($producto->activo)
                <x-insignia tono="exito" class="text-sm">Publicado</x-insignia>
                <form method="POST" action="{{ route('panel.productos.despublicar', $producto) }}" data-guia="3" data-guia-titulo="Publicado"
                    data-guia-texto="Sus compradores ya lo ven. «Despublicar» lo oculta de la vitrina sin borrarlo; puede volver a Publicar cuando quiera.">
                    @csrf
                    <x-boton variante="secundario" icono="pausa">Despublicar</x-boton>
                </form>
            @else
                <x-insignia tono="neutro" class="text-sm">Sin publicar</x-insignia>
                <form method="POST" action="{{ route('panel.productos.publicar', $producto) }}" data-guia="3" data-guia-titulo="Publicar"
                    data-guia-texto="Mientras diga «Sin publicar», solo usted lo ve. Use Publicar cuando tenga precio, existencia y fotos: necesita al menos una variante activa.">
                    @csrf
                    <x-boton icono="mundo">Publicar</x-boton>
                </form>
            @endif
        </x-slot:acciones>
    </x-encabezado-pagina>

    @php
        $limiteVariantes = $plan?->limite_variantes_producto;
        $limiteImagenes = $plan?->limite_imagenes_producto;
        $tieneOpciones = $producto->opciones->isNotEmpty();
    @endphp

    <div class="mt-8 grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
        <div class="min-w-0 space-y-6">
            {{-- Variantes --}}
            <section class="tarjeta overflow-hidden" id="variantes" data-guia="1" data-guia-titulo="Precio y existencia"
                data-guia-texto="Precio y existencia (stock) se escriben en cada variante. Cambie los números y presione «Guardar variantes». Con la existencia en cero, la vitrina lo muestra agotado.">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-stone-100 px-6 py-4">
                    <h2 class="text-sm font-semibold text-stone-900">Variantes</h2>
                    @if ($limiteVariantes !== null)
                        <span class="text-xs text-stone-500">{{ $producto->variantes->count() }} de {{ $limiteVariantes }} que permite su plan</span>
                    @endif
                </div>

                @if ($producto->variantes->isNotEmpty())
                    <form method="POST" action="{{ route('panel.productos.variantes.actualizar', $producto) }}" data-envio-unico>
                        @csrf
                        @method('PUT')
                        <div class="overflow-x-auto">
                            <table class="tabla">
                                <thead class="bg-stone-50/80">
                                    <tr>
                                        <th scope="col">Variante</th>
                                        <th scope="col">SKU</th>
                                        <th scope="col">Precio (Q)</th>
                                        <th scope="col">Antes (Q)</th>
                                        <th scope="col"><span title="Lo que le costó a usted. Solo lo ve su equipo; sirve para la ganancia en Estadísticas.">Costo (Q)</span></th>
                                        <th scope="col">Stock</th>
                                        <th scope="col">Activa</th>
                                        <th scope="col"><span class="sr-only">Eliminar</span></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-stone-100">
                                    @foreach ($producto->variantes as $variante)
                                        @php($campo = "variantes.{$variante->id}")
                                        <tr>
                                            <td class="font-medium whitespace-nowrap text-stone-900">{{ $variante->descripcion() }}</td>
                                            <td class="min-w-56">
                                                <label class="sr-only" for="sku-{{ $variante->id }}">SKU de {{ $variante->descripcion() }}</label>
                                                <input id="sku-{{ $variante->id }}" name="variantes[{{ $variante->id }}][sku]" value="{{ old("$campo.sku", $variante->sku) }}" maxlength="64" class="entrada mt-0 py-1.5 font-mono text-xs uppercase">
                                            </td>
                                            <td class="min-w-28">
                                                <label class="sr-only" for="precio-{{ $variante->id }}">Precio</label>
                                                <input id="precio-{{ $variante->id }}" name="variantes[{{ $variante->id }}][precio]" value="{{ old("$campo.precio", $variante->precio) }}" inputmode="decimal" class="entrada mt-0 py-1.5 tabular-nums {{ $errors->has("$campo.precio") ? 'entrada-error' : '' }}">
                                            </td>
                                            <td class="min-w-28">
                                                <label class="sr-only" for="comparacion-{{ $variante->id }}">Precio anterior</label>
                                                <input id="comparacion-{{ $variante->id }}" name="variantes[{{ $variante->id }}][precio_comparacion]" value="{{ old("$campo.precio_comparacion", $variante->precio_comparacion) }}" inputmode="decimal" placeholder="—" class="entrada mt-0 py-1.5 tabular-nums">
                                            </td>
                                            <td class="min-w-28">
                                                <label class="sr-only" for="costo-{{ $variante->id }}">Costo de compra (solo lo ve su equipo)</label>
                                                <input id="costo-{{ $variante->id }}" name="variantes[{{ $variante->id }}][costo]" value="{{ old("$campo.costo", $variante->costo) }}" inputmode="decimal" placeholder="—" class="entrada mt-0 py-1.5 tabular-nums {{ $errors->has("$campo.costo") ? 'entrada-error' : '' }}">
                                            </td>
                                            <td class="min-w-24">
                                                <label class="sr-only" for="stock-{{ $variante->id }}">Stock</label>
                                                <input id="stock-{{ $variante->id }}" name="variantes[{{ $variante->id }}][stock]" type="number" min="0" value="{{ old("$campo.stock", $variante->stock) }}" class="entrada mt-0 py-1.5 tabular-nums {{ $variante->stock === 0 ? 'text-red-600' : '' }}">
                                            </td>
                                            <td>
                                                <input type="hidden" name="variantes[{{ $variante->id }}][activa]" value="0">
                                                <input type="checkbox" name="variantes[{{ $variante->id }}][activa]" value="1" class="size-4 rounded accent-marca-700" aria-label="Activa" @checked(old("$campo.activa", $variante->activa))>
                                            </td>
                                            <td class="text-right">
                                                <button type="submit" form="eliminar-variante-{{ $variante->id }}" class="rounded-md p-1.5 text-stone-400 hover:bg-red-50 hover:text-red-600" aria-label="Eliminar {{ $variante->descripcion() }}">
                                                    <x-icono nombre="cerrar" clase="size-4" />
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if ($errors->hasAny(['variantes.*']))
                            <div class="px-6 pt-4"><x-alerta tipo="error">{{ collect($errors->get('variantes.*'))->flatten()->first() }}</x-alerta></div>
                        @endif
                        <div class="flex justify-end border-t border-stone-100 bg-stone-50/60 px-6 py-4">
                            <x-boton data-texto-enviando="Guardando…">Guardar variantes</x-boton>
                        </div>
                    </form>
                    @foreach ($producto->variantes as $variante)
                        <form id="eliminar-variante-{{ $variante->id }}" method="POST" action="{{ route('panel.productos.variantes.destroy', [$producto, $variante]) }}" data-confirmar="¿Eliminar la variante {{ $variante->descripcion() }}?" hidden>
                            @csrf
                            @method('DELETE')
                        </form>
                    @endforeach
                @else
                    <x-estado-vacio icono="capas" titulo="Aún no hay variantes" :descripcion="$tieneOpciones ? 'Elija abajo qué combinaciones vende.' : 'Agregue opciones para crear combinaciones.'" />
                @endif
            </section>

            {{-- Generador de combinaciones --}}
            @if (count($combinaciones) > 0)
                <section class="tarjeta overflow-hidden" id="generador">
                    <div class="border-b border-stone-100 px-6 py-4">
                        <h2 class="text-sm font-semibold text-stone-900">Combinaciones disponibles</h2>
                        <p class="mt-1 text-xs text-stone-500">Desmarque las que no vende. Todas reciben el mismo precio y stock inicial; luego los ajusta en la tabla.</p>
                    </div>
                    <form method="POST" action="{{ route('panel.productos.variantes.generar', $producto) }}" class="space-y-5 p-6" data-envio-unico>
                        @csrf
                        <div class="flex items-center justify-between">
                            <label class="flex items-center gap-2 text-sm font-medium text-stone-700">
                                <input type="checkbox" class="size-4 rounded accent-marca-700" data-marcar-todas="combinaciones" checked>
                                Todas ({{ count($combinaciones) }})
                            </label>
                            <span class="text-xs text-stone-500" data-contador-marcadas="combinaciones"></span>
                        </div>
                        <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($combinaciones as $combinacion)
                                <label class="flex cursor-pointer items-center gap-2.5 rounded-lg px-3 py-2 text-sm ring-1 ring-stone-200 has-checked:bg-marca-50 has-checked:ring-marca-300">
                                    <input type="checkbox" name="combinaciones[]" value="{{ $combinacion['huella'] }}" class="size-4 rounded accent-marca-700" data-grupo="combinaciones"
                                        @checked(old('combinaciones') === null || in_array($combinacion['huella'], old('combinaciones', []), true))>
                                    {{ $combinacion['descripcion'] }}
                                </label>
                            @endforeach
                        </div>
                        @error('combinaciones')<p class="error-campo">{{ $message }}</p>@enderror
                        <div class="grid gap-5 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                            <x-campo nombre="precio" etiqueta="Precio (Q)" requerido inputmode="decimal" placeholder="150.00" />
                            <x-campo nombre="stock" etiqueta="Stock inicial" tipo="number" min="0" requerido :valor="0" />
                            <x-boton icono="capas" data-texto-enviando="Creando…">Crear variantes</x-boton>
                        </div>
                    </form>
                </section>
            @endif

            {{-- Datos del producto --}}
            <section class="tarjeta" id="datos">
                <div class="border-b border-stone-100 px-6 py-4"><h2 class="text-sm font-semibold text-stone-900">Datos del producto</h2></div>
                <form method="POST" action="{{ route('panel.productos.update', $producto) }}" data-envio-unico>
                    @csrf
                    @method('PUT')
                    <div class="space-y-5 p-6">
                        <x-campo nombre="nombre" etiqueta="Nombre" :valor="$producto->nombre" requerido maxlength="150" />
                        <details class="rounded-lg ring-1 ring-stone-200 [[open]]:pb-3" @if ($errors->has('slug')) open @endif>
                            <summary class="cursor-pointer px-3 py-2 text-xs font-medium text-stone-600">Opciones avanzadas: enlace del producto (/producto/{{ $producto->slug }})</summary>
                            <div class="px-3">
                                <x-campo nombre="slug" etiqueta="Enlace del producto" :valor="$producto->slug" maxlength="160"
                                    ayuda="Cambiarlo rompe los enlaces que ya compartió. Normalmente no hace falta." />
                            </div>
                        </details>
                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label for="campo-categoria" class="etiqueta">Categoría <span class="font-normal text-stone-400">(opcional)</span></label>
                                <select id="campo-categoria" name="categoria_id" class="entrada">
                                    <option value="">Sin categoría</option>
                                    @foreach ($categorias as $categoria)
                                        <option value="{{ $categoria->id }}" @selected((string) old('categoria_id', $producto->categoria_id) === (string) $categoria->id)>{{ $categoria->parent_id ? '— ' : '' }}{{ $categoria->nombre }}</option>
                                    @endforeach
                                </select>
                                @error('categoria_id')<p class="error-campo">{{ $message }}</p>@enderror
                            </div>
                            @include('panel.catalogo.productos.campo-marca', ['actual' => $producto->marca_id])
                        </div>
                        <x-campo nombre="descripcion_corta" etiqueta="Descripción corta" :valor="$producto->descripcion_corta" maxlength="300" />
                        <div>
                            <label for="campo-descripcion" class="etiqueta">Descripción <span class="font-normal text-stone-400">(opcional)</span></label>
                            <textarea id="campo-descripcion" name="descripcion" rows="5" maxlength="5000" class="entrada">{{ old('descripcion', $producto->descripcion) }}</textarea>
                            @error('descripcion')<p class="error-campo">{{ $message }}</p>@enderror
                        </div>
                        @include('panel.catalogo.productos.especificaciones', ['valores' => $especificaciones])
                        <details class="rounded-xl bg-stone-50 p-4 ring-1 ring-stone-200">
                            <summary class="cursor-pointer text-sm font-medium text-stone-700">Buscadores (SEO)</summary>
                            <div class="mt-4 space-y-4">
                                <x-campo nombre="meta_titulo" etiqueta="Título" :valor="$producto->meta_titulo" maxlength="70" />
                                <x-campo nombre="meta_descripcion" etiqueta="Descripción" :valor="$producto->meta_descripcion" maxlength="160" />
                            </div>
                        </details>
                        <label class="flex items-start gap-3 rounded-xl bg-acento-50/60 p-4 text-sm text-stone-700 ring-1 ring-acento-200">
                            @if ($vitrinaPorCategoria)
                                {{-- Deshabilitada solo como aviso: el servidor la fuerza igual. --}}
                                <input type="hidden" name="solo_vitrina" value="1">
                                <input type="checkbox" checked disabled class="mt-0.5 size-4 rounded accent-marca-700">
                            @else
                                <input type="hidden" name="solo_vitrina" value="0">
                                <input type="checkbox" name="solo_vitrina" value="1" class="mt-0.5 size-4 rounded accent-marca-700" @checked(old('solo_vitrina', $producto->solo_vitrina))>
                            @endif
                            <span><span class="font-semibold text-stone-900">Solo vitrina: se muestra, pero no se vende en línea.</span>
                                Se ve con su precio y dónde conseguirlo, sin cuántas hay ni botón de compra. Para armas, municiones o lo que se vende solo en la tienda.
                                @if ($vitrinaPorCategoria)
                                    <span class="mt-1.5 flex items-center gap-1.5 font-medium text-stone-900"><x-icono nombre="candado" clase="size-3.5" /> Lo exige su categoría: se compra solo en la tienda.</span>
                                @endif
                            </span>
                        </label>
                        <label class="flex items-center gap-3 text-sm text-stone-700">
                            <input type="checkbox" name="destacado" value="1" class="size-4 rounded accent-marca-700" @checked(old('destacado', $producto->destacado))>
                            Destacar en la portada de la vitrina
                        </label>
                    </div>
                    <div class="flex justify-end border-t border-stone-100 bg-stone-50/60 px-6 py-4">
                        <x-boton data-texto-enviando="Guardando…">Guardar datos</x-boton>
                    </div>
                </form>
            </section>
        </div>

        <aside class="space-y-6">
            {{-- Fotos --}}
            <section class="tarjeta overflow-hidden" id="imagenes" data-guia="2" data-guia-titulo="Fotos"
                data-guia-texto="Suba fotos en JPG, PNG o WebP; antes de subirlas puede recortarlas y girarlas. Un producto con fotos se vende mucho mejor.">
                <div class="flex items-center justify-between border-b border-stone-100 px-5 py-4">
                    <h2 class="text-sm font-semibold text-stone-900">Fotos</h2>
                    @if ($limiteImagenes !== null)
                        <span class="text-xs text-stone-500">{{ $producto->imagenes->count() }} de {{ $limiteImagenes }}</span>
                    @endif
                </div>
                <div class="p-5">
                    @if ($producto->imagenes->isNotEmpty())
                        <ul class="grid grid-cols-3 gap-2">
                            @foreach ($producto->imagenes as $imagen)
                                <li class="group relative">
                                    <x-imagen :public-id="$imagen->public_id" :ancho="240" :alt="$imagen->texto_alternativo" class="aspect-square w-full rounded-lg ring-1 ring-stone-200" />
                                    <form method="POST" action="{{ route('panel.productos.imagenes.destroy', [$producto, $imagen]) }}" data-confirmar="¿Eliminar esta foto?" class="absolute top-1 right-1">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="grid size-7 place-items-center rounded-full bg-white/90 text-stone-600 shadow-suave ring-1 ring-stone-200 hover:text-red-600" aria-label="Eliminar foto">
                                            <x-icono nombre="cerrar" clase="size-3.5" />
                                        </button>
                                    </form>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    <form method="POST" action="{{ route('panel.productos.imagenes.store', $producto) }}" enctype="multipart/form-data" class="{{ $producto->imagenes->isNotEmpty() ? 'mt-4' : '' }} space-y-3" data-envio-unico>
                        @csrf
                        <label class="flex cursor-pointer flex-col items-center gap-2 rounded-xl border-2 border-dashed border-stone-300 px-4 py-6 text-center transition hover:border-marca-400 hover:bg-marca-50/40">
                            <x-icono nombre="mas" clase="size-6 text-stone-400" />
                            <span class="text-sm font-medium text-stone-700">Elegir fotos</span>
                            <span class="text-xs text-stone-500">JPG, PNG o WebP · {{ App\Http\Requests\Catalogo\SubirImagenesRequest::MAXIMO_POR_PETICION }} a la vez · antes de subirlas puede recortarlas y girarlas</span>
                            <input type="file" name="imagenes[]" accept="image/jpeg,image/png,image/webp" multiple required class="sr-only"
                                data-ajuste-fotos data-forma="{{ $formaFoto }}" data-maximo="{{ App\Http\Requests\Catalogo\SubirImagenesRequest::MAXIMO_POR_PETICION }}"
                                data-lista="fotos-elegidas" data-aviso="aviso-fotos">
                        </label>
                        <p id="aviso-fotos" class="error-campo" role="alert" hidden></p>
                        <ul id="fotos-elegidas" class="grid grid-cols-3 gap-2" aria-label="Fotos listas para subir"></ul>
                        <template data-plantilla-foto-elegida>
                            <li class="space-y-1">
                                <div data-miniatura class="overflow-hidden rounded-lg bg-stone-100 ring-1 ring-stone-200"></div>
                                <div class="flex justify-between gap-1 text-xs">
                                    <button type="button" data-ajustar class="font-medium text-marca-700 hover:underline">Ajustar</button>
                                    <button type="button" data-quitar class="font-medium text-stone-500 hover:text-red-600">Quitar</button>
                                </div>
                            </li>
                        </template>
                        @foreach (collect($errors->get('imagenes'))->merge(collect($errors->get('imagenes.*'))->flatten())->unique() as $mensaje)
                            <p class="error-campo">{{ $mensaje }}</p>
                        @endforeach
                        <x-campo nombre="texto_alternativo" etiqueta="Texto alternativo" maxlength="150" ayuda="Describe la foto para quien no la ve. Si lo deja vacío se usa el nombre." />
                        <x-boton variante="secundario" class="w-full" data-texto-enviando="Subiendo…">Subir fotos</x-boton>
                    </form>
                </div>
            </section>

            {{-- Opciones --}}
            <section class="tarjeta overflow-hidden" id="opciones">
                <div class="border-b border-stone-100 px-5 py-4">
                    <h2 class="text-sm font-semibold text-stone-900">Opciones</h2>
                    <p class="mt-1 text-xs text-stone-500">Agregar un valor abre combinaciones nuevas. Una opción nueva solo se agrega mientras no haya variantes combinadas.</p>
                </div>
                <div class="divide-y divide-stone-100">
                    @foreach ($producto->opciones as $opcion)
                        <div class="space-y-3 px-5 py-4">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-sm font-semibold text-stone-900">{{ $opcion->nombre }}</p>
                                <form method="POST" action="{{ route('panel.productos.opciones.destroy', [$producto, $opcion]) }}" data-confirmar="¿Eliminar la opción {{ $opcion->nombre }}?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-medium text-stone-400 hover:text-red-600">Eliminar</button>
                                </form>
                            </div>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($opcion->valores as $valor)
                                    <span class="rounded-md bg-stone-100 px-2 py-0.5 text-xs font-medium text-stone-700 ring-1 ring-stone-200">{{ $valor->valor }}</span>
                                @endforeach
                            </div>
                            <form method="POST" action="{{ route('panel.productos.opciones.valores', [$producto, $opcion]) }}" class="flex gap-2">
                                @csrf
                                <label class="sr-only" for="valores-{{ $opcion->id }}">Valores nuevos para {{ $opcion->nombre }}</label>
                                <input id="valores-{{ $opcion->id }}" name="valores" maxlength="1000" required placeholder="Agregar valores: XL, XXL" class="entrada mt-0 py-1.5 text-xs">
                                <x-boton variante="secundario" chico>Agregar</x-boton>
                            </form>
                        </div>
                    @endforeach

                    @if ($producto->opciones->count() < App\Models\Opcion::MAXIMO_POR_PRODUCTO)
                        <form method="POST" action="{{ route('panel.productos.opciones.store', $producto) }}" class="space-y-3 bg-stone-50/60 px-5 py-4">
                            @csrf
                            <p class="text-xs font-semibold tracking-wide text-stone-500 uppercase">Nueva opción</p>
                            <x-campo nombre="nombre" id="opcion-nueva-nombre" etiqueta="Nombre" requerido maxlength="40" placeholder="Color" />
                            <x-campo nombre="valores" id="opcion-nueva-valores" etiqueta="Valores" requerido maxlength="1000" placeholder="Rojo, Azul, Negro" />
                            <x-boton variante="secundario" chico icono="mas">Agregar opción</x-boton>
                        </form>
                    @endif
                </div>
            </section>

            @can('delete', $producto)
                <form method="POST" action="{{ route('panel.productos.destroy', $producto) }}" class="tarjeta space-y-3 p-5"
                    data-confirmar="¿Eliminar {{ $producto->nombre }}? Deja de verse en la vitrina; los pedidos que lo incluyen se conservan.">
                    @csrf
                    @method('DELETE')
                    <p class="text-sm font-semibold text-stone-900">Eliminar producto</p>
                    <p class="text-xs text-stone-500">Borrado lógico: sus pedidos e historial de inventario se conservan.</p>
                    <x-boton variante="peligro" chico>Eliminar</x-boton>
                </form>
            @endcan
        </aside>
    </div>

    {{-- Editor de fotos: recorta, acerca y gira en el navegador antes de subir. El servidor valida igual el archivo que recibe. --}}
    <dialog data-editor-foto aria-labelledby="titulo-editor-foto"
        class="m-auto w-[min(34rem,calc(100%-1.5rem))] max-h-[calc(100dvh-1.5rem)] overflow-y-auto rounded-2xl bg-white p-0 shadow-xl backdrop:bg-stone-900/60">
        <form method="dialog" class="space-y-4 p-5">
            <div class="flex items-baseline justify-between gap-3">
                <h2 id="titulo-editor-foto" class="text-base font-semibold text-stone-900">Ajustar foto</h2>
                <span data-editor-contador class="text-xs text-stone-500"></span>
            </div>

            <canvas data-editor-lienzo tabindex="0" aria-label="Vista previa. Arrastre la foto o use las flechas para encuadrarla."
                class="block aspect-square w-full cursor-grab touch-none rounded-xl bg-stone-800 outline-none focus-visible:ring-2 focus-visible:ring-marca-500 active:cursor-grabbing"></canvas>
            <p class="text-xs text-stone-500">Arrastre la foto para encuadrarla. Lo que queda dentro del marco es lo que verá el comprador.</p>

            <fieldset>
                <legend class="text-sm font-medium text-stone-700">Forma</legend>
                <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-4">
                    @foreach (['cuadrada' => 'Cuadrada', 'vertical' => 'Vertical', 'horizontal' => 'Horizontal', 'original' => 'Original'] as $valor => $etiqueta)
                        <label class="flex cursor-pointer items-center justify-center gap-1.5 rounded-lg px-2 py-1.5 text-xs font-medium text-stone-700 ring-1 ring-stone-200 has-checked:bg-marca-50 has-checked:text-marca-800 has-checked:ring-marca-400">
                            <input type="radio" name="forma_editor" value="{{ $valor }}" class="sr-only" data-editor-forma>
                            {{ $etiqueta }}@if ($valor === $formaFoto) <span class="text-[10px] font-normal text-stone-500">(su vitrina)</span>@endif
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <div class="flex items-center gap-3">
                <label for="zoom-editor" class="text-sm font-medium text-stone-700">Acercar</label>
                <input id="zoom-editor" type="range" min="1" max="4" step="0.01" value="1" data-editor-zoom class="min-w-0 flex-1 accent-marca-600">
                <button type="button" data-editor-girar class="boton boton-secundario boton-chico" aria-label="Girar a la derecha">Girar</button>
                <button type="button" data-editor-centrar class="boton boton-secundario boton-chico">Centrar</button>
            </div>

            <div class="flex flex-wrap justify-end gap-2 border-t border-stone-100 pt-4">
                <button type="button" data-editor-descartar class="boton boton-secundario mr-auto">Quitar esta foto</button>
                <button type="button" data-editor-aplicar class="boton boton-primario">Usar esta foto</button>
            </div>
        </form>
    </dialog>
</x-layouts.panel>
