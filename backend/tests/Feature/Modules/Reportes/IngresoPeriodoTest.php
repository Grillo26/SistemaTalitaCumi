<?php

namespace Tests\Feature\Modules\Reportes;

use App\Modules\Reportes\Exceptions\PeriodoReporteInvalidoException;
use App\Modules\Reportes\Exceptions\RangoReporteMuyGrandeException;
use App\Modules\Reportes\Support\Ingresos\IngresoPeriodoResolver;

final class IngresoPeriodoTest extends ReportesTestCase
{
    public function test_week_is_monday_to_sunday_and_data_stops_today(): void
    {
        $periodo = app(IngresoPeriodoResolver::class)([
            'tipo' => 'semanal',
            'semana' => '2026-11-25',
        ]);

        $this->assertSame('2026-11-23', $periodo->desde);
        $this->assertSame('2026-11-29', $periodo->hasta);
        $this->assertSame('2026-11-25', $periodo->hastaDatos);
        $this->assertCount(7, $periodo->dias);
        $this->assertSame('2026-W48', $periodo->semanaIso);
    }

    public function test_previous_week_uses_the_full_week_for_data(): void
    {
        $periodo = app(IngresoPeriodoResolver::class)([
            'tipo' => 'semanal',
            'semana' => '2026-11-18',
        ]);

        $this->assertSame('2026-11-16', $periodo->desde);
        $this->assertSame('2026-11-22', $periodo->hasta);
        $this->assertSame('2026-11-22', $periodo->hastaDatos);
    }

    public function test_daily_rejects_future_dates(): void
    {
        $this->expectException(PeriodoReporteInvalidoException::class);

        app(IngresoPeriodoResolver::class)([
            'tipo' => 'diario',
            'fecha' => '2026-11-26',
        ]);
    }

    public function test_range_rejects_more_than_the_configured_days(): void
    {
        config(['reportes.max_rango_dias' => 31]);

        $this->expectException(RangoReporteMuyGrandeException::class);

        app(IngresoPeriodoResolver::class)([
            'tipo' => 'rango',
            'desde' => '2026-10-01',
            'hasta' => '2026-11-25',
        ]);
    }

    public function test_range_returns_each_day(): void
    {
        $periodo = app(IngresoPeriodoResolver::class)([
            'tipo' => 'rango',
            'desde' => '2026-11-01',
            'hasta' => '2026-11-05',
        ]);

        $this->assertCount(5, $periodo->dias);
        $this->assertSame('2026-11-01', $periodo->dias[0]);
        $this->assertSame('2026-11-05', $periodo->dias[4]);
    }
}
