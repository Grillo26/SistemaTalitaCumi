<?php

namespace Tests\Feature\Modules\Reportes;

final class IngresoConsolidadoTest extends ReportesTestCase
{
    public function test_consolidated_report_includes_all_assigned_branches(): void
    {
        $escenario = $this->escenarioReporte('administracion');
        $sucursalB = $this->branch();
        $this->withBranch($escenario['user'], $sucursalB);

        $this->pagoPaquete($escenario, '100.00', 'efectivo', '2026-11-25');

        $inscripcionB = $this->inscripcionFila($escenario, [
            'sucursal_id' => $sucursalB->id,
            'fecha_inicio' => '2026-11-25',
            'monto_esperado' => '250.00',
        ]);

        $this->pagoFila(
            $sucursalB->id,
            $escenario['paciente']->id,
            $escenario['tutor']->id,
            $escenario['user']->id,
            [
                'inscripcion_sala_id' => $inscripcionB,
                'monto' => '250.00',
                'monto_esperado_snapshot' => '250.00',
                'medio_pago' => 'qr',
                'referencia_pago' => 'QR-CONSOLIDADO-1',
                'fecha_pago' => '2026-11-25',
            ],
        );

        $response = $this->getJson(
            '/api/reportes/ingresos?tipo=diario&fecha=2026-11-25',
        );

        $response->assertOk()
            ->assertJsonPath('data.consolidado', true)
            ->assertJsonPath('data.resumen.bruto', '350.00')
            ->assertJsonPath('data.resumen.neto', '350.00');

        $this->assertCount(2, $response->json('data.sucursales'));
        $this->assertCount(2, $response->json('data.por_sucursal'));

        $sucursales = collect($response->json('data.por_sucursal'))->keyBy('sucursal_id');
        $this->assertSame('100.00', $sucursales[$escenario['branch']->id]['resumen']['bruto']);
        $this->assertSame('250.00', $sucursales[$sucursalB->id]['resumen']['bruto']);
    }

    public function test_consolidated_report_only_lists_accessible_branches(): void
    {
        $escenario = $this->escenarioReporte('administracion');
        $sucursalNoAsignada = $this->branch();

        $paqueteNoAsignado = $this->paqueteFila($escenario, [
            'sucursal_id' => $sucursalNoAsignada->id,
            'fecha_inicio' => '2021-01-01',
            'fecha_fin' => '2021-01-31',
            'monto_esperado' => '999.00',
        ]);

        $this->pagoFila(
            $sucursalNoAsignada->id,
            $escenario['paciente']->id,
            $escenario['tutor']->id,
            $escenario['user']->id,
            [
                'paquete_sesiones_id' => $paqueteNoAsignado,
                'monto' => '999.00',
                'monto_esperado_snapshot' => '999.00',
                'medio_pago' => 'efectivo',
                'fecha_pago' => '2026-11-25',
            ],
        );

        $response = $this->getJson('/api/reportes/ingresos?tipo=diario&fecha=2026-11-25');

        $response->assertOk()
            ->assertJsonPath('data.resumen.bruto', '0.00');

        $this->assertNotContains(
            $sucursalNoAsignada->id,
            array_column($response->json('data.sucursales'), 'id'),
        );
    }
}
