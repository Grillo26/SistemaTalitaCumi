<?php

namespace App\Modules\Inventario\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class VentaTutorInvalidoException extends InventarioDomainException
{
    public function __construct()
    {
        parent::__construct('El tutor seleccionado no está activo o no pertenece al paciente.');
    }

    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'VENTA_TUTOR_INVALIDO';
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
