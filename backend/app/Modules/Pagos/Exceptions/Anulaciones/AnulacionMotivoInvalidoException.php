<?php

namespace App\Modules\Pagos\Exceptions\Anulaciones;

use App\Modules\Pagos\Exceptions\PagosDomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * El motivo no existe o está inactivo (08.04/RF-002, RF-010, CA-002).
 */
final class AnulacionMotivoInvalidoException extends PagosDomainException
{
    public function __construct()
    {
        parent::__construct('El motivo de anulación no es válido o está inactivo.');
    }

    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'ANULACION_MOTIVO_INVALIDO';
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => $this->errorCode(),
            'errors' => [
                'motivo_id' => [$this->getMessage()],
            ],
        ], $this->status());
    }
}
