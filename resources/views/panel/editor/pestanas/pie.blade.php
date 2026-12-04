{{-- Pestaña Pie del editor: color del pie, marca de la plataforma, redes, WhatsApp y ubicaciones. --}}
@use('App\Servicios\Vitrina\PersonalizacionVitrina', 'P')
@php
    $a = $ajustesTienda['apariencia'];
    $p = $ajustesTienda['personalizacion'];
    $avisoPlan = ['funciones' => $ajustesTienda['funciones'], 'plan' => $ajustesTienda['plan']];
@endphp
<div class="space-y-7 p-4">
    <fieldset>
        <legend class="text-sm font-semibold text-stone-900">Color del pie de página</legend>
        <div class="mt-3 grid grid-cols-3 gap-2">
            @foreach (P::OPCIONES['pie'] as $valor => $etiqueta)
                <label class="group cursor-pointer">
                    <input type="radio" name="apariencia[vitrina][pie]" value="{{ $valor }}" class="peer sr-only" @checked($p->pie === $valor)>
                    <span class="{{ $claseOpcion }} h-full flex-col justify-center gap-1.5 text-center text-xs">
                        <span class="size-5 shrink-0 rounded {{ match ($valor) { 'oscuro' => 'bg-stone-900', 'tenue' => 'bg-marca-100 ring-1 ring-marca-200', default => 'bg-white ring-1 ring-stone-300' } }}" aria-hidden="true"></span>
                        {{ $etiqueta }}
                    </span>
                </label>
            @endforeach
        </div>
    </fieldset>

    <div>
        <label class="flex items-start gap-3 text-sm text-stone-700">
            <input type="hidden" name="apariencia[mostrar_marca_plataforma]" value="0">
            <input type="checkbox" name="apariencia[mostrar_marca_plataforma]" value="1" class="mt-0.5 size-4 rounded accent-marca-700" @checked($a->mostrar_marca_plataforma)>
            <span><span class="font-medium text-stone-900">Mostrar «Tienda creada con {{ config('app.name') }}»</span><span class="block text-xs text-stone-500">Un enlace discreto al pie de su tienda.</span></span>
        </label>
        @include('panel.apariencia.aviso-plan', ['funcion' => App\Enums\FuncionPlan::QuitarMarca] + $avisoPlan)
    </div>

    <section>
        <h3 class="text-sm font-semibold text-stone-900">Redes sociales</h3>
        <p class="mt-0.5 text-xs text-stone-500">Pegue el enlace completo de cada perfil (empieza con https://). Aparecen en el pie de página.</p>
        @include('panel.apariencia.aviso-plan', ['funcion' => App\Enums\FuncionPlan::RedesYWhatsApp] + $avisoPlan)
        <div class="mt-3 space-y-3">
            @foreach (P::REDES as $red => [$nombreRed, $sitios])
                <x-campo :nombre="'apariencia[vitrina][redes]['.$red.']'" :id="'editor-red-'.$red" :etiqueta="$nombreRed" :valor="$p->redes[$red] ?? null"
                    tipo="url" :maxlength="P::LARGOS['red']" :placeholder="'https://'.$sitios[0].'/su-tienda'" />
            @endforeach
        </div>
    </section>

    <label class="flex items-start gap-3 text-sm text-stone-700">
        <input type="hidden" name="apariencia[vitrina][whatsapp_flotante]" value="0">
        <input type="checkbox" name="apariencia[vitrina][whatsapp_flotante]" value="1" class="mt-0.5 size-4 rounded accent-marca-700" @checked($p->whatsappFlotante)>
        <span>
            <span class="font-medium text-stone-900">Botón flotante «Escríbanos» por WhatsApp</span>
            @if ($ajustesTienda['tieneWhatsApp'])
                <span class="block text-xs text-stone-500">Abre un chat con el teléfono de su tienda, {{ $tienda->telefono }}.</span>
            @else
                <span class="block text-xs text-acento-700">Para que aparezca, registre un teléfono de Guatemala en <a href="{{ route('panel.tienda.edit') }}" class="font-medium underline">Datos de la tienda</a>.</span>
            @endif
        </span>
    </label>

    <label class="flex items-start gap-3 text-sm text-stone-700">
        <input type="hidden" name="apariencia[vitrina][redes_flotantes]" value="0">
        <input type="checkbox" name="apariencia[vitrina][redes_flotantes]" value="1" class="mt-0.5 size-4 rounded accent-marca-700" @checked($p->redesFlotantes)>
        <span>
            <span class="font-medium text-stone-900">Botón flotante «Síganos» con sus redes</span>
            <span class="block text-xs text-stone-500">Abajo a la izquierda; al tocarlo muestra los perfiles que registró arriba. Sin redes registradas no aparece.</span>
        </span>
    </label>

    <label class="flex items-start gap-3 text-sm text-stone-700">
        <input type="hidden" name="apariencia[vitrina][mostrar_ubicaciones]" value="0">
        <input type="checkbox" name="apariencia[vitrina][mostrar_ubicaciones]" value="1" class="mt-0.5 size-4 rounded accent-marca-700" @checked($p->mostrarUbicaciones)>
        <span>
            <span class="font-medium text-stone-900">Página «Nuestras ubicaciones»</span>
            <span class="block text-xs text-stone-500">
                Un mapa con su ubicación de <a href="{{ route('panel.tienda.edit') }}" class="font-medium underline">Datos de la tienda</a>
                y sus tiendas físicas de <a href="{{ route('panel.envios.index') }}" class="font-medium underline">Puntos de retiro</a>. Desmárquelo si vende solo en línea.
            </span>
        </span>
    </label>
</div>
