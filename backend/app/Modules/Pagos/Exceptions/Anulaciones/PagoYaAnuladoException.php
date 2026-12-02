<?php

namespace App\Modules\Pagos\Exceptions\Anulaciones;

use App\Modules\Pagos\Exceptions\PagosDomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * El pago ya está anulado (08.04/RF-011, RN-008, CA-007).
 */
final class PagoYaAnuladoException extends PagosDomainException
{
    /**
     * @param  array<string, mixed>|null  $anulacion
     */
    public function __construct(private readonly ?array $anulacion = null)
    {
        parent::__construct('El pago ya está anulado y no puede volver a anularse.');
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'PAGO_YA_ANULADO';
    }

    public function render(Request $request): JsonResponse
    {
        $payload = [
            'message' => $this->getMessage(),
            'code' => $this->errorCode(),
        ];

        if ($this->anulacion !== null) {
            $payload['anulacion'] = $this->anulacion;
        }

        return response()->json($payload, $this->status());
    }
}
