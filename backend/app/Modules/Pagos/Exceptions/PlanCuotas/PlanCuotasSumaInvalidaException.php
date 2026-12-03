<?php

namespace App\Modules\Pagos\Exceptions\PlanCuotas;

use App\Modules\Pagos\Exceptions\PagosDomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * La suma de cuotas no coincide con el saldo de la entidad
 * (08.05/RF-003, RN-002, CA-002).
 */
final class PlanCuotasSumaInvalidaException extends PagosDomainException
{
    public function __construct(
        private readonly string $suma,
        private readonly string $saldo,
        private readonly string $diferencia,
    ) {
        parent::__construct('La suma de las cuotas no coincide con el saldo pendiente de la entidad.');
    }

    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'PLAN_CUOTAS_SUMA_INVALIDA';
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => $this->errorCode(),
            'suma' => $this->suma,
            'saldo' => $this->saldo,
            'diferencia' => $this->diferencia,
        ], $this->status());
    }
}
