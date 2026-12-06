@props(['titulo' => null, 'modulo', 'indexable' => false, 'descripcion' => null, 'sufijo' => null, 'colorTema' => '#17644e', 'fuentes' => ['instrument-sans'], 'icono' => null, 'iconoTactil' => null, 'temaPanel' => null, 'letraPanel' => null])
@php
    // Panel oscuro y letra grande (PreferenciasPanel): solo el panel los pasa, la vitrina nunca.
    $atributosHtml = new Illuminate\View\ComponentAttributeBag(['lang' => 'es', 'class' => 'h-full scroll-smooth'] + array_filter(['data-tema' => $temaPanel, 'data-letra' => $letraPanel]));
@endphp
<!DOCTYPE html>
<html {{ $atributosHtml }}>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $colorTema }}">
    @unless ($indexable)<meta name="robots" content="noindex, nofollow">@endunless
    @if ($descripcion)<meta name="description" content="{{ $descripcion }}">@endif
    <title>{{ $titulo ? $titulo.' · ' : '' }}{{ $sufijo ?? config('app.name') }}</title>
    @if ($icono)
        <link rel="icon" href="{{ $icono }}" type="image/png">
    @else
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
        <link rel="icon" href="{{ asset('favicon-48.png') }}" type="image/png" sizes="48x48">
    @endif
    <link rel="apple-touch-icon" href="{{ $iconoTactil ?? asset('apple-touch-icon.png') }}">
    @if ($fuentes !== [])
        @fonts($fuentes)
    @endif
    @vite(['resources/css/app.css', "resources/js/{$modulo}/{$modulo}.js"])
    {{ $cabeza ?? '' }}
</head>
<body {{ $attributes->merge(['class' => 'min-h-full']) }}>
    <a href="#contenido" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:shadow-elevada">Saltar al contenido</a>
    {{ $slot }}
</body>
</html>
