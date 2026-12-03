<?php

namespace Tests\Feature\Modules\Reportes;

use App\Modules\Reportes\Models\AlertaAtencion;
use App\Modules\Reportes\Support\Alertas\AlertaPermission;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * [09.2/RF-002, RF-003, RF-004, RF-006, RF-008, RF-009, RF-010, RF-013, RF-014]
 */
final class AlertasProximoPagoTest extends ReportesTestCase
{
    public function test_panel_shows_due_entity_with_balance_and_whatsapp(): void
    {
        $escenario = $this->escenarioReporte('administracion');
        $paqueteId = $this->paqueteAlerta($escenario, [
            'fecha_inicio' => '2026-11-01',
            'fecha_fin' => '2026-11-28',
            'monto_esperado' => '1000.00',
        ]);

        $this->pagoEntidad($escenario, $paqueteId, '400.00', '2026-11-20');

        $response = $this->getJson(
            '/api/reportes/alertas?sucursal_id='.$escenario['branch']->id,
        )->assertOk()
            ->assertJsonPath('ventana_dias', 7)
            ->assertJsonPath('hoy', '2026-11-25')
            ->assertJsonPath('resumen.total', 1)
            ->assertJsonPath('resumen.por_vencer', 1)
            ->assertJsonPath('resumen.saldo_total', '600.00')
            ->assertJsonPath('data.0.tipo_alerta', 'entidad')
            ->assertJsonPath('data.0.estado', 'por_vencer')
            ->assertJsonPath('data.0.dias', 3)
            ->assertJsonPath('data.0.monto', '1000.00')
            ->assertJsonPath('data.0.pagado', '400.00')
            ->assertJsonPath('data.0.saldo', '600.00')
            ->assertJsonPath('can.atender', true)
            ->assertJsonPath('can.revertir', true);

        $motivos = $response->json('data.0.motivos');
        $this->assertContains('vencimiento', $motivos);
        $this->assertContains('saldo_pendiente', $motivos);
        $this->assertStringStartsWith('https://wa.me/591', (string) $response->json('data.0.whatsapp_url'));
        $this->assertSame($escenario['tutor']->telefono, $response->json('data.0.tutor.telefono'));
        $this->assertStringContainsString((string) $escenario['tutor']->nombre_completo, (string) $response->json('data.0.mensaje'));
    }

    public function test_panel_shows_overdue_and_balance_only_alerts(): void
    {
        $escenario = $this->escenarioReporte('administracion');

        $this->paqueteAlerta($escenario, [
            'fecha_inicio' => '2026-10-01',
            'fecha_fin' => '2026-11-20',
            'monto_esperado' => '0.00',
        ]);

        $this->paqueteAlerta($escenario, [
            'fecha_inicio' => '2026-12-01',
            'fecha_fin' => '2027-02-01',
            'monto_esperado' => '500.00',
        ]);

        $response = $this->getJson('/api/reportes/alertas?sucursal_id='.$escenario['branch']->id)
            ->assertOk()
            ->assertJsonPath('resumen.total', 2)
            ->assertJsonPath('resumen.vencidas', 1)
            ->assertJsonPath('resumen.saldo_pendiente', 1);

        $estados = collect($response->json('data'))->pluck('estado')->all();
        $this->assertContains('vencida', $estados);
        $this->assertContains('saldo_pendiente', $estados);
    }

