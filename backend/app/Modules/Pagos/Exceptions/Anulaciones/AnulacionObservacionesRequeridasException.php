<?php

namespace App\Modules\Pagos\Exceptions\Anulaciones;

use App\Modules\Pagos\Exceptions\PagosDomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * El motivo exige observaciones (08.04/RF-010, propuesta para “Otro”).
 */
final class AnulacionObservacionesRequeridasException extends PagosDomainException
{
    public function __construct()
    {
        parent::__construct('El motivo seleccionado exige que detalles la causa en observaciones.');
    }

    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'ANULACION_OBSERVACIONES_REQUERIDAS';
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => $this->errorCode(),
            'errors' => [
                'observaciones' => [$this->getMessage()],
            ],
        ], $this->status());
    }
}
