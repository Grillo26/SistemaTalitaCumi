<?php

namespace App\Modules\Pagos\Exceptions\PlanCuotas;

use App\Modules\Pagos\Exceptions\PagosDomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Versión optimista del plan (08.05/RN-006).
 */
final class PlanCuotasVersionConflictoException extends PagosDomainException
{
    public function __construct(private readonly int $versionActual)
    {
        parent::__construct('El plan cambió desde que lo cargaste. Recargá la ficha antes de continuar.');
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'PLAN_CUOTAS_VERSION_CONFLICTO';
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => $this->errorCode(),
            'version_actual' => $this->versionActual,
        ], $this->status());
    }
}
