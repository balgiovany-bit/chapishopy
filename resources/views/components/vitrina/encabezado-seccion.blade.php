@props(['antetitulo' => '', 'titulo' => '', 'subtitulo' => '', 'centro' => false, 'nivel' => 2])
@if ($antetitulo !== '' || $titulo !== '' || $subtitulo !== '')
    <header {{ $attributes->merge(['class' => 'revelar '.($centro ? 'mx-auto max-w-3xl text-center' : 'max-w-3xl')]) }}>
        @if ($antetitulo !== '')
            <p class="antetitulo-seccion text-xs font-semibold tracking-[0.2em] uppercase">{{ $antetitulo }}</p>
        @endif
        @if ($titulo !== '')
            @if ($nivel === 1)
                <h1 class="font-titulos mt-3 text-3xl font-semibold tracking-tight text-balance sm:text-5xl">{{ $titulo }}</h1>
            @else
                <h2 class="font-titulos mt-3 text-3xl font-semibold tracking-tight text-balance sm:text-4xl">{{ $titulo }}</h2>
            @endif
        @endif
        @if ($subtitulo !== '')
            <p class="mt-4 text-base leading-relaxed text-pretty whitespace-pre-line opacity-75 sm:text-lg">{{ $subtitulo }}</p>
        @endif
    </header>
@endif
