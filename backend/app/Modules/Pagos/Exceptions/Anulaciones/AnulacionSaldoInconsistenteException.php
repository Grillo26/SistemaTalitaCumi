<?php

namespace App\Modules\Pagos\Exceptions\Anulaciones;

use App\Modules\Pagos\Exceptions\PagosDomainException;

/**
 * El saldo derivado no permite anular sin revisar los datos
 * (08.04/RF-004, RN-004).
 */
final class AnulacionSaldoInconsistenteException extends PagosDomainException
{
    public function __construct(
        string $message = 'El saldo derivado de la entidad es inconsistente. Revisá los pagos y el monto esperado antes de anular.',
    ) {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'ANULACION_SALDO_INCONSISTENTE';
    }
}
