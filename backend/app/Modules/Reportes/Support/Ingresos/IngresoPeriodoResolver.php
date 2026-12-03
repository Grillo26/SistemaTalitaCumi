<?php

namespace App\Modules\Reportes\Support\Ingresos;

use App\Modules\Reportes\Exceptions\PeriodoReporteInvalidoException;
use App\Modules\Reportes\Exceptions\RangoReporteMuyGrandeException;
use App\Modules\Reportes\Support\ReportesSettings;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Resuelve el día, la semana lunes-domingo o el rango personalizado en la
 * zona horaria del centro (RN-005, RN-007, CU-02, CU-03).
 */
final class IngresoPeriodoResolver
{
    public function __construct(private readonly ReportesSettings $settings) {}

    /**
     * @param  array<string, mixed>  $filtros
     */
    public function __invoke(array $filtros): IngresoPeriodo
    {
        $zona = $this->settings->zona();
        $hoy = CarbonImmutable::now($zona)->startOfDay();
        $tipo = (string) ($filtros['tipo'] ?? 'diario');

        return match ($tipo) {
            'diario' => $this->diario($filtros, $zona, $hoy),
            'semanal' => $this->semanal($filtros, $zona, $hoy),
            'rango' => $this->rango($filtros, $zona, $hoy),
            default => throw new PeriodoReporteInvalidoException('El tipo de reporte no es válido.'),
        };
    }

    /**
     * @param  array<string, mixed>  $filtros
     */
    private function diario(array $filtros, string $zona, CarbonImmutable $hoy): IngresoPeriodo
    {
        $fecha = $this->fecha((string) ($filtros['fecha'] ?? $hoy->toDateString()), $zona);

        if ($fecha->greaterThan($hoy)) {
            throw new PeriodoReporteInvalidoException('El reporte diario no puede consultar fechas futuras.');
        }

        return new IngresoPeriodo(
            tipo: 'diario',
            desde: $fecha->toDateString(),
            hasta: $fecha->toDateString(),
            hastaDatos: $fecha->toDateString(),
            dias: [$fecha->toDateString()],
            etiqueta: ucfirst($fecha->locale('es')->isoFormat('dddd D [de] MMMM [de] YYYY')),
            semanaIso: null,
        );
    }

    /**
     * @param  array<string, mixed>  $filtros
     */
    private function semanal(array $filtros, string $zona, CarbonImmutable $hoy): IngresoPeriodo
    {
        $referencia = $this->fecha((string) ($filtros['semana'] ?? $hoy->toDateString()), $zona);
        $inicio = $referencia->startOfWeek(CarbonInterface::MONDAY);
        $fin = $inicio->addDays(6);

        if ($inicio->greaterThan($hoy)) {
            throw new PeriodoReporteInvalidoException('No se puede consultar una semana futura.');
        }

        $hastaDatos = $fin->greaterThan($hoy) ? $hoy : $fin;

        return new IngresoPeriodo(
            tipo: 'semanal',
            desde: $inicio->toDateString(),
            hasta: $fin->toDateString(),
            hastaDatos: $hastaDatos->toDateString(),
            dias: $this->dias($inicio, $fin),
            etiqueta: 'Semana del '.$inicio->format('d/m/Y').' al '.$fin->format('d/m/Y'),
            semanaIso: $inicio->format('o-\WW'),
        );
    }

    /**
     * @param  array<string, mixed>  $filtros
     */
    private function rango(array $filtros, string $zona, CarbonImmutable $hoy): IngresoPeriodo
    {
        $desde = $this->fecha((string) ($filtros['desde'] ?? ''), $zona);
        $hasta = $this->fecha((string) ($filtros['hasta'] ?? ''), $zona);

        if ($desde->greaterThan($hasta)) {
            throw new PeriodoReporteInvalidoException('La fecha “desde” no puede ser posterior a “hasta”.');
        }

        if ($hasta->greaterThan($hoy)) {
            throw new PeriodoReporteInvalidoException('El reporte no puede consultar fechas futuras.');
        }

        $maximo = (int) config('reportes.max_rango_dias', 366);

        if ($desde->diffInDays($hasta) + 1 > $maximo) {
            throw new RangoReporteMuyGrandeException($maximo);
        }

        return new IngresoPeriodo(
            tipo: 'rango',
            desde: $desde->toDateString(),
            hasta: $hasta->toDateString(),
            hastaDatos: $hasta->toDateString(),
            dias: $this->dias($desde, $hasta),
            etiqueta: 'Del '.$desde->format('d/m/Y').' al '.$hasta->format('d/m/Y'),
            semanaIso: null,
        );
    }

    private function fecha(string $valor, string $zona): CarbonImmutable
    {
        if (trim($valor) === '') {
            throw new PeriodoReporteInvalidoException('Falta la fecha del reporte.');
        }

        try {
            return CarbonImmutable::parse($valor, $zona)->startOfDay();
        } catch (\Throwable) {
            throw new PeriodoReporteInvalidoException('La fecha del reporte no es válida.');
        }
    }

    /**
     * @return list<string>
     */
    private function dias(CarbonImmutable $desde, CarbonImmutable $hasta): array
    {
        $dias = [];
        $cursor = $desde;

        while ($cursor->lessThanOrEqualTo($hasta)) {
            $dias[] = $cursor->toDateString();
            $cursor = $cursor->addDay();
        }

        return $dias;
    }
}
