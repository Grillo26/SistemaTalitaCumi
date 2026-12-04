<?php

namespace App\Modules\Inventario\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class VentaItemsInvalidosException extends InventarioDomainException
{
    public function __construct(string $message = 'La venta debe tener entre 1 y 5 materiales distintos.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'VENTA_ITEMS_INVALIDOS';
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => $this->errorCode(),
            'errors' => ['items' => [$this->getMessage()]],
        ], $this->status());
    }
}
