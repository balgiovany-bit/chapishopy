<x-layouts.plataforma titulo="Nueva tienda">
    <a href="{{ route('plataforma.tiendas.index') }}" data-volver class="inline-flex items-center gap-1 text-sm font-medium text-stone-500 hover:text-stone-800">
        <x-icono nombre="chevron-izquierda" clase="size-4" /> Tiendas
    </a>
    <x-encabezado-pagina class="mt-3" titulo="Nueva tienda"
        descripcion="Se crean la tienda, su dueño y su suscripción en un solo paso. El dueño recibe un correo para definir su contraseña." />

    <form method="POST" action="{{ route('plataforma.tiendas.store') }}" class="mt-8 max-w-3xl space-y-6" data-envio-unico>
        @csrf
        <section class="tarjeta">
            <div class="border-b border-stone-100 px-6 py-4">
                <h2 class="text-sm font-semibold text-stone-900">Comercio</h2>
            </div>
            <div class="space-y-5 p-6">
                <x-campo nombre="nombre_tienda" id="nombre_tienda" etiqueta="Nombre de la tienda" requerido maxlength="120" autofocus />
                <x-campo nombre="slug" etiqueta="Enlace de la tienda" requerido maxlength="60" data-slug-origen="nombre_tienda"
                    ayuda="Minúsculas, números y guiones. No se puede cambiar desde el panel." />
                <p class="-mt-2 text-xs text-stone-500">Quedará en <span class="font-mono font-semibold break-all text-stone-700">{{ url('/tienda') }}/<span data-slug-vista>su-tienda</span></span></p>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="campo-plan" class="etiqueta">Plan</label>
                        <select id="campo-plan" name="plan_id" class="entrada" required>
                            <option value="">Elija un plan</option>
                            @foreach ($planes as $plan)
                                <option value="{{ $plan->id }}" @selected((string) old('plan_id') === (string) $plan->id)>{{ $plan->nombre }} · Q{{ $plan->precio_mensual }}/mes</option>
                            @endforeach
                        </select>
                        @error('plan_id')<p class="error-campo">{{ $message }}</p>@enderror
                    </div>
                    <x-campo nombre="telefono" etiqueta="Teléfono" tipo="tel" placeholder="2222 3333" />
                </div>
            </div>
        </section>

        <section class="tarjeta">
            <div class="border-b border-stone-100 px-6 py-4">
                <h2 class="text-sm font-semibold text-stone-900">Dueño</h2>
            </div>
            <div class="grid gap-5 p-6 sm:grid-cols-2">
                <x-campo nombre="nombre_dueno" etiqueta="Nombre completo" requerido maxlength="120" />
                <x-campo nombre="email_dueno" etiqueta="Correo electrónico" tipo="email" requerido />
            </div>
        </section>

        <div class="flex justify-end gap-3">
            <x-boton variante="secundario" :href="route('plataforma.tiendas.index')">Cancelar</x-boton>
            <x-boton icono="check" data-texto-enviando="Creando…">Crear tienda</x-boton>
        </div>
    </form>
</x-layouts.plataforma>
