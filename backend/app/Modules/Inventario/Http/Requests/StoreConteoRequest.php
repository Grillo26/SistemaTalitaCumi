<?php

namespace App\Modules\Inventario\Http\Requests;

use App\Modules\Inventario\Enums\EstadoArticulo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Registro de un conteo (10.1/RF-004, CU-02).
 */
final class StoreConteoRequest extends FormRequest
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
            'cantidad' => ['required', 'integer', 'min:0', 'max:1000000'],
            'estado' => ['required', Rule::in(EstadoArticulo::valuesConteo())],
            'fecha' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
            'version' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cantidad.required' => 'La cantidad es obligatoria.',
            'cantidad.integer' => 'La cantidad debe ser un número entero.',
            'cantidad.min' => 'La cantidad no puede ser negativa.',
            'cantidad.max' => 'La cantidad es demasiado grande.',
            'estado.required' => 'El estado es obligatorio.',
            'estado.in' => 'El estado seleccionado no es válido.',
            'fecha.required' => 'La fecha del conteo es obligatoria.',
            'fecha.date_format' => 'La fecha del conteo no tiene un formato válido.',
            'fecha.before_or_equal' => 'La fecha del conteo no puede ser futura.',
            'observaciones.max' => 'Las observaciones no pueden superar los 2000 caracteres.',
            'version.required' => 'La versión del registro es obligatoria.',
        ];
    }
}
