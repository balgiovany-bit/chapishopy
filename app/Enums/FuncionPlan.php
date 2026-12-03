<?php

namespace App\Enums;

/**
 * Funciones de personalización que dependen del plan. Lo básico
 * (plantilla, colores, logo, portada, textos, fondo, esquinas, fotos) lo
 * tienen todos los planes; esto es lo que distingue a los superiores.
 */
enum FuncionPlan: string
{
    case TipografiasExtra = 'tipografias_extra';
    case SeccionesPortada = 'secciones_portada';
    case RedesYWhatsApp = 'redes_whatsapp';
    case QuitarMarca = 'quitar_marca';
    case EnlacePropio = 'enlace_propio';
    case CampanasCorreo = 'campanas_correo';

    public function etiqueta(): string
    {
        return match ($this) {
            self::TipografiasExtra => 'Tipografías adicionales',
            self::SeccionesPortada => 'Editor de la tienda completo',
            self::RedesYWhatsApp => 'Redes sociales y botón de WhatsApp',
            self::QuitarMarca => 'Quitar «Tienda creada con '.config('app.name').'»',
            self::EnlacePropio => 'Enlace de la tienda a su gusto',
            self::CampanasCorreo => 'Campañas por correo',
        };
    }

    public function descripcion(): string
    {
        return match ($this) {
            self::TipografiasExtra => 'Elegante, amable, ligera, clásica, fuerte o geométrica, además de la de la plantilla.',
            self::SeccionesPortada => 'Todas las secciones del editor (carrusel, reseñas, preguntas, galería, promociones, cinta y logos) y sin límite de secciones.',
            self::RedesYWhatsApp => 'Enlaces a Facebook, Instagram, TikTok y YouTube, y botón flotante «Escríbanos».',
            self::QuitarMarca => 'Ocultar el enlace a la plataforma del pie de la vitrina.',
            self::EnlacePropio => 'Cambiar la dirección que sale del nombre (/tienda/su-nombre) por la que el comercio elija.',
            self::CampanasCorreo => 'Escribir promociones a los compradores que aceptaron recibirlas.',
        };
    }

    /** @return list<string> */
    public static function valores(): array
    {
        return array_map(fn (self $funcion) => $funcion->value, self::cases());
    }
}
