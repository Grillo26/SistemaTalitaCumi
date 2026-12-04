<?php

namespace App\Modules\Inventario\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class CantidadInventarioInvalidaException extends InventarioDomainException
{
    public function __construct()
    {
        parent::__construct('La cantidad debe ser un número entero mayor o igual a cero.');
    }

    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'CANTIDAD_INVENTARIO_INVALIDA';
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => $this->errorCode(),
            'errors' => ['cantidad' => [$this->getMessage()]],
        ], $this->status());
    }
}
