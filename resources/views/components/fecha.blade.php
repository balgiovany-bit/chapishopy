@props(['valor', 'formato' => 'j M Y, H:i', 'relativa' => false])
{{-- Se guarda en UTC y se muestra en hora de Guatemala. --}}
@if ($valor)
    @php($local = $valor->copy()->timezone(config('app.zona_horaria_visual')))
    <time datetime="{{ $valor->toIso8601String() }}" title="{{ $local->translatedFormat('l j \d\e F \d\e Y, H:i') }}" {{ $attributes }}>
        {{ $relativa ? $local->diffForHumans() : $local->translatedFormat($formato) }}
    </time>
@else
    <span class="text-stone-400" {{ $attributes }}>—</span>
@endif
