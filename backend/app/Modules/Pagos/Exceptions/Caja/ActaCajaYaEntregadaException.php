<?php

namespace App\Modules\Pagos\Exceptions\Caja;

use App\Modules\Pagos\Exceptions\PagosDomainException;

final class ActaCajaYaEntregadaException extends PagosDomainException
{
    public function __construct(string $message = 'El acta original ya fue entregada. Usá la reimpresión.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'ACTA_YA_ENTREGADA';
    }
}
