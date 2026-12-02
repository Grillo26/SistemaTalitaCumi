<?php

namespace App\Modules\Pagos\Exceptions\Caja;

use App\Modules\Pagos\Exceptions\PagosDomainException;

final class CajaConfiguracionIncompletaException extends PagosDomainException
{
    /**
     * @param  list<string>  $claves
     */
    public function __construct(private readonly array $claves = [])
    {
        parent::__construct('Falta configuración de caja: '.implode(', ', $claves).'.');
    }

    public function status(): int
    {
        return 503;
    }

    public function errorCode(): string
    {
        return 'CAJA_CONFIGURACION_INCOMPLETA';
    }
}
