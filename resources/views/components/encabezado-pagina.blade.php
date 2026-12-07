@props(['titulo', 'descripcion' => null, 'antetitulo' => null])
<div {{ $attributes->merge(['class' => 'flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between']) }}>
    <div class="min-w-0">
        @if ($antetitulo)
            <p class="mb-1.5 text-xs font-semibold tracking-wider text-marca-700 uppercase">{{ $antetitulo }}</p>
        @endif
        <h1 class="text-2xl font-bold tracking-tight text-stone-900 sm:text-[28px]">{{ $titulo }}</h1>
        @if ($descripcion)
            <p class="mt-1.5 max-w-2xl text-sm text-stone-600">{{ $descripcion }}</p>
        @endif
    </div>
    @if (isset($acciones))
        <div class="flex shrink-0 flex-wrap items-center gap-2"><x-recorrido-boton />{{ $acciones }}</div>
    @else
        <x-recorrido-boton class="self-start sm:self-auto" />
    @endif
</div>
