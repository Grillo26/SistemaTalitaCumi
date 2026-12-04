<?php

namespace App\Modules\Inventario\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class StockMaterialInvalidoException extends InventarioDomainException
{
    public function __construct(string $message = 'El stock debe ser un entero mayor o igual a cero.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'STOCK_MATERIAL_INVALIDO';
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => $this->errorCode(),
            'errors' => ['stock' => [$this->getMessage()]],
        ], $this->status());
    }
}
