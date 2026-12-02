<?php

namespace App\Enums;

/**
 * Rubro (tipo) de la tienda. Agrupa la tienda en el directorio público y
 * decide los campos básicos que piden sus productos: un repuesto necesita el
 * vehículo y el año; una blusa, el material y el género.
 *
 * La talla y el color NO van aquí: son opciones con existencias propias
 * (variantes). Aquí va lo que describe al producto y no cambia el stock.
 */
enum RubroTienda: string
{
    case Alimentos = 'alimentos';
    case Ropa = 'ropa';
    case Artesania = 'artesania';
    case Hogar = 'hogar';
    case Belleza = 'belleza';
    case Joyeria = 'joyeria';
    case Tecnologia = 'tecnologia';
    case Libros = 'libros';
    case Ferreteria = 'ferreteria';
    case Repuestos = 'repuestos';
    case Deportes = 'deportes';
    case Mascotas = 'mascotas';
    case Armeria = 'armeria';
    case Otro = 'otro';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Alimentos => 'Alimentos y bebidas',
            self::Ropa => 'Ropa y calzado',
            self::Artesania => 'Artesanía y textiles',
            self::Hogar => 'Hogar y decoración',
            self::Belleza => 'Belleza y cuidado personal',
            self::Joyeria => 'Joyería y accesorios',
            self::Tecnologia => 'Tecnología',
            self::Libros => 'Libros y papelería',
            self::Ferreteria => 'Ferretería y construcción',
            self::Repuestos => 'Repuestos para vehículos',
            self::Deportes => 'Deportes',
            self::Mascotas => 'Mascotas',
            self::Armeria => 'Armería',
            self::Otro => 'Otros',
        };
    }

    /**
     * Campos básicos del rubro, en el orden en que se muestran.
     *
     * @return list<array{nombre: string, tipo: string, opciones?: list<string>, unidad?: string, ayuda?: string}>
     */
    public function camposBasicos(): array
    {
        $genero = ['Mujer', 'Hombre', 'Unisex', 'Niña', 'Niño', 'Bebé'];
        $estado = ['Nuevo', 'Usado', 'Reacondicionado'];

        return match ($this) {
            self::Alimentos => [
                ['nombre' => 'Contenido', 'tipo' => 'texto', 'ayuda' => 'Por ejemplo: 500 g, 1 litro, 12 unidades.'],
                ['nombre' => 'Ingredientes', 'tipo' => 'texto'],
                ['nombre' => 'Origen', 'tipo' => 'texto', 'ayuda' => 'Dónde se produce: Antigua, Huehuetenango…'],
                ['nombre' => 'Necesita refrigeración', 'tipo' => 'si_no'],
            ],
            self::Ropa => [
                ['nombre' => 'Material', 'tipo' => 'texto', 'ayuda' => 'Por ejemplo: 100 % algodón.'],
                ['nombre' => 'Género', 'tipo' => 'lista', 'opciones' => $genero],
                ['nombre' => 'Corte', 'tipo' => 'lista', 'opciones' => ['Ajustado', 'Regular', 'Holgado']],
                ['nombre' => 'Cuidados', 'tipo' => 'texto', 'ayuda' => 'Por ejemplo: lavar a mano con agua fría.'],
            ],
            self::Artesania => [
                ['nombre' => 'Técnica', 'tipo' => 'texto', 'ayuda' => 'Por ejemplo: telar de cintura.'],
                ['nombre' => 'Material', 'tipo' => 'texto'],
                ['nombre' => 'Comunidad de origen', 'tipo' => 'texto'],
                ['nombre' => 'Medidas', 'tipo' => 'texto', 'ayuda' => 'Por ejemplo: 40 × 60 cm.'],
            ],
            self::Hogar => [
                ['nombre' => 'Medidas', 'tipo' => 'texto', 'ayuda' => 'Alto × ancho × fondo, por ejemplo: 80 × 120 × 45 cm.'],
                ['nombre' => 'Material', 'tipo' => 'texto'],
                ['nombre' => 'Peso', 'tipo' => 'numero', 'unidad' => 'kg'],
                ['nombre' => 'Requiere armado', 'tipo' => 'si_no'],
            ],
            self::Belleza => [
                ['nombre' => 'Contenido', 'tipo' => 'texto', 'ayuda' => 'Por ejemplo: 250 ml.'],
                ['nombre' => 'Tipo de piel o cabello', 'tipo' => 'lista', 'opciones' => ['Todo tipo', 'Seca', 'Grasa', 'Mixta', 'Sensible']],
                ['nombre' => 'Modo de uso', 'tipo' => 'texto'],
                ['nombre' => 'Libre de crueldad animal', 'tipo' => 'si_no'],
            ],
            self::Joyeria => [
                ['nombre' => 'Material', 'tipo' => 'lista', 'opciones' => ['Oro', 'Plata 925', 'Acero inoxidable', 'Chapa de oro', 'Fantasía', 'Otro']],
                ['nombre' => 'Piedra', 'tipo' => 'texto'],
                ['nombre' => 'Medidas', 'tipo' => 'texto'],
                ['nombre' => 'Hipoalergénico', 'tipo' => 'si_no'],
            ],
            self::Tecnologia => [
                ['nombre' => 'Modelo', 'tipo' => 'texto'],
                ['nombre' => 'Estado', 'tipo' => 'lista', 'opciones' => $estado],
                ['nombre' => 'Garantía', 'tipo' => 'numero', 'unidad' => 'meses'],
                ['nombre' => 'Compatible con', 'tipo' => 'texto'],
            ],
            self::Libros => [
                ['nombre' => 'Autor', 'tipo' => 'texto'],
                ['nombre' => 'Editorial', 'tipo' => 'texto'],
                ['nombre' => 'Año de publicación', 'tipo' => 'numero'],
                ['nombre' => 'Páginas', 'tipo' => 'numero'],
                ['nombre' => 'Encuadernación', 'tipo' => 'lista', 'opciones' => ['Tapa blanda', 'Tapa dura', 'Digital']],
            ],
            self::Ferreteria => [
                ['nombre' => 'Medidas', 'tipo' => 'texto'],
                ['nombre' => 'Material', 'tipo' => 'texto'],
                ['nombre' => 'Unidad de venta', 'tipo' => 'lista', 'opciones' => ['Unidad', 'Caja', 'Metro', 'Galón', 'Libra', 'Quintal']],
                ['nombre' => 'Uso recomendado', 'tipo' => 'texto'],
            ],
            self::Repuestos => [
                ['nombre' => 'Marca del vehículo', 'tipo' => 'texto', 'ayuda' => 'Por ejemplo: Toyota.'],
                ['nombre' => 'Modelo del vehículo', 'tipo' => 'texto', 'ayuda' => 'Por ejemplo: Hilux.'],
                ['nombre' => 'Año desde', 'tipo' => 'numero'],
                ['nombre' => 'Año hasta', 'tipo' => 'numero'],
                ['nombre' => 'Número de parte', 'tipo' => 'texto'],
                ['nombre' => 'Estado', 'tipo' => 'lista', 'opciones' => ['Nuevo', 'Usado', 'Reconstruido']],
                ['nombre' => 'Posición', 'tipo' => 'lista', 'opciones' => ['No aplica', 'Delantero', 'Trasero', 'Izquierdo', 'Derecho']],
            ],
            self::Deportes => [
                ['nombre' => 'Deporte', 'tipo' => 'texto'],
                ['nombre' => 'Material', 'tipo' => 'texto'],
                ['nombre' => 'Nivel', 'tipo' => 'lista', 'opciones' => ['Principiante', 'Intermedio', 'Profesional']],
                ['nombre' => 'Género', 'tipo' => 'lista', 'opciones' => $genero],
            ],
            self::Mascotas => [
                ['nombre' => 'Para', 'tipo' => 'lista', 'opciones' => ['Perro', 'Gato', 'Ave', 'Pez', 'Otro']],
                ['nombre' => 'Etapa', 'tipo' => 'lista', 'opciones' => ['Cachorro', 'Adulto', 'Senior', 'Todas']],
                ['nombre' => 'Tamaño de la mascota', 'tipo' => 'lista', 'opciones' => ['Pequeño', 'Mediano', 'Grande', 'Todos']],
                ['nombre' => 'Contenido', 'tipo' => 'texto'],
            ],
            // Armas y municiones se compran con trámite ante la DIGECAM: aquí van los datos del artículo.
            self::Armeria => [
                ['nombre' => 'Marca', 'tipo' => 'texto'],
                ['nombre' => 'Calibre', 'tipo' => 'texto', 'ayuda' => 'Por ejemplo: 9 mm, .380, 12 GA. Si no aplica, déjelo vacío.'],
                ['nombre' => 'Material', 'tipo' => 'texto', 'ayuda' => 'Por ejemplo: polímero, cuero, acero.'],
                ['nombre' => 'Compatible con', 'tipo' => 'texto', 'ayuda' => 'Modelos con los que sirve, por ejemplo: Glock 17/19.'],
                ['nombre' => 'Requiere licencia de la DIGECAM', 'tipo' => 'si_no'],
            ],
            self::Otro => [
                ['nombre' => 'Medidas', 'tipo' => 'texto'],
                ['nombre' => 'Material', 'tipo' => 'texto'],
            ],
        };
    }

    /**
     * Categorías que se le sugieren al comercio al armar su catálogo.
     *
     * @return list<string>
     */
    public function categoriasSugeridas(): array
    {
        return match ($this) {
            self::Alimentos => ['Café', 'Dulces típicos', 'Bebidas', 'Salsas y conservas', 'Panadería'],
            self::Ropa => ['Blusas', 'Pantalones', 'Vestidos', 'Calzado', 'Accesorios'],
            self::Artesania => ['Textiles', 'Cerámica', 'Madera', 'Bisutería', 'Decoración'],
            self::Hogar => ['Cocina', 'Sala', 'Dormitorio', 'Baño', 'Decoración'],
            self::Belleza => ['Cuidado de la piel', 'Cabello', 'Maquillaje', 'Perfumes', 'Uñas'],
            self::Joyeria => ['Anillos', 'Collares', 'Aretes', 'Pulseras', 'Relojes'],
            self::Tecnologia => ['Celulares', 'Accesorios', 'Computadoras', 'Audio', 'Cargadores'],
            self::Libros => ['Novelas', 'Infantiles', 'Escolares', 'Papelería', 'Arte'],
            self::Ferreteria => ['Herramientas', 'Electricidad', 'Plomería', 'Pintura', 'Construcción'],
            self::Repuestos => ['Frenos', 'Motor', 'Suspensión', 'Eléctrico', 'Filtros y aceites', 'Llantas'],
            self::Deportes => ['Fútbol', 'Ciclismo', 'Gimnasio', 'Ropa deportiva', 'Calzado'],
            self::Mascotas => ['Alimento', 'Juguetes', 'Camas', 'Higiene', 'Accesorios'],
            self::Armeria => ['Fundas y portación', 'Ópticas y miras', 'Limpieza y mantenimiento', 'Ropa táctica', 'Protección'],
            self::Otro => ['Novedades', 'Más vendidos', 'Ofertas'],
        };
    }

    /** Ejemplo corto de lo que se le prepara, para ayudar a elegir. */
    public function ejemplo(): string
    {
        return implode(', ', array_map(fn (array $campo) => mb_strtolower($campo['nombre']), array_slice($this->camposBasicos(), 0, 3)));
    }
}