    public function test_entity_with_active_plan_shows_quota_and_does_not_duplicate_global_balance(): void
    {
        $escenario = $this->escenarioReporte('administracion');
        $paqueteId = $this->paqueteAlerta($escenario, [
            'fecha_inicio' => '2026-11-01',
            'fecha_fin' => '2026-11-28',
            'monto_esperado' => '1000.00',
        ]);

        $this->planConCuota($escenario, $paqueteId, '400.00', '2026-11-28');

        $response = $this->getJson('/api/reportes/alertas?sucursal_id='.$escenario['branch']->id)
            ->assertOk()
            ->assertJsonPath('resumen.total', 2)
            ->assertJsonPath('resumen.cuotas', 1)
            ->assertJsonPath('resumen.saldo_total', '400.00');

        $entidad = collect($response->json('data'))->firstWhere('tipo_alerta', 'entidad');
        $cuota = collect($response->json('data'))->firstWhere('tipo_alerta', 'cuota');

        $this->assertNotNull($entidad);
        $this->assertSame(['vencimiento'], $entidad['motivos']);
        $this->assertTrue($entidad['tiene_plan']);
        $this->assertNotNull($cuota);
        $this->assertSame('por_vencer', $cuota['estado']);
        $this->assertSame('400.00', $cuota['saldo']);
        $this->assertSame('Cuota N° 1', $cuota['concepto']);
    }

    public function test_marking_attended_hides_alert_and_reversion_makes_it_visible_again(): void
    {
        $escenario = $this->escenarioReporte('administracion');
        $this->paqueteAlerta($escenario, [
            'fecha_inicio' => '2026-11-01',
            'fecha_fin' => '2026-11-28',
            'monto_esperado' => '0.00',
        ]);

        $fila = $this->getJson('/api/reportes/alertas?sucursal_id='.$escenario['branch']->id)
            ->assertOk()
            ->json('data.0');

        $payload = [
            'clave' => $fila['clave'],
            'tipo_alerta' => $fila['tipo_alerta'],
            'referencia_tipo' => $fila['referencia_tipo'],
            'referencia_id' => $fila['referencia_id'],
            'sucursal_id' => $fila['sucursal']['id'],
            'fecha_referencia' => $fila['fecha_referencia'],
            'estado' => $fila['estado'],
            'saldo' => $fila['saldo'],
            'observacion' => 'Se avisó por WhatsApp',
        ];

        $this->postJson('/api/reportes/alertas/atender', $payload)
            ->assertOk()
            ->assertJsonPath('data.ya_atendida', false)
            ->assertJsonPath('data.atencion.observacion', 'Se avisó por WhatsApp');

        $this->getJson('/api/reportes/alertas?sucursal_id='.$escenario['branch']->id)
            ->assertOk()
            ->assertJsonPath('resumen.total', 0);

        $this->getJson('/api/reportes/alertas?sucursal_id='.$escenario['branch']->id.'&incluir_atendidas=1')
            ->assertOk()
            ->assertJsonPath('resumen.total', 1)
            ->assertJsonPath('data.0.atendida', true)
            ->assertJsonPath('resumen.atendidas', 1);

        $this->postJson('/api/reportes/alertas/atender', $payload)
            ->assertOk()
            ->assertJsonPath('data.ya_atendida', true);

        $this->assertSame(1, DB::table('bitacora')
            ->where('entidad', 'alerta_proximo_pago')
            ->where('accion', 'ATENDER')
            ->count());

        $atencionId = (int) AlertaAtencion::query()->value('id');

        $this->postJson('/api/reportes/alertas/'.$atencionId.'/revertir', [
            'motivo_reversion' => 'La familia no había sido contactada',
        ])
            ->assertOk()
            ->assertJsonPath('data.atencion.motivo_reversion', 'La familia no había sido contactada');

        $this->getJson('/api/reportes/alertas?sucursal_id='.$escenario['branch']->id)
            ->assertOk()
            ->assertJsonPath('resumen.total', 1)
            ->assertJsonPath('data.0.atendida', false);

        $reversion = DB::table('bitacora')
            ->where('entidad', 'alerta_proximo_pago')
            ->where('accion', 'REVERTIR')
            ->first();

        $this->assertNotNull($reversion);
        $this->assertTrue((bool) $reversion->critico);
    }

