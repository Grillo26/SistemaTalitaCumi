<?php

namespace Tests\Feature\Modules\Pagos;

use App\Modules\Organizacion\Models\Branch;
use App\Modules\Pagos\Contracts\Caja\CajaOperativaContract;
use App\Modules\Pagos\Enums\EstadoCaja;
use App\Modules\Pagos\Enums\EstadoCajaDia;
use App\Modules\Pagos\Models\Caja;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Concurrencia real entre el cierre (bloqueo exclusivo) y el registro de un
 * pago (bloqueo compartido) en PostgreSQL (08.03/RF-014, RT-001).
 */
final class CajaConcurrencyTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('La concurrencia de bloqueos requiere PostgreSQL.');
        }

        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00'));
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-11-25 10:00:00'));
        $this->seed();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();

        // DatabaseMigrations revierte el esquema al destruir la aplicación.
        // RefreshDatabase usa una bandera estática por proceso: hay que
        // invalidarla para que la siguiente clase vuelva a migrar.
        RefreshDatabaseState::$migrated = false;

        parent::tearDown();
    }

    public function test_close_lock_blocks_a_payment_gate_until_it_is_released(): void
    {
        $branch = Branch::factory()->create(['activo' => true]);
        $caja = Caja::query()->create([
            'sucursal_id' => $branch->id,
            'fecha' => '2026-11-25',
            'monto_inicial' => '0.00',
            'estado' => EstadoCaja::ABIERTA->value,
            'version' => 1,
            'abierta_por' => DB::table('users')->insertGetId([
                'name' => 'Cajero',
                'email' => 'cajero-'.uniqid().'@example.test',
                'password' => bcrypt('secret'),
                'activo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]),
            'abierta_en' => now(),
        ]);

        config(['database.connections.pgsql_lock' => config('database.connections.pgsql')]);
        DB::purge('pgsql_lock');
        $lock = DB::connection('pgsql_lock');
        $lock->beginTransaction();
        $lock->table('caja')->where('id', $caja->id)->lockForUpdate()->first();

        DB::statement("SET lock_timeout = '200ms'");

        try {
            DB::transaction(function () use ($branch): void {
                app(CajaOperativaContract::class)->asegurarPermitePago((int) $branch->id, '2026-11-25');
            });

            $this->fail('El pago no debió obtener el bloqueo compartido mientras el cierre tenía el exclusivo.');
        } catch (\Illuminate\Database\QueryException $exception) {
            $this->assertSame('55P03', (string) $exception->getCode());
        } finally {
            DB::statement('SET lock_timeout = 0');
            $lock->rollBack();
        }

        $this->assertSame(
            EstadoCajaDia::ABIERTA,
            app(CajaOperativaContract::class)->asegurarPermitePago((int) $branch->id, '2026-11-25'),
        );
    }
}
