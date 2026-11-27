@if ($categorias->isNotEmpty())
    <section class="mx-auto mt-14 max-w-7xl px-5 sm:px-8" aria-labelledby="titulo-categorias">
        <h2 id="titulo-categorias" class="titulo-seccion">Comprar por categoría</h2>
        <div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
            @foreach ($categorias->take(8) as $categoria)
                {{-- Con imagen, un mosaico con foto; sin imagen, una tarjeta compacta con un tinte de la tienda. --}}
                <a href="{{ route('vitrina.categoria', ['categoria' => $categoria->slug]) }}"
                    class="group relative isolate flex items-end overflow-hidden rounded-caja p-4 {{ $categoria->imagen_public_id ? 'aspect-4/3 bg-stone-900 text-white' : 'min-h-24 bg-tienda/6 text-stone-800 ring-1 ring-tienda/10 transition hover:bg-tienda/10' }}">
                    @if ($categoria->imagen_public_id)
                        <x-imagen :public-id="$categoria->imagen_public_id" :ancho="600" alt="" class="absolute inset-0 -z-10 size-full opacity-85 transition duration-500 group-hover:scale-105" />
                        <span class="absolute inset-0 -z-10 bg-linear-to-t from-stone-950/65 to-transparent" aria-hidden="true"></span>
                    @endif
                    <span class="flex w-full items-center justify-between gap-2 font-semibold {{ $estilo === 'minimalista' ? 'text-xs tracking-[0.18em] uppercase' : 'text-base' }}">
                        {{ $categoria->nombre }}
                        <x-icono nombre="flecha-derecha" clase="size-4 shrink-0 transition group-hover:translate-x-1" />
                    </span>
                </a>
            @endforeach
        </div>
    </section>
@endif
