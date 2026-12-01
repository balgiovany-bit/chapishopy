@php
    $frases = array_values(array_filter(array_column($b->lista('textos'), 'texto'), fn ($t) => $t !== ''));
    $grande = $b->a('tamano') === 'grande';
@endphp
@if ($frases !== [])
    <x-vitrina.seccion :bloque="$b" :espacio="false" @class(['cinta overflow-hidden', 'py-4' => ! $grande, 'py-7' => $grande]) data-velocidad="{{ $b->a('velocidad') }}">
        {{-- El contenido va dos veces para que el movimiento no tenga corte; la copia no la leen los lectores de pantalla. --}}
        <div class="cinta-pista">
            @foreach ([false, true] as $copia)
                <ul class="flex shrink-0 items-center" @if ($copia) aria-hidden="true" @endif>
                    @for ($vuelta = 0; $vuelta < 3; $vuelta++)
                        @foreach ($frases as $frase)
                            <li @class(['flex items-center gap-8 pr-8 font-semibold whitespace-nowrap uppercase', 'text-sm tracking-[0.18em]' => ! $grande, 'font-titulos text-3xl tracking-tight normal-case sm:text-5xl' => $grande])>
                                {{ $frase }}
                                <x-icono nombre="destellos" @class(['shrink-0 opacity-60', 'size-4' => ! $grande, 'size-7' => $grande]) />
                            </li>
                        @endforeach
                    @endfor
                </ul>
            @endforeach
        </div>
    </x-vitrina.seccion>
@endif
