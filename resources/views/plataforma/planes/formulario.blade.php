@php
    /** @var App\Models\Plan|null $plan */
    $funcionesActuales = old('funciones', $plan?->funciones ?? ($plan ? App\Enums\FuncionPlan::valores() : []));
    $nuevo = $plan === null;
@endphp
<x-layouts.plataforma :titulo="$nuevo ? 'Nuevo plan' : 'Editar '.$plan->nombre">
    <a href="{{ route('plataforma.planes.index') }}" data-volver class="inline-flex items-center gap-1 text-sm font-medium text-stone-500 hover:text-stone-800">
        <x-icono nombre="chevron-izquierda" clase="size-4" /> Planes
    </a>
    <x-encabezado-pagina class="mt-3" :titulo="$nuevo ? 'Nuevo plan' : 'Editar '.$plan->nombre"
        descripcion="Los cambios de precio y límites aplican de inmediato a todas las tiendas del plan. Bajar un límite no borra nada: solo impide agregar más." />

    <form method="POST" action="{{ $nuevo ? route('plataforma.planes.store') : route('plataforma.planes.update', $plan) }}" class="mt-8 max-w-4xl space-y-6" data-envio-unico>
        @csrf
        @unless ($nuevo) @method('PUT') @endunless

        <section class="tarjeta space-y-5 p-6">
            <h2 class="text-sm font-semibold text-stone-900">Datos del plan</h2>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-campo nombre="nombre" etiqueta="Nombre" requerido maxlength="60" :valor="$plan?->nombre" />
                @if ($nuevo)
                    <x-campo nombre="slug" etiqueta="Código" requerido maxlength="40" ayuda="Minúsculas, números y guiones. No se cambia después." />
                @else
                    <div><p class="etiqueta">Código</p><p class="mt-2 font-mono text-sm text-stone-600">{{ $plan->slug }}</p></div>
                @endif
            </div>
            <x-campo nombre="descripcion" etiqueta="Descripción" maxlength="255" :valor="$plan?->descripcion" />
            <div class="grid gap-5 sm:grid-cols-3">
                <x-campo nombre="precio_mensual" etiqueta="Precio mensual (Q, IVA incluido)" requerido inputmode="decimal" placeholder="149.00" :valor="$plan?->precio_mensual" />
                <x-campo nombre="comision_porcentaje" etiqueta="Comisión por venta (%)" requerido inputmode="decimal" placeholder="3.00" :valor="$plan?->comision_porcentaje" />
                <x-campo nombre="orden" etiqueta="Orden en las listas" requerido inputmode="numeric" :valor="$plan?->orden ?? 0" />
            </div>
        </section>

        <section class="tarjeta space-y-5 p-6">
            <div>
                <h2 class="text-sm font-semibold text-stone-900">Límites</h2>
                <p class="mt-1 text-xs text-stone-500">Deje vacío para «sin límite».</p>
            </div>
            <div class="grid gap-5 sm:grid-cols-4">
                @foreach (['limite_productos' => 'Productos', 'limite_variantes_producto' => 'Variantes por producto', 'limite_imagenes_producto' => 'Fotos por producto', 'limite_empleados' => 'Empleados', 'limite_campos_propios' => 'Campos propios de producto'] as $campo => $etiqueta)
                    <x-campo :nombre="$campo" :etiqueta="$etiqueta" inputmode="numeric" placeholder="Sin límite" :valor="$plan?->{$campo}" />
                @endforeach
            </div>
        </section>

        <fieldset class="tarjeta p-6">
            <legend class="sr-only">Personalización incluida</legend>
            <h2 class="text-sm font-semibold text-stone-900">Personalización de la vitrina incluida</h2>
            <p class="mt-1 text-xs text-stone-500">Plantilla, colores, logo, portada, textos, fondo, esquinas y fotos están en todos los planes. Esto es lo adicional.</p>
            @error('funciones')<p class="error-campo">{{ $message }}</p>@enderror
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <input type="hidden" name="funciones_enviadas" value="1">
                @foreach (App\Enums\FuncionPlan::cases() as $i => $funcion)
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl bg-white p-3.5 ring-1 ring-stone-200 has-checked:ring-2 has-checked:ring-marca-600">
                        <input type="checkbox" name="funciones[]" value="{{ $funcion->value }}" class="mt-0.5 size-4 rounded accent-marca-700" @checked(in_array($funcion->value, $funcionesActuales, true))>
                        <span>
                            <span class="block text-sm font-medium text-stone-900">{{ $funcion->etiqueta() }}</span>
                            <span class="block text-xs text-stone-500">{{ $funcion->descripcion() }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        <section class="tarjeta p-6">
            <label class="flex items-start gap-3 text-sm text-stone-700">
                <input type="hidden" name="activo" value="0">
                <input type="checkbox" name="activo" value="1" class="mt-0.5 size-4 rounded accent-marca-700" @checked(old('activo', $plan?->activo ?? true))>
                <span><span class="font-medium text-stone-900">Disponible para tiendas nuevas</span><span class="block text-xs text-stone-500">Si lo retira, las tiendas que ya lo tienen lo conservan.</span></span>
            </label>
        </section>

        <div class="flex justify-end gap-3">
            <x-boton variante="secundario" :href="route('plataforma.planes.index')">Cancelar</x-boton>
            <x-boton data-texto-enviando="Guardando…">{{ $nuevo ? 'Crear plan' : 'Guardar cambios' }}</x-boton>
        </div>
    </form>
</x-layouts.plataforma>
