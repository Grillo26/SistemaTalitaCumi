<?php

namespace App\Modules\Pagos\Exceptions\Caja;

use App\Modules\Pagos\Exceptions\PagosDomainException;

final class CajaGastoIdempotenciaConflictoException extends PagosDomainException
{
    public function __construct(string $message = 'La clave de registro ya fue usada con otros datos del gasto.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'CAJA_GASTO_IDEMPOTENCIA_CONFLICTO';
    }
}
