<x-layouts.panel titulo="Cupones">
    <x-encabezado-pagina antetitulo="Ventas" titulo="Cupones"
        descripcion="Descuentos sobre el subtotal de la compra. El cupón se vuelve a validar al confirmar el pedido.">
        @can('create', App\Models\Cupon::class)
            <x-slot:acciones><x-boton :href="route('panel.cupones.create')" icono="mas">Nuevo cupón</x-boton></x-slot:acciones>
        @endcan
    </x-encabezado-pagina>

    <section class="tarjeta mt-8 overflow-hidden">
        @if ($cupones->isEmpty())
            <x-estado-vacio icono="etiqueta" titulo="Aún no tiene cupones" descripcion="Cree uno de bienvenida o de envío gratis para animar la primera compra." />
        @else
            <div class="overflow-x-auto">
                <table class="tabla">
                    <thead class="bg-stone-50/80"><tr><th scope="col">Código</th><th scope="col">Descuento</th><th scope="col">Usos</th><th scope="col">Vigencia</th><th scope="col">Estado</th><th scope="col"><span class="sr-only">Acciones</span></th></tr></thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($cupones as $cupon)
                            <tr>
                                <td class="font-mono font-semibold text-stone-900">{{ $cupon->codigo }}</td>
                                <td>
                                    @switch($cupon->tipo)
                                        @case(App\Enums\TipoCupon::Porcentaje) {{ rtrim(rtrim($cupon->valor, '0'), '.') }} % @break
                                        @case(App\Enums\TipoCupon::MontoFijo) <x-dinero :monto="$cupon->valor" /> @break
                                        @default Envío gratis
                                    @endswitch
                                    @if ($cupon->monto_minimo)<p class="text-xs text-stone-500">desde <x-dinero :monto="$cupon->monto_minimo" /></p>@endif
                                </td>
                                <td class="tabular-nums">{{ $cupon->usos }}{{ $cupon->limite_usos !== null ? ' / '.$cupon->limite_usos : '' }}</td>
                                <td class="text-xs text-stone-600">
                                    @if ($cupon->termina_at)hasta <x-fecha :valor="$cupon->termina_at" formato="j M Y" />@else Sin vencimiento @endif
                                </td>
                                <td>
                                    @if (! $cupon->activo)<x-insignia tono="neutro">Inactivo</x-insignia>
                                    @elseif ($cupon->termina_at?->isPast())<x-insignia tono="neutro">Vencido</x-insignia>
                                    @elseif ($cupon->limite_usos !== null && $cupon->usos >= $cupon->limite_usos)<x-insignia tono="aviso">Agotado</x-insignia>
                                    @else<x-insignia tono="exito">Activo</x-insignia>@endif
                                </td>
                                <td class="text-right">@can('update', $cupon)<x-boton variante="fantasma" chico :href="route('panel.cupones.edit', $cupon)">Editar</x-boton>@endcan</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $cupones->links() }}
        @endif
    </section>
</x-layouts.panel>
