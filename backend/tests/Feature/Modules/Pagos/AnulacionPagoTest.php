<?php

namespace Tests\Feature\Modules\Pagos;

use App\Modules\Pagos\Enums\EstadoPago;
use App\Modules\Pagos\Models\Comprobante;
use App\Modules\Pagos\Models\Pago;
use Illuminate\Support\Facades\DB;

/**
 * [08.04/RF-001, RF-003, RF-004, RF-007, RF-008, RF-009, RF-010, RF-011,
 * RF-016, RN-004, RN-006, RN-008, RN-011, CA-001, CA-002, CA-003, CA-005,
 * CA-006, CA-007, CA-008, CA-010]
 */
final class AnulacionPagoTest extends AnulacionTestCase
{
    public function test_ca001_annuls_payment_recalculates_balance_emits_receipt_and_audits(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $this->usarEntidadesFake();
        $paquete = $this->paqueteFila($escenario);

        $this->pagoApi($escenario, $paquete, '300');
        $pago200 = $this->pagoApi($escenario, $paquete, '200');

        $preview = $this->preview($pago200)
            ->assertOk()
            ->assertJsonPath('data.puede_anular', true)
            ->assertJsonPath('data.efecto.saldo_antes', '0.00')
            ->assertJsonPath('data.efecto.saldo_despues', '200.00')
            ->assertJsonPath('data.efecto.caja_estado', 'sin_caja')
            ->assertJsonPath('data.efecto.es_ajuste', false);

        $hash = $preview->json('data.efecto_hash');
        $this->assertIsString($hash);
        $this->assertSame(64, strlen($hash));

        $response = $this->anular($pago200, 'error_monto', 'Error de digitación', $hash)
            ->assertCreated()
            ->assertJsonPath('data.anulacion.saldo_antes', '0.00')
            ->assertJsonPath('data.anulacion.saldo_despues', '200.00')
            ->assertJsonPath('data.anulacion.motivo_codigo', 'error_monto')
            ->assertJsonPath('data.anulacion.observaciones', 'Error de digitación')
            ->assertJsonPath('data.anulacion.es_ajuste', false)
            ->assertJsonPath('data.anulacion.caja_estado', 'sin_caja')
            ->assertJsonPath('data.pago.estado', 'anulado');

        $this->assertNotNull($response->json('data.comprobante_anulacion.id'));
        $this->assertSame('anulacion', $response->json('data.comprobante_anulacion.tipo'));

        $pago = Pago::query()->findOrFail($pago200);
        $this->assertSame(EstadoPago::ANULADO, $pago->estado);
        $this->assertSame('Error de monto', $pago->motivo_anulacion);
        $this->assertNotNull($pago->anulado_en);
        $this->assertSame($escenario['user']->id, (int) $pago->anulado_por);

        $anulacion = DB::table('pago_anulacion')->where('pago_id', $pago200)->first();
        $this->assertNotNull($anulacion);
        $this->assertSame('error_monto', $anulacion->motivo_codigo_snapshot);
        $this->assertSame('0.00', bcadd((string) $anulacion->saldo_antes, '0', 2));
        $this->assertSame('200.00', bcadd((string) $anulacion->saldo_despues, '0', 2));
        $this->assertSame('2026-11-25', (string) $anulacion->fecha_imputacion);
        $this->assertFalse((bool) $anulacion->es_ajuste);
        $this->assertSame('sin_caja', $anulacion->caja_estado_snapshot);
        $this->assertSame('Error de digitación', $anulacion->observaciones);
        $this->assertSame($escenario['user']->id, (int) $anulacion->usuario_id);

        $auditoria = DB::table('bitacora')
            ->where('modulo', 'pagos')
            ->where('entidad', 'pago')
            ->where('accion', 'ANULAR')
            ->where('entidad_id', $pago200)
            ->first();

        $this->assertNotNull($auditoria);
        $this->assertTrue((bool) $auditoria->critico);
        $this->assertSame($escenario['branch']->id, (int) $auditoria->sucursal_id);
        $this->assertSame($escenario['user']->id, (int) $auditoria->usuario_id);
        $this->assertSame('Error de digitación', $auditoria->motivo);

        $anteriores = json_decode((string) $auditoria->datos_anteriores, true);
        $nuevos = json_decode((string) $auditoria->datos_nuevos, true);
        $this->assertSame('vigente', $anteriores['estado']);
        $this->assertSame('0.00', $anteriores['saldo_antes']);
        $this->assertSame('anulado', $nuevos['estado']);
        $this->assertSame('200.00', $nuevos['saldo_despues']);
        $this->assertSame('error_monto', $nuevos['motivo_codigo']);
        $this->assertArrayNotHasKey('paciente_nombre', $anteriores);
        $this->assertArrayNotHasKey('paciente_nombre', $nuevos);

        $original = Comprobante::query()->where('tipo', 'pago')->where('pago_id', $pago200)->firstOrFail();
        $this->getJson('/api/pagos/comprobantes/por-pago/'.$pago200)
            ->assertOk()
            ->assertJsonPath('data.0.anulado', true)
            ->assertJsonPath('data.1.tipo', 'anulacion')
            ->assertJsonPath('data.1.comprobante_origen_id', $original->id);

        $this->getJson('/api/pagos/'.$pago200)
            ->assertOk()
            ->assertJsonPath('data.estado', 'anulado');

        $this->getJson('/api/pagos/'.$pago200.'/anulacion')
            ->assertOk()
            ->assertJsonPath('data.puede_anular', false)
            ->assertJsonPath('data.anulacion.pago_id', $pago200)
            ->assertJsonPath('data.anulacion.motivo_codigo', 'error_monto');
    }

