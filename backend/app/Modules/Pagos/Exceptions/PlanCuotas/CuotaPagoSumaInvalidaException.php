<?php

namespace App\Modules\Pagos\Exceptions\PlanCuotas;

use App\Modules\Pagos\Exceptions\PagosDomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * La suma de imputaciones no coincide con el monto del pago
 * (08.05/RF-006, RN-004).
 */
final class CuotaPagoSumaInvalidaException extends PagosDomainException
{
    public function __construct(
        private readonly string $suma,
        private readonly string $monto,
    ) {
        parent::__construct('La suma de las imputaciones no coincide con el monto del pago.');
    }

    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'CUOTA_PAGO_SUMA_INVALIDA';
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => $this->errorCode(),
            'suma' => $this->suma,
            'monto' => $this->monto,
        ], $this->status());
    }
}
