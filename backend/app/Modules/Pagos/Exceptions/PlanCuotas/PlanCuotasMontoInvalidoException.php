<?php

namespace App\Modules\Pagos\Exceptions\PlanCuotas;

use App\Modules\Pagos\Exceptions\PagosDomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Monto de cuota inválido (08.05/RF-002, RT-001).
 */
final class PlanCuotasMontoInvalidoException extends PagosDomainException
{
    public function __construct(string $message = 'El monto de la cuota debe ser un decimal mayor a cero, con máximo dos decimales.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'PLAN_CUOTAS_MONTO_INVALIDO';
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => $this->errorCode(),
            'errors' => ['cuotas' => [$this->getMessage()]],
        ], $this->status());
    }
}
