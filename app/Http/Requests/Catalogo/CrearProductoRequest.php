<?php

namespace App\Http\Requests\Catalogo;

use App\Http\Requests\Solicitud;
use App\Models\Opcion;

/**
 * Alta de producto. Sin opciones lleva precio y stock de su variante única;
 * con opciones lleva hasta tres opciones con sus valores separados por comas.
 */
class CrearProductoRequest extends Solicitud
{
    use ReglasCatalogo;

    protected array $camposEnMinusculas = ['slug'];

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->normalizarTexto(['precio', 'sku', 'stock']);
        $this->merge(['tiene_opciones' => $this->boolean('tiene_opciones'), 'solo_apartado' => $this->boolean('solo_apartado')]);

        // Las filas de opción vacías que deja el formulario no cuentan.
        if (is_array($this->input('opciones'))) {
            $this->merge(['opciones' => array_values(array_filter(
                $this->input('opciones'),
                fn ($opcion) => is_array($opcion) && (trim((string) ($opcion['nombre'] ?? '')) !== '' || trim((string) ($opcion['valores'] ?? '')) !== ''),
            ))]);
        }
    }

    public function rules(): array
    {
        $sinOpciones = ! $this->boolean('tiene_opciones');

        return [
            'nombre' => ['required', 'string', 'min:2', 'max:150'],
            'slug' => $this->reglasSlug(),
            // Primero la categoría, después el producto: así el catálogo nace ordenado.
            'categoria_id' => ['required', 'integer', $this->categoriaDeLaTienda()],
            'marca_id' => ['nullable', 'integer', $this->marcaDeLaTienda()],
            'descripcion_corta' => ['nullable', 'string', 'max:300'],
            'descripcion' => ['nullable', 'string', 'max:5000'],
            'tiene_opciones' => ['boolean'],
            'solo_apartado' => ['boolean'],
            // El tipo de cada valor lo revisa ServicioCamposProducto contra los campos de la tienda.
            'especificaciones' => ['nullable', 'array', 'max:100'],
            'especificaciones.*' => ['nullable', 'string', 'max:255'],

            'sku' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9-]+$/'],
            'precio' => $sinOpciones ? $this->reglasMonto() : ['exclude'],
            'stock' => $sinOpciones ? $this->reglasStock() : ['exclude'],

            'opciones' => $sinOpciones ? ['exclude'] : ['required', 'array', 'min:1', 'max:'.Opcion::MAXIMO_POR_PRODUCTO],
            'opciones.*.nombre' => ['required', 'string', 'max:40', 'distinct:ignore_case'],
            'opciones.*.valores' => ['required', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'categoria_id.required' => 'Elija la categoría del producto. Si no tiene, créela primero en Categorías.',
            'slug.regex' => 'La dirección solo admite minúsculas, números y guiones.',
            'sku.regex' => 'El SKU solo admite letras, números y guiones.',
            'opciones.required' => 'Agregue al menos una opción, por ejemplo Talla con los valores S, M, G.',
            'opciones.max' => 'Un producto admite como máximo :max opciones.',
            'opciones.*.nombre.required' => 'Cada opción necesita un nombre.',
            'opciones.*.nombre.distinct' => 'Dos opciones no pueden llamarse igual.',
            'opciones.*.valores.required' => 'Cada opción necesita al menos un valor.',
        ];
    }

    public function attributes(): array
    {
        return [
            'categoria_id' => 'la categoría',
            'descripcion_corta' => 'la descripción corta',
            'descripcion' => 'la descripción',
            'precio' => 'el precio',
            'stock' => 'el stock',
        ];
    }
}
