<?php

namespace Tests\Feature\Modules\Reportes;

use Illuminate\Support\Facades\DB;

final class IngresoDiarioTest extends ReportesTestCase
{
    public function test_daily_report_separates_cash_and_qr_and_sums_concepts(): void
    {
        $escenario = $this->escenarioReporte();

        $this->pagoPaquete($escenario, '1000.00', 'efectivo');
        $this->pagoPaquete($escenario, '500.00', 'qr', '2026-11-25', [
            'referencia_pago' => 'QR-REPORTE-1',
        ]);

        $response = $this->getJson(
            '/api/reportes/ingresos?tipo=diario&fecha=2026-11-25&sucursal_id='.$escenario['branch']->id,
        );

        $response->assertOk()
            ->assertJsonPath('data.periodo.tipo', 'diario')
            ->assertJsonPath('data.periodo.desde', '2026-11-25')
            ->assertJsonPath('data.resumen.pagos_cantidad', 2)
            ->assertJsonPath('data.resumen.bruto', '1500.00')
            ->assertJsonPath('data.resumen.anulado', '0.00')
            ->assertJsonPath('data.resumen.neto', '1500.00')
            ->assertJsonPath('data.resumen.ventas_materiales.disponible', false)
            ->assertJsonPath('can.ver', true)
            ->assertJsonPath('can.exportar', true);

        $porMedio = collect($response->json('data.resumen.por_medio'))->keyBy('codigo');
        $this->assertSame('1000.00', $porMedio['efectivo']['bruto']);
        $this->assertSame('500.00', $porMedio['qr']['bruto']);
        $this->assertSame('1500.00', bcadd($porMedio['efectivo']['neto'], $porMedio['qr']['neto'], 2));

        $concepto = collect($response->json('data.por_concepto'))
            ->firstWhere('concepto', 'paquete_sesiones');

        $this->assertSame('Paquetes de sesiones', $concepto['label']);
        $this->assertSame('1000.00', $concepto['por_medio']['efectivo']['neto']);
        $this->assertSame('500.00', $concepto['por_medio']['qr']['neto']);

        $bitacora = DB::table('bitacora')
            ->where('modulo', 'reportes')
            ->where('entidad', 'reporte_ingresos')
            ->where('accion', 'CONSULTAR')
            ->first();

        $this->assertNotNull($bitacora);
        $datos = json_decode((string) $bitacora->datos_nuevos, true);
        $this->assertSame('reportes_ingresos', $datos['contexto']['recurso']);
        $this->assertSame(2, $datos['contexto']['cantidad']);
    }

    public function test_daily_report_discounts_annulments_by_event_date(): void
    {
        $escenario = $this->escenarioReporte();
        $pagoId = $this->pagoPaquete($escenario, '200.00', 'efectivo');

        $this->anulacionFila($escenario, $pagoId, '200.00');

        DB::table('pago')->where('id', $pagoId)->update([
            'estado' => 'anulado',
            'anulado_en' => '2026-11-25 10:00:00',
            'anulado_por' => $escenario['user']->id,
            'motivo_anulacion' => 'Error de monto',
            'updated_at' => now(),
        ]);

        $response = $this->getJson(
            '/api/reportes/ingresos?tipo=diario&fecha=2026-11-25&sucursal_id='.$escenario['branch']->id,
        );

        $response->assertOk()
            ->assertJsonPath('data.resumen.bruto', '200.00')
            ->assertJsonPath('data.resumen.anulado', '200.00')
            ->assertJsonPath('data.resumen.neto', '0.00')
            ->assertJsonPath('data.anulaciones.cantidad', 1)
            ->assertJsonPath('data.anulaciones.monto', '200.00');

        $motivo = collect($response->json('data.anulaciones.por_motivo'))
            ->firstWhere('motivo_codigo', 'error_monto');

        $this->assertSame('200.00', $motivo['monto']);
    }

