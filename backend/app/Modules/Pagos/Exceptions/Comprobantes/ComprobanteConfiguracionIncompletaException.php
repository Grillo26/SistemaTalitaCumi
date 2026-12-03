<?php

namespace App\Modules\Pagos\Exceptions\Comprobantes;

use App\Modules\Pagos\Exceptions\PagosDomainException;

final class ComprobanteConfiguracionIncompletaException extends PagosDomainException
{
    /**
     * @param  list<string>  $claves
     */
    public function __construct(array $claves)
    {
        parent::__construct('Falta configuración para emitir el comprobante: '.implode(', ', $claves).'.');
    }

    public function status(): int
    {
        return 503;
    }

    public function errorCode(): string
    {
        return 'COMPROBANTE_CONFIGURACION_INCOMPLETA';
    }
}
