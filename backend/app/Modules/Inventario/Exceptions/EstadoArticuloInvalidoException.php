<?php

namespace App\Modules\Inventario\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class EstadoArticuloInvalidoException extends InventarioDomainException
{
    public function __construct()
    {
        parent::__construct('El estado del artículo no es válido.');
    }

    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'ESTADO_ARTICULO_INVALIDO';
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => $this->errorCode(),
            'errors' => ['estado' => [$this->getMessage()]],
        ], $this->status());
    }
}
