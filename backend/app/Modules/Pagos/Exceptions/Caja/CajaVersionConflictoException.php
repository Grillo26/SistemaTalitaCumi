<?php

namespace App\Modules\Pagos\Exceptions\Caja;

use App\Modules\Pagos\Exceptions\PagosDomainException;

final class CajaVersionConflictoException extends PagosDomainException
{
    public function __construct(string $message = 'La caja cambió desde que abriste la pantalla. Actualizá los datos y volvé a intentar.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'CAJA_VERSION_CONFLICTO';
    }
}
