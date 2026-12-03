<?php

namespace App\Modules\Pagos\Exceptions\PlanCuotas;

use App\Modules\Pagos\Exceptions\PagosDomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Cantidad de cuotas fuera del rango configurado (08.05/RF-002, RNF-011).
 */
final class PlanCuotasCantidadInvalidaException extends PagosDomainException
{
    public function __construct(private readonly int $maximo)
    {
        parent::__construct("El plan debe tener entre 1 y {$maximo} cuotas.");
    }

    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'PLAN_CUOTAS_CANTIDAD_INVALIDA';
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => $this->errorCode(),
            'maximo' => $this->maximo,
            'errors' => ['cuotas' => [$this->getMessage()]],
        ], $this->status());
    }
}