    public function test_ca007_a_payment_cannot_be_annulled_twice(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario);
        $pago = $this->pagoApi($escenario, $paquete, '100');

        $hash = $this->preview($pago)->assertOk()->json('data.efecto_hash');
        $this->anular($pago, 'error_monto', null, $hash)->assertCreated();

        $this->postJson('/api/pagos/'.$pago.'/anulacion', [
            'motivo_id' => $this->motivo('cobro_duplicado'),
            'efecto_hash' => $hash,
        ])
            ->assertStatus(409)
            ->assertJsonPath('code', 'PAGO_YA_ANULADO')
            ->assertJsonPath('anulacion.pago_id', $pago);
    }

    public function test_ca002_motive_is_required_and_otro_requires_observations(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario);
        $pago = $this->pagoApi($escenario, $paquete, '100');
        $hash = $this->preview($pago)->assertOk()->json('data.efecto_hash');

        $this->postJson('/api/pagos/'.$pago.'/anulacion', [
            'efecto_hash' => $hash,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['motivo_id']);

        $this->postJson('/api/pagos/'.$pago.'/anulacion', [
            'motivo_id' => $this->motivo('otro'),
            'efecto_hash' => $hash,
        ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'ANULACION_OBSERVACIONES_REQUERIDAS')
            ->assertJsonPath('errors.observaciones.0', 'El motivo seleccionado exige que detalles la causa en observaciones.');

        $this->anular($pago, 'otro', 'Caso excepcional validado por dirección', $hash)
            ->assertCreated()
            ->assertJsonPath('data.anulacion.motivo_codigo', 'otro');
    }

    public function test_an_inactive_motive_is_rejected_even_if_it_exists(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario);
        $pago = $this->pagoApi($escenario, $paquete, '100');
        $hash = $this->preview($pago)->assertOk()->json('data.efecto_hash');

        $motivoId = DB::table('motivo_anulacion')->insertGetId([
            'codigo' => 'inactivo_test',
            'nombre' => 'Inactivo',
            'requiere_observacion' => false,
            'activo' => false,
            'orden' => 99,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->postJson('/api/pagos/'.$pago.'/anulacion', [
            'motivo_id' => $motivoId,
            'efecto_hash' => $hash,
        ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'ANULACION_MOTIVO_INVALIDO')
            ->assertJsonPath('errors.motivo_id.0', 'El motivo de anulación no es válido o está inactivo.');
    }

    public function test_ca008_recepcion_can_see_the_payment_but_cannot_annul(): void
    {
        $escenario = $this->escenarioPaquete('recepcion');
        $paquete = $this->paqueteFila($escenario);
        $pago = $this->pagoApi($escenario, $paquete, '100');

        $this->preview($pago)
            ->assertOk()
            ->assertJsonPath('can.annul', false)
            ->assertJsonPath('data.puede_anular', false)
            ->assertJsonPath('data.efecto', null);

        $hash = str_repeat('a', 64);

        $this->postJson('/api/pagos/'.$pago.'/anulacion', [
            'motivo_id' => $this->motivo('error_monto'),
            'efecto_hash' => $hash,
        ])->assertForbidden();

        $this->assertSame(EstadoPago::VIGENTE, Pago::query()->findOrFail($pago)->estado);
    }

    public function test_annulment_is_fail_closed_if_audit_is_unavailable(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario);
        $pago = $this->pagoApi($escenario, $paquete, '100');
        $hash = $this->preview($pago)->assertOk()->json('data.efecto_hash');

        $this->crearTriggerFalloBitacora();

        try {
            $this->anular($pago, 'error_monto', null, $hash)
                ->assertStatus(503)
                ->assertJsonPath('code', 'AUDIT_UNAVAILABLE');
        } finally {
            $this->quitarTriggerFalloBitacora();
        }

        $this->assertSame(EstadoPago::VIGENTE, Pago::query()->findOrFail($pago)->estado);
        $this->assertSame(0, DB::table('pago_anulacion')->where('pago_id', $pago)->count());
        $this->assertSame(0, Comprobante::query()->where('tipo', 'anulacion')->count());
    }

    public function test_annulment_without_original_receipt_rolls_back_completely(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario);
        $this->usarEntidadesFake();

        $pago = $this->pagoFila(
            $escenario['branch']->id,
            $escenario['paciente']->id,
            $escenario['tutor']->id,
            $escenario['user']->id,
            [
                'paquete_sesiones_id' => $paquete,
                'numero_correlativo' => 'T-SIN-COMPROBANTE',
                'monto_esperado_snapshot' => '500.00',
            ],
        );

        $hash = $this->preview($pago)->assertOk()->json('data.efecto_hash');

        $this->anular($pago, 'error_monto', null, $hash)
            ->assertStatus(409)
            ->assertJsonPath('code', 'COMPROBANTE_ANULACION_INVALIDA');

        $this->assertSame(EstadoPago::VIGENTE, Pago::query()->findOrFail($pago)->estado);
        $this->assertSame(0, DB::table('pago_anulacion')->where('pago_id', $pago)->count());
    }

    public function test_combined_payment_warns_and_annuls_only_the_selected_line(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario);
        $this->usarEntidadesFake();

        $lineas = $this->registrar($paquete, [$this->efectivo('150'), $this->qr('350', 'QR-COMBINADO-1')])
            ->assertCreated()
            ->json('data.lineas');

        $pago150 = (int) $lineas[0]['id'];
        $pago350 = (int) $lineas[1]['id'];

        $this->preview($pago150)
            ->assertOk()
            ->assertJsonPath('data.advertencia_grupo', 'Este pago forma parte de un pago combinado; se anula solo esta línea.')
            ->assertJsonCount(2, 'data.grupo');

        $this->anular($pago150, 'cobro_duplicado')->assertCreated();

        $this->assertSame(EstadoPago::ANULADO, Pago::query()->findOrFail($pago150)->estado);
        $this->assertSame(EstadoPago::VIGENTE, Pago::query()->findOrFail($pago350)->estado);

        $this->preview($pago350)
            ->assertOk()
            ->assertJsonPath('data.efecto.saldo_antes', '150.00')
            ->assertJsonPath('data.efecto.saldo_despues', '500.00');
    }

    public function test_ca010_payment_from_another_branch_is_not_revealed(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $branchB = $this->branch();
        $paqueteB = $this->paqueteFila(array_merge($escenario, ['branch' => $branchB]));
        $pagoB = $this->pagoFila(
            $branchB->id,
            $escenario['paciente']->id,
            $escenario['tutor']->id,
            $escenario['user']->id,
            [
                'paquete_sesiones_id' => $paqueteB,
                'numero_correlativo' => 'T-B-000001',
            ],
        );

        $this->preview($pagoB)
            ->assertStatus(404)
            ->assertJsonPath('code', 'PAGO_NOT_FOUND');

        $this->postJson('/api/pagos/'.$pagoB.'/anulacion', [
            'motivo_id' => $this->motivo('error_monto'),
            'efecto_hash' => str_repeat('b', 64),
        ])
            ->assertStatus(404)
            ->assertJsonPath('code', 'PAGO_NOT_FOUND');
    }
}
