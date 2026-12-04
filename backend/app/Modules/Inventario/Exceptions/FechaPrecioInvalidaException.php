<?php

namespace App\Modules\Inventario\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class FechaPrecioInvalidaException extends InventarioDomainException
{
    public function __construct(string $message = 'La fecha de vigencia del precio no es válida.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'FECHA_PRECIO_INVALIDA';
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => $this->errorCode(),
            'errors' => ['vigente_desde' => [$this->getMessage()]],
        ], $this->status());
    }
}
