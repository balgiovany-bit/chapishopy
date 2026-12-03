<x-layouts.plataforma titulo="Gastos de la plataforma">
    <x-encabezado-pagina antetitulo="Finanzas" titulo="Gastos de la plataforma"
        descripcion="Lo que paga la plataforma para funcionar. Los gastos que se repiten suman hoy {{ App\Servicios\Dinero::formatear($recurrentes) }} al mes." />

    @include('plataforma.finanzas._navegacion')

    <div class="mt-8 grid gap-6 lg:grid-cols-[1fr_24rem] lg:items-start">
        <section class="tarjeta overflow-hidden">
            @forelse ($gastos as $gasto)
                @php $terminado = $gasto->vigente_hasta?->isPast(); @endphp
                <article @class(['flex flex-wrap items-start justify-between gap-3 border-b border-stone-100 px-6 py-4 last:border-b-0', 'opacity-60' => $terminado])>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-stone-900">{{ $gasto->concepto }}</p>
                        <p class="mt-0.5 text-xs text-stone-500">
                            {{ $gasto->categoria->etiqueta() }}
                            @if ($gasto->proveedor) · {{ $gasto->proveedor }} @endif
                            · desde {{ $gasto->vigente_desde->translatedFormat('j M Y') }}
                            @if ($gasto->vigente_hasta) hasta {{ $gasto->vigente_hasta->translatedFormat('j M Y') }} @endif
                        </p>
                        @if ($gasto->notas)<p class="mt-1 text-xs text-stone-600">{{ $gasto->notas }}</p>@endif
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="text-right">
                            <p class="text-sm font-semibold text-stone-900">
                                <x-dinero :monto="$gasto->monto" :moneda="$gasto->enDolares() ? 'US$' : 'Q'" /> <span class="text-xs font-normal text-stone-500">{{ $gasto->periodicidad->corta() }}</span>
                            </p>
                            @if ($gasto->enDolares())
                                <p class="text-xs text-stone-500">≈ <x-dinero :monto="App\Servicios\Dinero::redondear($gasto->montoEnQuetzales())" /> a {{ rtrim(rtrim((string) $gasto->tipo_cambio, '0'), '.') }}</p>
                            @endif
                        </div>
                        <a href="{{ route('plataforma.finanzas.gastos.edit', $gasto) }}" class="boton-fantasma rounded-lg p-2" aria-label="Editar {{ $gasto->concepto }}"><x-icono nombre="pincel" clase="size-4" /></a>
                        <form method="POST" action="{{ route('plataforma.finanzas.gastos.destroy', $gasto) }}" data-confirmar="¿Retirar «{{ $gasto->concepto }}»? Deja de contar en todos los meses.">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="boton-fantasma rounded-lg p-2 hover:text-red-700" aria-label="Retirar {{ $gasto->concepto }}"><x-icono nombre="basura" clase="size-4" /></button>
                        </form>
                    </div>
                </article>
            @empty
                <x-estado-vacio icono="documento" titulo="Aún no hay gastos registrados" descripcion="Servidor, dominio, envío de correo, certificador FEL… todo lo que la plataforma paga." />
            @endforelse
            @if ($gastos->hasPages())
                <div class="border-t border-stone-100 px-6 py-3">{{ $gastos->links() }}</div>
            @endif
        </section>

        <form method="POST" action="{{ route('plataforma.finanzas.gastos.store') }}" class="tarjeta space-y-5 p-6" data-envio-unico>
            @csrf
            <h2 class="text-sm font-semibold text-stone-900">Registrar un gasto</h2>
            @include('plataforma.finanzas._formulario-gasto', ['gasto' => null])
            <x-boton class="w-full" data-texto-enviando="Registrando…">Registrar gasto</x-boton>
        </form>
    </div>
</x-layouts.plataforma>
