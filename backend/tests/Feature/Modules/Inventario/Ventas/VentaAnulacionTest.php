<?php

namespace Tests\Feature\Modules\Inventario\Ventas;

use App\Modules\Inventario\Models\VentaMaterial;
use App\Modules\Pagos\Models\Comprobante;
use App\Modules\Pagos\Models\Pago;
use Illuminate\Support\Facades\DB;

/**
 * [10.3/RF-009, RF-015, RN-006, RN-007, RN-010, CA-007]
 */
final class VentaAnulacionTest extends VentasTestCase
{
    public function test_ca007_annulling_a_sale_restores_stock_annuls_payment_and_audits(): void
    {
        $escenario = $this->escenarioVenta('administracion');
        $ventaId = (int) $this->registrarVenta($escenario)->assertCreated()->json('data.id');
        $pago = Pago::query()->where('venta_material_id', $ventaId)->firstOrFail();

        $this->previewAnulacion($ventaId)
            ->assertOk()
            ->assertJsonPath('data.puede_anular', true)
            ->assertJsonPath('data.ya_anulada', false)
            ->assertJsonPath('data.venta.estado', 'pagada')
            ->assertJsonPath('data.pago.estado', 'vigente')
            ->assertJsonPath('data.efecto.saldo_despues', '51.00');

        $response = $this->anularVenta($ventaId, 'devolucion_material', 'Devolución solicitada por la familia')
            ->assertCreated()
            ->assertJsonPath('data.venta.estado', 'anulada')
            ->assertJsonPath('data.pago.estado', 'anulado')
            ->assertJsonPath('data.anulacion.motivo_codigo', 'devolucion_material')
            ->assertJsonPath('data.anulacion.observaciones', 'Devolución solicitada por la familia');

        $this->assertNotNull($response->json('data.comprobante_anulacion.id'));
        $this->assertSame('anulacion', $response->json('data.comprobante_anulacion.tipo'));

        $this->assertSame(10, $this->stockActual($escenario['material']->id, $escenario['branch']->id));

        $venta = $this->venta($ventaId);
        $this->assertSame('anulada', $venta->estado->value);
        $this->assertNotNull($venta->anulada_en);
        $this->assertSame($escenario['user']->id, (int) $venta->anulada_por);
        $this->assertSame('devolucion_material', $venta->motivo_anulacion);

        $this->assertSame('anulado', $pago->fresh()->estado->value);

        $this->assertSame(
            1,
            Comprobante::query()
                ->where('tipo', 'anulacion')
                ->where('pago_id', $pago->id)
                ->count(),
        );

        $auditoria = DB::table('bitacora')
            ->where('modulo', 'inventario')
            ->where('entidad', 'venta_material')
            ->where('accion', 'ANULAR')
            ->where('entidad_id', $ventaId)
            ->first();

        $this->assertNotNull($auditoria);
        $this->assertTrue((bool) $auditoria->critico);
        $this->assertSame('Devolución solicitada por la familia', $auditoria->motivo);

        $anteriores = json_decode((string) $auditoria->datos_anteriores, true);
        $nuevos = json_decode((string) $auditoria->datos_nuevos, true);
        $this->assertSame('pagada', $anteriores['estado']);
        $this->assertSame('anulada', $nuevos['estado']);

        $this->previewAnulacion($ventaId)
            ->assertOk()
            ->assertJsonPath('data.ya_anulada', true)
            ->assertJsonPath('data.puede_anular', false);

        $this->postJson('/api/inventario/ventas/'.$ventaId.'/anulacion', [
            'motivo_id' => $this->motivo('devolucion_material'),
            'efecto_hash' => str_repeat('a', 64),
        ])
            ->assertStatus(409)
            ->assertJsonPath('code', 'VENTA_YA_ANULADA');
    }

    public function test_annulment_requires_a_valid_effect_hash_and_rejects_a_stale_one(): void
    {
        $escenario = $this->escenarioVenta('administracion');
        $ventaId = (int) $this->registrarVenta($escenario)->assertCreated()->json('data.id');

        $this->postJson('/api/inventario/ventas/'.$ventaId.'/anulacion', [
            'motivo_id' => $this->motivo('devolucion_material'),
            'efecto_hash' => str_repeat('a', 64),
        ])
            ->assertStatus(409)
            ->assertJsonPath('code', 'ANULACION_EFECTO_CAMBIADO');

        $this->assertSame(8, $this->stockActual($escenario['material']->id, $escenario['branch']->id));
        $this->assertSame('pagada', $this->venta($ventaId)->estado->value);
    }

    public function test_annulment_requires_a_motive(): void
    {
        $escenario = $this->escenarioVenta('administracion');
        $ventaId = (int) $this->registrarVenta($escenario)->assertCreated()->json('data.id');
        $hash = $this->previewAnulacion($ventaId)->assertOk()->json('data.efecto_hash');

        $this->postJson('/api/inventario/ventas/'.$ventaId.'/anulacion', [
            'efecto_hash' => $hash,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['motivo_id']);
    }

    public function test_reception_cannot_annul_a_sale(): void
    {
        $escenario = $this->escenarioVenta('recepcion');
        $ventaId = (int) $this->registrarVenta($escenario)->assertCreated()->json('data.id');

        $this->postJson('/api/inventario/ventas/'.$ventaId.'/anulacion', [
            'motivo_id' => $this->motivo('devolucion_material'),
            'efecto_hash' => str_repeat('a', 64),
        ])
            ->assertStatus(403);

        $this->assertSame('pagada', $this->venta($ventaId)->estado->value);
    }

    public function test_cancelling_through_8_4_also_restores_stock_and_marks_the_sale(): void
    {
        $escenario = $this->escenarioVenta('administracion');
        $ventaId = (int) $this->registrarVenta($escenario)->assertCreated()->json('data.id');
        $pago = Pago::query()->where('venta_material_id', $ventaId)->firstOrFail();

        $hash = $this->getJson('/api/pagos/'.$pago->id.'/anulacion')
            ->assertOk()
            ->assertJsonPath('data.puede_anular', true)
            ->json('data.efecto_hash');

        $this->postJson('/api/pagos/'.$pago->id.'/anulacion', [
            'motivo_id' => $this->motivo('devolucion_material'),
            'observaciones' => 'Anulación desde 8.4',
            'efecto_hash' => $hash,
        ])
            ->assertCreated()
            ->assertJsonPath('data.pago.estado', 'anulado');

        $this->assertSame(10, $this->stockActual($escenario['material']->id, $escenario['branch']->id));
        $this->assertSame('anulada', VentaMaterial::query()->findOrFail($ventaId)->estado->value);
    }

    public function test_annulment_outside_the_users_branch_is_blocked(): void
    {
        $escenario = $this->escenarioVenta();
        $ventaId = (int) $this->registrarVenta($escenario)->assertCreated()->json('data.id');

        $otro = $this->actingAsRole('administracion');
        $this->fakeAccessFor($otro, [$this->branch()->id]);

        $this->getJson('/api/inventario/ventas/'.$ventaId.'/anulacion')
            ->assertStatus(403)
            ->assertJsonPath('code', 'INVENTARIO_SUCURSAL_NO_ACCESIBLE');
    }
}
