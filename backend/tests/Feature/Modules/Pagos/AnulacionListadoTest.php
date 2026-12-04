<?php

namespace Tests\Feature\Modules\Pagos;

use App\Modules\Seguridad\Contracts\AuditRecorderContract;
use Illuminate\Support\Facades\DB;
use Tests\Support\ThrowingAuditRecorder;

/**
 * [08.04/RF-012, RF-013, RF-014, RN-010, CU-03, CA-009, CA-010, RNF-010]
 */
final class AnulacionListadoTest extends AnulacionTestCase
{
    public function test_ca009_lists_annulments_with_filters_summary_and_can(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquetes = [
            $this->paqueteFila($escenario, ['fecha_inicio' => '2026-01-01', 'fecha_fin' => '2026-01-31']),
            $this->paqueteFila($escenario, ['fecha_inicio' => '2026-02-01', 'fecha_fin' => '2026-02-28']),
            $this->paqueteFila($escenario, ['fecha_inicio' => '2026-03-01', 'fecha_fin' => '2026-03-31']),
        ];
        $pagos = [
            $this->pagoApi($escenario, $paquetes[0], '100'),
            $this->pagoApi($escenario, $paquetes[1], '100'),
            $this->pagoApi($escenario, $paquetes[2], '100'),
        ];

        $this->anular($pagos[0], 'error_monto', 'Detalle uno')->assertCreated();
        $this->anular($pagos[1], 'cobro_duplicado')->assertCreated();
        $this->anular($pagos[2], 'error_medio')->assertCreated();

        $response = $this->getJson('/api/pagos/anulaciones?periodo_desde=2026-11-25&periodo_hasta=2026-11-25')
            ->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('resumen.cantidad', 3)
            ->assertJsonPath('resumen.monto_total', '300.00')
            ->assertJsonPath('resumen.ajustes_cantidad', 0)
            ->assertJsonPath('can.view', true)
            ->assertJsonPath('can.export', true)
            ->assertJsonPath('can.pdf', false)
            ->assertJsonCount(3, 'resumen.por_motivo');

        $data = collect($response->json('data'));
        $this->assertSame($escenario['paciente']->codigo, $data->first()['paciente_codigo']);
        $this->assertSame($escenario['user']->name, $data->first()['usuario_nombre']);
        $this->assertFalse($data->first()['es_ajuste']);
        $this->assertSame('2026-11-25', $data->first()['fecha_imputacion']);

        $this->getJson('/api/pagos/anulaciones?motivo_id='.$this->motivo('cobro_duplicado'))
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.motivo_codigo', 'cobro_duplicado');

        $this->getJson('/api/pagos/anulaciones?paciente='.urlencode($escenario['paciente']->nombre))
            ->assertOk()
            ->assertJsonPath('meta.total', 3);

        $this->getJson('/api/pagos/anulaciones?periodo_desde=2026-11-26&periodo_hasta=2026-12-01')
            ->assertOk()
            ->assertJsonPath('meta.total', 0);
    }

    public function test_branch_scope_filters_the_listing_and_options(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario);
        $pago = $this->pagoApi($escenario, $paquete, '100');
        $this->anular($pago)->assertCreated();

        $branchB = $this->branch();
        $paqueteB = $this->paqueteFila(
            array_merge($escenario, ['branch' => $branchB]),
            ['fecha_inicio' => '2027-01-01', 'fecha_fin' => '2027-01-31'],
        );
        $pagoB = $this->pagoFila(
            $branchB->id,
            $escenario['paciente']->id,
            $escenario['tutor']->id,
            $escenario['user']->id,
            [
                'paquete_sesiones_id' => $paqueteB,
                'numero_correlativo' => 'T-B-000002',
            ],
        );

        $this->getJson('/api/pagos/anulaciones?sucursal_id='.$branchB->id)
            ->assertOk()
            ->assertJsonPath('meta.total', 0);

        $opciones = $this->getJson('/api/pagos/anulaciones/opciones')
            ->assertOk()
            ->assertJsonCount(1, 'data.sucursales')
            ->assertJsonCount(7, 'data.motivos');

        $this->assertSame($escenario['branch']->id, $opciones->json('data.sucursales.0.id'));
        $this->assertNotSame($branchB->id, $opciones->json('data.sucursales.0.id'));

        $this->assertSame(0, DB::table('pago_anulacion')->where('pago_id', $pagoB)->count());
    }

    public function test_listing_validates_range_per_page_and_sort(): void
    {
        $this->escenarioPaquete('administracion');

        $this->getJson('/api/pagos/anulaciones?periodo_desde=2026-11-25&periodo_hasta=2026-11-24')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['periodo_hasta']);

        $this->getJson('/api/pagos/anulaciones?per_page=51')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['per_page']);

        $this->getJson('/api/pagos/anulaciones?sort=created_at')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['sort']);
    }

    public function test_ca008_recepcion_cannot_list_or_export(): void
    {
        $this->escenarioPaquete('recepcion');

        $this->getJson('/api/pagos/anulaciones')->assertForbidden();
        $this->getJson('/api/pagos/anulaciones/opciones')->assertForbidden();
        $this->getJson('/api/pagos/anulaciones/exportar')->assertForbidden();
    }

    public function test_export_csv_has_bom_semicolon_patient_code_and_audit(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario);
        $pago = $this->pagoApi($escenario, $paquete, '100');
        $this->anular($pago, 'error_monto', 'Observación de prueba')->assertCreated();

        $contenido = $this->get('/api/pagos/anulaciones/exportar?periodo_desde=2026-11-25&periodo_hasta=2026-11-25')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $contenido);
        $this->assertStringContainsString(';', $contenido);
        $this->assertStringContainsString($escenario['paciente']->codigo, $contenido);
        $this->assertStringNotContainsString($escenario['paciente']->nombre, $contenido);
        $this->assertStringContainsString('error_monto', $contenido);

        $auditoria = DB::table('bitacora')
            ->where('entidad', 'exportacion')
            ->where('accion', 'EXPORTAR')
            ->orderByDesc('id')
            ->first();

        $this->assertNotNull($auditoria);
        $this->assertTrue((bool) $auditoria->critico);
        $datos = json_decode((string) $auditoria->datos_nuevos, true);
        $this->assertSame('anulaciones_pagos', $datos['recurso']);
        $this->assertSame(1, $datos['cantidad']);
    }

    public function test_export_limit_returns_422(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario);
        $pago = $this->pagoApi($escenario, $paquete, '100');
        $this->anular($pago)->assertCreated();

        config(['pagos.export_max_rows' => 0]);

        $this->getJson('/api/pagos/anulaciones/exportar')
            ->assertStatus(422)
            ->assertJsonPath('code', 'EXPORT_TOO_LARGE');
    }

    public function test_export_is_fail_closed_if_audit_is_unavailable(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario);
        $pago = $this->pagoApi($escenario, $paquete, '100');
        $this->anular($pago)->assertCreated();

        $this->app->instance(AuditRecorderContract::class, new ThrowingAuditRecorder);

        $this->getJson('/api/pagos/anulaciones/exportar')
            ->assertStatus(503)
            ->assertJsonPath('code', 'AUDIT_UNAVAILABLE');
    }
}
