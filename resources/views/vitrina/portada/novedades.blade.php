@if ($hayProductos)
    <section class="mx-auto mt-14 max-w-7xl px-5 sm:px-8" aria-labelledby="titulo-novedades">
        <h2 id="titulo-novedades" class="titulo-seccion">{{ $p->muestra('destacados') && $destacados->isNotEmpty() ? 'Lo más nuevo' : 'Nuestros productos' }}</h2>
        <x-vitrina.rejilla :productos="$novedades" :estilo="$estilo" class="mt-6" />
    </section>
@endif
