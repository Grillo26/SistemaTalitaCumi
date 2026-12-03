<?php

namespace Tests\Feature\Modules\Pagos;

use App\Modules\Pagos\Models\Pago;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

/**
 * Base de pruebas de caja (08.03). Usa la fecha fija 2026-11-25 10:00 del
 * escenario de pagos.
 */
abstract class CajaTestCase extends PagosTestCase
{
    /**
     * @return array{branch: \App\Modules\Organizacion\Models\Branch, user: \App\Models\User}
     */
    protected function escenarioCaja(string $role = 'recepcion'): array
    {
        $branch = $this->branch();
        $user = $this->actingAsRole($role);
        $this->withBranch($user, $branch);

        return compact('branch', 'user');
    }

    protected function abrirCaja(array $escenario, string $monto = '200.00', array $overrides = []): TestResponse
    {
        return $this->postJson('/api/pagos/caja/abrir', array_merge([
            'sucursal_id' => $escenario['branch']->id,
            'monto_inicial' => $monto,
        ], $overrides));
    }

    protected function cerrarCaja(
        array $escenario,
        string $contado,
        array $overrides = [],
    ): TestResponse {
        $caja = $this->cajaDe($escenario);

        return $this->postJson('/api/pagos/caja/cerrar', array_merge([
            'sucursal_id' => $escenario['branch']->id,
            'fecha' => $caja['fecha'],
            'version' => $caja['version'],
            'monto_contado' => $contado,
        ], $overrides));
    }

    /**
     * @return array<string, mixed>
     */
    protected function cajaDe(array $escenario, ?string $fecha = '2026-11-25'): array
    {
        $response = $this->getJson('/api/pagos/caja/dia?'.http_build_query(array_filter([
            'sucursal_id' => $escenario['branch']->id,
            'fecha' => $fecha,
        ])));

        $response->assertOk();

        /** @var array<string, mixed> $caja */
        $caja = $response->json('data.caja');

        return $caja;
    }

    /**
     * @return array<string, mixed>
     */
    protected function dia(array $escenario, ?string $fecha = '2026-11-25'): array
    {
        return $this->getJson('/api/pagos/caja/dia?'.http_build_query(array_filter([
            'sucursal_id' => $escenario['branch']->id,
            'fecha' => $fecha,
        ])))->assertOk()->json('data');
    }

    protected function registrarGasto(
        array $escenario,
        string $monto = '30.00',
        array $overrides = [],
    ): TestResponse {
        return $this->postJson('/api/pagos/caja/gastos', array_merge([
            'sucursal_id' => $escenario['branch']->id,
            'fecha' => '2026-11-25',
            'motivo_codigo' => 'limpieza',
            'motivo' => 'Limpieza del aula',
            'monto' => $monto,
            'clave_idempotencia' => 'gasto-'.uniqid(),
        ], $overrides));
    }

    /**
     * Inserta un pago directo para probar totales sin pasar por 08.01.
     *
     * @param  array<string, mixed>  $overrides
     */
    protected function pagoFila(int $sucursalId, int $pacienteId, int $tutorId, int $usuarioId, array $overrides = []): int
    {
        $datos = array_merge([
            'numero_correlativo' => 'T-'.str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT),
            'sucursal_id' => $sucursalId,
            'sucursal_codigo_snapshot' => 'TC',
            'sucursal_nombre_snapshot' => 'Sucursal',
            'paciente_id' => $pacienteId,
            'paciente_nombre_snapshot' => 'Paciente',
            'tutor_id' => $tutorId,
            'tutor_nombre_snapshot' => 'Tutor',
            'inscripcion_sala_id' => null,
            'paquete_sesiones_id' => null,
            'atencion_entrevista_id' => null,
            'atencion_diagnostico_id' => null,
            'entidad_referencia_snapshot' => 'Prueba',
            'monto_esperado_snapshot' => '1000.00',
            'monto' => '100.00',
            'saldo_resultante' => '900.00',
            'medio_pago' => 'efectivo',
            'referencia_pago' => null,
            'grupo_pago_id' => (string) \Illuminate\Support\Str::uuid(),
            'fecha_pago' => '2026-11-25',
            'estado' => 'vigente',
            'usuario_registro_id' => $usuarioId,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides);

        if ($datos['paquete_sesiones_id'] === null
            && $datos['inscripcion_sala_id'] === null
            && $datos['atencion_entrevista_id'] === null
            && $datos['atencion_diagnostico_id'] === null) {
            // En SQLite no hay CHECK de exactamente una entidad; en PostgreSQL
            // los tests que lo necesiten pasan un paquete real.
        }

        return (int) DB::table('pago')->insertGetId($datos);
    }

    protected function anularPagoDirecto(int $pagoId, int $usuarioId): void
    {
        DB::table('pago')->where('id', $pagoId)->update([
            'estado' => 'anulado',
            'anulado_en' => now(),
            'anulado_por' => $usuarioId,
            'motivo_anulacion' => 'Prueba de anulación',
            'updated_at' => now(),
        ]);
    }

    protected function bitacoraCaja(): \Illuminate\Support\Collection
    {
        return DB::table('bitacora')
            ->where('modulo', 'pagos')
            ->whereIn('entidad', ['caja', 'gasto_caja'])
            ->orderBy('id')
            ->get();
    }

    protected function pagoIdDe(TestResponse $response): int
    {
        return (int) $response->json('data.lineas.0.id');
    }

    protected function pagoModelo(int $id): Pago
    {
        return Pago::query()->findOrFail($id);
    }
}
