<x-layouts.publico titulo="Tiendas" descripcion="Tiendas guatemaltecas que venden en línea con {{ config('app.name') }}.">
    <section class="mx-auto max-w-6xl px-5 pt-28 pb-24 sm:px-8 sm:pt-32">
        <p class="text-xs font-semibold tracking-wider text-marca-700 uppercase">Directorio</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-stone-950 sm:text-4xl">Tiendas en {{ config('app.name') }}</h1>
        <p class="mt-3 max-w-2xl text-stone-600">Comercios de Guatemala que venden en línea, con pagos en quetzales y factura electrónica.</p>

        <nav class="mt-8 flex flex-wrap gap-2" aria-label="Rubros">
            <a href="{{ route('directorio') }}" class="rounded-full px-3.5 py-1.5 text-sm font-medium ring-1 {{ $rubro === null ? 'bg-stone-900 text-white ring-stone-900' : 'bg-white text-stone-700 ring-stone-200 hover:ring-stone-300' }}">Todas</a>
            @foreach ($rubros as $opcion)
                <a href="{{ route('directorio', ['rubro' => $opcion->value]) }}"
                    class="rounded-full px-3.5 py-1.5 text-sm font-medium ring-1 {{ $rubro === $opcion ? 'bg-stone-900 text-white ring-stone-900' : 'bg-white text-stone-700 ring-stone-200 hover:ring-stone-300' }}">{{ $opcion->etiqueta() }}</a>
            @endforeach
        </nav>

        @forelse ($tiendas->groupBy(fn ($tienda) => $tienda['rubro'] ?? 'otro')->sortBy(fn ($grupo, $clave) => array_search($clave, array_column(App\Enums\RubroTienda::cases(), 'value'), true)) as $clave => $grupo)
            <section class="mt-12" aria-labelledby="rubro-{{ $clave }}">
                <h2 id="rubro-{{ $clave }}" class="text-lg font-semibold text-stone-900">{{ App\Enums\RubroTienda::tryFrom($clave)?->etiqueta() ?? 'Otros' }}</h2>
                <ul class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($grupo as $tienda)
                        <li>
                            <a href="{{ route('vitrina.portada', ['tienda' => $tienda['slug']]) }}"
                                class="group flex h-full gap-4 rounded-2xl bg-white p-5 ring-1 ring-stone-200 transition hover:-translate-y-0.5 hover:shadow-elevada hover:ring-stone-300">
                                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-marca-50 text-lg font-bold text-marca-700" aria-hidden="true">{{ mb_strtoupper(mb_substr($tienda['nombre'], 0, 1)) }}</span>
                                <span class="min-w-0">
                                    <span class="block font-semibold text-stone-900 group-hover:text-marca-700">{{ $tienda['nombre'] }}</span>
                                    @if ($tienda['descripcion'])
                                        <span class="mt-1 line-clamp-2 block text-sm text-stone-600">{{ $tienda['descripcion'] }}</span>
                                    @endif
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @empty
            <div class="mt-12"><x-estado-vacio icono="tienda" titulo="Todavía no hay tiendas en este rubro" /></div>
        @endforelse
    </section>
</x-layouts.publico>
