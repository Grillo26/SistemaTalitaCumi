<?php

namespace App\Modules\Pagos\Exceptions\PlanCuotas;

use App\Modules\Pagos\Exceptions\PagosDomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Estado del plan incompatible con la operación (08.05/RN-006).
 */
final class PlanCuotasEstadoInvalidoException extends PagosDomainException
{
    public function __construct(private readonly string $estado)
    {
        parent::__construct('El plan no está activo y no admite esta operación.');
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'PLAN_CUOTAS_ESTADO_INVALIDO';
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => $this->errorCode(),
            'estado_actual' => $this->estado,
        ], $this->status());
    }
}
