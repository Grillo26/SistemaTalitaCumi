<?php

namespace Tests\Feature\Modules\Reportes;

final class IngresoRangoTest extends ReportesTestCase
{
    public function test_custom_range_only_includes_payments_inside_the_range(): void
    {
        $escenario = $this->escenarioReporte('administracion');

        $this->pagoPaquete($escenario, '100.00', 'efectivo', '2026-11-10');
        $this->pagoPaquete($escenario, '200.00', 'qr', '2026-11-15', [
            'referencia_pago' => 'QR-RANGO-1',
        ]);
        $this->pagoPaquete($escenario, '900.00', 'efectivo', '2026-11-20');

        $response = $this->getJson(
            '/api/reportes/ingresos?tipo=rango&desde=2026-11-10&hasta=2026-11-15&sucursal_id='.$escenario['branch']->id,
        );

        $response->assertOk()
            ->assertJsonPath('data.periodo.tipo', 'rango')
            ->assertJsonPath('data.periodo.desde', '2026-11-10')
            ->assertJsonPath('data.periodo.hasta', '2026-11-15')
            ->assertJsonPath('data.resumen.bruto', '300.00')
            ->assertJsonPath('data.resumen.neto', '300.00');

        $this->assertCount(6, $response->json('data.por_dia'));
    }

    public function test_range_with_start_after_end_is_rejected_by_validation(): void
    {
        $escenario = $this->escenarioReporte('administracion');

        $this->getJson(
            '/api/reportes/ingresos?tipo=rango&desde=2026-11-20&hasta=2026-11-10&sucursal_id='.$escenario['branch']->id,
        )
            ->assertStatus(422)
            ->assertJsonValidationErrors(['hasta']);
    }

    public function test_range_larger_than_limit_is_rejected(): void
    {
        $escenario = $this->escenarioReporte('administracion');

        $this->getJson(
            '/api/reportes/ingresos?tipo=rango&desde=2025-01-01&hasta=2026-11-25&sucursal_id='.$escenario['branch']->id,
        )
            ->assertStatus(422)
            ->assertJsonPath('code', 'REPORTE_RANGO_MUY_GRANDE');
    }

    public function test_range_with_future_end_is_rejected(): void
    {
        $escenario = $this->escenarioReporte('administracion');

        $this->getJson(
            '/api/reportes/ingresos?tipo=rango&desde=2026-11-25&hasta=2026-11-26&sucursal_id='.$escenario['branch']->id,
        )
            ->assertStatus(422)
            ->assertJsonPath('code', 'REPORTE_PERIODO_INVALIDO');
    }
}
