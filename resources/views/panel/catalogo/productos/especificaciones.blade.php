{{-- Datos del producto según el tipo de tienda. $campos: CampoProducto; $valores: [campo_id => valor]. --}}
@if ($campos->isNotEmpty())
    <fieldset class="space-y-4 rounded-xl bg-stone-50 p-4 ring-1 ring-stone-200">
        <legend class="sr-only">Especificaciones</legend>
        <div class="flex items-baseline justify-between gap-3">
            <p class="text-sm font-semibold text-stone-900">Especificaciones</p>
            @can('viewAny', App\Models\CampoProducto::class)
                <a href="{{ route('panel.campos.index') }}" class="text-xs font-semibold text-marca-700 hover:underline">Cambiar estos datos</a>
            @endcan
        </div>
        <p class="-mt-2 text-xs text-stone-500">El comprador las ve en la página del producto. Deje vacío lo que no aplique.</p>
        <div class="grid gap-4 sm:grid-cols-2">
            @foreach ($campos as $campo)
                @php
                    $nombre = "especificaciones[{$campo->id}]";
                    $clave = "especificaciones.{$campo->id}";
                    $id = "especificacion-{$campo->id}";
                    $actual = old($clave, $valores[$campo->id] ?? null);
                    $error = $errors->first($clave);
                @endphp
                <div>
                    <label for="{{ $id }}" class="etiqueta">
                        {{ $campo->nombre }}@if ($campo->unidad) <span class="font-normal text-stone-400">({{ $campo->unidad }})</span>@endif
                        @if ($campo->obligatorio)<span class="text-red-600">*</span>@else<span class="font-normal text-stone-400">(opcional)</span>@endif
                    </label>
                    @if ($campo->tipo === 'lista' || $campo->tipo === 'si_no')
                        <select id="{{ $id }}" name="{{ $nombre }}" @class(['entrada', 'entrada-error' => $error]) @required($campo->obligatorio)>
                            <option value="">— Elija —</option>
                            @foreach ($campo->tipo === 'si_no' ? ['1' => 'Sí', '0' => 'No'] : array_combine($campo->opciones ?? [], $campo->opciones ?? []) as $valor => $texto)
                                <option value="{{ $valor }}" @selected((string) $actual === (string) $valor)>{{ $texto }}</option>
                            @endforeach
                        </select>
                    @else
                        <input id="{{ $id }}" name="{{ $nombre }}" value="{{ $actual }}" maxlength="255"
                            @if ($campo->tipo === 'numero') inputmode="decimal" @endif
                            @if ($campo->ayuda) placeholder="{{ $campo->ayuda }}" @endif
                            @class(['entrada', 'entrada-error' => $error]) @required($campo->obligatorio)>
                    @endif
                    @if ($error)
                        <p class="error-campo">{{ $error }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    </fieldset>
@endif
