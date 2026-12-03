<?php

namespace Tests\Feature\Modules\Pagos;

use App\Modules\Pagos\Contracts\Ingresos\IngresosReporteContract;
use Tests\Feature\Modules\Reportes\ReportesTestCase;

final class IngresoReporteContratoTest extends ReportesTestCase
{
    public function test_payment_aggregates_and_entity_totals_are_consistent(): void
    {
        $escenario = $this->escenarioReporte('administracion');
        $paquete = $this->paqueteFila($escenario, [
            'fecha_inicio' => '2026-11-25',
            'monto_esperado' => '1000.00',
        ]);

        $this->pagoFila(
            $escenario['branch']->id,
            $escenario['paciente']->id,
            $escenario['tutor']->id,
            $escenario['user']->id,
            [
                'paquete_sesiones_id' => $paquete,
                'monto' => '400.00',
                'monto_esperado_snapshot' => '1000.00',
                'medio_pago' => 'efectivo',
                'fecha_pago' => '2026-11-25',
            ],
        );

        $this->pagoFila(
            $escenario['branch']->id,
            $escenario['paciente']->id,
            $escenario['tutor']->id,
            $escenario['user']->id,
            [
                'paquete_sesiones_id' => $paquete,
                'monto' => '100.00',
                'monto_esperado_snapshot' => '1000.00',
                'medio_pago' => 'qr',
                'referencia_pago' => 'QR-CONTRATO-1',
                'fecha_pago' => '2026-11-25',
            ],
        );

        $contrato = app(IngresosReporteContract::class);

        $pagos = $contrato->pagosAgrupados(
            [$escenario['branch']->id],
            '2026-11-25',
            '2026-11-25',
        );

        $this->assertCount(2, $pagos);
        $this->assertSame('400.00', $pagos[0]['monto']);
        $this->assertSame('100.00', $pagos[1]['monto']);
        $this->assertSame('paquete_sesiones', $pagos[0]['concepto']);

        $pagado = $contrato->pagadoPorEntidad(
            [['tipo' => 'paquete_sesiones', 'id' => $paquete]],
            '2026-11-25',
        );

        $this->assertSame('500.00', $pagado['paquete_sesiones:'.$paquete]);
    }

    public function test_annulments_are_grouped_by_local_event_date_and_medium(): void
    {
        $escenario = $this->escenarioReporte('administracion');
        $pago = $this->pagoPaquete($escenario, '200.00', 'efectivo');
        $this->anulacionFila($escenario, $pago, '200.00');

        $contrato = app(IngresosReporteContract::class);
        $anulaciones = $contrato->anulacionesAgrupadas(
            [$escenario['branch']->id],
            '2026-11-25',
            '2026-11-25',
            'America/La_Paz',
        );

        $this->assertCount(1, $anulaciones);
        $this->assertSame('2026-11-25', $anulaciones[0]['fecha']);
        $this->assertSame('efectivo', $anulaciones[0]['medio_pago']);
        $this->assertSame('error_monto', $anulaciones[0]['motivo_codigo']);
        $this->assertSame('200.00', $anulaciones[0]['monto']);
    }

    public function test_detail_filters_by_concept_and_medium(): void
    {
        $escenario = $this->escenarioReporte('administracion');
        $this->pagoPaquete($escenario, '100.00', 'efectivo');
        $this->pagoPaquete($escenario, '200.00', 'qr', '2026-11-25', [
            'referencia_pago' => 'QR-CONTRATO-2',
        ]);

        $contrato = app(IngresosReporteContract::class);
        $detalle = $contrato->detallePagos(
            [$escenario['branch']->id],
            [
                'desde' => '2026-11-25',
                'hasta' => '2026-11-25',
                'concepto' => 'paquete_sesiones',
                'medio_pago' => 'qr',
                'estado' => 'vigente',
            ],
            1,
            20,
        );

        $this->assertSame(1, $detalle->total());
        $this->assertSame('qr', $detalle->items()[0]['medio_pago']);
        $this->assertSame('paquete_sesiones', $detalle->items()[0]['concepto']);
    }

    public function test_media_catalog_contains_cash_and_qr(): void
    {
        $medios = app(IngresosReporteContract::class)->medios();

        $this->assertContains('efectivo', array_column($medios, 'codigo'));
        $this->assertContains('qr', array_column($medios, 'codigo'));
    }
}
