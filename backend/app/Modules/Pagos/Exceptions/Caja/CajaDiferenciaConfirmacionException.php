<?php

namespace App\Modules\Pagos\Exceptions\Caja;

use App\Modules\Pagos\Exceptions\PagosDomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * La diferencia supera el umbral configurado y exige confirmación adicional
 * explícita (08.03/CU-03 FE-02).
 */
final class CajaDiferenciaConfirmacionException extends PagosDomainException
{
    public function __construct(
        private readonly string $diferencia,
        private readonly string $umbral,
    ) {
        parent::__construct(
            'La diferencia de '.$diferencia.' Bs supera el umbral de '.$umbral
            .' Bs. Confirmá explícitamente el cierre.'
        );
    }

    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'CAJA_DIFERENCIA_CONFIRMACION';
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => $this->errorCode(),
            'diferencia' => $this->diferencia,
            'umbral' => $this->umbral,
            'requiere_confirmacion' => true,
        ], $this->status());
    }
}
