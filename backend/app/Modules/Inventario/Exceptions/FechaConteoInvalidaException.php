<?php

namespace App\Modules\Inventario\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class FechaConteoInvalidaException extends InventarioDomainException
{
    public function __construct(string $message = 'La fecha del conteo no es válida.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'FECHA_CONTEO_INVALIDA';
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => $this->errorCode(),
            'errors' => ['fecha' => [$this->getMessage()]],
        ], $this->status());
    }
}
