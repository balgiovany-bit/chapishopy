<x-layouts.plataforma titulo="Planes">
    <x-encabezado-pagina antetitulo="Plataforma" titulo="Planes" descripcion="Catálogo de planes y sus límites. Precios en quetzales, IVA incluido." />

    <div class="mt-8 grid gap-6 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($planes as $plan)
            <article class="tarjeta flex flex-col p-6">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-semibold text-stone-900">{{ $plan->nombre }}</h2>
                        <p class="font-mono text-xs text-stone-400">{{ $plan->slug }}</p>
                    </div>
                    @if ($plan->activo)
                        <x-insignia tono="exito">Disponible</x-insignia>
                    @else
                        <x-insignia tono="neutro">Retirado</x-insignia>
                    @endif
                </div>
                <p class="mt-4 text-3xl font-bold tracking-tight text-stone-900"><x-dinero :monto="$plan->precio_mensual" /><span class="text-sm font-medium text-stone-500">/mes</span></p>
                @if ($plan->descripcion)<p class="mt-2 text-sm text-stone-600">{{ $plan->descripcion }}</p>@endif
                <dl class="mt-6 space-y-2.5 border-t border-stone-100 pt-5 text-sm">
                    @foreach (['Productos' => $plan->limite_productos, 'Variantes por producto' => $plan->limite_variantes_producto, 'Imágenes por producto' => $plan->limite_imagenes_producto, 'Empleados' => $plan->limite_empleados] as $etiqueta => $limite)
                        <div class="flex justify-between"><dt class="text-stone-500">{{ $etiqueta }}</dt><dd class="font-medium text-stone-900 tabular-nums">{{ $limite === null ? 'Sin límite' : number_format($limite) }}</dd></div>
                    @endforeach
                    <div class="flex justify-between"><dt class="text-stone-500">Comisión por venta</dt><dd class="font-medium text-stone-900 tabular-nums">{{ $plan->comision_porcentaje }} %</dd></div>
                </dl>
                <p class="mt-auto pt-6 text-xs text-stone-500">{{ $plan->suscripciones_count }} suscripciones</p>
            </article>
        @empty
            <div class="tarjeta md:col-span-2 xl:col-span-3"><x-estado-vacio icono="capas" titulo="No hay planes" descripcion="Ejecute el seeder de planes." /></div>
        @endforelse
    </div>
</x-layouts.plataforma>
