@props(['icono' => 'cubo', 'titulo', 'descripcion' => null])
<div {{ $attributes->merge(['class' => 'flex flex-col items-center px-6 py-14 text-center']) }}>
    <span class="grid size-12 place-items-center rounded-2xl bg-stone-100 text-stone-500 ring-1 ring-stone-200">
        <x-icono :nombre="$icono" clase="size-6" />
    </span>
    <h3 class="mt-4 text-sm font-semibold text-stone-900">{{ $titulo }}</h3>
    @if ($descripcion)
        <p class="mt-1 max-w-sm text-sm text-stone-500">{{ $descripcion }}</p>
    @endif
    @if (! $slot->isEmpty())
        <div class="mt-5">{{ $slot }}</div>
    @endif
</div>
