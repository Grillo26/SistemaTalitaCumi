<?php

namespace App\Modules\Pagos\Exceptions\Anulaciones;

use App\Modules\Pagos\Exceptions\PagosDomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * La caja a la que se imputaría la anulación está cerrada
 * (08.04/RF-006, RN-005).
 */
final class AnulacionCajaCerradaException extends PagosDomainException
{
    /**
     * @param  array<string, mixed>  $imputacion
     * @param  array<string, mixed>|null  $efecto
     */
    public function __construct(
        private readonly array $imputacion,
        private readonly ?array $efecto = null,
    ) {
        parent::__construct('La caja de imputación está cerrada. Reabrí la caja con autorización para anular este pago.');
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'CASH_CLOSED';
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => $this->errorCode(),
            'accion_sugerida' => 'REABRIR_CAJA',
            'caja_imputacion' => $this->imputacion,
            'efecto' => $this->efecto,
        ], $this->status());
    }
}
