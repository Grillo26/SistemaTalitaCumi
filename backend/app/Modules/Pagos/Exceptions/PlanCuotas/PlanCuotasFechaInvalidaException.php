<?php

namespace App\Modules\Pagos\Exceptions\PlanCuotas;

use App\Modules\Pagos\Exceptions\PagosDomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Fecha de vencimiento inválida (08.05/RF-002, RN-003).
 */
final class PlanCuotasFechaInvalidaException extends PagosDomainException
{
    public function __construct(string $message = 'La fecha de vencimiento de la cuota no es válida.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'PLAN_CUOTAS_FECHA_INVALIDA';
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
