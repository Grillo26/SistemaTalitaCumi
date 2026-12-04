<?php

namespace Tests\Feature\Modules\Inventario\Ventas;

use App\Modules\Inventario\Models\VentaMaterial;
use App\Modules\Pacientes\Models\Paciente;
use App\Modules\Pagos\Models\Comprobante;
use App\Modules\Pagos\Models\Pago;
use App\Modules\Pagos\Queries\Caja\CajaTotalesQuery;
use Illuminate\Support\Facades\DB;

/**
 * [10.3/RF-001, RF-002, RF-003, RF-004, RF-005, RF-006, RF-010, RF-011,
 * RF-014, RF-016, RN-001, RN-002, RN-003, RN-005, RN-007, CA-001, CA-002,
 * CA-003, CA-004, CA-005, CA-006, CA-009]
 */
final class VentaTest extends VentasTestCase
{
    public function test_ca001_sale_discounts_stock_registers_payment_receipt_cash_and_audit(): void
    {
        $escenario = $this->escenarioVenta();

        $response = $this->registrarVenta($escenario, [
            'comprador_nombre' => 'María Pérez',
        ])
            ->assertCreated()
            ->assertJsonPath('data.estado', 'pagada')
            ->assertJsonPath('data.total', '51.00')
            ->assertJsonPath('data.comprador_nombre', 'María Pérez')
            ->assertJsonPath('data.pago.monto', '51.00')
            ->assertJsonPath('data.pago.medio_pago', 'efectivo')
            ->assertJsonPath('data.detalles.0.cantidad', 2)
            ->assertJsonPath('data.detalles.0.precio_unitario', '25.50')
            ->assertJsonPath('data.detalles.0.subtotal', '51.00');

        $ventaId = (int) $response->json('data.id');
        $this->assertSame(8, $this->stockActual($escenario['material']->id, $escenario['branch']->id));

        $pago = Pago::query()->where('venta_material_id', $ventaId)->firstOrFail();
        $this->assertSame('51.00', bcadd((string) $pago->monto, '0', 2));
        $this->assertSame('efectivo', $pago->medio_pago);
        $this->assertSame('vigente', $pago->estado->value);

        $comprobante = Comprobante::query()
            ->where('tipo', 'venta')
            ->where('pago_id', $pago->id)
            ->firstOrFail();
        $this->assertSame('venta', $comprobante->tipo->value);
        $this->assertStringContainsString('no es factura', mb_strtolower((string) ($comprobante->contenido['leyenda_no_factura'] ?? '')));
        $this->assertCount(1, $comprobante->contenido['items']);
        $this->assertSame(2, (int) $comprobante->contenido['items'][0]['cantidad']);

        $totales = app(CajaTotalesQuery::class)(
            $escenario['branch']->id,
            now()->toDateString(),
            '0.00',
        );
        $this->assertSame('51.00', $totales->efectivoBruto);
        $this->assertSame('51.00', $totales->efectivoNeto);
        $this->assertSame(1, $totales->pagosCantidad);

        $auditoria = DB::table('bitacora')
            ->where('modulo', 'inventario')
            ->where('entidad', 'venta_material')
            ->where('accion', 'REGISTRAR')
            ->where('entidad_id', $ventaId)
            ->first();

        $this->assertNotNull($auditoria);
        $this->assertSame($escenario['branch']->id, (int) $auditoria->sucursal_id);
        $this->assertSame($escenario['user']->id, (int) $auditoria->usuario_id);
        $this->assertFalse((bool) $auditoria->critico);
    }

    public function test_ca002_insufficient_stock_rolls_back_the_whole_sale(): void
    {
        $escenario = $this->escenarioVenta(stock: 1);

        $this->registrarVenta($escenario, [
            'items' => [['material_id' => $escenario['material']->id, 'cantidad' => 2]],
        ])
            ->assertStatus(409)
            ->assertJsonPath('code', 'MATERIAL_SIN_STOCK');

        $this->assertSame(1, $this->stockActual($escenario['material']->id, $escenario['branch']->id));
        $this->assertSame(0, VentaMaterial::query()->count());
        $this->assertSame(0, Pago::query()->count());
    }

    public function test_ca003_inactive_material_is_blocked(): void
    {
        $escenario = $this->escenarioVenta();
        $escenario['material']->forceFill(['activo' => false])->save();

        $this->registrarVenta($escenario)
            ->assertStatus(409)
            ->assertJsonPath('code', 'MATERIAL_INACTIVO');

        $this->assertSame(0, VentaMaterial::query()->count());
    }

