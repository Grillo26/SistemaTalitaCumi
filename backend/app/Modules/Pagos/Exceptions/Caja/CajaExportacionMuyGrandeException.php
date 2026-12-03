<?php

namespace App\Modules\Pagos\Exceptions\Caja;

use App\Modules\Pagos\Exceptions\PagosDomainException;

final class CajaExportacionMuyGrandeException extends PagosDomainException
{
    public function __construct(string $message = 'La exportación supera el máximo de filas permitido.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'EXPORT_TOO_LARGE';
    }
}
