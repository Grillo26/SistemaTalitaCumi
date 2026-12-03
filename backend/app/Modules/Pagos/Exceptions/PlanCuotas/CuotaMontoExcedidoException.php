<?php

namespace App\Modules\Pagos\Exceptions\PlanCuotas;

use App\Modules\Pagos\Exceptions\PagosDomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * La imputación excede el saldo de la cuota (08.05/RF-006, CA-003).
 */
final class CuotaMontoExcedidoException extends PagosDomainException
{
    public function __construct(private readonly string $disponible)
    {
        parent::__construct('El monto imputado excede el saldo pendiente de la cuota.');
    }

    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'CUOTA_MONTO_EXCEDIDO';
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => $this->errorCode(),
            'disponible' => $this->disponible,
        ], $this->status());
    }
}
