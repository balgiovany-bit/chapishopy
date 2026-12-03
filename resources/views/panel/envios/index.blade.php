<x-layouts.panel titulo="Envíos">
    <x-encabezado-pagina antetitulo="Ventas" titulo="Envíos y retiro"
        descripcion="El costo se busca primero por municipio y, si no hay, por departamento. Donde no haya tarifa, el comprador no podrá pedir envío." />

    <x-ayuda-pantalla :pasos="[
        'Agregue una tarifa por departamento; deje el municipio vacío para que valga en todo el departamento.',
        'Si un municipio cuesta distinto (por ejemplo, la capital), agréguele su propia tarifa.',
        'Opcional: un monto desde el que el envío es gratis.',
        'Si sus clientes pueden recoger, agregue un punto de retiro con dirección y horario.',
    ]" />

    <div class="mt-8 grid gap-8 xl:grid-cols-2">
        {{-- Tarifas --}}
        <section class="space-y-4">
            <h2 class="text-base font-semibold text-stone-900">Tarifas de envío</h2>
            <div class="tarjeta overflow-hidden">
                @if ($tarifas->isEmpty())
                    <x-estado-vacio icono="camion" titulo="Sin tarifas" descripcion="Agregue al menos una para que sus compradores puedan pedir envío." />
                @else
                    <table class="tabla">
                        <thead class="bg-stone-50/80"><tr><th scope="col">Zona</th><th scope="col" class="text-right">Costo</th><th scope="col">Gratis desde</th><th scope="col"><span class="sr-only">Acciones</span></th></tr></thead>
                        <tbody class="divide-y divide-stone-100">
                            @foreach ($tarifas as $tarifa)
                                <tr class="{{ $tarifa->activa ? '' : 'opacity-60' }}">
                                    <td>
                                        <p class="font-medium text-stone-900">{{ $tarifa->municipio?->nombre ?? 'Todo el departamento' }}</p>
                                        <p class="text-xs text-stone-500">{{ $tarifa->departamento->nombre }}@if ($tarifa->dias_estimados !== null) · {{ $tarifa->dias_estimados }} {{ $tarifa->dias_estimados === 1 ? 'día' : 'días' }}@endif @unless ($tarifa->activa) · inactiva @endunless</p>
                                    </td>
                                    <td class="text-right"><x-dinero :monto="$tarifa->costo" class="font-semibold" /></td>
                                    <td>@if ($tarifa->monto_envio_gratis)<x-dinero :monto="$tarifa->monto_envio_gratis" />@else<span class="text-stone-400">—</span>@endif</td>
                                    <td class="text-right">
                                        @can('update', $tarifa)<x-boton variante="fantasma" chico :href="route('panel.tarifas.edit', $tarifa)">Editar</x-boton>@endcan
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>

            @can('create', App\Models\TarifaEnvio::class)
                <form method="POST" action="{{ route('panel.tarifas.store') }}" class="tarjeta space-y-4 p-6" data-envio-unico>
                    @csrf
                    <h3 class="text-sm font-semibold text-stone-900">Nueva tarifa</h3>
                    <x-campos-ubicacion :departamentos="$departamentos" :municipios="$municipios" municipio-opcional prefijo="tarifa" />
                    <div class="grid gap-4 sm:grid-cols-3">
                        <x-campo nombre="costo" etiqueta="Costo (Q)" requerido inputmode="decimal" placeholder="35.00" />
                        <x-campo nombre="dias_estimados" etiqueta="Días" tipo="number" min="0" max="60" />
                        <x-campo nombre="monto_envio_gratis" etiqueta="Gratis desde (Q)" inputmode="decimal" />
                    </div>
                    <input type="hidden" name="activa" value="1">
                    <x-boton icono="mas" data-texto-enviando="Guardando…">Agregar tarifa</x-boton>
                </form>
            @endcan
        </section>

        {{-- Puntos de retiro --}}
        <section class="space-y-4">
            <div>
                <h2 class="text-base font-semibold text-stone-900">Tiendas físicas y puntos de retiro</h2>
                <p class="mt-1 text-sm text-stone-500">Agregue cada local con su punto en el mapa: los compradores pueden recoger ahí sin pagar envío, y todos aparecen en la página «Nuestras ubicaciones» de su tienda.</p>
            </div>
            <div class="tarjeta overflow-hidden">
                @if ($puntos->isEmpty())
                    <x-estado-vacio icono="tienda" titulo="Sin tiendas físicas" descripcion="Si sus clientes pueden recoger en su local, agréguelo: el retiro no cobra envío." />
                @else
                    <ul class="divide-y divide-stone-100">
                        @foreach ($puntos as $punto)
                            <li class="flex items-start justify-between gap-4 px-5 py-4 {{ $punto->activo ? '' : 'opacity-60' }}">
                                <div class="text-sm">
                                    <p class="font-medium text-stone-900">{{ $punto->nombre }} @unless ($punto->activo)<x-insignia tono="neutro" :punto="false">Inactivo</x-insignia>@endunless</p>
                                    <p class="text-stone-600">{{ $punto->direccion }}, {{ $punto->municipio?->nombre }}</p>
                                    @if ($punto->horario)<p class="text-xs text-stone-500">{{ $punto->horario }}</p>@endif
                                </div>
                                @can('update', $punto)<x-boton variante="fantasma" chico :href="route('panel.puntos-retiro.edit', $punto)">Editar</x-boton>@endcan
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            @can('create', App\Models\PuntoRetiro::class)
                <form method="POST" action="{{ route('panel.puntos-retiro.store') }}" class="tarjeta space-y-4 p-6" data-envio-unico>
                    @csrf
                    <h3 class="text-sm font-semibold text-stone-900">Nuevo punto de retiro</h3>
                    <x-campo nombre="nombre" etiqueta="Nombre" requerido maxlength="120" placeholder="Tienda zona 10" />
                    <x-campos-ubicacion :departamentos="$departamentos" :municipios="$municipios" prefijo="punto" />
                    <x-campo nombre="direccion" etiqueta="Dirección" requerido maxlength="255" />
                    <x-campo nombre="horario" etiqueta="Horario" maxlength="160" placeholder="Lunes a viernes de 9:00 a 17:00" />
                    <x-mapa-elegir etiqueta="Dónde está, en el mapa" ayuda="Los compradores lo ven en «Dónde conseguirlo» de los productos que solo están en vitrina." />
                    <input type="hidden" name="activo" value="1">
                    <x-boton icono="mas" data-texto-enviando="Guardando…">Agregar punto</x-boton>
                </form>
            @endcan
        </section>
    </div>
</x-layouts.panel>
