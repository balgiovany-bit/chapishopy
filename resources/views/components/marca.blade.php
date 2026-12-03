@props(['claro' => false, 'compacta' => false])
{{-- Logotipo: el quetzal de Chapishopy, siempre sobre blanco para que no se pierda en fondos oscuros. --}}
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-white {{ $claro ? 'ring-1 ring-white/30' : 'ring-1 ring-stone-200 shadow-suave' }}">
        <img src="{{ asset('img/marca/quetzal.webp') }}" alt="" width="28" height="28" class="size-7" decoding="async">
    </span>
    @unless ($compacta)
        <span class="leading-none">
            <span class="block text-[15px] font-bold tracking-tight {{ $claro ? 'text-white' : 'text-stone-900' }}">{{ config('app.name') }}</span>
            @if (isset($subtitulo))
                <span class="mt-1 block text-[11px] font-medium tracking-wide uppercase {{ $claro ? 'text-marca-200' : 'text-stone-500' }}">{{ $subtitulo }}</span>
            @else
                {{-- Sin subtítulo propio, el lema; en pantallas angostas no cabe junto a los botones. --}}
                <span class="mt-1 hidden text-[10px] font-medium tracking-wide uppercase sm:block {{ $claro ? 'text-marca-200' : 'text-stone-500' }}">{{ config('plataforma.lema') }}</span>
            @endif
        </span>
    @endunless
</span>
