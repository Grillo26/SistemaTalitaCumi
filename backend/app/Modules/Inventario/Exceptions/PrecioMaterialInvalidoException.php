<?php

namespace App\Modules\Inventario\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PrecioMaterialInvalidoException extends InventarioDomainException
{
    public function __construct()
    {
        parent::__construct('El precio debe ser un número mayor que cero con hasta dos decimales.');
    }

    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'PRECIO_MATERIAL_INVALIDO';
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => $this->errorCode(),
            'errors' => ['precio' => [$this->getMessage()]],
        ], $this->status());
    }
}
