<?php

namespace App\Modules\Inventario\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class MaterialCategoriaInactivaException extends InventarioDomainException
{
    public function __construct()
    {
        parent::__construct('La categoría seleccionada está inactiva. Elegí una categoría activa.');
    }

    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'MATERIAL_CATEGORIA_INACTIVA';
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => $this->errorCode(),
            'errors' => ['categoria_id' => [$this->getMessage()]],
        ], $this->status());
    }
}
