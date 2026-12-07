<x-layouts.panel titulo="Nuevo producto" modulo="catalogo">
    <a href="{{ route('panel.productos.index') }}" data-volver class="inline-flex items-center gap-1 text-sm font-medium text-stone-500 hover:text-stone-800">
        <x-icono nombre="chevron-izquierda" clase="size-4" /> Productos
    </a>
    <x-encabezado-pagina class="mt-3" titulo="Nuevo producto" descripcion="Se crea sin publicar. Después agrega fotos y lo publica cuando esté listo." />

    @php($conOpciones = (bool) old('tiene_opciones', false))

    <form method="POST" action="{{ route('panel.productos.store') }}" class="mt-8 max-w-3xl space-y-6" data-envio-unico>
        @csrf
        <section class="tarjeta">
            <div class="border-b border-stone-100 px-6 py-4"><h2 class="text-sm font-semibold text-stone-900">Producto</h2></div>
            <div class="space-y-5 p-6">
                <x-campo nombre="nombre" id="nombre_producto" etiqueta="Nombre" requerido maxlength="150" autofocus placeholder="Camisa típica bordada" />
                <p class="-mt-3 text-xs text-stone-500">Su enlace será /producto/<span class="font-mono font-semibold text-stone-700" data-slug-vista>su-producto</span> y se crea solo con el nombre.</p>
                <details class="rounded-lg ring-1 ring-stone-200 [[open]]:pb-3" @if ($errors->has('slug')) open @endif>
                    <summary class="cursor-pointer px-3 py-2 text-xs font-medium text-stone-600">Opciones avanzadas: cambiar el enlace</summary>
                    <div class="px-3">
                        <x-campo nombre="slug" etiqueta="Enlace del producto" maxlength="160" data-slug-origen="nombre_producto" autocomplete="off"
                            ayuda="Normalmente no hace falta tocarlo. Minúsculas, números y guiones." />
                    </div>
                </details>
                <div data-guia="1" data-guia-titulo="La categoría"
                    data-guia-texto="La categoría es obligatoria: es donde el comprador encuentra el producto. Si la que necesita no existe, créela primero con «Crear otra categoría».">
                    <div class="flex items-baseline justify-between gap-3">
                        <label for="campo-categoria" class="etiqueta">Categoría <span class="text-red-600">*</span></label>
                        <a href="{{ route('panel.categorias.index') }}" class="text-xs font-semibold text-marca-700 hover:underline">Crear otra categoría</a>
                    </div>
                    <select id="campo-categoria" name="categoria_id" class="entrada" required>
                        <option value="">— Elija una categoría —</option>
                        @foreach ($categorias as $categoria)
                            <option value="{{ $categoria->id }}" @selected((string) old('categoria_id') === (string) $categoria->id)>{{ $categoria->parent_id ? '— ' : '' }}{{ $categoria->nombre }}</option>
                        @endforeach
                    </select>
                    @error('categoria_id')<p class="error-campo">{{ $message }}</p>@enderror
                </div>
                @include('panel.catalogo.productos.campo-marca', ['actual' => null])
                <x-campo nombre="descripcion_corta" etiqueta="Descripción corta" maxlength="300" ayuda="Aparece en el listado de la vitrina." />
                @include('panel.catalogo.productos.especificaciones', ['valores' => []])
                <label class="flex items-start gap-3 rounded-xl bg-acento-50/60 p-4 text-sm text-stone-700 ring-1 ring-acento-200"
                    data-guia="2" data-guia-texto="Márquelo solo si el producto se muestra pero no se vende en línea. Si lo deja marcado por error, el comprador no verá el botón de compra.">
                    <input type="hidden" name="solo_vitrina" value="0">
                    <input type="checkbox" name="solo_vitrina" value="1" class="mt-0.5 size-4 rounded accent-marca-700" @checked(old('solo_vitrina', false))>
                    <span><span class="font-semibold text-stone-900">Solo vitrina: se muestra, pero no se vende en línea.</span>
                        Se ve con su precio y dónde conseguirlo, sin cuántas hay ni botón de compra. Para armas, municiones o lo que se vende solo en la tienda.</span>
                </label>
            </div>
        </section>

        <section class="tarjeta" data-guia="3" data-guia-titulo="¿Una o varias versiones?"
            data-guia-texto="Si se vende en varias versiones (tallas, colores, presentaciones), elija «Con opciones»: cada combinación tendrá su propio precio y stock. Si tiene un solo precio, deje «Una sola versión».">
            <div class="border-b border-stone-100 px-6 py-4">
                <h2 class="text-sm font-semibold text-stone-900">¿Se vende en varias versiones?</h2>
                <p class="mt-1 text-xs text-stone-500">Tallas, colores, presentaciones. Cada combinación tendrá su propio SKU, precio y stock.</p>
            </div>
            <div class="space-y-5 p-6">
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach (['0' => ['Una sola versión', 'Un precio y un stock.'], '1' => ['Con opciones', 'Por ejemplo, Talla × Color.']] as $valor => [$texto, $detalle])
                        <label class="flex cursor-pointer gap-3 rounded-xl p-4 ring-1 ring-stone-200 transition has-checked:bg-marca-50 has-checked:ring-2 has-checked:ring-marca-600">
                            <input type="radio" name="tiene_opciones" value="{{ $valor }}" class="mt-0.5 accent-marca-700" data-alternar-opciones @checked($conOpciones === (bool) $valor)>
                            <span>
                                <span class="block text-sm font-semibold text-stone-900">{{ $texto }}</span>
                                <span class="block text-xs text-stone-500">{{ $detalle }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>

                {{-- Variante única --}}
                <div data-seccion-sin-opciones @if ($conOpciones) hidden @endif class="grid gap-5 sm:grid-cols-3">
                    <x-campo nombre="precio" etiqueta="Precio (Q)" requerido inputmode="decimal" placeholder="150.00" ayuda="IVA incluido." />
                    <x-campo nombre="stock" etiqueta="Stock" tipo="number" min="0" requerido :valor="0" />
                    <x-campo nombre="sku" etiqueta="SKU" maxlength="64" ayuda="Si lo deja vacío se genera." />
                </div>

                {{-- Opciones --}}
                <div data-seccion-con-opciones @unless ($conOpciones) hidden @endunless class="space-y-3">
                    @error('opciones')<x-alerta tipo="error">{{ $message }}</x-alerta>@enderror
                    <div class="space-y-3" data-lista-opciones>
                        @foreach (old('opciones', [['nombre' => '', 'valores' => '']]) as $indice => $opcion)
                            <div class="grid gap-3 rounded-xl bg-stone-50 p-4 ring-1 ring-stone-200 sm:grid-cols-[1fr_2fr]" data-fila-opcion>
                                <div>
                                    <label class="etiqueta" for="opcion-{{ $indice }}-nombre">Opción</label>
                                    <input id="opcion-{{ $indice }}-nombre" name="opciones[{{ $indice }}][nombre]" value="{{ $opcion['nombre'] ?? '' }}" maxlength="40" placeholder="Talla" class="entrada">
                                    @error("opciones.$indice.nombre")<p class="error-campo">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label class="etiqueta" for="opcion-{{ $indice }}-valores">Valores, separados por comas</label>
                                    <input id="opcion-{{ $indice }}-valores" name="opciones[{{ $indice }}][valores]" value="{{ $opcion['valores'] ?? '' }}" maxlength="1000" placeholder="S, M, G" class="entrada">
                                    @error("opciones.$indice.valores")<p class="error-campo">{{ $message }}</p>@enderror
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <template data-plantilla-opcion>
                        <div class="grid gap-3 rounded-xl bg-stone-50 p-4 ring-1 ring-stone-200 sm:grid-cols-[1fr_2fr]" data-fila-opcion>
                            <div>
                                <label class="etiqueta" data-para="nombre">Opción</label>
                                <input data-campo="nombre" maxlength="40" placeholder="Color" class="entrada">
                            </div>
                            <div>
                                <label class="etiqueta" data-para="valores">Valores, separados por comas</label>
                                <input data-campo="valores" maxlength="1000" placeholder="Rojo, Azul" class="entrada">
                            </div>
                        </div>
                    </template>
                    <button type="button" class="boton boton-secundario boton-chico" data-agregar-opcion data-maximo="{{ App\Models\Opcion::MAXIMO_POR_PRODUCTO }}">
                        <x-icono nombre="mas" clase="size-4" /> Agregar otra opción
                    </button>
                    <p class="text-xs text-stone-500">Hasta {{ App\Models\Opcion::MAXIMO_POR_PRODUCTO }} opciones. En el siguiente paso elige qué combinaciones vende.</p>
                </div>
            </div>
        </section>

        <div class="flex justify-end gap-3">
            <x-boton variante="secundario" :href="route('panel.productos.index')">Cancelar</x-boton>
            <x-boton icono="check" data-texto-enviando="Creando…" data-guia="4"
                data-guia-texto="Se crea sin publicar. En la pantalla siguiente le pone precio, existencia y fotos, y lo publica cuando esté listo.">Crear producto</x-boton>
        </div>
    </form>
</x-layouts.panel>