    public function test_quota_can_be_marked_attended_without_hiding_the_entity_alert(): void
    {
        $escenario = $this->escenarioReporte('administracion');
        $paqueteId = $this->paqueteAlerta($escenario, [
            'fecha_inicio' => '2026-11-01',
            'fecha_fin' => '2026-11-28',
            'monto_esperado' => '1000.00',
        ]);

        $this->planConCuota($escenario, $paqueteId, '400.00', '2026-11-28');

        $fila = collect(
            $this->getJson('/api/reportes/alertas?sucursal_id='.$escenario['branch']->id)->json('data'),
        )->firstWhere('tipo_alerta', 'cuota');

        $this->assertNotNull($fila);

        $this->postJson('/api/reportes/alertas/atender', [
            'clave' => $fila['clave'],
            'tipo_alerta' => $fila['tipo_alerta'],
            'referencia_tipo' => $fila['referencia_tipo'],
            'referencia_id' => $fila['referencia_id'],
            'sucursal_id' => $fila['sucursal']['id'],
            'fecha_referencia' => $fila['fecha_referencia'],
            'estado' => $fila['estado'],
            'saldo' => $fila['saldo'],
        ])->assertOk();

        $visibles = $this->getJson('/api/reportes/alertas?sucursal_id='.$escenario['branch']->id)
            ->assertOk()
            ->json('data');

        $this->assertCount(1, $visibles);
        $this->assertSame('entidad', $visibles[0]['tipo_alerta']);

        $this->getJson(
            '/api/reportes/alertas?sucursal_id='.$escenario['branch']->id.'&incluir_atendidas=1',
        )
            ->assertOk()
            ->assertJsonPath('resumen.atendidas', 1)
            ->assertJsonPath('resumen.total', 2);
    }

    public function test_reception_cannot_revert_or_export_or_configure(): void
    {
        $escenario = $this->escenarioReporte('recepcion');
        $this->paqueteAlerta($escenario, [
            'fecha_fin' => '2026-11-28',
            'monto_esperado' => '0.00',
        ]);

        $this->getJson('/api/reportes/alertas?sucursal_id='.$escenario['branch']->id)
            ->assertOk()
            ->assertJsonPath('can.atender', true)
            ->assertJsonPath('can.revertir', false)
            ->assertJsonPath('can.exportar', false)
            ->assertJsonPath('can.configurar', false);

        $this->getJson('/api/reportes/alertas/exportar?formato=excel')
            ->assertStatus(403);

        $this->getJson('/api/reportes/alertas/configuracion')
            ->assertStatus(403);

        $this->postJson('/api/reportes/alertas/1/revertir', [
            'motivo_reversion' => 'Intento sin permiso',
        ])->assertStatus(403);
    }

