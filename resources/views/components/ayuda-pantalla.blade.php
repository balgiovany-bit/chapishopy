@props(['pasos' => []])
{{-- Ayuda corta y plegable para pantallas con muchas opciones: qué hacer, en orden. Texto fijo, escapado. --}}
<details {{ $attributes->merge(['class' => 'group mt-6 rounded-xl bg-sky-50 px-4 py-3 text-sm text-sky-950 ring-1 ring-sky-200']) }}>
    <summary class="flex cursor-pointer list-none items-center gap-2 font-semibold">
        <x-icono nombre="info" clase="size-4.5 text-sky-600" />
        ¿Qué hago aquí?
        <span class="ml-auto text-xs font-normal text-sky-700 group-open:hidden">Ver</span>
        <span class="ml-auto hidden text-xs font-normal text-sky-700 group-open:inline">Cerrar</span>
    </summary>
    <ol class="mt-3 list-decimal space-y-1.5 pl-5">
        @foreach ($pasos as $paso)
            <li>{{ $paso }}</li>
        @endforeach
    </ol>
    {{ $slot }}
</details>
