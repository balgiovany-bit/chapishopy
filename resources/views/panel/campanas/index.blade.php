<x-layouts.panel titulo="Campañas">
    <x-encabezado-pagina antetitulo="Ventas" titulo="Campañas por correo"
        descripcion="Promociones para los compradores que aceptaron recibirlas y confirmaron su correo. Cada correo lleva su enlace para darse de baja.">
        @if ($disponible)
            @can('create', App\Models\Campana::class)
                <x-slot:acciones><x-boton :href="route('panel.campanas.create')" icono="mas">Nueva campaña</x-boton></x-slot:acciones>
            @endcan
        @endif
    </x-encabezado-pagina>

    @error('campana')<x-alerta tipo="error" class="mt-6">{{ $message }}</x-alerta>@enderror

    @unless ($disponible)
        <x-alerta tipo="info" titulo="Disponible en los planes de pago" class="mt-6">
            Con un plan de pago puede escribirles a sus compradores. Hoy aceptan promociones {{ $destinatarios }} {{ $destinatarios === 1 ? 'comprador' : 'compradores' }}.
        </x-alerta>
    @else
        <p class="mt-6 text-sm text-stone-600">
            Hoy le puede escribir a <strong class="font-semibold text-stone-900">{{ $destinatarios }} {{ $destinatarios === 1 ? 'comprador' : 'compradores' }}</strong>.
            <a href="{{ route('panel.clientes.index', ['promociones' => 1]) }}" class="font-medium text-marca-700 hover:underline">Ver quiénes</a>
        </p>
    @endunless

    <section class="tarjeta mt-6 overflow-hidden">
        @if ($campanas->isEmpty())
            <x-estado-vacio icono="megafono" titulo="Aún no ha enviado campañas" descripcion="Anuncie una temporada, un producto nuevo o un descuento a quienes ya le compraron." />
        @else
            <div class="overflow-x-auto">
                <table class="tabla">
                    <thead class="bg-stone-50/80"><tr><th scope="col">Asunto</th><th scope="col">Estado</th><th scope="col">Enviados</th><th scope="col">Fecha</th><th scope="col"><span class="sr-only">Acciones</span></th></tr></thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($campanas as $campana)
                            <tr>
                                <td class="font-medium text-stone-900">{{ $campana->asunto }}</td>
                                <td><x-insignia :tono="$campana->estado->tono()">{{ $campana->estado->etiqueta() }}</x-insignia></td>
                                <td class="tabular-nums">{{ $campana->envios_count > 0 ? $campana->enviados_count.' / '.$campana->envios_count : '—' }}</td>
                                <td class="text-xs text-stone-600"><x-fecha :valor="$campana->enviada_at ?? $campana->created_at" formato="j M Y" /></td>
                                <td class="text-right"><x-boton variante="fantasma" chico :href="route('panel.campanas.show', $campana)">Abrir</x-boton></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $campanas->links() }}
        @endif
    </section>
</x-layouts.panel>
