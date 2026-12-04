<?php

namespace App\Modules\Inventario\Http\Requests\Ventas;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Registro de una venta de materiales con su pago (10.3/RF-001 a RF-006).
 */
final class StoreVentaRequest extends FormRequest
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
            'paciente_id' => ['required', 'integer', 'exists:paciente,id'],
            'tutor_id' => ['nullable', 'integer', 'exists:tutor,id'],
            'comprador_nombre' => ['nullable', 'string', 'max:200'],
            'medio_pago' => ['required', 'in:efectivo,qr'],
            'referencia_pago' => ['nullable', 'string', 'max:100', 'required_if:medio_pago,qr'],
            'clave_idempotencia' => ['required', 'string', 'max:80'],
            'items' => ['required', 'array', 'min:1', 'max:5'],
            'items.*.material_id' => ['required', 'integer', 'distinct', 'exists:material_didactico,id'],
            'items.*.cantidad' => ['required', 'integer', 'min:1', 'max:1000000'],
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
            'paciente_id.required' => 'El paciente es obligatorio.',
            'paciente_id.exists' => 'El paciente seleccionado no existe.',
            'tutor_id.exists' => 'El tutor seleccionado no existe.',
            'comprador_nombre.max' => 'El nombre del comprador no puede superar los 200 caracteres.',
            'medio_pago.required' => 'El medio de pago es obligatorio.',
            'medio_pago.in' => 'El medio de pago debe ser efectivo o QR.',
            'referencia_pago.required_if' => 'La referencia es obligatoria para pagos por QR.',
            'clave_idempotencia.required' => 'La clave de idempotencia es obligatoria.',
            'clave_idempotencia.max' => 'La clave de idempotencia no puede superar los 80 caracteres.',
            'items.required' => 'Agregá al menos un material.',
            'items.min' => 'Agregá al menos un material.',
            'items.max' => 'Una venta puede incluir como máximo 5 materiales distintos.',
            'items.*.material_id.required' => 'El material es obligatorio.',
            'items.*.material_id.distinct' => 'No se puede repetir el mismo material.',
            'items.*.material_id.exists' => 'El material seleccionado no existe.',
            'items.*.cantidad.required' => 'La cantidad es obligatoria.',
            'items.*.cantidad.min' => 'La cantidad debe ser mayor que cero.',
            'items.*.cantidad.max' => 'La cantidad es demasiado grande.',
        ];
    }
}
