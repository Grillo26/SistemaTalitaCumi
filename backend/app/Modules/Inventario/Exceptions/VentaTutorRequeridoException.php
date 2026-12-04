<?php

namespace App\Modules\Inventario\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class VentaTutorRequeridoException extends InventarioDomainException
{
    public function __construct()
    {
        parent::__construct('El paciente no tiene un tutor principal activo. Asociá un tutor antes de vender.');
    }

    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'VENTA_TUTOR_REQUERIDO';
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => $this->errorCode(),
            'errors' => ['tutor_id' => [$this->getMessage()]],
        ], $this->status());
    }
}
