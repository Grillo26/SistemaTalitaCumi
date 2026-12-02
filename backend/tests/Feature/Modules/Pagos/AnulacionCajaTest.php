<?php

namespace Tests\Feature\Modules\Pagos;

use App\Modules\Pagos\Enums\EstadoCaja;
use App\Modules\Pagos\Enums\EstadoPago;
use App\Modules\Pagos\Models\Caja;
use App\Modules\Pagos\Models\Pago;
use Illuminate\Support\Facades\DB;

/**
 * [08.04/RF-005, RF-006, RN-005] Imputación a caja y fórmula canónica.
 */
final class AnulacionCajaTest extends AnulacionTestCase
{
    public function test_same_day_annulment_reduces_the_open_cash_once(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario);
        $this->abrirCaja($escenario, '200.00')->assertCreated();

        $this->pagoApi($escenario, $paquete, '100');
        $this->pagoApi($escenario, $paquete, '100');
        $tercero = $this->pagoApi($escenario, $paquete, '100');

        $this->preview($tercero)
            ->assertOk()
            ->assertJsonPath('data.efecto.fecha_imputacion', '2026-11-25')
            ->assertJsonPath('data.efecto.es_ajuste', false)
            ->assertJsonPath('data.efecto.caja_estado', 'abierta');

        $this->anular($tercero)->assertCreated();

