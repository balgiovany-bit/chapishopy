{{-- Página de error común. Nunca muestra el mensaje interno de la excepción. --}}
<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $titulo }} · {{ config('app.name') }}</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css'])
    @endif
</head>
<body class="grid min-h-full place-items-center bg-stone-50 px-6 py-16">
    <main class="w-full max-w-md text-center">
        <a href="{{ url('/') }}" class="inline-block"><x-marca /></a>
        <p class="mt-12 font-mono text-sm font-semibold text-marca-700">{{ $codigo }}</p>
        <h1 class="mt-3 text-3xl font-bold tracking-tight text-stone-900">{{ $titulo }}</h1>
        <p class="mt-4 text-base leading-relaxed text-stone-600">{{ $mensaje }}</p>
        <div class="mt-10 flex flex-col justify-center gap-3 sm:flex-row">
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/') }}" class="boton boton-secundario">Volver</a>
            <a href="{{ url('/') }}" class="boton boton-primario">Ir al inicio</a>
        </div>
    </main>
</body>
</html>
