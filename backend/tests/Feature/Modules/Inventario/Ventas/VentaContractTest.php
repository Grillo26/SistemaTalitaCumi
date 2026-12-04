<?php

namespace Tests\Feature\Modules\Inventario\Ventas;

use App\Modules\Inventario\Contracts\EloquentMaterialVentasUsage;
use App\Modules\Inventario\Contracts\EloquentVentaMaterialAnulacion;
use App\Modules\Inventario\Contracts\MaterialVentasUsageContract;
use App\Modules\Inventario\Contracts\VentaMaterialPayableEntity;
use App\Modules\Pagos\Contracts\Anulaciones\VentaMaterialAnulacionContract;
use App\Modules\Pagos\Contracts\PayableEntityContract;
use App\Modules\Pagos\Enums\TipoEntidadPago;

/**
 * [10.3/RF-006, RF-008, RF-009; integración con 08.01, 08.04 y 10.2]
 */
final class VentaContractTest extends VentasTestCase
{
    public function test_sale_payable_entity_exposes_total_items_and_buyer(): void
    {
        $escenario = $this->escenarioVenta('administracion');
        $ventaId = (int) $this->registrarVenta($escenario, [
            'comprador_nombre' => 'María Pérez',
        ])->assertCreated()->json('data.id');

        $contract = $this->app->make(PayableEntityContract::class);
        $this->assertInstanceOf(VentaMaterialPayableEntity::class, $contract);
        $this->assertTrue($contract->disponible());

        $resumen = $contract->resumen(TipoEntidadPago::VENTA_MATERIAL, $ventaId);

        $this->assertSame(TipoEntidadPago::VENTA_MATERIAL, $resumen->tipo);
        $this->assertSame($ventaId, $resumen->id);
        $this->assertSame($escenario['paciente']->id, $resumen->pacienteId);
        $this->assertSame('51.00', $resumen->montoEsperado);
        $this->assertSame('María Pérez', $resumen->comprador);
        $this->assertCount(1, $resumen->items);
        $this->assertSame((string) $escenario['material']->nombre, $resumen->items[0]['nombre']);
        $this->assertSame(2, $resumen->items[0]['cantidad']);
    }

    public function test_sale_payable_search_is_limited_to_accessible_branches(): void
    {
        $escenario = $this->escenarioVenta('administracion');
        $this->registrarVenta($escenario, ['comprador_nombre' => 'ZZBuscadorVenta'])->assertCreated();

        $contract = $this->app->make(PayableEntityContract::class);

        $encontradas = $contract->buscar('ZZBuscadorVenta', [$escenario['branch']->id]);
        $this->assertCount(1, $encontradas);
        $this->assertSame('venta_material', $encontradas[0]->tipo->value);

        $this->assertSame([], $contract->buscar('ZZBuscadorVenta', []));
    }

    public function test_material_usage_contract_is_the_real_sale_lookup_and_blocks_editing(): void
    {
        $escenario = $this->escenarioVenta('administracion');
        $this->registrarVenta($escenario)->assertCreated();

        $usage = $this->app->make(MaterialVentasUsageContract::class);
        $this->assertInstanceOf(EloquentMaterialVentasUsage::class, $usage);
        $this->assertTrue($usage->tieneVentas($escenario['material']->id));
        $this->assertSame(1, $usage->conteoVentas($escenario['material']->id));
        $this->assertTrue($usage->tieneVentasEn([$escenario['material']->id])[$escenario['material']->id]);

        $this->getJson('/api/inventario/materiales/'.$escenario['material']->id)
            ->assertOk()
            ->assertJsonPath('data.tiene_ventas', true)
            ->assertJsonPath('data.ventas_count', 1)
            ->assertJsonPath('data.can.update', false);
    }

    public function test_annulment_contract_is_the_real_stock_restore_implementation(): void
    {
        $contract = $this->app->make(VentaMaterialAnulacionContract::class);

        $this->assertInstanceOf(EloquentVentaMaterialAnulacion::class, $contract);
        $this->assertTrue($contract->disponible());
    }
}
