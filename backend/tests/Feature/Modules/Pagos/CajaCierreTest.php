<?php

namespace Tests\Feature\Modules\Pagos;

use App\Modules\Pagos\Models\Caja;
use App\Modules\Pagos\Models\CajaCierre;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class CajaCierreTest extends CajaTestCase
{
    public function test_ca005_close_with_difference_requires_observations_and_records_it(): void
    {
        $escenario = $this->escenarioPaquete('recepcion');
        $paquete = $this->paqueteFila($escenario);
        $this->abrirCaja($escenario, '200.00')->assertCreated();

        $this->pagoFila($escenario['branch']->id, $escenario['paciente']->id, $escenario['tutor']->id, $escenario['user']->id, [
            'paquete_sesiones_id' => $paquete,
            'numero_correlativo' => 'T-000101',
            'monto' => '300.00',
            'monto_esperado_snapshot' => '1000.00',
            'medio_pago' => 'efectivo',
        ]);

        $this->cerrarCaja($escenario, '480.00')
            ->assertStatus(422)
            ->assertJsonPath('code', 'CAJA_OBSERVACIONES_REQUERIDAS');

        $this->cerrarCaja($escenario, '480.00', ['observaciones' => 'Faltaron Bs 20'])
            ->assertCreated()
            ->assertJsonPath('data.diferencia', '-20.00')
            ->assertJsonPath('data.esperado_efectivo', '500.00')
            ->assertJsonPath('data.monto_contado', '480.00')
            ->assertJsonPath('data.version', 1);

        $this->assertDatabaseHas('caja', [
            'sucursal_id' => $escenario['branch']->id,
            'estado' => 'cerrada',
            'diferencia' => '-20.00',
            'version' => 2,
        ]);

        $bitacora = $this->bitacoraCaja()->where('accion', 'CERRAR');
        $this->assertCount(1, $bitacora);
        $this->assertTrue((bool) $bitacora->first()->critico);

        $this->getJson('/api/pagos/caja/dia?sucursal_id='.$escenario['branch']->id.'&fecha=2026-11-25')
            ->assertOk()
            ->assertJsonPath('data.estado_dia', 'cerrada')
            ->assertJsonPath('data.caja.diferencia', '-20.00')
            ->assertJsonPath('data.ultimo_cierre.version', 1)
            ->assertJsonPath('data.puede_operar', false);
    }

    public function test_close_with_zero_difference_does_not_require_observations(): void
    {
        $escenario = $this->escenarioCaja();
        $this->abrirCaja($escenario, '200.00')->assertCreated();

        $this->cerrarCaja($escenario, '200.00')
            ->assertCreated()
            ->assertJsonPath('data.diferencia', '0.00')
            ->assertJsonPath('data.observaciones', null);
    }

    public function test_difference_above_threshold_requires_explicit_confirmation(): void
    {
        $escenario = $this->escenarioCaja();
        $this->abrirCaja($escenario, '200.00')->assertCreated();

        $this->cerrarCaja($escenario, '130.00', ['observaciones' => 'Diferencia a confirmar'])
            ->assertStatus(422)
            ->assertJsonPath('code', 'CAJA_DIFERENCIA_CONFIRMACION');

        $this->cerrarCaja($escenario, '130.00', [
            'observaciones' => 'Diferencia considerable revisada',
            'confirmar_diferencia' => true,
        ])->assertCreated()->assertJsonPath('data.diferencia', '-70.00');
    }

    public function test_version_conflict_and_already_closed_are_blocked(): void
    {
        $escenario = $this->escenarioCaja();
        $this->abrirCaja($escenario, '200.00')->assertCreated();

        $this->postJson('/api/pagos/caja/cerrar', [
            'sucursal_id' => $escenario['branch']->id,
            'fecha' => '2026-11-25',
            'version' => 99,
            'monto_contado' => '200.00',
        ])->assertStatus(409)->assertJsonPath('code', 'CAJA_VERSION_CONFLICTO');

        $this->cerrarCaja($escenario, '200.00')->assertCreated();

        $this->cerrarCaja($escenario, '200.00')
            ->assertStatus(409)
            ->assertJsonPath('code', 'CAJA_YA_CERRADA');
    }

    public function test_preview_calculates_difference_on_the_backend(): void
    {
        $escenario = $this->escenarioCaja();
        $this->abrirCaja($escenario, '200.00')->assertCreated();

        $this->getJson('/api/pagos/caja/cierre/preview?sucursal_id='.$escenario['branch']->id.'&fecha=2026-11-25&monto_contado=180.50')
            ->assertOk()
            ->assertJsonPath('data.totales.esperado_efectivo', '200.00')
            ->assertJsonPath('data.calculo.diferencia', '-19.50')
            ->assertJsonPath('data.calculo.requiere_observaciones', true)
            ->assertJsonPath('data.calculo.requiere_confirmacion', false);
    }

    public function test_reopen_preserves_previous_close_and_new_close_replaces_it(): void
    {
        $escenario = $this->escenarioPaquete('recepcion');
        $paquete = $this->paqueteFila($escenario);
        $this->abrirCaja($escenario, '200.00')->assertCreated();

        $this->pagoFila($escenario['branch']->id, $escenario['paciente']->id, $escenario['tutor']->id, $escenario['user']->id, [
            'paquete_sesiones_id' => $paquete,
            'numero_correlativo' => 'T-000111',
            'monto' => '300.00',
            'monto_esperado_snapshot' => '1000.00',
            'medio_pago' => 'efectivo',
        ]);

        $primerCierre = $this->cerrarCaja($escenario, '500.00')->assertCreated();
        $primerId = (int) $primerCierre->json('data.id');

        $admin = $this->actingAsRole('administracion');
        $this->withBranch($admin, $escenario['branch']);

        $this->postJson('/api/pagos/caja/reabrir', [
            'sucursal_id' => $escenario['branch']->id,
            'fecha' => '2026-11-25',
            'version' => 2,
            'motivo' => 'Se registró un pago después del cierre',
        ])->assertOk()
            ->assertJsonPath('data.estado', 'abierta')
            ->assertJsonPath('data.version', 3)
            ->assertJsonPath('data.monto_contado', null)
            ->assertJsonPath('data.reabierta_por', $admin->id);

        $this->assertDatabaseCount('caja_cierre', 1);
        $this->assertDatabaseHas('caja_cierre', ['id' => $primerId, 'version' => 1]);

        $segundoCierre = $this->cerrarCaja($escenario, '500.00')->assertCreated();
        $this->assertSame(2, (int) $segundoCierre->json('data.version'));
        $this->assertSame($primerId, (int) $segundoCierre->json('data.reemplaza_a_id'));
        $this->assertDatabaseCount('caja_cierre', 2);

        $this->getJson('/api/pagos/caja/cierres?sucursal_id='.$escenario['branch']->id)
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.estado', 'vigente')
            ->assertJsonPath('data.1.estado', 'reemplazado');

        $this->getJson('/api/pagos/caja/cierres/'.$primerId)
            ->assertOk()
            ->assertJsonPath('data.reemplazado', true)
            ->assertJsonPath('data.reemplazado_por.version', 2)
            ->assertJsonPath('data.contenido.version', 1);

        $this->assertCount(1, $this->bitacoraCaja()->where('accion', 'REABRIR'));
    }

    public function test_reopen_requires_admin_permission_and_reason(): void
    {
        $escenario = $this->escenarioCaja();
        $this->abrirCaja($escenario)->assertCreated();
        $this->cerrarCaja($escenario, '200.00')->assertCreated();

        $this->postJson('/api/pagos/caja/reabrir', [
            'sucursal_id' => $escenario['branch']->id,
            'fecha' => '2026-11-25',
            'version' => 2,
            'motivo' => '',
        ])->assertForbidden();

        $admin = $this->actingAsRole('administracion');
        $this->withBranch($admin, $escenario['branch']);

        $this->postJson('/api/pagos/caja/reabrir', [
            'sucursal_id' => $escenario['branch']->id,
            'fecha' => '2026-11-25',
            'version' => 2,
            'motivo' => '',
        ])->assertStatus(422);
    }

    public function test_alert_lists_open_cash_from_previous_days(): void
    {
        $escenario = $this->escenarioCaja();
        $this->abrirCaja($escenario, '100.00')->assertCreated();

        DB::table('caja')->insert([
            'sucursal_id' => $escenario['branch']->id,
            'fecha' => '2026-11-24',
            'monto_inicial' => '80.00',
            'estado' => 'abierta',
            'version' => 1,
            'abierta_por' => $escenario['user']->id,
            'abierta_en' => now()->subDay(),
        ]);

        $alertas = $this->getJson('/api/pagos/caja/alertas')->assertOk()->json('data');

        $this->assertCount(1, $alertas);
        $this->assertSame('2026-11-24', $alertas[0]['fecha']);
        $this->assertSame('Caja de un día anterior sin cerrar.', $alertas[0]['motivo']);
    }

    public function test_threshold_comes_from_the_configuration_parameter(): void
    {
        $escenario = $this->escenarioCaja();
        $this->abrirCaja($escenario, '200.00')->assertCreated();

        DB::table('configuracion')->where('clave', 'caja.diferencia_umbral')->update(['valor' => '10']);
        Cache::flush();

        $this->cerrarCaja($escenario, '180.00', ['observaciones' => 'Diferencia sobre el umbral configurado'])
            ->assertStatus(422)
            ->assertJsonPath('code', 'CAJA_DIFERENCIA_CONFIRMACION')
            ->assertJsonPath('umbral', '10');
    }

    public function test_alert_lists_today_after_the_configured_closing_time(): void
    {
        $escenario = $this->escenarioCaja();
        $this->abrirCaja($escenario, '100.00')->assertCreated();

        Carbon::setTestNow(Carbon::parse('2026-11-25 20:00:00'));
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-11-25 20:00:00'));

        $alertas = $this->getJson('/api/pagos/caja/alertas')->assertOk()->json('data');

        $this->assertCount(1, $alertas);
        $this->assertSame('2026-11-25', $alertas[0]['fecha']);
        $this->assertSame('Caja del día abierta después de la hora de cierre.', $alertas[0]['motivo']);
    }

    public function test_cash_constraints_prevent_deletion_and_snapshot_mutation(): void
    {
        $escenario = $this->escenarioCaja();
        $this->abrirCaja($escenario)->assertCreated();
        $caja = Caja::query()->firstOrFail();

        $this->deleteJson('/api/pagos/caja/'.$caja->id)
            ->assertStatus(409)
            ->assertJsonPath('code', 'CAJA_DELETE_NOT_ALLOWED');

        $cierre = $this->cerrarCaja($escenario, '200.00')->assertCreated()->json('data');

        $this->deleteJson('/api/pagos/caja/cierres/'.$cierre['id'])
            ->assertStatus(409)
            ->assertJsonPath('code', 'CIERRE_DELETE_NOT_ALLOWED');

        $this->expectException(\LogicException::class);
        CajaCierre::query()->findOrFail($cierre['id'])->update(['observaciones' => 'cambio']);
    }
}
