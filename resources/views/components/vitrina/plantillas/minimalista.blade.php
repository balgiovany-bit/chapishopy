@props(['tienda', 'tema', 'categorias', 'paginas', 'unidades', 'menu', 'transparente' => false])
{{-- Plantilla minimalista: logo centrado, menú en versalitas y mucho espacio en blanco. --}}
<div class="flex min-h-screen flex-col">
    {{-- Transparente sobre la portada: siempre el de su color, que es el que va bien sobre una foto. --}}
    <x-dynamic-component :component="'vitrina.encabezados.'.($transparente ? 'color' : $tema->personalizacion->encabezadoEfectivo($tema->plantilla))"
        :tienda="$tienda" :tema="$tema" :categorias="$categorias" :unidades="$unidades" :menu="$menu" :transparente="$transparente" />

    <main id="contenido" class="flex-1 py-10 sm:py-16">{{ $slot }}</main>

    <x-vitrina.pie :tienda="$tienda" :tema="$tema" :paginas="$paginas" :categorias="$categorias" />
</div>
