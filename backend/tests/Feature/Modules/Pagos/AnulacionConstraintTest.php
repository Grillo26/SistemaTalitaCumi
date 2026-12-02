<?php

namespace Tests\Feature\Modules\Pagos;

use App\Modules\Pagos\Models\Pago;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * [08.04/RF-011, RN-008, RNF-005] Restricciones PostgreSQL de la anulación:
 * único por pago, inmutabilidad y trigger del pago.
 */
final class AnulacionConstraintTest extends AnulacionTestCase
{
    public function test_pago_anulacion_is_unique_per_payment_and_immutable(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Las restricciones de PostgreSQL se prueban en pgsql.');
        }

        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario);
        $pago = $this->pagoApi($escenario, $paquete, '100');
        $this->anular($pago)->assertCreated();

        $anulacion = (array) DB::table('pago_anulacion')->where('pago_id', $pago)->firstOrFail();
        unset($anulacion['id'], $anulacion['created_at']);

        $this->assertQueryFails(static function () use ($anulacion): void {
            DB::table('pago_anulacion')->insert($anulacion);
        }, 'pago_anulacion_pago_id_unique');

        $id = (int) DB::table('pago_anulacion')->where('pago_id', $pago)->value('id');

        $this->assertQueryFails(static function () use ($id): void {
            DB::table('pago_anulacion')->where('id', $id)->update(['saldo_antes' => '1.00']);
        }, 'inmutables');

        $this->assertQueryFails(static function () use ($id): void {
            DB::table('pago_anulacion')->where('id', $id)->delete();
        }, 'inmutables');

        $this->assertQueryFails(static function () use ($pago): void {
            DB::table('pago')->where('id', $pago)->update(['monto' => '999.00']);
        }, 'inmutables');

        $this->assertSame('anulado', Pago::query()->findOrFail($pago)->estado->value);
    }

    private function assertQueryFails(callable $callback, string $mensaje): void
    {
        DB::beginTransaction();

        try {
            $callback();
            $this->fail('La operación debió ser rechazada por la base de datos.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString($mensaje, $exception->getMessage());
        } finally {
            DB::rollBack();
        }
    }
}
