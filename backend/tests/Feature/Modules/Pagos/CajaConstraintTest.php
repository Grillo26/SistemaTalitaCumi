<?php

namespace Tests\Feature\Modules\Pagos;

use App\Modules\Pagos\Models\Caja;
use App\Modules\Pagos\Models\CajaCierre;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Restricciones físicas de caja (08.03/RN-001, RN-004, RN-009, RNF-005).
 */
final class CajaConstraintTest extends CajaTestCase
{
    public function test_cash_is_unique_per_branch_and_date_on_every_driver(): void
    {
        $escenario = $this->escenarioCaja();
        $this->abrirCaja($escenario)->assertCreated();

        $this->expectException(QueryException::class);

        DB::table('caja')->insert([
            'sucursal_id' => $escenario['branch']->id,
            'fecha' => '2026-11-25',
            'monto_inicial' => '10.00',
            'estado' => 'abierta',
            'version' => 1,
            'abierta_por' => $escenario['user']->id,
            'abierta_en' => now(),
        ]);
    }

    public function test_postgresql_triggers_protect_cash_close_gasto_and_delivery(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Los triggers de inmutabilidad requieren PostgreSQL.');
        }

        $escenario = $this->escenarioCaja();
        $this->abrirCaja($escenario)->assertCreated();
        $gasto = $this->registrarGasto($escenario, '10.00', ['clave_idempotencia' => 'gasto-trigger-01'])->assertCreated();
        $cierre = $this->cerrarCaja($escenario, '190.00', ['observaciones' => 'Prueba'])->assertCreated()->json('data');

        $this->assertUpdateFails('caja', ['id' => Caja::query()->value('id')], ['monto_inicial' => '999.00']);
        $this->assertDeleteFails('caja', ['id' => Caja::query()->value('id')]);

        $this->assertUpdateFails('caja_cierre', ['id' => $cierre['id']], ['observaciones' => 'Cambio']);
        $this->assertDeleteFails('caja_cierre', ['id' => $cierre['id']]);

        $this->assertUpdateFails('caja_gasto', ['id' => $gasto->json('data.id')], ['monto' => '99.00']);
        $this->assertDeleteFails('caja_gasto', ['id' => $gasto->json('data.id')]);

        DB::table('caja_gasto')->where('id', $gasto->json('data.id'))->update([
            'estado' => 'anulado',
            'anulado_en' => now(),
            'anulado_por' => $escenario['user']->id,
            'motivo_anulacion' => 'Prueba de trigger',
        ]);

        $entregaId = DB::table('caja_cierre_entrega')->insertGetId([
            'cierre_id' => $cierre['id'],
            'tipo' => 'original',
            'usuario_id' => $escenario['user']->id,
            'entregado_en' => now(),
            'created_at' => now(),
        ]);

        $this->assertUpdateFails('caja_cierre_entrega', ['id' => $entregaId], ['ip' => '10.0.0.1']);
        $this->assertDeleteFails('caja_cierre_entrega', ['id' => $entregaId]);
    }

    /**
     * @param  array<string, mixed>  $where
     * @param  array<string, mixed>  $values
     */
    private function assertUpdateFails(string $table, array $where, array $values): void
    {
        try {
            DB::transaction(fn () => DB::table($table)->where($where)->update($values));
            $this->fail("Se esperaba que el trigger bloqueara el UPDATE de {$table}.");
        } catch (QueryException) {
            $this->addToAssertionCount(1);
        }
    }

    /**
     * @param  array<string, mixed>  $where
     */
    private function assertDeleteFails(string $table, array $where): void
    {
        try {
            DB::transaction(fn () => DB::table($table)->where($where)->delete());
            $this->fail("Se esperaba que el trigger bloqueara el DELETE de {$table}.");
        } catch (QueryException) {
            $this->addToAssertionCount(1);
        }
    }
}
