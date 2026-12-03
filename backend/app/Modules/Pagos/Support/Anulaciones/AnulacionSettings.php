<?php

namespace App\Modules\Pagos\Support\Anulaciones;

use App\Modules\Organizacion\Contracts\ParameterReaderContract;
use App\Modules\Organizacion\Exceptions\ParameterNotFoundException;
use App\Modules\Pagos\Exceptions\PagoConfiguracionIncompletaException;
use App\Modules\Pagos\Support\PagosModule;

/**
 * Configuración mínima de 08.04: zona horaria y “hoy” local.
 */
final class AnulacionSettings
{
    public function __construct(private readonly ParameterReaderContract $parametros) {}

    public function zona(): string
    {
        try {
            return (string) $this->parametros->obtener(PagosModule::CONFIG_ZONA_HORARIA)->valor;
        } catch (ParameterNotFoundException) {
            throw new PagoConfiguracionIncompletaException('Falta el parámetro zona_horaria. No se puede anular.');
        }
    }

    public function hoy(): string
    {
        return now($this->zona())->toDateString();
    }
}
