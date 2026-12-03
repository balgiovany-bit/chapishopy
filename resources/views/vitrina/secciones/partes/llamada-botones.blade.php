<div @class(['mt-8 flex flex-wrap gap-3', 'justify-center' => $centro])>
    <x-vitrina.boton-seccion :enlace="$b->texto('boton_enlace')" :texto="$b->texto('boton_texto')" :enlaces="$enlaces" />
    <x-vitrina.boton-seccion :enlace="$b->texto('boton2_enlace')" :texto="$b->texto('boton2_texto')" :enlaces="$enlaces" variante="contorno" />
</div>