        $this->getJson('/api/pagos/caja/dia?sucursal_id='.$escenario['branch']->id.'&fecha=2026-11-25')
            ->assertOk()
            ->assertJsonPath('data.totales.efectivo_bruto', '300.00')
            ->assertJsonPath('data.totales.efectivo_anulado', '100.00')
            ->assertJsonPath('data.totales.efectivo_neto', '200.00')
            ->assertJsonPath('data.totales.efectivo_ajustes', '0.00')
            ->assertJsonPath('data.totales.esperado_efectivo', '400.00')
            ->assertJsonPath('data.totales.anulaciones_cantidad', 1)
            ->assertJsonPath('data.totales.ajustes_cantidad', 0)
            ->assertJsonPath('data.totales.pagos_anulados', 1);
    }

    public function test_previous_day_with_closed_cash_is_imputed_today_as_adjustment(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario);
        $pagoAyer = $this->pagoAyer($escenario, $paquete, '100');

        $this->abrirCaja($escenario, '100.00')->assertCreated();

        $this->preview($pagoAyer)
            ->assertOk()
            ->assertJsonPath('data.efecto.fecha_imputacion', '2026-11-25')
            ->assertJsonPath('data.efecto.es_ajuste', true)
            ->assertJsonPath('data.efecto.caja_estado', 'abierta');

        $this->anular($pagoAyer)->assertCreated();

        $this->getJson('/api/pagos/caja/dia?sucursal_id='.$escenario['branch']->id.'&fecha=2026-11-25')
            ->assertOk()
            ->assertJsonPath('data.totales.efectivo_bruto', '0.00')
            ->assertJsonPath('data.totales.efectivo_anulado', '100.00')
            ->assertJsonPath('data.totales.efectivo_ajustes', '100.00')
            ->assertJsonPath('data.totales.esperado_efectivo', '0.00')
            ->assertJsonPath('data.totales.ajustes_cantidad', 1)
            ->assertJsonPath('data.ajustes_anulacion.0.monto', '100.00')
            ->assertJsonPath('data.ajustes_anulacion.0.es_ajuste', true);

        // El día original conserva su bruto y no descuenta la anulación imputada a hoy.
        $this->getJson('/api/pagos/caja/dia?sucursal_id='.$escenario['branch']->id.'&fecha=2026-11-24')
            ->assertOk()
            ->assertJsonPath('data.estado_dia', 'cerrada')
            ->assertJsonPath('data.totales.efectivo_bruto', '100.00')
            ->assertJsonPath('data.totales.efectivo_anulado', '0.00')
            ->assertJsonPath('data.totales.esperado_efectivo', '100.00');
    }

    public function test_qr_adjustment_only_changes_qr_and_not_expected_cash(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario);
        $pagoAyer = $this->pagoAyer($escenario, $paquete, '50', qr: true);

        $this->abrirCaja($escenario, '100.00')->assertCreated();
        $this->anular($pagoAyer)->assertCreated();

        $this->getJson('/api/pagos/caja/dia?sucursal_id='.$escenario['branch']->id.'&fecha=2026-11-25')
            ->assertOk()
            ->assertJsonPath('data.totales.efectivo_anulado', '0.00')
            ->assertJsonPath('data.totales.qr_anulado', '50.00')
            ->assertJsonPath('data.totales.qr_ajustes', '50.00')
            ->assertJsonPath('data.totales.esperado_efectivo', '100.00');
    }

    public function test_closed_target_cash_blocks_the_annulment_with_409(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario);
        $pagoAyer = $this->pagoAyer($escenario, $paquete, '100');

        $this->abrirCaja($escenario, '100.00')->assertCreated();
        $this->cerrarCaja($escenario, '100.00')->assertCreated();

        $this->preview($pagoAyer)
            ->assertOk()
            ->assertJsonPath('data.efecto.caja_estado', 'cerrada')
            ->assertJsonPath('data.efecto.bloqueo.codigo', 'CASH_CLOSED');

        $hash = $this->preview($pagoAyer)->json('data.efecto_hash');
        $this->assertNull($hash);

        $this->anular($pagoAyer, 'error_monto', null, str_repeat('c', 64))
            ->assertStatus(409)
            ->assertJsonPath('code', 'CASH_CLOSED')
            ->assertJsonPath('accion_sugerida', 'REABRIR_CAJA');

        $this->assertSame(EstadoPago::VIGENTE, Pago::query()->findOrFail($pagoAyer)->estado);
        $this->assertSame(0, DB::table('pago_anulacion')->where('pago_id', $pagoAyer)->count());
    }

    public function test_payment_from_a_day_without_cash_is_imputed_to_that_day(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario);
        $pagoAyer = $this->pagoAyer($escenario, $paquete, '100', cerrarCaja: false, abrirCaja: false);

        $this->preview($pagoAyer)
            ->assertOk()
            ->assertJsonPath('data.efecto.fecha_imputacion', '2026-11-24')
            ->assertJsonPath('data.efecto.es_ajuste', false)
            ->assertJsonPath('data.efecto.caja_estado', 'sin_caja');

        $this->anular($pagoAyer)->assertCreated();

        $this->getJson('/api/pagos/caja/dia?sucursal_id='.$escenario['branch']->id.'&fecha=2026-11-24')
            ->assertOk()
            ->assertJsonPath('data.totales.efectivo_bruto', '100.00')
            ->assertJsonPath('data.totales.efectivo_anulado', '100.00')
            ->assertJsonPath('data.totales.esperado_efectivo', '0.00');
    }

    public function test_effect_changed_between_preview_and_confirmation_returns_new_effect(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario);
        $pagoAyer = $this->pagoAyer($escenario, $paquete, '100', cerrarCaja: false, abrirCaja: false);

        $hashViejo = $this->preview($pagoAyer)->assertOk()->json('data.efecto_hash');
        $this->assertIsString($hashViejo);

        // La caja del día original aparece cerrada: el efecto cambia a ajuste de hoy.
        Caja::query()->create([
            'sucursal_id' => $escenario['branch']->id,
            'fecha' => '2026-11-24',
            'monto_inicial' => '0.00',
            'estado' => EstadoCaja::CERRADA->value,
            'version' => 1,
            'abierta_por' => $escenario['user']->id,
            'cerrada_por' => $escenario['user']->id,
            'abierta_en' => now(),
            'cerrada_en' => now(),
            'monto_contado' => '100.00',
            'diferencia' => '0.00',
        ]);
        $this->abrirCaja($escenario, '50.00')->assertCreated();

        $response = $this->postJson('/api/pagos/'.$pagoAyer.'/anulacion', [
            'motivo_id' => $this->motivo('error_monto'),
            'efecto_hash' => $hashViejo,
        ])
            ->assertStatus(409)
            ->assertJsonPath('code', 'ANULACION_EFECTO_CAMBIADO')
            ->assertJsonPath('efecto.es_ajuste', true)
            ->assertJsonPath('efecto.fecha_imputacion', '2026-11-25');

        $nuevoHash = $response->json('efecto_hash');
        $this->assertIsString($nuevoHash);
        $this->assertNotSame($hashViejo, $nuevoHash);

        $this->postJson('/api/pagos/'.$pagoAyer.'/anulacion', [
            'motivo_id' => $this->motivo('error_monto'),
            'efecto_hash' => $nuevoHash,
        ])->assertCreated();

        $this->assertSame(EstadoPago::ANULADO, Pago::query()->findOrFail($pagoAyer)->estado);
    }

    public function test_closing_today_after_the_adjustment_keeps_it_in_the_snapshot(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario);
        $pagoAyer = $this->pagoAyer($escenario, $paquete, '100');

        $this->abrirCaja($escenario, '100.00')->assertCreated();
        $this->anular($pagoAyer)->assertCreated();

        $cierre = $this->cerrarCaja($escenario, '0.00')->assertCreated()->json('data');

        $this->assertSame('100.00', $cierre['efectivo_anulado']);
        $this->assertSame('100.00', $cierre['efectivo_ajustes']);
        $this->assertSame('0.00', $cierre['esperado_efectivo']);
        $this->assertSame(1, $cierre['ajustes_cantidad']);

        $detalle = $this->getJson('/api/pagos/caja/cierres/'.$cierre['id'])->assertOk()->json('data');
        $this->assertCount(1, $detalle['contenido']['ajustes_anulacion']);
    }

    private function pagoAyer(
        array $escenario,
        int $paquete,
        string $monto,
        bool $qr = false,
        bool $cerrarCaja = true,
        bool $abrirCaja = true,
    ): int {
        if ($abrirCaja) {
            Caja::query()->create([
                'sucursal_id' => $escenario['branch']->id,
                'fecha' => '2026-11-24',
                'monto_inicial' => '0.00',
                'estado' => EstadoCaja::ABIERTA->value,
                'version' => 1,
                'abierta_por' => $escenario['user']->id,
                'abierta_en' => now(),
            ]);
        }

        $this->usarEntidadesFake();
        $linea = $qr ? $this->qr($monto, 'QR-AJUSTE-0001') : $this->efectivo($monto);
        $pago = (int) $this->registrar($paquete, [$linea], ['fecha_pago' => '2026-11-24'])
            ->assertCreated()
            ->json('data.lineas.0.id');

        if ($cerrarCaja) {
            $this->postJson('/api/pagos/caja/cerrar', [
                'sucursal_id' => $escenario['branch']->id,
                'fecha' => '2026-11-24',
                'version' => 1,
                'monto_contado' => $qr ? '0.00' : $monto,
            ])->assertCreated();
        }

        return $pago;
    }
}
