{{-- Campos de una dirección guardada. $direccion es null al agregar una nueva. --}}
<div class="grid gap-4 sm:grid-cols-2">
    <x-campo nombre="nombre_contacto" etiqueta="Quién recibe" requerido maxlength="120" autocomplete="name"
        :id="$prefijo.'-contacto'" :valor="$direccion?->nombre_contacto ?? $cliente->nombre" />
    <x-campo nombre="telefono" etiqueta="Teléfono de quien recibe" tipo="tel" requerido inputmode="tel" autocomplete="tel" placeholder="5555 1234"
        :id="$prefijo.'-telefono'" :valor="$direccion?->telefono ?? $cliente->telefono" />
</div>
<x-campos-ubicacion :departamentos="$departamentos" :municipios="$municipios" :prefijo="$prefijo"
    :departamento-id="$direccion?->departamento_id" :municipio-id="$direccion?->municipio_id" />
<x-campo nombre="direccion" etiqueta="Dirección" requerido maxlength="255" autocomplete="street-address" placeholder="6a. avenida 5-15 zona 1"
    :id="$prefijo.'-direccion'" :valor="$direccion?->direccion" />
<x-campo nombre="referencia" etiqueta="Referencia para encontrarla" maxlength="255" placeholder="Portón verde, frente a la iglesia"
    :id="$prefijo.'-referencia'" :valor="$direccion?->referencia" />
<x-mapa-elegir vitrina etiqueta="Punto en el mapa" :latitud="$direccion?->latitud" :longitud="$direccion?->longitud"
    ayuda="Toque el mapa donde le entregan, o use su ubicación si está ahí." />
<label class="flex items-center gap-2 text-sm text-stone-700">
    <input type="checkbox" name="es_principal" value="1" class="size-4 rounded accent-(--color-tienda)" @checked($direccion?->es_principal)>
    Usar como dirección principal
</label>