    public function test_daily_report_informs_pending_balances_without_discounting_them(): void
    {
        $escenario = $this->escenarioReporte();
        $inscripcionId = $this->inscripcionFila($escenario, [
            'fecha_inicio' => '2026-11-25',
            'monto_esperado' => '1000.00',
        ]);

        $this->pagoFila(
            $escenario['branch']->id,
            $escenario['paciente']->id,
            $escenario['tutor']->id,
            $escenario['user']->id,
            [
                'inscripcion_sala_id' => $inscripcionId,
                'monto' => '400.00',
                'monto_esperado_snapshot' => '1000.00',
                'saldo_resultante' => '600.00',
                'medio_pago' => 'efectivo',
                'fecha_pago' => '2026-11-25',
            ],
        );

        $response = $this->getJson(
            '/api/reportes/ingresos?tipo=diario&fecha=2026-11-25&sucursal_id='.$escenario['branch']->id,
        );

        $response->assertOk()
            ->assertJsonPath('data.resumen.neto', '400.00')
            ->assertJsonPath('data.resumen.saldos_pendientes.monto', '600.00')
            ->assertJsonPath('data.resumen.saldos_pendientes.cantidad', 1)
            ->assertJsonPath('data.saldos_pendientes.items.0.tipo_entidad', 'inscripcion_sala')
            ->assertJsonPath('data.saldos_pendientes.items.0.saldo', '600.00');

        $nombreEsperado = trim(implode(' ', array_filter([
            $escenario['paciente']->nombre,
            $escenario['paciente']->apellido_paterno,
            $escenario['paciente']->apellido_materno,
        ])));

        $this->assertSame(
            $nombreEsperado,
            $response->json('data.saldos_pendientes.items.0.paciente_nombre'),
        );
    }

    public function test_empty_day_returns_zeros_and_an_informative_payload(): void
    {
        $escenario = $this->escenarioReporte();

        $response = $this->getJson(
            '/api/reportes/ingresos?tipo=diario&fecha=2026-11-25&sucursal_id='.$escenario['branch']->id,
        );

        $response->assertOk()
            ->assertJsonPath('data.resumen.pagos_cantidad', 0)
            ->assertJsonPath('data.resumen.bruto', '0.00')
            ->assertJsonPath('data.resumen.neto', '0.00')
            ->assertJsonPath('data.resumen.saldos_pendientes.monto', '0.00');

        $this->assertCount(5, $response->json('data.por_concepto'));

        $material = collect($response->json('data.por_concepto'))
            ->firstWhere('concepto', 'venta_material');

        $this->assertNotNull($material);
        $this->assertFalse($material['disponible']);
        $this->assertSame('0.00', $material['neto']);
    }

    public function test_reception_cannot_read_a_branch_outside_its_scope(): void
    {
        $escenario = $this->escenarioReporte('recepcion');
        $otraSucursal = $this->branch();

        $this->getJson(
            '/api/reportes/ingresos?tipo=diario&fecha=2026-11-25&sucursal_id='.$otraSucursal->id,
        )
            ->assertStatus(403)
            ->assertJsonPath('code', 'REPORTE_SUCURSAL_NO_ACCESIBLE');
    }

    public function test_reception_cannot_read_consolidated_or_weekly_reports(): void
    {
        $escenario = $this->escenarioReporte('recepcion');

        $this->getJson('/api/reportes/ingresos?tipo=diario&fecha=2026-11-25')
            ->assertStatus(403)
            ->assertJsonPath('code', 'REPORTE_CONSOLIDADO_NO_PERMITIDO');

        $this->getJson(
            '/api/reportes/ingresos?tipo=semanal&semana=2026-11-25&sucursal_id='.$escenario['branch']->id,
        )
            ->assertStatus(403)
            ->assertJsonPath('code', 'REPORTE_TIPO_NO_PERMITIDO');
    }

    public function test_future_daily_date_is_rejected(): void
    {
        $escenario = $this->escenarioReporte();

        $this->getJson(
            '/api/reportes/ingresos?tipo=diario&fecha=2026-11-26&sucursal_id='.$escenario['branch']->id,
        )
            ->assertStatus(422)
            ->assertJsonPath('code', 'REPORTE_PERIODO_INVALIDO');
    }
}