    public function test_ca004_sale_with_multiple_materials_discounts_each_stock(): void
    {
        $escenario = $this->escenarioVenta();
        $segundo = $this->material(['precio' => '10.00']);
        $tercero = $this->material(['precio' => '5.25']);
        $this->stock($segundo, $escenario['branch'], 7);
        $this->stock($tercero, $escenario['branch'], 4);

        $response = $this->registrarVenta($escenario, [
            'items' => [
                ['material_id' => $escenario['material']->id, 'cantidad' => 2],
                ['material_id' => $segundo->id, 'cantidad' => 3],
                ['material_id' => $tercero->id, 'cantidad' => 4],
            ],
        ])->assertCreated();

        $this->assertSame('102.00', $response->json('data.total'));
        $this->assertSame(8, $this->stockActual($escenario['material']->id, $escenario['branch']->id));
        $this->assertSame(4, $this->stockActual($segundo->id, $escenario['branch']->id));
        $this->assertSame(0, $this->stockActual($tercero->id, $escenario['branch']->id));
        $this->assertCount(3, $response->json('data.detalles'));
    }

    public function test_ca005_receipt_pdf_is_available_for_a_sale(): void
    {
        $escenario = $this->escenarioVenta('administracion');
        $ventaId = (int) $this->registrarVenta($escenario)->assertCreated()->json('data.id');
        $pago = Pago::query()->where('venta_material_id', $ventaId)->firstOrFail();
        $comprobante = Comprobante::query()->where('tipo', 'venta')->where('pago_id', $pago->id)->firstOrFail();

        $pdf = $this->get('/api/pagos/comprobantes/'.$comprobante->id.'/pdf')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringStartsWith('%PDF', (string) $pdf->getContent());
    }

    public function test_ca009_sale_outside_the_users_branch_is_blocked(): void
    {
        $escenario = $this->escenarioVenta();
        $otra = $this->branch();

        $this->registrarVenta($escenario, ['sucursal_id' => $otra->id])
            ->assertStatus(403)
            ->assertJsonPath('code', 'INVENTARIO_SUCURSAL_NO_ACCESIBLE');

        $this->assertSame(0, VentaMaterial::query()->count());
    }

    public function test_sale_is_idempotent_and_rejects_the_same_key_with_other_data(): void
    {
        $escenario = $this->escenarioVenta();
        $payload = $this->payloadVenta($escenario);

        $primera = $this->postJson('/api/inventario/ventas', $payload)->assertCreated();
        $segunda = $this->postJson('/api/inventario/ventas', $payload)->assertCreated();

        $this->assertSame($primera->json('data.id'), $segunda->json('data.id'));
        $this->assertTrue((bool) $segunda->json('replay'));
        $this->assertSame(1, VentaMaterial::query()->count());
        $this->assertSame(1, Pago::query()->count());
        $this->assertSame(8, $this->stockActual($escenario['material']->id, $escenario['branch']->id));

        $this->postJson('/api/inventario/ventas', array_merge($payload, [
            'items' => [['material_id' => $escenario['material']->id, 'cantidad' => 3]],
        ]))
            ->assertStatus(409)
            ->assertJsonPath('code', 'VENTA_IDEMPOTENCIA_CONFLICTO');
    }

    public function test_receipt_is_listed_in_8_2_with_type_venta(): void
    {
        $escenario = $this->escenarioVenta('administracion');
        $ventaId = (int) $this->registrarVenta($escenario)->assertCreated()->json('data.id');
        $pago = Pago::query()->where('venta_material_id', $ventaId)->firstOrFail();

        $this->getJson('/api/pagos/comprobantes?tipo=venta')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.tipo', 'venta')
            ->assertJsonPath('data.0.pago_id', $pago->id)
            ->assertJsonPath('data.0.tipo_label', 'Comprobante de venta');
    }

    public function test_sale_requires_a_tutor_and_validates_the_patient_relation(): void
    {
        $escenario = $this->escenarioVenta();
        $otroPaciente = $this->pacientePara($escenario['branch']);

        $this->registrarVenta($escenario, [
            'paciente_id' => $otroPaciente->id,
            'tutor_id' => $escenario['tutor']->id,
        ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'VENTA_TUTOR_INVALIDO');

        $this->assertSame(0, VentaMaterial::query()->count());
    }

    private function pacientePara($branch): Paciente
    {
        return Paciente::factory()->create([
            'sucursal_registro_id' => $branch->id,
            'estado' => 'activo',
        ]);
    }
}
