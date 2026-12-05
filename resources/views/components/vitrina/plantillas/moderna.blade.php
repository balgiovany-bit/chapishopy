@props(['tienda', 'tema', 'categorias', 'paginas', 'unidades', 'menu', 'transparente' => false])
{{-- Plantilla moderna: encabezado de color, menú desplegable y tarjetas redondeadas. --}}
<div class="flex min-h-screen flex-col">
    {{-- Transparente sobre la portada: siempre el de su color, que es el que va bien sobre una foto. --}}
    <x-dynamic-component :component="'vitrina.encabezados.'.($transparente ? 'color' : $tema->personalizacion->encabezadoEfectivo($tema->plantilla))"
        :tienda="$tienda" :tema="$tema" :categorias="$categorias" :unidades="$unidades" :menu="$menu" :transparente="$transparente" />

    <main id="contenido" class="flex-1 py-8 sm:py-12">{{ $slot }}</main>

    <div class="h-1.5 bg-tienda-secundario" aria-hidden="true"></div>
    <x-vitrina.pie :tienda="$tienda" :tema="$tema" :paginas="$paginas" :categorias="$categorias" />
</div>