    public function test_phone_is_masked_without_tutor_contact_permission(): void
    {
        $escenario = $this->escenarioReporte('recepcion');
        $this->paqueteAlerta($escenario, [
            'fecha_fin' => '2026-11-28',
            'monto_esperado' => '0.00',
        ]);

        $escenario['user']->syncRoles([]);
        $escenario['user']->givePermissionTo([
            AlertaPermission::VER,
            AlertaPermission::ATENDER,
        ]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $response = $this->getJson('/api/reportes/alertas?sucursal_id='.$escenario['branch']->id)
            ->assertOk()
            ->assertJsonPath('can.view_contact', false)
            ->assertJsonPath('data.0.tutor.telefono', null)
            ->assertJsonPath('data.0.whatsapp_url', null)
            ->assertJsonPath('data.0.tutor.whatsapp_disponible', false);

        $this->assertNotNull($response->json('data.0.tutor.telefono_enmascarado'));
    }

    public function test_configuration_updates_window_and_message_template(): void
    {
        $escenario = $this->escenarioReporte('administracion');
        $this->paqueteAlerta($escenario, [
            'fecha_inicio' => '2026-11-01',
            'fecha_fin' => '2026-12-05',
            'monto_esperado' => '0.00',
        ]);

        $this->getJson('/api/reportes/alertas?sucursal_id='.$escenario['branch']->id)
            ->assertOk()
            ->assertJsonPath('resumen.total', 0);

        $config = $this->getJson('/api/reportes/alertas/configuracion')
            ->assertOk()
            ->json('data');

        $this->patchJson('/api/reportes/alertas/configuracion', [
            'dias_alerta_vencimiento' => [
                'valor' => 15,
                'version' => $config['dias_alerta_vencimiento']['version'],
            ],
            'mensaje_whatsapp' => [
                'valor' => 'URGENTE {tutor}: {concepto} vence el {fecha}. Saldo {saldo}.',
                'version' => $config['mensaje_whatsapp']['version'],
            ],
        ])->assertOk()
            ->assertJsonPath('data.dias_alerta_vencimiento.valor', 15)
            ->assertJsonPath('data.mensaje_whatsapp.valor', 'URGENTE {tutor}: {concepto} vence el {fecha}. Saldo {saldo}.');

        $response = $this->getJson('/api/reportes/alertas?sucursal_id='.$escenario['branch']->id)
            ->assertOk()
            ->assertJsonPath('ventana_dias', 15)
            ->assertJsonPath('resumen.total', 1);

        $this->assertStringStartsWith('URGENTE ', (string) $response->json('data.0.mensaje'));
    }

    public function test_scope_only_allows_assigned_branches(): void
    {
        $escenario = $this->escenarioReporte('administracion');
        $otra = $this->branch();

        $this->getJson('/api/reportes/alertas?sucursal_id='.$otra->id)
            ->assertStatus(403)
            ->assertJsonPath('code', 'REPORTE_SUCURSAL_NO_ACCESIBLE');
    }

    public function test_retired_patient_is_excluded(): void
    {
        $escenario = $this->escenarioReporte('administracion');
        $this->paqueteAlerta($escenario, [
            'fecha_fin' => '2026-11-28',
            'monto_esperado' => '0.00',
        ]);

        DB::table('paciente')->where('id', $escenario['paciente']->id)->update(['estado' => 'retirado']);

        $this->getJson('/api/reportes/alertas?sucursal_id='.$escenario['branch']->id)
            ->assertOk()
            ->assertJsonPath('resumen.total', 0);
    }

    public function test_excel_and_pdf_exports_and_audit(): void
    {
        $escenario = $this->escenarioReporte('administracion');
        $this->paqueteAlerta($escenario, [
            'fecha_fin' => '2026-11-28',
            'monto_esperado' => '0.00',
        ]);

        $csv = $this->get(
            '/api/reportes/alertas/exportar?formato=excel&sucursal_id='.$escenario['branch']->id,
        )
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('Paciente', $csv);
        $this->assertStringContainsString('Por vencer', $csv);

        $pdf = $this->get(
            '/api/reportes/alertas/exportar?formato=pdf&sucursal_id='.$escenario['branch']->id,
        );

        $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', (string) $pdf->getContent());

        $auditoria = DB::table('bitacora')
            ->where('entidad', 'exportacion')
            ->where('accion', 'EXPORTAR')
            ->orderByDesc('id')
            ->first();

        $this->assertNotNull($auditoria);
        $this->assertSame('reportes_alertas_proximo_pago', json_decode((string) $auditoria->datos_nuevos, true)['recurso']);
    }

    public function test_export_limit_is_enforced(): void
    {
        $escenario = $this->escenarioReporte('administracion');
        $this->paqueteAlerta($escenario, [
            'fecha_fin' => '2026-11-28',
            'monto_esperado' => '0.00',
        ]);

        config(['reportes.alertas.export_max_rows' => 0]);

        $this->getJson('/api/reportes/alertas/exportar?formato=excel')
            ->assertStatus(422)
            ->assertJsonPath('code', 'REPORTE_EXPORT_TOO_LARGE');
    }

    public function test_pg_rejects_delete_of_attention(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Trigger de PostgreSQL.');
        }

        $escenario = $this->escenarioReporte('administracion');
        $this->paqueteAlerta($escenario, [
            'fecha_fin' => '2026-11-28',
            'monto_esperado' => '0.00',
        ]);

        $fila = $this->getJson('/api/reportes/alertas?sucursal_id='.$escenario['branch']->id)->json('data.0');
        $this->postJson('/api/reportes/alertas/atender', [
            'clave' => $fila['clave'],
            'tipo_alerta' => $fila['tipo_alerta'],
            'referencia_tipo' => $fila['referencia_tipo'],
            'referencia_id' => $fila['referencia_id'],
            'sucursal_id' => $fila['sucursal']['id'],
            'fecha_referencia' => $fila['fecha_referencia'],
            'estado' => $fila['estado'],
        ])->assertOk();

        $this->expectException(QueryException::class);

        DB::table('alerta_proximo_pago_atencion')->delete();
    }

