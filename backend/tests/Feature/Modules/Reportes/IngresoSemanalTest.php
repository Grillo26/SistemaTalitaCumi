<?php

namespace Tests\Feature\Modules\Reportes;

final class IngresoSemanalTest extends ReportesTestCase
{
    public function test_weekly_report_breaks_down_monday_to_sunday(): void
    {
        $escenario = $this->escenarioReporte('administracion');

        $this->pagoPaquete($escenario, '100.00', 'efectivo', '2026-11-23');
        $this->pagoPaquete($escenario, '200.00', 'qr', '2026-11-24', [
            'referencia_pago' => 'QR-SEMANA-1',
        ]);
        $this->pagoPaquete($escenario, '300.00', 'efectivo', '2026-11-25');

        $response = $this->getJson(
            '/api/reportes/ingresos?tipo=semanal&semana=2026-11-25&sucursal_id='.$escenario['branch']->id,
        );

        $response->assertOk()
            ->assertJsonPath('data.periodo.tipo', 'semanal')
            ->assertJsonPath('data.periodo.desde', '2026-11-23')
            ->assertJsonPath('data.periodo.hasta', '2026-11-29')
            ->assertJsonPath('data.resumen.bruto', '600.00')
            ->assertJsonPath('data.resumen.neto', '600.00');

        $dias = collect($response->json('data.por_dia'))->keyBy('fecha');

        $this->assertCount(7, $dias);
        $this->assertSame('100.00', $dias['2026-11-23']['bruto']);
        $this->assertSame('200.00', $dias['2026-11-24']['bruto']);
        $this->assertSame('300.00', $dias['2026-11-25']['bruto']);
        $this->assertSame('0.00', $dias['2026-11-26']['bruto']);

        $totalDias = '0.00';

        foreach ($dias as $dia) {
            $totalDias = bcadd($totalDias, (string) $dia['bruto'], 2);
        }

        $this->assertSame('600.00', $totalDias);
    }

    public function test_weekly_report_can_navigate_to_a_previous_week(): void
    {
        $escenario = $this->escenarioReporte('administracion');
        $this->pagoPaquete($escenario, '150.00', 'efectivo', '2026-11-18');

        $response = $this->getJson(
            '/api/reportes/ingresos?tipo=semanal&semana=2026-11-18&sucursal_id='.$escenario['branch']->id,
        );

        $response->assertOk()
            ->assertJsonPath('data.periodo.desde', '2026-11-16')
            ->assertJsonPath('data.periodo.hasta', '2026-11-22')
            ->assertJsonPath('data.resumen.bruto', '150.00');
    }

    public function test_weekly_report_current_week_does_not_include_future_payment_rows(): void
    {
        $escenario = $this->escenarioReporte('administracion');

        $response = $this->getJson(
            '/api/reportes/ingresos?tipo=semanal&semana=2026-11-25&sucursal_id='.$escenario['branch']->id,
        );

        $response->assertOk();

        $dias = collect($response->json('data.por_dia'))->keyBy('fecha');

        $this->assertSame('0.00', $dias['2026-11-26']['bruto']);
        $this->assertSame('0.00', $dias['2026-11-27']['bruto']);
        $this->assertSame('0.00', $dias['2026-11-28']['bruto']);
        $this->assertSame('0.00', $dias['2026-11-29']['bruto']);
    }

    public function test_future_week_is_rejected(): void
    {
        $escenario = $this->escenarioReporte('administracion');

        $this->getJson(
            '/api/reportes/ingresos?tipo=semanal&semana=2026-12-02&sucursal_id='.$escenario['branch']->id,
        )
            ->assertStatus(422)
            ->assertJsonPath('code', 'REPORTE_PERIODO_INVALIDO');
    }
}
