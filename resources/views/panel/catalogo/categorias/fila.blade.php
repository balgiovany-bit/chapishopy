<div class="flex items-center gap-3 px-5 py-3.5 {{ $nivel ? 'bg-stone-50/60 pl-12' : '' }}">
    @if ($nivel)
        <x-icono nombre="chevron-derecha" clase="size-4 shrink-0 text-stone-300" />
    @endif
    <div class="min-w-0 flex-1">
        <p class="truncate text-sm {{ $nivel ? 'font-medium text-stone-800' : 'font-semibold text-stone-900' }}">{{ $categoria->nombre }}</p>
        <p class="truncate text-xs text-stone-500">/{{ $categoria->slug }} · {{ $categoria->productos_count }} {{ $categoria->productos_count === 1 ? 'producto' : 'productos' }}</p>
    </div>
    @if ($categoria->solo_vitrina || ($heredaVitrina ?? false))
        <x-insignia tono="aviso" :punto="false" title="Lo de esta categoría se compra solo en la tienda, nunca en línea.">
            <x-icono nombre="candado" clase="size-3" /> Solo vitrina · {{ $categoria->solo_vitrina ? 'se compra en la tienda' : 'por su categoría' }}
        </x-insignia>
    @endif
    @unless ($categoria->activa)
        <x-insignia tono="neutro">Oculta</x-insignia>
    @endunless
    @if (! $nivel)
        @can('create', App\Models\Categoria::class)
            <x-boton variante="fantasma" chico icono="mas" :href="route('panel.categorias.index', ['dentro_de' => $categoria->id]).'#nueva-categoria'">Subcategoría</x-boton>
        @endcan
    @endif
    @can('update', $categoria)
        <x-boton variante="fantasma" chico :href="route('panel.categorias.edit', $categoria)">Editar</x-boton>
    @endcan
</div>
