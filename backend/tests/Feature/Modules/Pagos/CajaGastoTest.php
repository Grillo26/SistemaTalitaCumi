<?php

namespace Tests\Feature\Modules\Pagos;

use App\Modules\Pagos\Models\CajaGasto;

final class CajaGastoTest extends CajaTestCase
{
    public function test_ca004_gasto_is_registered_with_catalog_motive_and_audited(): void
    {
        $escenario = $this->escenarioCaja();
        $this->abrirCaja($escenario)->assertCreated();

        $response = $this->registrarGasto($escenario, '30.00', [
            'comprobante' => 'Recibo interno 12',
            'clave_idempotencia' => 'gasto-auditado-01',
        ])->assertCreated()
            ->assertJsonPath('data.monto', '30.00')
            ->assertJsonPath('data.motivo_codigo', 'limpieza')
            ->assertJsonPath('data.estado', 'vigente')
            ->assertJsonPath('data.sin_respaldo', false);

        $this->assertDatabaseHas('caja_gasto', [
            'id' => $response->json('data.id'),
            'motivo_codigo' => 'limpieza',
            'monto' => '30.00',
            'estado' => 'vigente',
        ]);

        $bitacora = $this->bitacoraCaja()->where('accion', 'REGISTRAR_GASTO');
        $this->assertCount(1, $bitacora);
        $this->assertSame('gasto_caja', $bitacora->first()->entidad);
    }

    public function test_gasto_without_receipt_is_marked_as_without_support(): void
    {
        $escenario = $this->escenarioCaja();
        $this->abrirCaja($escenario)->assertCreated();

        $this->registrarGasto($escenario, '15.00', ['comprobante' => null])
            ->assertCreated()
            ->assertJsonPath('data.comprobante', null)
            ->assertJsonPath('data.sin_respaldo', true);
    }

    public function test_gasto_requires_open_cash(): void
    {
        $escenario = $this->escenarioCaja();

        $this->registrarGasto($escenario)
            ->assertStatus(409)
            ->assertJsonPath('code', 'CAJA_NO_ABIERTA');

        $this->abrirCaja($escenario)->assertCreated();
        $this->cerrarCaja($escenario, '200')->assertCreated();

        $this->registrarGasto($escenario)
            ->assertStatus(409)
            ->assertJsonPath('code', 'CASH_CLOSED');
    }

    public function test_gasto_validates_positive_amount_and_active_motive(): void
    {
        $escenario = $this->escenarioCaja();
        $this->abrirCaja($escenario)->assertCreated();

        $this->registrarGasto($escenario, '0')
            ->assertStatus(422)
            ->assertJsonPath('code', 'CAJA_MONTO_INVALIDO');

        $this->registrarGasto($escenario, '10.999')
            ->assertStatus(422)
            ->assertJsonPath('code', 'CAJA_MONTO_INVALIDO');

        $this->registrarGasto($escenario, '10', ['motivo_codigo' => 'inexistente'])
            ->assertStatus(422);
    }

    public function test_gasto_idempotency_replays_and_conflicts(): void
    {
        $escenario = $this->escenarioCaja();
        $this->abrirCaja($escenario)->assertCreated();

        $payload = [
            'sucursal_id' => $escenario['branch']->id,
            'fecha' => '2026-11-25',
            'motivo_codigo' => 'movilidad',
            'motivo' => 'Viaje al banco',
            'monto' => '20.00',
            'clave_idempotencia' => 'gasto-idem-01',
        ];

        $this->postJson('/api/pagos/caja/gastos', $payload)
            ->assertCreated()
            ->assertJsonPath('replay', false);

        $this->postJson('/api/pagos/caja/gastos', $payload)
            ->assertOk()
            ->assertJsonPath('replay', true);

        $this->postJson('/api/pagos/caja/gastos', array_merge($payload, ['monto' => '25.00']))
            ->assertStatus(409)
            ->assertJsonPath('code', 'CAJA_GASTO_IDEMPOTENCIA_CONFLICTO');

        $this->assertSame(1, CajaGasto::query()->count());
    }

