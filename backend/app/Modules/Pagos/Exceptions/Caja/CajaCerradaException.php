<?php

namespace App\Modules\Pagos\Exceptions\Caja;

use App\Modules\Pagos\Exceptions\PagosDomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * La caja del día está cerrada (08.03/RF-014, RN-007).
 *
 * La operación se bloquea hasta que Administración reabra con autorización.
 */
final class CajaCerradaException extends PagosDomainException
{
    public function __construct(string $message = 'La caja del día está cerrada. Reabrí la caja con autorización para operar.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'CASH_CLOSED';
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => $this->errorCode(),
            'accion_sugerida' => 'REABRIR_CAJA',
        ], $this->status());
    }
}
