@props(['menu', 'categorias', 'conInicio' => false, 'claro' => false, 'izquierda' => false])
{{-- Menú del teléfono, común a las tres plantillas: un botón que abre la lista con las subcategorías con sangría. --}}
<div {{ $attributes->merge(['class' => 'relative']) }} data-desplegable data-menu-movil>
    <button type="button" data-desplegable-boton aria-expanded="false" aria-label="Menú"
        @class(['rounded-full p-2.5 transition', 'hover:bg-tienda-texto/15' => $claro, 'text-stone-700 hover:bg-stone-100' => ! $claro])>
        <x-icono nombre="menu" clase="size-6" />
    </button>
    <div data-desplegable-contenido hidden
        @class(['absolute z-40 mt-2 max-h-[70vh] w-64 overflow-y-auto rounded-2xl bg-white py-2 text-stone-800 shadow-elevada ring-1 ring-stone-900/5', 'left-0' => $izquierda, 'right-0' => ! $izquierda])>
        <x-vitrina.menu :menu="$menu" :categorias="$categorias" variante="desplegable" :con-inicio="$conInicio" />
    </div>
</div>
