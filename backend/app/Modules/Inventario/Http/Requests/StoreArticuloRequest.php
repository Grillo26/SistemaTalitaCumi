<?php

namespace App\Modules\Inventario\Http\Requests;

use App\Modules\Inventario\Enums\EstadoArticulo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Alta de artículo con conteo inicial (10.1/RF-001, CU-01).
 */
final class StoreArticuloRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'sucursal_id' => ['required', 'integer', 'exists:sucursal,id'],
            'categoria_id' => ['required', 'integer', 'exists:inventario_categoria,id'],
            'nombre' => ['required', 'string', 'max:200'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'unidad' => ['nullable', 'string', 'max:20'],
            'cantidad_inicial' => ['required', 'integer', 'min:0', 'max:1000000'],
            'estado_inicial' => ['required', Rule::in(EstadoArticulo::valuesConteo())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sucursal_id.required' => 'La sucursal es obligatoria.',
            'sucursal_id.exists' => 'La sucursal seleccionada no existe.',
            'categoria_id.required' => 'La categoría es obligatoria.',
            'categoria_id.exists' => 'La categoría seleccionada no existe.',
            'nombre.required' => 'El nombre del artículo es obligatorio.',
            'nombre.max' => 'El nombre no puede superar los 200 caracteres.',
            'descripcion.max' => 'La descripción no puede superar los 2000 caracteres.',
            'unidad.max' => 'La unidad no puede superar los 20 caracteres.',
            'cantidad_inicial.required' => 'La cantidad inicial es obligatoria.',
            'cantidad_inicial.integer' => 'La cantidad inicial debe ser un número entero.',
            'cantidad_inicial.min' => 'La cantidad inicial no puede ser negativa.',
            'cantidad_inicial.max' => 'La cantidad inicial es demasiado grande.',
            'estado_inicial.required' => 'El estado inicial es obligatorio.',
            'estado_inicial.in' => 'El estado inicial seleccionado no es válido.',
        ];
    }
}
