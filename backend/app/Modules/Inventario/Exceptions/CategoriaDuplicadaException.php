<?php

namespace App\Modules\Inventario\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class CategoriaDuplicadaException extends InventarioDomainException
{
    public function __construct()
    {
        parent::__construct('Ya existe una categoría de inventario con ese nombre.');
    }

    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'CATEGORIA_DUPLICADA';
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => $this->errorCode(),
            'errors' => ['nombre' => [$this->getMessage()]],
        ], $this->status());
    }
}
