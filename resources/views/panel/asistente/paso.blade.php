{{--
    Asistente de inicio: una tarea por pantalla, con el avance arriba y la
    lista de pasos al lado. Cada paso es un parcial en panel/asistente/pasos.
--}}
@php
    $pasos = App\Servicios\Panel\ServicioAsistenteInicio::PASOS;
    $total = count($pasos);
    $claves = array_keys($pasos);
    $anterior = $claves[$numero - 2] ?? null;
@endphp
<x-layouts.base :titulo="'Recorrido de inicio · '.$pasos[$paso]['titulo']" modulo="panel" class="bg-stone-50 text-stone-900">
    <header class="border-b border-stone-200 bg-white">
        <div class="mx-auto flex max-w-6xl items-center gap-4 px-5 py-3">
            <x-marca />
            <p class="hidden truncate text-sm text-stone-500 sm:block">Recorrido de inicio · {{ $tienda->nombre }}</p>
            <div class="ml-auto flex items-center gap-2">
                <form method="POST" action="{{ route('panel.asistente.omitir') }}">
                    @csrf
                    <button type="submit" class="rounded-lg px-3 py-2 text-sm font-medium text-stone-600 hover:bg-stone-100">Hacerlo después</button>
                </form>
                <a href="{{ route('panel.inicio') }}" class="boton boton-secundario boton-chico">Ir al panel</a>
            </div>
        </div>
        <div class="mx-auto max-w-6xl px-5 pb-3">
            <div class="flex items-center justify-between text-xs font-medium text-stone-500">
                <span>Paso {{ $numero }} de {{ $total }}</span>
                <span>{{ collect($hechos)->filter()->count() }} de {{ $total }} listos</span>
            </div>
            <progress max="{{ $total }}" value="{{ $numero }}" aria-label="Avance del recorrido"
                class="mt-1.5 block h-2 w-full appearance-none overflow-hidden rounded-full bg-stone-100 [&::-moz-progress-bar]:bg-marca-600 [&::-webkit-progress-bar]:bg-stone-100 [&::-webkit-progress-value]:rounded-full [&::-webkit-progress-value]:bg-marca-600"></progress>
        </div>
    </header>

    <div class="mx-auto grid max-w-6xl gap-8 px-5 py-8 lg:grid-cols-[15rem_1fr]">
        <nav aria-label="Pasos del recorrido" class="hidden lg:block">
            <ol class="space-y-1">
                @foreach ($pasos as $clave => $info)
                    <li>
                        <a href="{{ route('panel.asistente.mostrar', $clave) }}" @if ($clave === $paso) aria-current="step" @endif
                            @class(['flex items-center gap-3 rounded-lg px-3 py-2 text-sm', 'bg-white font-semibold text-stone-900 shadow-suave ring-1 ring-stone-200' => $clave === $paso, 'text-stone-600 hover:bg-white' => $clave !== $paso])>
                            @if ($hechos[$clave] && $clave !== 'bienvenida')
                                <span class="grid size-6 shrink-0 place-items-center rounded-full bg-marca-600 text-white"><x-icono nombre="check" clase="size-3.5" /></span>
                            @else
                                <span @class(['grid size-6 shrink-0 place-items-center rounded-full text-xs font-bold', 'border-2 border-marca-600 text-marca-700' => $clave === $paso, 'bg-stone-200 text-stone-500' => $clave !== $paso])>{{ $loop->iteration }}</span>
                            @endif
                            <span class="min-w-0">
                                <span class="block truncate">{{ $info['titulo'] }}</span>
                                <span class="block truncate text-xs font-normal text-stone-400">{{ $info['resumen'] }}</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ol>
        </nav>

        <main id="contenido" class="min-w-0">
            <x-alertas-sesion class="mb-6" />
            <section class="rounded-2xl bg-white p-6 shadow-suave ring-1 ring-stone-200 sm:p-8">
                @include('panel.asistente.pasos.'.$paso)
            </section>

            <div class="mt-6 flex flex-wrap items-center justify-between gap-3 text-sm">
                @if ($anterior)
                    <a href="{{ route('panel.asistente.mostrar', $anterior) }}" class="font-medium text-stone-600 hover:text-stone-900">← Anterior: {{ $pasos[$anterior]['titulo'] }}</a>
                @else
                    <span></span>
                @endif
                @if ($siguiente && $paso !== 'bienvenida')
                    <a href="{{ route('panel.asistente.mostrar', $siguiente) }}" class="font-medium text-stone-500 hover:text-stone-800">
                        {{ $hechos[$paso] ? 'Siguiente' : 'Saltar por ahora' }}: {{ $pasos[$siguiente]['titulo'] }} →
                    </a>
                @endif
            </div>
        </main>
    </div>
</x-layouts.base>
