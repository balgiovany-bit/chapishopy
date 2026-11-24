<x-layouts.panel titulo="Inicio">
    <x-encabezado-pagina :antetitulo="$tienda->nombre" titulo="Hola, {{ explode(' ', auth()->user()->nombre)[0] }}"
        descripcion="Este es el resumen de su tienda. Los módulos de catálogo, pedidos y cobros se habilitan en las próximas etapas." />

    <div class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-estadistica etiqueta="Estado de la tienda" :valor="$tienda->estado->etiqueta()" icono="tienda" detalle="Dirección: {{ $tienda->slug }}" />
        <x-estadistica etiqueta="Plan" :valor="$suscripcion?->plan?->nombre ?? 'Sin plan'" icono="capas" tono="acento"
            :detalle="$suscripcion?->vence_en ? 'Vence el '.$suscripcion->vence_en->timezone(config('app.zona_horaria_visual'))->translatedFormat('j \d\e F') : null" />
        <x-estadistica etiqueta="Usuarios activos" :valor="$usuariosActivos.($suscripcion?->plan?->limite_usuarios ? ' / '.$suscripcion->plan->limite_usuarios : '')" icono="usuarios" tono="neutro" detalle="Incluye al dueño" />
        <x-estadistica etiqueta="Pedidos de hoy" valor="—" icono="documento" tono="neutro" detalle="Disponible con el módulo de pedidos" />
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-[1.4fr_1fr]">
        <section class="tarjeta overflow-hidden">
            <div class="border-b border-stone-100 px-6 py-5">
                <h2 class="text-base font-semibold text-stone-900">Ponga su tienda en marcha</h2>
                <p class="mt-1 text-sm text-stone-500">Los pasos para empezar a vender.</p>
            </div>
            <ol class="divide-y divide-stone-100">
                @php
                    $pasos = [
                        ['Proteja su cuenta con verificación en dos pasos', auth()->user()->tieneDosFactoresActivos(), auth()->user()->esDueno() ? route('panel.dos-factores.edit') : null],
                        ['Complete los datos de contacto de la tienda', filled($tienda->telefono) && filled($tienda->correo_contacto), auth()->user()->esDueno() ? route('panel.tienda.edit') : null],
                        ['Invite a su equipo', $usuariosActivos > 1, auth()->user()->esDueno() ? route('panel.usuarios.create') : null],
                        ['Cargue sus productos y variantes', false, null],
                        ['Configure envíos y cobros', false, null],
                    ];
                @endphp
                @foreach ($pasos as [$texto, $hecho, $enlace])
                    <li class="flex items-center gap-4 px-6 py-4">
                        @if ($hecho)
                            <span class="grid size-7 shrink-0 place-items-center rounded-full bg-marca-600 text-white"><x-icono nombre="check" clase="size-4" /></span>
                        @else
                            <span class="size-7 shrink-0 rounded-full border-2 border-dashed border-stone-300"></span>
                        @endif
                        <span class="flex-1 text-sm {{ $hecho ? 'text-stone-400 line-through' : 'font-medium text-stone-800' }}">{{ $texto }}</span>
                        @if (! $hecho && $enlace)
                            <a href="{{ $enlace }}" class="inline-flex items-center gap-1 text-sm font-semibold text-marca-700 hover:text-marca-800">Ir <x-icono nombre="flecha-derecha" clase="size-4" /></a>
                        @elseif (! $hecho)
                            <x-insignia tono="neutro" :punto="false">Pronto</x-insignia>
                        @endif
                    </li>
                @endforeach
            </ol>
        </section>

        <section class="relative overflow-hidden rounded-2xl bg-marca-900 p-6 text-white">
            <div class="tejido absolute inset-0" aria-hidden="true"></div>
            <div class="relative">
                <x-icono nombre="mundo" clase="size-8 text-acento-300" />
                <h2 class="mt-4 text-lg font-semibold">Su vitrina pública</h2>
                <p class="mt-2 text-sm leading-relaxed text-marca-100/80">Sus clientes comprarán en la dirección de su tienda. La vitrina se activa cuando cargue su catálogo.</p>
                <p class="mt-5 rounded-lg bg-white/10 px-4 py-3 font-mono text-sm text-acento-100 ring-1 ring-white/15">{{ $tienda->slug }}</p>
            </div>
        </section>
    </div>
</x-layouts.panel>
