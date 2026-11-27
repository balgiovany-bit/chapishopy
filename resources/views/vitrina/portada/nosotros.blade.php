{{-- Sobre nosotros: texto plano del comercio, escapado; los saltos de línea los respeta el CSS. --}}
@if ($p->nosotrosTexto)
    <section class="mx-auto mt-14 max-w-7xl px-5 sm:px-8" aria-labelledby="titulo-nosotros">
        <div class="grid gap-5 rounded-caja bg-white/80 p-8 ring-1 ring-stone-200/70 sm:p-12 lg:grid-cols-[1fr_2fr] lg:gap-14">
            <div>
                <span class="block h-1 w-10 rounded-full bg-tienda-secundario" aria-hidden="true"></span>
                <h2 id="titulo-nosotros" class="mt-4 text-2xl font-semibold tracking-tight text-balance text-stone-900">{{ $p->nosotrosTitulo ?? 'Sobre nosotros' }}</h2>
            </div>
            <p class="max-w-prose text-base leading-relaxed whitespace-pre-line text-stone-600">{{ $p->nosotrosTexto }}</p>
        </div>
    </section>
@endif
