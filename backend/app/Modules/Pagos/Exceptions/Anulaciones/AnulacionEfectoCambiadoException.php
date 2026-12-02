<?php

namespace App\Modules\Pagos\Exceptions\Anulaciones;

use App\Modules\Pagos\Exceptions\PagosDomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * El efecto cambió entre la vista previa y la confirmación
 * (08.04/RF-016, RT-001).
 */
final class AnulacionEfectoCambiadoException extends PagosDomainException
{
    /**
     * @param  array<string, mixed>  $efecto
     */
    public function __construct(
        private readonly array $efecto,
        private readonly string $hash,
    ) {
        parent::__construct('El efecto de la anulación cambió. Revisá el nuevo saldo y la caja antes de confirmar.');
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'ANULACION_EFECTO_CAMBIADO';
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => $this->errorCode(),
            'efecto' => $this->efecto,
            'efecto_hash' => $this->hash,
        ], $this->status());
    }
}
