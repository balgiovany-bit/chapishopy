@props(['titulo', 'area' => 'panel', 'subtitulo' => null])
@php
    $esPlataforma = $area === 'plataforma';
@endphp
<x-layouts.base :titulo="$titulo" modulo="autenticacion" class="bg-white">
    <div class="flex min-h-screen">
        {{-- Panel de marca --}}
        <aside class="relative hidden w-[44%] max-w-160 overflow-hidden lg:flex lg:flex-col {{ $esPlataforma ? 'bg-stone-950' : 'bg-marca-900' }}">
            <div class="tejido absolute inset-0" aria-hidden="true"></div>
            <div class="absolute -top-40 -right-32 size-120 rounded-full {{ $esPlataforma ? 'bg-acento-500/10' : 'bg-marca-500/30' }} blur-3xl" aria-hidden="true"></div>
            <div class="absolute -bottom-48 -left-24 size-105 rounded-full {{ $esPlataforma ? 'bg-marca-600/20' : 'bg-acento-400/20' }} blur-3xl" aria-hidden="true"></div>

            <div class="relative flex flex-1 flex-col justify-between p-12 xl:p-16">
                <a href="{{ route('inicio') }}" class="self-start">
                    <x-marca claro grande>
                        <x-slot:subtitulo>{{ $esPlataforma ? 'Plataforma' : 'Panel del comercio' }}</x-slot:subtitulo>
                    </x-marca>
                </a>

                {{-- El logo completo, en grande, sobre una placa blanca: el fondo es oscuro. --}}
                <div class="my-10 self-start rounded-4xl bg-white/95 p-5 shadow-2xl ring-1 ring-white/40">
                    <img src="{{ asset('img/marca/chapishopy.webp') }}" alt="" width="720" height="718" class="h-40 w-auto xl:h-48" decoding="async">
                </div>

                <div class="max-w-md">
                    @if ($esPlataforma)
                        <p class="text-sm font-semibold tracking-wider text-acento-300 uppercase">Acceso restringido</p>
                        <h2 class="mt-4 text-4xl leading-tight font-bold tracking-tight text-white">Administración de la plataforma</h2>
                        <p class="mt-5 text-base leading-relaxed text-stone-400">Cada acceso a una tienda queda registrado con su motivo, caduca a los 30 minutos y se ve en pantalla mientras dura.</p>
                    @else
                        <p class="text-sm font-semibold tracking-wider text-acento-300 uppercase">Hecho para Guatemala</p>
                        <h2 class="mt-4 text-4xl leading-tight font-bold tracking-tight text-white">Su tienda en línea, con inventario que no miente.</h2>
                        <p class="mt-5 text-base leading-relaxed text-marca-100/80">Catálogo con variantes, cobros en quetzales y factura electrónica FEL, en un solo panel.</p>

                        <ul class="mt-10 space-y-3 rounded-2xl bg-white/5 p-6 text-sm text-marca-50 ring-1 ring-white/10 backdrop-blur-sm">
                            @foreach ([
                                'El stock se descuenta solo, aunque entren dos pedidos a la vez.',
                                'Precios con IVA incluido y desglose correcto en cada factura.',
                                'Sus datos aislados de los de cualquier otro comercio.',
                            ] as $punto)
                                <li class="flex gap-3">
                                    <x-icono nombre="check" clase="mt-0.5 size-4 shrink-0 text-acento-300" />
                                    <span>{{ $punto }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <p class="text-xs {{ $esPlataforma ? 'text-stone-500' : 'text-marca-200/70' }}">© {{ now()->year }} {{ config('app.name') }} · {{ config('plataforma.lema') }}</p>
            </div>
            <div class="franja-tejida relative h-2 shrink-0" aria-hidden="true"></div>
        </aside>

        {{-- Formulario --}}
        <main id="contenido" class="flex flex-1 flex-col">
            <div class="flex flex-col items-center px-6 pt-8 lg:hidden">
                <a href="{{ route('inicio') }}" aria-label="{{ config('app.name') }}, inicio">
                    <img src="{{ asset('img/marca/chapishopy.webp') }}" alt="{{ config('app.name') }}" width="720" height="718" class="h-28 w-auto" decoding="async">
                </a>
            </div>
            <div class="flex flex-1 items-center justify-center px-6 py-10 sm:px-10">
                <div class="w-full max-w-100 animate-aparecer">
                    <h1 class="text-2xl font-bold tracking-tight text-stone-900">{{ $titulo }}</h1>
                    @if ($subtitulo)
                        <p class="mt-2 text-sm text-stone-600">{{ $subtitulo }}</p>
                    @endif

                    <x-alertas-sesion class="mt-6" />

                    <div class="mt-8">{{ $slot }}</div>
                </div>
            </div>
        </main>
    </div>
</x-layouts.base>
