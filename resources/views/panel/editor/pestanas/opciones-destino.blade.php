{{-- Destinos del menú agrupados (Su tienda, Categorías, Páginas, Otro), todos de la tienda del contexto. --}}
@foreach ($ajustesTienda['destinos'] as $grupo => $opciones)
    @if ($opciones !== [])
        <optgroup label="{{ $grupo }}">
            @foreach ($opciones as $valor => $nombre)
                <option value="{{ $valor }}" @selected($elegido === $valor)>{{ $nombre }}</option>
            @endforeach
        </optgroup>
    @endif
@endforeach