    public function test_admin_annuls_gasto_with_motive_and_audit(): void
    {
        $escenario = $this->escenarioCaja();
        $this->abrirCaja($escenario)->assertCreated();
        $gasto = $this->registrarGasto($escenario, '30.00', ['clave_idempotencia' => 'gasto-anular-01'])->assertCreated();

        $admin = $this->actingAsRole('administracion');
        $this->withBranch($admin, $escenario['branch']);

        $this->postJson('/api/pagos/caja/gastos/'.$gasto->json('data.id').'/anular', [
            'motivo_anulacion' => 'Gasto cargado por error',
        ])->assertOk()
            ->assertJsonPath('data.estado', 'anulado')
            ->assertJsonPath('data.motivo_anulacion', 'Gasto cargado por error');

        $this->postJson('/api/pagos/caja/gastos/'.$gasto->json('data.id').'/anular', [
            'motivo_anulacion' => 'Otra vez',
        ])->assertStatus(409)->assertJsonPath('code', 'CAJA_GASTO_YA_ANULADO');

        $bitacora = $this->bitacoraCaja()->where('accion', 'ANULAR_GASTO');
        $this->assertCount(1, $bitacora);
        $this->assertSame('Gasto cargado por error', $bitacora->first()->motivo);
        $this->assertTrue((bool) $bitacora->first()->critico);
    }

    public function test_annulling_a_gasto_of_a_closed_cash_requires_reopening(): void
    {
        $escenario = $this->escenarioCaja();
        $this->abrirCaja($escenario)->assertCreated();
        $gasto = $this->registrarGasto($escenario, '30.00', ['clave_idempotencia' => 'gasto-cerrado-01'])->assertCreated();

        $admin = $this->actingAsRole('administracion');
        $this->withBranch($admin, $escenario['branch']);

        $this->cerrarCaja($escenario, '170.00', ['observaciones' => 'Cierre de prueba'])->assertCreated();

        $this->postJson('/api/pagos/caja/gastos/'.$gasto->json('data.id').'/anular', [
            'motivo_anulacion' => 'Prueba',
        ])->assertStatus(409)->assertJsonPath('code', 'CASH_CLOSED');
    }

    public function test_gasto_motive_catalog_is_available(): void
    {
        $escenario = $this->escenarioCaja();

        $codigos = collect(
            $this->getJson('/api/pagos/caja/gastos/motivos')->assertOk()->json('data')
        )->pluck('codigo')->all();

        $this->assertContains('limpieza', $codigos);
        $this->assertContains('movilidad', $codigos);
    }

    public function test_gasto_audit_failure_rolls_back(): void
    {
        $escenario = $this->escenarioCaja();
        $this->abrirCaja($escenario)->assertCreated();

        $this->crearTriggerFalloBitacoraGasto();

        $this->registrarGasto($escenario, '10.00', ['clave_idempotencia' => 'gasto-fail-01'])
            ->assertStatus(503)
            ->assertJsonPath('code', 'AUDIT_UNAVAILABLE');

        $this->assertSame(0, CajaGasto::query()->count());

        $this->quitarTriggerFalloBitacoraGasto();
    }

    private function crearTriggerFalloBitacoraGasto(): void
    {
        if (\Illuminate\Support\Facades\DB::getDriverName() === 'pgsql') {
            \Illuminate\Support\Facades\DB::unprepared(<<<'SQL'
                CREATE OR REPLACE FUNCTION fn_test_fallo_bitacora_caja() RETURNS trigger AS $$
                BEGIN
                    IF NEW.accion = 'REGISTRAR_GASTO' THEN RAISE EXCEPTION 'auditoría no disponible (prueba)'; END IF;
                    RETURN NEW;
                END;
                $$ LANGUAGE plpgsql;
                CREATE TRIGGER tg_test_fallo_bitacora_caja BEFORE INSERT ON bitacora
                FOR EACH ROW EXECUTE FUNCTION fn_test_fallo_bitacora_caja();
            SQL);

            return;
        }

        \Illuminate\Support\Facades\DB::unprepared("CREATE TRIGGER tg_test_fallo_bitacora_caja BEFORE INSERT ON bitacora WHEN NEW.accion = 'REGISTRAR_GASTO' BEGIN SELECT RAISE(ABORT, 'auditoria no disponible (prueba)'); END;");
    }

    private function quitarTriggerFalloBitacoraGasto(): void
    {
        if (\Illuminate\Support\Facades\DB::getDriverName() === 'pgsql') {
            \Illuminate\Support\Facades\DB::unprepared('DROP TRIGGER IF EXISTS tg_test_fallo_bitacora_caja ON bitacora');
            \Illuminate\Support\Facades\DB::unprepared('DROP FUNCTION IF EXISTS fn_test_fallo_bitacora_caja()');

            return;
        }

        \Illuminate\Support\Facades\DB::unprepared('DROP TRIGGER IF EXISTS tg_test_fallo_bitacora_caja');
    }
}
