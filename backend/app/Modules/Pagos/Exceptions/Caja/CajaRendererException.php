<?php

namespace App\Modules\Pagos\Exceptions\Caja;

use App\Modules\Pagos\Exceptions\PagosDomainException;
use Throwable;

final class CajaRendererException extends PagosDomainException
{
    public function __construct(Throwable $previous)
    {
        parent::__construct(
            'El PDF del acta no está disponible: falta instalar el renderizador autorizado.',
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
        return 'PDF_UNAVAILABLE';
    }
}
