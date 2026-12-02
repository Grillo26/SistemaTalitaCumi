<?php

namespace App\Modules\Pagos\Exceptions\Caja;

use App\Modules\Pagos\Exceptions\PagosDomainException;

final class CajaObservacionesRequeridasException extends PagosDomainException
{
    public function __construct(string $message = 'La diferencia es distinta de cero: las observaciones son obligatorias.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'CAJA_OBSERVACIONES_REQUERIDAS';
    }
}
