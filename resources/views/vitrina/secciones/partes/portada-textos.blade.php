{{-- Logo, textos y botones de la portada; los comparten todos sus estilos. $titulo: clases del tamaño del título. --}}
<div @class(['revelar', ($ancho ?? false) ? 'max-w-5xl' : 'max-w-2xl', 'mx-auto' => $centro])>
    @if ($b->a('mostrar_logo') && $tema->logo)
        {{-- Placa clara: el logo se ve igual sobre una foto o sobre cualquier color. --}}
        <span data-logo-portada @class(['mb-6 inline-flex rounded-caja bg-white/95 p-3 shadow-elevada ring-1 ring-black/5 sm:p-4', 'mx-auto' => $centro])>
            <img src="{{ $almacen->url($tema->logo, 800) }}" alt="{{ $tiendaPublica->nombre }}" class="h-20 max-w-64 w-auto sm:h-28 sm:max-w-80 {{ $tema->personalizacion->clasePresentacionLogo() }}" decoding="async">
        </span>
    @endif
    @if ($b->texto('antetitulo') !== '')
        <p class="inline-flex items-center rounded-full bg-white/10 px-3.5 py-1.5 text-[11px] font-semibold tracking-[0.2em] uppercase ring-1 ring-current/20 backdrop-blur">{{ $b->texto('antetitulo') }}</p>
    @endif
    @if ($primero)
        <h1 class="font-titulos mt-5 font-semibold tracking-tight text-balance {{ $titulo }}">{{ $b->texto('titulo') ?: $tiendaPublica->nombre }}</h1>
    @else
        <h2 class="font-titulos mt-5 font-semibold tracking-tight text-balance {{ $titulo }}">{{ $b->texto('titulo') ?: $tiendaPublica->nombre }}</h2>
    @endif
    @if ($b->texto('subtitulo') !== '')
        <p @class(['mt-4 max-w-xl text-base leading-relaxed text-pretty whitespace-pre-line opacity-85 sm:text-lg', 'mx-auto' => $centro])>{{ $b->texto('subtitulo') }}</p>
    @endif
    <div @class(['mt-6 flex flex-wrap gap-3', 'justify-center' => $centro])>
        <x-vitrina.boton-seccion :enlace="$b->texto('boton_enlace')" :texto="$b->texto('boton_texto')" :enlaces="$enlaces" class="px-6 py-3 text-base" />
        <x-vitrina.boton-seccion :enlace="$b->texto('boton2_enlace')" :texto="$b->texto('boton2_texto')" :enlaces="$enlaces" variante="contorno" class="px-6 py-3 text-base" />
    </div>
</div>
