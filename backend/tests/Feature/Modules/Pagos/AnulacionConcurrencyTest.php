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
use App\Modules\Pagos\Actions\Anulaciones\AnularPagoAction;
use App\Modules\Pagos\Exceptions\Anulaciones\PagoYaAnuladoException;
use App\Modules\Pagos\Models\MotivoAnulacion;
use App\Modules\Pagos\Models\Pago;
use App\Modules\Pagos\Queries\Anulaciones\CalcularEfectoAnulacion;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * [08.04/RF-011, RN-008] Bloqueo real de la fila del pago y doble anulación
 * concurrente en PostgreSQL.
 */
final class AnulacionConcurrencyTest extends TestCase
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
        RefreshDatabaseState::$migrated = false;

        parent::tearDown();
    }

    public function test_annulment_locks_the_payment_row_and_blocks_a_second_annulment(): void
    {
        [$pagoId, $user, $motivoId, $hash] = $this->crearPago();
        $accion = app(AnularPagoAction::class);
        $datos = [
            'motivo_id' => $motivoId,
            'observaciones' => null,
            'efecto_hash' => $hash,
        ];

        config(['database.connections.pgsql_lock' => config('database.connections.pgsql')]);
        DB::purge('pgsql_lock');
        $lock = DB::connection('pgsql_lock');
        $lock->beginTransaction();
        $lock->table('pago')->where('id', $pagoId)->lockForUpdate()->first();

        DB::statement("SET lock_timeout = '200ms'");

        try {
            $accion($pagoId, $datos, $user);
            $this->fail('La anulación no debió obtener el lock mientras otra conexión lo tenía.');
        } catch (QueryException $exception) {
            $this->assertSame('55P03', (string) $exception->getCode());
        } finally {
            DB::statement('SET lock_timeout = 0');
            $lock->rollBack();
        }

        $this->assertSame('vigente', Pago::query()->findOrFail($pagoId)->estado->value);
        $this->assertSame(0, DB::table('pago_anulacion')->where('pago_id', $pagoId)->count());

        $resultado = $accion($pagoId, $datos, $user);
        $this->assertSame('anulado', $resultado->pago->estado->value);
        $this->assertSame(1, DB::table('pago_anulacion')->where('pago_id', $pagoId)->count());

        $this->expectException(PagoYaAnuladoException::class);
        $accion($pagoId, $datos, $user);
    }

    /**
     * @return array{0: int, 1: User, 2: int, 3: string}
     */
    private function crearPago(): array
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

        $pagoId = (int) DB::table('pago')->insertGetId([
            'numero_correlativo' => 'T-000001',
            'sucursal_id' => $branch->id,
            'sucursal_codigo_snapshot' => $branch->codigo,
            'sucursal_nombre_snapshot' => $branch->nombre,
            'paciente_id' => $paciente->id,
            'paciente_nombre_snapshot' => trim($paciente->nombre.' '.$paciente->apellido_paterno),
            'tutor_id' => $tutor->id,
            'tutor_nombre_snapshot' => $tutor->nombre_completo,
            'paquete_sesiones_id' => $paqueteId,
            'entidad_referencia_snapshot' => 'Paquete de sesiones #'.$paqueteId,
            'monto_esperado_snapshot' => '500.00',
            'monto' => '100.00',
            'saldo_resultante' => '400.00',
            'medio_pago' => 'efectivo',
            'referencia_pago' => null,
            'grupo_pago_id' => (string) Str::uuid(),
            'fecha_pago' => '2026-11-25',
            'estado' => 'vigente',
            'usuario_registro_id' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('comprobante')->insert([
            'tipo' => 'pago',
            'pago_id' => $pagoId,
            'comprobante_origen_id' => null,
            'sucursal_id' => $branch->id,
            'paciente_id' => $paciente->id,
            'numero_correlativo' => 'TC-000001',
            'numero_visible' => $branch->codigo.'-TC-000001',
            'fecha_emision' => now(),
            'usuario_emision_id' => $user->id,
            'contenido' => json_encode([
                'paciente' => ['nombre' => 'Paciente'],
                'sucursal' => ['codigo' => $branch->codigo, 'nombre' => $branch->nombre],
                'monto' => ['valor' => '100.00'],
                'medio' => ['codigo' => 'efectivo'],
                'fecha_pago' => '25/11/2026',
            ], JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);

        $pago = Pago::query()->findOrFail($pagoId);
        $efecto = app(CalcularEfectoAnulacion::class)($pago, '2026-11-25', false);
        $motivoId = (int) MotivoAnulacion::query()->where('codigo', 'error_monto')->value('id');

        $this->assertNotNull($efecto->hash);

        return [$pagoId, $user, $motivoId, (string) $efecto->hash];
    }
}
