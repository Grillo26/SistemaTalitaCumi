<?php

namespace Tests\Feature\Modules\Pagos;

use App\Models\User;
use App\Modules\CatalogoServicios\Models\CategoriaTarifa;
use App\Modules\CatalogoServicios\Models\Servicio;
use App\Modules\CatalogoServicios\Models\Tarifa;
use App\Modules\Organizacion\Models\Branch;
use App\Modules\Pacientes\Models\Paciente;
use App\Modules\Pacientes\Models\PacienteTutor;
use App\Modules\Pacientes\Models\Tutor;
use App\Modules\Pagos\Actions\PlanCuotas\ActualizarPlanCuotasAction;
use App\Modules\Pagos\Actions\PlanCuotas\AnularCuotaAction;
use App\Modules\Pagos\Actions\PlanCuotas\CrearPlanCuotasAction;
use App\Modules\Pagos\Contracts\PayableEntityContract;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Tests\Support\FakePayableEntityContract;
use Tests\TestCase;

/**
 * [08.05/RF-001, RF-006, RF-012, RN-006, RN-010] Orden de locks y bloqueo
 * real de filas en PostgreSQL.
 */
final class PlanCuotasConcurrencyTest extends TestCase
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

        $this->app->instance(PayableEntityContract::class, new FakePayableEntityContract);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
        RefreshDatabaseState::$migrated = false;

        parent::tearDown();
    }

    public function test_creating_a_plan_waits_for_the_payment_sequence_lock(): void
    {
        [$branch, $user, $paqueteId] = $this->crearEscenario();

        DB::table('secuencia_pago')->insertOrIgnore([
            'sucursal_id' => $branch->id,
            'ultimo_numero' => 0,
        ]);

        [$lock, $action] = [$this->bloquearSecuencia($branch->id), app(CrearPlanCuotasAction::class)];

        DB::statement("SET lock_timeout = '200ms'");

        try {
            $action([
                'tipo_entidad' => 'paquete_sesiones',
                'entidad_id' => $paqueteId,
                'cuotas' => [
                    ['monto' => '250.00', 'fecha_vencimiento' => '2026-12-01'],
                    ['monto' => '250.00', 'fecha_vencimiento' => '2026-12-15'],
                ],
            ], $user);

            $this->fail('La creación no debió completarse mientras la secuencia estaba bloqueada.');
        } catch (QueryException $exception) {
            $this->assertSame('55P03', (string) $exception->getCode());
        } finally {
            DB::statement('SET lock_timeout = 0');
            $lock->rollBack();
        }

        $this->assertSame(0, DB::table('plan_cuotas')->count());

        $plan = $action([
            'tipo_entidad' => 'paquete_sesiones',
            'entidad_id' => $paqueteId,
            'cuotas' => [
                ['monto' => '250.00', 'fecha_vencimiento' => '2026-12-01'],
                ['monto' => '250.00', 'fecha_vencimiento' => '2026-12-15'],
            ],
        ], $user);

        $this->assertSame('activo', $plan->estado->value);
        $this->assertSame(2, DB::table('cuota')->where('plan_cuotas_id', $plan->id)->count());
    }

    public function test_annulling_a_quota_waits_for_the_plan_lock(): void
    {
        [$branch, $user, $paqueteId] = $this->crearEscenario();

        $plan = app(CrearPlanCuotasAction::class)([
            'tipo_entidad' => 'paquete_sesiones',
            'entidad_id' => $paqueteId,
            'cuotas' => [
                ['monto' => '250.00', 'fecha_vencimiento' => '2026-12-01'],
                ['monto' => '250.00', 'fecha_vencimiento' => '2026-12-15'],
            ],
        ], $user);

        $cuotaId = (int) DB::table('cuota')->where('plan_cuotas_id', $plan->id)->value('id');
        $lock = $this->bloquearPlan((int) $plan->id);

        DB::statement("SET lock_timeout = '200ms'");

        try {
            app(AnularCuotaAction::class)((int) $plan->id, $cuotaId, [
                'motivo' => 'Cuota mal definida',
                'version' => 1,
            ], $user);

            $this->fail('La anulación no debió completarse mientras el plan estaba bloqueado.');
        } catch (QueryException $exception) {
            $this->assertSame('55P03', (string) $exception->getCode());
        } finally {
            DB::statement('SET lock_timeout = 0');
            $lock->rollBack();
        }

        app(AnularCuotaAction::class)((int) $plan->id, $cuotaId, [
            'motivo' => 'Cuota mal definida',
            'version' => 1,
        ], $user);

        $this->assertSame('anulada', DB::table('cuota')->where('id', $cuotaId)->value('estado'));
    }

    public function test_updating_a_plan_takes_the_sequence_lock_before_the_plan_lock(): void
    {
        [$branch, $user, $paqueteId] = $this->crearEscenario();

        $plan = app(CrearPlanCuotasAction::class)([
            'tipo_entidad' => 'paquete_sesiones',
            'entidad_id' => $paqueteId,
            'cuotas' => [
                ['monto' => '500.00', 'fecha_vencimiento' => '2026-12-01'],
            ],
        ], $user);

        $lock = $this->bloquearPlan((int) $plan->id);

        DB::statement("SET lock_timeout = '200ms'");

        try {
            app(ActualizarPlanCuotasAction::class)((int) $plan->id, [
                'version' => 1,
                'cuotas' => [
                    ['monto' => '250.00', 'fecha_vencimiento' => '2026-12-01'],
                    ['monto' => '250.00', 'fecha_vencimiento' => '2026-12-15'],
                ],
            ], $user);

            $this->fail('La edición no debió completarse mientras el plan estaba bloqueado.');
        } catch (QueryException $exception) {
            $this->assertSame('55P03', (string) $exception->getCode());
        } finally {
            DB::statement('SET lock_timeout = 0');
            $lock->rollBack();
        }

        $actualizado = app(ActualizarPlanCuotasAction::class)((int) $plan->id, [
            'version' => 1,
            'cuotas' => [
                ['monto' => '250.00', 'fecha_vencimiento' => '2026-12-01'],
                ['monto' => '250.00', 'fecha_vencimiento' => '2026-12-15'],
            ],
        ], $user);

        $this->assertSame(2, (int) $actualizado->version);
        $this->assertSame(2, DB::table('cuota')->where('plan_cuotas_id', $plan->id)->count());
    }

    /**
     * @return array{0: Branch, 1: User, 2: int}
     */
    private function crearEscenario(): array
    {
        $branch = Branch::factory()->create(['activo' => true]);
        $user = User::factory()->create();
        $user->assignRole('administracion');
        $user->branches()->syncWithoutDetaching([$branch->id]);

        $paciente = Paciente::factory()->create(['sucursal_registro_id' => $branch->id]);
        $tutor = Tutor::factory()->create(['sucursal_registro_id' => $branch->id]);
        PacienteTutor::query()->create([
            'paciente_id' => $paciente->id,
            'tutor_id' => $tutor->id,
            'parentesco_id' => null,
            'es_principal' => true,
        ]);

        $servicio = Servicio::factory()->create();
        $categoria = CategoriaTarifa::factory()->create();
        $tarifa = Tarifa::factory()->create([
            'servicio_id' => $servicio->id,
            'categoria_tarifa_id' => $categoria->id,
            'sucursal_id' => $branch->id,
            'monto' => '500.00',
            'vigente_desde' => '2026-01-01',
            'vigente_hasta' => null,
            'activo' => true,
        ]);

        $paqueteId = (int) DB::table('paquete_sesiones')->insertGetId([
            'paciente_id' => $paciente->id,
            'tutor_responsable_id' => $tutor->id,
            'sucursal_id' => $branch->id,
            'servicio_id' => $servicio->id,
            'profesional_id' => null,
            'tarifa_id' => $tarifa->id,
            'categoria_tarifa_id' => $categoria->id,
            'cantidad_sesiones' => 10,
            'dias_semana' => '1,3',
            'hora' => '08:00',
            'duracion_minutos' => 50,
            'fecha_inicio' => '2026-11-26',
            'fecha_fin' => '2026-12-25',
            'monto_esperado' => '500.00',
            'estado' => 'activo',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$branch, $user, $paqueteId];
    }

    private function bloquearSecuencia(int $sucursalId): Connection
    {
        $lock = $this->conexionDeBloqueo();
        $lock->beginTransaction();
        $lock->table('secuencia_pago')->where('sucursal_id', $sucursalId)->lockForUpdate()->first();

        return $lock;
    }

    private function bloquearPlan(int $planId): Connection
    {
        $lock = $this->conexionDeBloqueo();
        $lock->beginTransaction();
        $lock->table('plan_cuotas')->where('id', $planId)->lockForUpdate()->first();

        return $lock;
    }

    private function conexionDeBloqueo(): Connection
    {
        config(['database.connections.pgsql_lock' => config('database.connections.pgsql')]);
        DB::purge('pgsql_lock');

        return DB::connection('pgsql_lock');
    }
}
