@if ($destacados->isNotEmpty())
    <section class="mx-auto mt-14 max-w-7xl px-5 sm:px-8" aria-labelledby="titulo-destacados">
        <h2 id="titulo-destacados" class="titulo-seccion">Destacados</h2>
        <x-vitrina.rejilla :productos="$destacados" :estilo="$estilo" class="mt-6" />
    </section>
@endif
