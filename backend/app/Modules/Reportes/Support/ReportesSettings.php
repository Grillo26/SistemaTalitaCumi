<?php

namespace App\Modules\Reportes\Support;

use App\Modules\Organizacion\Contracts\ParameterReaderContract;
use App\Modules\Organizacion\Exceptions\ParameterNotFoundException;
use App\Modules\Reportes\Exceptions\ReporteConfiguracionIncompletaException;

/**
 * Configuración de lectura del módulo 09.
 *
 * La zona horaria es obligatoria porque define el día y la semana del reporte.
 * Los datos del centro son opcionales: la pantalla sigue funcionando sin ellos
 * y el PDF usa un fallback.
 */
final class ReportesSettings
{
    public function __construct(private readonly ParameterReaderContract $parameters) {}

    public function zona(): string
    {
        try {
            $zona = trim((string) $this->parameters->obtener(ReportesModule::CONFIG_ZONA_HORARIA)->valor);
        } catch (ParameterNotFoundException) {
            throw new ReporteConfiguracionIncompletaException(
                'Falta el parámetro zona_horaria. No se puede generar el reporte.',
            );
        }

        if ($zona === '') {
            throw new ReporteConfiguracionIncompletaException(
                'El parámetro zona_horaria está vacío. No se puede generar el reporte.',
            );
        }

        return $zona;
    }

    /**
     * @return array{nombre:string, direccion:string, telefono:string}
     */
    public function centro(): array
    {
        return [
            'nombre' => $this->opcional(ReportesModule::CONFIG_NOMBRE_CENTRO, (string) config('app.name')),
            'direccion' => $this->opcional(ReportesModule::CONFIG_DIRECCION_CENTRO, ''),
            'telefono' => $this->opcional(ReportesModule::CONFIG_TELEFONO_CENTRO, ''),
        ];
    }

    public function moneda(): string
    {
        return $this->opcional(ReportesModule::CONFIG_MONEDA, (string) config('app.currency', 'BOB'));
    }

    public function simboloMoneda(): string
    {
        return (string) config('app.currency_symbol', 'Bs');
    }

    private function opcional(string $clave, string $defecto): string
    {
        try {
            $valor = $this->parameters->obtener($clave)->valor;

            return $valor === null ? $defecto : (string) $valor;
        } catch (ParameterNotFoundException) {
            return $defecto;
        }
    }
}
