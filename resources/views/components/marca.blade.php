@props(['claro' => false, 'compacta' => false])
{{-- Logotipo: bolsa de compras con el pliegue en forma de "U" de Universal. --}}
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <span class="grid size-9 shrink-0 place-items-center rounded-xl {{ $claro ? 'bg-white/10 ring-1 ring-white/20' : 'bg-marca-700 shadow-suave' }}">
        <svg viewBox="0 0 32 32" class="size-5.5" fill="none" aria-hidden="true">
            <path d="M7 11h18l-1.4 14.2A2 2 0 0 1 21.6 27H10.4a2 2 0 0 1-2-1.8L7 11Z" fill="{{ $claro ? '#ffffff' : '#ffffff' }}" fill-opacity="{{ $claro ? '0.95' : '1' }}" />
            <path d="M12 14v2.5a4 4 0 0 0 8 0V14" stroke="#17644e" stroke-width="2.2" stroke-linecap="round" />
            <path d="M12 11V9.5a4 4 0 0 1 8 0V11" stroke="#fbb324" stroke-width="2.2" stroke-linecap="round" />
        </svg>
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
