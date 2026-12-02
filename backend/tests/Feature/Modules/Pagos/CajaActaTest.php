<?php

namespace Tests\Feature\Modules\Pagos;

use App\Modules\Pagos\Contracts\Caja\ActaCajaRendererContract;
use App\Modules\Pagos\Contracts\Caja\UnavailableActaCajaRenderer;
use App\Modules\Pagos\Models\CajaCierreEntrega;
use Illuminate\Support\Facades\DB;

final class CajaActaTest extends CajaTestCase
{
    public function test_ca006_acta_pdf_is_delivered_once_and_reprint_is_marked_and_audited(): void
    {
        $escenario = $this->escenarioPaquete('recepcion');
        $paquete = $this->paqueteFila($escenario);
        $this->abrirCaja($escenario, '200.00')->assertCreated();

        $this->pagoFila($escenario['branch']->id, $escenario['paciente']->id, $escenario['tutor']->id, $escenario['user']->id, [
            'paquete_sesiones_id' => $paquete,
            'numero_correlativo' => 'T-000201',
            'monto' => '300.00',
            'monto_esperado_snapshot' => '1000.00',
            'medio_pago' => 'efectivo',
        ]);

        $cierre = $this->cerrarCaja($escenario, '500.00')->assertCreated()->json('data');
        $id = (int) $cierre['id'];

        $original = $this->get("/api/pagos/caja/cierres/{$id}/acta")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringStartsWith('%PDF', $original->getContent());
        $this->assertStringContainsString('no-store', (string) $original->headers->get('Cache-Control'));
        $this->assertStringContainsString('attachment; filename="acta-caja-', (string) $original->headers->get('Content-Disposition'));

        $this->get("/api/pagos/caja/cierres/{$id}/acta")
            ->assertStatus(409)
            ->assertJsonPath('code', 'ACTA_YA_ENTREGADA');

        $reimpresion = $this->postJson("/api/pagos/caja/cierres/{$id}/acta/reimprimir", [])
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringStartsWith('%PDF', $reimpresion->getContent());

        $this->assertSame(1, CajaCierreEntrega::query()->where('cierre_id', $id)->where('tipo', 'original')->count());
        $this->assertSame(1, CajaCierreEntrega::query()->where('cierre_id', $id)->where('tipo', 'reimpresion')->count());

        $bitacora = $this->bitacoraCaja()->where('accion', 'REIMPRIMIR_ACTA');
        $this->assertCount(1, $bitacora);
        $this->assertSame('caja', $bitacora->first()->entidad);

        $this->getJson("/api/pagos/caja/cierres/{$id}")
            ->assertOk()
            ->assertJsonPath('data.acta_original_entregada', true)
            ->assertJsonPath('data.reimpresiones', 1);
    }

    public function test_acta_snapshot_has_no_patient_data_and_survives_live_changes(): void
    {
        $escenario = $this->escenarioPaquete('recepcion');
        $paquete = $this->paqueteFila($escenario);
        $this->abrirCaja($escenario, '200.00')->assertCreated();

        $this->pagoFila($escenario['branch']->id, $escenario['paciente']->id, $escenario['tutor']->id, $escenario['user']->id, [
            'paquete_sesiones_id' => $paquete,
            'numero_correlativo' => 'T-000211',
            'monto' => '300.00',
            'monto_esperado_snapshot' => '1000.00',
            'medio_pago' => 'efectivo',
        ]);

        $cierre = $this->cerrarCaja($escenario, '500.00', ['observaciones' => null])->assertCreated()->json('data');
        $id = (int) $cierre['id'];

        $contenido = $this->getJson("/api/pagos/caja/cierres/{$id}")->assertOk()->json('data.contenido');

        $this->assertArrayNotHasKey('paciente', $contenido);
        $this->assertSame($escenario['branch']->codigo, $contenido['sucursal']['codigo']);
        $this->assertSame('25/11/2026', $contenido['fecha']);
        $this->assertSame('500.00', $contenido['monto_contado']);
        $this->assertSame('0.00', $contenido['diferencia']);
        $this->assertSame('500.00', $contenido['totales']['esperado_efectivo']);
        $this->assertArrayNotHasKey('paciente_nombre', json_decode(json_encode($contenido), true)['pagos'][0] ?? []);
        $this->assertStringNotContainsString((string) $escenario['paciente']->nombre, json_encode($contenido, JSON_UNESCAPED_UNICODE));

        DB::table('sucursal')->where('id', $escenario['branch']->id)->update(['nombre' => 'Sucursal Cambiada']);
        DB::table('configuracion')->where('clave', 'nombre_centro')->update(['valor' => 'Centro Cambiado']);

        $this->getJson("/api/pagos/caja/cierres/{$id}")
            ->assertOk()
            ->assertJsonPath('data.contenido.sucursal.nombre', $escenario['branch']->nombre)
            ->assertJsonPath('data.contenido.centro.nombre', 'TalitaCumi');
    }

    public function test_pdf_unavailable_does_not_consume_original_delivery(): void
    {
        $escenario = $this->escenarioCaja();
        $this->abrirCaja($escenario)->assertCreated();
        $cierre = $this->cerrarCaja($escenario, '200.00')->assertCreated()->json('data');

        $this->app->instance(ActaCajaRendererContract::class, new UnavailableActaCajaRenderer);

        $this->get("/api/pagos/caja/cierres/{$cierre['id']}/acta")
            ->assertStatus(503)
            ->assertJsonPath('code', 'PDF_UNAVAILABLE');

        $this->assertSame(0, CajaCierreEntrega::query()->where('cierre_id', $cierre['id'])->count());
    }

    public function test_acta_of_another_branch_is_hidden(): void
    {
        $escenario = $this->escenarioCaja();
        $this->abrirCaja($escenario)->assertCreated();
        $cierre = $this->cerrarCaja($escenario, '200.00')->assertCreated()->json('data');

        $otra = $this->branch();
        $otro = $this->actingAsRole('recepcion');
        $this->withBranch($otro, $otra);

        $this->getJson('/api/pagos/caja/cierres/'.$cierre['id'])
            ->assertNotFound()
            ->assertJsonPath('code', 'CAJA_CIERRE_NOT_FOUND');

        $this->get('/api/pagos/caja/cierres/'.$cierre['id'].'/acta')->assertNotFound();
    }
}
