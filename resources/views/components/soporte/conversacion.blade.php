@props(['mensajes', 'perspectiva'])
{{--
    Conversación de una solicitud. $perspectiva es quien mira: plataforma,
    comercio o comprador. Los mensajes llegan ya filtrados (sin notas internas
    para la tienda y el comprador). Todo el texto va escapado; los saltos de
    línea los respeta el CSS.
--}}
<ol {{ $attributes->merge(['class' => 'space-y-4']) }}>
    @foreach ($mensajes as $mensaje)
        @php($propio = $mensaje->autor_tipo === $perspectiva)
        <li class="flex {{ $propio ? 'justify-end' : 'justify-start' }}">
            <div class="max-w-[85%] rounded-2xl px-4 py-3 text-sm ring-1
                {{ $mensaje->interno ? 'bg-acento-50 ring-acento-200' : ($propio ? 'bg-stone-50 ring-stone-200' : 'bg-white ring-stone-200') }}">
                <p class="flex flex-wrap items-center gap-x-2 text-xs text-stone-500">
                    <span class="font-semibold text-stone-800">{{ $mensaje->autor_nombre }}</span>
                    <span>{{ ['plataforma' => 'Equipo de '.config('app.name'), 'comercio' => 'Tienda', 'comprador' => 'Comprador'][$mensaje->autor_tipo] ?? '' }}</span>
                    <span>·</span>
                    <x-fecha :valor="$mensaje->created_at" formato="j M Y, H:i" />
                    @if ($mensaje->interno)<span class="font-semibold text-acento-800">· Nota interna</span>@endif
                </p>
                <p class="mt-1.5 leading-relaxed whitespace-pre-line text-stone-800">{{ $mensaje->cuerpo }}</p>
            </div>
        </li>
    @endforeach
</ol>
