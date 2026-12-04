<?php

namespace App\Modules\Reportes\Support\Vencimientos;

use App\Modules\Organizacion\Contracts\ParameterReaderContract;
use App\Modules\Organizacion\Exceptions\ParameterNotFoundException;
use App\Modules\Reportes\Exceptions\ReporteConfiguracionIncompletaException;
use App\Modules\Reportes\Support\ReportesSettings;
use Carbon\CarbonImmutable;

/**
 * Configuración de 9.3.
 *
 * Reutiliza la ventana de 6.4 (`vigencia.ventana_alerta_dias`) porque el
 * reporte de vencimientos debe coincidir con la pestaña de Vigencias.
 */
final class VencimientoSettings
{
    public const VENTANA = 'vigencia.ventana_alerta_dias';

    public const VENTANA_MINIMA = 1;

    public const VENTANA_MAXIMA = 365;

    public function __construct(
        private readonly ParameterReaderContract $parametros,
        private readonly ReportesSettings $reportes,
    ) {}

    public function zona(): string
    {
        return $this->reportes->zona();
    }

    public function hoy(): string
    {
        return now($this->zona())->toDateString();
    }

    public function ventanaDias(): int
    {
        try {
            $valor = (int) $this->parametros->obtener(self::VENTANA)->valor;
        } catch (ParameterNotFoundException) {
            throw new ReporteConfiguracionIncompletaException(
                'Falta el parámetro vigencia.ventana_alerta_dias. No se puede generar el reporte de vencimientos.',
            );
        }

        return max(self::VENTANA_MINIMA, min(self::VENTANA_MAXIMA, $valor));
    }

    public function limite(string $hoy, int $ventana): string
    {
        return CarbonImmutable::parse($hoy)->addDays($ventana)->toDateString();
    }
}
