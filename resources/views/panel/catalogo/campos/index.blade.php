<x-layouts.panel titulo="Datos de los productos" modulo="catalogo">
    <x-encabezado-pagina antetitulo="Catálogo" titulo="Datos de los productos"
        descripcion="Lo que se pide al crear cada producto y lo que ve el comprador en «Especificaciones». La talla y el color no van aquí: se agregan como opciones del producto, porque cada una lleva sus existencias." />

    <x-ayuda-pantalla :pasos="[
        'Los datos básicos vienen de su tipo de tienda: revíselos y quite los que no use.',
        'Pulse «Editar» en uno para cambiar su nombre o volverlo obligatorio.',
        'Con un plan de pago, agregue los suyos a la derecha: texto, número, lista de opciones o sí/no.',
        'Todos aparecen al crear o editar un producto, en «Especificaciones».',
    ]" />

    @if ($tienda->rubro === null)
        <div class="mt-6">
            <x-alerta tipo="aviso">
                Primero elija el tipo de tienda en
                @if (auth()->user()->esDueno())
                    <a href="{{ route('panel.tienda.edit') }}" class="font-semibold underline">Datos de la tienda</a>
                @else
                    «Datos de la tienda» (lo hace el dueño)
                @endif
                y aquí aparecerán los datos básicos para sus productos.
            </x-alerta>
        </div>
    @endif

    <div class="mt-8 grid gap-6 lg:grid-cols-[1.5fr_1fr] lg:items-start">
        <section class="tarjeta overflow-hidden">
            <div class="border-b border-stone-100 px-5 py-4">
                <h2 class="text-sm font-semibold text-stone-900">Datos que piden sus productos</h2>
                @if ($tienda->rubro)
                    <p class="mt-0.5 text-xs text-stone-500">Los básicos vienen de su tipo de tienda: {{ $tienda->rubro->etiqueta() }}.</p>
                @endif
            </div>
            @forelse ($campos as $campo)
                <details class="group border-b border-stone-100 last:border-b-0">
                    <summary class="flex cursor-pointer list-none items-center gap-3 px-5 py-3.5 hover:bg-stone-50">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-stone-900">
                                {{ $campo->nombre }}
                                @if ($campo->obligatorio)<span class="text-red-600" title="Obligatorio">*</span>@endif
                            </p>
                            <p class="truncate text-xs text-stone-500">
                                {{ $campo->etiquetaTipo() }}@if ($campo->tipo === 'lista'): {{ implode(', ', $campo->opciones ?? []) }}@endif
                                @if ($campo->unidad) · en {{ $campo->unidad }}@endif
                            </p>
                        </div>
                        <x-insignia :tono="$campo->esPropio() ? 'aviso' : 'neutro'">{{ $campo->esPropio() ? 'Propio' : 'Básico' }}</x-insignia>
                        @can('update', $campo)
                            <span class="text-xs font-semibold text-marca-700 group-open:hidden">Editar</span>
                            <span class="hidden text-xs font-semibold text-stone-500 group-open:inline">Cerrar</span>
                        @endcan
                    </summary>
                    @can('update', $campo)
                        <div class="space-y-4 bg-stone-50/70 px-5 py-4">
                            <form method="POST" action="{{ route('panel.campos.update', $campo) }}" class="space-y-4" data-envio-unico>
                                @csrf
                                @method('PUT')
                                <x-campo nombre="nombre" :id="'nombre-'.$campo->id" etiqueta="Nombre" requerido maxlength="60" :valor="$campo->nombre" />
                                @if ($campo->tipo === 'lista')
                                    <div>
                                        <label for="opciones-{{ $campo->id }}" class="etiqueta">Opciones, una por renglón</label>
                                        <textarea id="opciones-{{ $campo->id }}" name="opciones" rows="4" class="entrada">{{ implode("\n", $campo->opciones ?? []) }}</textarea>
                                    </div>
                                @endif
                                @if ($campo->tipo === 'numero')
                                    <x-campo nombre="unidad" :id="'unidad-'.$campo->id" etiqueta="Unidad" maxlength="15" :valor="$campo->unidad" placeholder="kg, cm, meses…" />
                                @endif
                                <x-campo nombre="ayuda" :id="'ayuda-'.$campo->id" etiqueta="Ejemplo o ayuda" maxlength="150" :valor="$campo->ayuda" />
                                <label class="flex items-center gap-2 text-sm text-stone-700">
                                    <input type="checkbox" name="obligatorio" value="1" class="size-4 rounded accent-marca-700" @checked($campo->obligatorio)>
                                    Obligatorio: no deja guardar un producto sin este dato
                                </label>
                                <x-boton chico data-texto-enviando="Guardando…">Guardar cambios</x-boton>
                            </form>
                            <form method="POST" action="{{ route('panel.campos.destroy', $campo) }}" data-confirmar="¿Quitar «{{ $campo->nombre }}»? Dejará de pedirse y de mostrarse en sus productos.">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-semibold text-red-700 hover:underline">Quitar este dato</button>
                            </form>
                        </div>
                    @endcan
                </details>
            @empty
                <x-estado-vacio icono="etiqueta" titulo="Aún no hay datos" descripcion="Elija el tipo de tienda o agregue los suyos." />
            @endforelse
        </section>

        @can('create', App\Models\CampoProducto::class)
            <aside>
                @if ($limitePropios === 0)
                    <div class="tarjeta space-y-3 p-6">
                        <h2 class="text-sm font-semibold text-stone-900">¿Necesita otro dato?</h2>
                        <p class="text-sm text-stone-600">Su plan incluye los datos básicos de su tipo de tienda. Con un plan de pago puede agregar los suyos, por ejemplo «Temporada» o «Garantía».</p>
                        @if (auth()->user()->esDueno())
                            <x-boton variante="secundario" chico :href="route('panel.soporte.create', ['tema' => 'cambiar-plan'])">Pedir un cambio de plan</x-boton>
                        @endif
                    </div>
                @else
                    <form method="POST" action="{{ route('panel.campos.store') }}" class="tarjeta space-y-5 p-6" data-envio-unico>
                        @csrf
                        <div>
                            <h2 class="text-sm font-semibold text-stone-900">Agregar un dato propio</h2>
                            <p class="mt-1 text-xs text-stone-500">
                                @if ($limitePropios === null)
                                    Su plan no tiene límite.
                                @else
                                    Lleva {{ $propios }} de {{ $limitePropios }} que permite su plan.
                                @endif
                            </p>
                        </div>
                        <x-campo nombre="nombre" etiqueta="Nombre" requerido maxlength="60" placeholder="Por ejemplo: Temporada" />
                        <div>
                            <label for="campo-tipo" class="etiqueta">¿Cómo se llena?</label>
                            <select id="campo-tipo" name="tipo" class="entrada" data-tipo-campo>
                                @foreach (App\Models\CampoProducto::TIPOS as $valor => $etiqueta)
                                    <option value="{{ $valor }}" @selected(old('tipo', 'texto') === $valor)>{{ $etiqueta }}</option>
                                @endforeach
                            </select>
                            @error('tipo')<p class="error-campo">{{ $message }}</p>@enderror
                        </div>
                        <div data-solo-tipo="lista">
                            <label for="campo-opciones" class="etiqueta">Opciones, una por renglón</label>
                            <textarea id="campo-opciones" name="opciones" rows="4" class="entrada" placeholder="Verano&#10;Invierno">{{ is_array(old('opciones')) ? implode("\n", old('opciones')) : old('opciones') }}</textarea>
                            @error('opciones')<p class="error-campo">{{ $message }}</p>@enderror
                        </div>
                        <div data-solo-tipo="numero">
                            <x-campo nombre="unidad" etiqueta="Unidad" maxlength="15" placeholder="kg, cm, meses…" />
                        </div>
                        <x-campo nombre="ayuda" etiqueta="Ejemplo o ayuda" maxlength="150" placeholder="Lo que verá quien llene el producto" />
                        <label class="flex items-center gap-2 text-sm text-stone-700">
                            <input type="checkbox" name="obligatorio" value="1" class="size-4 rounded accent-marca-700" @checked(old('obligatorio'))>
                            Obligatorio
                        </label>
                        <x-boton class="w-full" icono="mas" data-texto-enviando="Agregando…">Agregar dato</x-boton>
                    </form>
                @endif
            </aside>
        @endcan
    </div>
</x-layouts.panel>
