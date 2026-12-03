@if ($b->texto('antetitulo') !== '')
    <p class="antetitulo-seccion text-xs font-semibold tracking-[0.2em] uppercase">{{ $b->texto('antetitulo') }}</p>
@endif
@if ($b->texto('titulo') !== '')
    <h2 class="font-titulos mt-3 text-3xl font-bold tracking-tight text-balance sm:text-5xl">{{ $b->texto('titulo') }}</h2>
@endif
@if ($b->texto('texto') !== '')
    <p @class(['mt-5 text-base leading-relaxed text-pretty whitespace-pre-line opacity-85 sm:text-lg', 'mx-auto max-w-2xl' => $centro, 'max-w-xl' => ! $centro])>{{ $b->texto('texto') }}</p>
@endif
