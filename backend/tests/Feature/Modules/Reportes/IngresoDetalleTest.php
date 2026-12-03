<?php

namespace Tests\Feature\Modules\Reportes;

final class IngresoDetalleTest extends ReportesTestCase
{
    public function test_detail_can_filter_by_concept(): void
    {
        $escenario = $this->escenarioReporte('administracion');

        $inscripcion = $this->inscripcionFila($escenario, [
            'fecha_inicio' => '2026-11-25',
            'monto_esperado' => '300.00',
        ]);

        $this->pagoFila(
            $escenario['branch']->id,
            $escenario['paciente']->id,
            $escenario['tutor']->id,
            $escenario['user']->id,
            [
                'inscripcion_sala_id' => $inscripcion,
                'monto' => '300.00',
                'monto_esperado_snapshot' => '300.00',
                'medio_pago' => 'efectivo',
                'fecha_pago' => '2026-11-25',
            ],
        );

        $this->pagoPaquete($escenario, '100.00', 'qr', '2026-11-25', [
            'referencia_pago' => 'QR-DETALLE-1',
        ]);

        $response = $this->getJson(
            '/api/reportes/ingresos/detalle?tipo=diario&fecha=2026-11-25&sucursal_id='.
            $escenario['branch']->id.'&concepto=inscripcion_sala',
        );

        $response->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.concepto', 'inscripcion_sala')
            ->assertJsonPath('data.0.concepto_label', 'Inscripción a sala grupal')
            ->assertJsonPath('data.0.monto', '300.00');
    }

    public function test_detail_is_paginated(): void
    {
        $escenario = $this->escenarioReporte('administracion');
        $this->pagoPaquete($escenario, '100.00', 'efectivo', '2026-11-25');
        $this->pagoPaquete($escenario, '200.00', 'qr', '2026-11-25', [
            'referencia_pago' => 'QR-DETALLE-2',
        ]);

        $response = $this->getJson(
            '/api/reportes/ingresos/detalle?tipo=diario&fecha=2026-11-25&sucursal_id='.
            $escenario['branch']->id.'&per_page=1',
        );

        $response->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.last_page', 2);

        $this->assertCount(1, $response->json('data'));
    }

    public function test_detail_respects_branch_scope(): void
    {
        $escenario = $this->escenarioReporte('recepcion');
        $otraSucursal = $this->branch();

        $this->getJson(
            '/api/reportes/ingresos/detalle?tipo=diario&fecha=2026-11-25&sucursal_id='.$otraSucursal->id,
        )
            ->assertStatus(403)
            ->assertJsonPath('code', 'REPORTE_SUCURSAL_NO_ACCESIBLE');
    }
}
