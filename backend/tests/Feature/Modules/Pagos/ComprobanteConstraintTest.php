<?php

namespace Tests\Feature\Modules\Pagos;

use App\Modules\Pagos\Models\Comprobante;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Garantías PostgreSQL de 08.02. Se omiten en SQLite.
 */
final class ComprobanteConstraintTest extends PagosTestCase
{
    public function test_postgresql_comprobante_is_immutable(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Trigger específico de PostgreSQL.');
        }

        $comprobante = $this->emitirComprobante();

        try {
            DB::transaction(fn () => DB::table('comprobante')->where('id', $comprobante->id)->update(['numero_visible' => 'OTRO']));
            $this->fail('Se permitió editar un comprobante.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('inmutables', $exception->getMessage());
        }

        try {
            DB::transaction(fn () => DB::table('comprobante')->where('id', $comprobante->id)->delete());
            $this->fail('Se permitió borrar un comprobante.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('inmutables', $exception->getMessage());
        }
    }

    public function test_postgresql_only_one_original_delivery_is_allowed(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Índice parcial específico de PostgreSQL.');
        }

        $comprobante = $this->emitirComprobante();
        DB::table('comprobante_entrega')->insert([
            'comprobante_id' => $comprobante->id,
            'tipo' => 'original',
            'usuario_id' => $comprobante->usuario_emision_id,
            'entregado_en' => now(),
            'created_at' => now(),
        ]);

        $this->expectException(QueryException::class);

        DB::table('comprobante_entrega')->insert([
            'comprobante_id' => $comprobante->id,
            'tipo' => 'original',
            'usuario_id' => $comprobante->usuario_emision_id,
            'entregado_en' => now(),
            'created_at' => now(),
        ]);
    }

    public function test_postgresql_only_one_receipt_per_payment_and_type(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Unique específico de PostgreSQL.');
        }

        $comprobante = $this->emitirComprobante();

        $this->expectException(QueryException::class);

        DB::table('comprobante')->insert([
            'tipo' => 'pago',
            'pago_id' => $comprobante->pago_id,
            'sucursal_id' => $comprobante->sucursal_id,
            'paciente_id' => $comprobante->paciente_id,
            'numero_correlativo' => 'OTRO',
            'numero_visible' => 'OTRO',
            'fecha_emision' => now(),
            'usuario_emision_id' => $comprobante->usuario_emision_id,
            'contenido' => json_encode(['x' => 1]),
            'created_at' => now(),
        ]);
    }

    private function emitirComprobante(): Comprobante
    {
        $escenario = $this->escenarioPaquete('recepcion');
        $this->usarEntidadesFake();
        $paquete = $this->paqueteFila($escenario);
        $pagoId = (int) $this->registrar($paquete, [$this->efectivo('100')])->json('data.lineas.0.id');

        return $this->comprobanteDePago($pagoId);
    }
}
