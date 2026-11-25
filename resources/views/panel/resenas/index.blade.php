<x-layouts.panel titulo="Reseñas">
    <x-encabezado-pagina antetitulo="Vitrina" titulo="Reseñas"
        descripcion="Opiniones de compradores que recibieron su pedido. Se publican cuando usted las aprueba; el texto no se edita." />

    <form method="GET" class="mt-8 flex flex-col gap-3 sm:flex-row" role="search">
        <label for="estado" class="sr-only">Estado</label>
        <select id="estado" name="estado" class="entrada mt-0 sm:w-56">
            <option value="">Todas</option>
            @foreach (App\Enums\EstadoResena::cases() as $opcion)
                <option value="{{ $opcion->value }}" @selected($estado === $opcion->value)>{{ $opcion->etiqueta() }}</option>
            @endforeach
        </select>
        <x-boton variante="secundario" icono="lupa">Filtrar</x-boton>
    </form>

    <section class="mt-6 space-y-4">
        @forelse ($resenas as $resena)
            <article class="tarjeta p-5 text-sm">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="font-semibold text-stone-900">
                        <span class="text-acento-500" aria-label="{{ $resena->calificacion }} de 5">{{ str_repeat('★', $resena->calificacion) }}<span class="text-stone-300">{{ str_repeat('★', 5 - $resena->calificacion) }}</span></span>
                        · {{ $resena->producto?->nombre }}
                    </p>
                    <x-insignia :tono="$resena->estado->tono()">{{ $resena->estado->etiqueta() }}</x-insignia>
                </div>
                <p class="mt-1 text-xs text-stone-500">{{ $resena->cliente?->nombre }} · <x-fecha :valor="$resena->created_at" relativa /> · compra verificada</p>
                <p class="mt-3 whitespace-pre-line text-stone-700">{{ $resena->comentario }}</p>
                @if ($resena->respuesta_comercio)
                    <p class="mt-3 rounded-lg bg-stone-50 px-3 py-2 text-stone-600 ring-1 ring-stone-200"><span class="font-semibold text-stone-900">Su respuesta:</span> {{ $resena->respuesta_comercio }}</p>
                @endif

                @can('update', $resena)
                    <div class="mt-4 flex flex-wrap items-start gap-2">
                        @if ($resena->estado !== App\Enums\EstadoResena::Aprobada)
                            <form method="POST" action="{{ route('panel.resenas.aprobar', $resena) }}">
                                @csrf
                                <x-boton chico icono="check">Publicar</x-boton>
                            </form>
                        @endif
                        @if ($resena->estado !== App\Enums\EstadoResena::Rechazada)
                            <form method="POST" action="{{ route('panel.resenas.rechazar', $resena) }}">
                                @csrf
                                <x-boton variante="secundario" chico>Rechazar</x-boton>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('panel.resenas.responder', $resena) }}" class="flex min-w-64 flex-1 gap-2">
                            @csrf
                            <label for="respuesta-{{ $resena->id }}" class="sr-only">Respuesta a la reseña</label>
                            <input id="respuesta-{{ $resena->id }}" name="respuesta" maxlength="1000" required class="entrada mt-0 py-1.5 text-xs" placeholder="Responder públicamente">
                            <x-boton variante="secundario" chico>Responder</x-boton>
                        </form>
                    </div>
                @endcan
            </article>
        @empty
            <div class="tarjeta">
                <x-estado-vacio icono="etiqueta" titulo="Aún no hay reseñas"
                    descripcion="Los compradores califican sus productos desde la página de su pedido entregado." />
            </div>
        @endforelse
    </section>
    <div class="mt-6">{{ $resenas->links() }}</div>
</x-layouts.panel>
