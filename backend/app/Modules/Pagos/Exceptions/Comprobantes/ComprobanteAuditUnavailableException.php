<?php

namespace App\Modules\Pagos\Exceptions\Comprobantes;

use App\Modules\Pagos\Exceptions\PagosDomainException;
use Throwable;

final class ComprobanteAuditUnavailableException extends PagosDomainException
{
    public function __construct(Throwable $previous)
    {
        parent::__construct(
            'No se pudo registrar el comprobante en la bitácora. La operación fue cancelada.',
            0,
            $previous,
        );
    }

    public function status(): int
    {
        return 503;
    }

    public function errorCode(): string
    {
        return 'AUDIT_UNAVAILABLE';
    }
}
