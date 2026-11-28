<?php

namespace App\Modules\Pagos\Exceptions\Comprobantes;

use App\Modules\Pagos\Exceptions\PagosDomainException;

final class ComprobantePdfUnavailableException extends PagosDomainException
{
    public function __construct()
    {
        parent::__construct('La generación de PDF no está disponible. El comprobante quedó registrado.');
    }

    public function status(): int
    {
        return 503;
    }

    public function errorCode(): string
    {
        return 'PDF_UNAVAILABLE';
    }
}
