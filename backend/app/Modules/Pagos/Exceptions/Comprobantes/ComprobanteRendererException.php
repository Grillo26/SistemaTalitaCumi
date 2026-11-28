<?php

namespace App\Modules\Pagos\Exceptions\Comprobantes;

use App\Modules\Pagos\Exceptions\PagosDomainException;
use Throwable;

final class ComprobanteRendererException extends PagosDomainException
{
    public function __construct(Throwable $previous)
    {
        parent::__construct('No se pudo generar el PDF del comprobante.', 0, $previous);
    }

    public function status(): int
    {
        return 503;
    }

    public function errorCode(): string
    {
        return 'PDF_RENDER_ERROR';
    }
}
