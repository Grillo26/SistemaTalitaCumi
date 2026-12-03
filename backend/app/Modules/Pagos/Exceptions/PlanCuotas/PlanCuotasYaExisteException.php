<?php

namespace App\Modules\Pagos\Exceptions\PlanCuotas;

use App\Modules\Pagos\Exceptions\PagosDomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Ya existe un plan activo para la entidad (08.05/CU-01 FE-02, RN-006).
 */
final class PlanCuotasYaExisteException extends PagosDomainException
{
    public function __construct(private readonly ?int $planId = null)
    {
        parent::__construct('Ya existe un plan de cuotas activo para esta entidad. Anulá el anterior antes de crear uno nuevo.');
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'PLAN_CUOTAS_YA_EXISTE';
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => $this->errorCode(),
            'plan_cuotas_id' => $this->planId,
        ], $this->status());
    }
}
