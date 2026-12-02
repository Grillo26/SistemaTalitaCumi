<?php

namespace Tests\Feature\Modules\Pagos;

use App\Modules\Pagos\Models\Caja;
use App\Modules\Pagos\Queries\Caja\CajaTotalesQuery;

final class CajaAgregacionTest extends CajaTestCase
{
    public function test_ca003_payments_are_aggregated_by_medium_and_anulled_by_payment_date(): void
    {
        $escenario = $this->escenarioPaquete('recepcion');
        $paquete = $this->paqueteFila($escenario);
        $this->abrirCaja($escenario, '200.00')->assertCreated();

        $base = [
            'paquete_sesiones_id' => $paquete,
            'monto' => '100.00',
            'monto_esperado_snapshot' => '1000.00',
        ];

        $primero = $this->pagoFila($escenario['branch']->id, $escenario['paciente']->id, $escenario['tutor']->id, $escenario['user']->id, $base + ['numero_correlativo' => 'T-000001']);
        $this->pagoFila($escenario['branch']->id, $escenario['paciente']->id, $escenario['tutor']->id, $escenario['user']->id, $base + ['numero_correlativo' => 'T-000002']);
        $this->pagoFila($escenario['branch']->id, $escenario['paciente']->id, $escenario['tutor']->id, $escenario['user']->id, $base + ['numero_correlativo' => 'T-000003']);
        $this->pagoFila(
            $escenario['branch']->id,
            $escenario['paciente']->id,
            $escenario['tutor']->id,
            $escenario['user']->id,
            [
                'paquete_sesiones_id' => $paquete,
                'numero_correlativo' => 'T-000004',
                'medio_pago' => 'qr',
                'referencia_pago' => 'QR-123',
                'monto' => '50.00',
                'monto_esperado_snapshot' => '1000.00',
            ],
        );

        $this->anularPagoDirecto($primero, $escenario['user']->id);
        // La anulación se atribuye por fecha_pago, no por anulado_en.
        $this->getJson('/api/pagos/caja/dia?sucursal_id='.$escenario['branch']->id.'&fecha=2026-11-25')
            ->assertOk()
            ->assertJsonPath('data.estado_dia', 'abierta')
            ->assertJsonPath('data.totales.efectivo_bruto', '300.00')
            ->assertJsonPath('data.totales.efectivo_anulado', '100.00')
            ->assertJsonPath('data.totales.efectivo_neto', '200.00')
            ->assertJsonPath('data.totales.qr_bruto', '50.00')
            ->assertJsonPath('data.totales.qr_anulado', '0.00')
            ->assertJsonPath('data.totales.gastos_total', '0.00')
            ->assertJsonPath('data.totales.esperado_efectivo', '400.00');
    }

    public function test_canonical_formula_does_not_discount_cancellation_twice(): void
    {
        $escenario = $this->escenarioPaquete('recepcion');
        $paquete = $this->paqueteFila($escenario);
        $this->abrirCaja($escenario, '200.00')->assertCreated();

        $ids = [];

        foreach (['T-000011', 'T-000012', 'T-000013'] as $numero) {
            $ids[] = $this->pagoFila($escenario['branch']->id, $escenario['paciente']->id, $escenario['tutor']->id, $escenario['user']->id, [
                'paquete_sesiones_id' => $paquete,
                'numero_correlativo' => $numero,
                'monto' => '100.00',
                'monto_esperado_snapshot' => '1000.00',
                'medio_pago' => 'efectivo',
            ]);
        }

        $this->anularPagoDirecto($ids[0], $escenario['user']->id);

        $caja = Caja::query()->firstOrFail();
        $totales = app(CajaTotalesQuery::class)(
            $escenario['branch']->id,
            '2026-11-25',
            (string) $caja->monto_inicial,
            (int) $caja->id,
        );

        $this->assertSame('300.00', $totales->efectivoBruto);
        $this->assertSame('100.00', $totales->efectivoAnulado);
        $this->assertSame('200.00', $totales->efectivoNeto);
        $this->assertSame('400.00', $totales->esperadoEfectivo);
    }

    public function test_gastos_reduce_expected_cash_and_cancelled_gastos_do_not(): void
    {
        $escenario = $this->escenarioPaquete('recepcion');
        $paquete = $this->paqueteFila($escenario);
        $this->abrirCaja($escenario, '200.00')->assertCreated();

        $this->pagoFila($escenario['branch']->id, $escenario['paciente']->id, $escenario['tutor']->id, $escenario['user']->id, [
            'paquete_sesiones_id' => $paquete,
            'numero_correlativo' => 'T-000021',
            'monto' => '100.00',
            'monto_esperado_snapshot' => '1000.00',
            'medio_pago' => 'efectivo',
        ]);

        $gasto = $this->registrarGasto($escenario, '30.00')->assertCreated();

        $this->getJson('/api/pagos/caja/dia?sucursal_id='.$escenario['branch']->id.'&fecha=2026-11-25')
            ->assertJsonPath('data.totales.gastos_total', '30.00')
            ->assertJsonPath('data.totales.esperado_efectivo', '270.00');

        $admin = $this->actingAsRole('administracion');
        $this->withBranch($admin, $escenario['branch']);

        $this->postJson('/api/pagos/caja/gastos/'.$gasto->json('data.id').'/anular', [
            'motivo_anulacion' => 'Se registró dos veces',
        ])->assertOk()->assertJsonPath('data.estado', 'anulado');

        $this->getJson('/api/pagos/caja/dia?sucursal_id='.$escenario['branch']->id.'&fecha=2026-11-25')
            ->assertJsonPath('data.totales.gastos_total', '0.00')
            ->assertJsonPath('data.totales.esperado_efectivo', '300.00');
    }

    public function test_qr_does_not_enter_expected_cash(): void
    {
        $escenario = $this->escenarioPaquete('recepcion');
        $paquete = $this->paqueteFila($escenario);
        $this->abrirCaja($escenario, '100.00')->assertCreated();

        $this->pagoFila($escenario['branch']->id, $escenario['paciente']->id, $escenario['tutor']->id, $escenario['user']->id, [
            'paquete_sesiones_id' => $paquete,
            'numero_correlativo' => 'T-000031',
            'monto' => '80.00',
            'monto_esperado_snapshot' => '1000.00',
            'medio_pago' => 'qr',
            'referencia_pago' => 'QR-31',
        ]);

        $this->getJson('/api/pagos/caja/dia?sucursal_id='.$escenario['branch']->id.'&fecha=2026-11-25')
            ->assertJsonPath('data.totales.qr_neto', '80.00')
            ->assertJsonPath('data.totales.esperado_efectivo', '100.00');
    }
}