    public function test_permission_seeders_assign_expected_matrix(): void
    {
        $recepcion = $this->userWithRole('recepcion');
        $admin = $this->userWithRole('administracion');
        $superadmin = $this->userWithRole('superadmin');

        $this->assertTrue($recepcion->hasPermissionTo(AlertaPermission::VER));
        $this->assertTrue($recepcion->hasPermissionTo(AlertaPermission::ATENDER));
        $this->assertFalse($recepcion->hasPermissionTo(AlertaPermission::REVERTIR));
        $this->assertFalse($recepcion->hasPermissionTo(AlertaPermission::EXPORTAR));
        $this->assertFalse($recepcion->hasPermissionTo(AlertaPermission::CONFIGURAR));

        foreach ([$admin, $superadmin] as $usuario) {
            foreach (AlertaPermission::all() as $permiso) {
                $this->assertTrue($usuario->hasPermissionTo($permiso));
            }
        }
    }

    /**
     * @param  array<string, mixed>  $escenario
     * @param  array<string, mixed>  $overrides
     */
    private function paqueteAlerta(array $escenario, array $overrides = []): int
    {
        return $this->paqueteFila($escenario, $overrides);
    }

    /**
     * @param  array<string, mixed>  $escenario
     */
    private function pagoEntidad(array $escenario, int $paqueteId, string $monto, string $fecha): void
    {
        $this->pagoFila(
            $escenario['branch']->id,
            $escenario['paciente']->id,
            $escenario['tutor']->id,
            $escenario['user']->id,
            [
                'paquete_sesiones_id' => $paqueteId,
                'monto' => $monto,
                'monto_esperado_snapshot' => '1000.00',
                'fecha_pago' => $fecha,
                'estado' => 'vigente',
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $escenario
     */
    private function planConCuota(array $escenario, int $paqueteId, string $monto, string $fecha): void
    {
        $planId = (int) DB::table('plan_cuotas')->insertGetId([
            'tipo_entidad' => 'paquete_sesiones',
            'entidad_id' => $paqueteId,
            'entidad_referencia_snapshot' => 'Paquete de prueba',
            'sucursal_id' => $escenario['branch']->id,
            'sucursal_codigo_snapshot' => $escenario['branch']->codigo,
            'sucursal_nombre_snapshot' => $escenario['branch']->nombre,
            'paciente_id' => $escenario['paciente']->id,
            'paciente_codigo_snapshot' => $escenario['paciente']->codigo,
            'paciente_nombre_snapshot' => $escenario['paciente']->nombre,
            'tutor_id' => $escenario['tutor']->id,
            'tutor_nombre_snapshot' => $escenario['tutor']->nombre_completo,
            'monto_total' => $monto,
            'monto_pagado' => '0.00',
            'monto_anulado' => '0.00',
            'saldo_pendiente' => $monto,
            'estado' => 'activo',
            'version' => 1,
            'creado_por' => $escenario['user']->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('cuota')->insert([
            'plan_cuotas_id' => $planId,
            'numero' => 1,
            'monto' => $monto,
            'monto_pagado' => '0.00',
            'fecha_vencimiento' => $fecha,
            'estado' => 'pendiente',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
