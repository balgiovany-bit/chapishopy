<div class="max-w-2xl">
    <p class="text-sm font-semibold text-marca-700">¡Hola!</p>
    <h1 class="mt-1 text-2xl font-bold tracking-tight sm:text-3xl">Bienvenido a su tienda en línea</h1>
    <p class="mt-3 text-base leading-relaxed text-stone-600">
        Le vamos a acompañar paso a paso para dejar <strong>{{ $tienda->nombre }}</strong> lista para vender. Es una tarea por
        pantalla y en orden: cada paso que termina <strong>desbloquea una parte del panel</strong>. Toma unos 15 minutos;
        lo que guarde queda guardado, así que puede dejarlo a medias y seguir donde se quedó.
    </p>

    <ol class="mt-6 grid gap-3 sm:grid-cols-2">
        @foreach (array_slice(App\Servicios\Panel\ServicioAsistenteInicio::PASOS, 1, null, true) as $clave => $info)
            <li class="flex items-start gap-3 rounded-xl bg-stone-50 p-3 ring-1 ring-stone-200">
                <span class="grid size-7 shrink-0 place-items-center rounded-full bg-white text-xs font-bold text-marca-700 ring-1 ring-marca-200">{{ $loop->iteration }}</span>
                <span>
                    <span class="block text-sm font-semibold text-stone-900">{{ $info['titulo'] }}</span>
                    <span class="block text-xs text-stone-500">{{ $info['resumen'] }}</span>
                </span>
            </li>
        @endforeach
    </ol>

    <p class="mt-6 text-sm text-stone-500">Nadie ve su tienda hasta el último paso, cuando usted decida abrirla.</p>
    <x-boton class="mt-6" icono="flecha-derecha" :href="route('panel.asistente.mostrar', 'tienda')">Empezar</x-boton>
</div>
